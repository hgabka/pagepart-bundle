<?php

namespace Hgabka\PagePartBundle\DependencyInjection;

use Exception;
use Hgabka\PagePartBundle\Api\PagePartNormalizerInterface;
use Symfony\Bundle\MakerBundle\Maker\AbstractMaker;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Loader;

/**
 * This is the class that loads and manages your bundle configuration.
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html}
 */
class HgabkaPagePartExtension extends Extension
{
    /**
     * {@inheritdoc}
     *
     * @throws Exception
     */
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configs = $this->processConfiguration(new Configuration(), $configs);
        $loader = new Loader\YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');

        // the makers need the MakerBundle, a development dependency of the project
        if (class_exists(AbstractMaker::class)) {
            $loader->load('maker.yaml');
        }

        $container->registerForAutoconfiguration(PagePartNormalizerInterface::class)->addTag('hgabka_pagepart.normalizer');

        $container->setParameter('hgabka_page_part.extended', $configs['extended_pagepart_chooser']);
        $container->setParameter('hgabka_page_part.page_parts_presets', $configs['pageparts']);
        $container->setParameter('hgabka_page_part.page_templates_presets', $configs['pagetemplates']);
    }
}
