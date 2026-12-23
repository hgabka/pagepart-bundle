<?php

namespace Hgabka\PagePartBundle\Helper\Services;

use DateTimeImmutable;
use DateTimeInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Tells whether the scheduled (not yet active or expired) pageparts have to be left out of the output.
 * Previews (the `preview` request attribute of the CMS preview, or the `preview` token of the API) show everything.
 */
readonly class PagePartVisibilityResolver
{
    /**
     * Request attribute read by the http-cache-bundle (its CacheHeaderListener::MAX_AGE_CAP): the seconds after which the page changes by itself.
     */
    public const string CACHE_MAX_AGE_CAP_ATTRIBUTE = '_http_cache_max_age_cap';

    public function __construct(private RequestStack $requestStack)
    {
    }

    public function isFilteringEnabled(): bool
    {
        $request = $this->requestStack->getMainRequest();
        if (null === $request) {
            return true;
        }

        return !$request->attributes->getBoolean('preview') && !$request->query->has('preview');
    }

    /**
     * A page with a scheduled pagepart must not be cached beyond the moment when the pagepart appears or disappears.
     * Several calls (contexts) keep the shortest time.
     */
    public function limitCacheLifetime(?DateTimeImmutable $nextChange, ?DateTimeInterface $now = null): void
    {
        $request = $this->requestStack->getMainRequest();
        if (null === $nextChange || null === $request) {
            return;
        }

        $now ??= new DateTimeImmutable();
        $seconds = max(0, $nextChange->getTimestamp() - $now->getTimestamp());

        $current = $request->attributes->get(self::CACHE_MAX_AGE_CAP_ATTRIBUTE);
        if (!is_int($current) || $seconds < $current) {
            $request->attributes->set(self::CACHE_MAX_AGE_CAP_ATTRIBUTE, $seconds);
        }
    }
}
