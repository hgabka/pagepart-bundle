<?php

namespace Hgabka\PagePartBundle\Twig\Extension;

use Doctrine\ORM\EntityManager;
use Hgabka\PagePartBundle\Entity\PagePartRef;
use Hgabka\PagePartBundle\Helper\HasPagePartsInterface;
use Hgabka\PagePartBundle\Helper\PagePartInterface;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

/**
 * PagePartTwigExtension.
 */
class PagePartTwigExtension extends AbstractExtension
{
    public function __construct(protected EntityManager $em)
    {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('render_pageparts', $this->renderPageParts(...), ['needs_environment' => true, 'needs_context' => true, 'is_safe' => ['html']]),
            new TwigFunction('getpageparts', $this->getPageParts(...)),
        ];
    }

    /**
     * @param array<string, mixed> $twigContext
     * @param string               $contextName The pagepart context
     * @param array<string, mixed> $parameters  Some extra parameters
     *
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function renderPageParts(Environment $env, array $twigContext, HasPagePartsInterface $page, string $contextName = 'main', array $parameters = []): string
    {
        $template = $env->load('@HgabkaPagePart/PagePartTwigExtension/widget.html.twig');
        $pageparts = $this->getPageParts($page, $contextName);
        $newTwigContext = array_merge($parameters, [
            'pageparts' => $pageparts,
            'page' => $page,
        ]);
        $newTwigContext = array_merge($newTwigContext, $twigContext);

        return $template->render($newTwigContext);
    }

    /**
     * @param string $context The pagepart context
     *
     * @return PagePartInterface[]
     */
    public function getPageParts(HasPagePartsInterface $page, string $context = 'main'): array
    {
        return $this->em->getRepository(PagePartRef::class)->getPageParts($page, $context);
    }
}
