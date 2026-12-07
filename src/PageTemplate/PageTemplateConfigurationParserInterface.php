<?php

namespace Hgabka\PagePartBundle\PageTemplate;

interface PageTemplateConfigurationParserInterface
{
    public function parse($name): PageTemplateInterface;
}
