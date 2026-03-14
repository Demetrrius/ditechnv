<?php
/**
 * ============================================================
 *  DiTech — Relatórios: Exportar CSV
 *  Arquivo: relatorios/exportar.php
 *  Gera um arquivo .csv com os dados do período selecionado
 * ============================================================
 */
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('relatorios', 'visualizar');

$db  = getDB();
$mes = (int)input('mes', 'GET', date('n'));
$ano = (int)input('ano', 'GET', date('Y'));

$dataIni = "$ano-" . str_pad($mes, 2, '0', STR_PAD_LEFT) . "-01";
$dataFim = date('Y-m-t', strtotime($dataIni));

$meses = ['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
$nomeMes = $meses[$mes - 1];

// ── Busca todos os dados ──────────────────────────────────────

// Ordens de Serviço do período
$ordens = $db->query("
    SELECT
        os.numero,
        os.data_abertura,
        os.data_conclusao,
        os.status,
        os.prioridade,
        COALESCE(c.nome, c.razao_social) AS cliente,
        COALESCE(t.nome, 'Sem técnico')  AS tecnico,
        os.equipamento_tipo,
        os.equipamento_marca,
        os.equipamento_modelo,
        os.valor_servicos,
        os.valor_pecas,
        os.valor_total
    FROM ordens_servico os
    LEFT JOIN clientes c ON c.id = os.cliente_id
    LEFT JOIN tecnicos t ON t.id = os.tecnico_id
    WHERE os.data_abertura BETWEEN '$dataIni' AND '$dataFim'
    ORDER BY os.data_abertura ASC
")->fetchAll();

// Contas a Receber do período
$receber = $db->query("
    SELECT
        cr.descricao,
        cr.data_vencimento,
        cr.data_pagamento,
        cr.valor,
        cr.valor_pago,
        cr.desconto,
        cr.status,
        COALESCE(c.nome, c.razao_social, 'Sem cliente') AS cliente,
        fp.nome AS forma_pagamento
    FROM contas_receber cr
    LEFT JOIN clientes c ON c.id = cr.cliente_id
    LEFT JOIN formas_pagamento fp ON fp.id = cr.forma_pagamento_id
    WHERE cr.data_vencimento BETWEEN '$dataIni' AND '$dataFim'
    ORDER BY cr.data_vencimento ASC
")->fetchAll();

// Contas a Pagar do período
$pagar = $db->query("
    SELECT
        cp.descricao,
        cp.data_vencimento,
        cp.data_pagamento,
        cp.valor,
        cp.valor_pago,
        cp.status,
        COALESCE(f.nome, 'Sem fornecedor') AS fornecedor,
        cp.categoria
    FROM contas_pagar cp
    LEFT JOIN fornecedores f ON f.id = cp.fornecedor_id
    WHERE cp.data_vencimento BETWEEN '$dataIni' AND '$dataFim'
    ORDER BY cp.data_vencimento ASC
")->fetchAll();

// Vendas do período
$vendas = $db->query("
    SELECT
        v.numero,
        v.data_venda,
        COALESCE(c.nome, c.razao_social, 'Consumidor') AS cliente,
        u.nome AS atendente,
        v.subtotal,
        v.valor_desconto,
        v.valor_total,
        v.status
    FROM vendas v
    LEFT JOIN clientes c ON c.id = v.cliente_id
    LEFT JOIN usuarios u ON u.id = v.usuario_id
    WHERE DATE(v.data_venda) BETWEEN '$dataIni' AND '$dataFim'
    ORDER BY v.data_venda ASC
")->fetchAll();

// ── Helper para linha CSV ─────────────────────────────────────
function csvLinha(array $campos): string {
    $escapados = array_map(function($v) {
        $v = (string)($v ?? '');
        // Remove caracteres que quebram CSV
        $v = str_replace(["\r\n", "\n", "\r"], ' ', $v);
        // Se tem vírgula, ponto-e-vírgula ou aspas, envolve em aspas
        if (strpos($v, ';') !== false || strpos($v, '"') !== false || strpos($v, "\n") !== false) {
            $v = '"' . str_replace('"', '""', $v) . '"';
        }
        return $v;
    }, $campos);
    return implode(';', $escapados) . "\r\n";
}

function fmtData2(?string $d): string { return $d ? date('d/m/Y', strtotime($d)) : ''; }
function fmtMoedaCSV($v): string { return number_format((float)$v, 2, ',', '.'); }
function fmtStatus(string $s): string {
    $map = ['aberta'=>'Aberta','em_andamento'=>'Em andamento','aguardando_peca'=>'Ag. Peça','aguardando_aprovacao'=>'Ag. Aprovação','finalizada'=>'Finalizada','cancelada'=>'Cancelada','entregue'=>'Entregue','paga'=>'Paga','parcial'=>'Parcial','vencida'=>'Vencida'];
    return $map[$s] ?? ucfirst(str_replace('_', ' ', $s));
}

// ── Gera o CSV ────────────────────────────────────────────────
$nomeArquivo = "ditech_relatorio_{$nomeMes}_{$ano}.csv";

// Headers HTTP para download
header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $nomeArquivo . '"');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

// BOM UTF-8 para o Excel abrir corretamente com acentos
echo "\xEF\xBB\xBF";

$out = fopen('php://output', 'w');

// ══════════════════════════════════════════════════════════════
//  CABEÇALHO DO ARQUIVO
// ══════════════════════════════════════════════════════════════
fwrite($out, csvLinha(["DITECH - Relatório Gerencial"]));
fwrite($out, csvLinha(["Período: $nomeMes / $ano"]));
fwrite($out, csvLinha(["Gerado em: " . date('d/m/Y H:i') . " por " . $auth->getNome()]));
fwrite($out, csvLinha([]));

// ══════════════════════════════════════════════════════════════
//  1. ORDENS DE SERVIÇO
// ══════════════════════════════════════════════════════════════
fwrite($out, csvLinha(["=== ORDENS DE SERVIÇO ==="]));
fwrite($out, csvLinha(["Nº OS","Data Abertura","Data Conclusão","Status","Prioridade","Cliente","Técnico","Equipamento","Marca","Modelo","Vlr. Serviços","Vlr. Peças","Total"]));

foreach ($ordens as $o) {
    fwrite($out, csvLinha([
        $o['numero'],
        fmtData2($o['data_abertura']),
        fmtData2($o['data_conclusao']),
        fmtStatus($o['status']),
        ucfirst($o['prioridade']),
        $o['cliente'],
        $o['tecnico'],
        $o['equipamento_tipo'],
        $o['equipamento_marca'],
        $o['equipamento_modelo'],
        fmtMoedaCSV($o['valor_servicos']),
        fmtMoedaCSV($o['valor_pecas']),
        fmtMoedaCSV($o['valor_total']),
    ]));
}

// Totalizador OS
$totalOS    = count($ordens);
$faturOS    = array_sum(array_column($ordens, 'valor_total'));
$finalizadas = count(array_filter($ordens, fn($o) => $o['status'] === 'finalizada'));
fwrite($out, csvLinha([]));
fwrite($out, csvLinha(["Total OS: $totalOS","Finalizadas: $finalizadas","","","","","","","","","","","TOTAL:", fmtMoedaCSV($faturOS)]));
fwrite($out, csvLinha([]));

// ══════════════════════════════════════════════════════════════
//  2. CONTAS A RECEBER
// ══════════════════════════════════════════════════════════════
fwrite($out, csvLinha(["=== CONTAS A RECEBER ==="]));
fwrite($out, csvLinha(["Descrição","Vencimento","Pagamento","Valor","Valor Pago","Desconto","Status","Cliente","Forma Pgto"]));

foreach ($receber as $r) {
    fwrite($out, csvLinha([
        $r['descricao'],
        fmtData2($r['data_vencimento']),
        fmtData2($r['data_pagamento']),
        fmtMoedaCSV($r['valor']),
        fmtMoedaCSV($r['valor_pago']),
        fmtMoedaCSV($r['desconto']),
        fmtStatus($r['status']),
        $r['cliente'],
        $r['forma_pagamento'],
    ]));
}

$totalReceber = array_sum(array_column($receber, 'valor'));
$totalRecebido = array_sum(array_column($receber, 'valor_pago'));
fwrite($out, csvLinha([]));
fwrite($out, csvLinha(["","","TOTAL A RECEBER:", fmtMoedaCSV($totalReceber),"TOTAL RECEBIDO:", fmtMoedaCSV($totalRecebido)]));
fwrite($out, csvLinha([]));

// ══════════════════════════════════════════════════════════════
//  3. CONTAS A PAGAR
// ══════════════════════════════════════════════════════════════
fwrite($out, csvLinha(["=== CONTAS A PAGAR ==="]));
fwrite($out, csvLinha(["Descrição","Vencimento","Pagamento","Valor","Valor Pago","Status","Fornecedor","Categoria"]));

foreach ($pagar as $p) {
    fwrite($out, csvLinha([
        $p['descricao'],
        fmtData2($p['data_vencimento']),
        fmtData2($p['data_pagamento']),
        fmtMoedaCSV($p['valor']),
        fmtMoedaCSV($p['valor_pago']),
        fmtStatus($p['status']),
        $p['fornecedor'],
        $p['categoria'],
    ]));
}

$totalPagar = array_sum(array_column($pagar, 'valor'));
$totalPago  = array_sum(array_column($pagar, 'valor_pago'));
fwrite($out, csvLinha([]));
fwrite($out, csvLinha(["","","TOTAL A PAGAR:", fmtMoedaCSV($totalPagar),"TOTAL PAGO:", fmtMoedaCSV($totalPago)]));
fwrite($out, csvLinha([]));

// ══════════════════════════════════════════════════════════════
//  4. VENDAS
// ══════════════════════════════════════════════════════════════
fwrite($out, csvLinha(["=== VENDAS ==="]));
fwrite($out, csvLinha(["Nº Venda","Data","Cliente","Atendente","Subtotal","Desconto","Total","Status"]));

foreach ($vendas as $v) {
    fwrite($out, csvLinha([
        $v['numero'],
        fmtData2($v['data_venda']),
        $v['cliente'],
        $v['atendente'],
        fmtMoedaCSV($v['subtotal']),
        fmtMoedaCSV($v['valor_desconto']),
        fmtMoedaCSV($v['valor_total']),
        fmtStatus($v['status']),
    ]));
}

$totalVendas = array_sum(array_column($vendas, 'valor_total'));
fwrite($out, csvLinha([]));
fwrite($out, csvLinha(["Total vendas: " . count($vendas),"","","","","TOTAL:", fmtMoedaCSV($totalVendas)]));
fwrite($out, csvLinha([]));

// ══════════════════════════════════════════════════════════════
//  5. RESUMO EXECUTIVO
// ══════════════════════════════════════════════════════════════
$lucro = $totalRecebido - $totalPago;

fwrite($out, csvLinha(["=== RESUMO EXECUTIVO - $nomeMes/$ano ==="]));
fwrite($out, csvLinha(["Indicador","Valor"]));
fwrite($out, csvLinha(["Total de OS no período", $totalOS]));
fwrite($out, csvLinha(["OS Finalizadas", $finalizadas]));
fwrite($out, csvLinha(["Faturamento OS", fmtMoedaCSV($faturOS)]));
fwrite($out, csvLinha(["Total de Vendas", count($vendas)]));
fwrite($out, csvLinha(["Faturamento Vendas", fmtMoedaCSV($totalVendas)]));
fwrite($out, csvLinha(["Receita Recebida", fmtMoedaCSV($totalRecebido)]));
fwrite($out, csvLinha(["Despesas Pagas", fmtMoedaCSV($totalPago)]));
fwrite($out, csvLinha(["Resultado Líquido", fmtMoedaCSV($lucro)]));

fclose($out);
exit;
