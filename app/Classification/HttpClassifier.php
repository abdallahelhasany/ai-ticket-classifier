<?php

namespace App\Classification;

use App\Models\Category;
use App\Models\Team;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Arr;
use JsonException;

/**
 * Adapter for an OpenAI-compatible /chat/completions endpoint. Configured only through
 * CLASSIFIER_HTTP_* environment variables. The demo never uses it.
 */
final class HttpClassifier implements Classifier
{
    public function __construct(private readonly HttpFactory $http) {}

    public function name(): string
    {
        return 'http';
    }

    public function classify(string $text): Classification
    {
        $config = config('classifier.http');

        if (blank($config['api_key'])) {
            throw new ClassifierException('The HTTP classifier is selected but CLASSIFIER_HTTP_API_KEY is not set.');
        }

        $allowed = [
            'category' => Category::query()->orderBy('slug')->pluck('slug')->all(),
            'priority' => config('classifier.priorities'),
            'team' => Team::query()->orderBy('slug')->pluck('slug')->all(),
        ];

        try {
            $response = $this->http
                ->withToken($config['api_key'])
                ->acceptJson()
                ->timeout($config['timeout'])
                ->post(rtrim($config['base_url'], '/').'/chat/completions', [
                    'model' => $config['model'],
                    'temperature' => 0,
                    'response_format' => ['type' => 'json_object'],
                    'messages' => [
                        ['role' => 'system', 'content' => $this->instructions($allowed)],
                        ['role' => 'user', 'content' => $text],
                    ],
                ]);
        } catch (ConnectionException $e) {
            throw new ClassifierException('The classifier endpoint could not be reached: '.$e->getMessage(), 0, $e);
        }

        if ($response->failed()) {
            throw new ClassifierException('The classifier endpoint answered with HTTP '.$response->status().'.');
        }

        $content = Arr::get($response->json(), 'choices.0.message.content');
        if (! is_string($content)) {
            throw new ClassifierException('The classifier endpoint returned no message content.');
        }

        try {
            $decoded = json_decode($content, true, 8, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            throw new ClassifierException('The classifier endpoint returned content that is not valid JSON.');
        }

        $results = [];
        foreach (config('classifier.dimensions') as $dimension) {
            $label = Arr::get($decoded, "$dimension.label");
            $confidence = Arr::get($decoded, "$dimension.confidence");

            if (! is_string($label) || ! in_array($label, $allowed[$dimension], true)) {
                throw new ClassifierException("The classifier endpoint returned an unknown {$dimension} label.");
            }
            if (! is_numeric($confidence)) {
                throw new ClassifierException("The classifier endpoint returned no confidence for {$dimension}.");
            }

            $results[$dimension] = new DimensionResult(
                dimension: $dimension,
                label: $label,
                confidence: round(min(1.0, max(0.0, (float) $confidence)), 4),
                source: 'http',
                alternatives: [['label' => $label, 'probability' => round(min(1.0, max(0.0, (float) $confidence)), 4)]],
            );
        }

        return new Classification($results, $this->name());
    }

    /** @param array<string, array<int, string>> $allowed */
    private function instructions(array $allowed): string
    {
        return 'You classify customer support tickets. Reply with a single JSON object of the form '
            .'{"category":{"label":"...","confidence":0.0},"priority":{"label":"...","confidence":0.0},"team":{"label":"...","confidence":0.0}}. '
            .'Confidence is your own probability between 0 and 1 that the label is right. '
            .'Allowed category labels: '.implode(', ', $allowed['category']).'. '
            .'Allowed priority labels: '.implode(', ', $allowed['priority']).'. '
            .'Allowed team labels: '.implode(', ', $allowed['team']).'. '
            .'Use only these labels. Do not add any other text.';
    }
}
