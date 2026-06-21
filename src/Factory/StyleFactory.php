<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\Factory;

use Hexis\SymfonyStyleHtmlBundle\Document\DocumentRenderer;
use Hexis\SymfonyStyleHtmlBundle\Formatter\HtmlOutputFormatter;
use Hexis\SymfonyStyleHtmlBundle\Style\HtmlStyle;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\StyleInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Central, decoratable seam that builds the console style.
 *
 * Returns an {@see HtmlStyle} for the "html" format and a stock
 * {@see SymfonyStyle} otherwise, so commands keep their normal terminal output
 * unless HTML is requested. Host projects can decorate this service to customise
 * the default behaviour without touching commands.
 */
final class StyleFactory
{
    public function __construct(
        private DocumentRenderer $documentRenderer,
        private string $defaultTheme = 'default',
        private bool $stream = true,
    ) {
    }

    public function create(InputInterface $input, OutputInterface $output, string $format = 'ansi', ?string $theme = null): StyleInterface
    {
        if ('html' === $format) {
            return $this->createHtmlStyle($input, $output, $theme);
        }

        if ('plain' === $format) {
            $output->setDecorated(false);
        }

        return new SymfonyStyle($input, $output);
    }

    public function createHtmlStyle(InputInterface $input, OutputInterface $output, ?string $theme = null): HtmlStyle
    {
        $themeName = $theme ?? $this->defaultTheme;
        // HTML output is always "decorated" (spans rendered) regardless of TTY state.
        $style = new HtmlStyle($input, $output, new HtmlOutputFormatter(true), $themeName, $this->stream);
        $style->setDocumentRenderer($this->documentRenderer);

        return $style;
    }
}
