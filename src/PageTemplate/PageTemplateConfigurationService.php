<?php

namespace Hgabka\PagePartBundle\PageTemplate;

use Hgabka\PagePartBundle\Entity\PageTemplateConfiguration;
use Hgabka\PagePartBundle\Helper\HasPageTemplateInterface;
use Hgabka\PagePartBundle\Repository\PageTemplateConfigurationRepository;
use Hgabka\UtilsBundle\Helper\ClassLookup;

class PageTemplateConfigurationService
{
    /**
     * @var PageTemplateConfigurationRepository
     */
    private $repo;

    /**
     * @var PageTemplateConfigurationReaderInterface
     */
    private $reader;

    public function __construct(PageTemplateConfigurationRepository $repo, PageTemplateConfigurationReaderInterface $reader)
    {
        $this->repo = $repo;
        $this->reader = $reader;
    }

    /**
     * For convenience.
     *
     * @return PageTemplateInterface[]
     */
    public function getPageTemplates(HasPageTemplateInterface $page): array
    {
        return $this->reader->getPageTemplates($page);
    }

    /**
     * @param HasPageTemplateInterface $page The page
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
