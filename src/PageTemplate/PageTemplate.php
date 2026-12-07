<?php

namespace Hgabka\PagePartBundle\PageTemplate;

/**
 * PageTemplate.
 *
 * new PageTemplate("Content page", array(
 * new Row(array(new Region("top",12))),
 * new Row(array(new Region("left",2), new Region("main",10))),
 * new Row(array(new Region("bottom",12)))
 * ));
 */
class PageTemplate implements PageTemplateInterface
{
    /**
     * @var string
     */
    protected $name;

    /**
     * @var string
     */
    protected $templatePath;

    /**
     * @var Row[]
     */
    protected $rows;

    public function getName(): ?string
    {
        return $this->name;
    }

    /**
     * @return PageTemplate
     */
    public function setName(string $name): static
    {
        $this->name = $name;

        return $this;
    }

    public function getRows(): ?array
    {
        return $this->rows;
    }

    /**
     * @param row[] $rows
     *
     * @return PageTemplate
     */
    public function setRows(array $rows): static
    {
        $this->rows = $rows;

        return $this;
    }

    public function getTemplate(): ?string
    {
        return $this->templatePath;
    }

    /**
     * @return PageTemplate
     */
    public function setTemplate(string $templatePath): static
    {
        $this->templatePath = $templatePath;

        return $this;
    }
}
