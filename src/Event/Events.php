<?php

namespace Hgabka\PagePartBundle\Event;

/**
 * Events.
 */
readonly class Events
{
    /**
     * The postPersist event occurs for a given pagePart, after the pagePart is persisted.
     *
     * @var string
     */
    public const string POST_PERSIST = 'hgabka_pagepart.postPersist';
}
