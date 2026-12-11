<?php

namespace Hgabka\PagePartBundle\PagePartAdmin;

interface PagePartAdminConfiguratorInterface
{
    /**
     * @return null|list<array<string, mixed>>
     */
    public function getPossiblePagePartTypes(): ?array;

    public function getName(): ?string;

    public function getContext(): ?string;

    /**
     * @return null|array<string, mixed>
     */
    public function getConfig(): ?array;

    public function getWidgetTemplate(): ?string;
}
