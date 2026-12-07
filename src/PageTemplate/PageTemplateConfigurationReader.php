<?php

namespace Hgabka\PagePartBundle\PageTemplate;

use Hgabka\PagePartBundle\Helper\HasPageTemplateInterface;

class PageTemplateConfigurationReader implements PageTemplateConfigurationReaderInterface
{
    public function __construct(protected PageTemplateConfigurationParserInterface $parser) {}

    /**
     * @throws \Exception
     *
     * @return PageTemplateInterface[]
     */
    public function getPageTemplates(HasPageTemplateInterface $page): array
    {
        $pageTemplates = [];
        foreach ($page->getPageTemplates() as $pageTemplate) {
            if (\is_string($pageTemplate)) {
                $pt = $this->parser->parse($pageTemplate);
            } elseif ($pageTemplate instanceof PageTemplateInterface) {
                $pt = $pageTemplate;
            } else {
                throw new \Exception("don't know how to handle the pageTemplate " . \get_class($pageTemplate));
            }

            $pageTemplates[$pt->getName()] = $pt;
        }

        return $pageTemplates;
    }
}
