<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\Theme;

/**
 * The theme shipped with the bundle. Reads its stylesheet from
 * Resources/public/css/default-theme.css so the CSS can be edited as a file
 * and also served statically.
 */
final class DefaultTheme implements ThemeInterface
{
    private const CSS_PATH = '/../../Resources/public/css/default-theme.css';

    private ?string $css = null;

    public function getName(): string
    {
        return 'default';
    }

    public function getCss(): string
    {
        if (null === $this->css) {
            $path = __DIR__ . self::CSS_PATH;
            $contents = is_file($path) ? file_get_contents($path) : false;
            $this->css = false === $contents ? '' : $contents;
        }

        return $this->css;
    }

    public function getWrapperClass(): string
    {
        return 'console--theme-default';
    }
}
