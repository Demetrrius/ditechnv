<?php
/**
 * ============================================================
 *  DiTech — Ordens de Serviço: Editar OS
 *  Arquivo: os/editar.php
 * ============================================================
 */
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('os', 'editar');

$paginaAtual  = 'os';
$tituloPagina = 'Editar OS';
$db           = getDB();
$erros        = [];

// ── Busca a OS a ser editada ──────────────────────────────────
$id = (int)input('id', 'GET', 0);
if (!$id) {
    $auth->setFlash('erro', 'OS não encontrada.');
    redirecionar('/os/index.php');
}

$os = $db->prepare("SELECT * FROM ordens_servico WHERE id = ? LIMIT 1");
$os->execute([$id]);
$os = $os->fetch();

if (!$os) {
    $auth->setFlash('erro', 'OS não encontrada.');
    redirecionar('/os/index.php');
}

// Somente OS em status editável
$statusEditaveis = ['aberta', 'em_andamento', 'aguardando_pecas'];
if (!in_array($os['status'], $statusEditaveis)) {
    $auth->setFlash('erro', 'Essa OS não pode ser editada no status atual.');
    redirecionar('/os/ver.php?id=' . $id);
}

// ── Serviços e produtos já vinculados à OS ────────────────────
$osServicos = $db->prepare("
    SELECT os.servico_id AS id, os.quantidade, os.valor_unitario, s.nome
    FROM os_servicos os
    JOIN servicos s ON s.id = os.servico_id
    WHERE os.os_id = ?
");
$osServicos->execute([$id]);
$osServicos = $osServicos->fetchAll();

$osProdutos = $db->prepare("
    SELECT op.produto_id AS id, op.quantidade, op.valor_unitario, p.nome
    FROM os_produtos op
    JOIN produtos p ON p.id = op.produto_id
    WHERE op.os_id = ?
");
$osProdutos->execute([$id]);
$osProdutos = $osProdutos->fetchAll();

// ── Listas para selects ───────────────────────────────────────
$clientes = $db->query("SELECT id, tipo, COALESCE(nome,razao_social) AS nome, celular FROM clientes WHERE ativo=1 ORDER BY nome")->fetchAll();
$tecnicos  = $db->query("SELECT id, nome, especialidade FROM tecnicos WHERE ativo=1 ORDER BY nome")->fetchAll();
$servicos  = $db->query("SELECT s.id, s.nome, s.valor, cs.nome AS categoria FROM servicos s JOIN categorias_servico cs ON cs.id=s.categoria_id WHERE s.ativo=1 ORDER BY cs.nome, s.nome")->fetchAll();
$produtos  = $db->query("SELECT id, nome, preco_venda, estoque_atual, unidade FROM produtos WHERE ativo=1 ORDER BY nome")->fetchAll();

// ── Processa formulário ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        $erros[] = 'Token de segurança inválido.';
    } else {
        $dados = [
            'cliente_id'           => (int)input('cliente_id'),
            'tecnico_id'           => input('tecnico_id') ?: null,
            'prioridade'           => input('prioridade'),
            'data_previsao'        => (function() {
                $v = input('data_previsao');
                if (!$v) return null;
                $d = DateTime::createFromFormat('d/m/Y', $v);
                return $d ? $d->format('Y-m-d') : null;
            })(),
            'equipamento_tipo'     => input('equipamento_tipo'),
            'equipamento_marca'    => input('equipamento_marca'),
            'equipamento_modelo'   => input('equipamento_modelo'),
            'equipamento_serie'    => input('equipamento_serie'),
            'acessorios'           => input('acessorios'),
            'senha_equipamento'    => input('senha_equipamento'),
            'condicao_entrada'     => input('condicao_entrada'),
            'problema_relatado'    => input('problema_relatado'),
            'observacoes_internas' => input('observacoes_internas'),
            'valor_desconto'       => (float)str_replace(['.', ','], ['', '.'], input('valor_desconto','POST','0')),
            'garantia_dias'        => (int)input('garantia_dias','POST',90),
        ];

        $servSel = $_POST['servicos'] ?? [];
        $prodSel = $_POST['produtos'] ?? [];

        if (!$dados['cliente_id'])             $erros[] = 'Selecione o cliente.';
        if (empty($dados['problema_relatado'])) $erros[] = 'Descreva o problema relatado.';

        if (empty($erros)) {
            $db->beginTransaction();
            try {
                // Recalcula totais
                $totalServicos = 0;
                foreach ($servSel as $s) {
                    $totalServicos += (float)($s['valor_unitario'] ?? 0) * (int)($s['quantidade'] ?? 1);
                }
                $totalProdutos = 0;
                foreach ($prodSel as $p) {
                    $totalProdutos += (float)($p['valor_unitario'] ?? 0) * (int)($p['quantidade'] ?? 1);
                }
                $valorTotal = $totalServicos + $totalProdutos - $dados['valor_desconto'];

                // Atualiza OS
                $db->prepare("
                    UPDATE ordens_servico SET
                        cliente_id           = :cliente_id,
                        tecnico_id           = :tecnico_id,
                        prioridade           = :prioridade,
                        data_previsao        = :data_previsao,
                        equipamento_tipo     = :eq_tipo,
                        equipamento_marca    = :eq_marca,
                        equipamento_modelo   = :eq_modelo,
                        equipamento_serie    = :eq_serie,
                        senha_equipamento    = :senha,
                        problema_relatado    = :problema,
                        observacoes_internas = :obs_int,
                        valor_servicos       = :val_serv,
                        valor_pecas          = :val_prod,
                        valor_desconto       = :val_desc,
                        valor_total          = :val_total,
                        garantia_dias        = :garantia,
                        atualizado_em        = NOW()
                    WHERE id = :id
                ")->execute([
                    ':cliente_id'   => $dados['cliente_id'],
                    ':tecnico_id'   => $dados['tecnico_id'],
                    ':prioridade'   => $dados['prioridade'],
                    ':data_previsao'=> $dados['data_previsao'],
                    ':eq_tipo'      => $dados['equipamento_tipo'],
                    ':eq_marca'     => $dados['equipamento_marca'],
                    ':eq_modelo'    => $dados['equipamento_modelo'],
                    ':eq_serie'     => $dados['equipamento_serie'],
                    ':senha'        => $dados['senha_equipamento'],
                    ':problema'     => $dados['problema_relatado'],
                    ':obs_int'      => $dados['observacoes_internas'],
                    ':val_serv'     => $totalServicos,
                    ':val_prod'     => $totalProdutos,
                    ':val_desc'     => $dados['valor_desconto'],
                    ':val_total'    => max(0, $valorTotal),
                    ':garantia'     => $dados['garantia_dias'],
                    ':id'           => $id,
                ]);

                // Recria serviços (remove e reinserir)
                $db->prepare("DELETE FROM os_servicos WHERE os_id = ?")->execute([$id]);
                foreach ($servSel as $s) {
                    if (empty($s['id'])) continue;
                    $db->prepare("INSERT INTO os_servicos (os_id, servico_id, quantidade, valor_unitario, valor_total)
                                  VALUES (?,?,?,?,?)")
                       ->execute([$id, $s['id'], max(1,(int)$s['quantidade']), (float)$s['valor_unitario'],
                                  (float)$s['valor_unitario'] * max(1,(int)$s['quantidade'])]);
                }

                // Devolve estoque dos produtos antigos, depois recria
                $prodAntigos = $db->prepare("SELECT produto_id, quantidade FROM os_produtos WHERE os_id = ?");
                $prodAntigos->execute([$id]);
                foreach ($prodAntigos->fetchAll() as $pa) {
                    $db->prepare("UPDATE produtos SET estoque_atual = estoque_atual + ? WHERE id = ?")
                       ->execute([$pa['quantidade'], $pa['produto_id']]);
                }
                $db->prepare("DELETE FROM os_produtos WHERE os_id = ?")->execute([$id]);
                foreach ($prodSel as $p) {
                    if (empty($p['id'])) continue;
                    $qtd = max(1,(int)$p['quantidade']);
                    $saldoAnt = (float)$db->query("SELECT estoque_atual FROM produtos WHERE id={$p['id']}")->fetchColumn();
                    $saldoPos = max(0, $saldoAnt - $qtd);
                    $db->prepare("INSERT INTO os_produtos (os_id, produto_id, quantidade, valor_unitario, valor_total)
                                  VALUES (?,?,?,?,?)")
                       ->execute([$id, $p['id'], $qtd, (float)$p['valor_unitario'],
                                  (float)$p['valor_unitario'] * $qtd]);
                    $db->prepare("UPDATE produtos SET estoque_atual = estoque_atual - ? WHERE id = ?")->execute([$qtd, $p['id']]);
                    $db->prepare("INSERT INTO movimentacoes_estoque (produto_id,tipo,quantidade,saldo_anterior,saldo_posterior,documento,observacao,usuario_id) VALUES (?,'saida',?,?,?,?,?,?)")
                       ->execute([$p['id'],$qtd,$saldoAnt,$saldoPos,"OS {$os['numero']}","Edição OS {$os['numero']}",$auth->getId()]);
                }

                // Histórico
                $descHistorico = 'OS editada por ' . $auth->getNome();
                $statusAtual   = $os['status'];
                $db->prepare("INSERT INTO os_historico (os_id, usuario_id, status_anterior, status_novo, descricao)
                              VALUES (?,?,?,?,?)")
                   ->execute([$id, $auth->getId(), $statusAtual, $statusAtual, $descHistorico]);

                $db->commit();
                $auth->setFlash('sucesso', "OS {$os['numero']} atualizada com sucesso!");
                redirecionar('/os/ver.php?id=' . $id);

            } catch (Exception $e) {
                $db->rollBack();
                $erros[] = 'Erro ao salvar OS: ' . $e->getMessage();
            }
        }

        // Re-popula $os com os dados enviados para exibir no form em caso de erro
        $os = array_merge((array)$os, $dados);
    }
}

// Formata data para exibição (banco: Y-m-d → tela: d/m/Y)
$dataPrevisaoExib = '';
if (!empty($os['data_previsao'])) {
    $dt = DateTime::createFromFormat('Y-m-d', substr($os['data_previsao'], 0, 10));
    if ($dt) $dataPrevisaoExib = $dt->format('d/m/Y');
}
$valorDescontoExib = number_format((float)($os['desconto'] ?? 0), 2, ',', '.');

require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- PAGE HEADER -->
<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:28px;flex-wrap:wrap;gap:12px">
    <div>
        <h1 style="font-size:22px;font-weight:700;color:var(--text-primary);margin:0">
            <i class="fa-solid fa-pen-to-square" style="color:var(--primary);margin-right:8px"></i>
            Editar OS <span style="color:var(--text-muted);font-weight:500">#<?= htmlspecialchars($os['numero']) ?></span>
        </h1>
        <p style="color:var(--text-muted);font-size:13px;margin:6px 0 0">Altere as informações da ordem de serviço</p>
    </div>
    <a href="<?= BASE_URL ?>/os/ver.php?id=<?= $id ?>" class="btn btn-outline">
        <i class="fa-solid fa-arrow-left"></i> Voltar
    </a>
</div>

<?php if ($erros): ?>
<div class="alert alert-danger" style="margin-bottom:20px">
    <i class="fa-solid fa-triangle-exclamation"></i>
    <ul style="margin:6px 0 0 16px;padding:0">
        <?php foreach ($erros as $e): ?>
            <li><?= htmlspecialchars($e) ?></li>
        <?php endforeach ?>
    </ul>
</div>
<?php endif ?>

<?php if (empty($_SESSION['csrf_token'])) { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); } ?>
<form method="POST" action="<?= BASE_URL ?>/os/editar.php?id=<?= $id ?>">
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">

<!-- ── SEÇÃO: Cliente & Técnico ── -->
<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-user" style="color:var(--primary)"></i> Cliente & Responsável</h3>
    </div>
    <div class="card-body">
        <div style="display:grid;grid-template-columns:1fr 1fr 160px;gap:16px">
            <div class="form-group">
                <label class="form-label">Cliente <span style="color:var(--danger)">*</span></label>
                <select name="cliente_id" class="form-control" required>
                    <option value="">— Selecione —</option>
                    <?php foreach ($clientes as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= (int)$os['cliente_id'] === (int)$c['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['nome']) ?><?= $c['celular'] ? ' — ' . htmlspecialchars($c['celular']) : '' ?>
                    </option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="form-group">
                <label class="form-label">Técnico Responsável</label>
                <select name="tecnico_id" class="form-control">
                    <option value="">— Sem técnico —</option>
                    <?php foreach ($tecnicos as $t): ?>
                    <option value="<?= $t['id'] ?>" <?= (int)($os['tecnico_id'] ?? 0) === (int)$t['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($t['nome']) ?><?= $t['especialidade'] ? ' (' . htmlspecialchars($t['especialidade']) . ')' : '' ?>
                    </option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="form-group">
    <label class="form-label">Prioridade</label>
    <select name="prioridade" class="form-control">
        <option value="BAIXA"   <?= ($os['prioridade'] ?? '') == 'BAIXA'   ? 'selected' : '' ?>>🟢BAIXA</option>
        <option value="NORMAL"  <?= ($os['prioridade'] ?? '') == 'NORMAL'  ? 'selected' : '' ?>>🟡NORMAL</option>
        <option value="ALTA"    <?= ($os['prioridade'] ?? '') == 'ALTA'    ? 'selected' : '' ?>>🟠ALTA</option>
        <option value="URGENTE" <?= ($os['prioridade'] ?? '') == 'URGENTE' ? 'selected' : '' ?>>🔴URGENTE</option>
        <option value="OUTRO"   <?= ($os['prioridade'] ?? '') == 'OUTRO'   ? 'selected' : '' ?>>🔵OUTRO</option>
    </select>
</div>
        </div>
        <div style="display:grid;grid-template-columns:200px 1fr;gap:16px">
            <div class="form-group">
                <label class="form-label">Previsão de Entrega</label>
                <input type="text" name="data_previsao" id="dataPrevisao" class="form-control"
                       placeholder="DD/MM/AAAA" maxlength="10"
                       value="<?= htmlspecialchars($dataPrevisaoExib) ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Garantia (dias)</label>
                <input type="number" name="garantia_dias" class="form-control"
                       value="<?= (int)($os['garantia_dias'] ?? 90) ?>" min="0">
            </div>
        </div>
    </div>
</div>

<!-- ── SEÇÃO: Equipamento ── -->
<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <h3 class="card-title"><i class="fa-solid fa-laptop" style="color:var(--primary)"></i> Equipamento</h3>
    </div>
    <div class="card-body">
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr;gap:16px;margin-bottom:16px">
            <div class="form-group">
                <label class="form-label">Tipo</label>
                <input type="text" name="equipamento_tipo" class="form-control"
                       placeholder="Notebook, Celular…"
                       value="<?= htmlspecialchars($os['equipamento_tipo'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Marca</label>
                <input type="text" name="equipamento_marca" class="form-control"
                       placeholder="Dell, Samsung…"
                       value="<?= htmlspecialchars($os['equipamento_marca'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Modelo</label>
                <input type="text" name="equipamento_modelo" class="form-control"
                       placeholder="Inspiron 15, Galaxy S23…"
                       value="<?= htmlspecialchars($os['equipamento_modelo'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Nº de Série</label>
                <input type="text" name="equipamento_serie" class="form-control"
                       placeholder="SN / IMEI"
                       value="<?= htmlspecialchars($os['equipamento_serie'] ?? '') ?>">
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div class="form-group">
                <label class="form-label">Acessórios Entregues</label>
                <input type="text" name="acessorios" class="form-control"
                       placeholder="Carregador, capa, mouse…"
                       value="<?= htmlspecialchars($os['acessorios'] ?? '') ?>">
            </div>
            <div class="form-group">
                <label class="form-label">Senha / PIN</label>
                <input type="text" name="senha_equipamento" class="form-control"
                       placeholder="Senha de desbloqueio"
                       value="<?= htmlspecialchars($os['senha_equipamento'] ?? '') ?>">
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div class="form-group">
                <label class="form-label">Condição na Entrada</label>
                <textarea name="condicao_entrada" class="form-control" rows="3"
                          placeholder="Descreva arranhões, danos físicos…"><?= htmlspecialchars($os['condicao_entrada'] ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label class="form-label">Problema Relatado <span style="color:var(--danger)">*</span></label>
                <textarea name="problema_relatado" class="form-control" rows="3"
                          placeholder="O que o cliente relatou?" required><?= htmlspecialchars($os['problema_relatado'] ?? '') ?></textarea>
            </div>
        </div>
        <div class="form-group">
            <label class="form-label">Observações Internas</label>
            <textarea name="observacoes_internas" class="form-control" rows="2"
                      placeholder="Notas visíveis apenas para a equipe"><?= htmlspecialchars($os['observacoes_internas'] ?? '') ?></textarea>
        </div>
    </div>
</div>

<!-- ── SEÇÃO: Serviços ── -->
<div class="card" style="margin-bottom:20px">
    <div class="card-header" style="display:flex;align-items:center;justify-content:space-between">
        <h3 class="card-title"><i class="fa-solid fa-screwdriver-wrench" style="color:var(--primary)"></i> Serviços</h3>
        <button type="button" class="btn btn-sm btn-outline" onclick="adicionarServico()">
            <i class="fa-solid fa-plus"></i> Adicionar Serviço
        </button>
    </div>
    <div class="card-body">
        <div id="listaServicos"></div>
        <p id="semServicos" style="color:var(--text-muted);font-size:13px;text-align:center;padding:12px 0;<?= !empty($osServicos) ? 'display:none' : '' ?>">
            Nenhum serviço adicionado.
        </p>
    </div>
</div>

<!-- ── SEÇÃO: Produtos / Peças ── -->
<div class="card" style="margin-bottom:20px">
    <div class="card-header" style="display:flex;align-items:center;justify-content:space-between">
        <h3 class="card-title"><i class="fa-solid fa-boxes-stacked" style="color:var(--primary)"></i> Produtos / Peças</h3>
        <button type="button" class="btn btn-sm btn-outline" onclick="adicionarProduto()">
            <i class="fa-solid fa-plus"></i> Adicionar Produto
        </button>
    </div>
    <div class="card-body">
        <div id="listaProdutos"></div>
        <p id="semProdutos" style="color:var(--text-muted);font-size:13px;text-align:center;padding:12px 0;<?= !empty($osProdutos) ? 'display:none' : '' ?>">
            Nenhum produto adicionado.
        </p>
    </div>
</div>

<!-- ── SEÇÃO: Financeiro ── -->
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

<!-- ── Botões finais ── -->
<div style="display:flex;gap:12px;justify-content:flex-end">
    <a href="<?= BASE_URL ?>/os/ver.php?id=<?= $id ?>" class="btn btn-outline">
        <i class="fa-solid fa-xmark"></i> Cancelar
    </a>
    <button type="submit" class="btn btn-primary">
        <i class="fa-solid fa-floppy-disk"></i> Salvar Alterações
    </button>
</div>

</form>

<?php
// Serializa dados para JS
$servicosJSON  = json_encode($servicos,   JSON_UNESCAPED_UNICODE);
$produtosJSON  = json_encode($produtos,   JSON_UNESCAPED_UNICODE);
$osServicosJSON = json_encode($osServicos, JSON_UNESCAPED_UNICODE);
$osProdutosJSON = json_encode($osProdutos, JSON_UNESCAPED_UNICODE);

$scriptsExtras = '<script>
const SERVICOS_DB = ' . $servicosJSON . ';
const PRODUTOS_DB = ' . $produtosJSON . ';
const OS_SERVICOS = ' . $osServicosJSON . ';
const OS_PRODUTOS = ' . $osProdutosJSON . ';

let servIdx = 0, prodIdx = 0;

// ── Máscara data ─────────────────────────────────────────────
document.getElementById("dataPrevisao").addEventListener("input", function(){
    let v = this.value.replace(/\D/g,"").slice(0,8);
    if(v.length>4) v = v.slice(0,2)+"/"+v.slice(2,4)+"/"+v.slice(4);
    else if(v.length>2) v = v.slice(0,2)+"/"+v.slice(2);
    this.value = v;
});

// ── Máscara desconto ─────────────────────────────────────────
document.getElementById("campoDesconto").addEventListener("input", function(){
    let v = this.value.replace(/\D/g,"");
    v = (parseFloat(v||0)/100).toFixed(2).replace(".",",");
    this.value = v;
    recalcularTotal();
});

// ── Carrega itens já existentes na OS ────────────────────────
window.addEventListener("DOMContentLoaded", function(){
    OS_SERVICOS.forEach(function(s){
        adicionarServico(s.id, s.quantidade, s.valor_unitario);
    });
    OS_PRODUTOS.forEach(function(p){
        adicionarProduto(p.id, p.quantidade, p.valor_unitario);
    });
    recalcularTotal();
});

// ── Serviços ─────────────────────────────────────────────────
function adicionarServico(preSelId, preQtd, preValor) {
    document.getElementById("semServicos").style.display = "none";
    const idx = servIdx++;
    const opts = SERVICOS_DB.map(s =>
        "<option value=\""+s.id+"\" data-valor=\""+s.valor+"\""+(preSelId && parseInt(preSelId)===parseInt(s.id) ? " selected" : "")+">"+
        s.categoria+" — "+s.nome+" (R$ "+parseFloat(s.valor).toFixed(2).replace(".",",")+")</option>"
    ).join("");
    const row = document.createElement("div");
    row.id = "servRow_"+idx;
    row.style.cssText = "display:grid;grid-template-columns:1fr 90px 150px 36px;gap:10px;margin-bottom:10px;align-items:end";
    const valExib = preValor ? parseFloat(preValor).toFixed(2).replace(".",",") : "";
    row.innerHTML =
        "<div>"+
            "<label style=\"font-size:10px;font-weight:700;text-transform:uppercase;color:var(--text-muted);display:block;margin-bottom:5px\">Serviço</label>"+
            "<select name=\"servicos["+idx+"][id]\" class=\"form-control\" onchange=\"preencherServico(this,"+idx+")\">"+
                "<option value=\"\">— Selecione o serviço —</option>"+opts+
            "</select>"+
            "<input type=\"hidden\" name=\"servicos["+idx+"][valor_unitario]\" id=\"servValor_"+idx+"\" value=\""+(preValor||0)+"\">"+
        "</div>"+
        "<div>"+
            "<label style=\"font-size:10px;font-weight:700;text-transform:uppercase;color:var(--text-muted);display:block;margin-bottom:5px\">Qtd</label>"+
            "<input type=\"number\" name=\"servicos["+idx+"][quantidade]\" value=\""+(preQtd||1)+"\" min=\"1\" class=\"form-control\" style=\"text-align:center\" onchange=\"recalcularTotal()\">"+
        "</div>"+
        "<div>"+
            "<label style=\"font-size:10px;font-weight:700;text-transform:uppercase;color:var(--text-muted);display:block;margin-bottom:5px\">Valor (R$)</label>"+
            "<input type=\"text\" id=\"servValorExib_"+idx+"\" class=\"form-control\" placeholder=\"0,00\" value=\""+valExib+"\" oninput=\"atualizarValorServico(this,"+idx+")\">"+
        "</div>"+
        "<button type=\"button\" onclick=\"removerLinha(\'servRow_"+idx+"\')\" "+
            "style=\"width:36px;height:38px;border-radius:9px;border:1px solid var(--danger);background:rgba(239,68,68,.1);color:var(--danger);cursor:pointer;display:flex;align-items:center;justify-content:center;margin-top:auto\">"+
            "<i class=\"fa-solid fa-trash\" style=\"font-size:12px\"></i>"+
        "</button>";
    document.getElementById("listaServicos").appendChild(row);
}

function preencherServico(sel, idx) {
    const val = parseFloat(sel.options[sel.selectedIndex].dataset.valor || 0);
    document.getElementById("servValor_"+idx).value = val;
    document.getElementById("servValorExib_"+idx).value = val.toFixed(2).replace(".",",");
    recalcularTotal();
}

function atualizarValorServico(el, idx) {
    let v = (parseFloat(el.value.replace(/\D/g,"")||0)/100).toFixed(2);
    el.value = v.replace(".",",");
    document.getElementById("servValor_"+idx).value = v;
    recalcularTotal();
}

// ── Produtos ─────────────────────────────────────────────────
function adicionarProduto(preSelId, preQtd, preValor) {
    document.getElementById("semProdutos").style.display = "none";
    const idx = prodIdx++;
    const opts = PRODUTOS_DB.map(p =>
        "<option value=\""+p.id+"\" data-valor=\""+p.preco_venda+"\""+(preSelId && parseInt(preSelId)===parseInt(p.id) ? " selected" : "")+">"+
        p.nome+" (Estoque: "+p.estoque_atual+")</option>"
    ).join("");
    const row = document.createElement("div");
    row.id = "prodRow_"+idx;
    row.style.cssText = "display:grid;grid-template-columns:1fr 90px 150px 36px;gap:10px;margin-bottom:10px;align-items:end";
    const valExib = preValor ? parseFloat(preValor).toFixed(2).replace(".",",") : "";
    row.innerHTML =
        "<div>"+
            "<label style=\"font-size:10px;font-weight:700;text-transform:uppercase;color:var(--text-muted);display:block;margin-bottom:5px\">Produto / Peça</label>"+
            "<select name=\"produtos["+idx+"][id]\" class=\"form-control\" onchange=\"preencherProduto(this,"+idx+")\">"+
                "<option value=\"\">— Selecione o produto —</option>"+opts+
            "</select>"+
            "<input type=\"hidden\" name=\"produtos["+idx+"][valor_unitario]\" id=\"prodValor_"+idx+"\" value=\""+(preValor||0)+"\">"+
        "</div>"+
        "<div>"+
            "<label style=\"font-size:10px;font-weight:700;text-transform:uppercase;color:var(--text-muted);display:block;margin-bottom:5px\">Qtd</label>"+
            "<input type=\"number\" name=\"produtos["+idx+"][quantidade]\" value=\""+(preQtd||1)+"\" min=\"1\" class=\"form-control\" style=\"text-align:center\" onchange=\"recalcularTotal()\">"+
        "</div>"+
        "<div>"+
            "<label style=\"font-size:10px;font-weight:700;text-transform:uppercase;color:var(--text-muted);display:block;margin-bottom:5px\">Valor (R$)</label>"+
            "<input type=\"text\" id=\"prodValorExib_"+idx+"\" class=\"form-control\" placeholder=\"0,00\" value=\""+valExib+"\" oninput=\"atualizarValorProduto(this,"+idx+")\">"+
        "</div>"+
        "<button type=\"button\" onclick=\"removerLinha(\'prodRow_"+idx+"\')\" "+
            "style=\"width:36px;height:38px;border-radius:9px;border:1px solid var(--danger);background:rgba(239,68,68,.1);color:var(--danger);cursor:pointer;display:flex;align-items:center;justify-content:center;margin-top:auto\">"+
            "<i class=\"fa-solid fa-trash\" style=\"font-size:12px\"></i>"+
        "</button>";
    document.getElementById("listaProdutos").appendChild(row);
}

function preencherProduto(sel, idx) {
    const val = parseFloat(sel.options[sel.selectedIndex].dataset.valor || 0);
    document.getElementById("prodValor_"+idx).value = val;
    document.getElementById("prodValorExib_"+idx).value = val.toFixed(2).replace(".",",");
    recalcularTotal();
}

function atualizarValorProduto(el, idx) {
    let v = (parseFloat(el.value.replace(/\D/g,"")||0)/100).toFixed(2);
    el.value = v.replace(".",",");
    document.getElementById("prodValor_"+idx).value = v;
    recalcularTotal();
}

// ── Remover linha ─────────────────────────────────────────────
function removerLinha(id) {
    var el = document.getElementById(id);
    if(el) el.remove();
    recalcularTotal();
}

// ── Recalcular total ──────────────────────────────────────────
function recalcularTotal() {
    var total = 0;
    document.querySelectorAll("input[name]").forEach(function(inp){
        if(inp.name.indexOf("servicos") >= 0 && inp.name.indexOf("valor_unitario") >= 0){
            var m = inp.name.match(/\[(\d+)\]/);
            if(!m) return;
            var qtdEl = document.querySelector("[name=\"servicos["+m[1]+"][quantidade]\"]");
            var qtd = qtdEl ? parseFloat(qtdEl.value||1) : 1;
            total += parseFloat(inp.value||0) * qtd;
        }
        if(inp.name.indexOf("produtos") >= 0 && inp.name.indexOf("valor_unitario") >= 0){
            var m = inp.name.match(/\[(\d+)\]/);
            if(!m) return;
            var qtdEl = document.querySelector("[name=\"produtos["+m[1]+"][quantidade]\"]");
            var qtd = qtdEl ? parseFloat(qtdEl.value||1) : 1;
            total += parseFloat(inp.value||0) * qtd;
        }
    });
    var descEl = document.getElementById("campoDesconto");
    var desc = descEl ? parseFloat(descEl.value.replace(",",".")||0) : 0;
    total = Math.max(0, total - desc);
    var fmt = total.toFixed(2).replace(".",",").replace(/\B(?=(\d{3})+(?!\d))/g,".");
    document.getElementById("totalOS").textContent = "R$ " + fmt;
}
</script>';

require_once dirname(__DIR__) . '/includes/footer.php';
?>
