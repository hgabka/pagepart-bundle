<?php

namespace Hgabka\PagePartBundle\PageTemplate;

use Hgabka\PagePartBundle\Helper\HasPageTemplateInterface;

interface PageTemplateConfigurationReaderInterface
{
    /**
     * @throws \Exception
     *
     * @return PageTemplateInterface[]
     */
    public function getPageTemplates(HasPageTemplateInterface $page): array;
}
