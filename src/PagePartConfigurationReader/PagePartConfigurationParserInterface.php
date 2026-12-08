<?php

namespace Hgabka\PagePartBundle\PagePartConfigurationReader;

use Exception;
use Hgabka\PagePartBundle\PagePartAdmin\PagePartAdminConfiguratorInterface;

interface PagePartConfigurationParserInterface
{
    /**
     * This will read the $name file and parse it to the PageTemplate.
     *
     * @param PagePartAdminConfiguratorInterface[] $existing
     *
     * @throws Exception
     */
    public function parse(string $name, array $existing = []): PagePartAdminConfiguratorInterface;
}
