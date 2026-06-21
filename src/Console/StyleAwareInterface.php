<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\Console;

use Symfony\Component\Console\Style\StyleInterface;

/**
 * Implemented by commands that want their console style injected automatically.
 *
 * The {@see \Hexis\SymfonyStyleHtmlBundle\EventListener\ConsoleStyleListener}
 * detects this interface on the COMMAND event and calls {@see setIo()} with a
 * style built from the requested --output-style (HTML, ANSI or plain). Use
 * {@see HtmlStyleAwareTrait} to satisfy it with a single `use` statement.
 */
interface StyleAwareInterface
{
    public function setIo(StyleInterface $io): void;
}
