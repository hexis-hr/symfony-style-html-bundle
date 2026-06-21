<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\Tests\Integration;

use Hexis\SymfonyStyleHtmlBundle\HexisSymfonyStyleHtmlBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;

/**
 * Minimal kernel for integration testing the bundle. Version-guarded framework
 * config keeps it booting on Symfony 5.4 through 8.
 */
final class TestKernel extends Kernel
{
    public function registerBundles(): iterable
    {
        return [
            new FrameworkBundle(),
            new HexisSymfonyStyleHtmlBundle(),
        ];
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(static function (ContainerBuilder $container): void {
            $framework = [
                'secret' => 'test',
                'http_method_override' => false,
                'test' => true,
                'php_errors' => ['log' => true],
            ];

            if (Kernel::VERSION_ID >= 60400) {
                $framework['handle_all_throwables'] = true;
            }

            $container->loadFromExtension('framework', $framework);
        });
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir() . '/hexis-symfony-style-html-bundle/cache/' . $this->environment;
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir() . '/hexis-symfony-style-html-bundle/log';
    }
}
