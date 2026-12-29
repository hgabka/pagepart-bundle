<?php

namespace Hgabka\PagePartBundle\Tests\Entity;

use Hgabka\MediaBundle\Entity\Media;
use Hgabka\PagePartBundle\Entity\AbstractPagePart;
use Hgabka\PagePartBundle\Entity\AudioPagePart;
use Hgabka\PagePartBundle\Entity\ButtonPagePart;
use Hgabka\PagePartBundle\Entity\DownloadPagePart;
use Hgabka\PagePartBundle\Entity\HeaderPagePart;
use Hgabka\PagePartBundle\Entity\ImagePagePart;
use Hgabka\PagePartBundle\Entity\IntroTextPagePart;
use Hgabka\PagePartBundle\Entity\LinePagePart;
use Hgabka\PagePartBundle\Entity\LinkPagePart;
use Hgabka\PagePartBundle\Entity\RawHTMLPagePart;
use Hgabka\PagePartBundle\Entity\TextPagePart;
use Hgabka\PagePartBundle\Entity\TocPagePart;
use Hgabka\PagePartBundle\Entity\ToTopPagePart;
use Hgabka\PagePartBundle\Entity\VideoPagePart;
use Hgabka\PagePartBundle\Form\AudioPagePartAdminType;
use Hgabka\PagePartBundle\Form\ButtonPagePartAdminType;
use Hgabka\PagePartBundle\Form\DownloadPagePartAdminType;
use Hgabka\PagePartBundle\Form\HeaderPagePartAdminType;
use Hgabka\PagePartBundle\Form\ImagePagePartAdminType;
use Hgabka\PagePartBundle\Form\IntroTextPagePartAdminType;
use Hgabka\PagePartBundle\Form\LinePagePartAdminType;
use Hgabka\PagePartBundle\Form\LinkPagePartAdminType;
use Hgabka\PagePartBundle\Form\RawHTMLPagePartAdminType;
use Hgabka\PagePartBundle\Form\TextPagePartAdminType;
use Hgabka\PagePartBundle\Form\TocPagePartAdminType;
use Hgabka\PagePartBundle\Form\ToTopPagePartAdminType;
use Hgabka\PagePartBundle\Form\VideoPagePartAdminType;
use Hgabka\PagePartBundle\Helper\PagePartInterface;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Validator\Validation;

/**
 * @coversNothing
 */
class PagePartsTest extends TestCase
{
    public static function pageParts(): array
    {
        return [
            'text' => [TextPagePart::class, '@HgabkaPagePart/TextPagePart/view.html.twig', TextPagePartAdminType::class],
            'header' => [HeaderPagePart::class, '@HgabkaPagePart/HeaderPagePart/view.html.twig', HeaderPagePartAdminType::class],
            'link' => [LinkPagePart::class, '@HgabkaPagePart/LinkPagePart/view.html.twig', LinkPagePartAdminType::class],
            'image' => [ImagePagePart::class, '@HgabkaPagePart/ImagePagePart/view.html.twig', ImagePagePartAdminType::class],
            'line' => [LinePagePart::class, '@HgabkaPagePart/LinePagePart/view.html.twig', LinePagePartAdminType::class],
            'raw html' => [RawHTMLPagePart::class, '@HgabkaPagePart/RawHTMLPagePart/view.html.twig', RawHTMLPagePartAdminType::class],
            'toc' => [TocPagePart::class, '@HgabkaPagePart/TocPagePart/view.html.twig', TocPagePartAdminType::class],
            'to top' => [ToTopPagePart::class, '@HgabkaPagePart/ToTopPagePart/view.html.twig', ToTopPagePartAdminType::class],
            'audio' => [AudioPagePart::class, '@HgabkaPagePart/AudioPagePart/view.html.twig', AudioPagePartAdminType::class],
            'video' => [VideoPagePart::class, '@HgabkaPagePart/VideoPagePart/view.html.twig', VideoPagePartAdminType::class],
            'download' => [DownloadPagePart::class, '@HgabkaPagePart/DownloadPagePart/view.html.twig', DownloadPagePartAdminType::class],
            'intro text' => [IntroTextPagePart::class, '@HgabkaPagePart/IntroTextPagePart/view.html.twig', IntroTextPagePartAdminType::class],
            'button' => [ButtonPagePart::class, '@HgabkaPagePart/ButtonPagePart/view.html.twig', ButtonPagePartAdminType::class],
        ];
    }

    #[DataProvider('pageParts')]
    public function testViewsAndAdminTypes(string $class, string $view, string $adminType): void
    {
        /** @var AbstractPagePart $part */
        $part = new $class();

        $this->assertInstanceOf(PagePartInterface::class, $part);
        $this->assertSame($view, $part->getDefaultView());
        $this->assertSame($view, $part->getView());
        $this->assertSame($view, $part->getAdminView());
        $this->assertSame($adminType, $part->getDefaultAdminType());
        $this->assertTrue(class_exists($adminType));
    }

    public function testIdAccessors(): void
    {
        $part = new TextPagePart();

        $this->assertNull($part->getId());
        $this->assertSame($part, $part->setId(7));
        $this->assertSame(7, $part->getId());
    }

    public function testTextPagePart(): void
    {
        $part = new TextPagePart()->setContent('tèst content with s3ç!àL');

        $this->assertSame('tèst content with s3ç!àL', $part->getContent());
        $this->assertSame('TextPagePart tèst content with s3ç!àL', (string) $part);
    }

    public function testRawHtmlIsEscapedInToString(): void
    {
        $part = new RawHTMLPagePart()->setContent('<b>"x"</b>');

        $this->assertSame('<b>"x"</b>', $part->getContent());
        $this->assertSame('RawHTMLPagePart &lt;b&gt;&quot;x&quot;&lt;/b&gt;', (string) $part);
    }

    public function testHeaderPagePart(): void
    {
        $part = new HeaderPagePart()->setNiv(2)->setTitle('Cím');

        $this->assertSame([2, 'Cím'], [$part->getNiv(), $part->getTitle()]);
        $this->assertSame('HeaderPagePart Cím', (string) $part);
    }

    public function testHeaderPagePartRequiresLevelAndTitle(): void
    {
        $validator = Validation::createValidatorBuilder()->addMethodMapping('loadValidatorMetadata')->getValidator();

        $violations = $validator->validate(new HeaderPagePart());

        $this->assertSame(
            ['headerpagepart.niv.not_blank', 'headerpagepart.title.not_blank'],
            array_map(static fn ($v) => $v->getMessage(), iterator_to_array($violations))
        );
        $this->assertCount(0, $validator->validate(new HeaderPagePart()->setNiv(1)->setTitle('x')));
    }

    public function testLinkPagePart(): void
    {
        $part = new LinkPagePart()->setUrl('https://example.com')->setText('Example')->setOpenInNewWindow(true);

        $this->assertSame(['https://example.com', 'Example', true], [$part->getUrl(), $part->getText(), $part->getOpenInNewWindow()]);
        $this->assertSame('LinkPagePart', (string) $part);
    }

    public function testImagePagePart(): void
    {
        $media = new Media();
        $part = new ImagePagePart()->setMedia($media)->setCaption('Caption')->setAltText('Alt')->setLink('/x')->setOpenInNewWindow(false);

        $this->assertSame([$media, 'Caption', 'Alt', '/x', false], [$part->getMedia(), $part->getCaption(), $part->getAltText(), $part->getLink(), $part->getOpenInNewWindow()]);
    }

    public function testNewPartsStartEmpty(): void
    {
        $this->assertNull(new TextPagePart()->getContent());
        $this->assertNull(new HeaderPagePart()->getTitle());
        $this->assertNull(new ImagePagePart()->getMedia());
        $this->assertNull(new LinkPagePart()->getUrl());
    }

    public function testMarkerPartsHaveStableLabels(): void
    {
        $this->assertSame('LinePagePart', (string) new LinePagePart());
        $this->assertSame('TocPagePart', (string) new TocPagePart());
        $this->assertSame('ToTopPagePart', (string) new ToTopPagePart());
    }

    public static function mediaParts(): array
    {
        return [
            'audio' => [AudioPagePart::class],
            'video' => [VideoPagePart::class],
            'download' => [DownloadPagePart::class],
        ];
    }

    #[DataProvider('mediaParts')]
    public function testMediaPartsHoldAMediaAndNeedIt(string $class): void
    {
        $part = new $class();
        $media = new Media()->setUrl('/uploads/media/a.bin');

        $this->assertSame('', (string) $part);
        $this->assertSame($part, $part->setMedia($media));
        $this->assertSame($media, $part->getMedia());
        $this->assertSame('/uploads/media/a.bin', (string) $part);

        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
        $this->assertCount(1, $validator->validate(new $class()), 'the media is required');
        $this->assertCount(0, $validator->validate($part));
    }

    public function testIntroTextKeepsItsContent(): void
    {
        $part = new IntroTextPagePart()->setContent('<p>Hello</p>');

        $this->assertSame('<p>Hello</p>', $part->getContent());
        $this->assertStringContainsString('Hello', (string) $part);
    }

    public function testButtonDefaultsAndAccessors(): void
    {
        $button = new ButtonPagePart();

        $this->assertSame(ButtonPagePart::TYPE_PRIMARY, $button->getType());
        $this->assertSame(ButtonPagePart::SIZE_DEFAULT, $button->getSize());
        $this->assertSame(ButtonPagePart::POSITION_LEFT, $button->getPosition());
        $this->assertFalse($button->isLinkNewWindow());

        $button->setLinkText('Go')->setLinkUrl('/en/go')->setLinkNewWindow(true)
            ->setType(ButtonPagePart::TYPE_LINK)->setSize(ButtonPagePart::SIZE_SMALL)->setPosition(ButtonPagePart::POSITION_BLOCK);

        $this->assertSame('Go', $button->getLinkText());
        $this->assertSame('/en/go', $button->getLinkUrl());
        $this->assertTrue($button->isLinkNewWindow());
        $this->assertSame(['link', 'sm', 'block'], [$button->getType(), $button->getSize(), $button->getPosition()]);
    }

    public static function invalidButtonSetters(): array
    {
        return [
            'type' => ['setType'],
            'size' => ['setSize'],
            'position' => ['setPosition'],
        ];
    }

    #[DataProvider('invalidButtonSetters')]
    public function testButtonRejectsUnknownChoices(string $setter): void
    {
        $this->expectException(InvalidArgumentException::class);

        new ButtonPagePart()->$setter('nonsense');
    }

    public function testButtonRequiresTextAndUrl(): void
    {
        $validator = Validation::createValidatorBuilder()->enableAttributeMapping()->getValidator();
        $paths = array_map(static fn ($v) => $v->getPropertyPath(), iterator_to_array($validator->validate(new ButtonPagePart())));

        $this->assertEqualsCanonicalizing(['linkText', 'linkUrl'], $paths);
    }
}
