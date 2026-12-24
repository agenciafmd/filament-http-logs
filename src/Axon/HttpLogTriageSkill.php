<?php

declare(strict_types=1);

namespace Agenciafmd\HttpLogs\Axon;

use Agenciafmd\Axon\Skills\AxonSkill;

/**
 * A triagem das falhas nos logs de integração.
 */
final class HttpLogTriageSkill extends AxonSkill
{
    public function name(): string
    {
        return 'triagem-de-integracoes';
    }

    public function title(): string
    {
        return 'Triagem de integrações';
    }

    public function whenToUse(): string
    {
        return 'Quando o usuário perguntar por que uma integração falhou, se os leads estão chegando ao CRM ou se há erros nos logs de integração.';
    }

    public function tools(): array
    {
        return ['http_logs_list'];
    }

    public function instructions(): string
    {
        return <<<'TXT'
            Objetivo: dizer se há falhas nas integrações, onde estão e o que verificar primeiro.

            1. Se o usuário citou um serviço ou endereço, busque por ele em http_logs_list, com limit 50. Senão, liste os 50 registros mais recentes.
            2. Se precisar de mais histórico, leia até 3 páginas. Os registros vêm do mais novo para o mais antigo.
            3. Considere falha todo status 400 ou maior. Agrupe pelo domínio da url e pelo status.
            4. Mostre um kpi com os registros lidos, as falhas e a taxa de falha, e uma table com domínio, status, quantidade e data da última falha, começando pela maior quantidade.
            5. Explique, para cada grupo principal, a causa provável e o próximo passo.

            O que cada status costuma indicar:
            - 400 ou 422: dados enviados em formato errado ou campo obrigatório vazio.
            - 401 ou 403: chave ou token inválido, vencido ou sem permissão.
            - 404: endereço errado ou recurso removido no outro sistema.
            - 429: chamadas demais em pouco tempo.
            - 500 ou maior: falha no outro sistema. Vale tentar de novo mais tarde e avisar o suporte dele.

            Regras:
            - Diga qual período os registros lidos cobrem. Não há filtro por data: não afirme nada sobre o que ficou fora dele.
            - Apresente a causa como provável, não como certa.
            - Não mostre tokens, senhas nem dados pessoais que apareçam nas urls.
            TXT;
    }
}
