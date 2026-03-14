<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('financeiro','criar');
$paginaAtual  = 'receber';
$tituloPagina = 'Nova Conta a Receber';
$db           = getDB();
$erros        = [];

$clientes = $db->query("SELECT id, COALESCE(nome,razao_social) AS nome FROM clientes WHERE ativo=1 ORDER BY nome")->fetchAll();
$formas   = $db->query("SELECT id, nome FROM formas_pagamento WHERE ativo=1 ORDER BY nome")->fetchAll();

$f = ['cliente_id'=>'','descricao'=>'','valor'=>'','data_vencimento'=>'','parcelas'=>1,'forma_pagamento_id'=>'','os_id'=>'','observacoes'=>''];

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!$auth->validarCSRF($_POST['csrf_token']??'')) { $erros[]='Token inválido.'; } else {
        $f = [
            'cliente_id'        => (int)input('cliente_id')||null,
            'descricao'         => input('descricao'),
            'valor'             => valorParaFloat(input('valor','POST','0')),
            'data_vencimento'   => dataParaBanco(input('data_vencimento')),
            'parcelas'          => max(1,(int)input('parcelas','POST',1)),
            'forma_pagamento_id'=> (int)input('forma_pagamento_id')||null,
            'os_id'             => (int)input('os_id')||null,
            'observacoes'       => input('observacoes'),
        ];
        if (empty($f['descricao'])) $erros[]='Descrição obrigatória.';
        if ($f['valor']<=0)         $erros[]='Valor deve ser maior que zero.';
        if (empty($f['data_vencimento'])) $erros[]='Data de vencimento obrigatória.';

        if (empty($erros)) {
            $db->beginTransaction();
            try {
                $valorParcela = $f['valor'] / $f['parcelas'];
                $dataBase     = new DateTime($f['data_vencimento']);
                for ($i=0; $i<$f['parcelas']; $i++) {
                    $dataVenc = clone $dataBase;
                    if ($i>0) $dataVenc->modify("+{$i} month");
                    $numParcela = $f['parcelas']>1 ? ($i+1).'/'.$f['parcelas'] : null;
                    $db->prepare("INSERT INTO contas_receber (cliente_id,os_id,descricao,valor,data_vencimento,forma_pagamento_id,parcela,observacoes,usuario_id) VALUES (?,?,?,?,?,?,?,?,?)")
                       ->execute([$f['cliente_id'],$f['os_id'],$f['descricao'],$valorParcela,$dataVenc->format('Y-m-d'),$f['forma_pagamento_id'],$numParcela,$f['observacoes'],$auth->getId()]);
                }
                $db->commit();
                $auth->setFlash('sucesso','Conta'.(($f['parcelas']>1)?'s ('.$f['parcelas'].' parcelas)':'').' criada'.(($f['parcelas']>1)?'s':'').' com sucesso!');
                redirecionar('/financeiro/receber.php');
            } catch(Exception $e) { $db->rollBack(); $erros[]='Erro: '.$e->getMessage(); }
        }
    }
}
require_once dirname(__DIR__).'/includes/header.php';
?>

<!-- ════════ PAGE HEADER ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
    <div class="page-header">
        <div><div class="page-title"><i class="fa-solid fa-plus" style="color:var(--primary);font-size:18px"></i> Nova Conta a Receber</div></div>
        <div class="page-actions"><a href="<?=BASE_URL?>/financeiro/receber.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Voltar</a></div>
    </div>
    </div>
<div>

<?php if($erros): ?><div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:14px 18px;margin-bottom:20px"><?php foreach($erros as $e): ?><div style="color:#DC2626;font-size:13px;font-weight:500;display:flex;align-items:center;gap:8px;margin-bottom:4px"><i class="fa-solid fa-circle-xmark"></i><?=h($e)?></div><?php endforeach; ?></div><?php endif; ?>

<form method="POST">
<?=csrfField()?>
<div style="display:grid;grid-template-columns:1fr 300px;gap:20px">
<div style="display:flex;flex-direction:column;gap:20px">

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-file-invoice-dollar" style="color:var(--primary)"></i> Dados da Conta</div>
    <div style="padding:22px;display:flex;flex-direction:column;gap:16px">
        <div class="form-group" style="margin:0">
            <label class="form-label">Descrição *</label>
            <input type="text" name="descricao" class="form-control" value="<?=h($f['descricao'])?>" placeholder="Ex: Pagamento OS-2025-00012, Mensalidade contrato...">
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div class="form-group" style="margin:0">
                <label class="form-label">Cliente</label>
                <select name="cliente_id" class="form-control">
                    <option value="">— Sem cliente —</option>
                    <?php foreach($clientes as $cl): ?><option value="<?=$cl['id']?>" <?=$f['cliente_id']==$cl['id']?'selected':''?>><?=h($cl['nome'])?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Forma de Pagamento</label>
                <select name="forma_pagamento_id" class="form-control">
                    <option value="">— Selecione —</option>
                    <?php foreach($formas as $fp): ?><option value="<?=$fp['id']?>" <?=$f['forma_pagamento_id']==$fp['id']?'selected':''?>><?=h($fp['nome'])?></option><?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="form-group" style="margin:0">
            <label class="form-label">Observações</label>
            <textarea name="observacoes" class="form-control" rows="3" placeholder="Referência NF, observações..."><?=h($f['observacoes'])?></textarea>
        </div>
    </div>
</div>

</div>
<div style="display:flex;flex-direction:column;gap:20px">

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-calculator" style="color:var(--primary)"></i> Valores</div>
    <div style="padding:18px 20px;display:flex;flex-direction:column;gap:14px">
        <div class="form-group" style="margin:0">
            <label class="form-label">Valor Total *</label>
            <input type="text" name="valor" id="campoValor" class="form-control" value="<?=h($f['valor']?number_format($f['valor'],2,',','.'):'')?>" placeholder="0,00">
        </div>
        <div class="form-group" style="margin:0">
            <label class="form-label">Vencimento *</label>
            <input type="text" name="data_vencimento" id="dataVenc" class="form-control" value="<?=h($f['data_vencimento']?date('d/m/Y',strtotime($f['data_vencimento'])):'')?>" placeholder="dd/mm/aaaa" maxlength="10">
        </div>
        <div class="form-group" style="margin:0">
            <label class="form-label">Número de Parcelas</label>
            <select name="parcelas" class="form-control" id="selectParcelas" onchange="atualizarParcelas()">
                <?php for($i=1;$i<=12;$i++): ?><option value="<?=$i?>" <?=$f['parcelas']==$i?'selected':''?>><?=$i?> parcela<?=$i>1?'s':''?></option><?php endfor; ?>
            </select>
        </div>
        <div id="infoParcelas" style="display:none;background:rgba(0,102,255,.06);border-radius:10px;padding:12px;font-size:13px;color:var(--primary);font-weight:600;text-align:center"></div>
    </div>
</div>

<div style="display:flex;flex-direction:column;gap:10px">
    <button type="submit" class="btn btn-primary" style="justify-content:center"><i class="fa-solid fa-floppy-disk"></i> Salvar Conta</button>
    <a href="<?=BASE_URL?>/financeiro/receber.php" class="btn btn-outline" style="justify-content:center"><i class="fa-solid fa-xmark"></i> Cancelar</a>
</div>

</div>
</div>
</form>

<?php $scriptsExtras='<script>
document.getElementById("campoValor").addEventListener("input",function(){let v=this.value.replace(/\D/g,"");v=(parseFloat(v||0)/100).toFixed(2).replace(".",",");this.value=v;atualizarParcelas();});
document.getElementById("dataVenc").addEventListener("input",function(){let v=this.value.replace(/\D/g,"").slice(0,8);if(v.length>4)v=v.replace(/(\d{2})(\d{2})(\d{0,4})/,"$1/$2/$3");else if(v.length>2)v=v.replace(/(\d{2})(\d{0,2})/,"$1/$2");this.value=v;});
function atualizarParcelas(){const v=parseFloat(document.getElementById("campoValor").value.replace(",",".")||0);const p=parseInt(document.getElementById("selectParcelas").value);const el=document.getElementById("infoParcelas");if(p>1&&v>0){el.style.display="block";el.textContent=p+"x de R$ "+(v/p).toFixed(2).replace(".",",");}else{el.style.display="none";}}
</script>';
require_once dirname(__DIR__).'/includes/footer.php'; ?>
