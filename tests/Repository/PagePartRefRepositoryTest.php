<?php

namespace Hgabka\PagePartBundle\Tests\Repository;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Mapping\ClassMetadata;
use Hgabka\PagePartBundle\Entity\PagePartRef;
use Hgabka\PagePartBundle\Entity\TextPagePart;
use Hgabka\PagePartBundle\Helper\HasPagePartsInterface;
use Hgabka\PagePartBundle\Repository\PagePartRefRepository;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

/**
 * @coversNothing
 */
#[AllowMockObjectsWithoutExpectations]
class PagePartRefRepositoryTest extends TestCase
{
    /** @var EntityManagerInterface&MockObject */
    private $em;

    private PagePartRefRepository $repository;

    protected function setUp(): void
    {
        $this->em = $this->createMock(EntityManagerInterface::class);
        $this->repository = new PagePartRefRepository($this->em, new ClassMetadata(PagePartRef::class));
    }

    public function testGetPagePartReturnsNullWhenTheRefIsGone(): void
    {
        $this->em->method('find')->willReturn(null);
        $this->em->expects(self::never())->method('persist');
        $this->em->expects(self::never())->method('flush');

        self::assertNull($this->repository->getPagePart(3470, 'main', 2));
    }

    public function testGetPagePartMovesTheRefAndReturnsThePagePart(): void
    {
        $ref = new PagePartRef()
            ->setId(5)
            ->setPagePartId(55)
            ->setPagePartEntityname(TextPagePart::class);
        $part = new TextPagePart();
        $part->setId(55);

        $this->em->method('find')->willReturn($ref);
        $this->em->expects(self::once())->method('persist')->with($ref);
        $this->em->expects(self::once())->method('flush');

        $partRepo = $this->createMock(EntityRepository::class);
        $partRepo->expects(self::once())->method('find')->with(55)->willReturn($part);
        $this->em->expects(self::once())->method('getRepository')->with(TextPagePart::class)->willReturn($partRepo);

        self::assertSame($part, $this->repository->getPagePart(5, 'mobile', 4));
        self::assertSame('mobile', $ref->getContext());
        self::assertSame(4, $ref->getSequencenumber());
    }

    public function testOnlyTheVisibleRefsAreReturnedAtTheGivenMoment(): void
    {
        $always = $this->textRef(1);
        $current = $this->textRef(2, '2026-12-01', '2026-12-31');
        $future = $this->textRef(3, '2027-01-01');
        $expired = $this->textRef(4, null, '2026-11-30');
        $page = $this->createMock(HasPagePartsInterface::class);

        $repository = $this->repositoryWith([$always, $current, $future, $expired]);

        self::assertSame([$always, $current], $repository->getVisiblePagePartRefs($page, 'main', new DateTimeImmutable('2026-12-15')));
        self::assertSame([$always, $future], $repository->getVisiblePagePartRefs($page, 'main', new DateTimeImmutable('2027-02-01')));
    }

    public function testTheNextVisibilityChangeIsTheEarliestOneOfTheRefs(): void
    {
        $page = $this->createMock(HasPagePartsInterface::class);
        $repository = $this->repositoryWith([
            $this->textRef(1),
            $this->textRef(2, '2026-12-24 08:00:00', '2026-12-31 23:59:00'),
            $this->textRef(3, null, '2026-12-26 12:00:00'),
        ]);

        self::assertThat($repository->getNextVisibilityChange($page, 'main', new DateTimeImmutable('2026-12-01')), self::equalTo(new DateTimeImmutable('2026-12-24 08:00:00')));
        self::assertThat($repository->getNextVisibilityChange($page, 'main', new DateTimeImmutable('2026-12-25')), self::equalTo(new DateTimeImmutable('2026-12-26 12:00:00')));
        self::assertNull($repository->getNextVisibilityChange($page, 'main', new DateTimeImmutable('2027-01-01')));
    }

    public function testGetPagePartsLoadsOnlyTheVisiblePagePartsWhenAsked(): void
    {
        $visible = $this->textRef(1);
        $hidden = $this->textRef(2, '2999-01-01');
        $page = $this->createMock(HasPagePartsInterface::class);

        $part = new TextPagePart();
        $part->setId(1);
        $partRepo = $this->createMock(EntityRepository::class);
        $partRepo->expects(self::once())->method('findBy')->with(['id' => [1]])->willReturn([$part]);
        $this->em->expects(self::once())->method('getRepository')->with(TextPagePart::class)->willReturn($partRepo);

        self::assertSame([$part], $this->repositoryWith([$visible, $hidden])->getPageParts($page, 'main', true));
    }

    public function testGetPagePartsReturnsEverythingByDefault(): void
    {
        $page = $this->createMock(HasPagePartsInterface::class);
        $first = new TextPagePart();
        $first->setId(1);
        $second = new TextPagePart();
        $second->setId(2);

        $partRepo = $this->createMock(EntityRepository::class);
        $partRepo->expects(self::once())->method('findBy')->with(['id' => [1, 2]])->willReturn([$first, $second]);
        $this->em->expects(self::once())->method('getRepository')->with(TextPagePart::class)->willReturn($partRepo);

        $repository = $this->repositoryWith([$this->textRef(1), $this->textRef(2, '2999-01-01')]);

        self::assertSame([$first, $second], $repository->getPageParts($page));
    }

    public function testCopyKeepsTheScheduleOfTheRef(): void
    {
        $from = $this->createMock(HasPagePartsInterface::class);
        $to = $this->createMock(HasPagePartsInterface::class);
        $to->method('getId')->willReturn(9);
        $ref = $this->textRef(1, '2026-12-24 08:00:00', '2026-12-31 23:59:00');
        $part = new TextPagePart();
        $part->setId(1);

        $partRepo = $this->createMock(EntityRepository::class);
        $partRepo->expects(self::once())->method('find')->with(1)->willReturn($part);
        $this->em->expects(self::once())->method('getRepository')->with(TextPagePart::class)->willReturn($partRepo);

        $created = [];
        $this->em->method('persist')->willReturnCallback(static function (object $entity) use (&$created): void {
            if ($entity instanceof PagePartRef) {
                $created[] = $entity;
            }
        });

        $this->repositoryWith([$ref])->copyPageParts($this->em, $from, $to);

        self::assertCount(1, $created);
        self::assertThat($created[0]->getVisibleFrom(), self::equalTo(new DateTimeImmutable('2026-12-24 08:00:00')));
        self::assertThat($created[0]->getVisibleUntil(), self::equalTo(new DateTimeImmutable('2026-12-31 23:59:00')));
        self::assertSame(1, $created[0]->getSequencenumber());
    }

    /**
     * @param list<PagePartRef> $refs
     */
    private function repositoryWith(array $refs): PagePartRefRepository
    {
        return new class($this->em, new ClassMetadata(PagePartRef::class), $refs) extends PagePartRefRepository {
            /**
             * @param list<PagePartRef> $refs
             */
            public function __construct(EntityManagerInterface $em, ClassMetadata $class, private readonly array $refs)
            {
                parent::__construct($em, $class);
            }

            public function getPagePartRefs(HasPagePartsInterface $page, string $context = 'main'): array
            {
                return $this->refs;
            }
        };
    }

    private function textRef(int $id, ?string $from = null, ?string $until = null): PagePartRef
    {
        return new PagePartRef()
            ->setPagePartId($id)
            ->setPagePartEntityname(TextPagePart::class)
            ->setVisibleFrom(null === $from ? null : new DateTimeImmutable($from))
            ->setVisibleUntil(null === $until ? null : new DateTimeImmutable($until));
    }
}
