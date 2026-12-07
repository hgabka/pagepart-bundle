<?php

namespace Hgabka\PagePartBundle\PageTemplate;

/**
 * Definition of a region in a page template.
 */
class Region
{
    /**
     * @var string
     */
    protected $name;

    /**
     * @var number
     */
    protected $span;

    /**
     * @var string
     */
    protected $template;

    /**
     * @var Region[]
     */
    protected $children;

    /**
     * @var Row[]
     */
    protected $rows;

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

    /**
     * @return string|null
     */
    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * @param string $name
     *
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

    /**
     * @return string|null
     */
    public function getTemplate(): ?string
    {
        return $this->template;
    }

    /**
     * @param string $template
     *
     * @return Region
     */
    public function setTemplate(?string $template): static
    {
        $this->template = $template;

        return $this;
    }

    /**
     * @return Region[]|null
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
     * @return Row[]|null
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
