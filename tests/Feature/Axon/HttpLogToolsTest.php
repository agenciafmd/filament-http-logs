<?php

declare(strict_types=1);

namespace Agenciafmd\HttpLogs\Tests\Feature\Axon;

use Agenciafmd\Admix\Database\Factories\UserFactory;
use Agenciafmd\Admix\Models\User;
use Agenciafmd\Axon\Testing\AxonToolCaller;
use Agenciafmd\HttpLogs\Database\Factories\HttpLogFactory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

beforeEach(function (): void {
    if (! class_exists(AxonToolCaller::class)) {
        $this->markTestSkipped('agenciafmd/filament-axon não está instalado no projeto.');
    }

    Storage::fake('local');
    Storage::fake('public');

    $user = UserFactory::new()->create()->fresh();
    assert($user instanceof User);
    $this->user = $user;
});

it('publishes only the list of http logs, since the panel cannot create or edit them', function (): void {
    expect(collect(AxonToolCaller::names($this->user))->filter(static fn (string $name): bool => str_starts_with($name, 'http_logs_'))->values()->all())
        ->toBe(['http_logs_list']);
});

it('lists the http logs of a status', function (): void {
    HttpLogFactory::new()->create(['status' => 500, 'url' => 'https://api.test/falhou']);
    HttpLogFactory::new()->create(['status' => 200]);

    $result = AxonToolCaller::call('http_logs_list', ['status' => '500'], $this->user);

    expect($result->isError())->toBeFalse()
        ->and(collect($result->data['rows'] ?? [])->pluck('url')->all())->toBe(['https://api.test/falhou']);
});
