<?php
/**
 * DiTech — OS: Impressão
 * Página limpa para impressão/PDF (sem sidebar/topbar)
 */
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('os', 'visualizar');

$db = getDB();
$id = (int)input('id', 'GET', 0);

$stmt = $db->prepare("
    SELECT os.*,
           COALESCE(c.nome, c.razao_social)  AS cliente_nome,
           COALESCE(c.cpf, c.cnpj)           AS cliente_doc,
           c.tipo AS cliente_tipo,
           c.celular AS cliente_cel,
           c.telefone AS cliente_tel,
           c.email AS cliente_email,
           c.logradouro, c.numero AS end_numero, c.complemento,
           c.bairro, c.cidade, c.estado,
           t.nome AS tecnico_nome,
           u.nome AS usuario_nome
    FROM   ordens_servico os
    JOIN   clientes  c ON c.id = os.cliente_id
    LEFT JOIN tecnicos  t ON t.id = os.tecnico_id
    LEFT JOIN usuarios  u ON u.id = os.usuario_abertura_id
    WHERE  os.id = ?
");
$stmt->execute([$id]);
$os = $stmt->fetch();
if (!$os) die('OS não encontrada.');

$servicos = $db->query("SELECT oss.quantidade, oss.valor_unitario, oss.valor_total, s.nome FROM os_servicos oss JOIN servicos s ON s.id=oss.servico_id WHERE oss.os_id={$id}")->fetchAll();
$produtos = $db->query("SELECT osp.quantidade, osp.valor_unitario, osp.valor_total, p.nome FROM os_produtos osp JOIN produtos p ON p.id=osp.produto_id WHERE osp.os_id={$id}")->fetchAll();
$historico = $db->query("SELECT h.criado_em, h.descricao, h.status_novo, u.nome AS usuario FROM os_historico h LEFT JOIN usuarios u ON u.id=h.usuario_id WHERE h.os_id={$id} ORDER BY h.criado_em ASC")->fetchAll();

$cfg = [];
foreach ($db->query("SELECT chave, valor FROM configuracoes_sistema WHERE chave IN ('empresa_nome','empresa_cnpj','empresa_telefone','empresa_email','empresa_endereco')")->fetchAll() as $r) $cfg[$r['chave']] = $r['valor'];

function fmt2($v) { return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8') ?: '—'; }
function moeda2($v) { return 'R$ ' . number_format((float)$v, 2, ',', '.'); }
function data2($d) { return $d ? date('d/m/Y', strtotime($d)) : '—'; }
function datahora2($d) { return $d ? date('d/m/Y H:i', strtotime($d)) : '—'; }
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title>OS <?= fmt2($os['numero']) ?></title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: Arial, sans-serif;
    font-size: 12px;
    color: #1a1a2e;
    background: #fff;
    padding: 20px;
    max-width: 820px;
    margin: 0 auto;
}
@page { margin: 10mm; size: A4; }
@media print { body { padding: 0; } .btn-toolbar { display: none !important; } }

/* ── Toolbar (some para tela, some para impressão) ── */
.btn-toolbar {
    display: flex; gap: 8px; align-items: center;
    margin-bottom: 16px; padding: 10px 14px;
    background: #f0f4ff; border-radius: 10px;
    border: 1px solid #c7d5f8;
}
.btn-toolbar a, .btn-toolbar button {
    padding: 6px 14px; border-radius: 7px; border: none;
    font-size: 12px; font-weight: 600; cursor: pointer;
    display: flex; align-items: center; gap: 5px; text-decoration: none;
    font-family: Arial, sans-serif;
}
.btn-print { background: #0066FF; color: white; }
.btn-back  { background: #fff; color: #333; border: 1px solid #ccc !important; }

/* ── Cabeçalho ── */
.header {
    display: flex; justify-content: space-between; align-items: flex-start;
    border-bottom: 3px solid #0066FF; padding-bottom: 14px; margin-bottom: 16px;
}
.empresa-nome { font-size: 20px; font-weight: 800; color: #0066FF; }
.empresa-info { font-size: 10px; color: #666; margin-top: 3px; line-height: 1.7; }
.os-numero-titulo { font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 1.5px; color: #888; }
.os-numero { font-size: 18px; font-weight: 800; color: #1a1a2e; font-family: 'Courier New', monospace; }
.badge-status {
    display: inline-block; padding: 3px 10px; border-radius: 4px;
    font-size: 10px; font-weight: 700; letter-spacing: 1px;
    background: #0066FF; color: white; margin-top: 5px;
}

/* ── Seções ── */
.section { border: 1px solid #dde4f5; border-radius: 8px; overflow: hidden; margin-bottom: 12px; }
.section-title {
    background: #f4f7ff; padding: 7px 14px;
    font-size: 10px; font-weight: 700; text-transform: uppercase;
    letter-spacing: 1px; color: #0066FF;
    border-bottom: 1px solid #dde4f5;
}
.section-body { padding: 12px 14px; }

/* ── Grid ── */
.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; }
.grid-4 { display: grid; grid-template-columns: repeat(4,1fr); gap: 10px; }
.field-label { font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: .8px; color: #888; margin-bottom: 2px; }
.field-value { font-size: 12px; font-weight: 600; color: #1a1a2e; }

/* ── Tabelas ── */
table { width: 100%; border-collapse: collapse; }
thead th {
    background: #f4f7ff; padding: 7px 10px;
    text-align: left; font-size: 10px; font-weight: 700;
    text-transform: uppercase; letter-spacing: .6px; color: #0066FF;
    border-bottom: 1px solid #dde4f5;
}
tbody td { padding: 7px 10px; border-bottom: 1px solid #f0f4ff; color: #1a1a2e; }
tbody tr:last-child td { border-bottom: none; }
.t-right { text-align: right; }
.t-center { text-align: center; }

/* ── Totais ── */
.totais-box { padding: 12px 14px; }
.totais-linha {
    display: flex; justify-content: space-between;
    padding: 5px 0; border-bottom: 1px solid #f0f4ff; font-size: 12px;
}
.totais-linha:last-child { border-bottom: none; }
.totais-total {
    display: flex; justify-content: space-between;
    padding: 10px 0 2px; font-size: 18px; font-weight: 800; color: #16a34a;
    border-top: 2px solid #dde4f5; margin-top: 4px;
}

/* ── Histórico ── */
.hist-item { padding: 7px 0; border-bottom: 1px solid #f0f4ff; font-size: 11px; }
.hist-item:last-child { border-bottom: none; }
.hist-data { font-size: 10px; color: #888; }
.sem-dados { color: #aaa; font-size: 11px; font-style: italic; }

/* ── Assinaturas ── */
.assinaturas {
    display: grid; grid-template-columns: 1fr 1fr;
    gap: 30px; margin: 16px 0 12px;
}
.assin-area { border-top: 1px solid #333; padding-top: 6px; font-size: 10px; text-align: center; }

/* ── Rodapé ── */
.footer {
    display: flex; justify-content: space-between;
    font-size: 9px; color: #aaa;
    border-top: 1px solid #eee; padding-top: 8px; margin-top: 10px;
}
</style>
</head>
<body>

<!-- Toolbar (só na tela) -->
<div class="btn-toolbar">
    <a href="<?= BASE_URL ?>/os/ver.php?id=<?= $id ?>" class="btn-back">← Voltar</a>
    <button class="btn-print" onclick="window.print()">🖨️ Imprimir / PDF</button>
</div>

<!-- Cabeçalho -->
<div class="header">
    <div>
        <div class="empresa-nome"><?= fmt2($cfg['empresa_nome'] ?? 'DiTech') ?></div>
        <div class="empresa-info">
            <?php if (!empty($cfg['empresa_cnpj'])): ?>CNPJ: <?= fmt2($cfg['empresa_cnpj']) ?><br><?php endif; ?>
            <?php if (!empty($cfg['empresa_telefone'])): ?><?= fmt2($cfg['empresa_telefone']) ?><br><?php endif; ?>
            <?php if (!empty($cfg['empresa_email'])): ?><?= fmt2($cfg['empresa_email']) ?><br><?php endif; ?>
            <?php if (!empty($cfg['empresa_endereco'])): ?><?= fmt2($cfg['empresa_endereco']) ?><?php endif; ?>
        </div>
    </div>
    <div style="text-align:right">
        <div class="os-numero-titulo">Ordem de Serviço</div>
        <div class="os-numero"><?= fmt2($os['numero']) ?></div>
        <div>
            <?php
            $statusLabel = ['aberta'=>'ABERTA','em_andamento'=>'EM ANDAMENTO','aguardando_peca'=>'AG. PEÇA','aguardando_aprovacao'=>'AG. APROVAÇÃO','finalizada'=>'FINALIZADA','cancelada'=>'CANCELADA','entregue'=>'ENTREGUE'];
            $statusCor   = ['aberta'=>'#0066FF','em_andamento'=>'#D97706','aguardando_peca'=>'#7C3AED','aguardando_aprovacao'=>'#06B6D4','finalizada'=>'#10B981','cancelada'=>'#EF4444','entregue'=>'#059669'];
            $sCor = $statusCor[$os['status']] ?? '#888';
            ?>
            <span class="badge-status" style="background:<?= $sCor ?>"><?= $statusLabel[$os['status']] ?? strtoupper($os['status']) ?></span>
        </div>
        <div style="font-size:10px;color:#666;margin-top:4px">Abertura: <?= data2($os['data_abertura']) ?></div>
    </div>
</div>

<!-- Cliente -->
<div class="section">
    <div class="section-title">Cliente</div>
    <div class="section-body">
        <div class="grid-3">
            <div>
                <div class="field-label">Nome / Razão Social</div>
                <div class="field-value" style="font-size:13px"><?= fmt2($os['cliente_nome']) ?></div>
            </div>
            <div>
                <div class="field-label"><?= $os['cliente_tipo'] === 'PF' ? 'CPF' : 'CNPJ' ?></div>
                <div class="field-value"><?= fmt2($os['cliente_doc']) ?></div>
            </div>
            <div>
                <div class="field-label">Celular</div>
                <div class="field-value"><?= fmt2($os['cliente_cel']) ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Equipamento -->
<div class="section">
    <div class="section-title">Equipamento</div>
    <div class="section-body">
        <div class="grid-4">
            <div><div class="field-label">Tipo</div><div class="field-value"><?= fmt2($os['equipamento_tipo']) ?></div></div>
            <div><div class="field-label">Marca</div><div class="field-value"><?= fmt2($os['equipamento_marca']) ?></div></div>
            <div><div class="field-label">Modelo</div><div class="field-value"><?= fmt2($os['equipamento_modelo']) ?></div></div>
            <div><div class="field-label">Nº de Série</div><div class="field-value"><?= fmt2($os['equipamento_serie']) ?></div></div>
        </div>
        <?php if (!empty($os['problema_relatado'])): ?>
        <div style="margin-top:10px">
            <div class="field-label">Defeito / Problema Relatado</div>
            <div class="field-value" style="font-weight:400;margin-top:3px"><?= fmt2($os['problema_relatado']) ?></div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Serviços -->
<?php if (!empty($servicos)): ?>
<div class="section">
    <div class="section-title">Serviços</div>
    <table>
        <thead>
            <tr>
                <th>SERVIÇO</th>
                <th class="t-center" style="width:70px">QTD</th>
                <th class="t-right" style="width:110px">VALOR</th>
                <th class="t-right" style="width:110px">TOTAL</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($servicos as $s): ?>
        <tr>
            <td><?= fmt2($s['nome']) ?></td>
            <td class="t-center"><?= number_format($s['quantidade'], 2, '.', '') ?></td>
            <td class="t-right"><?= moeda2($s['valor_unitario']) ?></td>
            <td class="t-right" style="font-weight:700"><?= moeda2($s['valor_total']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- Produtos -->
<?php if (!empty($produtos)): ?>
<div class="section">
    <div class="section-title">Produtos</div>
    <table>
        <thead>
            <tr>
                <th>PRODUTO</th>
                <th class="t-center" style="width:70px">QTD</th>
                <th class="t-right" style="width:110px">VALOR</th>
                <th class="t-right" style="width:110px">TOTAL</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($produtos as $p): ?>
        <tr>
            <td><?= fmt2($p['nome']) ?></td>
            <td class="t-center"><?= (int)$p['quantidade'] ?></td>
            <td class="t-right"><?= moeda2($p['valor_unitario']) ?></td>
            <td class="t-right" style="font-weight:700"><?= moeda2($p['valor_total']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- Totais -->
<div class="section">
    <div class="totais-box">
        <?php if ($os['valor_servicos'] > 0): ?>
        <div class="totais-linha"><span>Total Serviços</span><span><?= moeda2($os['valor_servicos']) ?></span></div>
        <?php endif; ?>
        <?php if ($os['valor_produtos'] > 0): ?>
        <div class="totais-linha"><span>Total Produtos</span><span><?= moeda2($os['valor_produtos']) ?></span></div>
        <?php endif; ?>
        <?php if ($os['valor_desconto'] > 0): ?>
        <div class="totais-linha" style="color:#DC2626"><span>Desconto</span><span>− <?= moeda2($os['valor_desconto']) ?></span></div>
        <?php endif; ?>
        <div class="totais-total">
            <span>Total Geral:</span>
            <span><?= moeda2($os['valor_total']) ?></span>
        </div>
    </div>
</div>

<!-- Histórico -->
<div class="section">
    <div class="section-title">Histórico</div>
    <div class="section-body">
        <?php if (empty($historico)): ?>
            <div class="sem-dados">Sem histórico.</div>
        <?php else: ?>
            <?php foreach ($historico as $h): ?>
            <div class="hist-item">
                <span class="hist-data"><?= datahora2($h['criado_em']) ?></span>
                <?php if (!empty($h['usuario'])): ?> · <strong><?= fmt2($h['usuario']) ?></strong><?php endif; ?>
                <?php if (!empty($h['descricao'])): ?> · <?= fmt2($h['descricao']) ?><?php endif; ?>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<!-- Assinaturas -->
<div class="assinaturas">
    <div>
        <div style="height:35px"></div>
        <div class="assin-area">Assinatura do Cliente<br><strong><?= fmt2($os['cliente_nome']) ?></strong></div>
    </div>
    <div>
        <div style="height:35px"></div>
        <div class="assin-area">Assinatura do Técnico / Empresa<br><strong><?= fmt2($cfg['empresa_nome'] ?? 'DiTech') ?></strong></div>
    </div>
</div>

<!-- Rodapé -->
<div class="footer">
    <span><?= fmt2($cfg['empresa_nome'] ?? 'DiTech') ?></span>
    <span>OS: <?= fmt2($os['numero']) ?> · Impresso em: <?= date('d/m/Y H:i') ?></span>
    <span>Por: <?= h($auth->getNome()) ?></span>
</div>

</body>
</html>
