<?php

declare(strict_types=1);

namespace Agenciafmd\HttpLogs\Axon;

use Agenciafmd\Axon\Tools\ResourceTools;
use Agenciafmd\HttpLogs\Resources\HttpLogs\HttpLogResource;

/**
 * A consulta dos logs de integração no agente (filament-axon). Os logs só são listados: o Resource não tem páginas de
 * criar nem de editar, e os corpos das requisições ficam fora da listagem.
 */
final class HttpLogTools extends ResourceTools
{
    public function resource(): string
    {
        return HttpLogResource::class;
    }

    public function columns(): array
    {
        return ['id', 'method', 'url', 'status', 'created_at'];
    }

    public function writable(): array
    {
        return [];
    }

    public function required(): array
    {
        return [];
    }

    public function lookup(): array
    {
        return ['url'];
    }

    public function filters(): array
    {
        return ['method', 'status'];
    }

    public function files(): array
    {
        return [];
    }
}
