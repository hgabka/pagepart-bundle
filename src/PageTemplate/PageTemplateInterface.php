<?php

namespace Hgabka\PagePartBundle\PageTemplate;

interface PageTemplateInterface
{
    public function getName(): ?string;

    /**
     * @return null|Row[]
     */
    public function getRows(): ?array;

    public function getTemplate(): ?string;
}
