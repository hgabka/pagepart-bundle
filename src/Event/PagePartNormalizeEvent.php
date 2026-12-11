<?php

namespace Hgabka\PagePartBundle\Event;

use Hgabka\PagePartBundle\Helper\HasPagePartsInterface;
use Hgabka\PagePartBundle\Helper\PagePartInterface;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * Dispatched after a pagepart was normalized for the headless API; lets the project adjust the result.
 */
class PagePartNormalizeEvent extends Event
{
    public const string NAME = 'hgabka_pagepart.normalize';

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        private readonly PagePartInterface $pagePart,
        private readonly ?HasPagePartsInterface $page,
        private readonly string $locale,
        private array $data,
    ) {
    }

    public function getPagePart(): PagePartInterface
    {
        return $this->pagePart;
    }

    public function getPage(): ?HasPagePartsInterface
    {
        return $this->page;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    /**
     * @return array<string, mixed>
     */
    public function getData(): array
    {
        return $this->data;
    }

    /**
     * @param array<string, mixed> $data
     */
    public function setData(array $data): self
    {
        $this->data = $data;

        return $this;
    }
}
