<?php

namespace Hgabka\PagePartBundle\PagePartAdmin;

interface PagePartAdminConfiguratorInterface
{
    public function getPossiblePagePartTypes(): ?array;

    public function getName(): ?string;

    public function getContext(): ?string;

    public function getConfig(): ?array;

    public function getWidgetTemplate(): ?string;
}
