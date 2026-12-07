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
    protected $span;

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
     * @param string $name
     * @param number $span
     * @param string $template
     * @param array  $children
     * @param mixed  $rows
     */
    public function __construct($name, $span, $template = null, $children = [], $rows = [])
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

    /**
     * @return Region
     */
    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    /**
     * @return number
     */
    public function getSpan()
    {
        return $this->span;
    }

    /**
     * @param number $span
     *
     * @return Region
     */
    public function setSpan($span): static
    {
        $this->span = $span;

        return $this;
    }

    public function getTemplate(): ?string
    {
        return $this->template;
    }

    /**
     * @return Region
     */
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
     *
     * @return Region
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
     *
     * @return Region
     */
    public function setRows(array $rows): static
    {
        $this->rows = $rows;

        return $this;
    }
}
