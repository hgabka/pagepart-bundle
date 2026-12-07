<?php

namespace Hgabka\PagePartBundle\PagePartAdmin;

/**
 * PagePagePartAdminConfigurator.
 */
class PagePartAdminConfigurator extends AbstractPagePartAdminConfigurator
{
    /**
     * @var string
     */
    protected $name;

    /**
     * @var string
     */
    protected $internalName;

    /**
     * @var string
     */
    protected $context;

    /**
     * @var array
     */
    protected $pagePartTypes;

    /**
     * @var string
     */
    protected $widgetTemplate;

    /**
     * @var array
     */
    protected $config;

    public function getPossiblePagePartTypes(): ?array
    {
        return $this->pagePartTypes;
    }

    public function setPossiblePagePartTypes(array $pagePartTypes): void
    {
        $this->pagePartTypes = $pagePartTypes;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getInternalName(): ?string
    {
        return $this->internalName;
    }

    public function setInternalName(string $internalName): void
    {
        $this->internalName = $internalName;
    }

    public function getContext(): ?string
    {
        return $this->context;
    }

    public function setContext(string $context): void
    {
        $this->context = $context;
    }

    public function getWidgetTemplate(): ?string
    {
        return $this->widgetTemplate;
    }

    public function setWidgetTemplate(string $widgetTemplate): void
    {
        $this->widgetTemplate = $widgetTemplate;
    }

    public function getConfig(): ?array
    {
        return $this->config;
    }

    /**
     * @return PagePartAdminConfigurator
     */
    public function setConfig(?array $config): static
    {
        $this->config = $config;

        return $this;
    }
}
