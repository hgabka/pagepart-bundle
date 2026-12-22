<?php

namespace Hgabka\PagePartBundle\PagePartAdmin;

use Doctrine\ORM\EntityManagerInterface;
use Hgabka\PagePartBundle\Helper\HasPagePartsInterface;
use InvalidArgumentException;
use Symfony\Contracts\EventDispatcher\EventDispatcherInterface;

/**
 * PagePartAdminFactory.
 */
readonly class PagePartAdminFactory
{
    /**
     * Constructor.
     */
    public function __construct(private EventDispatcherInterface $eventDispatcher)
    {
    }

    /**
     * @param EntityManagerInterface $em The entity manager
     *
     * @throws InvalidArgumentException
     */
    public function createList(PagePartAdminConfiguratorInterface $configurator, EntityManagerInterface $em, HasPagePartsInterface $page, ?string $context = null): PagePartAdmin
    {
        return new PagePartAdmin($configurator, $em, $page, $context, $this->eventDispatcher);
    }
}
