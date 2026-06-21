<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\Tests\Unit;

use Hexis\SymfonyStyleHtmlBundle\Formatter\HtmlOutputFormatter;
use Hexis\SymfonyStyleHtmlBundle\Style\HtmlStyle;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Helper\TableSeparator;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;
use Symfony\Component\Console\Style\SymfonyStyle;

final class HtmlStyleTest extends TestCase
{
    private function style(): HtmlStyle
    {
        return new HtmlStyle(new ArrayInput([]), new BufferedOutput(), new HtmlOutputFormatter(true), 'default', false);
    }

    public function testItIsADropInForSymfonyStyle(): void
    {
        self::assertInstanceOf(SymfonyStyle::class, $this->style());
    }

    public function testTitle(): void
    {
        $style = $this->style();
        $style->title('Hello');

        self::assertStringContainsString('<h1 class="console-title">Hello</h1>', $style->getBuffer());
    }

    public function testSuccessBlockHasLabelAndClass(): void
    {
        $style = $this->style();
        $style->success('Done');

        $html = $style->getBuffer();
        self::assertStringContainsString('console-block--success', $html);
        self::assertStringContainsString('<span class="console-block__label">OK</span>', $html);
        self::assertStringContainsString('Done', $html);
    }

    public function testInfoMethodIsSupported(): void
    {
        // info() is not in StyleInterface; the drop-in must still provide it.
        $style = $this->style();
        $style->info('Heads up');

        self::assertStringContainsString('console-block--info', $style->getBuffer());
    }

    public function testInlineTagsInWritelnBecomeSpans(): void
    {
        $style = $this->style();
        $style->writeln('status <info>ok</info>');

        self::assertStringContainsString('status <span class="console-fg-green">ok</span>', $style->getBuffer());
    }

    public function testBlockMessagesAreHtmlEscaped(): void
    {
        $style = $this->style();
        $style->success('5 < 10 & rising');

        self::assertStringContainsString('5 &lt; 10 &amp; rising', $style->getBuffer());
    }

    public function testTableWithSeparatorRenders(): void
    {
        $style = $this->style();
        $style->table(['A', 'B'], [['1', '2'], new TableSeparator(), ['3', '4']]);

        $html = $style->getBuffer();
        self::assertStringContainsString('<table class="console-table', $html);
        self::assertStringContainsString('console-table__separator', $html);
    }

    public function testHorizontalTableWithTableSeparatorDoesNotError(): void
    {
        // Reproduces the BaseCommand::wrapUp() shape that broke the ad-hoc HtmlStyle.
        $style = $this->style();
        $style->horizontalTable(
            ['finished at', new TableSeparator(), 'extra'],
            [['2026-06-19', new TableSeparator(), 'value']],
        );

        self::assertStringContainsString('console-table--horizontal', $style->getBuffer());
    }

    public function testConfirmReturnsDefaultBool(): void
    {
        $style = $this->style();

        self::assertTrue($style->confirm('Continue?', true));
        self::assertFalse($style->confirm('Continue?', false));
        self::assertStringContainsString('console-question', $style->getBuffer());
    }

    public function testAskReturnsDefault(): void
    {
        $style = $this->style();

        self::assertSame('bob', $style->ask('Name?', 'bob'));
    }

    public function testProgressRendersBar(): void
    {
        $style = $this->style();
        $style->progressStart(2);
        $style->progressAdvance();
        $style->progressAdvance();
        $style->progressFinish();

        self::assertStringContainsString('<progress class="console-progress"', $style->getBuffer());
    }

    public function testGetHtmlWrapsInThemedContainer(): void
    {
        $style = $this->style();
        $style->text('x');

        self::assertStringContainsString('<div class="console console--theme-default">', $style->getHtml());
    }

    public function testStreamingWritesRawHtmlToOutput(): void
    {
        $output = new BufferedOutput();
        $style = new HtmlStyle(new ArrayInput([]), $output, new HtmlOutputFormatter(true), 'default', true);
        $style->title('Streamed');

        self::assertStringContainsString('<h1 class="console-title">Streamed</h1>', $output->fetch());
    }
}
