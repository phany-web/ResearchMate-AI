<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AiReadinessTest extends TestCase
{
    private const TOKEN = 'test-only-readiness-token-1234567890';
    private const URL = 'http://127.0.0.1:8001/internal/ready';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.researchmate_ai.url' => 'http://127.0.0.1:8001',
            'services.researchmate_ai.token' => self::TOKEN]);
        Http::preventStrayRequests();
    }

    public function test_command_reports_ready_with_authenticated_request(): void
    {
        Http::fake([self::URL => Http::response(['status' => 'ok'])]);

        $this->artisan('researchmate:ai-ready')->expectsOutput('AI service is ready.')->assertSuccessful();

        Http::assertSent(fn (Request $request) => $request->method() === 'GET'
            && $request->url() === self::URL
            && $request->hasHeader('Authorization', 'Bearer '.self::TOKEN)
            && $request->hasHeader('Accept', 'application/json'));
        Http::assertSentCount(1);
    }

    #[DataProvider('invalidTokens')]
    public function test_invalid_token_does_not_send_request(?string $token): void
    {
        config(['services.researchmate_ai.token' => $token]);
        Http::fake();

        $this->artisan('researchmate:ai-ready')->expectsOutput('AI service is not ready.')->assertFailed();
        Http::assertNothingSent();
    }

    public static function invalidTokens(): array
    {
        return [[null], [''], ['short'], [str_repeat('a', 31)], [str_repeat('a', 129)],
            [str_repeat('a', 32)."\n"], [str_repeat('a', 32).'!']];
    }

    #[DataProvider('invalidUrls')]
    public function test_invalid_url_does_not_send_request(?string $url): void
    {
        config(['services.researchmate_ai.url' => $url]);
        Http::fake();
        $this->artisan('researchmate:ai-ready')->expectsOutput('AI service is not ready.')->assertFailed();
        Http::assertNothingSent();
    }

    public static function invalidUrls(): array
    {
        return [[null], ['invalid'], ['file:///etc/example'], ['http://user@localhost:8001'],
            ['http://localhost:8001?token=x'], ['http://localhost:8001#fragment']];
    }

    #[DataProvider('failedResponses')]
    public function test_command_rejects_failed_or_invalid_readiness_response(mixed $body, int $status): void
    {
        Http::fake([self::URL => Http::response($body, $status)]);
        $this->artisan('researchmate:ai-ready')->expectsOutput('AI service is not ready.')
            ->doesntExpectOutput(self::TOKEN)->assertFailed();
    }

    public static function failedResponses(): array
    {
        return [[['status' => 'ok'], 201], [['status' => 'ok'], 401], [['status' => 'ok'], 503],
            [['status' => 'unavailable'], 200], [['token' => self::TOKEN], 200], ['not json', 200],
            [['status' => 'ok'], 302]];
    }

    public function test_command_handles_connection_timeout_without_leaking_credentials(): void
    {
        Http::fake([self::URL => Http::failedConnection('timeout: '.self::TOKEN)]);
        $this->artisan('researchmate:ai-ready')->expectsOutput('AI service is not ready.')
            ->doesntExpectOutput(self::TOKEN)->assertFailed();
    }
}
