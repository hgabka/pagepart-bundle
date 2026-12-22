<?php

namespace Hgabka\PagePartBundle\EventListener;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Exception;
use Hgabka\PagePartBundle\Entity\PagePartRef;
use Hgabka\PagePartBundle\Helper\HasPagePartsInterface;
use Hgabka\PagePartBundle\Helper\HasPageTemplateInterface;
use Hgabka\PagePartBundle\PagePartConfigurationReader\PagePartConfigurationReaderInterface;
use Hgabka\PagePartBundle\PageTemplate\PageTemplateConfigurationService;
use Hgabka\UtilsBundle\Entity\EntityInterface;
use Hgabka\UtilsBundle\Event\DeepCloneAndSaveEvent;

/**
 * This event will make sure pageparts are being copied when deepClone is done on an entity implementing hasPagePartsInterface.
 */
readonly class CloneListener
{
    public function __construct(
        private EntityManagerInterface $em,
        private PagePartConfigurationReaderInterface $pagePartReader,
        private PageTemplateConfigurationService $pageTemplateConfiguratiorService,
    ) {
    }

    /**
     * @throws Exception
     * @throws ORMException
     */
    public function postDeepCloneAndSave(DeepCloneAndSaveEvent $event): void
    {
        $originalEntity = $event->getEntity();

        $clonedEntity = $event->getClonedEntity();

        if ($originalEntity instanceof HasPagePartsInterface && $clonedEntity instanceof HasPagePartsInterface) {
            $contexts = $this->pagePartReader->getPagePartContexts($originalEntity);
            foreach ($contexts as $context) {
                $this->em->getRepository(PagePartRef::class)->copyPageParts($this->em, $originalEntity, $clonedEntity, $context);
            }
        }

        if ($originalEntity instanceof HasPageTemplateInterface && $clonedEntity instanceof EntityInterface) {
            $newPageTemplateConfiguration = clone $this->pageTemplateConfiguratiorService->findOrCreateFor($originalEntity);
            $newPageTemplateConfiguration->setId(null);
            $newPageTemplateConfiguration->setPageId($clonedEntity->getId());
            $this->em->persist($newPageTemplateConfiguration);
        }
    }
}
