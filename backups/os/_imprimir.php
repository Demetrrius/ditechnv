<?php
/**
 * ============================================================
 *  DiTech — OS: Impressão / PDF
 *  Arquivo: os/imprimir.php
 *  Gera uma página HTML otimizada para impressão/PDF
 *  (Ctrl+P ou "Salvar como PDF" no navegador)
 * ============================================================
 */
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('os', 'visualizar');

$db = getDB();
$id = (int)input('id', 'GET', 0);

// Carrega OS completa
$stmt = $db->prepare("
    SELECT os.*,
           COALESCE(c.nome, c.razao_social)  AS cliente_nome,
           COALESCE(c.cpf, c.cnpj)           AS cliente_doc,
           c.tipo                             AS cliente_tipo,
           c.celular                          AS cliente_cel,
           c.telefone                         AS cliente_tel,
           c.email                            AS cliente_email,
           c.logradouro, c.numero AS end_numero, c.complemento,
           c.bairro, c.cidade, c.estado, c.cep,
           t.nome                             AS tecnico_nome,
           u.nome                             AS usuario_nome
    FROM   ordens_servico os
    JOIN   clientes  c ON c.id = os.cliente_id
    LEFT JOIN tecnicos  t ON t.id = os.tecnico_id
    LEFT JOIN usuarios  u ON u.id = os.usuario_abertura_id
    WHERE  os.id = ?
");
$stmt->execute([$id]);
$os = $stmt->fetch();
if (!$os) { die('OS não encontrada.'); }

// Serviços
$servicos = $db->query("
    SELECT oss.quantidade, oss.valor_unitario, oss.valor_total, s.nome
    FROM   os_servicos oss JOIN servicos s ON s.id = oss.servico_id
    WHERE  oss.os_id = {$id}
")->fetchAll();

// Produtos
$produtos = $db->query("
    SELECT osp.quantidade, osp.valor_unitario, osp.valor_total, p.nome, p.unidade
    FROM   os_produtos osp JOIN produtos p ON p.id = osp.produto_id
    WHERE  osp.os_id = {$id}
")->fetchAll();

// Configurações da empresa
$cfg = [];
$rows = $db->query("SELECT chave, valor FROM configuracoes_sistema WHERE chave IN ('empresa_nome','empresa_cnpj','empresa_telefone','empresa_email','empresa_endereco','empresa_cidade','empresa_logo')")->fetchAll();
foreach ($rows as $r) $cfg[$r['chave']] = $r['valor'];

$empresaNome = $cfg['empresa_nome'] ?? 'DiTech';
$empresaCNPJ = $cfg['empresa_cnpj'] ?? '';
$empresaTel  = $cfg['empresa_telefone'] ?? '';
$empresaEmail= $cfg['empresa_email'] ?? '';
$empresaEnd  = $cfg['empresa_endereco'] ?? '';
$empresaCid  = $cfg['empresa_cidade'] ?? '';

function fmt(?string $v): string { return $v ? htmlspecialchars($v, ENT_QUOTES, 'UTF-8') : '—'; }
function fmtMoeda(float $v): string { return 'R$ ' . number_format($v, 2, ',', '.'); }
function fmtData(?string $d): string {
    if (!$d) return '—';
    return date('d/m/Y', strtotime($d));
}
function fmtDoc(?string $v, string $tipo): string {
    $v = preg_replace('/\D/', '', $v ?? '');
    if ($tipo === 'PF' && strlen($v) === 11)
        return substr($v,0,3).'.'.substr($v,3,3).'.'.substr($v,6,3).'-'.substr($v,9,2);
    if ($tipo === 'PJ' && strlen($v) === 14)
        return substr($v,0,2).'.'.substr($v,2,3).'.'.substr($v,5,3).'/'.substr($v,8,4).'-'.substr($v,12,2);
    return $v ?: '—';
}
function fmtTel(?string $v): string {
    $v = preg_replace('/\D/', '', $v ?? '');
    if (strlen($v) === 11) return '('.substr($v,0,2).') '.substr($v,2,5).'-'.substr($v,7,4);
    if (strlen($v) === 10) return '('.substr($v,0,2).') '.substr($v,2,4).'-'.substr($v,6,4);
    return $v ?: '—';
}

$statusLabel = [
    'aberta'               => 'ABERTA',
    'em_andamento'         => 'EM ANDAMENTO',
    'aguardando_peca'      => 'AG. PEÇA',
    'aguardando_aprovacao' => 'AG. APROVAÇÃO',
    'finalizada'           => 'FINALIZADA',
    'cancelada'            => 'CANCELADA',
    'entregue'             => 'ENTREGUE',
][$os['status']] ?? strtoupper($os['status']);

$prioLabel = [
    'urgente' => 'URGENTE',
    'alta'    => 'ALTA',
    'normal'  => 'NORMAL',
    'baixa'   => 'BAIXA',
][$os['prioridade']] ?? strtoupper($os['prioridade']);

?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>OS <?= fmt($os['numero']) ?> — <?= fmt($empresaNome) ?></title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: 'Segoe UI', Arial, sans-serif;
    font-size: 12px;
    color: #1a1a2e;
    background: #fff;
    padding: 24px;
    max-width: 800px;
    margin: 0 auto;
}

/* ── Cabeçalho ── */
.header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    padding-bottom: 16px;
    border-bottom: 3px solid #0066FF;
    margin-bottom: 16px;
}
.empresa-nome {
    font-size: 22px;
    font-weight: 800;
    color: #0066FF;
    letter-spacing: -0.5px;
}
.empresa-info { font-size: 11px; color: #555; margin-top: 4px; line-height: 1.6; }
.os-numero-box {
    text-align: right;
}
.os-numero {
    font-size: 20px;
    font-weight: 800;
    color: #0066FF;
    font-family: 'Courier New', monospace;
    letter-spacing: 1px;
}
.os-titulo {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    color: #888;
    margin-bottom: 4px;
}
.badge-status {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 4px;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1px;
    background: #0066FF;
    color: white;
    margin-top: 4px;
}

/* ── Seções ── */
.section {
    margin-bottom: 14px;
    border: 1px solid #e2e8f8;
    border-radius: 10px;
    overflow: hidden;
}
.section-title {
    background: #f0f4ff;
    padding: 7px 14px;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1.5px;
    color: #0066FF;
    border-bottom: 1px solid #e2e8f8;
}
.section-body { padding: 12px 14px; }

/* ── Grid de dados ── */
.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; }
.grid-4 { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; }
.grid-5 { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; }

.field { margin-bottom: 0; }
.field-label {
    font-size: 9px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 1px;
    color: #888;
    margin-bottom: 2px;
}
.field-value {
    font-size: 12px;
    font-weight: 600;
    color: #1a1a2e;
    line-height: 1.4;
}

/* ── Tabelas ── */
table {
    width: 100%;
    border-collapse: collapse;
    font-size: 12px;
}
thead th {
    background: #f0f4ff;
    padding: 7px 10px;
    text-align: left;
    font-size: 10px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .8px;
    color: #0066FF;
    border-bottom: 1px solid #e2e8f8;
}
tbody td {
    padding: 8px 10px;
    border-bottom: 1px solid #f0f4ff;
    color: #1a1a2e;
    vertical-align: top;
}
tbody tr:last-child td { border-bottom: none; }
.text-right { text-align: right; }
.fw-bold { font-weight: 700; }

/* ── Totais ── */
.totais-box {
    margin-top: 8px;
    border-top: 2px solid #0066FF;
}
.totais-linha {
    display: flex;
    justify-content: space-between;
    padding: 5px 10px;
    font-size: 12px;
    border-bottom: 1px solid #f0f4ff;
}
.totais-linha.grande {
    background: #0066FF;
    color: white;
    font-size: 14px;
    font-weight: 800;
    border-radius: 0 0 8px 8px;
}
.totais-linha.grande span { color: white; }

/* ── Texto longo ── */
.texto-longo {
    font-size: 12px;
    line-height: 1.6;
    color: #333;
    white-space: pre-wrap;
    background: #f8faff;
    padding: 10px;
    border-radius: 6px;
    border: 1px solid #e2e8f8;
    min-height: 40px;
}

/* ── Assinaturas ── */
.assinaturas {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 30px;
    margin-top: 20px;
    padding-top: 16px;
    border-top: 1px solid #e2e8f8;
}
.assin-linha {
    border-top: 1px solid #333;
    padding-top: 6px;
    font-size: 11px;
    color: #555;
    text-align: center;
}

/* ── Rodapé ── */
.footer {
    margin-top: 16px;
    padding-top: 10px;
    border-top: 1px solid #e2e8f8;
    display: flex;
    justify-content: space-between;
    font-size: 10px;
    color: #aaa;
}

/* ── Garantia ── */
.garantia-box {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    border-radius: 8px;
    padding: 10px 14px;
    display: flex;
    align-items: center;
    gap: 10px;
}
.garantia-icon { font-size: 20px; }
.garantia-txt { font-size: 11px; color: #16a34a; font-weight: 600; }

/* ── Impressão ── */
@media print {
    body { padding: 0; max-width: 100%; }
    .no-print { display: none !important; }
    @page { margin: 12mm; size: A4; }
}

/* ── Botão imprimir (visível só na tela) ── */
.btn-print {
    position: fixed;
    bottom: 24px;
    right: 24px;
    padding: 12px 22px;
    background: #0066FF;
    color: white;
    border: none;
    border-radius: 50px;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 4px 20px rgba(0,102,255,.4);
    display: flex;
    align-items: center;
    gap: 8px;
    z-index: 9999;
}
.btn-print:hover { background: #0047CC; }
</style>
</head>
<body>

<!-- BOTÃO IMPRIMIR (não aparece no PDF) -->
<button class="btn-print no-print" onclick="window.print()">
    🖨️ Imprimir / Salvar PDF
</button>

<!-- ════════ CABEÇALHO ════════ -->
<div class="header">
    <div>
        <div class="empresa-nome"><?= fmt($empresaNome) ?></div>
        <div class="empresa-info">
            <?php if ($empresaCNPJ): ?>CNPJ: <?= fmt($empresaCNPJ) ?><br><?php endif; ?>
            <?php if ($empresaTel):  ?>Tel: <?= fmt($empresaTel) ?><?php endif; ?>
            <?php if ($empresaEmail): ?> · <?= fmt($empresaEmail) ?><?php endif; ?><br>
            <?php if ($empresaEnd):  ?><?= fmt($empresaEnd) ?><?php if ($empresaCid): ?> — <?= fmt($empresaCid) ?><?php endif; ?><?php endif; ?>
        </div>
    </div>
    <div class="os-numero-box">
        <div class="os-titulo">Ordem de Serviço</div>
        <div class="os-numero"><?= fmt($os['numero']) ?></div>
        <div><span class="badge-status"><?= $statusLabel ?></span></div>
        <div style="font-size:10px;color:#888;margin-top:4px">
            Aberta: <?= fmtData($os['data_abertura']) ?><br>
            <?php if ($os['data_previsao']): ?>Previsão: <?= fmtData($os['data_previsao']) ?><?php endif; ?>
        </div>
    </div>
</div>

<!-- ════════ CLIENTE ════════ -->
<div class="section">
    <div class="section-title">👤 Dados do Cliente</div>
    <div class="section-body">
        <div class="grid-3" style="margin-bottom:8px">
            <div class="field" style="grid-column:span 1">
                <div class="field-label">Nome / Razão Social</div>
                <div class="field-value"><?= fmt($os['cliente_nome']) ?></div>
            </div>
            <div class="field">
                <div class="field-label"><?= $os['cliente_tipo']==='PF'?'CPF':'CNPJ' ?></div>
                <div class="field-value"><?= fmtDoc($os['cliente_doc'], $os['cliente_tipo']) ?></div>
            </div>
            <div class="field">
                <div class="field-label">Celular</div>
                <div class="field-value"><?= fmtTel($os['cliente_cel']) ?></div>
            </div>
        </div>
        <?php if ($os['logradouro']): ?>
        <div class="field">
            <div class="field-label">Endereço</div>
            <div class="field-value">
                <?= fmt($os['logradouro']) ?>, <?= fmt($os['end_numero']) ?>
                <?php if ($os['complemento']): ?> — <?= fmt($os['complemento']) ?><?php endif;?>
                · <?= fmt($os['bairro']) ?> · <?= fmt($os['cidade']) ?>/<?= fmt($os['estado']) ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ════════ EQUIPAMENTO ════════ -->
<div class="section">
    <div class="section-title">💻 Equipamento</div>
    <div class="section-body">
        <div class="grid-5">
            <div class="field">
                <div class="field-label">Tipo</div>
                <div class="field-value"><?= fmt($os['equipamento_tipo']) ?></div>
            </div>
            <div class="field">
                <div class="field-label">Marca</div>
                <div class="field-value"><?= fmt($os['equipamento_marca']) ?></div>
            </div>
            <div class="field">
                <div class="field-label">Modelo</div>
                <div class="field-value"><?= fmt($os['equipamento_modelo']) ?></div>
            </div>
            <div class="field">
                <div class="field-label">Nº de Série</div>
                <div class="field-value"><?= fmt($os['equipamento_serie']) ?></div>
            </div>
            <div class="field">
                <div class="field-label">Cor</div>
                <div class="field-value"><?= fmt($os['equipamento_cor']) ?></div>
            </div>
        </div>
        <?php if ($os['acessorios'] || $os['condicao_entrada']): ?>
        <div class="grid-2" style="margin-top:10px">
            <?php if ($os['acessorios']): ?>
            <div class="field">
                <div class="field-label">Acessórios</div>
                <div class="field-value"><?= fmt($os['acessorios']) ?></div>
            </div>
            <?php endif; ?>
            <?php if ($os['condicao_entrada']): ?>
            <div class="field">
                <div class="field-label">Condição de Entrada</div>
                <div class="field-value"><?= fmt($os['condicao_entrada']) ?></div>
            </div>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ════════ PROBLEMA ════════ -->
<div class="section">
    <div class="section-title">🔧 Problema Relatado</div>
    <div class="section-body">
        <div class="texto-longo"><?= fmt($os['problema_relatado']) ?></div>
        <?php if (!empty($os['diagnostico'])): ?>
        <div style="margin-top:10px">
            <div class="field-label" style="margin-bottom:4px">Diagnóstico Técnico</div>
            <div class="texto-longo"><?= fmt($os['diagnostico']) ?></div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ════════ SERVIÇOS ════════ -->
<?php if (!empty($servicos)): ?>
<div class="section">
    <div class="section-title">⚙️ Serviços Realizados</div>
    <div class="section-body" style="padding:0">
        <table>
            <thead>
                <tr>
                    <th>Descrição do Serviço</th>
                    <th style="width:60px;text-align:center">Qtd</th>
                    <th style="width:100px;text-align:right">Valor Unit.</th>
                    <th style="width:100px;text-align:right">Total</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($servicos as $s): ?>
            <tr>
                <td><?= fmt($s['nome']) ?></td>
                <td style="text-align:center"><?= $s['quantidade'] ?></td>
                <td class="text-right"><?= fmtMoeda($s['valor_unitario']) ?></td>
                <td class="text-right fw-bold"><?= fmtMoeda($s['valor_total']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- ════════ PEÇAS/PRODUTOS ════════ -->
<?php if (!empty($produtos)): ?>
<div class="section">
    <div class="section-title">📦 Peças e Produtos Utilizados</div>
    <div class="section-body" style="padding:0">
        <table>
            <thead>
                <tr>
                    <th>Produto / Peça</th>
                    <th style="width:60px;text-align:center">Qtd</th>
                    <th style="width:100px;text-align:right">Valor Unit.</th>
                    <th style="width:100px;text-align:right">Total</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($produtos as $p): ?>
            <tr>
                <td><?= fmt($p['nome']) ?></td>
                <td style="text-align:center"><?= $p['quantidade'] ?> <?= fmt($p['unidade']) ?></td>
                <td class="text-right"><?= fmtMoeda($p['valor_unitario']) ?></td>
                <td class="text-right fw-bold"><?= fmtMoeda($p['valor_total']) ?></td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- ════════ TOTAIS ════════ -->
<div class="section">
    <div class="section-title">💰 Resumo Financeiro</div>
    <div class="section-body" style="padding:0">
        <div class="totais-box">
            <?php if ($os['valor_servicos'] > 0): ?>
            <div class="totais-linha">
                <span>Serviços</span>
                <span><?= fmtMoeda($os['valor_servicos']) ?></span>
            </div>
            <?php endif; ?>
            <?php if ($os['valor_produtos'] > 0): ?>
            <div class="totais-linha">
                <span>Peças / Produtos</span>
                <span><?= fmtMoeda($os['valor_produtos']) ?></span>
            </div>
            <?php endif; ?>
            <?php if ($os['valor_outros'] > 0): ?>
            <div class="totais-linha">
                <span>Outros</span>
                <span><?= fmtMoeda($os['valor_outros']) ?></span>
            </div>
            <?php endif; ?>
            <?php if ($os['valor_desconto'] > 0): ?>
            <div class="totais-linha" style="color:var(--danger)">
                <span>Desconto</span>
                <span style="color:#DC2626">− <?= fmtMoeda($os['valor_desconto']) ?></span>
            </div>
            <?php endif; ?>
            <div class="totais-linha grande">
                <span>TOTAL</span>
                <span><?= fmtMoeda($os['valor_total']) ?></span>
            </div>
        </div>
    </div>
</div>

<!-- ════════ TÉCNICO + GARANTIA ════════ -->
<div class="grid-2" style="gap:14px;margin-bottom:14px">
    <div class="section" style="margin-bottom:0">
        <div class="section-title">👨‍🔧 Responsável Técnico</div>
        <div class="section-body">
            <div class="field-value" style="font-size:13px"><?= fmt($os['tecnico_nome'] ?? 'Não atribuído') ?></div>
            <div style="font-size:10px;color:#888;margin-top:4px">Aberto por: <?= fmt($os['usuario_nome']) ?></div>
            <div style="font-size:10px;color:#888">Prioridade: <?= $prioLabel ?></div>
        </div>
    </div>
    <?php if ($os['garantia_dias'] > 0): ?>
    <div class="section" style="margin-bottom:0">
        <div class="section-title">🛡️ Garantia</div>
        <div class="section-body">
            <div class="garantia-box">
                <div class="garantia-txt">
                    Garantia de <strong><?= $os['garantia_dias'] ?> dias</strong>
                    <?php if ($os['data_conclusao']): ?>
                    <br>Válida até: <strong><?= date('d/m/Y', strtotime($os['data_conclusao'].' +'.$os['garantia_dias'].' days')) ?></strong>
                    <?php endif; ?>
                    <br><span style="font-size:10px;font-weight:400;color:#555">Serviços e peças conforme descrito nesta OS.</span>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>

<!-- ════════ ASSINATURAS ════════ -->
<div class="assinaturas">
    <div>
        <div style="height:40px"></div>
        <div class="assin-linha">
            Assinatura do Cliente<br>
            <strong><?= fmt($os['cliente_nome']) ?></strong>
        </div>
    </div>
    <div>
        <div style="height:40px"></div>
        <div class="assin-linha">
            Assinatura do Técnico / Empresa<br>
            <strong><?= fmt($empresaNome) ?></strong>
        </div>
    </div>
</div>

<!-- ════════ RODAPÉ ════════ -->
<div class="footer">
    <span><?= fmt($empresaNome) ?> · <?= date('d/m/Y H:i') ?></span>
    <span>OS: <?= fmt($os['numero']) ?></span>
    <span>Impresso por: <?= h($auth->getNome()) ?></span>
</div>

</body>
</html>
