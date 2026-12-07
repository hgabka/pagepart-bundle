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

    /**
     * @return array|null
     */
    public function getPossiblePagePartTypes(): ?array
    {
        return $this->pagePartTypes;
    }

    /**
     * @param array $pagePartTypes
     */
    public function setPossiblePagePartTypes(array $pagePartTypes): void
    {
        $this->pagePartTypes = $pagePartTypes;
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
     */
    public function setName(string $name): void
    {
        $this->name = $name;
    }

    /**
     * @return string|null
     */
    public function getInternalName(): ?string
    {
        return $this->internalName;
    }

    /**
     * @param string $internalName
     */
    public function setInternalName(string $internalName): void
    {
        $this->internalName = $internalName;
    }

    /**
     * @return string|null
     */
    public function getContext(): ?string
    {
        return $this->context;
    }

    /**
     * @param string $context
     */
    public function setContext(string $context): void
    {
        $this->context = $context;
    }

    /**
     * @return string|null
     */
    public function getWidgetTemplate(): ?string
    {
        return $this->widgetTemplate;
    }

    /**
     * @param string $widgetTemplate
     */
    public function setWidgetTemplate(string $widgetTemplate): void
    {
        $this->widgetTemplate = $widgetTemplate;
    }

    /**
     * @return array|null
     */
    public function getConfig(): ?array
    {
        return $this->config;
    }

    /**
     * @param array $config
     *
     * @return PagePartAdminConfigurator
     */
    public function setConfig(?array $config): static
    {
        $this->config = $config;

        return $this;
    }
}
