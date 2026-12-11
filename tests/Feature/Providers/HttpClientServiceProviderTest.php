<?php

declare(strict_types=1);

namespace Agenciafmd\HttpLogs\Tests\Feature\Providers;

use Agenciafmd\HttpLogs\Models\HttpLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

it('logs the request and the response with the sensitive fields masked', function (): void {
    config()->set('filament-http-logs.enabled', true);
    Http::fake([
        'example.test/*' => Http::response(['ok' => true], 201, ['Content-Type' => 'application/json']),
    ]);

    Http::asJson()->post('https://example.test/api?token=abc&q=x', ['password' => 'secret', 'name' => 'Fulano']);

    $httpLog = HttpLog::query()->sole();
    expect($httpLog->url)->toBe('https://example.test/api?token=#######&q=x')
        ->and($httpLog->status)->toEqual(201)
        ->and($httpLog->request_body)->toEqual(['password' => '#######', 'name' => 'Fulano'])
        ->and($httpLog->response_body)->toBe(['ok' => true]);
});

it('masks hidden fields regardless of case, inside nested data and on every item of an array value', function (): void {
    config()->set('filament-http-logs.enabled', true);
    Http::fake([
        'example.test/*' => Http::response(['ok' => true], 201, ['Content-Type' => 'application/json']),
    ]);

    Http::asJson()->post('https://example.test/api', [
        'PASSWORD' => 'secret',
        'user' => ['token' => 'abc', 'name' => 'Fulano'],
        'token' => ['first', 'second'],
    ]);

    expect(HttpLog::query()->sole()->request_body)->toEqual([
        'PASSWORD' => '#######',
        'user' => ['token' => '#######', 'name' => 'Fulano'],
        'token' => ['#######', '#######'],
    ]);
});

it('does not log the requests to a denied host', function (): void {
    config()->set('filament-http-logs.enabled', true);
    config()->set('filament-http-logs.deny_hosts', ['https://denied.test']);
    Http::fake([
        'denied.test/*' => Http::response('ok'),
    ]);

    Http::get('https://denied.test/api');

    expect(HttpLog::query()->count())->toBe(0);
});

it('keeps an invalid xml body as text', function (): void {
    config()->set('filament-http-logs.enabled', true);
    Http::fake([
        'example.test/*' => Http::response('<invalid', 200, ['Content-Type' => 'application/xml']),
    ]);

    Http::get('https://example.test/feed');

    expect(HttpLog::query()->sole()->response_body)->toBe('<invalid');
});

it('masks the authorization header', function (): void {
    config()->set('filament-http-logs.enabled', true);
    Http::fake([
        'example.test/*' => Http::response(['ok' => true]),
    ]);

    Http::withToken('secret-key')->get('https://example.test/api');

    expect(HttpLog::query()->sole()->request_headers)->toMatchArray(['Authorization' => '#######']);
});

it('leaves the response body readable from the start after logging it', function (): void {
    config()->set('filament-http-logs.enabled', true);
    Http::fake([
        'example.test/*' => Http::response(['ok' => true], 200, ['Content-Type' => 'application/json']),
    ]);

    $response = Http::get('https://example.test/api');

    expect($response->toPsrResponse()->getBody()->getContents())->toBe('{"ok":true}')
        ->and(HttpLog::query()->sole()->response_body)->toBe(['ok' => true]);
});

it('does not read the body of a streamed response', function (): void {
    config()->set('filament-http-logs.enabled', true);
    Http::fake([
        'example.test/*' => Http::response("data: {\"ok\":true}\n\n", 200, ['Content-Type' => 'text/event-stream']),
    ]);

    $response = Http::withOptions(['stream' => true])->get('https://example.test/stream');

    expect($response->toPsrResponse()->getBody()->getContents())->toBe("data: {\"ok\":true}\n\n")
        ->and(HttpLog::query()->sole())
        ->status->toEqual(200)
        ->response_body->toBe(['content not logged: streamed response']);
});
