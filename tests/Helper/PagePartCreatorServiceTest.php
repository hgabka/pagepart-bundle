<?php

namespace Hgabka\PagePartBundle\Tests\Helper;

use Closure;
use Hgabka\PagePartBundle\Helper\Services\PagePartCreatorService;
use PHPUnit\Framework\TestCase;

/**
 * @coversNothing
 */
class PagePartCreatorServiceTest extends TestCase
{
    public function testTheCreatorArgumentsAreAClosureThatBuildsThePagePart(): void
    {
        $creator = new PagePartCreatorService()->getCreatorArgumentsForPagePartAndProperties(CreatedByClosure::class, ['setName' => 'Kim']);

        $this->assertInstanceOf(Closure::class, $creator);
        $pagePart = $creator();
        $this->assertInstanceOf(CreatedByClosure::class, $pagePart);
        $this->assertSame('Kim', $pagePart->name);
    }
}

class CreatedByClosure
{
    public ?string $name = null;

    public function setName(string $name): void
    {
        $this->name = $name;
    }
}
