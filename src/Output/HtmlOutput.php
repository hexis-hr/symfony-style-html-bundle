<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\Output;

use Hexis\SymfonyStyleHtmlBundle\Formatter\HtmlOutputFormatter;
use Symfony\Component\Console\Formatter\OutputFormatterInterface;
use Symfony\Component\Console\Output\Output;

/**
 * Buffering OutputInterface backed by {@see HtmlOutputFormatter}.
 *
 * Useful standalone (e.g. `$application->run($input, new HtmlOutput())`) and as
 * a capture buffer. Inline console tags written to it are converted to HTML;
 * structural ASCII produced by stock SymfonyStyle is not (use HtmlStyle or the
 * AnsiToHtmlConverter for that).
 */
final class HtmlOutput extends Output
{
    private string $buffer = '';

    public function __construct(
        ?int $verbosity = self::VERBOSITY_NORMAL,
        bool $decorated = true,
        ?OutputFormatterInterface $formatter = null,
    ) {
        parent::__construct($verbosity ?? self::VERBOSITY_NORMAL, $decorated, $formatter ?? new HtmlOutputFormatter($decorated));
    }

    public function fetch(): string
    {
        $content = $this->buffer;
        $this->buffer = '';

        return $content;
    }

    public function getBuffer(): string
    {
        return $this->buffer;
    }

    protected function doWrite(string $message, bool $newline): void
    {
        $this->buffer .= $message;
        if ($newline) {
            $this->buffer .= "\n";
        }
    }
}
