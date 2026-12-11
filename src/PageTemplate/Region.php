<?php

namespace Hgabka\PagePartBundle\PageTemplate;

/**
 * Definition of a region in a page template.
 */
class Region
{
    protected ?string $name = null;

    /**
     * @var number
     */
    protected int|float|null $span = null;

    protected ?string $template = null;

    /**
     * @var Region[]
     */
    protected ?array $children = null;

    /**
     * @var Row[]
     */
    protected ?array $rows = null;

    /**
     * @param Region[]   $children
     * @param null|Row[] $rows
     */
    public function __construct(string $name, int|float|null $span, ?string $template = null, array $children = [], ?array $rows = [])
    {
        $this->setName($name);
        $this->setSpan($span);
        $this->setTemplate($template);
        $this->setChildren($children);
        $this->setRows($rows);
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getSpan(): int|float|null
    {
        return $this->span;
    }

    public function setSpan(int|float|null $span): static
    {
        $this->span = $span;

        return $this;
    }

    public function getTemplate(): ?string
    {
        return $this->template;
    }

    public function setTemplate(?string $template): static
    {
        $this->template = $template;

        return $this;
    }

    /**
     * @return null|Region[]
     */
    public function getChildren(): ?array
    {
        return $this->children;
    }

    /**
     * @param Region[] $children
     */
    public function setChildren(array $children): static
    {
        $this->children = $children;

        return $this;
    }

    /**
     * @return null|Row[]
     */
    public function getRows(): ?array
    {
        return $this->rows;
    }

    /**
     * @param Row[] $rows
     */
    public function setRows(array $rows): static
    {
        $this->rows = $rows;

        return $this;
    }
}
