<?php

namespace Hgabka\PagePartBundle\Event;

use Hgabka\PagePartBundle\Helper\PagePartInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Contracts\EventDispatcher\Event;

/**
 * PagePartEvent.
 */
class PagePartEvent extends Event
{
    /**
     * @var PagePartInterface
     */
    protected $pagePart;

    /**
     * @var Response
     */
    private $response;

    /**
     * PagePartEvent constructor.
     */
    public function __construct(PagePartInterface $pagePart)
    {
        $this->pagePart = $pagePart;
    }

    public function getPagePart(): PagePartInterface
    {
        return $this->pagePart;
    }

    public function setPagePart(PagePartInterface $pagePart): void
    {
        $this->pagePart = $pagePart;
    }

    public function getResponse(): ?Response
    {
        return $this->response;
    }

    public function setResponse(Response $response): void
    {
        $this->response = $response;
    }
}
