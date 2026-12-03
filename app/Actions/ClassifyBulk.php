<?php

namespace App\Actions;

use App\Classification\ClassifierException;
use App\Models\Ticket;

final class ClassifyBulk
{
    public function __construct(private readonly ClassifyTicket $classify) {}

    /**
     * @param  array<int, array{line: int, subject: string, body: string, requester: ?string}>  $rows
     * @return array{tickets: array<int, Ticket>, failed: array<int, array{line: int, reason: string}>}
     */
    public function handle(array $rows): array
    {
        $tickets = [];
        $failed = [];

        foreach ($rows as $row) {
            try {
                $tickets[] = $this->classify->handle($row['subject'], $row['body'], $row['requester'], 'bulk');
            } catch (ClassifierException $e) {
                $failed[] = ['line' => $row['line'], 'reason' => $e->getMessage()];
            }
        }

        return ['tickets' => $tickets, 'failed' => $failed];
    }
}
