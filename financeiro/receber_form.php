<?php
require_once dirname(__DIR__) . '/middleware/session.php';
require_once __DIR__ . '/helpers.php';

$paginaAtual  = 'receber';
$tituloPagina = 'Nova Conta a Receber';
$db = getDB();
$erros = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validarCSRF($_POST['csrf_token'] ?? '')) {
        $erros[] = 'Token de segurança inválido.';
    } else {
        $descricao     = strtoupper(trim(input('descricao',      'POST','')));
        $clienteId     = (int)input('cliente_id',    'POST',0) ?: null;
        $formaId       = (int)input('forma_pagamento_id','POST',0) ?: null;
        $valorTotal    = parseMoeda(input('valor_total',    'POST','0'));
        $numParcelas   = max(1,(int)input('num_parcelas','POST',1));
        $dataEmissao   = input('data_emissao',  'POST',date('Y-m-d'));
        $dataVenc      = input('data_vencimento','POST',date('Y-m-d'));
        $origem        = input('origem','POST','outro');
        $origemId      = (int)input('origem_id','POST',0) ?: null;
        $observacoes   = trim(input('observacoes','POST',''));
        $usuarioId     = (int)($auth->getId() ?? 0) ?: null;

        if (!$descricao)      $erros[] = 'Descrição é obrigatória.';
        if ($valorTotal <= 0) $erros[] = 'Valor deve ser maior que zero.';
        if (!$dataVenc)       $erros[] = 'Data de vencimento é obrigatória.';

        if (!$erros) {
            $db->beginTransaction();
            try {
                $parcela = round($valorTotal / $numParcelas, 2);
                $resto   = round($valorTotal - ($parcela * ($numParcelas - 1)), 2);
                $grupoId = ($numParcelas > 1) ? proximoGrupoId('receber') : null;
                $primeiroId = null;

                for ($i = 1; $i <= $numParcelas; $i++) {
                    $vencParcela = date('Y-m-d', strtotime($dataVenc . ' +' . ($i-1) . ' months'));
                    $valorParcela = ($i === $numParcelas) ? $resto : $parcela;
                    $db->prepare("
                        INSERT INTO contas_receber
                          (grupo_id, descricao, origem, origem_id, cliente_id,
                           forma_pagamento_id, valor, valor_pago, desconto, juros,
                           data_emissao, data_vencimento, parcela_numero, parcela_total,
                           status, observacoes, usuario_id)
                        VALUES (?,?,?,?,?,?,?,0,0,0,?,?,?,?,'aberta',?,?)
                    ")->execute([$grupoId, $descricao, $origem, $origemId, $clienteId,
                                 $formaId, $valorParcela, $dataEmissao, $vencParcela,
                                 $i, $numParcelas, $observacoes ?: null, $usuarioId]);

                    if ($i === 1) $primeiroId = (int)$db->lastInsertId();
                }

                registrarHistorico('contas_receber', $primeiroId, 'criado',
                    "{$descricao} — {$numParcelas}x de " . moedaBR($parcela), $valorTotal, $usuarioId ?? 0);

                $db->commit();
                $auth->setFlash('sucesso', "{$numParcelas} parcela(s) criada(s) — Total: " . moedaBR($valorTotal));
                header('Location: ' . BASE_URL . '/financeiro/receber.php'); exit;
            } catch (Throwable $e) {
                $db->rollBack();
                $erros[] = 'Erro ao salvar: ' . $e->getMessage();
            }
        }
    }
}

$clientes = $db->query("SELECT id, COALESCE(nome,razao_social) nome FROM clientes WHERE ativo=1 ORDER BY nome")->fetchAll();
$formas   = $db->query("SELECT id, nome FROM formas_pagamento WHERE ativo=1 ORDER BY nome")->fetchAll();

require_once dirname(__DIR__) . '/includes/header.php';
?>


<!-- ════════ PAGE HEADER ════════ -->
<div   style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
   <div class="page-header">
        <div>
            <div class="page-title">Nova Conta a Receber</div>
            <div class="page-subtitle">Cadastre uma receita única ou parcelada</div>
        </div>
        <div class="page-actions">
            <a href="<?= BASE_URL ?>/financeiro/receber.php" class="btn btn-outline">
                <i class="fa-solid fa-arrow-left"></i> Voltar
            </a>
        </div>
    </div>
</div>

<?php foreach ($erros as $e): ?>
<div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation"></i> <?= h($e) ?></div>
<?php endforeach; ?>


<!-- ════════ CARD PRINCIPAL (com bordas arredondadas) ════════ -->
<div  style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">

    <!-- FORMULÁRIO -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-circle-dollar-to-slot" style="color:var(--success)"></i> Dados da Receita</div>
        </div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= h($auth->getTokenCSRF()) ?>">

                <div class="form-group">
                    <label class="form-label">Descrição <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="descricao" class="form-control" required
                           placeholder="Ex: VENDA #001 — SERVIÇO DE FORMATAÇÃO"
                           value="<?= h($_POST['descricao'] ?? '') ?>">
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                    <div class="form-group">
                        <label class="form-label">Cliente</label>
                        <select name="cliente_id" class="form-control">
                            <option value="">— Sem cliente —</option>
                            <?php foreach ($clientes as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ($_POST['cliente_id']??'')==$c['id']?'selected':'' ?>>
                                <?= h($c['nome']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Forma de Pagamento</label>
                        <select name="forma_pagamento_id" class="form-control">
                            <option value="">— Sem forma —</option>
                            <?php foreach ($formas as $f): ?>
                            <option value="<?= $f['id'] ?>" <?= ($_POST['forma_pagamento_id']??'')==$f['id']?'selected':'' ?>>
                                <?= h($f['nome']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                    <div class="form-group">
                        <label class="form-label">Origem</label>
                        <select name="origem" class="form-control" id="origemSel" onchange="toggleOrigemId()">
                            <option value="outro"    <?= ($_POST['origem']??'outro')==='outro'   ?'selected':'' ?>>Outro / Avulso</option>
                            <option value="os"       <?= ($_POST['origem']??'')==='os'           ?'selected':'' ?>>Ordem de Serviço</option>
                            <option value="venda"    <?= ($_POST['origem']??'')==='venda'        ?'selected':'' ?>>Venda</option>
                            <option value="contrato" <?= ($_POST['origem']??'')==='contrato'     ?'selected':'' ?>>Contrato</option>
                        </select>
                    </div>
                    <div class="form-group" id="origemIdGrp" style="display:none">
                        <label class="form-label">Nº do Documento</label>
                        <input type="number" name="origem_id" class="form-control" min="1" placeholder="Ex: 42" value="<?= h($_POST['origem_id']??'') ?>">
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:2fr 1fr;gap:16px">
                    <div class="form-group">
                        <label class="form-label">Valor Total <span style="color:var(--danger)">*</span></label>
                        <div style="position:relative">
                            <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:13px;font-weight:600">R$</span>
                            <input type="text" name="valor_total" id="valorTotal" class="form-control" required
                                   style="padding-left:34px;font-family:'JetBrains Mono',monospace"
                                   placeholder="0,00" autocomplete="off"
                                   value="<?= h($_POST['valor_total']??'') ?>">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Parcelas</label>
                        <input type="number" name="num_parcelas" id="numParcelas" class="form-control" min="1" max="120"
                               value="<?= h($_POST['num_parcelas']??'1') ?>">
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                    <div class="form-group">
                        <label class="form-label">Data de Emissão</label>
                        <input type="date" name="data_emissao" class="form-control" value="<?= h($_POST['data_emissao']??date('Y-m-d')) ?>">
                    </div>
                    <div class="form-group">
                        <label class="form-label">1º Vencimento <span style="color:var(--danger)">*</span></label>
                        <input type="date" name="data_vencimento" id="dataVenc" class="form-control" required value="<?= h($_POST['data_vencimento']??date('Y-m-d')) ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label class="form-label">Observações</label>
                    <textarea name="observacoes" class="form-control" rows="2" placeholder="Informações adicionais..."><?= h($_POST['observacoes']??'') ?></textarea>
                </div>

                <div style="display:flex;gap:10px;margin-top:8px">
                    <button type="submit" class="btn btn-success">
                        <i class="fa-solid fa-floppy-disk"></i> Salvar
                    </button>
                    <a href="<?= BASE_URL ?>/financeiro/receber.php" class="btn btn-outline">Cancelar</a>
                </div>
            </form>
        </div>
    </div>

    <!-- PREVIEW PARCELAS -->
    <div class="card" id="previewCard" style="display:none;position:sticky;top:80px">
        <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-calendar-days"></i> Parcelas</div>
        </div>
        <div style="max-height:400px;overflow-y:auto">
            <table>
                <thead><tr><th>#</th><th>Vencimento</th><th>Valor</th></tr></thead>
                <tbody id="tbPreview"></tbody>
            </table>
        </div>
        <div class="card-footer" id="previewTxt" style="font-size:12px;color:var(--text-muted)"></div>
    </div>
</div>

<?php $scriptsExtras = '
<script>
function toggleOrigemId(){
    const v=document.getElementById("origemSel").value;
    document.getElementById("origemIdGrp").style.display=(v!=="outro")?"block":"none";
}
toggleOrigemId();

function fmt(v){return "R$ "+v.toLocaleString("pt-BR",{minimumFractionDigits:2});}
function simular(){
    const val=parseFloat(document.getElementById("valorTotal").value.replace(/\./g,"").replace(",","."))||0;
    const n=parseInt(document.getElementById("numParcelas").value)||1;
    const d=document.getElementById("dataVenc").value;
    if(val<=0||!d){document.getElementById("previewCard").style.display="none";return;}
    const p=Math.round(val/n*100)/100, r=Math.round((val-p*(n-1))*100)/100;
    let html="";
    for(let i=1;i<=n;i++){
        const dt=new Date(d);dt.setMonth(dt.getMonth()+(i-1));
        const v=i===n?r:p;
        html+=`<tr><td><span style="background:var(--body-bg);padding:2px 8px;border-radius:4px;font-size:11px;font-weight:700;color:var(--text-muted)">${i}/${n}</span></td>
               <td style="font-size:13px">${dt.toLocaleDateString("pt-BR")}</td>
               <td style="font-family:JetBrains Mono,monospace;font-weight:700;color:var(--success)">${fmt(v)}</td></tr>`;
    }
    document.getElementById("tbPreview").innerHTML=html;
    document.getElementById("previewTxt").textContent=`Total: ${fmt(val)} em ${n}× de ${fmt(p)}`;
    document.getElementById("previewCard").style.display="";
}
document.getElementById("valorTotal").addEventListener("input",function(){
    let v=this.value.replace(/\D/g,"");
    v=(parseInt(v||"0")/100).toFixed(2);
    this.value=v.replace(".",",").replace(/\B(?=(\d{3})+(?!\d))/g,".");
    simular();
});
["numParcelas","dataVenc"].forEach(id=>document.getElementById(id).addEventListener("change",simular));
</script>'; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
