<?php

namespace Hgabka\PagePartBundle\Tests\Helper;

use DateTimeImmutable;
use Hgabka\PagePartBundle\Helper\Services\PagePartVisibilityResolver;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @coversNothing
 */
class PagePartVisibilityResolverTest extends TestCase
{
    public function testFilteringIsOnWithoutARequestAndOnNormalRequests(): void
    {
        self::assertTrue($this->resolver(null)->isFilteringEnabled());
        self::assertTrue($this->resolver(new Request())->isFilteringEnabled());
    }

    public function testThePreviewAttributeShowsEverything(): void
    {
        self::assertFalse($this->resolver(new Request([], [], ['preview' => true]))->isFilteringEnabled());
        self::assertTrue($this->resolver(new Request([], [], ['preview' => false]))->isFilteringEnabled());
    }

    public function testThePreviewTokenOfTheApiShowsEverything(): void
    {
        self::assertFalse($this->resolver(new Request(['preview' => 'abc']))->isFilteringEnabled());
    }

    public function testTheCacheLifetimeIsLimitedToTheNextChange(): void
    {
        $request = new Request();
        $resolver = $this->resolver($request);
        $now = new DateTimeImmutable('2026-12-24 08:00:00');

        $resolver->limitCacheLifetime(new DateTimeImmutable('2026-12-24 08:10:00'), $now);
        self::assertSame(600, $request->attributes->get(PagePartVisibilityResolver::CACHE_MAX_AGE_CAP_ATTRIBUTE));

        // the shortest one stays, a longer one does not extend it
        $resolver->limitCacheLifetime(new DateTimeImmutable('2026-12-24 08:01:00'), $now);
        $resolver->limitCacheLifetime(new DateTimeImmutable('2026-12-25 08:00:00'), $now);
        self::assertSame(60, $request->attributes->get(PagePartVisibilityResolver::CACHE_MAX_AGE_CAP_ATTRIBUTE));
    }

    public function testNoChangeLeavesTheCacheLifetimeAlone(): void
    {
        $request = new Request();

        $this->resolver($request)->limitCacheLifetime(null);

        self::assertFalse($request->attributes->has(PagePartVisibilityResolver::CACHE_MAX_AGE_CAP_ATTRIBUTE));
    }

    public function testAChangeInThePastMeansZeroSeconds(): void
    {
        $request = new Request();

        $this->resolver($request)->limitCacheLifetime(new DateTimeImmutable('2026-12-24 07:00:00'), new DateTimeImmutable('2026-12-24 08:00:00'));

        self::assertSame(0, $request->attributes->get(PagePartVisibilityResolver::CACHE_MAX_AGE_CAP_ATTRIBUTE));
    }

    private function resolver(?Request $request): PagePartVisibilityResolver
    {
        $stack = new RequestStack();
        if (null !== $request) {
            $stack->push($request);
        }

        return new PagePartVisibilityResolver($stack);
    }
}
