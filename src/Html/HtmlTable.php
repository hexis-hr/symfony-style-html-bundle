<?php

declare(strict_types=1);

namespace Hexis\SymfonyStyleHtmlBundle\Html;

use Hexis\SymfonyStyleHtmlBundle\Formatter\HtmlOutputFormatter;
use Symfony\Component\Console\Helper\TableCell;
use Symfony\Component\Console\Helper\TableSeparator;

/**
 * Renders Symfony Console table data as a Bootstrap-compatible HTML table.
 *
 * Handles TableSeparator and TableCell values (so BaseCommand-style summary
 * tables that interleave separators do not blow up), and runs cell content
 * through {@see HtmlOutputFormatter} so inline tags become spans.
 */
final class HtmlTable
{
    /** @var array<int, mixed> */
    private array $headers = [];

    /** @var array<int, mixed> */
    private array $rows = [];

    private bool $horizontal = false;

    public function __construct(private HtmlOutputFormatter $formatter)
    {
    }

    /**
     * @param array<int, mixed> $headers
     */
    public function setHeaders(array $headers): self
    {
        $this->headers = $headers;

        return $this;
    }

    /**
     * @param array<int, mixed> $rows
     */
    public function setRows(array $rows): self
    {
        $this->rows = $rows;

        return $this;
    }

    public function setHorizontal(bool $horizontal = true): self
    {
        $this->horizontal = $horizontal;

        return $this;
    }

    public function render(): string
    {
        return $this->horizontal ? $this->renderHorizontal() : $this->renderVertical();
    }

    private function renderVertical(): string
    {
        $html = '<table class="console-table table table-bordered table-hover">';

        if ([] !== $this->headers) {
            $headerRows = $this->isRowList($this->headers) ? $this->headers : [$this->headers];
            $html .= '<thead>';
            foreach ($headerRows as $row) {
                if ($this->isSeparator($row)) {
                    continue;
                }
                $html .= '<tr>';
                foreach ((array) $row as $cell) {
                    $html .= $this->cell($cell, 'th');
                }
                $html .= '</tr>';
            }
            $html .= '</thead>';
        }

        $html .= '<tbody>';
        foreach ($this->rows as $row) {
            if ($this->isSeparator($row)) {
                $html .= $this->separatorRow();

                continue;
            }
            $html .= '<tr>';
            foreach ((array) $row as $cell) {
                $html .= $this->cell($cell, 'td');
            }
            $html .= '</tr>';
        }
        $html .= '</tbody></table>';

        return $html;
    }

    private function renderHorizontal(): string
    {
        $html = '<table class="console-table console-table--horizontal table table-bordered table-hover"><tbody>';
        $firstRow = isset($this->rows[0]) && is_array($this->rows[0]) ? $this->rows[0] : [];

        foreach ($this->headers as $index => $header) {
            if ($this->isSeparator($header)) {
                $html .= $this->separatorRow();

                continue;
            }
            $value = $firstRow[$index] ?? null;
            $html .= '<tr>' . $this->cell($header, 'th') . $this->cell($value, 'td') . '</tr>';
        }

        $html .= '</tbody></table>';

        return $html;
    }

    private function cell(mixed $value, string $tag): string
    {
        if ($this->isSeparator($value)) {
            return '<' . $tag . '><hr class="console-separator"></' . $tag . '>';
        }

        $colspan = 1;
        if ($value instanceof TableCell) {
            if (method_exists($value, 'getColspan')) {
                $colspan = max(1, (int) $value->getColspan());
            }
            $value = (string) $value;
        }

        $attr = $colspan > 1 ? ' colspan="' . $colspan . '"' : '';
        $content = null === $value ? '' : (string) $this->formatter->format((string) $value);

        return '<' . $tag . $attr . '>' . $content . '</' . $tag . '>';
    }

    private function separatorRow(): string
    {
        return '<tr class="console-table__separator"><td><hr class="console-separator"></td></tr>';
    }

    private function isSeparator(mixed $value): bool
    {
        return $value instanceof TableSeparator;
    }

    /**
     * @param array<int, mixed> $headers
     */
    private function isRowList(array $headers): bool
    {
        foreach ($headers as $header) {
            if (is_array($header)) {
                return true;
            }
        }

        return false;
    }
}
