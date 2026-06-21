<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\Console;

use Hexis\SymfonyStyleHtmlBundle\Style\HtmlStyle;
use Symfony\Component\Console\Style\StyleInterface;

/**
 * One-line opt-in for commands that want HTML-capable output.
 *
 * Add `use HtmlStyleAwareTrait;` to any command and use `$this->io` in execute().
 * The console listener injects the right style based on --output-style, so no
 * option wiring or factory call is needed in the command itself. Works whether
 * or not the command extends a shared base command (PHP single inheritance).
 */
trait HtmlStyleAwareTrait
{
    protected ?StyleInterface $io = null;

    public function setIo(StyleInterface $io): void
    {
        $this->io = $io;
    }

    /**
     * The injected style. Throws if accessed before the listener ran (e.g. the
     * command is not registered as a service); call setIo() manually in that case.
     */
    protected function io(): StyleInterface
    {
        if (null === $this->io) {
            throw new \LogicException(sprintf(
                'No style was injected into %s. Register it as a service so the console listener can inject one, or call setIo() manually.',
                static::class,
            ));
        }

        return $this->io;
    }

    /**
     * The buffered HTML fragment when running with --output-style=html, else null.
     */
    public function getStyleHtml(): ?string
    {
        return $this->io instanceof HtmlStyle ? $this->io->getHtml() : null;
    }
}
