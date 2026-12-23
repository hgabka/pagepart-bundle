<?php

namespace Hgabka\PagePartBundle\PagePartAdmin;

use DateTimeImmutable;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Hgabka\PagePartBundle\Entity\PagePartRef;
use Hgabka\PagePartBundle\Event\Events;
use Hgabka\PagePartBundle\Event\PagePartEvent;
use Hgabka\PagePartBundle\Helper\HasPagePartsInterface;
use Hgabka\PagePartBundle\Helper\PagePartInterface;
use Hgabka\PagePartBundle\Repository\PagePartRefRepository;
use Hgabka\UtilsBundle\Entity\EntityInterface;
use Hgabka\UtilsBundle\Helper\ClassLookup;
use Hgabka\UtilsBundle\Helper\RequestHelper;
use InvalidArgumentException;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\Form\FormTypeInterface;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

use function array_key_exists;
use function count;
use function is_array;

/**
 * PagePartAdmin.
 */
class PagePartAdmin
{
    protected ?string $context = null;

    /** @var array<int|string, PagePartInterface> */
    protected array $pageParts = [];

    /**
     * @var PagePartRef[]
     */
    protected array $pagePartRefs = [];

    /** @var array<int|string, PagePartInterface> */
    protected array $newPageParts = [];

    /**
     * @param EntityManagerInterface $em The entity manager
     *
     * @throws InvalidArgumentException
     */
    public function __construct(
        protected PagePartAdminConfiguratorInterface $configurator,
        protected EntityManagerInterface $em,
        protected HasPagePartsInterface $page,
        ?string $context,
        protected EventDispatcherInterface $eventDispatcher,
    ) {
        if (!$page instanceof EntityInterface) {
            throw new InvalidArgumentException('Page must be an instance of EntityInterface.');
        }

        if ($context) {
            $this->context = $context;
        } else {
            if ($this->configurator->getContext()) {
                $this->context = $this->configurator->getContext();
            } else {
                $this->context = 'main';
            }
        }

        $this->initializePageParts();
    }

    public function getPage(): HasPagePartsInterface
    {
        return $this->page;
    }

    /**
     * @throws BadRequestException
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     */
    public function preBindRequest(Request $request): void
    {
        // Fetch all sub-entities that should be removed
        $subPagePartsToDelete = [];
        foreach (array_keys($request->request->all()) as $key) {
            // Example value: delete_pagepartadmin_74_tags_3
            if (preg_match('/^delete_pagepartadmin_(\\d+)_(\\w+)_(\\d+)$/i', $key, $matches)) {
                $subPagePartsToDelete[$matches[1]][] = ['name' => $matches[2], 'id' => $matches[3]];
            }
        }

        $doFlush = false;
        foreach ($this->pagePartRefs as $pagePartRef) {
            // Remove pageparts
            if ('true' === RequestHelper::get($request, $pagePartRef->getId() . '_deleted')) {
                $pagePart = $this->pageParts[$pagePartRef->getId()];
                $this->em->remove($pagePart);
                $this->em->remove($pagePartRef);

                unset($this->pageParts[$pagePartRef->getId()], $this->pagePartRefs[$pagePartRef->getId()]);

                $doFlush = true;
            }

            // Remove sub-entities from pageparts
            if (array_key_exists($pagePartRef->getId(), $subPagePartsToDelete)) {
                $pagePart = $this->pageParts[$pagePartRef->getId()];
                foreach ($subPagePartsToDelete[$pagePartRef->getId()] as $deleteInfo) {
                    // the name comes from the request: only an existing getter is called
                    $getter = 'get' . ucfirst($deleteInfo['name']);
                    if (!method_exists($pagePart, $getter)) {
                        continue;
                    }

                    foreach ($pagePart->{$getter}() as $object) {
                        // the id of the request is a text, the entity's one a number
                        if ((string) $object->getId() === (string) $deleteInfo['id']) {
                            $this->em->remove($object);
                            $doFlush = true;
                        }
                    }
                }
            }
        }

        if ($doFlush) {
            $this->em->flush();
        }

        // Create the objects for the new pageparts
        $this->newPageParts = [];
        $newRefIds = RequestHelper::get($request, $this->context . '_new');

        if (is_array($newRefIds)) {
            foreach ($newRefIds as $newId) {
                $type = RequestHelper::get($request, $this->context . '_type_' . $newId);
                // the type comes from the request: only pageparts can be created
                if (is_string($type) && is_a($type, PagePartInterface::class, true)) {
                    $this->newPageParts[$newId] = new $type();
                }
            }
        }

        // Sort pageparts again
        $sequences = RequestHelper::get($request, $this->context . '_sequence');
        if (null !== $sequences) {
            $tempPageparts = $this->pageParts;
            $this->pageParts = [];
            foreach ($sequences as $sequence) {
                // Pageparts deleted in this very request are still listed in the sequence
                if ('true' === RequestHelper::get($request, $sequence . '_deleted')) {
                    continue;
                }

                if (array_key_exists($sequence, $this->newPageParts)) {
                    $this->pageParts[$sequence] = $this->newPageParts[$sequence];
                } elseif (array_key_exists($sequence, $tempPageparts)) {
                    $this->pageParts[$sequence] = $tempPageparts[$sequence];
                } elseif (is_numeric($sequence)) {
                    $pagePart = $this->getPagePart((int) $sequence, (int) array_search($sequence, $sequences, true) + 1);
                    if (null !== $pagePart) {
                        $this->pageParts[(int) $sequence] = $pagePart;
                    }
                }
            }

            unset($tempPageparts);
        }
    }

    public function bindRequest(Request $request): void
    {
    }

    public function adaptForm(FormBuilderInterface $formbuilder): void
    {
        $data = $formbuilder->getData();

        foreach ($this->pageParts as $pagePartRefId => $pagePart) {
            $data['pagepartadmin_' . $pagePartRefId] = $pagePart;
            /** @var class-string<FormTypeInterface> $adminType */
            $adminType = $pagePart->getDefaultAdminType();
            $formbuilder->add('pagepartadmin_' . $pagePartRefId, $adminType, ['config' => $this->getConfig()]);
        }

        foreach ($this->newPageParts as $newPagePartRefId => $newPagePart) {
            $data['pagepartadmin_' . $newPagePartRefId] = $newPagePart;
            /** @var class-string<FormTypeInterface> $newAdminType */
            $newAdminType = $newPagePart->getDefaultAdminType();
            $formbuilder->add('pagepartadmin_' . $newPagePartRefId, $newAdminType, ['config' => $this->getConfig()]);
        }

        $formbuilder->setData($data);
    }

    /**
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     * @throws BadRequestException
     */
    public function persist(Request $request): void
    {
        /** @var PagePartRefRepository $ppRefRepo */
        $ppRefRepo = $this->em->getRepository(PagePartRef::class);

        // Add new pageparts on the correct position + Re-order and save pageparts if needed
        $sequences = RequestHelper::get($request, $this->context . '_sequence');

        $sequencescount = $sequences ? count($sequences) : 0;
        for ($i = 0; $i < $sequencescount; ++$i) {
            $pagePartRefId = $sequences[$i];
            $pagePart = null;

            if (array_key_exists($pagePartRefId, $this->newPageParts)) {
                $pagePart = $this->newPageParts[$pagePartRefId];
                $this->em->persist($pagePart);
                $this->em->flush();

                $newRef = $ppRefRepo->addPagePart($this->page, $pagePart, $i + 1, $this->context, false);
                $this->applySchedule($newRef, $request, (string) $pagePartRefId);
            } elseif (array_key_exists($pagePartRefId, $this->pagePartRefs)) {
                $pagePartRef = $this->pagePartRefs[$pagePartRefId];
                if ($pagePartRef->getSequencenumber() !== ($i + 1)) {
                    $pagePartRef->setSequencenumber($i + 1);
                    $pagePartRef->setContext($this->context);
                    $this->em->persist($pagePartRef);
                }
                $this->applySchedule($pagePartRef, $request, (string) $pagePartRefId);
                $pagePart = $pagePartRef->getPagePart($this->em);
            }

            if (null !== $pagePart) {
                $this->eventDispatcher->dispatch(
                    new PagePartEvent($pagePart),
                    Events::POST_PERSIST,
                );
            }
        }
    }

    /**
     * The ref of an existing pagepart (by the id of the ref); null for a new one.
     */
    public function getPagePartRef(int|string $refId): ?PagePartRef
    {
        return $this->pagePartRefs[$refId] ?? null;
    }

    public function getContext(): ?string
    {
        return $this->context;
    }

    /**
     * This getter returns an array holding info on page part types that can be added to the page.
     * The types are filtererd here, based on the amount of page parts of a certain type that can be added to the page.
     */
    /**
     * @throws NoResultException
     * @throws NonUniqueResultException
     *
     * @return list<array<string, mixed>>
     */
    public function getPossiblePagePartTypes(): array
    {
        $possiblePPTypes = $this->configurator->getPossiblePagePartTypes();
        $result = [];

        // filter page part types that can only be added x times to the page context.
        // to achieve this, provide a 'pagelimit' parameter when adding the pp type in your PagePartAdminConfiguration
        if (!empty($possiblePPTypes)) {
            foreach ($possiblePPTypes as $possibleTypeData) {
                if (array_key_exists('pagelimit', $possibleTypeData)) {
                    $pageLimit = $possibleTypeData['pagelimit'];
                    /** @var PagePartRefRepository $entityRepository */
                    $entityRepository = $this->em->getRepository(PagePartRef::class);
                    $formPPCount = $entityRepository->countPagePartsOfType(
                        $this->page,
                        $possibleTypeData['class'],
                        $this->configurator->getContext(),
                    );
                    if ($formPPCount < $pageLimit) {
                        $result[] = $possibleTypeData;
                    }
                } else {
                    $result[] = $possibleTypeData;
                }
            }
        }

        return $result;
    }

    public function getName(): ?string
    {
        return $this->configurator->getName();
    }

    /**
     * @return null|array<string, mixed>
     */
    public function getConfig(): ?array
    {
        return $this->configurator->getConfig();
    }

    /**
     * @return array<int|string, PagePartInterface>
     */
    public function getPagePartMap(): array
    {
        return $this->pageParts;
    }

    public function getType(PagePartInterface $pagepart): string
    {
        $possiblePagePartTypes = $this->configurator->getPossiblePagePartTypes();
        foreach ($possiblePagePartTypes ?? [] as $pageparttype) {
            if ($pageparttype['class'] === ClassLookup::getClass($pagepart)) {
                return $pageparttype['name'];
            }
        }

        return 'no name';
    }

    /**
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     *
     * @return null|PagePartInterface
     */
    public function getPagePart(int $id, int $sequenceNumber): ?PagePartInterface
    {
        /** @var PagePartRefRepository $ppRefRepo */
        $ppRefRepo = $this->em->getRepository(PagePartRef::class);

        return $ppRefRepo->getPagePart($id, $this->context, $sequenceNumber);
    }

    public function getClassName(object $pagepart): string
    {
        return $pagepart::class;
    }

    /**
     * Takes the schedule of the pagepart from the request ("{context}_visible_from_{id}", "{context}_visible_until_{id}",
     * values like 2026-12-24T08:00). A missing field leaves the ref untouched, an empty one clears it, and an
     * unreadable value or an end that is not after the start is ignored (the form checks it before sending).
     */
    private function applySchedule(PagePartRef $ref, Request $request, string $id): void
    {
        $from = RequestHelper::get($request, $this->context . '_visible_from_' . $id);
        $until = RequestHelper::get($request, $this->context . '_visible_until_' . $id);
        if (!is_string($from) || !is_string($until)) {
            return;
        }

        $fromDate = '' === trim($from) ? null : DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', trim($from));
        $untilDate = '' === trim($until) ? null : DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', trim($until));
        if (false === $fromDate || false === $untilDate) {
            return;
        }
        if (null !== $fromDate && null !== $untilDate && $untilDate <= $fromDate) {
            return;
        }

        if ($ref->getVisibleFrom()?->getTimestamp() === $fromDate?->getTimestamp() && $ref->getVisibleUntil()?->getTimestamp() === $untilDate?->getTimestamp()) {
            return;
        }

        $ref->setVisibleFrom($fromDate)->setVisibleUntil($untilDate);
        $this->em->persist($ref);
    }

    /**
     * Get all pageparts from the database, and store them.
     */
    private function initializePageParts(): void
    {
        // Get all the pagepartrefs
        /** @var PagePartRefRepository $ppRefRepo */
        $ppRefRepo = $this->em->getRepository(PagePartRef::class);
        $ppRefs = $ppRefRepo->getPagePartRefs($this->page, $this->context);

        // Group pagepartrefs per type
        $types = [];
        foreach ($ppRefs as $pagePartRef) {
            $types[$pagePartRef->getPagePartEntityname()][] = $pagePartRef->getPagePartId();
            $this->pagePartRefs[$pagePartRef->getId()] = $pagePartRef;
        }

        // Fetch all the pageparts (only one query per pagepart type)
        /** @var list<PagePartInterface> $pageParts */
        $pageParts = [];
        foreach ($types as $classname => $ids) {
            if (!class_exists($classname)) {
                continue;
            }
            foreach ($this->em->getRepository($classname)->findBy(['id' => $ids]) as $pagePart) {
                if ($pagePart instanceof PagePartInterface) {
                    $pageParts[] = $pagePart;
                }
            }
        }

        // Link the pagepartref to the pagepart
        foreach ($this->pagePartRefs as $pagePartRef) {
            foreach ($pageParts as $key => $pagePart) {
                if (ClassLookup::getClass($pagePart) === $pagePartRef->getPagePartEntityname()
                    && (int) $pagePart->getId() === (int) $pagePartRef->getPagePartId()
                ) {
                    $this->pageParts[$pagePartRef->getId()] = $pagePart;
                    unset($pageParts[$key]);

                    break;
                }
            }
        }
    }
}
