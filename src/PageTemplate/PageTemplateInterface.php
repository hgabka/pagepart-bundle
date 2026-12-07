<?php

namespace Hgabka\PagePartBundle\PageTemplate;

interface PageTemplateInterface
{
    /**
     * @return string
     */
    public function getName(): ?string;

    /**
     * @return Row[]
     */
    public function getRows(): ?array;

    /**
     * @return string
     */
    public function getTemplate(): ?string;
}
