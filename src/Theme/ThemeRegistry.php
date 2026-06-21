<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\Theme;

/**
 * Holds registered themes by name and resolves the configured default.
 */
final class ThemeRegistry
{
    /** @var array<string, ThemeInterface> */
    private array $themes = [];

    /**
     * @param iterable<ThemeInterface> $themes
     */
    public function __construct(iterable $themes = [], private string $defaultTheme = 'default')
    {
        foreach ($themes as $theme) {
            $this->add($theme);
        }
    }

    public function add(ThemeInterface $theme): void
    {
        $this->themes[$theme->getName()] = $theme;
    }

    public function has(string $name): bool
    {
        return isset($this->themes[$name]);
    }

    public function get(string $name): ThemeInterface
    {
        if (isset($this->themes[$name])) {
            return $this->themes[$name];
        }

        if (isset($this->themes[$this->defaultTheme])) {
            return $this->themes[$this->defaultTheme];
        }

        throw new \RuntimeException(sprintf('Theme "%s" is not registered and no default theme is available.', $name));
    }

    public function getDefault(): ThemeInterface
    {
        return $this->get($this->defaultTheme);
    }

    public function getDefaultName(): string
    {
        return $this->defaultTheme;
    }

    public function isEmpty(): bool
    {
        return [] === $this->themes;
    }

    /**
     * @return array<string, ThemeInterface>
     */
    public function all(): array
    {
        return $this->themes;
    }
}
