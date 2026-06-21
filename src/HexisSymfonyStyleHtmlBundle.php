<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle;

use Hexis\SymfonyStyleHtmlBundle\DependencyInjection\Compiler\ThemePass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Bundle\Bundle;

/**
 * Bundle entry point.
 *
 * Register in `config/bundles.php`:
 *
 *   return [
 *       Hexis\SymfonyStyleHtmlBundle\HexisSymfonyStyleHtmlBundle::class => ['all' => true],
 *   ];
 *
 * The parent {@see Bundle} auto-discovers the container extension at
 * {@see \Hexis\SymfonyStyleHtmlBundle\DependencyInjection\HexisSymfonyStyleHtmlExtension}
 * by stripping the "Bundle" suffix from this class's short name.
 *
 * Classic Bundle/Extension/Configuration style is used deliberately (not
 * AbstractBundle) to keep support down to Symfony 5.4.
 */
final class HexisSymfonyStyleHtmlBundle extends Bundle
{
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(new ThemePass());
    }

    /**
     * Point resource resolution (`@HexisSymfonyStyleHtmlBundle/...`) at the bundle
     * root rather than src/, since config/ and Resources/ live there.
     */
    public function getPath(): string
    {
        return \dirname(__DIR__);
    }
}
