<?php

namespace Hgabka\PagePartBundle\Tests\Entity;

use DateTimeImmutable;
use Hgabka\PagePartBundle\Entity\PagePartRef;
use PHPUnit\Framework\TestCase;

/**
 * @coversNothing
 */
class PagePartRefVisibilityTest extends TestCase
{
    public function testWithoutScheduleItIsAlwaysVisible(): void
    {
        $ref = $this->ref(null, null);

        self::assertFalse($ref->hasSchedule());
        self::assertTrue($ref->isVisibleAt(new DateTimeImmutable('2000-01-01')));
        self::assertTrue($ref->isVisibleAt(new DateTimeImmutable('2999-01-01')));
    }

    public function testStartIsInclusiveAndEndIsExclusive(): void
    {
        $ref = $this->ref('2026-12-24 08:00:00', '2026-12-31 23:59:00');

        self::assertTrue($ref->hasSchedule());
        self::assertFalse($ref->isVisibleAt(new DateTimeImmutable('2026-12-24 07:59:59')));
        self::assertTrue($ref->isVisibleAt(new DateTimeImmutable('2026-12-24 08:00:00')));
        self::assertTrue($ref->isVisibleAt(new DateTimeImmutable('2026-12-31 23:58:59')));
        self::assertFalse($ref->isVisibleAt(new DateTimeImmutable('2026-12-31 23:59:00')));
    }

    public function testOpenEnds(): void
    {
        $onlyFrom = $this->ref('2026-12-24 08:00:00', null);
        self::assertFalse($onlyFrom->isVisibleAt(new DateTimeImmutable('2026-12-23')));
        self::assertTrue($onlyFrom->isVisibleAt(new DateTimeImmutable('2999-01-01')));

        $onlyUntil = $this->ref(null, '2026-12-24 08:00:00');
        self::assertTrue($onlyUntil->isVisibleAt(new DateTimeImmutable('2000-01-01')));
        self::assertFalse($onlyUntil->isVisibleAt(new DateTimeImmutable('2026-12-25')));
    }

    public function testNextVisibilityChange(): void
    {
        $ref = $this->ref('2026-12-24 08:00:00', '2026-12-31 23:59:00');

        self::assertThat($ref->getNextVisibilityChange(new DateTimeImmutable('2026-12-01')), self::equalTo(new DateTimeImmutable('2026-12-24 08:00:00')));
        self::assertThat($ref->getNextVisibilityChange(new DateTimeImmutable('2026-12-24 08:00:00')), self::equalTo(new DateTimeImmutable('2026-12-31 23:59:00')));
        self::assertNull($ref->getNextVisibilityChange(new DateTimeImmutable('2027-01-01')));
        self::assertNull($this->ref(null, null)->getNextVisibilityChange(new DateTimeImmutable('2026-12-01')));
    }

    public function testVisibilityState(): void
    {
        $ref = $this->ref('2026-12-24 08:00:00', '2026-12-31 23:59:00');

        self::assertSame(PagePartRef::STATE_SCHEDULED, $ref->getVisibilityState(new DateTimeImmutable('2026-12-01')));
        self::assertSame(PagePartRef::STATE_ACTIVE, $ref->getVisibilityState(new DateTimeImmutable('2026-12-25')));
        self::assertSame(PagePartRef::STATE_EXPIRED, $ref->getVisibilityState(new DateTimeImmutable('2027-01-01')));
        self::assertSame(PagePartRef::STATE_NONE, $this->ref(null, null)->getVisibilityState(new DateTimeImmutable('2027-01-01')));
        self::assertSame(PagePartRef::STATE_EXPIRED, $this->ref(null, '2026-12-01')->getVisibilityState(new DateTimeImmutable('2027-01-01')));
        self::assertSame(PagePartRef::STATE_ACTIVE, $this->ref('2026-12-01', null)->getVisibilityState(new DateTimeImmutable('2027-01-01')));
    }

    private function ref(?string $from, ?string $until): PagePartRef
    {
        return new PagePartRef()
            ->setVisibleFrom(null === $from ? null : new DateTimeImmutable($from))
            ->setVisibleUntil(null === $until ? null : new DateTimeImmutable($until));
    }
}
