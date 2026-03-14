<?php
/**
 * DiTech — Ordens de Servico: Nova OS
 */
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('os', 'criar');

$paginaAtual  = 'os';
$tituloPagina = 'Nova OS';
$db           = getDB();
$erros        = [];

$clientePreSel = (int)input('cliente_id', 'GET', 0);

$clientes = $db->query("SELECT id, COALESCE(nome,razao_social) AS nome, celular FROM clientes WHERE ativo=1 ORDER BY nome")->fetchAll();
$tecnicos  = $db->query("SELECT id, nome, especialidade FROM tecnicos WHERE ativo=1 ORDER BY nome")->fetchAll();
$servicos  = $db->query("SELECT s.id, s.nome, s.valor, cs.nome AS categoria FROM servicos s JOIN categorias_servico cs ON cs.id=s.categoria_id WHERE s.ativo=1 ORDER BY cs.nome, s.nome")->fetchAll();
$produtos  = $db->query("SELECT id, nome, preco_venda, estoque_atual FROM produtos WHERE ativo=1 AND estoque_atual>0 ORDER BY nome")->fetchAll();

$os = [
    'cliente_id'           => $clientePreSel,
    'tecnico_id'           => '',
    'prioridade'           => 'normal',
    'data_previsao'        => '',
    'equipamento_tipo'     => '',
    'equipamento_marca'    => '',
    'equipamento_modelo'   => '',
    'equipamento_serie'    => '',
    'equipamento_descricao'=> '',
    'senha_equipamento'    => '',
    'problema_relatado'    => '',
    'observacoes_internas' => '',
    'valor_desconto'       => '0',
    'garantia_dias'        => '90',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validarCSRF($_POST['csrf_token'] ?? '')) {
        $erros[] = 'Token de seguranca invalido.';
    } else {
        $os = array_merge($os, [
            'cliente_id'           => (int)input('cliente_id'),
            'tecnico_id'           => input('tecnico_id') ?: null,
            'prioridade'           => input('prioridade'),
            'data_previsao'        => dataParaBanco(input('data_previsao')),
            'equipamento_tipo'     => input('equipamento_tipo'),
            'equipamento_marca'    => input('equipamento_marca'),
            'equipamento_modelo'   => input('equipamento_modelo'),
            'equipamento_serie'    => input('equipamento_serie'),
            'equipamento_descricao'=> input('equipamento_descricao'),
            'senha_equipamento'    => input('senha_equipamento'),
            'problema_relatado'    => input('problema_relatado'),
            'observacoes_internas' => input('observacoes_internas'),
            'valor_desconto'       => valorParaFloat(input('valor_desconto','POST','0')),
            'garantia_dias'        => (int)input('garantia_dias','POST',90),
        ]);

        $servSel = $_POST['servicos'] ?? [];
        $prodSel = $_POST['produtos'] ?? [];

        if (!$os['cliente_id'])              $erros[] = 'Selecione o cliente.';
        if (empty($os['problema_relatado'])) $erros[] = 'Descreva o problema relatado.';

        if (empty($erros)) {
            $db->beginTransaction();
            try {
                $numero = gerarNumero('os');

                $totalServicos = 0;
                foreach ($servSel as $s) {
                    $totalServicos += (float)($s['valor_unitario'] ?? 0) * max(1,(int)($s['quantidade'] ?? 1));
                }
                $totalProdutos = 0;
                foreach ($prodSel as $p) {
                    $totalProdutos += (float)($p['valor_unitario'] ?? 0) * max(1,(int)($p['quantidade'] ?? 1));
                }
                $valorTotal = max(0, $totalServicos + $totalProdutos - $os['valor_desconto']);

                $db->prepare("
                    INSERT INTO ordens_servico
                        (numero,cliente_id,tecnico_id,usuario_abertura_id,status,prioridade,
                         data_abertura,data_previsao,
                         equipamento_tipo,equipamento_marca,equipamento_modelo,
                         equipamento_serie,equipamento_descricao,senha_equipamento,
                         problema_relatado,observacoes_internas,
                         valor_servicos,valor_pecas,valor_desconto,valor_total,garantia_dias)
                    VALUES
                        (:num,:cli,:tec,:usr,'aberta',:prior,
                         NOW(),:prev,
                         :etipo,:emarca,:emodelo,
                         :eserie,:edesc,:senha,
                         :prob,:obs,
                         :vserv,:vprod,:vdesc,:vtotal,:gar)
                ")->execute([
                    ':num'   => $numero,        ':cli'   => $os['cliente_id'],
                    ':tec'   => $os['tecnico_id'], ':usr' => $auth->getId(),
                    ':prior' => $os['prioridade'], ':prev' => $os['data_previsao'],
                    ':etipo' => $os['equipamento_tipo'],
                    ':emarca'=> $os['equipamento_marca'],
                    ':emodelo'=> $os['equipamento_modelo'],
                    ':eserie'=> $os['equipamento_serie'],
                    ':edesc' => $os['equipamento_descricao'],
                    ':senha' => $os['senha_equipamento'],
                    ':prob'  => $os['problema_relatado'],
                    ':obs'   => $os['observacoes_internas'],
                    ':vserv' => $totalServicos,
                    ':vprod' => $totalProdutos,
                    ':vdesc' => $os['valor_desconto'],
                    ':vtotal'=> $valorTotal,
                    ':gar'   => $os['garantia_dias'],
                ]);
                $osId = (int)$db->lastInsertId();

                foreach ($servSel as $s) {
                    if (empty($s['id'])) continue;
                    $qtd = max(1,(int)$s['quantidade']);
                    $vu  = (float)$s['valor_unitario'];
                    $db->prepare("INSERT INTO os_servicos (os_id,servico_id,quantidade,valor_unitario,valor_total) VALUES (?,?,?,?,?)")
                       ->execute([$osId,$s['id'],$qtd,$vu,$vu*$qtd]);
                }

                foreach ($prodSel as $p) {
                    if (empty($p['id'])) continue;
                    $qtd = max(1,(int)$p['quantidade']);
                    $vu  = (float)$p['valor_unitario'];
                    $db->prepare("INSERT INTO os_produtos (os_id,produto_id,quantidade,valor_unitario,valor_total) VALUES (?,?,?,?,?)")
                       ->execute([$osId,$p['id'],$qtd,$vu,$vu*$qtd]);
                    $saldoAnt = (float)$db->query("SELECT estoque_atual FROM produtos WHERE id={$p['id']}")->fetchColumn();
                    $saldoPos = max(0, $saldoAnt - $qtd);
                    $db->prepare("UPDATE produtos SET estoque_atual=estoque_atual-? WHERE id=?")->execute([$qtd,$p['id']]);
                    $db->prepare("INSERT INTO movimentacoes_estoque (produto_id,tipo,quantidade,saldo_anterior,saldo_posterior,documento,observacao,usuario_id) VALUES (?,'saida',?,?,?,?,?,?)")
                       ->execute([$p['id'],$qtd,$saldoAnt,$saldoPos,"OS $numero","Peca OS $numero",$auth->getId()]);
                }

                $db->prepare("INSERT INTO os_historico (os_id,usuario_id,status_anterior,status_novo,descricao) VALUES (?,?,NULL,'aberta',?)")
                   ->execute([$osId,$auth->getId(),'OS aberta por '.$auth->getNome()]);

                $db->commit();
                $auth->setFlash('sucesso', "OS {$numero} aberta com sucesso!");
                redirecionar('/os/ver.php?id='.$osId);

            } catch (Exception $e) {
                $db->rollBack();
                $erros[] = 'Erro ao salvar OS: '.$e->getMessage();
            }
        }
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
?>
<!-- ════════ PAGE HEADER ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
    <div class="page-header">
        <div>
            <div class="page-title"><i class="fa-solid fa-plus" style="color:var(--primary)"></i> Nova Ordem de Servico</div>
            <div class="page-subtitle">Preencha os dados do equipamento e do problema</div>
        </div>
        <div class="page-actions">
            <a href="<?= BASE_URL ?>/os/index.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Voltar</a>
        </div>
    </div>
</div>

<?php if ($erros): ?>
<div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:14px 18px;margin-bottom:20px">
    <?php foreach ($erros as $e): ?>
    <div style="color:#DC2626;font-size:13px;font-weight:500;display:flex;align-items:center;gap:8px;margin-bottom:4px">
        <i class="fa-solid fa-circle-xmark"></i> <?= h($e) ?>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<form method="POST" id="formOS">
<?= csrfField() ?>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden;margin-bottom:20px">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-users" style="color:var(--primary)"></i> Cliente e Responsavel
    </div>
    <div style="padding:22px;display:grid;grid-template-columns:1fr 1fr 160px 160px;gap:16px">
        <div class="form-group" style="margin:0">
            <label class="form-label">Cliente *</label>
            <select name="cliente_id" class="form-control" required>
                <option value="">-- Selecione o cliente --</option>
                <?php foreach ($clientes as $cl): ?>
                <option value="<?= $cl['id'] ?>" <?= $os['cliente_id']==$cl['id']?'selected':''?>>
                    <?= h($cl['nome']) ?><?= $cl['celular']?' ('.h($cl['celular']).')':'' ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group" style="margin:0">
            <label class="form-label">Tecnico Responsavel</label>
            <select name="tecnico_id" class="form-control">
                <option value="">-- Sem tecnico --</option>
                <?php foreach ($tecnicos as $t): ?>
                <option value="<?= $t['id'] ?>" <?= $os['tecnico_id']==$t['id']?'selected':''?>>
                    <?= h($t['nome']) ?><?= $t['especialidade']?' -- '.h($t['especialidade']):'' ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        <<div class="form-group" style="margin:0">
            <label class="form-label">Prioridade</label>
            <select name="prioridade" class="form-control">
                <option value="BAIXA"   <?= $os['prioridade'] == 'BAIXA' ?   'selected' : '' ?>>🟢BAIXA</option>
                <option value="NORMAL"  <?= $os['prioridade'] == 'NORMAL' ?  'selected' : '' ?>>🟡NORMAL</option>
                <option value="ALTA"    <?= $os['prioridade'] == 'ALTA' ?    'selected' : '' ?>>🟠ALTA</option>
                <option value="URGENTE" <?= $os['prioridade'] == 'URGENTE' ? 'selected' : '' ?>>🔴URGENTE</option>
				 <option value="OUTRO"  <?= $os['prioridade'] == 'OUTRO' ?   'selected' : '' ?>>⚪OUTRO</option>		
            </select>
            
        </div>
        <div class="form-group" style="margin:0">
            <label class="form-label">Previsao de Entrega</label>
            <input type="text" name="data_previsao" id="dataPrevisao" class="form-control"
                   value="<?= $os['data_previsao']?date('d/m/Y',strtotime($os['data_previsao'])):'' ?>"
                   placeholder="dd/mm/aaaa" maxlength="10">
        </div>
    </div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden;margin-bottom:20px">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-laptop" style="color:var(--primary)"></i> Equipamento
    </div>
    <div style="padding:22px">
        <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:16px">
            <div class="form-group" style="margin:0">
                <label class="form-label">Tipo</label>     
                <select name="equipamento_tipo" class="form-control">
                    <option value="">-- TIPO --</option>
                    <option value="NOTEBOOK" <?= $os['equipamento_tipo'] == 'NOTEBOOK' ? 'selected' : '' ?>>NOTEBOOK</option>
                    <option value="DESKTOP" <?= $os['equipamento_tipo'] == 'DESKTOP' ? 'selected' : '' ?>>DESKTOP</option>
                    <option value="IMPRESSORA" <?= $os['equipamento_tipo'] == 'IMPRESSORA' ? 'selected' : '' ?>>IMPRESSORA</option>						 
                    <option value="MONITOR" <?= $os['equipamento_tipo'] == 'MONITOR' ? 'selected' : '' ?>>MONITOR</option>
                    <option value="TABLET" <?= $os['equipamento_tipo'] == 'TABLET' ? 'selected' : '' ?>>TABLET</option>
                    <option value="SMARTPHONE" <?= $os['equipamento_tipo'] == 'SMARTPHONE' ? 'selected' : '' ?>>SMARTPHONE</option>					
					<option value="SERVIDOR" <?= $os['equipamento_tipo'] == 'SERVIDOR' ? 'selected' : '' ?>>SERVIDOR</option>
                    <option value="SWITCH/ROTEADOR" <?= $os['equipamento_tipo'] == 'SWITCH/ROTEADOR' ? 'selected' : '' ?>>SWITCH/ROTEADOR</option>						 
                    <option value="HD EXTERNO" <?= $os['equipamento_tipo'] == 'HD EXTERNO' ? 'selected' : '' ?>>HD EXTERNO</option>
                    <option value="TECLADO" <?= $os['equipamento_tipo'] == 'TECLADO' ? 'selected' : '' ?>>TECLADO</option>
                    <option value="OUTRO" <?= $os['equipamento_tipo'] == 'OUTRO' ? 'selected' : '' ?>>OUTRO</option>								
                </select>
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Marca</label>
                <input type="text" name="equipamento_marca" class="form-control" value="<?= h($os['equipamento_marca']) ?>" placeholder="Dell, HP, Samsung...">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Modelo</label>
                <input type="text" name="equipamento_modelo" class="form-control" value="<?= h($os['equipamento_modelo']) ?>" placeholder="Modelo do equipamento">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Nr de Serie</label>
                <input type="text" name="equipamento_serie" class="form-control" value="<?= h($os['equipamento_serie']) ?>" placeholder="S/N">
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div class="form-group" style="margin:0">
                <label class="form-label">Acessorios / Condicao de entrada</label>
                <input type="text" name="equipamento_descricao" class="form-control" value="<?= h($os['equipamento_descricao']) ?>" placeholder="Carregador, arranhado, tela trincada...">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Senha / Padrao desbloqueio</label>
                <input type="text" name="senha_equipamento" class="form-control" value="<?= h($os['senha_equipamento']) ?>" placeholder="Se aplicavel">
            </div>
        </div>
    </div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden;margin-bottom:20px">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-bug" style="color:var(--primary)"></i> Problema e Diagnostico
    </div>
    <div style="padding:22px;display:grid;grid-template-columns:1fr 1fr;gap:16px">
        <div class="form-group" style="margin:0">
            <label class="form-label">Problema Relatado pelo Cliente *</label>
            <textarea name="problema_relatado" class="form-control" rows="4" placeholder="Descreva o problema..."><?= h($os['problema_relatado']) ?></textarea>
        </div>
        <div class="form-group" style="margin:0">
            <label class="form-label">Observacoes Internas</label>
            <textarea name="observacoes_internas" class="form-control" rows="4" placeholder="Diagnostico inicial, notas tecnicas..."><?= h($os['observacoes_internas']) ?></textarea>
        </div>
    </div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden;margin-bottom:20px">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);display:flex;align-items:center;justify-content:space-between">
        <div style="font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-list-check" style="color:var(--primary)"></i> Servicos</div>
        <button type="button" onclick="adicionarServico()" class="btn btn-sm btn-outline"><i class="fa-solid fa-plus"></i> Adicionar Servico</button>
    </div>
    <div style="padding:16px 22px">
        <div id="listaServicos">
            <div id="semServicos" style="padding:20px;text-align:center;color:var(--text-muted);font-size:13px">
                <i class="fa-solid fa-list-check" style="font-size:24px;display:block;margin-bottom:8px;opacity:.3"></i>
                Nenhum servico adicionado.
            </div>
        </div>
    </div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden;margin-bottom:20px">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);display:flex;align-items:center;justify-content:space-between">
        <div style="font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-boxes-stacked" style="color:var(--primary)"></i> Pecas / Produtos</div>
        <button type="button" onclick="adicionarProduto()" class="btn btn-sm btn-outline"><i class="fa-solid fa-plus"></i> Adicionar Peca</button>
    </div>
    <div style="padding:16px 22px">
        <div id="listaProdutos">
            <div id="semProdutos" style="padding:20px;text-align:center;color:var(--text-muted);font-size:13px">
                <i class="fa-solid fa-box" style="font-size:24px;display:block;margin-bottom:8px;opacity:.3"></i>
                Nenhuma peca adicionada.
            </div>
        </div>
    </div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden;margin-bottom:24px">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-calculator" style="color:var(--primary)"></i> Valores e Garantia
    </div>
    <div style="padding:22px;display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px;align-items:end">
        <div class="form-group" style="margin:0">
            <label class="form-label">Desconto (R$)</label>
            <input type="text" name="valor_desconto" id="campoDesconto" class="form-control"
                   value="<?= number_format($os['valor_desconto'],2,',','.') ?>" placeholder="0,00">
        </div>
        <div class="form-group" style="margin:0">
            <label class="form-label">Garantia (dias)</label>
            <select name="garantia_dias" class="form-control">
                <?php foreach([0=>'Sem garantia',30=>'30 dias',60=>'60 dias',90=>'90 dias',180=>'6 meses',365=>'1 ano'] as $v=>$l): ?>
                <option value="<?= $v ?>" <?= $os['garantia_dias']==$v?'selected':''?>><?= $l ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div style="background:var(--body-bg);border-radius:14px;padding:16px;border:2px solid var(--primary)">
            <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:6px">Total da OS</div>
            <div style="font-size:24px;font-weight:800;color:var(--primary)" id="totalOS">R$ 0,00</div>
        </div>
    </div>
</div>

<div style="display:flex;gap:12px;justify-content:flex-end">
    <a href="<?= BASE_URL ?>/os/index.php" class="btn btn-outline"><i class="fa-solid fa-xmark"></i> Cancelar</a>
    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Abrir OS</button>
</div>

</form>

<!-- Dados PHP injetados de forma segura -->
<script>
var SERVICOS_DB = <?= json_encode($servicos, JSON_UNESCAPED_UNICODE) ?>;
var PRODUTOS_DB  = <?= json_encode($produtos,  JSON_UNESCAPED_UNICODE) ?>;
</script>

<!-- JS puro sem interpolacao PHP -->
<script>
var servIdx = 0;
var prodIdx = 0;

document.getElementById('dataPrevisao').addEventListener('input', function() {
    var v = this.value.replace(/\D/g, '').slice(0, 8);
    if (v.length > 4) v = v.slice(0,2) + '/' + v.slice(2,4) + '/' + v.slice(4);
    else if (v.length > 2) v = v.slice(0,2) + '/' + v.slice(2);
    this.value = v;
});

document.getElementById('campoDesconto').addEventListener('input', function() {
    var n = parseFloat(this.value.replace(/\D/g, '') || 0) / 100;
    this.value = n.toFixed(2).replace('.', ',');
    recalcularTotal();
});

function labelStyle() {
    return 'font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);display:block;margin-bottom:5px';
}

function adicionarServico() {
    var idx = servIdx++;
    document.getElementById('semServicos').style.display = 'none';

    var opts = '<option value="">-- Selecione o servico --</option>';
    for (var i = 0; i < SERVICOS_DB.length; i++) {
        var s = SERVICOS_DB[i];
        var valor = parseFloat(s.valor).toFixed(2).replace('.', ',');
        opts += '<option value="' + s.id + '" data-valor="' + s.valor + '">';
        opts += s.categoria + ' -- ' + s.nome + ' (R$ ' + valor + ')</option>';
    }

    var div = document.createElement('div');
    div.id = 'servRow_' + idx;
    div.style.cssText = 'display:grid;grid-template-columns:1fr 90px 150px 36px;gap:10px;margin-bottom:10px;align-items:end';

    var html = '';
    html += '<div>';
    html += '<label style="' + labelStyle() + '">Servico</label>';
    html += '<select name="servicos[' + idx + '][id]" class="form-control" onchange="preencherServico(this,' + idx + ')">' + opts + '</select>';
    html += '<input type="hidden" name="servicos[' + idx + '][valor_unitario]" id="servValor_' + idx + '" value="0">';
    html += '</div>';
    html += '<div>';
    html += '<label style="' + labelStyle() + '">Qtd</label>';
    html += '<input type="number" name="servicos[' + idx + '][quantidade]" value="1" min="1" class="form-control" style="text-align:center" onchange="recalcularTotal()">';
    html += '</div>';
    html += '<div>';
    html += '<label style="' + labelStyle() + '">Valor (R$)</label>';
    html += '<input type="text" id="servValorExib_' + idx + '" class="form-control" placeholder="0,00" oninput="atualizarValorServico(this,' + idx + ')">';
    html += '</div>';
    html += '<button type="button" onclick="removerLinha(\'servRow_' + idx + '\')"';
    html += ' style="width:36px;height:38px;border-radius:9px;border:1px solid var(--danger);background:rgba(239,68,68,.1);color:var(--danger);cursor:pointer;display:flex;align-items:center;justify-content:center;margin-top:auto">';
    html += '<i class="fa-solid fa-trash" style="font-size:12px"></i></button>';

    div.innerHTML = html;
    document.getElementById('listaServicos').appendChild(div);
}

function preencherServico(sel, idx) {
    var val = parseFloat(sel.options[sel.selectedIndex].getAttribute('data-valor') || 0);
    document.getElementById('servValor_' + idx).value = val;
    document.getElementById('servValorExib_' + idx).value = val.toFixed(2).replace('.', ',');
    recalcularTotal();
}

function atualizarValorServico(el, idx) {
    var v = (parseFloat(el.value.replace(/\D/g, '') || 0) / 100).toFixed(2);
    el.value = v.replace('.', ',');
    document.getElementById('servValor_' + idx).value = v;
    recalcularTotal();
}

function adicionarProduto() {
    var idx = prodIdx++;
    document.getElementById('semProdutos').style.display = 'none';

    var opts = '<option value="">-- Selecione o produto --</option>';
    for (var i = 0; i < PRODUTOS_DB.length; i++) {
        var p = PRODUTOS_DB[i];
        opts += '<option value="' + p.id + '" data-valor="' + p.preco_venda + '">';
        opts += p.nome + ' (Estoque: ' + p.estoque_atual + ')</option>';
    }

    var div = document.createElement('div');
    div.id = 'prodRow_' + idx;
    div.style.cssText = 'display:grid;grid-template-columns:1fr 90px 150px 36px;gap:10px;margin-bottom:10px;align-items:end';

    var html = '';
    html += '<div>';
    html += '<label style="' + labelStyle() + '">Produto / Peca</label>';
    html += '<select name="produtos[' + idx + '][id]" class="form-control" onchange="preencherProduto(this,' + idx + ')">' + opts + '</select>';
    html += '<input type="hidden" name="produtos[' + idx + '][valor_unitario]" id="prodValor_' + idx + '" value="0">';
    html += '</div>';
    html += '<div>';
    html += '<label style="' + labelStyle() + '">Qtd</label>';
    html += '<input type="number" name="produtos[' + idx + '][quantidade]" value="1" min="1" class="form-control" style="text-align:center" onchange="recalcularTotal()">';
    html += '</div>';
    html += '<div>';
    html += '<label style="' + labelStyle() + '">Valor (R$)</label>';
    html += '<input type="text" id="prodValorExib_' + idx + '" class="form-control" placeholder="0,00" oninput="atualizarValorProduto(this,' + idx + ')">';
    html += '</div>';
    html += '<button type="button" onclick="removerLinha(\'prodRow_' + idx + '\')"';
    html += ' style="width:36px;height:38px;border-radius:9px;border:1px solid var(--danger);background:rgba(239,68,68,.1);color:var(--danger);cursor:pointer;display:flex;align-items:center;justify-content:center;margin-top:auto">';
    html += '<i class="fa-solid fa-trash" style="font-size:12px"></i></button>';

    div.innerHTML = html;
    document.getElementById('listaProdutos').appendChild(div);
}

function preencherProduto(sel, idx) {
    var val = parseFloat(sel.options[sel.selectedIndex].getAttribute('data-valor') || 0);
    document.getElementById('prodValor_' + idx).value = val;
    document.getElementById('prodValorExib_' + idx).value = val.toFixed(2).replace('.', ',');
    recalcularTotal();
}

function atualizarValorProduto(el, idx) {
    var v = (parseFloat(el.value.replace(/\D/g, '') || 0) / 100).toFixed(2);
    el.value = v.replace('.', ',');
    document.getElementById('prodValor_' + idx).value = v;
    recalcularTotal();
}

function removerLinha(id) {
    var el = document.getElementById(id);
    if (el) el.remove();
    recalcularTotal();
}

function recalcularTotal() {
    var total = 0;
    var inputs = document.querySelectorAll('input[name]');
    for (var i = 0; i < inputs.length; i++) {
        var inp = inputs[i];
        var name = inp.name;
        if (name.indexOf('valor_unitario') < 0) continue;

        var tipo = name.indexOf('servicos') >= 0 ? 'servicos' : (name.indexOf('produtos') >= 0 ? 'produtos' : null);
        if (!tipo) continue;

        var m = name.match(/\[(\d+)\]/);
        if (!m) continue;
        var rowId = m[1];

        var qtdEl = document.querySelector('[name="' + tipo + '[' + rowId + '][quantidade]"]');
        var qtd = qtdEl ? parseFloat(qtdEl.value || 1) : 1;
        total += parseFloat(inp.value || 0) * qtd;
    }

    var descEl = document.getElementById('campoDesconto');
    var desc = descEl ? parseFloat(descEl.value.replace(',', '.') || 0) : 0;
    total = Math.max(0, total - desc);

    var fmt = total.toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    document.getElementById('totalOS').textContent = 'R$ ' + fmt;
}
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>