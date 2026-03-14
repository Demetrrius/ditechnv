<?php
/**
 * DiTech — Termo de Prestação de Serviços
 * Página limpa para impressão/PDF no formato de contrato
 */
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('os', 'visualizar');

$db = getDB();
$id = (int)input('id', 'GET', 0);

$stmt = $db->prepare("
    SELECT os.*,
           COALESCE(c.nome, c.razao_social) AS cliente_nome,
           COALESCE(c.cpf, c.cnpj)          AS cliente_doc,
           c.tipo                            AS cliente_tipo,
           c.celular                         AS cliente_cel,
           c.email                           AS cliente_email,
           c.logradouro, c.numero AS end_num, c.bairro, c.cidade, c.estado,
           t.nome AS tecnico_nome
    FROM   ordens_servico os
    JOIN   clientes  c ON c.id = os.cliente_id
    LEFT JOIN tecnicos t ON t.id = os.tecnico_id
    WHERE  os.id = ?
");
$stmt->execute([$id]);
$os = $stmt->fetch();
if (!$os) die('OS não encontrada.');

$servicos = $db->query("
    SELECT oss.quantidade, oss.valor_total, s.nome, s.descricao, s.garantia_dias
    FROM   os_servicos oss JOIN servicos s ON s.id = oss.servico_id
    WHERE  oss.os_id = {$id}
")->fetchAll();

$produtos = $db->query("
    SELECT osp.quantidade, osp.valor_total, p.nome
    FROM   os_produtos osp JOIN produtos p ON p.id = osp.produto_id
    WHERE  osp.os_id = {$id}
")->fetchAll();

$cfg = [];
foreach ($db->query("SELECT chave, valor FROM configuracoes_sistema WHERE chave IN
    ('empresa_nome','empresa_cnpj','empresa_telefone','empresa_email',
     'empresa_endereco','empresa_cidade','empresa_estado')")->fetchAll() as $r) {
    $cfg[$r['chave']] = $r['valor'];
}

$emp     = $cfg['empresa_nome']     ?? 'DiTech';
$empCnpj = $cfg['empresa_cnpj']     ?? '';
$empTel  = $cfg['empresa_telefone'] ?? '';
$empEnd  = $cfg['empresa_endereco'] ?? '';
$empCid  = trim(($cfg['empresa_cidade'] ?? '') . ' ' . ($cfg['empresa_estado'] ?? ''));

function e($v) { return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8') ?: ''; }
function d($v) { return $v ? date('d/m/Y', strtotime($v)) : ''; }
function dh($v) { return $v ? date('d/m/Y H:i', strtotime($v)) : ''; }
function m($v) { return 'R$ ' . number_format((float)$v, 2, ',', '.'); }

// Monta descrição do equipamento
$equip = array_filter([
    $os['equipamento_tipo'],
    $os['equipamento_marca'],
    $os['equipamento_modelo'],
]);
$equipDesc = implode(', ', $equip) ?: 'Não informado';
if ($os['equipamento_serie']) $equipDesc .= ' · S/N: ' . $os['equipamento_serie'];

// Garantia máxima entre serviços
$garantiaDias = $os['garantia_dias'] ?? 0;
foreach ($servicos as $s) {
    if (($s['garantia_dias'] ?? 0) > $garantiaDias) $garantiaDias = $s['garantia_dias'];
}
$garantiaExpira = $garantiaDias > 0 && $os['data_conclusao']
    ? date('d/m/Y', strtotime($os['data_conclusao'] . " +{$garantiaDias} days"))
    : null;
?><!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<title>Termo OS <?= e($os['numero']) ?></title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 11px;
    color: #111;
    background: #fff;
    padding: 20px;
    max-width: 780px;
    margin: 0 auto;
    line-height: 1.5;
}
@page { margin: 12mm 10mm; size: A4; }
@media print {
    body { padding: 0; }
    .btn-toolbar { display: none !important; }
    .page-break { page-break-before: always; }
}

/* Toolbar */
.btn-toolbar {
    display: flex; gap: 8px; margin-bottom: 16px;
    padding: 10px 14px; background: #f0f4ff;
    border-radius: 10px; border: 1px solid #c7d5f8;
}
.btn-toolbar a, .btn-toolbar button {
    padding: 6px 14px; border-radius: 7px; border: none;
    font-size: 12px; font-weight: 700; cursor: pointer;
    display: flex; align-items: center; gap: 5px;
    text-decoration: none; font-family: Arial, sans-serif;
}
.btn-imprimir { background: #0066FF; color: white; }
.btn-voltar   { background: #fff; color: #333; border: 1px solid #ccc !important; }

/* Cabeçalho */
.cabecalho {
    display: flex; justify-content: space-between; align-items: flex-start;
    border-bottom: 2px solid #111; padding-bottom: 10px; margin-bottom: 14px;
}
.logo-texto {
    font-size: 18px; font-weight: 900; letter-spacing: -0.5px; color: #111;
}
.logo-sub { font-size: 9px; color: #555; letter-spacing: 1.5px; text-transform: uppercase; }
.emp-info { font-size: 9.5px; color: #444; line-height: 1.8; text-align: right; }

/* Título do documento */
.doc-titulo {
    text-align: center; font-size: 13px; font-weight: 700;
    text-transform: uppercase; letter-spacing: 2px;
    border-bottom: 1px solid #ddd; padding-bottom: 8px; margin-bottom: 14px;
    color: #111;
}

/* Linha de dados */
.dados-linha {
    display: flex; gap: 6px; align-items: baseline;
    margin-bottom: 4px; flex-wrap: wrap;
}
.dado-label {
    font-size: 9px; font-weight: 700; text-transform: uppercase;
    letter-spacing: .8px; color: #555; white-space: nowrap;
}
.dado-valor { font-size: 11px; font-weight: 600; color: #111; }

/* Grid de dados */
.grid-cabecalho {
    display: grid; grid-template-columns: 1fr 1fr 1fr;
    gap: 6px 20px; margin-bottom: 14px;
    padding: 10px 14px; background: #f8f9fb;
    border: 1px solid #ddd; border-radius: 6px;
}
.grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 20px; }

/* Seções */
.secao { margin-bottom: 12px; }
.secao-titulo {
    font-size: 9px; font-weight: 700; text-transform: uppercase;
    letter-spacing: 1.5px; color: #0066FF;
    border-bottom: 1.5px solid #0066FF; padding-bottom: 3px;
    margin-bottom: 8px;
}
.secao-corpo { padding: 0 2px; }

/* Texto do termo */
.termo-texto {
    font-size: 10.5px; text-align: justify; line-height: 1.7;
    margin-bottom: 8px; color: #222;
}

/* Tabela de itens */
table { width: 100%; border-collapse: collapse; font-size: 11px; margin-top: 4px; }
thead th {
    background: #f0f4ff; padding: 6px 8px;
    text-align: left; font-size: 9px; font-weight: 700;
    text-transform: uppercase; letter-spacing: .6px;
    color: #0066FF; border-bottom: 1.5px solid #0066FF;
}
tbody td { padding: 6px 8px; border-bottom: 1px solid #eef; color: #111; }
tbody tr:last-child td { border-bottom: none; }
.t-right { text-align: right; }
.t-center { text-align: center; }

/* Total */
.total-linha {
    display: flex; justify-content: space-between;
    font-size: 14px; font-weight: 800; color: #0066FF;
    padding: 10px 8px; border-top: 2px solid #0066FF; margin-top: 8px;
}

/* Garantia */
.garantia-box {
    background: #f0fff4; border: 1px solid #86efac;
    border-radius: 6px; padding: 10px 14px; margin: 10px 0;
    font-size: 10.5px; color: #166534;
}

/* Assinaturas */
.assinaturas {
    display: grid; grid-template-columns: 1fr 1fr;
    gap: 40px; margin-top: 30px;
}
.assin-bloco { text-align: center; }
.assin-linha {
    border-top: 1px solid #333; padding-top: 6px;
    font-size: 10px; color: #333;
}
.assin-nome { font-weight: 700; font-size: 11px; margin-top: 2px; }

/* Rodapé */
.rodape {
    display: flex; justify-content: space-between;
    font-size: 9px; color: #aaa;
    border-top: 1px solid #eee; padding-top: 8px; margin-top: 16px;
}

/* Caixa destacada */
.destaque-box {
    border: 1.5px solid #ddd; border-radius: 6px;
    padding: 10px 14px; margin-bottom: 12px;
}
</style>
</head>
<body>

<!-- Toolbar (apenas na tela) -->
<div class="btn-toolbar">
    <a href="<?= BASE_URL ?>/os/ver.php?id=<?= $id ?>" class="btn-voltar">← Voltar</a>
    <a href="<?= BASE_URL ?>/os/imprimir.php?id=<?= $id ?>" class="btn-voltar">📋 Ver OS Completa</a>
    <button class="btn-imprimir" onclick="window.print()">🖨️ Imprimir / Salvar PDF</button>
</div>

<!-- ═══ CABEÇALHO ═══ -->
<div class="cabecalho">
    <div>
        <div class="logo-texto"><?= e($emp) ?></div>
        <div class="logo-sub">Prestação de Serviços de TI</div>
    </div>
    <div class="emp-info">
        <?php if ($empCnpj): ?>CNPJ: <?= e($empCnpj) ?><br><?php endif; ?>
        <?php if ($empTel): ?><?= e($empTel) ?><br><?php endif; ?>
        <?php if ($empEnd): ?><?= e($empEnd) ?><br><?php endif; ?>
        <?php if ($empCid): ?><?= e($empCid) ?><?php endif; ?>
    </div>
</div>

<div class="doc-titulo">DiTech · Prestação de Serviços</div>

<!-- ═══ DADOS DA OS ═══ -->
<div class="destaque-box grid-cabecalho">
    <div>
        <div class="dado-label">Nº da Ordem</div>
        <div class="dado-valor" style="font-size:13px;font-family:monospace"><?= e($os['numero']) ?></div>
    </div>
    <div>
        <div class="dado-label">Data de Abertura</div>
        <div class="dado-valor"><?= dh($os['data_abertura']) ?></div>
    </div>
    <div>
        <div class="dado-label">Status</div>
        <?php
        $statusLabel = ['aberta'=>'Aberta','em_andamento'=>'Em Andamento','aguardando_peca'=>'Ag. Peça','finalizada'=>'Finalizada','cancelada'=>'Cancelada','entregue'=>'Entregue'];
        ?>
        <div class="dado-valor"><?= $statusLabel[$os['status']] ?? ucfirst($os['status']) ?></div>
    </div>
</div>

<!-- ═══ CLIENTE ═══ -->
<div class="secao">
    <div class="secao-titulo">Cliente</div>
    <div class="secao-corpo destaque-box">
        <div class="grid-2">
            <div>
                <div class="dado-label">Nome</div>
                <div class="dado-valor" style="font-size:12px"><?= e($os['cliente_nome']) ?></div>
            </div>
            <div>
                <div class="dado-label"><?= $os['cliente_tipo'] === 'PF' ? 'CPF' : 'CNPJ' ?></div>
                <div class="dado-valor"><?= e($os['cliente_doc']) ?></div>
            </div>
        </div>
        <?php if ($os['cliente_cel'] || $os['cliente_email']): ?>
        <div class="grid-2" style="margin-top:6px">
            <div>
                <div class="dado-label">Celular</div>
                <div class="dado-valor"><?= e($os['cliente_cel']) ?></div>
            </div>
            <div>
                <div class="dado-label">E-mail</div>
                <div class="dado-valor"><?= e($os['cliente_email']) ?></div>
            </div>
        </div>
        <?php endif; ?>
        <?php if ($os['logradouro']): ?>
        <div style="margin-top:6px">
            <div class="dado-label">Endereço</div>
            <div class="dado-valor"><?= e($os['logradouro']) ?><?= $os['end_num'] ? ', ' . e($os['end_num']) : '' ?> · <?= e($os['bairro']) ?> · <?= e($os['cidade']) ?>/<?= e($os['estado']) ?></div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ═══ EQUIPAMENTO ═══ -->
<div class="secao">
    <div class="secao-titulo">Equipamento</div>
    <div class="secao-corpo destaque-box">
        <div class="grid-2">
            <div>
                <div class="dado-label">Equipamento</div>
                <div class="dado-valor"><?= e($equipDesc) ?></div>
            </div>
            <?php if ($os['equipamento_descricao']): ?>
            <div>
                <div class="dado-label">Acessórios / Condição</div>
                <div class="dado-valor"><?= e($os['equipamento_descricao']) ?></div>
            </div>
            <?php endif; ?>
        </div>
        <?php if ($os['problema_relatado']): ?>
        <div style="margin-top:6px">
            <div class="dado-label">Defeito Relatado</div>
            <div class="dado-valor" style="font-weight:400"><?= nl2br(e($os['problema_relatado'])) ?></div>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ═══ TERMO DE RESPONSABILIDADE ═══ -->
<div class="secao">
    <div class="secao-titulo">Termo de Responsabilidade e Serviço</div>
    <div class="secao-corpo">
        <p class="termo-texto">
            O cliente autoriza a execução dos serviços descritos neste termo para o equipamento identificado acima.
            A <strong><?= e($emp) ?></strong> compromete-se a oferecer peças originais ou de qualidade equivalente,
            observando garantia legal conforme o Código de Defesa do Consumidor.
        </p>
        <p class="termo-texto">
            O prazo de entrega será informado após análise técnica. Em caso de não aprovação do orçamento,
            será cobrada taxa de diagnóstico conforme tabela vigente.
            <?= e($emp) ?> não se responsabiliza por dados armazenados no equipamento — recomenda-se backup prévio.
        </p>
        <?php if ($os['servicos_executados']): ?>
        <div style="margin-top:8px">
            <div class="dado-label" style="margin-bottom:4px">Serviços Executados</div>
            <p class="termo-texto" style="margin:0"><?= nl2br(e($os['servicos_executados'])) ?></p>
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- ═══ SERVIÇOS ═══ -->
<?php if (!empty($servicos)): ?>
<div class="secao">
    <div class="secao-titulo">Serviços Realizados</div>
    <table>
        <thead><tr>
            <th>Descrição</th>
            <th class="t-center" style="width:60px">Qtd</th>
            <th class="t-right" style="width:100px">Total</th>
        </tr></thead>
        <tbody>
        <?php foreach ($servicos as $sv): ?>
        <tr>
            <td><?= e($sv['nome']) ?></td>
            <td class="t-center"><?= (int)$sv['quantidade'] ?></td>
            <td class="t-right" style="font-weight:700"><?= m($sv['valor_total']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- ═══ PRODUTOS ═══ -->
<?php if (!empty($produtos)): ?>
<div class="secao">
    <div class="secao-titulo">Peças e Produtos</div>
    <table>
        <thead><tr>
            <th>Produto</th>
            <th class="t-center" style="width:60px">Qtd</th>
            <th class="t-right" style="width:100px">Total</th>
        </tr></thead>
        <tbody>
        <?php foreach ($produtos as $p): ?>
        <tr>
            <td><?= e($p['nome']) ?></td>
            <td class="t-center"><?= (int)$p['quantidade'] ?></td>
            <td class="t-right" style="font-weight:700"><?= m($p['valor_total']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php endif; ?>

<!-- ═══ TOTAL ═══ -->
<?php if ($os['valor_total'] > 0): ?>
<div class="total-linha">
    <span>VALOR TOTAL</span>
    <span><?= m($os['valor_total']) ?></span>
</div>
<?php endif; ?>

<!-- ═══ GARANTIA ═══ -->
<?php if ($garantiaDias > 0): ?>
<div class="garantia-box">
    ✅ <strong>Garantia de <?= $garantiaDias ?> dias</strong> nos serviços e peças descritos neste termo.
    <?php if ($garantiaExpira): ?>
    Válida até <strong><?= $garantiaExpira ?></strong>.
    <?php endif; ?>
    A garantia cobre exclusivamente defeitos relacionados ao serviço executado.
</div>
<?php endif; ?>

<!-- ═══ ASSINATURAS ═══ -->
<div class="assinaturas">
    <div class="assin-bloco">
        <div style="height:40px"></div>
        <div class="assin-linha">
            Assinatura do Cliente<br>
            <div class="assin-nome"><?= e($os['cliente_nome']) ?></div>
        </div>
    </div>
    <div class="assin-bloco">
        <div style="height:40px"></div>
        <div class="assin-linha">
            <?= e($emp) ?><br>
            <div class="assin-nome"><?= $os['tecnico_nome'] ? e($os['tecnico_nome']) : 'Técnico Responsável' ?></div>
        </div>
    </div>
</div>

<!-- ═══ RODAPÉ ═══ -->
<div class="rodape">
    <span><?= e($emp) ?> · <?= e($empCnpj) ?></span>
    <span>OS: <?= e($os['numero']) ?> · <?= date('d/m/Y H:i') ?></span>
    <span>Emitido por: <?= h($auth->getNome()) ?></span>
</div>

</body>
</html>
