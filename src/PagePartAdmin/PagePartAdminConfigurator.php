<?php

namespace Hgabka\PagePartBundle\PagePartAdmin;

/**
 * PagePagePartAdminConfigurator.
 */
class PagePartAdminConfigurator extends AbstractPagePartAdminConfigurator
{
    protected ?string $name = null;

    protected ?string $internalName = null;

    protected ?string $context = null;

    /** @var null|list<array<string, mixed>> */
    protected ?array $pagePartTypes = null;

    protected ?string $widgetTemplate = null;

    /** @var null|array<string, mixed> */
    protected ?array $config = null;

    /**
     * @return null|list<array<string, mixed>>
     */
    public function getPossiblePagePartTypes(): ?array
    {
        return $this->pagePartTypes;
    }

    /**
     * @param list<array<string, mixed>> $pagePartTypes
     */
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

    /**
     * @return null|array<string, mixed>
     */
    public function getConfig(): ?array
    {
        return $this->config;
    }

    /**
     * @param null|array<string, mixed> $config
     */
    public function setConfig(?array $config): static
    {
        $this->config = $config;

        return $this;
    }
}
