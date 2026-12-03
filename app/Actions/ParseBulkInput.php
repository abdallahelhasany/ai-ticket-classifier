<?php

namespace App\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

final class ParseBulkInput
{
    /**
     * Turn pasted text (one ticket per line) or an uploaded CSV into ticket rows.
     * A CSV may have a header with subject/body/text/message/requester columns; without one
     * the first column is the ticket text.
     *
     * @return array{rows: array<int, array{line: int, subject: string, body: string, requester: ?string}>, skipped: array<int, array{line: int, reason: string}>}
     */
    public function handle(?string $pasted, ?UploadedFile $file): array
    {
        $rows = [];
        $skipped = [];

        if ($file !== null) {
            $this->fromCsv($file, $rows, $skipped);
        }

        if ($pasted !== null && trim($pasted) !== '') {
            foreach (preg_split('/\R/u', $pasted) as $index => $line) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $rows[] = ['line' => $index + 1, 'subject' => Str::limit($line, 70, '...'), 'body' => $line, 'requester' => null];
            }
        }

        return ['rows' => $rows, 'skipped' => $skipped];
    }

    private function fromCsv(UploadedFile $file, array &$rows, array &$skipped): void
    {
        $handle = fopen($file->getRealPath(), 'r');
        $header = null;
        $line = 0;

        while (($record = fgetcsv($handle, 0, ',', '"', '')) !== false) {
            $line++;
            if ($line === 1 && isset($record[0])) {
                $record[0] = ltrim($record[0], "\xEF\xBB\xBF");
            }

            if ($record === [null] || count(array_filter($record, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;
            }

            if ($line === 1) {
                $names = array_map(fn ($c) => Str::lower(trim((string) $c)), $record);
                if (array_intersect($names, ['subject', 'body', 'text', 'message', 'requester', 'title'])) {
                    $header = $names;

                    continue;
                }
            }

            $row = $header ? $this->assoc($header, $record) : ['text' => trim((string) ($record[0] ?? ''))];

            $subject = trim($row['subject'] ?? $row['title'] ?? '');
            $body = trim($row['body'] ?? $row['text'] ?? $row['message'] ?? '');

            if ($body === '' && $subject === '') {
                $skipped[] = ['line' => $line, 'reason' => 'no ticket text'];

                continue;
            }

            $rows[] = [
                'line' => $line,
                'subject' => $subject !== '' ? Str::limit($subject, 160, '') : Str::limit($body, 70, '...'),
                'body' => $body !== '' ? $body : $subject,
                'requester' => ($row['requester'] ?? '') !== '' ? Str::limit(trim($row['requester']), 160, '') : null,
            ];
        }

        fclose($handle);
    }

    /** @return array<string, string> */
    private function assoc(array $header, array $record): array
    {
        $row = [];
        foreach ($header as $i => $name) {
            $row[$name] = trim((string) ($record[$i] ?? ''));
        }

        return $row;
    }
}
