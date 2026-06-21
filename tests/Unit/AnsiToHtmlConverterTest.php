<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\Tests\Unit;

use Hexis\SymfonyStyleHtmlBundle\Html\AnsiToHtmlConverter;
use PHPUnit\Framework\TestCase;

final class AnsiToHtmlConverterTest extends TestCase
{
    public function testWrapsInPre(): void
    {
        $converter = new AnsiToHtmlConverter();

        self::assertStringStartsWith('<pre class="console console--ansi">', $converter->convert('plain'));
    }

    public function testForegroundColorBecomesSpan(): void
    {
        $converter = new AnsiToHtmlConverter();

        self::assertStringContainsString(
            '<span class="console-fg-green">green</span>',
            $converter->convert("\e[32mgreen\e[0m"),
        );
    }

    public function testBoldAndColorCombine(): void
    {
        $converter = new AnsiToHtmlConverter();

        self::assertStringContainsString(
            '<span class="console-fg-red console-opt-bold">x</span>',
            $converter->convert("\e[1;31mx\e[0m"),
        );
    }

    public function testNonSgrSequencesAreStripped(): void
    {
        $converter = new AnsiToHtmlConverter();
        $html = $converter->convert("\e[2K\e[1Gfoo");

        self::assertStringContainsString('foo', $html);
        self::assertStringNotContainsString('2K', $html);
        self::assertStringNotContainsString('1G', $html);
    }

    public function testTextIsHtmlEscaped(): void
    {
        $converter = new AnsiToHtmlConverter();

        self::assertStringContainsString('a &lt; b', $converter->convert('a < b'));
    }
}
