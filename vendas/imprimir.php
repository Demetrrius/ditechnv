<?php
/**
 * DiTech — Cupom de Venda
 * Formato térmico 80 colunas — sem sidebar/topbar
 */
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('vendas', 'visualizar');

$db = getDB();
$id = (int)input('id', 'GET', 0);

$stmt = $db->prepare("
    SELECT v.*,
           COALESCE(c.nome, c.razao_social, 'Consumidor') AS cliente_nome,
           u.nome AS usuario_nome
    FROM   vendas v
    LEFT JOIN clientes c ON c.id = v.cliente_id
    LEFT JOIN usuarios u ON u.id = v.usuario_id
    WHERE  v.id = ?
");
$stmt->execute([$id]);
$venda = $stmt->fetch();
if (!$venda) die('Venda não encontrada.');

$itens = $db->query("
    SELECT vi.quantidade, vi.valor_unitario, vi.valor_total, p.nome AS produto_nome
    FROM   venda_itens vi
    JOIN   produtos p ON p.id = vi.produto_id
    WHERE  vi.venda_id = {$id}
    ORDER BY vi.id
")->fetchAll();

$cfg = [];
foreach ($db->query("SELECT chave, valor FROM configuracoes_sistema WHERE chave IN
    ('empresa_nome','empresa_cnpj','empresa_telefone','empresa_endereco')")->fetchAll() as $r) {
    $cfg[$r['chave']] = $r['valor'];
}

$emp = strtoupper($cfg['empresa_nome'] ?? 'DITECH SISTEMAS');

// Helper: linha de 40 chars com texto à esquerda e valor à direita
function linhaCol(string $esq, string $dir, int $total = 40): string {
    $esq = mb_substr($esq, 0, $total - mb_strlen($dir) - 1);
    $espacos = $total - mb_strlen($esq) - mb_strlen($dir);
    return $esq . str_repeat(' ', max(1, $espacos)) . $dir;
}
function sep(string $c = '-', int $n = 40): string { return str_repeat($c, $n); }
function hv($v): string { return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8'); }
function mv($v): string { return 'R$ ' . number_format((float)$v, 2, ',', '.'); }
function mvr($v): string { return number_format((float)$v, 2, ',', '.'); }
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title>Cupom <?= hv($venda['numero'] ?? '#' . $id) ?></title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }

body {
    font-family: 'Courier New', Courier, monospace;
    font-size: 13px;
    color: #000;
    background: #f0f0f0;
    display: flex;
    flex-direction: column;
    align-items: center;
    min-height: 100vh;
    padding: 20px 10px;
}

/* Barra de ações — some na impressão */
.toolbar {
    display: flex; gap: 10px; align-items: center;
    margin-bottom: 16px;
    padding: 10px 16px;
    background: #fff;
    border-radius: 10px;
    box-shadow: 0 2px 8px rgba(0,0,0,.12);
    width: 100%; max-width: 420px;
}
.toolbar a, .toolbar button {
    padding: 8px 16px; border-radius: 7px; border: none;
    font-size: 12px; font-weight: 700; cursor: pointer;
    display: inline-flex; align-items: center; gap: 6px;
    text-decoration: none; font-family: Arial, sans-serif;
}
.btn-print { background: #0066FF; color: #fff; flex: 1; justify-content: center; }
.btn-back  { background: #f0f4ff; color: #333; border: 1px solid #c7d5f8 !important; }

/* Cupom */
.cupom {
    width: 100%;
    max-width: 380px;
    background: #fff;
    border: 1px solid #ddd;
    border-radius: 4px;
    padding: 18px 16px;
    box-shadow: 0 4px 16px rgba(0,0,0,.08);
    white-space: pre; /* preserva espaços da formatação */
    line-height: 1.6;
    overflow-x: auto;
}
.cupom .center { text-align: center; white-space: normal; }
.cupom .bold   { font-weight: 700; }
.total-line    { font-size: 14px; font-weight: 700; }

/* Impressão */
@page { margin: 4mm; size: 80mm auto; }
@media print {
    body { background: #fff; padding: 0; }
    .toolbar { display: none !important; }
    .cupom {
        box-shadow: none; border: none; padding: 0;
        max-width: 100%; font-size: 12px;
    }
}
</style>
</head>
<body>

<div class="toolbar">
    <a href="<?= BASE_URL ?>/vendas/ver.php?id=<?= $id ?>" class="btn-back">← Voltar</a>
    <button class="btn-print" onclick="window.print()">🖨️&nbsp; Imprimir Cupom</button>
</div>

<div class="cupom">
<div class="center bold" style="font-size:15px"><?= hv($emp) ?></div>
<?php if (!empty($cfg['empresa_cnpj'])): ?>
<div class="center" style="font-size:11px">CNPJ: <?= hv($cfg['empresa_cnpj']) ?></div>
<?php endif; ?>
<?php if (!empty($cfg['empresa_telefone'])): ?>
<div class="center" style="font-size:11px"><?= hv($cfg['empresa_telefone']) ?></div>
<?php endif; ?>
<?php if (!empty($cfg['empresa_endereco'])): ?>
<div class="center" style="font-size:11px"><?= hv($cfg['empresa_endereco']) ?></div>
<?php endif; ?>
<div><?= sep() ?></div>
<div class="center bold"><?= sep('=') ?></div>
<div class="center bold">        CUPOM DE VENDA        </div>
<div class="center bold"><?= sep('=') ?></div>
<div><?= sep() ?></div>
<?= "Data: " . date('d/m/Y H:i', strtotime($venda['data_venda'])) . "\n" ?>
<?= "Venda: #" . hv($venda['numero'] ?? $id) . "\n" ?>
<?php if (!empty($venda['cliente_nome'])): ?>
<?= "Cliente: " . hv($venda['cliente_nome']) . "\n" ?>
<?php endif; ?>
<div><?= sep() ?></div>
<div class="bold"><?= linhaCol('DESCRIÇÃO', 'TOTAL') ?></div>
<div><?= sep() ?></div>
<?php foreach ($itens as $it):
    $nome = hv($it['produto_nome']);
    $qtd  = (int)$it['quantidade'];
    $vun  = mvr($it['valor_unitario']);
    $vtot = mvr($it['valor_total']);
    // Linha nome truncado + total à direita
    echo linhaCol($nome, $vtot) . "\n";
    // Linha qtd x valor unitário
    echo "  " . $qtd . "x " . $vun . "\n";
endforeach; ?>
<div><?= sep() ?></div>
<?php if ($venda['valor_desconto'] > 0): ?>
<?= linhaCol('Subtotal', mvr($venda['subtotal'])) . "\n" ?>
<?= linhaCol('Desconto', '- ' . mvr($venda['valor_desconto'])) . "\n" ?>
<div><?= sep() ?></div>
<?php endif; ?>
<div class="total-line"><?= linhaCol('TOTAL: R$ ' . mvr($venda['valor_total']), '') ?></div>
<?php $pgto = 'DINHEIRO'; ?>
<?= "PGTO: " . hv($pgto) . "\n" ?>
<div><?= sep() ?></div>
<?php if (!empty($venda['usuario_nome'])): ?>
<?= "Atendente: " . hv($venda['usuario_nome']) . "\n" ?>
<?php endif; ?>
<div><?= sep() ?></div>
<div class="center">   Obrigado pela preferência!   </div>
<div><?= sep() ?></div>
<div class="center" style="font-size:11px"><?= date('d/m/Y H:i') ?></div>
</div>

<script>
if (new URLSearchParams(window.location.search).get('auto') === '1') {
    window.addEventListener('load', function () {
        setTimeout(function () { window.print(); }, 500);
    });
}
</script>
</body>
</html>
