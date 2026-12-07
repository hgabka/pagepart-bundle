<?php

namespace Hgabka\PagePartBundle\PagePartConfigurationReader;

use Exception;
use Hgabka\PagePartBundle\Helper\HasPagePartsInterface;
use Hgabka\PagePartBundle\PagePartAdmin\AbstractPagePartAdminConfigurator;

interface PagePartConfigurationReaderInterface
{
    /**
     * @throws Exception
     *
     * @return AbstractPagePartAdminConfigurator[]
     */
    public function getPagePartAdminConfigurators(HasPagePartsInterface $page): array;

    /**
     * @throws Exception
     *
     * @return string[]
     */
    public function getPagePartContexts(HasPagePartsInterface $page): array;
}
