<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\Html;

/**
 * Converts captured ANSI terminal output into themed HTML.
 *
 * This is the zero-touch fallback for commands that build their own
 * SymfonyStyle locally (and for third-party commands): run them normally with a
 * decorated output, capture stdout, and convert the SGR colour codes here. The
 * result is terminal-faithful (wrapped in a <pre>), not semantic HTML, but needs
 * no command changes. Non-SGR escape sequences (cursor moves, clears) are
 * stripped.
 */
final class AnsiToHtmlConverter
{
    /** @var array<int, string> */
    private const FOREGROUND = [
        30 => 'black', 31 => 'red', 32 => 'green', 33 => 'yellow',
        34 => 'blue', 35 => 'magenta', 36 => 'cyan', 37 => 'white',
        90 => 'bright-black', 91 => 'bright-red', 92 => 'bright-green', 93 => 'bright-yellow',
        94 => 'bright-blue', 95 => 'bright-magenta', 96 => 'bright-cyan', 97 => 'bright-white',
    ];

    /** @var array<int, string> */
    private const BACKGROUND = [
        40 => 'black', 41 => 'red', 42 => 'green', 43 => 'yellow',
        44 => 'blue', 45 => 'magenta', 46 => 'cyan', 47 => 'white',
        100 => 'bright-black', 101 => 'bright-red', 102 => 'bright-green', 103 => 'bright-yellow',
        104 => 'bright-blue', 105 => 'bright-magenta', 106 => 'bright-cyan', 107 => 'bright-white',
    ];

    public function convert(string $text): string
    {
        // Drop non-SGR escape sequences (anything ending in a letter other than "m").
        $text = (string) preg_replace('/\x1b\[(?![0-9;]*m)[0-9;?]*[A-Za-z]/', '', $text);

        $parts = preg_split('/\x1b\[([0-9;]*)m/', $text, -1, \PREG_SPLIT_DELIM_CAPTURE);
        if (false === $parts) {
            $parts = [$text];
        }

        $state = ['fg' => null, 'bg' => null, 'bold' => false, 'underline' => false];
        $html = '';

        foreach ($parts as $index => $part) {
            if (1 === $index % 2) {
                $this->applyCodes($part, $state);

                continue;
            }
            if ('' === $part) {
                continue;
            }

            $escaped = htmlspecialchars($part, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
            $classes = $this->classes($state);
            $html .= [] !== $classes
                ? '<span class="' . implode(' ', $classes) . '">' . $escaped . '</span>'
                : $escaped;
        }

        return '<pre class="console console--ansi">' . $html . '</pre>';
    }

    /**
     * @param array{fg: ?string, bg: ?string, bold: bool, underline: bool} $state
     */
    private function applyCodes(string $codes, array &$state): void
    {
        $segments = '' === $codes ? ['0'] : explode(';', $codes);
        foreach ($segments as $segment) {
            $code = (int) $segment;
            if (0 === $code) {
                $state = ['fg' => null, 'bg' => null, 'bold' => false, 'underline' => false];
            } elseif (1 === $code) {
                $state['bold'] = true;
            } elseif (22 === $code) {
                $state['bold'] = false;
            } elseif (4 === $code) {
                $state['underline'] = true;
            } elseif (24 === $code) {
                $state['underline'] = false;
            } elseif (39 === $code) {
                $state['fg'] = null;
            } elseif (49 === $code) {
                $state['bg'] = null;
            } elseif (isset(self::FOREGROUND[$code])) {
                $state['fg'] = self::FOREGROUND[$code];
            } elseif (isset(self::BACKGROUND[$code])) {
                $state['bg'] = self::BACKGROUND[$code];
            }
        }
    }

    /**
     * @param array{fg: ?string, bg: ?string, bold: bool, underline: bool} $state
     *
     * @return list<string>
     */
    private function classes(array $state): array
    {
        $classes = [];
        if (null !== $state['fg']) {
            $classes[] = 'console-fg-' . $state['fg'];
        }
        if (null !== $state['bg']) {
            $classes[] = 'console-bg-' . $state['bg'];
        }
        if ($state['bold']) {
            $classes[] = 'console-opt-bold';
        }
        if ($state['underline']) {
            $classes[] = 'console-opt-underline';
        }

        return $classes;
    }
}
