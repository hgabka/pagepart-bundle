<?php

namespace Hgabka\PagePartBundle\Twig\Extension;

use Hgabka\PagePartBundle\PagePartAdmin\PagePartAdmin;
use Symfony\Component\Form\FormView;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * PagePartAdminTwigExtension.
 */
class PagePartAdminTwigExtension extends AbstractExtension
{
    public function __construct(private readonly bool $usesExtendedPagePartChooser = false)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('pagepartadmin_widget', $this->renderWidget(...), ['needs_environment' => true, 'is_safe' => ['html']]),
        ];
    }

    /**
     * Renders the HTML for a given pagepart.
     *
     * Example usage in Twig:
     *
     *     {{ pagepartadmin_widget(ppAdmin) }}
     *
     * You can pass options during the call:
     *
     *     {{ pagepartadmin_widget(ppAdmin, {'attr': {'class': 'foo'}}) }}
     *
     *     {{ pagepartadmin_widget(ppAdmin, {'separator': '+++++'}) }}
     *
     * @param PagePartAdmin        $ppAdmin    The pagepart admin to render
     * @param null|FormView        $form       The form
     * @param array<string, mixed> $parameters Additional variables passed to the template
     *
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     *
     * @return string The html markup
     */
    public function renderWidget(Environment $env, PagePartAdmin $ppAdmin, ?FormView $form = null, array $parameters = [], ?string $templateName = null): string
    {
        if (null === $templateName) {
            $templateName = '@HgabkaPagePart/PagePartAdminTwigExtension/widget.html.twig';
        }

        $template = $env->load($templateName);

        return $template->render(array_merge($parameters, [
            'pagepartadmin' => $ppAdmin,
            'page' => $ppAdmin->getPage(),
            'form' => $form,
            'extended' => $this->usesExtendedPagePartChooser,
            'config' => $ppAdmin->getConfig(),
        ]));
    }
}
