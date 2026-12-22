<?php

namespace Hgabka\PagePartBundle\Twig\Extension;

use Exception;
use Hgabka\PagePartBundle\Helper\HasPageTemplateInterface;
use Hgabka\PagePartBundle\PageTemplate\PageTemplateConfigurationService;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * PagePartTwigExtension.
 */
class PageTemplateTwigExtension extends AbstractExtension
{
    public function __construct(private readonly PageTemplateConfigurationService $templateConfiguration)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('render_pagetemplate', $this->renderPageTemplate(...), ['needs_environment' => true, 'needs_context' => true, 'is_safe' => ['html']]),
            new TwigFunction('getpagetemplate', $this->getPageTemplate(...)),
            new TwigFunction('render_pagetemplate_configuration', $this->renderPageTemplateConfiguration(...), ['needs_environment' => true, 'needs_context' => true, 'is_safe' => ['html']]),
        ];
    }

    /**
     * @param array<string, mixed> $twigContext
     * @param array<string, mixed> $parameters
     *
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     * @throws Exception
     */
    public function renderPageTemplate(Environment $env, array $twigContext, HasPageTemplateInterface $page, array $parameters = []): string
    {
        $pageTemplates = $this->templateConfiguration->getPageTemplates($page);

        $pageTemplate = $pageTemplates[$this->getPageTemplate($page)];

        $template = $env->load($pageTemplate->getTemplate());

        return $template->render(array_merge($parameters, $twigContext));
    }

    /**
     * @throws Exception
     */
    public function getPageTemplate(HasPageTemplateInterface $page): ?string
    {
        return $this->templateConfiguration->findOrCreateFor($page)->getPageTemplate();
    }

    /**
     * @param array<string, mixed> $twigContext
     * @param array<string, mixed> $parameters
     *
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     * @throws Exception
     */
    public function renderPageTemplateConfiguration(Environment $env, array $twigContext, HasPageTemplateInterface $page, array $parameters = []): string
    {
        $pageTemplates = $this->templateConfiguration->getPageTemplates($page);

        $pageTemplate = $pageTemplates[$this->getPageTemplate($page)];

        $template = $env->load($parameters['template']);

        return $template->render(array_merge(['pageTemplate' => $pageTemplate], $twigContext));
    }

    public function getName(): string
    {
        return 'pagetemplate_twig_extension';
    }
}
