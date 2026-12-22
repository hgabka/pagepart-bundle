<?php

namespace Hgabka\PagePartBundle\Repository;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\EntityRepository;
use Doctrine\ORM\Exception\ORMException;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Hgabka\PagePartBundle\Entity\PagePartRef;
use Hgabka\PagePartBundle\Helper\HasPagePartsInterface;
use Hgabka\PagePartBundle\Helper\PagePartInterface;
use Hgabka\UtilsBundle\Entity\DeepCloneInterface;
use Hgabka\UtilsBundle\Helper\ClassLookup;

/**
 * PagePartRefRepository.
 *
 * @extends EntityRepository<PagePartRef>
 */
class PagePartRefRepository extends EntityRepository
{
    /**
     * @param int  $sequencenumber     The sequence numer
     * @param bool $pushOtherPageParts Push other pageparts (sequence + 1)
     *
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     */
    public function addPagePart(HasPagePartsInterface $page, PagePartInterface $pagepart, int $sequencenumber, string $context = 'main', bool $pushOtherPageParts = true): PagePartRef
    {
        if ($pushOtherPageParts) {
            $pagepartrefs = $this->getPagePartRefs($page, $context);
            foreach ($pagepartrefs as $pagepartref) {
                if ($pagepartref->getSequencenumber() >= $sequencenumber) {
                    $pagepartref->setSequencenumber($pagepartref->getSequencenumber() + 1);
                    $this->getEntityManager()->persist($pagepartref);
                }
            }
        }

        $pagepartref = new PagePartRef();
        $pagepartref->setContext($context);
        $pageClassname = ClassLookup::getClass($page);
        $pagepartref->setPageEntityname($pageClassname);
        $pagepartref->setPageId($page->getId());
        $pagepartClassname = ClassLookup::getClass($pagepart);
        $pagepartref->setPagePartEntityname($pagepartClassname);
        $pagepartref->setPagePartId($pagepart->getId());
        $pagepartref->setSequencenumber($sequencenumber);
        $this->getEntityManager()->persist($pagepartref);
        $this->getEntityManager()->flush();

        return $pagepartref;
    }

    /**
     * @param string $context The string
     *
     * @return PagePartRef[]
     */
    public function getPagePartRefs(HasPagePartsInterface $page, string $context = 'main'): array
    {
        return $this->findBy([
            'pageId' => $page->getId(),
            'pageEntityname' => ClassLookup::getClass($page),
            'context' => $context,
        ], ['sequencenumber' => 'ASC']);
    }

    /**
     * @param string $context The pagepart context
     *
     * @return PagePartInterface[]
     */
    public function getPageParts(HasPagePartsInterface $page, string $context = 'main'): array
    {
        $pagepartrefs = $this->getPagePartRefs($page, $context);

        // Group pagepartrefs per type and remember the sorting order
        $types = $order = [];
        $counter = 1;
        foreach ($pagepartrefs as $pagepartref) {
            $types[$pagepartref->getPagePartEntityname()][] = $pagepartref->getPagePartId();
            $order[$pagepartref->getPagePartEntityname() . $pagepartref->getPagePartId()] = $counter;
            ++$counter;
        }

        // Fetch all the pageparts (only one query per pagepart type)
        $pageparts = [];
        foreach ($types as $classname => $ids) {
            if (!class_exists($classname)) {
                continue;
            }
            foreach ($this->getEntityManager()->getRepository($classname)->findBy(['id' => $ids]) as $pagepart) {
                if ($pagepart instanceof PagePartInterface) {
                    $pageparts[] = $pagepart;
                }
            }
        }

        // Order the pageparts
        usort($pageparts, static function (PagePartInterface $a, PagePartInterface $b) use ($order) {
            $aPosition = $order[$a::class . $a->getId()];
            $bPosition = $order[$b::class . $b->getId()];

            if ($aPosition < $bPosition) {
                return -1;
            } elseif ($aPosition > $bPosition) {
                return 1;
            }

            return 0;
        });

        return $pageparts;
    }

    /**
     * @param HasPagePartsInterface $fromPage The page from where you copy the pageparts
     * @param HasPagePartsInterface $toPage   The page to where you want to copy the pageparts
     * @param string                $context  The pagepart context
     *
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     */
    public function copyPageParts(EntityManagerInterface $em, HasPagePartsInterface $fromPage, HasPagePartsInterface $toPage, string $context = 'main'): void
    {
        $fromPageParts = $this->getPageParts($fromPage, $context);
        $sequenceNumber = 1;
        foreach ($fromPageParts as $fromPagePart) {
            $toPagePart = clone $fromPagePart;
            $toPagePart->setId(null);
            if ($toPagePart instanceof DeepCloneInterface) {
                $toPagePart->deepClone();
            }
            $em->persist($toPagePart);
            $em->flush();
            $this->addPagePart($toPage, $toPagePart, $sequenceNumber, $context, false);
            ++$sequenceNumber;
        }
    }

    /**
     * @throws NoResultException
     * @throws NonUniqueResultException
     */
    public function countPagePartsOfType(HasPagePartsInterface $page, string $pagepartClassname, ?string $context = 'main'): mixed
    {
        $em = $this->getEntityManager();
        $pageClassname = ClassLookup::getClass($page);

        $sql = 'SELECT COUNT(pp.id) FROM ' . PagePartRef::class . ' pp
                 WHERE pp.pageEntityname = :pageEntityname
                   AND pp.pageId = :pageId
                   AND pp.pagePartEntityname = :pagePartEntityname
                   AND pp.context = :context';

        return $em->createQuery($sql)
                ->setParameter('pageEntityname', $pageClassname)
                ->setParameter('pageId', $page->getId())
                ->setParameter('pagePartEntityname', $pagepartClassname)
                ->setParameter('context', $context)->getSingleScalarResult();
    }

    /**
     * Test if entity has pageparts for the specified context.
     *
     * @throws NoResultException
     * @throws NonUniqueResultException
     */
    public function hasPageParts(HasPagePartsInterface $page, string $context = 'main'): bool
    {
        $em = $this->getEntityManager();
        $pageClassname = ClassLookup::getClass($page);

        $sql = 'SELECT COUNT(pp.id) FROM ' . PagePartRef::class . ' pp
                 WHERE pp.pageEntityname = :pageEntityname
                   AND pp.pageId = :pageId
                   AND pp.context = :context';

        return 0 !== $em->createQuery($sql)
                ->setParameter('pageEntityname', $pageClassname)
                ->setParameter('pageId', $page->getId())
                ->setParameter('context', $context)->getSingleScalarResult();
    }

    /**
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     *
     * @return null|PagePartInterface
     */
    public function getPagePart(int $id, string $context, int $sequenceNumber): ?PagePartInterface
    {
        $ppRef = $this->find($id);
        if (null === $ppRef) {
            return null;
        }

        $ppRef->setContext($context);
        $ppRef->setSequenceNumber($sequenceNumber);
        $this->getEntityManager()->persist($ppRef);
        $this->getEntityManager()->flush();

        $class = $ppRef->getPagePartEntityName();
        if (null === $class || !class_exists($class)) {
            return null;
        }
        $pagePart = $this->getEntityManager()->getRepository($class)->find($ppRef->getPagePartId());

        return $pagePart instanceof PagePartInterface ? $pagePart : null;
    }
}
