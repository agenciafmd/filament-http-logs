<?php

declare(strict_types=1);

namespace Agenciafmd\HttpLogs\Tests\Feature\Resources;

use Agenciafmd\Admix\Database\Factories\UserFactory;
use Agenciafmd\HttpLogs\Models\HttpLog;
use Agenciafmd\HttpLogs\Resources\HttpLogs\Pages\ListHttpLogs;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

use function Pest\Laravel\actingAs;

pest()->extend(TestCase::class)->use(RefreshDatabase::class);

beforeEach(function (): void {
    actingAs(UserFactory::new()->create()->fresh(), 'admix-web');
});

it('shows the request and the response of the log in the view modal', function (): void {
    $httpLog = HttpLog::factory()->create([
        'url' => 'https://api.fmd.test/leads?page=2&source=site',
        'request_body' => ['customer' => ['name' => 'Maria Silva']],
        'response_body' => ['protocol' => 'ABC-123'],
        'status' => 201,
    ]);

    Livewire::test(ListHttpLogs::class)
        ->mountAction(TestAction::make('view')->table($httpLog))
        ->assertMountedActionModalSee([
            'https://api.fmd.test/leads?page=2&source=site',
            'source',
            'customer.name',
            'Maria Silva',
            '"protocol": "ABC-123"',
        ]);
});

it('hides the request tab when nothing was sent', function (): void {
    config(['filament-http-logs.show_request_headers' => false]);

    $httpLog = HttpLog::factory()->create([
        'request_body' => null,
        'response_body' => ['protocol' => 'ABC-123'],
    ]);

    Livewire::test(ListHttpLogs::class)
        ->mountAction(TestAction::make('view')->table($httpLog))
        ->assertMountedActionModalDontSee(__('Request'))
        ->assertMountedActionModalSee(__('Response'));
});
