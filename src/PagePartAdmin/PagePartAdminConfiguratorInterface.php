<?php

namespace Hgabka\PagePartBundle\PagePartAdmin;

interface PagePartAdminConfiguratorInterface
{
    /**
     * @return array|null
     */
    public function getPossiblePagePartTypes(): ?array;

    /**
     * @return string|null
     */
    public function getName(): ?string;

    /**
     * @return string|null
     */
    public function getContext(): ?string;

    /**
     * @return array|null
     */
    public function getConfig(): ?array;

    /**
     * @return string|null
     */
    public function getWidgetTemplate(): ?string;
}
