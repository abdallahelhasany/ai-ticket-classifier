<?php

namespace Tests\Unit;

use App\Classification\Classifier;
use App\Classification\ClassifierException;
use App\Classification\HttpClassifier;
use App\Classification\LocalClassifier;
use App\Classification\TicketClassifier;
use App\Models\ClassificationRule;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HttpClassifierTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['classifier.http.api_key' => 'test-key', 'classifier.http.base_url' => 'https://llm.test/v1', 'classifier.http.model' => 'test-model']);
    }

    private function reply(array|string $content, int $status = 200): void
    {
        Http::fake(['llm.test/*' => Http::response([
            'choices' => [['message' => ['content' => is_array($content) ? json_encode($content) : $content]]],
        ], $status)]);
    }

    private function good(): array
    {
        return [
            'category' => ['label' => 'billing', 'confidence' => 0.91],
            'priority' => ['label' => 'high', 'confidence' => 0.7],
            'team' => ['label' => 'finance', 'confidence' => 0.88],
        ];
    }

    public function test_it_posts_the_ticket_to_the_configured_endpoint_and_parses_the_answer(): void
    {
        $this->reply($this->good());

        $result = app(HttpClassifier::class)->classify('I was charged twice');

        $this->assertSame('billing', $result->get('category')->label);
        $this->assertSame(0.91, $result->get('category')->confidence);
        $this->assertSame('http', $result->get('team')->source);
        $this->assertSame('http', $result->driver);

        Http::assertSent(function (Request $request) {
            $body = $request->data();

            return $request->url() === 'https://llm.test/v1/chat/completions'
                && $request->hasHeader('Authorization', 'Bearer test-key')
                && $body['model'] === 'test-model'
                && $body['temperature'] === 0
                && $body['messages'][1]['content'] === 'I was charged twice'
                && str_contains($body['messages'][0]['content'], 'feature_request')
                && str_contains($body['messages'][0]['content'], 'support_engineering');
        });
    }

    public function test_confidence_is_clamped_to_the_valid_range(): void
    {
        $answer = $this->good();
        $answer['category']['confidence'] = 7;
        $answer['priority']['confidence'] = -2;
        $this->reply($answer);

        $result = app(HttpClassifier::class)->classify('x');

        $this->assertSame(1.0, $result->get('category')->confidence);
        $this->assertSame(0.0, $result->get('priority')->confidence);
    }

    public function test_an_unknown_label_is_rejected_not_stored(): void
    {
        $answer = $this->good();
        $answer['category']['label'] = 'made_up';
        $this->reply($answer);

        $this->expectException(ClassifierException::class);
        $this->expectExceptionMessage('unknown category label');
        app(HttpClassifier::class)->classify('x');
    }

    public function test_invalid_json_content_is_an_error(): void
    {
        $this->reply('Sure! The category is billing.');

        $this->expectException(ClassifierException::class);
        app(HttpClassifier::class)->classify('x');
    }

    public function test_a_missing_dimension_is_an_error(): void
    {
        $answer = $this->good();
        unset($answer['team']);
        $this->reply($answer);

        $this->expectException(ClassifierException::class);
        app(HttpClassifier::class)->classify('x');
    }

    public function test_http_failure_is_an_error(): void
    {
        $this->reply([], 500);

        $this->expectException(ClassifierException::class);
        $this->expectExceptionMessage('HTTP 500');
        app(HttpClassifier::class)->classify('x');
    }

    public function test_it_refuses_to_run_without_an_api_key_and_makes_no_request(): void
    {
        config(['classifier.http.api_key' => null]);
        Http::fake();

        try {
            app(HttpClassifier::class)->classify('x');
            $this->fail('Expected an exception');
        } catch (ClassifierException $e) {
            $this->assertStringContainsString('CLASSIFIER_HTTP_API_KEY', $e->getMessage());
        }

        Http::assertNothingSent();
    }

    public function test_the_driver_setting_selects_the_implementation(): void
    {
        config(['classifier.driver' => 'local']);
        $this->assertInstanceOf(LocalClassifier::class, app()->make(Classifier::class));

        config(['classifier.driver' => 'http']);
        $this->assertInstanceOf(HttpClassifier::class, app()->make(Classifier::class));

        config(['classifier.driver' => 'nonsense']);
        $this->expectException(\InvalidArgumentException::class);
        app()->make(Classifier::class);
    }

    public function test_rules_still_win_over_the_http_classifier(): void
    {
        $this->reply($this->good());
        config(['classifier.driver' => 'http']);
        ClassificationRule::query()->create(['name' => 'Legal', 'match_type' => 'keyword', 'pattern' => 'lawsuit', 'category' => 'general', 'position' => 0, 'active' => true]);

        $result = app(TicketClassifier::class)->classify('We will file a lawsuit');

        $this->assertSame('general', $result->get('category')->label);
        $this->assertSame('rule', $result->get('category')->source);
        $this->assertSame('http', $result->get('team')->source);
    }
}
