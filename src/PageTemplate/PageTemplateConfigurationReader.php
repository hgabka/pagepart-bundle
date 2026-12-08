<?php

namespace Hgabka\PagePartBundle\PageTemplate;

use Exception;
use Hgabka\PagePartBundle\Helper\HasPageTemplateInterface;

use function is_string;

readonly class PageTemplateConfigurationReader implements PageTemplateConfigurationReaderInterface
{
    public function __construct(protected PageTemplateConfigurationParserInterface $parser)
    {
    }

    /**
     * @throws Exception
     *
     * @return PageTemplateInterface[]
     */
    public function getPageTemplates(HasPageTemplateInterface $page): array
    {
        $pageTemplates = [];
        foreach ($page->getPageTemplates() as $pageTemplate) {
            if (is_string($pageTemplate)) {
                $pt = $this->parser->parse($pageTemplate);
            } elseif ($pageTemplate instanceof PageTemplateInterface) {
                $pt = $pageTemplate;
            } else {
                throw new Exception("don't know how to handle the pageTemplate " . $pageTemplate::class);
            }

            $pageTemplates[$pt->getName()] = $pt;
        }

        return $pageTemplates;
    }
}
