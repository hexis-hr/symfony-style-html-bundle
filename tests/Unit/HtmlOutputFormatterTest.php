<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\Tests\Unit;

use Hexis\SymfonyStyleHtmlBundle\Formatter\HtmlOutputFormatter;
use PHPUnit\Framework\TestCase;

final class HtmlOutputFormatterTest extends TestCase
{
    public function testNamedStyleBecomesSpan(): void
    {
        $formatter = new HtmlOutputFormatter();

        self::assertSame('<span class="console-fg-green">hi</span>', $formatter->format('<info>hi</info>'));
    }

    public function testPlainTextIsHtmlEscaped(): void
    {
        $formatter = new HtmlOutputFormatter();

        self::assertSame('a &amp; b', $formatter->format('a & b'));
    }

    public function testLiteralLessThanIsEscaped(): void
    {
        $formatter = new HtmlOutputFormatter();

        self::assertSame('a &lt; b', $formatter->format('a < b'));
    }

    public function testForegroundAndBackgroundAttributes(): void
    {
        $formatter = new HtmlOutputFormatter();

        self::assertSame(
            '<span class="console-fg-red console-bg-white">x</span>',
            $formatter->format('<fg=red;bg=white>x</>'),
        );
    }

    public function testBoldOption(): void
    {
        $formatter = new HtmlOutputFormatter();

        self::assertSame(
            '<span class="console-fg-magenta console-opt-bold">x</span>',
            $formatter->format('<fg=magenta;options=bold>x</>'),
        );
    }

    public function testHrefBecomesAnchor(): void
    {
        $formatter = new HtmlOutputFormatter();

        self::assertSame(
            '<a href="https://symfony.com">link</a>',
            $formatter->format('<href=https://symfony.com>link</>'),
        );
    }

    public function testNestedStylesMerge(): void
    {
        $formatter = new HtmlOutputFormatter();

        self::assertSame(
            '<span class="console-fg-white console-bg-red">e</span>'
            . '<span class="console-fg-white console-bg-red console-fg-green">i</span>',
            $formatter->format('<error>e<info>i</info></error>'),
        );
    }

    public function testEscapedTagIsRenderedLiterally(): void
    {
        $formatter = new HtmlOutputFormatter();

        self::assertSame('&lt;info&gt;', $formatter->format('\\<info>'));
    }

    public function testUnknownTagIsLiteral(): void
    {
        $formatter = new HtmlOutputFormatter();

        self::assertSame('&lt;nope&gt;text', $formatter->format('<nope>text'));
    }

    public function testNonDecoratedStripsStyling(): void
    {
        $formatter = new HtmlOutputFormatter(false);

        self::assertSame('hi', $formatter->format('<info>hi</info>'));
    }

    public function testNullIsPassedThrough(): void
    {
        $formatter = new HtmlOutputFormatter();

        self::assertNull($formatter->format(null));
    }
}
