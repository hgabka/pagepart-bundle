<?php

namespace Hgabka\PagePartBundle\PageTemplate;

interface PageTemplateInterface
{
    public function getName(): ?string;

    /**
     * @return Row[]|null
     */
    public function getRows(): ?array;

    public function getTemplate(): ?string;
}
