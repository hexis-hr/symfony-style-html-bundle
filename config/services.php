<?php

declare(strict_types=1);

use Hexis\SymfonyStyleHtmlBundle\Command\StyleHtmlDemoCommand;
use Hexis\SymfonyStyleHtmlBundle\Document\DocumentRenderer;
use Hexis\SymfonyStyleHtmlBundle\EventListener\ConsoleStyleListener;
use Hexis\SymfonyStyleHtmlBundle\Factory\StyleFactory;
use Hexis\SymfonyStyleHtmlBundle\Theme\DefaultTheme;
use Hexis\SymfonyStyleHtmlBundle\Theme\ThemeRegistry;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

return static function (ContainerConfigurator $container): void {
    $services = $container->services();

    // Themes (the ThemePass fills the registry's first argument with tagged themes).
    $services->set(DefaultTheme::class)
        ->tag('hexis_symfony_style_html.theme');

    $services->set(ThemeRegistry::class)
        ->args([[], '%hexis_symfony_style_html.default_theme%'])
        ->public();

    $services->set(DocumentRenderer::class)
        ->args([
            service(ThemeRegistry::class),
            '%hexis_symfony_style_html.document.inline_css%',
        ])
        ->public();

    // Central, decoratable style seam.
    $services->set(StyleFactory::class)
        ->args([
            service(DocumentRenderer::class),
            '%hexis_symfony_style_html.default_theme%',
            '%hexis_symfony_style_html.stream_to_output%',
        ])
        ->public();

    // Adds the global --output-style option and injects styles into StyleAware commands.
    $services->set(ConsoleStyleListener::class)
        ->args([
            service(StyleFactory::class),
            '%hexis_symfony_style_html.register_global_option%',
            '%hexis_symfony_style_html.option_name%',
            '%hexis_symfony_style_html.default_format%',
        ])
        ->tag('kernel.event_subscriber');

    // Kitchen-sink demo command.
    $services->set(StyleHtmlDemoCommand::class)
        ->tag('console.command');
};
