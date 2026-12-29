<?php

namespace Hgabka\PagePartBundle\Tests\Twig;

use Doctrine\ORM\EntityManager;
use Hgabka\PagePartBundle\Entity\PageTemplateConfiguration;
use Hgabka\PagePartBundle\Helper\HasPageTemplateInterface;
use Hgabka\PagePartBundle\PageTemplate\PageTemplateConfigurationService;
use Hgabka\PagePartBundle\PageTemplate\PageTemplateInterface;
use Hgabka\PagePartBundle\Twig\Extension\PagePartTwigExtension;
use Hgabka\PagePartBundle\Twig\Extension\PageTemplateTwigExtension;
use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\TwigFunction;

/**
 * @coversNothing
 */
class TwigExtensionsTest extends TestCase
{
    public function testEveryTwigFunctionHasACallableThatTwigCanUse(): void
    {
        $extensions = [
            new PagePartTwigExtension($this->createStub(EntityManager::class)),
            new PageTemplateTwigExtension($this->createStub(PageTemplateConfigurationService::class)),
        ];

        $names = [];
        foreach ($extensions as $extension) {
            foreach ($extension->getFunctions() as $function) {
                /** @var TwigFunction $function */
                $this->assertTrue(is_callable($function->getCallable()), $function->getName() . ' has no usable callable');
                $names[] = $function->getName();
            }
        }

        // getpageparts is used by the TocPagePart view
        $this->assertContains('getpageparts', $names);
    }

    public function testThePageTemplateConfigurationIsRenderedWithTheTwigEnvironment(): void
    {
        $page = $this->createStub(HasPageTemplateInterface::class);
        $template = $this->createStub(PageTemplateInterface::class);
        $configuration = new PageTemplateConfiguration()->setPageTemplate('home');

        $service = $this->createStub(PageTemplateConfigurationService::class);
        $service->method('getPageTemplates')->willReturn(['home' => $template]);
        $service->method('findOrCreateFor')->willReturn($configuration);

        $twig = new Environment(new ArrayLoader(['config.html.twig' => 'template: {{ pageTemplate is defined ? "yes" : "no" }}, x={{ x }}']));

        $html = new PageTemplateTwigExtension($service)->renderPageTemplateConfiguration($twig, ['x' => 5], $page, ['template' => 'config.html.twig']);

        $this->assertSame('template: yes, x=5', $html);
    }
}
