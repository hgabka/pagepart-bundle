<?php

namespace Hgabka\PagePartBundle\PageTemplate;

interface PageTemplateInterface
{
    /**
     * @return string|null
     */
    public function getName(): ?string;

    /**
     * @return Row[]|null
     */
    public function getRows(): ?array;

    /**
     * @return string|null
     */
    public function getTemplate(): ?string;
}
