<?php

namespace Hgabka\PagePartBundle\Tests\Api;

use Hgabka\PagePartBundle\PagePartConfigurationReader\PagePartConfigurationReaderInterface;
use Doctrine\ORM\EntityManagerInterface;
use Hgabka\PagePartBundle\Api\FallbackPagePartNormalizer;
use Hgabka\PagePartBundle\Api\PagePartNormalizerInterface;
use Hgabka\PagePartBundle\Api\PagePartSerializer;
use Hgabka\PagePartBundle\Entity\PagePartRef;
use Hgabka\PagePartBundle\Entity\TextPagePart;
use Hgabka\PagePartBundle\Event\PagePartNormalizeEvent;
use Hgabka\PagePartBundle\Helper\HasPagePartsInterface;
use Hgabka\PagePartBundle\Helper\PagePartInterface;
use Hgabka\PagePartBundle\Repository\PagePartRefRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcher;

class PagePartSerializerTest extends TestCase
{
    public function testFallbackExposesScalarGettersAndDerivesType(): void
    {
        $text = new TextPagePart()->setContent('<p>Hello</p>')->setId(7);
        $serializer = $this->serializer([$text], []);

        $this->assertSame(
            [['type' => 'text', 'id' => 7, 'content' => '<p>Hello</p>']],
            $serializer->serialize($this->page(), 'hu')
        );
    }

    public function testDedicatedNormalizerWinsAndKeepsOrder(): void
    {
        $first = new TextPagePart()->setContent('a')->setId(1);
        $second = new TextPagePart()->setContent('b')->setId(2);

        $normalizer = new class implements PagePartNormalizerInterface {
            public function supports(PagePartInterface $pagePart): bool
            {
                return $pagePart instanceof TextPagePart && 'b' === $pagePart->getContent();
            }

            public function getType(PagePartInterface $pagePart): ?string
            {
                return 'rich_text';
            }

            public function normalize(PagePartInterface $pagePart, string $locale, ?HasPagePartsInterface $page = null): array
            {
                return ['html' => $pagePart->getContent(), 'locale' => $locale];
            }
        };

        $result = $this->serializer([$first, $second], [$normalizer])->serialize($this->page(), 'en');

        $this->assertSame('text', $result[0]['type']);
        $this->assertSame(['type' => 'rich_text', 'id' => 2, 'html' => 'b', 'locale' => 'en'], $result[1]);
    }

    public function testEventCanAdjustTheResult(): void
    {
        $dispatcher = new EventDispatcher();
        $dispatcher->addListener(PagePartNormalizeEvent::NAME, static function (PagePartNormalizeEvent $event): void {
            $event->setData($event->getData() + ['extra' => $event->getLocale()]);
        });

        $text = new TextPagePart()->setContent('x')->setId(3);
        $result = $this->serializer([$text], [], $dispatcher)->serialize($this->page(), 'hu');

        $this->assertSame('hu', $result[0]['extra']);
    }

    public function testSerializeAllGroupsByContext(): void
    {
        $text = new TextPagePart()->setContent('x')->setId(5);
        $reader = $this->createStub(PagePartConfigurationReaderInterface::class);
        $reader->method('getPagePartContexts')->willReturn(['main', 'sidebar', 'main']);

        $repository = $this->createStub(PagePartRefRepository::class);
        $repository->method('getPageParts')->willReturnCallback(static fn ($page, $context) => 'main' === $context ? [$text] : []);
        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('getRepository')->willReturn($repository);

        $serializer = new PagePartSerializer($em, [], new FallbackPagePartNormalizer(), null, $reader);
        $result = $serializer->serializeAll($this->page(), 'hu');

        $this->assertSame(['main', 'sidebar'], array_keys($result));
        $this->assertSame(5, $result['main'][0]['id']);
        $this->assertSame([], $result['sidebar']);
    }

    private function page(): HasPagePartsInterface
    {
        return $this->createStub(HasPagePartsInterface::class);
    }

    /**
     * @param list<PagePartInterface>             $pageParts
     * @param list<PagePartNormalizerInterface>   $normalizers
     */
    private function serializer(array $pageParts, array $normalizers, ?EventDispatcher $dispatcher = null): PagePartSerializer
    {
        $repository = $this->createStub(PagePartRefRepository::class);
        $repository->method('getPageParts')->willReturn($pageParts);

        $em = $this->createStub(EntityManagerInterface::class);
        $em->method('getRepository')->willReturn($repository);

        return new PagePartSerializer($em, $normalizers, new FallbackPagePartNormalizer(), $dispatcher);
    }
}
