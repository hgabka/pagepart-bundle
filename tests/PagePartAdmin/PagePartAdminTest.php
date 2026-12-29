<?php

namespace Hgabka\PagePartBundle\Tests\PagePartAdmin;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Hgabka\PagePartBundle\Entity\PagePartRef;
use Hgabka\PagePartBundle\Entity\TextPagePart;
use Hgabka\PagePartBundle\Helper\HasPagePartsInterface;
use Hgabka\PagePartBundle\PagePartAdmin\PagePartAdmin;
use Hgabka\PagePartBundle\PagePartAdmin\PagePartAdminConfiguratorInterface;
use Hgabka\PagePartBundle\Repository\PagePartRefRepository;
use Hgabka\UtilsBundle\Entity\EntityInterface;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use stdClass;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * @coversNothing
 */
#[AllowMockObjectsWithoutExpectations]
class PagePartAdminTest extends TestCase
{
    /** @var EntityManagerInterface&MockObject */
    private $em;

    /** @var MockObject&PagePartRefRepository */
    private $refRepo;

    /** @var array<int, TextPagePart> keyed by pagepart id */
    private array $storedParts = [];

    protected function setUp(): void
    {
        $this->storedParts = [];
        $this->refRepo = $this->createMock(PagePartRefRepository::class);
        $this->em = $this->createMock(EntityManagerInterface::class);
    }

    public function testLoadsExistingPagePartsKeyedByRefId(): void
    {
        $admin = $this->createAdmin([1 => 11, 2 => 12]);

        self::assertSame([1 => $this->storedParts[11], 2 => $this->storedParts[12]], $admin->loadedPageParts());
    }

    public function testSequenceOrdersTheLoadedPageParts(): void
    {
        $admin = $this->createAdmin([1 => 11, 2 => 12, 3 => 13]);

        $admin->preBindRequest(new Request([], ['main_sequence' => ['3', '1', '2']]));

        self::assertSame(['3', '1', '2'], array_map('strval', array_keys($admin->loadedPageParts())));
        self::assertSame($this->storedParts[13], $admin->loadedPageParts()[3]);
    }

    public function testDeletedPagePartIsRemovedAndNotLookedUpAgainFromTheSequence(): void
    {
        $admin = $this->createAdmin([1 => 11, 2 => 12, 3 => 13]);

        $removed = [];
        $this->em->method('remove')->willReturnCallback(static function (object $entity) use (&$removed) {
            $removed[] = $entity;
        });
        $this->em->expects(self::once())->method('flush');

        // The browser still posts the deleted id in the sequence list: this used to call
        // PagePartRefRepository::getPagePart() on the already removed ref and fatal.
        $this->refRepo->expects(self::never())->method('getPagePart');

        $admin->preBindRequest(new Request([], [
            '2_deleted' => 'true',
            'main_sequence' => ['1', '2', '3'],
        ]));

        self::assertSame([1, 3], array_keys($admin->loadedPageParts()));
        self::assertContains($this->storedParts[12], $removed);
        self::assertCount(2, $removed, 'the pagepart and its ref are both removed');
    }

    public function testDeletedFlagOtherThanTrueKeepsThePagePart(): void
    {
        $admin = $this->createAdmin([1 => 11, 2 => 12]);

        $this->em->expects(self::never())->method('remove');

        $admin->preBindRequest(new Request([], ['2_deleted' => 'false', 'main_sequence' => ['1', '2']]));

        self::assertSame([1, 2], array_keys($admin->loadedPageParts()));
    }

    public function testSequenceIdUnknownToTheAdminIsFetchedFromTheRepository(): void
    {
        $admin = $this->createAdmin([1 => 11]);
        $extra = new TextPagePart();
        $extra->setId(99);

        $this->refRepo->expects(self::once())
            ->method('getPagePart')
            ->with('7', 'main', 2)
            ->willReturn($extra);

        $admin->preBindRequest(new Request([], ['main_sequence' => ['1', '7']]));

        self::assertSame($extra, $admin->loadedPageParts()[7]);
    }

    public function testASubEntityIsDeletedByTheTextIdOfTheRequest(): void
    {
        $admin = $this->createAdmin([1 => 11], TaggedTextPagePart::class);
        $tag = new class {
            public function getId(): int
            {
                return 3;
            }
        };
        $other = new class {
            public function getId(): int
            {
                return 4;
            }
        };
        $this->storedParts[11]->tags = [$tag, $other];

        $removed = [];
        $this->em->method('remove')->willReturnCallback(static function (object $entity) use (&$removed): void {
            $removed[] = $entity;
        });

        // the request keys are texts: delete_pagepartadmin_<ref id>_<name>_<id>
        $admin->preBindRequest(new Request([], ['delete_pagepartadmin_1_tags_3' => '1']));

        self::assertSame([$tag], $removed);
    }

    public function testADeleteRequestForAnUnknownGetterIsIgnored(): void
    {
        $admin = $this->createAdmin([1 => 11]);
        $this->em->expects(self::never())->method('remove');

        $admin->preBindRequest(new Request([], ['delete_pagepartadmin_1_nothing_3' => '1']));

        self::assertSame([1], array_keys($admin->loadedPageParts()));
    }

    public function testThePostPersistEventIsNotRepeatedForAStalePagePart(): void
    {
        $dispatched = [];
        $dispatcher = $this->createMock(EventDispatcherInterface::class);
        $dispatcher->method('dispatch')->willReturnCallback(static function (object $event) use (&$dispatched): object {
            $dispatched[] = $event;

            return $event;
        });
        $admin = $this->createAdmin([1 => 11, 2 => 12]);
        new ReflectionProperty(PagePartAdmin::class, 'eventDispatcher')->setValue($admin, $dispatcher);

        // the second id is unknown: it must not dispatch the event of the first one again
        $this->refRepo->method('getPagePart')->willReturn(null);
        $admin->persist(new Request([], ['main_sequence' => ['1', '404']]));

        self::assertCount(1, $dispatched);
    }

    public function testTheScheduleOfAnExistingRefIsSavedFromTheRequest(): void
    {
        $admin = $this->createAdmin([1 => 11, 2 => 12]);

        $admin->persist(new Request([], [
            'main_sequence' => ['1', '2'],
            'main_visible_from_1' => '2026-12-24T08:00',
            'main_visible_until_1' => '2026-12-31T23:59',
            'main_visible_from_2' => '',
            'main_visible_until_2' => '',
        ]));

        $first = $admin->getPagePartRef(1);
        self::assertThat($first->getVisibleFrom(), self::equalTo(new DateTimeImmutable('2026-12-24 08:00:00')));
        self::assertThat($first->getVisibleUntil(), self::equalTo(new DateTimeImmutable('2026-12-31 23:59:00')));
        self::assertFalse($admin->getPagePartRef(2)->hasSchedule());
    }

    public function testAnEmptyFieldClearsTheScheduleAndAMissingOneKeepsIt(): void
    {
        $admin = $this->createAdmin([1 => 11, 2 => 12]);
        $admin->getPagePartRef(1)->setVisibleFrom(new DateTimeImmutable('2026-12-24 08:00:00'));
        $admin->getPagePartRef(2)->setVisibleFrom(new DateTimeImmutable('2026-12-24 08:00:00'));

        $admin->persist(new Request([], [
            'main_sequence' => ['1', '2'],
            'main_visible_from_1' => '',
            'main_visible_until_1' => '',
        ]));

        self::assertFalse($admin->getPagePartRef(1)->hasSchedule());
        self::assertTrue($admin->getPagePartRef(2)->hasSchedule());
    }

    public function testAnInvalidScheduleIsIgnored(): void
    {
        $admin = $this->createAdmin([1 => 11, 2 => 12, 3 => 13]);

        $admin->persist(new Request([], [
            'main_sequence' => ['1', '2', '3'],
            'main_visible_from_1' => '2026-12-31T23:59',
            'main_visible_until_1' => '2026-12-24T08:00',
            'main_visible_from_2' => 'tomorrow',
            'main_visible_until_2' => '',
            'main_visible_from_3' => '2026-12-24T08:00',
            'main_visible_until_3' => '2026-12-24T08:00',
        ]));

        foreach ([1, 2, 3] as $id) {
            self::assertFalse($admin->getPagePartRef($id)->hasSchedule());
        }
    }

    public function testSequenceIdWithoutAnyRefIsSkippedInsteadOfCrashing(): void
    {
        $admin = $this->createAdmin([1 => 11, 2 => 12]);

        $this->refRepo->method('getPagePart')->willReturn(null);

        $admin->preBindRequest(new Request([], ['main_sequence' => ['1', '404', '2']]));

        self::assertSame([1, 2], array_keys($admin->loadedPageParts()));
    }

    public function testOnlyPagePartsCanBeCreatedFromThePostedType(): void
    {
        $admin = $this->createAdmin([1 => 11]);

        $admin->preBindRequest(new Request([], [
            'main_new' => ['newpp_1'],
            'main_type_newpp_1' => stdClass::class,
            'main_sequence' => ['newpp_1', '1'],
        ]));

        self::assertArrayNotHasKey('newpp_1', $admin->loadedPageParts());
    }

    public function testNewPagePartsAreCreatedFromTheirPostedType(): void
    {
        $admin = $this->createAdmin([1 => 11]);

        $admin->preBindRequest(new Request([], [
            'main_new' => ['newpp_1'],
            'main_type_newpp_1' => TextPagePart::class,
            'main_sequence' => ['newpp_1', '1'],
        ]));

        $loaded = $admin->loadedPageParts();
        self::assertSame(['newpp_1', '1'], array_map('strval', array_keys($loaded)));
        self::assertInstanceOf(TextPagePart::class, $loaded['newpp_1']);
        self::assertNull($loaded['newpp_1']->getId());
    }

    public function testRequestWithoutSequenceLeavesThePagePartsUntouched(): void
    {
        $admin = $this->createAdmin([1 => 11, 2 => 12]);

        $admin->preBindRequest(new Request());

        self::assertSame([1, 2], array_keys($admin->loadedPageParts()));
    }

    public function testNonEntityPageIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new PagePartAdmin(
            $this->createStub(PagePartAdminConfiguratorInterface::class),
            $this->em,
            $this->createStub(HasPagePartsInterface::class),
            'main',
            $this->createStub(EventDispatcherInterface::class)
        );
    }

    /**
     * Builds an admin for a page whose "main" context holds the given refs (ref id => pagepart id).
     *
     * @param array<int, int> $refs
     */
    private function createAdmin(array $refs, string $partClass = TextPagePart::class): TestablePagePartAdmin
    {
        $refEntities = [];
        $parts = [];
        $sequenceNumber = 1;
        foreach ($refs as $refId => $partId) {
            $ref = new PagePartRef()
                ->setId($refId)
                ->setPagePartId($partId)
                ->setPagePartEntityname($partClass)
                ->setContext('main')
                ->setSequencenumber($sequenceNumber++);
            $refEntities[] = $ref;

            $part = new $partClass();
            $part->setId($partId);
            $parts[] = $part;
            $this->storedParts[$partId] = $part;
        }

        $this->refRepo->method('getPagePartRefs')->willReturn($refEntities);

        $partRepo = $this->createStub(EntityRepository::class);
        $partRepo->method('findBy')->willReturn($parts);
        $partRepo->method('find')->willReturnCallback(fn ($id) => $this->storedParts[(int) $id] ?? null);

        $this->em->method('getRepository')->willReturnCallback(
            fn (string $class) => PagePartRef::class === $class ? $this->refRepo : $partRepo
        );

        $configurator = $this->createStub(PagePartAdminConfiguratorInterface::class);
        $configurator->method('getContext')->willReturn('main');

        return new TestablePagePartAdmin($configurator, $this->em, new FakePage(), 'main', $this->createStub(EventDispatcherInterface::class));
    }
}

class TestablePagePartAdmin extends PagePartAdmin
{
    /** @return array<int|string, mixed> */
    public function loadedPageParts(): array
    {
        return $this->pageParts;
    }
}

class FakePage implements HasPagePartsInterface, EntityInterface
{
    public function getId(): ?int
    {
        return 1;
    }

    public function setId(?int $id): static
    {
        return $this;
    }

    public function getPagePartAdminConfigurations(): array
    {
        return [];
    }
}

class TaggedTextPagePart extends TextPagePart
{
    /** @var list<object> */
    public array $tags = [];

    public function getTags(): array
    {
        return $this->tags;
    }
}
