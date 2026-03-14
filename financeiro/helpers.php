<?php
/**
 * ============================================================
 *  DiTech — Helpers do Módulo Financeiro (v2)
 *  Arquivo: financeiro/helpers.php
 *
 *  Baseado no schema real do banco ditech:
 *  - contas_receber: valor, valor_pago, forma_pagamento_id,
 *                    parcela_numero, parcela_total, grupo_id
 *  - contas_pagar:   mesmos campos + nota_fiscal, categoria (varchar)
 *  - formas_pagamento: tabela separada com id/nome/tipo
 * ============================================================
 */

// ── Formatação ────────────────────────────────────────────────
function moedaBR(float $v): string {
    return 'R$ ' . number_format(abs($v), 2, ',', '.');
}

function dataBR(?string $d): string {
    if (!$d || $d === '0000-00-00') return '—';
    return date('d/m/Y', strtotime($d));
}

function dataMySQL(string $d): string {
    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $d, $m)) {
        return "{$m[3]}-{$m[2]}-{$m[1]}";
    }
    return $d;
}

function parseMoeda(string $v): float {
    return (float) str_replace(['.', ','], ['', '.'], $v);
}

// ── Nome do cliente (PF usa nome, PJ usa razao_social) ────────
function nomeCliente(array $c): string {
    return $c['nome'] ?: $c['razao_social'] ?: '—';
}

// ── Badges de status (enum real: aberta,parcial,paga,cancelada,vencida) ──
function badgeStatus(string $status): string {
    $map = [
        'aberta'    => ['warning',   'Aberta'],
        'parcial'   => ['info',      'Parcial'],
        'paga'      => ['success',   'Paga'],
        'cancelada' => ['secondary', 'Cancelada'],
        'vencida'   => ['danger',    'Vencida'],
    ];
    [$cls, $lbl] = $map[$status] ?? ['secondary', ucfirst($status)];
    return "<span class=\"badge-status badge-{$cls}\">{$lbl}</span>";
}

// ── Verificar vencimento ──────────────────────────────────────
function isVencido(string $data): bool {
    return strtotime($data) < strtotime(date('Y-m-d'));
}

function diasAtraso(string $data): int {
    return (int) round((strtotime(date('Y-m-d')) - strtotime($data)) / 86400);
}

// ── Status automático baseado em pagamentos ───────────────────
function calcularStatus(float $valor, float $valorPago, string $dataVenc): string {
    if ($valorPago <= 0)                       return isVencido($dataVenc) ? 'vencida' : 'aberta';
    if (round($valorPago, 2) >= round($valor, 2)) return 'paga';
    return 'parcial';
}

// ── Registrar no histórico ────────────────────────────────────
function registrarHistorico(
    string $tabela,
    int    $registroId,
    string $acao,
    string $descricao,
    float  $valor     = 0,
    int    $usuarioId = 0
): void {
    getDB()->prepare(
        "INSERT INTO fin_historico (tabela, registro_id, acao, descricao, valor, usuario_id)
         VALUES (?, ?, ?, ?, ?, ?)"
    )->execute([$tabela, $registroId, $acao, $descricao, $valor, $usuarioId ?: null]);
}

// ── Lançar no fluxo de caixa ──────────────────────────────────
function lancarFluxo(
    string $data,
    string $tipo,
    float  $valor,
    string $descricao,
    ?int   $bancoId,
    string $origem,
    int    $origemId
): void {
    getDB()->prepare(
        "INSERT INTO fin_fluxo_caixa (data, tipo, valor, descricao, conta_bancaria_id, origem, origem_id)
         VALUES (?, ?, ?, ?, ?, ?, ?)"
    )->execute([$data, $tipo, $valor, $descricao, $bancoId, $origem, $origemId]);
}

// ── Remover lançamento do fluxo ───────────────────────────────
function removerFluxo(string $origem, int $origemId): void {
    getDB()->prepare(
        "DELETE FROM fin_fluxo_caixa WHERE origem=? AND origem_id=?"
    )->execute([$origem, $origemId]);
}

// ── Gerar próximo grupo_id ─────────────────────────────────────
// Usa MAX(COALESCE(grupo_id,0))+1 de forma segura
function proximoGrupoId(string $tabela): int {
    $tabela = ($tabela === 'receber') ? 'contas_receber' : 'contas_pagar';
    $max = (int) getDB()->query("SELECT COALESCE(MAX(grupo_id),0) FROM `{$tabela}`")->fetchColumn();
    return $max + 1;
}
