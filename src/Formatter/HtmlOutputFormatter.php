<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\Formatter;

use Symfony\Component\Console\Formatter\OutputFormatterStyle;
use Symfony\Component\Console\Formatter\OutputFormatterStyleInterface;
use Symfony\Component\Console\Formatter\WrappableOutputFormatterInterface;

/**
 * Converts Symfony Console inline markup into HTML instead of ANSI escape codes.
 *
 * Recognised tags mirror Symfony's OutputFormatter: the named styles
 * info/comment/error/question, the attribute form
 * fg=...;bg=...;options=...;href=..., the closing tags, and the backslash
 * escape. Text between tags is HTML-escaped; styled regions are wrapped in a
 * span (or an anchor for href).
 *
 * Return types follow Symfony 6+/7 so the class stays signature-compatible from
 * 5.4 (no return types on the interface) through 8.
 */
final class HtmlOutputFormatter implements WrappableOutputFormatterInterface
{
    /** @var array<string, array{fg?: string, bg?: string}> */
    private const NAMED_STYLES = [
        'info' => ['fg' => 'green'],
        'comment' => ['fg' => 'yellow'],
        'error' => ['fg' => 'white', 'bg' => 'red'],
        'question' => ['fg' => 'black', 'bg' => 'cyan'],
    ];

    private const COLORS = [
        'black', 'red', 'green', 'yellow', 'blue', 'magenta', 'cyan', 'white', 'gray', 'default',
        'bright-red', 'bright-green', 'bright-yellow', 'bright-blue',
        'bright-magenta', 'bright-cyan', 'bright-white', 'bright-black',
    ];

    /** @var array<string, string> */
    private const OPTIONS = [
        'bold' => 'bold',
        'underscore' => 'underline',
        'underline' => 'underline',
        'blink' => 'blink',
        'reverse' => 'reverse',
        'conceal' => 'conceal',
        'italic' => 'italic',
    ];

    /** @var array<string, OutputFormatterStyleInterface> */
    private array $styles = [];

    /** @var array<string, bool> */
    private array $customStyleNames = [];

    public function __construct(private bool $decorated = true)
    {
        $this->styles = [
            'info' => new OutputFormatterStyle('green'),
            'comment' => new OutputFormatterStyle('yellow'),
            'error' => new OutputFormatterStyle('white', 'red'),
            'question' => new OutputFormatterStyle('black', 'cyan'),
        ];
    }

    public function setDecorated(bool $decorated): void
    {
        $this->decorated = $decorated;
    }

    public function isDecorated(): bool
    {
        return $this->decorated;
    }

    public function setStyle(string $name, OutputFormatterStyleInterface $style): void
    {
        $lower = strtolower($name);
        $this->styles[$lower] = $style;
        $this->customStyleNames[$lower] = true;
    }

    public function hasStyle(string $name): bool
    {
        return isset($this->styles[strtolower($name)]);
    }

    public function getStyle(string $name): OutputFormatterStyleInterface
    {
        $lower = strtolower($name);
        if (!isset($this->styles[$lower])) {
            throw new \InvalidArgumentException(sprintf('Undefined style: "%s".', $name));
        }

        return $this->styles[$lower];
    }

    public function format(?string $message): ?string
    {
        if (null === $message) {
            return null;
        }

        return $this->formatAndWrap($message, 0);
    }

    public function formatAndWrap(?string $message, int $width): string
    {
        if (null === $message || '' === $message) {
            return '';
        }

        $offset = 0;
        $output = '';
        $stack = [];
        preg_match_all("#<(([a-z][^<>]*+)|/([a-z][^<>]*+)?)>#ix", $message, $matches, \PREG_OFFSET_CAPTURE);

        foreach ($matches[0] as $match) {
            $pos = $match[1];
            $text = $match[0];

            if (0 !== $pos && '\\' === $message[$pos - 1]) {
                // Escaped tag: leave it in the upcoming text chunk (unescaped later).
                continue;
            }

            $output .= $this->applyStyles(substr($message, $offset, $pos - $offset), $stack);
            $offset = $pos + \strlen($text);

            $inner = substr($text, 1, -1); // strip the angle brackets
            $open = '' === $inner || '/' !== $inner[0];
            $tag = $open ? $inner : substr($inner, 1);

            if (!$open && '' === $tag) {
                array_pop($stack);

                continue;
            }

            $descriptor = $this->resolveTag($tag);
            if (null === $descriptor) {
                $output .= $this->applyStyles($text, $stack);
            } elseif ($open) {
                $stack[] = $descriptor;
            } else {
                array_pop($stack);
            }
        }

        $output .= $this->applyStyles(substr($message, $offset), $stack);

        return $output;
    }

    /**
     * @param list<array{classes: list<string>, href?: string}> $stack
     */
    private function applyStyles(string $text, array $stack): string
    {
        if ('' === $text) {
            return '';
        }

        $text = str_replace('\\<', '<', $text);
        $escaped = htmlspecialchars($text, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');

        if (!$this->decorated || [] === $stack) {
            return $escaped;
        }

        $classes = [];
        $href = null;
        foreach ($stack as $descriptor) {
            foreach ($descriptor['classes'] as $class) {
                $classes[$class] = true;
            }
            if (isset($descriptor['href'])) {
                $href = $descriptor['href'];
            }
        }

        if (null !== $href) {
            $attr = [] !== $classes ? ' class="' . implode(' ', array_keys($classes)) . '"' : '';

            return '<a href="' . htmlspecialchars($href, \ENT_QUOTES, 'UTF-8') . '"' . $attr . '>' . $escaped . '</a>';
        }

        if ([] === $classes) {
            return $escaped;
        }

        return '<span class="' . implode(' ', array_keys($classes)) . '">' . $escaped . '</span>';
    }

    /**
     * @return array{classes: list<string>, href?: string}|null
     */
    private function resolveTag(string $tag): ?array
    {
        $tag = strtolower(trim($tag));
        if ('' === $tag) {
            return null;
        }

        if (isset(self::NAMED_STYLES[$tag])) {
            return $this->descriptor(self::NAMED_STYLES[$tag]['fg'], self::NAMED_STYLES[$tag]['bg'] ?? null, []);
        }

        if (isset($this->customStyleNames[$tag])) {
            return ['classes' => ['console-style-' . $this->slug($tag)]];
        }

        if (!str_contains($tag, '=')) {
            return null;
        }

        $fg = $bg = $href = null;
        $options = [];
        foreach (explode(';', $tag) as $part) {
            $part = trim($part);
            if ('' === $part) {
                continue;
            }
            if (!str_contains($part, '=')) {
                return null;
            }
            [$key, $value] = explode('=', $part, 2);
            $key = trim($key);
            $value = trim($value);
            switch ($key) {
                case 'fg':
                    $fg = $value;
                    break;
                case 'bg':
                    $bg = $value;
                    break;
                case 'options':
                    foreach (preg_split('/,/', $value) ?: [] as $option) {
                        $option = trim($option);
                        if ('' !== $option) {
                            $options[] = $option;
                        }
                    }
                    break;
                case 'href':
                    $href = $value;
                    break;
                default:
                    return null;
            }
        }

        $descriptor = $this->descriptor($fg, $bg, $options);
        if (null !== $href) {
            $descriptor['href'] = $href;
        }

        return $descriptor;
    }

    /**
     * @param list<string> $options
     *
     * @return array{classes: list<string>}
     */
    private function descriptor(?string $fg, ?string $bg, array $options): array
    {
        $classes = [];
        if (null !== $fg && 'default' !== $fg && in_array($fg, self::COLORS, true)) {
            $classes[] = 'console-fg-' . $this->slug($fg);
        }
        if (null !== $bg && 'default' !== $bg && in_array($bg, self::COLORS, true)) {
            $classes[] = 'console-bg-' . $this->slug($bg);
        }
        foreach ($options as $option) {
            if (isset(self::OPTIONS[$option])) {
                $classes[] = 'console-opt-' . self::OPTIONS[$option];
            }
        }

        return ['classes' => $classes];
    }

    private function slug(string $value): string
    {
        return (string) preg_replace('/[^a-z0-9_-]/', '', strtolower($value));
    }
}
