<?php
require_once dirname(__DIR__) . '/middleware/session.php';
require_once __DIR__ . '/helpers.php';

$paginaAtual  = 'pagar';
$tituloPagina = 'Nova Conta a Pagar';
$db = getDB();
$erros = [];

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!$auth->validarCSRF($_POST['csrf_token']??'')) {
        $erros[]='Token de segurança inválido.';
    } else {
        $descricao   = strtoupper(trim(input('descricao',      'POST','')));
        $fornId      = (int)input('fornecedor_id',  'POST',0) ?: null;
        $formaId     = (int)input('forma_pagamento_id','POST',0) ?: null;
        $categoria   = strtoupper(trim(input('categoria','POST','')));
        $notaFiscal  = trim(input('nota_fiscal','POST',''));
        $valorTotal  = parseMoeda(input('valor_total','POST','0'));
        $numParcelas = max(1,(int)input('num_parcelas','POST',1));
        $dataEmissao = input('data_emissao','POST',date('Y-m-d'));
        $dataVenc    = input('data_vencimento','POST',date('Y-m-d'));
        $desconto    = parseMoeda(input('desconto','POST','0'));
        $observacoes = trim(input('observacoes','POST',''));
        $usuarioId   = (int)($auth->getId()??0) ?: null;

        if (!$descricao)      $erros[]='Descrição é obrigatória.';
        if ($valorTotal<=0)   $erros[]='Valor deve ser maior que zero.';

        if (!$erros) {
            $db->beginTransaction();
            try {
                $parcela  = round($valorTotal/$numParcelas,2);
                $resto    = round($valorTotal-($parcela*($numParcelas-1)),2);
                $grupoId  = ($numParcelas>1) ? proximoGrupoId('pagar') : null;
                $primeiroId = null;

                for ($i=1;$i<=$numParcelas;$i++) {
                    $vencP    = date('Y-m-d',strtotime($dataVenc.' +'.($i-1).' months'));
                    $valorP   = ($i===$numParcelas)?$resto:$parcela;
                    $db->prepare("
                        INSERT INTO contas_pagar
                          (grupo_id, descricao, categoria, fornecedor_id, forma_pagamento_id,
                           valor, valor_pago, desconto, juros, data_emissao, data_vencimento,
                           parcela_numero, parcela_total, status, nota_fiscal, observacoes, usuario_id)
                        VALUES (?,?,?,?,?,?,0,?,0,?,?,?,?,'aberta',?,?,?)
                    ")->execute([$grupoId,$descricao,$categoria?:null,$fornId,$formaId,
                                 $valorP,$desconto,$dataEmissao,$vencP,$i,$numParcelas,
                                 $notaFiscal?:null,$observacoes?:null,$usuarioId]);
                    if ($i===1) $primeiroId=(int)$db->lastInsertId();
                }

                registrarHistorico('contas_pagar',$primeiroId,'criado',
                    "{$descricao} — {$numParcelas}x de ".moedaBR($parcela), $valorTotal, $usuarioId??0);
                $db->commit();
                $auth->setFlash('sucesso',"{$numParcelas} parcela(s) criada(s) — Total: ".moedaBR($valorTotal));
                header('Location: '.BASE_URL.'/financeiro/pagar.php'); exit;
            } catch (Throwable $e) { $db->rollBack(); $erros[]='Erro: '.$e->getMessage(); }
        }
    }
}

$fornecedores=$db->query("SELECT id,nome_exibicao nome FROM fornecedores WHERE ativo=1 ORDER BY nome_exibicao")->fetchAll();
$formas      =$db->query("SELECT id,nome FROM formas_pagamento WHERE ativo=1 ORDER BY nome")->fetchAll();

// Categorias sugeridas (frequentes + padrão)
$catsSugeridas=['FORNECEDORES','FOLHA DE PAGAMENTO','IMPOSTOS E TAXAS','ALUGUEL','UTILIDADES','MARKETING','MANUTENÇÃO','OUTROS'];

require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- ════════ PAGE HEADER ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
    <div class="page-header">
        <div>
            <div class="page-title">Nova Conta a Pagar</div>
            <div class="page-subtitle">Cadastre uma despesa única ou parcelada</div>
        </div>
        <div class="page-actions">
            <a href="<?= BASE_URL ?>/financeiro/pagar.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Voltar</a>
        </div>
    </div>
</div>

<?php foreach ($erros as $e): ?><div class="alert alert-danger"><i class="fa-solid fa-triangle-exclamation"></i> <?= h($e) ?></div><?php endforeach; ?>

<div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start">
    <div class="card">
        <div class="card-header"><div class="card-title"><i class="fa-solid fa-money-bill-wave" style="color:var(--danger)"></i> Dados da Despesa</div></div>
        <div class="card-body">
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= h($auth->getTokenCSRF()) ?>">

                <div class="form-group">
                    <label class="form-label">Descrição <span style="color:var(--danger)">*</span></label>
                    <input type="text" name="descricao" class="form-control" required
                           placeholder="Ex: NOTA FISCAL PICHAU #12345" value="<?= h($_POST['descricao']??'') ?>">
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                    <div class="form-group">
                        <label class="form-label">Fornecedor</label>
                        <select name="fornecedor_id" class="form-control">
                            <option value="">— Sem fornecedor —</option>
                            <?php foreach ($fornecedores as $f): ?>
                            <option value="<?= $f['id'] ?>" <?= ($_POST['fornecedor_id']??'')==$f['id']?'selected':'' ?>><?= h($f['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Categoria</label>
                        <input type="text" name="categoria" class="form-control" list="listCats"
                               placeholder="Ex: ALUGUEL" value="<?= h($_POST['categoria']??'') ?>">
                        <datalist id="listCats">
                            <?php foreach ($catsSugeridas as $cat): ?><option value="<?= $cat ?>"></option><?php endforeach; ?>
                        </datalist>
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                    <div class="form-group">
                        <label class="form-label">Forma de Pagamento</label>
                        <select name="forma_pagamento_id" class="form-control">
                            <option value="">— Sem forma —</option>
                            <?php foreach ($formas as $f): ?>
                            <option value="<?= $f['id'] ?>"><?= h($f['nome']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Nota Fiscal</label>
                        <input type="text" name="nota_fiscal" class="form-control" placeholder="Ex: NF-001234"
                               value="<?= h($_POST['nota_fiscal']??'') ?>">
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px">
                    <div class="form-group">
                        <label class="form-label">Valor Total <span style="color:var(--danger)">*</span></label>
                        <div style="position:relative">
                            <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:13px;font-weight:600">R$</span>
                            <input type="text" name="valor_total" id="valorTotal" class="form-control" required
                                   style="padding-left:34px;font-family:'JetBrains Mono',monospace" placeholder="0,00" autocomplete="off">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Desconto</label>
                        <div style="position:relative">
                            <span style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:13px;font-weight:600">R$</span>
                            <input type="text" name="desconto" class="form-control money-input"
                                   style="padding-left:34px;font-family:'JetBrains Mono',monospace" placeholder="0,00">
                        </div>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Parcelas</label>
                        <input type="number" name="num_parcelas" id="numParcelas" class="form-control" min="1" max="120" value="1">
                    </div>
                </div>

                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                    <div class="form-group"><label class="form-label">Data de Emissão</label>
                        <input type="date" name="data_emissao" class="form-control" value="<?= date('Y-m-d') ?>">
                    </div>
                    <div class="form-group"><label class="form-label">1º Vencimento <span style="color:var(--danger)">*</span></label>
                        <input type="date" name="data_vencimento" id="dataVenc" class="form-control" required value="<?= date('Y-m-d') ?>">
                    </div>
                </div>

                <div class="form-group"><label class="form-label">Observações</label>
                    <textarea name="observacoes" class="form-control" rows="2" placeholder="Informações adicionais..."></textarea>
                </div>

                <div style="display:flex;gap:10px;margin-top:8px">
                    <button type="submit" class="btn btn-danger"><i class="fa-solid fa-floppy-disk"></i> Salvar</button>
                    <a href="<?= BASE_URL ?>/financeiro/pagar.php" class="btn btn-outline">Cancelar</a>
                </div>
            </form>
        </div>
    </div>

    <!-- PREVIEW -->
    <div class="card" id="previewCard" style="display:none;position:sticky;top:80px">
        <div class="card-header"><div class="card-title"><i class="fa-solid fa-calendar-days"></i> Parcelas</div></div>
        <div style="max-height:400px;overflow-y:auto">
            <table><thead><tr><th>#</th><th>Vencimento</th><th>Valor</th></tr></thead>
            <tbody id="tbPreview"></tbody></table>
        </div>
        <div class="card-footer" id="previewTxt" style="font-size:12px;color:var(--text-muted)"></div>
    </div>
</div>

<?php $scriptsExtras='
<script>
function fmt(v){return "R$ "+v.toLocaleString("pt-BR",{minimumFractionDigits:2});}
function simular(){
    const val=parseFloat(document.getElementById("valorTotal").value.replace(/\./g,"").replace(",","."))||0;
    const n=parseInt(document.getElementById("numParcelas").value)||1;
    const d=document.getElementById("dataVenc").value;
    if(val<=0||!d){document.getElementById("previewCard").style.display="none";return;}
    const p=Math.round(val/n*100)/100,r=Math.round((val-p*(n-1))*100)/100;
    let html="";
    for(let i=1;i<=n;i++){const dt=new Date(d);dt.setMonth(dt.getMonth()+(i-1));const v=i===n?r:p;html+=`<tr><td><span style="background:var(--body-bg);padding:2px 8px;border-radius:4px;font-size:11px;font-weight:700;color:var(--text-muted)">${i}/${n}</span></td><td style="font-size:13px">${dt.toLocaleDateString("pt-BR")}</td><td style="font-family:JetBrains Mono,monospace;font-weight:700;color:var(--danger)">${fmt(v)}</td></tr>`;}
    document.getElementById("tbPreview").innerHTML=html;
    document.getElementById("previewTxt").textContent=`Total: ${fmt(val)} em ${n}× de ${fmt(p)}`;
    document.getElementById("previewCard").style.display="";
}
document.querySelectorAll(".money-input,#valorTotal").forEach(el=>{el.addEventListener("input",function(){let v=this.value.replace(/\D/g,"");v=(parseInt(v||"0")/100).toFixed(2);this.value=v.replace(".",",").replace(/\B(?=(\d{3})+(?!\d))/g,".");if(this.id==="valorTotal")simular();});});
["numParcelas","dataVenc"].forEach(id=>document.getElementById(id).addEventListener("change",simular));
</script>'; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
