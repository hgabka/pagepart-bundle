<?php

namespace Hgabka\PagePartBundle\Api;

use Hgabka\PagePartBundle\Helper\HasPagePartsInterface;
use Hgabka\PagePartBundle\Helper\PagePartInterface;

/**
 * Turns a pagepart into a JSON-serializable array for the headless API.
 *
 * Implementations are picked up by autoconfiguration (tag "hgabka_pagepart.normalizer").
 * The first normalizer that supports a pagepart wins; the fallback normalizer comes last.
 */
interface PagePartNormalizerInterface
{
    public function supports(PagePartInterface $pagePart): bool;

    /**
     * @param string                     $locale The locale the page is requested in
     * @param null|HasPagePartsInterface $page   The page the pagepart is on (listing pageparts need it)
     *
     * @return array<string, mixed> without the "type" and "id" keys, those are added by the serializer
     */
    public function normalize(PagePartInterface $pagePart, string $locale, ?HasPagePartsInterface $page = null): array;

    /**
     * The "type" key of the pagepart in the API (e.g. "project_list"), or null to derive it from the class name.
     */
    public function getType(PagePartInterface $pagePart): ?string;
}
