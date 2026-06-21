<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\Style;

use Hexis\SymfonyStyleHtmlBundle\Document\DocumentRenderer;
use Hexis\SymfonyStyleHtmlBundle\Formatter\HtmlOutputFormatter;
use Hexis\SymfonyStyleHtmlBundle\Html\HtmlTable;
use Hexis\SymfonyStyleHtmlBundle\Theme\ThemeInterface;
use Symfony\Component\Console\Exception\InvalidArgumentException;
use Symfony\Component\Console\Helper\ProgressBar;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Helper\TableSeparator;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Drop-in replacement for {@see SymfonyStyle} that renders semantic, themeable
 * HTML instead of ANSI terminal output.
 *
 * It extends SymfonyStyle (so `instanceof SymfonyStyle` holds and methods beyond
 * StyleInterface such as info()/comment()/block() are covered) and overrides
 * every rendering method to emit Bootstrap-compatible HTML into an internal
 * buffer. When $stream is true it also writes the raw HTML to the underlying
 * output using OUTPUT_RAW, so `bin/console cmd --output-style=html > out.html`
 * keeps working.
 *
 * Interactive prompts are non-interactive in a captured/browser context: they
 * render the question and return the question's default (fixing the void-return
 * behaviour of ad-hoc HTML styles). All four ask/confirm/choice/askHidden
 * helpers funnel through askQuestion(), which is the single override needed.
 */
class HtmlStyle extends SymfonyStyle
{
    private InputInterface $styleInput;
    private OutputInterface $rawOutput;
    private HtmlOutputFormatter $htmlFormatter;
    private string $themeName;
    private bool $stream;
    private string $buffer = '';
    private ?DocumentRenderer $documentRenderer = null;
    private int $progressMax = 0;
    private int $progressCurrent = 0;

    public function __construct(
        InputInterface $input,
        OutputInterface $output,
        ?HtmlOutputFormatter $formatter = null,
        string $theme = 'default',
        bool $stream = true,
    ) {
        parent::__construct($input, $output);
        $this->styleInput = $input;
        $this->rawOutput = $output;
        $this->htmlFormatter = $formatter ?? new HtmlOutputFormatter($output->isDecorated());
        $this->themeName = $theme;
        $this->stream = $stream;
    }

    public function title(string $message): void
    {
        $this->append('<h1 class="console-title">' . $this->inline($message) . '</h1>');
    }

    public function section(string $message): void
    {
        $this->append('<h2 class="console-section">' . $this->inline($message) . '</h2>');
    }

    public function listing(array $elements): void
    {
        $html = '<ul class="console-listing">';
        foreach ($elements as $element) {
            $html .= '<li>' . $this->inline((string) $element) . '</li>';
        }
        $html .= '</ul>';
        $this->append($html);
    }

    public function text($message): void
    {
        foreach ($this->toLines($message) as $line) {
            $this->append('<p class="console-text">' . $this->inline($line) . '</p>');
        }
    }

    public function comment($message): void
    {
        $this->renderBlock($this->toLines($message), null, 'console-block console-block--comment', false);
    }

    public function success($message): void
    {
        $this->renderBlock($this->toLines($message), 'OK', 'console-block console-block--success alert alert-success', true);
    }

    public function error($message): void
    {
        $this->renderBlock($this->toLines($message), 'ERROR', 'console-block console-block--error alert alert-danger', true);
    }

    public function warning($message): void
    {
        $this->renderBlock($this->toLines($message), 'WARNING', 'console-block console-block--warning alert alert-warning', true);
    }

    public function note($message): void
    {
        $this->renderBlock($this->toLines($message), 'NOTE', 'console-block console-block--note alert alert-info', true);
    }

    public function info($message): void
    {
        $this->renderBlock($this->toLines($message), 'INFO', 'console-block console-block--info alert alert-info', true);
    }

    public function caution($message): void
    {
        $this->renderBlock($this->toLines($message), 'CAUTION', 'console-block console-block--caution alert alert-danger', true);
    }

    public function block($messages, $type = null, $style = null, $prefix = ' ', $padding = false, $escape = true): void
    {
        $cssClass = 'console-block';
        if (is_string($style) && '' !== $style) {
            $cssClass .= ' console-block--' . $this->slug($style);
        }
        $this->renderBlock($this->toLines($messages), is_string($type) ? $type : null, $cssClass, (bool) $escape);
    }

    public function table(array $headers, array $rows): void
    {
        $this->append($this->buildTable($headers, $rows, false));
    }

    public function horizontalTable(array $headers, array $rows): void
    {
        $this->append($this->buildTable($headers, $rows, true));
    }

    public function definitionList(...$list): void
    {
        $html = '<dl class="console-definition-list">';
        foreach ($list as $value) {
            if ($value instanceof TableSeparator) {
                $html .= '<hr class="console-separator">';

                continue;
            }
            if (is_string($value)) {
                $html .= '<dt class="console-definition-list__title">' . $this->inline($value) . '</dt>';

                continue;
            }
            if (!is_array($value)) {
                throw new InvalidArgumentException('Value should be an array, string, or an instance of TableSeparator.');
            }
            $key = (string) key($value);
            $val = current($value);
            $html .= '<dt>' . $this->escapeHtml($key) . '</dt><dd>' . $this->inline((string) $val) . '</dd>';
        }
        $html .= '</dl>';
        $this->append($html);
    }

    public function askQuestion(Question $question): mixed
    {
        $default = $question->getDefault();
        $html = '<div class="console-question">';
        $html .= '<span class="console-question__label">' . $this->inline((string) $question->getQuestion()) . '</span>';

        if ($question instanceof ChoiceQuestion) {
            $html .= '<ul class="console-question__choices">';
            foreach ($question->getChoices() as $choice) {
                $html .= '<li>' . $this->escapeHtml((string) $choice) . '</li>';
            }
            $html .= '</ul>';
        }

        if (null !== $default && '' !== $default) {
            $html .= ' <span class="console-question__default">[' . $this->escapeHtml($this->stringifyDefault($default)) . ']</span>';
        }
        $html .= '</div>';
        $this->append($html);

        return $default;
    }

    public function progressStart(int $max = 0): void
    {
        $this->progressMax = max(0, $max);
        $this->progressCurrent = 0;
    }

    public function progressAdvance(int $step = 1): void
    {
        $this->progressCurrent += $step;
    }

    public function progressFinish(): void
    {
        $current = $this->progressMax > 0 ? $this->progressMax : $this->progressCurrent;
        $this->append($this->renderProgress($this->progressMax, $current));
        $this->progressMax = 0;
        $this->progressCurrent = 0;
    }

    public function progressIterate(iterable $iterable, ?int $max = null): iterable
    {
        $count = $max ?? (is_countable($iterable) ? count($iterable) : 0);
        $seen = 0;
        foreach ($iterable as $key => $value) {
            ++$seen;
            yield $key => $value;
        }
        $total = $count > 0 ? $count : $seen;
        $this->append($this->renderProgress($total, $total));
    }

    public function createProgressBar(int $max = 0): ProgressBar
    {
        return parent::createProgressBar($max);
    }

    public function createTable(): Table
    {
        return parent::createTable();
    }

    public function getErrorStyle(): self
    {
        $errorOutput = $this->rawOutput instanceof ConsoleOutputInterface
            ? $this->rawOutput->getErrorOutput()
            : $this->rawOutput;

        $style = new self($this->styleInput, $errorOutput, $this->htmlFormatter, $this->themeName, $this->stream);
        if (null !== $this->documentRenderer) {
            $style->setDocumentRenderer($this->documentRenderer);
        }

        return $style;
    }

    public function writeln($messages, int $options = self::OUTPUT_NORMAL): void
    {
        foreach ($this->toLines($messages) as $line) {
            $this->append('' === $line ? '<br>' : '<div class="console-line">' . $this->inline($line) . '</div>');
        }
    }

    public function write($messages, bool $newline = false, int $options = self::OUTPUT_NORMAL): void
    {
        foreach ($this->toLines($messages) as $line) {
            $this->append($this->inline($line));
            if ($newline) {
                $this->append('<br>');
            }
        }
    }

    public function newLine(int $count = 1): void
    {
        $this->append(str_repeat('<br>', max(1, $count)));
    }

    /**
     * Returns the buffered HTML fragment wrapped in the console container.
     */
    public function getHtml(): string
    {
        return '<div class="console console--theme-' . $this->slug($this->themeName) . '">' . $this->buffer . '</div>';
    }

    /**
     * Returns the raw buffered HTML without the container wrapper.
     */
    public function getBuffer(): string
    {
        return $this->buffer;
    }

    public function getThemeName(): string
    {
        return $this->themeName;
    }

    public function setDocumentRenderer(DocumentRenderer $renderer): void
    {
        $this->documentRenderer = $renderer;
    }

    /**
     * Wraps the buffered output in a standalone HTML document with theme CSS.
     */
    public function getDocument(?ThemeInterface $theme = null): string
    {
        if (null !== $this->documentRenderer) {
            return $this->documentRenderer->render($this->buffer, $this->themeName, $theme);
        }

        $css = null !== $theme ? $theme->getCss() : '';

        return "<!doctype html>\n<html lang=\"en\"><head><meta charset=\"utf-8\">"
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<style>' . $css . '</style></head><body>' . $this->getHtml() . '</body></html>';
    }

    private function buildTable(array $headers, array $rows, bool $horizontal): string
    {
        return (new HtmlTable($this->htmlFormatter))
            ->setHeaders($headers)
            ->setRows($rows)
            ->setHorizontal($horizontal)
            ->render();
    }

    /**
     * @param list<string> $lines
     */
    private function renderBlock(array $lines, ?string $label, string $cssClass, bool $escape): void
    {
        $content = '';
        foreach ($lines as $index => $line) {
            $rendered = $escape ? $this->escapeHtml($line) : $this->inline($line);
            $content .= (0 === $index ? '' : '<br>') . $rendered;
        }

        $labelHtml = (null !== $label && '' !== $label)
            ? '<span class="console-block__label">' . $this->escapeHtml($label) . '</span> '
            : '';

        $this->append('<div class="' . $cssClass . '">' . $labelHtml . $content . '</div>');
    }

    private function renderProgress(int $max, int $current): string
    {
        if ($max > 0) {
            $pct = (int) round(min(100, max(0, $current / $max * 100)));

            return '<div class="console-progress-wrap"><progress class="console-progress" value="' . $current . '" max="' . $max . '"></progress>'
                . ' <span class="console-progress__label">' . $current . '/' . $max . ' (' . $pct . '%)</span></div>';
        }

        return '<div class="console-progress-wrap"><progress class="console-progress"></progress>'
            . ' <span class="console-progress__label">' . $current . '</span></div>';
    }

    private function append(string $html): void
    {
        $this->buffer .= $html;
        if ($this->stream) {
            $this->rawOutput->write($html, false, OutputInterface::OUTPUT_RAW);
        }
    }

    private function inline(string $message): string
    {
        return (string) $this->htmlFormatter->format($message);
    }

    private function escapeHtml(string $message): string
    {
        return htmlspecialchars($message, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * @param mixed $messages
     *
     * @return list<string>
     */
    private function toLines($messages): array
    {
        if (is_iterable($messages)) {
            $lines = [];
            foreach ($messages as $message) {
                $lines[] = (string) $message;
            }

            return $lines;
        }

        return [(string) $messages];
    }

    private function stringifyDefault(mixed $default): string
    {
        if (is_bool($default)) {
            return $default ? 'yes' : 'no';
        }
        if (is_array($default)) {
            return implode(', ', array_map(static fn ($value): string => (string) $value, $default));
        }

        return (string) $default;
    }

    private function slug(string $value): string
    {
        return (string) preg_replace('/[^a-z0-9_-]/', '', strtolower($value));
    }
}
