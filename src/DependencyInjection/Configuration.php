<?php

namespace Hgabka\PagePartBundle\DependencyInjection;

use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Config\Definition\Builder\ArrayNodeDefinition;
use Symfony\Component\Config\Definition\Builder\NodeDefinition;
use Symfony\Component\Config\Definition\Builder\NodeParentInterface;
use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\Config\Definition\NodeInterface;

use function is_array;

/**
 * This is the class that validates and merges configuration from your app/config files.
 *
 * To learn more see {@link http://symfony.com/doc/current/cookbook/bundles/extension.html#cookbook-bundles-extension-config-class}
 */
readonly class Configuration implements ConfigurationInterface
{
    /**
     * {@inheritdoc}
     *
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('hgabka_page_part');
        $root = $treeBuilder->getRootNode();
        $root->children()
            ->booleanNode('extended_pagepart_chooser')
                ->defaultFalse()
            ->end();

        /** @var ArrayNodeDefinition $pageparts */
        $pageparts = $root->children()->arrayNode('pageparts')->prototype('array');
        $pageparts->children()->scalarNode('name')->isRequired();
        $pageparts->children()->scalarNode('context')->isRequired();
        $pageparts->children()->scalarNode('extends');
        $pageparts->children()->scalarNode('widget_template');

        /** @var ArrayNodeDefinition $types */
        $types = $pageparts->children()->arrayNode('types')->defaultValue([])->prototype('array');
        $types->children()->scalarNode('name')->isRequired();
        $types->children()->scalarNode('class')->isRequired();
        $types->children()->scalarNode('preview');
        $types->children()->scalarNode('description');
        $types->children()->scalarNode('pagelimit');

        // *************************************************************************************************************

        /** @var ArrayNodeDefinition $pagetemplates */
        $pagetemplates = $root->children()->arrayNode('pagetemplates')->defaultValue([])->prototype('array');

        $pagetemplates->children()->scalarNode('template')->isRequired();
        $pagetemplates->children()->scalarNode('name')->isRequired();

        /** @var ArrayNodeDefinition $rows */
        $rows = $pagetemplates->children()->arrayNode('rows')->prototype('array');

        /** @var ArrayNodeDefinition $regions */
        $regions = $rows->children()->arrayNode('regions')->prototype('array');

        // no subregions this way, sorry. feel free to implement it: https://gist.github.com/Lumbendil/3249173
        $regions
            ->children()
                ->scalarNode('name')->end()
                ->scalarNode('span')->defaultValue(12)->end()
                ->scalarNode('template')->end()
                ->variableNode('rows')
                    ->validate()->ifTrue(static function ($element) { return !is_array($element); })->thenInvalid('The rows element must be an array.')->end()
                    ->validate()->always(function ($children) {
                        array_walk($children, $this->evaluateRows(...));

                        return $children;
                    })->end()
                ->end()
            ->end();

        return $treeBuilder;
    }

    /**
     * @throws InvalidConfigurationException
     * @throws RuntimeException
     */
    protected function evaluateRows(mixed &$child, int|string $name): void
    {
        $child = $this->getRowNode((string) $name)->finalize($child);
    }

    /**
     * @throws RuntimeException
     */
    protected function getRowNode(string $name = ''): NodeInterface
    {
        $treeBuilder = new TreeBuilder($name);
        $definition = $treeBuilder->getRootNode();
        $this->buildRowNode($definition);

        return $definition->getNode(true);
    }

    /**
     * @throws RuntimeException
     */
    protected function buildRowNode(NodeDefinition $node): NodeDefinition
    {
        return $node
                ->validate()->always(function ($children) {
                    array_walk($children, $this->evaluateRegions(...));

                    return $children;
                })
            ->end();
    }

    /**
     * @throws InvalidConfigurationException
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    protected function evaluateRegions(mixed &$child, int|string $name): void
    {
        $child = $this->getRegionNode((string) $name)->finalize($child);
    }

    /**
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    protected function getRegionNode(string $name = ''): NodeInterface
    {
        $treeBuilder = new TreeBuilder($name);
        $definition = $treeBuilder->getRootNode();
        $this->buildRegionNode($definition);

        return $definition->getNode(true);
    }

    /**
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    protected function buildRegionNode(ArrayNodeDefinition $node): ?NodeParentInterface
    {
        return $node
            ->children()
                ->scalarNode('name')->isRequired()->end()
                ->scalarNode('span')->defaultValue(12)->end()
                ->variableNode('rows')
                    ->validate()->ifTrue(static function ($element) { return !is_array($element); })->thenInvalid('The rows element must be an array.')->end()
                    ->validate()->always(function ($children) {
                        array_walk($children, $this->evaluateRows(...));

                        return $children;
                    })->end()
                ->end()
            ->end();
    }
}
