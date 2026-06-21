<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\DependencyInjection\Compiler;

use Hexis\SymfonyStyleHtmlBundle\DependencyInjection\HexisSymfonyStyleHtmlExtension;
use Hexis\SymfonyStyleHtmlBundle\Theme\ThemeRegistry;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Collects all services tagged as themes and injects them into the
 * {@see ThemeRegistry} constructor.
 */
final class ThemePass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(ThemeRegistry::class)) {
            return;
        }

        $references = [];
        foreach (array_keys($container->findTaggedServiceIds(HexisSymfonyStyleHtmlExtension::THEME_TAG)) as $id) {
            $references[] = new Reference($id);
        }

        $container->findDefinition(ThemeRegistry::class)->setArgument(0, $references);
    }
}
