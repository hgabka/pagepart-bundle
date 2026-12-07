<?php

namespace Hgabka\PagePartBundle\PagePartAdmin;

interface PagePartAdminConfiguratorInterface
{
    /**
     * @return array
     */
    public function getPossiblePagePartTypes(): ?array;

    /**
     * @return string
     */
    public function getName(): ?string;

    /**
     * @return string
     */
    public function getContext(): ?string;

    /**
     * @return string
     */
    public function getConfig(): ?array;

    /**
     * @return string
     */
    public function getWidgetTemplate(): ?string;
}
