<?php

namespace Hgabka\PagePartBundle\PageTemplate;

/**
 * Definition of a row in a page template.
 */
class Row
{
    /**
     * @var Region[]
     */
    protected $regions;

    /**
     * @param Region[] $regions
     */
    public function __construct(array $regions)
    {
        $this->setRegions($regions);
    }

    /**
     * @return Region[]|null
     */
    public function getRegions(): ?array
    {
        return $this->regions;
    }

    /**
     * @param array $regions
     */
    public function setRegions(array $regions): void
    {
        $this->regions = $regions;
    }
}
