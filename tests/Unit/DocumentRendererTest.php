<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\Tests\Unit;

use Hexis\SymfonyStyleHtmlBundle\Document\DocumentRenderer;
use Hexis\SymfonyStyleHtmlBundle\Theme\DefaultTheme;
use Hexis\SymfonyStyleHtmlBundle\Theme\ThemeRegistry;
use PHPUnit\Framework\TestCase;

final class DocumentRendererTest extends TestCase
{
    public function testRendersStandaloneDocumentWithThemeCss(): void
    {
        $renderer = new DocumentRenderer(new ThemeRegistry([new DefaultTheme()], 'default'), true);
        $html = $renderer->render('<p>x</p>', 'default');

        self::assertStringContainsString('<!doctype html>', $html);
        self::assertStringContainsString('<style>', $html);
        self::assertStringContainsString('.console-title', $html);
        self::assertStringContainsString('<div class="console console--theme-default"><p>x</p></div>', $html);
    }

    public function testInlineCssCanBeDisabled(): void
    {
        $renderer = new DocumentRenderer(new ThemeRegistry([new DefaultTheme()], 'default'), false);
        $html = $renderer->render('<p>x</p>', 'default');

        self::assertStringNotContainsString('<style>', $html);
    }

    public function testExplicitThemeOverridesRegistry(): void
    {
        $renderer = new DocumentRenderer(new ThemeRegistry([], 'default'), true);
        $html = $renderer->render('<p>x</p>', null, new DefaultTheme());

        self::assertStringContainsString('<style>', $html);
        self::assertStringContainsString('console--theme-default', $html);
    }

    public function testEmptyRegistryRendersWithoutStyle(): void
    {
        $renderer = new DocumentRenderer(new ThemeRegistry([], 'default'), true);
        $html = $renderer->render('<p>x</p>', 'default');

        self::assertStringNotContainsString('<style>', $html);
        self::assertStringContainsString('<p>x</p>', $html);
    }
}
