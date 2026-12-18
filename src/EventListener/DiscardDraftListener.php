<?php

namespace Hgabka\PagePartBundle\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use Hgabka\NodeBundle\Event\NodeEvent;
use Hgabka\PagePartBundle\Entity\PagePartRef;
use Hgabka\PagePartBundle\Helper\HasPagePartsInterface;
use Hgabka\PagePartBundle\Helper\HasPageTemplateInterface;
use Hgabka\PagePartBundle\Repository\PageTemplateConfigurationRepository;
use Hgabka\UtilsBundle\Helper\ClassLookup;

/**
 * A discarded draft takes its page parts, their references and the page template configuration with it (the page itself
 * is removed by the node bundle). The removals are only scheduled: the node bundle flushes.
 */
readonly class DiscardDraftListener
{
    public function __construct(
        private EntityManagerInterface $em,
        private PageTemplateConfigurationRepository $templateConfigurations,
    ) {
    }

    public function onDiscardDraft(NodeEvent $event): void
    {
        $page = $event->getPage();
        if (null === $page || null === $page->getId()) {
            return;
        }

        if ($page instanceof HasPagePartsInterface) {
            $refs = $this->em->getRepository(PagePartRef::class)->findBy([
                'pageId' => $page->getId(),
                'pageEntityname' => ClassLookup::getClass($page),
            ]);
            foreach ($refs as $ref) {
                $pagePart = $ref->getPagePart($this->em);
                if (null !== $pagePart) {
                    $this->em->remove($pagePart);
                }
                $this->em->remove($ref);
            }
        }

        if ($page instanceof HasPageTemplateInterface) {
            $configuration = $this->templateConfigurations->findFor($page);
            if (null !== $configuration) {
                $this->em->remove($configuration);
            }
        }
    }
}
