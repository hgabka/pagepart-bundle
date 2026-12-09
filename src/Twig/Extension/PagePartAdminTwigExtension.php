<?php

namespace Hgabka\PagePartBundle\Twig\Extension;

use Hgabka\PagePartBundle\PagePartAdmin\PagePartAdmin;
use Symfony\Component\Form\FormView;
use Twig\Environment;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * PagePartAdminTwigExtension.
 */
class PagePartAdminTwigExtension extends AbstractExtension
{
    private bool $usesExtendedPagePartChooser = false;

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
     * @param PagePartAdmin $ppAdmin    The pagepart admin to render
     * @param null|FormView $form       The form
     * @param array         $parameters Additional variables passed to the template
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

    /**
     * Get usesExtendedPagePartChooser.
     */
    public function getUsesExtendedPagePartChooser(): bool
    {
        return $this->usesExtendedPagePartChooser;
    }

    /**
     * Set usesExtendedPagePartChooser.
     */
    public function setUsesExtendedPagePartChooser(bool $usesExtendedPagePartChooser): void
    {
        $this->usesExtendedPagePartChooser = $usesExtendedPagePartChooser;
    }
}
