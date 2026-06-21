<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\Document;

use Hexis\SymfonyStyleHtmlBundle\Theme\ThemeInterface;
use Hexis\SymfonyStyleHtmlBundle\Theme\ThemeRegistry;

/**
 * Wraps an HTML body fragment in a standalone document with the theme CSS
 * embedded in the head.
 */
final class DocumentRenderer
{
    public function __construct(
        private ThemeRegistry $themes,
        private bool $inlineCss = true,
    ) {
    }

    public function render(string $bodyFragment, ?string $themeName = null, ?ThemeInterface $theme = null): string
    {
        $theme ??= $this->resolveTheme($themeName);
        $name = null !== $theme ? $theme->getName() : ($themeName ?? 'default');
        $css = ($this->inlineCss && null !== $theme) ? $theme->getCss() : '';

        $body = '<div class="console console--theme-' . $this->slug($name) . '">' . $bodyFragment . '</div>';

        return "<!doctype html>\n"
            . '<html lang="en"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>Console output</title>'
            . ('' !== $css ? '<style>' . $css . '</style>' : '')
            . '</head><body>' . $body . '</body></html>';
    }

    private function resolveTheme(?string $name): ?ThemeInterface
    {
        if ($this->themes->isEmpty()) {
            return null;
        }

        $name ??= $this->themes->getDefaultName();

        return $this->themes->has($name) ? $this->themes->get($name) : $this->themes->getDefault();
    }

    private function slug(string $value): string
    {
        return (string) preg_replace('/[^a-z0-9_-]/', '', strtolower($value));
    }
}
