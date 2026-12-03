<?php

namespace App\Actions;

use App\Classification\ClassifierException;
use App\Classification\TicketClassifier;
use App\Models\Ticket;

final class ClassifyTicket
{
    public function __construct(private readonly TicketClassifier $classifier) {}

    /**
     * Classify and store one incoming ticket.
     *
     * @throws ClassifierException
     */
    public function handle(string $subject, string $body, ?string $requester = null, string $source = 'manual'): Ticket
    {
        $classification = $this->classifier->classify($subject."\n".$body);
        $reasons = $this->classifier->reviewReasons($classification);
        $needsReview = $reasons !== [];

        $category = $classification->get('category');
        $priority = $classification->get('priority');
        $team = $classification->get('team');

        return Ticket::query()->create([
            'subject' => $subject,
            'body' => $body,
            'requester' => $requester,
            'source' => $source,
            'status' => $needsReview ? Ticket::NEEDS_REVIEW : Ticket::ROUTED,
            'category' => $category->label,
            'priority' => $priority->label,
            'team' => $team->label,
            'routed_team' => $needsReview ? null : $team->label,
            'predicted_category' => $category->label,
            'predicted_priority' => $priority->label,
            'predicted_team' => $team->label,
            'category_confidence' => $category->confidence,
            'priority_confidence' => $priority->confidence,
            'team_confidence' => $team->confidence,
            'classifier' => $this->classifier->driver(),
            'explanation' => [
                'dimensions' => $classification->toArray(),
                'review_reasons' => $reasons,
            ],
        ]);
    }
}
