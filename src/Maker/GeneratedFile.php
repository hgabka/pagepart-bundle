<?php

namespace Hgabka\PagePartBundle\Maker;

/**
 * A file the maker writes: the path from the project root and the whole content.
 */
final readonly class GeneratedFile
{
    public function __construct(public string $path, public string $contents)
    {
    }
}
