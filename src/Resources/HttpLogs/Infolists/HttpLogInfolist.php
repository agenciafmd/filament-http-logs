<?php

declare(strict_types=1);

namespace Agenciafmd\HttpLogs\Resources\HttpLogs\Infolists;

use Agenciafmd\Admix\Resources\Infolists\Components\DateTimeEntry;
use Agenciafmd\HttpLogs\Models\HttpLog;
use Filament\Infolists\Components\KeyValueEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;

final class HttpLogInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('tabs')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make(__('Information'))
                            ->icon(Heroicon::OutlinedInformationCircle)
                            ->schema([
                                TextEntry::make('method')
                                    ->translateLabel()
                                    ->badge()
                                    ->color(static fn (string $state): string => self::methodColor($state)),
                                TextEntry::make('status')
                                    ->translateLabel()
                                    ->badge()
                                    ->color(static fn (?string $state): string => self::statusColor($state))
                                    ->placeholder(__('No response')),
                                TextEntry::make('url')
                                    ->translateLabel()
                                    ->fontFamily(FontFamily::Mono)
                                    ->copyable()
                                    ->copyMessage(__('Copied!'))
                                    ->columnSpanFull(),
                                KeyValueEntry::make('query')
                                    ->translateLabel()
                                    ->keyLabel(__('Parameter'))
                                    ->state(static fn (HttpLog $record): array => self::queryParameters($record->url))
                                    ->hidden(static fn (HttpLog $record): bool => self::queryParameters($record->url) === [])
                                    ->columnSpanFull(),
                                DateTimeEntry::make('created_at'),
                            ])
                            ->columns(),
                        Tab::make(__('Request'))
                            ->icon(Heroicon::OutlinedArrowUpTray)
                            ->schema([
                                ...self::bodyEntries('request_body'),
                                self::headersEntry('request_headers')
                                    ->hidden(static fn (): bool => ! config('filament-http-logs.show_request_headers')),
                            ])
                            ->hidden(static fn (HttpLog $record): bool => blank($record->request_body) && ! config('filament-http-logs.show_request_headers')),
                        Tab::make(__('Response'))
                            ->icon(Heroicon::OutlinedArrowDownTray)
                            ->badge(static fn (HttpLog $record): ?string => $record->status === null ? null : (string) $record->status)
                            ->badgeColor(static fn (HttpLog $record): string => self::statusColor($record->status === null ? null : (string) $record->status))
                            ->schema([
                                ...self::bodyEntries('response_body'),
                                self::headersEntry('response_headers')
                                    ->hidden(static fn (): bool => ! config('filament-http-logs.show_response_headers')),
                            ])
                            ->hidden(static fn (HttpLog $record): bool => blank($record->response_body) && ! config('filament-http-logs.show_response_headers')),
                    ]),
            ]);
    }

    /**
     * Os dados em tabela (campo e valor) para leitura e o JSON completo, que pode ser copiado.
     *
     * @return array{KeyValueEntry, TextEntry}
     */
    private static function bodyEntries(string $name): array
    {
        return [
            KeyValueEntry::make($name)
                ->translateLabel()
                ->keyLabel(__('Field'))
                ->state(static fn (HttpLog $record): array => self::flatten($record->{$name}))
                ->hidden(static fn (HttpLog $record): bool => ! is_array($record->{$name}) || $record->{$name} === []),
            TextEntry::make("{$name}_json")
                ->label(static fn (HttpLog $record): string => is_array($record->{$name}) ? __('JSON') : __('Content'))
                ->state(static fn (HttpLog $record): string => self::json($record->{$name}))
                ->formatStateUsing(static fn (string $state): HtmlString => new HtmlString('<pre style="white-space: pre-wrap; word-break: break-all;">' . e($state) . '</pre>'))
                ->fontFamily(FontFamily::Mono)
                ->size('xs')
                ->copyable()
                ->copyableState(static fn (string $state): string => $state)
                ->copyMessage(__('Copied!'))
                ->hidden(static fn (HttpLog $record): bool => blank($record->{$name})),
        ];
    }

    private static function headersEntry(string $name): KeyValueEntry
    {
        return KeyValueEntry::make($name)
            ->translateLabel()
            ->keyLabel(__('Header'))
            ->state(static fn (HttpLog $record): array => self::flatten($record->{$name}));
    }

    /**
     * @return array<string, mixed>
     */
    private static function flatten(mixed $value): array
    {
        return collect(Arr::dot(Arr::wrap($value ?? [])))
            ->map(static fn (mixed $item): mixed => is_array($item)
                ? collect($item)->filter(static fn (mixed $nested): bool => is_scalar($nested))->implode(', ')
                : $item)
            ->all();
    }

    private static function json(mixed $value): string
    {
        if (is_string($value)) {
            return $value;
        }

        return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '';
    }

    /**
     * @return array<string, mixed>
     */
    private static function queryParameters(string $url): array
    {
        parse_str((string) parse_url($url, PHP_URL_QUERY), $parameters);

        return self::flatten($parameters);
    }

    private static function methodColor(string $method): string
    {
        return match ($method) {
            'GET' => 'info',
            'POST' => 'success',
            'PATCH' => 'gray',
            'PUT' => 'warning',
            default => 'danger',
        };
    }

    private static function statusColor(?string $status): string
    {
        return match (true) {
            $status === null => 'gray',
            str_starts_with($status, '1') => 'gray',
            str_starts_with($status, '2') => 'success',
            str_starts_with($status, '3') => 'info',
            str_starts_with($status, '4') => 'warning',
            default => 'danger',
        };
    }
}
