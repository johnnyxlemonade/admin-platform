<?php

declare(strict_types=1);

/*
 * This file is part of the Lemonade Framework.
 *
 * (c) Jan Mudrak <honzamudrak@gmail.com>
 *
 * This source file is licensed under the Apache License, Version 2.0.
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Lemonade\Admin\Export;

use Generator;
use RuntimeException;

/**
 * Converts tabular data into a secure UTF-8 CSV stream
 */
final readonly class CsvExport
{
    public const string CONTENT_TYPE = 'text/csv; charset=UTF-8';

    /**
     * Creates CSV files with a header and individual rows
     *
     * @param list<string> $header
     * @param iterable<array<int, bool|float|int|string|null>> $rows
     * @return Generator<int, string>
     */
    public function stream(array $header, iterable $rows): Generator
    {
        yield "\xEF\xBB\xBF";
        yield $this->line($header);

        foreach ($rows as $row) {
            yield $this->line($row);
        }
    }

    /**
     * Returns the headers for a private CSV download
     *
     * @return array<string, string>
     */
    public function downloadHeaders(string $filename): array
    {
        $safeFilename = str_replace(["\r", "\n", '"'], '', $filename);

        return [
            'Content-Disposition' => 'attachment; filename="' . $safeFilename . '"',
            'Cache-Control' => 'private, no-store',
        ];
    }

    /**
     * Writes a single CSV row without using a shared buffer for the entire export
     *
     * @param array<int, bool|float|int|string|null> $values
     */
    private function line(array $values): string
    {
        $stream = fopen('php://memory', 'w+b');
        if ($stream === false) {
            throw new RuntimeException('Unable to create CSV row stream.');
        }

        try {
            $written = fputcsv(
                stream: $stream,
                fields: array_map($this->escapeFormula(...), $values),
                separator: ';',
                enclosure: '"',
                escape: '',
                eol: "\r\n",
            );
            if ($written === false) {
                throw new RuntimeException('Unable to write CSV row.');
            }

            rewind($stream);
            $line = stream_get_contents($stream);
            if ($line === false) {
                throw new RuntimeException('Unable to read CSV row.');
            }

            return $line;
        } finally {
            fclose($stream);
        }
    }

    /**
     * Neutralizes the value that a spreadsheet editor might interpret as a formula
     */
    private function escapeFormula(bool|float|int|string|null $value): string
    {
        $text = match (true) {
            $value === null => '',
            $value === true => '1',
            $value === false => '0',
            default => (string) $value,
        };
        $trimmed = ltrim($text, " \t\r\n");

        return $trimmed !== '' && in_array($trimmed[0], ['=', '+', '-', '@'], true)
            ? "'" . $text
            : $text;
    }
}
