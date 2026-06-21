<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\Tests\Integration;

use Hexis\SymfonyStyleHtmlBundle\Factory\StyleFactory;
use Hexis\SymfonyStyleHtmlBundle\Style\HtmlStyle;
use Hexis\SymfonyStyleHtmlBundle\Theme\ThemeRegistry;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

final class BundleIntegrationTest extends KernelTestCase
{
    protected function tearDown(): void
    {
        parent::tearDown();

        // The booted kernel registers an exception handler that PHPUnit 11 flags
        // as "not removed"; restore it so the test is not marked risky.
        restore_exception_handler();
    }

    public function testFactoryAndThemeRegistryAreWired(): void
    {
        self::bootKernel();
        $container = self::getContainer();

        self::assertInstanceOf(StyleFactory::class, $container->get(StyleFactory::class));

        $registry = $container->get(ThemeRegistry::class);
        self::assertInstanceOf(ThemeRegistry::class, $registry);
        self::assertTrue($registry->has('default'), 'ThemePass should register the default theme.');
    }

    public function testHtmlStyleProducesThemedDocument(): void
    {
        self::bootKernel();
        $factory = self::getContainer()->get(StyleFactory::class);

        $style = $factory->createHtmlStyle(new ArrayInput([]), new BufferedOutput());
        self::assertInstanceOf(HtmlStyle::class, $style);

        $style->success('All good');
        $document = $style->getDocument();

        self::assertStringContainsString('<!doctype html>', $document);
        self::assertStringContainsString('console-block--success', $document);
        self::assertStringContainsString('.console-title', $document);
    }
}
