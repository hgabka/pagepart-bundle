<?php

namespace Hgabka\PagePartBundle\Helper;

/**
 * An interface for something that contains pageparts.
 */
interface HasPagePartsInterface
{
    public function getId(): ?int;

    /**
     * @return array<mixed> configurators or the names of configured ones (the reader refuses anything else)
     */
    public function getPagePartAdminConfigurations(): array;
}
