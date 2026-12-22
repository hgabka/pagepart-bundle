<?php

namespace Hgabka\PagePartBundle\PageTemplate;

use Exception;
use Hgabka\PagePartBundle\Entity\PageTemplateConfiguration;
use Hgabka\PagePartBundle\Helper\HasPageTemplateInterface;
use Hgabka\PagePartBundle\Repository\PageTemplateConfigurationRepository;
use Hgabka\UtilsBundle\Helper\ClassLookup;

readonly class PageTemplateConfigurationService
{
    public function __construct(
        private PageTemplateConfigurationRepository $repo,
        private PageTemplateConfigurationReaderInterface $reader,
    ) {
    }

    /**
     * For convenience.
     *
     * @throws Exception
     *
     * @return PageTemplateInterface[]
     */
    public function getPageTemplates(HasPageTemplateInterface $page): array
    {
        return $this->reader->getPageTemplates($page);
    }

    /**
     * @throws Exception
     */
    public function findOrCreateFor(HasPageTemplateInterface $page): PageTemplateConfiguration
    {
        $pageTemplateConfiguration = $this->repo->findFor($page);

        if (null === $pageTemplateConfiguration) {
            $pageTemplates = $this->reader->getPageTemplates($page);
            $names = array_keys($pageTemplates);
            $defaultPageTemplate = $pageTemplates[$names[0]];

            $pageTemplateConfiguration = new PageTemplateConfiguration();
            $pageTemplateConfiguration->setPageId($page->getId());
            $pageTemplateConfiguration->setPageEntityName(ClassLookup::getClass($page));
            $pageTemplateConfiguration->setPageTemplate($defaultPageTemplate->getName());
        }

        return $pageTemplateConfiguration;
    }
}
