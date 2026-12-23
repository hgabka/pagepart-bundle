<?php

namespace Hgabka\PagePartBundle\Api;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Hgabka\PagePartBundle\Entity\PagePartRef;
use Hgabka\PagePartBundle\Event\PagePartNormalizeEvent;
use Hgabka\PagePartBundle\Helper\HasPagePartsInterface;
use Hgabka\PagePartBundle\Helper\HasPageTemplateInterface;
use Hgabka\PagePartBundle\Helper\PagePartInterface;
use Hgabka\PagePartBundle\Helper\Services\PagePartVisibilityResolver;
use Hgabka\PagePartBundle\PagePartConfigurationReader\PagePartConfigurationReaderInterface;
use Hgabka\PagePartBundle\PageTemplate\PageTemplateConfigurationService;
use Hgabka\PagePartBundle\PageTemplate\Region;
use Hgabka\PagePartBundle\Repository\PagePartRefRepository;
use ReflectionClass;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * Serializes the pageparts of a page (in order) for the headless API:
 * [{"type": "text", "id": 12, ...}, ...].
 */
readonly class PagePartSerializer
{
    /**
     * @param iterable<PagePartNormalizerInterface> $normalizers
     */
    public function __construct(
        private EntityManagerInterface $em,
        #[AutowireIterator('hgabka_pagepart.normalizer')]
        private iterable $normalizers,
        private FallbackPagePartNormalizer $fallback,
        private ?EventDispatcherInterface $eventDispatcher = null,
        private ?PagePartConfigurationReaderInterface $configurationReader = null,
        private ?PageTemplateConfigurationService $pageTemplateService = null,
        private ?PagePartVisibilityResolver $visibility = null,
    ) {
    }

    /**
     * The pageparts of every context of the page: ["main" => [...], "sidebar" => [...]].
     * Contexts come from the page's pagepart configurations and, for template pages, the regions of the selected template.
     *
     * @throws Exception
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function serializeAll(HasPagePartsInterface $page, string $locale): array
    {
        $result = [];
        foreach ($this->getContexts($page) as $context) {
            $result[$context] = $this->serialize($page, $locale, $context);
        }

        return $result;
    }

    /**
     * @throws Exception
     *
     * @return list<string>
     */
    public function getContexts(HasPagePartsInterface $page): array
    {
        $contexts = null === $this->configurationReader ? ['main'] : $this->configurationReader->getPagePartContexts($page);

        if ($page instanceof HasPageTemplateInterface && null !== $this->pageTemplateService) {
            $configuration = $this->pageTemplateService->findOrCreateFor($page);
            $template = $this->pageTemplateService->getPageTemplates($page)[$configuration->getPageTemplate()] ?? null;
            foreach ($template?->getRows() ?? [] as $row) {
                foreach ($row->getRegions() as $region) {
                    $this->collectRegionNames($region, $contexts);
                }
            }
        }

        return array_values(array_unique($contexts));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function serialize(HasPagePartsInterface $page, string $locale, string $context = 'main'): array
    {
        /** @var PagePartRefRepository $repository */
        $repository = $this->em->getRepository(PagePartRef::class);

        $result = [];
        $onlyVisible = $this->visibility?->isFilteringEnabled() ?? true;
        $now = new DateTimeImmutable();
        if ($onlyVisible) {
            $this->visibility?->limitCacheLifetime($repository->getNextVisibilityChange($page, $context, $now), $now);
        }

        foreach ($repository->getPageParts($page, $context, $onlyVisible, $now) as $pagePart) {
            $result[] = $this->serializePagePart($pagePart, $locale, $page);
        }

        return $result;
    }

    /**
     * @return array<string, mixed>
     */
    public function serializePagePart(PagePartInterface $pagePart, string $locale, ?HasPagePartsInterface $page = null): array
    {
        $normalizer = $this->getNormalizer($pagePart);

        $data = ['type' => $normalizer->getType($pagePart) ?? $this->getDefaultType($pagePart), 'id' => $pagePart->getId()]
            + $normalizer->normalize($pagePart, $locale, $page);

        if (null !== $this->eventDispatcher) {
            $event = new PagePartNormalizeEvent($pagePart, $page, $locale, $data);
            $this->eventDispatcher->dispatch($event, PagePartNormalizeEvent::NAME);
            $data = $event->getData();
        }

        return $data;
    }

    /**
     * ProjectListPagePart -> project_list.
     */
    public function getDefaultType(PagePartInterface $pagePart): string
    {
        $name = new ReflectionClass($pagePart)->getShortName();
        $name = preg_replace('/PagePart$/', '', $name) ?: $name;

        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $name));
    }

    /**
     * @param array<null|string> $names
     */
    private function collectRegionNames(Region $region, array &$names): void
    {
        $names[] = $region->getName();
        foreach ($region->getChildren() ?? [] as $child) {
            $this->collectRegionNames($child, $names);
        }
        foreach ($region->getRows() ?? [] as $row) {
            foreach ($row->getRegions() as $inner) {
                $this->collectRegionNames($inner, $names);
            }
        }
    }

    private function getNormalizer(PagePartInterface $pagePart): PagePartNormalizerInterface
    {
        foreach ($this->normalizers as $normalizer) {
            if ($normalizer->supports($pagePart)) {
                return $normalizer;
            }
        }

        return $this->fallback;
    }
}
