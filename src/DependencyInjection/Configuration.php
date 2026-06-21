<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\DependencyInjection;

use Symfony\Component\Config\Definition\Builder\TreeBuilder;
use Symfony\Component\Config\Definition\ConfigurationInterface;

/**
 * Bundle configuration tree.
 *
 * Example:
 *
 *   hexis_symfony_style_html:
 *       default_format: ansi          # ansi|html|plain - format used when no --output-style is given
 *       default_theme: default        # registered theme name used for HTML output
 *       register_global_option: true  # listener adds --output-style to every command
 *       option_name: output-style     # the global option name
 *       stream_to_output: true        # HtmlStyle also writes raw HTML to the console output
 *       document:
 *           inline_css: true          # embed the theme CSS in getDocument() output
 */
final class Configuration implements ConfigurationInterface
{
    public function getConfigTreeBuilder(): TreeBuilder
    {
        $treeBuilder = new TreeBuilder('hexis_symfony_style_html');
        $root = $treeBuilder->getRootNode();

        $root
            ->children()
                ->enumNode('default_format')
                    ->info('Output format used when no --output-style option is passed.')
                    ->values(['ansi', 'html', 'plain'])
                    ->defaultValue('ansi')
                ->end()
                ->scalarNode('default_theme')
                    ->info('Name of the registered theme used to style HTML output.')
                    ->defaultValue('default')
                    ->cannotBeEmpty()
                ->end()
                ->booleanNode('register_global_option')
                    ->info('When true, a console listener adds the global output-style option to every command.')
                    ->defaultTrue()
                ->end()
                ->scalarNode('option_name')
                    ->info('Name of the global option added to commands (also accepts --display-html as an alias).')
                    ->defaultValue('output-style')
                    ->cannotBeEmpty()
                ->end()
                ->booleanNode('stream_to_output')
                    ->info('When true, HtmlStyle writes raw HTML to the underlying console output as well as buffering it.')
                    ->defaultTrue()
                ->end()
                ->arrayNode('document')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->booleanNode('inline_css')
                            ->info('Embed the resolved theme CSS inside the <head> of getDocument() output.')
                            ->defaultTrue()
                        ->end()
                    ->end()
                ->end()
            ->end();

        return $treeBuilder;
    }
}
