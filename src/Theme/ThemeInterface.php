<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\Theme;

/**
 * A theme is an optional CSS layer applied on top of the stable, Bootstrap-
 * compatible class names emitted by {@see \Hexis\SymfonyStyleHtmlBundle\Style\HtmlStyle}.
 *
 * Register a custom theme by defining a service that implements this interface;
 * autoconfiguration tags it for the {@see ThemeRegistry}.
 */
interface ThemeInterface
{
    /**
     * Unique theme name, referenced by config (default_theme) and getDocument().
     */
    public function getName(): string;

    /**
     * The theme stylesheet, embedded into standalone documents.
     */
    public function getCss(): string;

    /**
     * Wrapper class applied to the console container (e.g. console--theme-default).
     */
    public function getWrapperClass(): string;
}
