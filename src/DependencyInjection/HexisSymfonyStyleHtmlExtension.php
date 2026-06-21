<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\DependencyInjection;

use Hexis\SymfonyStyleHtmlBundle\Theme\ThemeInterface;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\PhpFileLoader;
use Symfony\Component\HttpKernel\DependencyInjection\Extension;

/**
 * Loads bundle services, exposes the processed configuration as container
 * parameters, and registers theme autoconfiguration so any service implementing
 * {@see ThemeInterface} is tagged for the {@see \Hexis\SymfonyStyleHtmlBundle\Theme\ThemeRegistry}.
 */
final class HexisSymfonyStyleHtmlExtension extends Extension
{
    public const THEME_TAG = 'hexis_symfony_style_html.theme';

    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $loader = new PhpFileLoader($container, new FileLocator(__DIR__ . '/../../config'));
        $loader->load('services.php');

        $container->registerForAutoconfiguration(ThemeInterface::class)
            ->addTag(self::THEME_TAG);

        $container->setParameter('hexis_symfony_style_html.default_format', $config['default_format']);
        $container->setParameter('hexis_symfony_style_html.default_theme', $config['default_theme']);
        $container->setParameter('hexis_symfony_style_html.register_global_option', $config['register_global_option']);
        $container->setParameter('hexis_symfony_style_html.option_name', $config['option_name']);
        $container->setParameter('hexis_symfony_style_html.stream_to_output', $config['stream_to_output']);
        $container->setParameter('hexis_symfony_style_html.document.inline_css', $config['document']['inline_css']);
    }

    public function getAlias(): string
    {
        return 'hexis_symfony_style_html';
    }
}
