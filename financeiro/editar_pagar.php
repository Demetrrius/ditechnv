<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('financeiro','editar');
$paginaAtual  = 'pagar';
$tituloPagina = 'Editar Conta a Pagar';
$db           = getDB();
$erros        = [];
$id           = (int)input('id','GET',0);

$stmt = $db->prepare("SELECT * FROM contas_pagar WHERE id=?");
$stmt->execute([$id]);
$conta = $stmt->fetch();
if (!$conta) { $auth->setFlash('erro','Conta não encontrada.'); redirecionar('/financeiro/pagar.php'); }

$fornecedores = $db->query("SELECT id, COALESCE(nome,razao_social) AS nome FROM fornecedores WHERE ativo=1 ORDER BY nome")->fetchAll();
$formas       = $db->query("SELECT id, nome FROM formas_pagamento WHERE ativo=1 ORDER BY nome")->fetchAll();
$categorias   = ['Aluguel','Energia','Internet','Telefone','Salário','Impostos','Peças/Estoque','Manutenção','Marketing','Material de escritório','Software/Licenças','Serviços terceiros','Outros'];

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!$auth->validarCSRF($_POST['csrf_token']??'')) { $erros[]='Token inválido.'; } else {
        $descricao    = input('descricao');
        $valor        = valorParaFloat(input('valor','POST','0'));
        $dataVenc     = dataParaBanco(input('data_vencimento'));
        $status       = input('status');
        $categoria    = input('categoria');
        $notaFiscal   = input('nota_fiscal');
        $obs          = input('observacoes');
        $fornecedorId = (int)input('fornecedor_id')||null;
        $formaId      = (int)input('forma_pagamento_id')||null;

        if (empty($descricao)) $erros[]='Descrição obrigatória.';
        if ($valor<=0)         $erros[]='Valor inválido.';

        if (empty($erros)) {
            $db->prepare("UPDATE contas_pagar SET fornecedor_id=?,descricao=?,categoria=?,valor=?,data_vencimento=?,status=?,forma_pagamento_id=?,nota_fiscal=?,observacoes=? WHERE id=?")
               ->execute([$fornecedorId,$descricao,$categoria,$valor,$dataVenc,$status,$formaId,$notaFiscal,$obs,$id]);
            $auth->setFlash('sucesso','Conta atualizada!');
            redirecionar('/financeiro/pagar.php');
        }
    }
}
require_once dirname(__DIR__).'/includes/header.php';
?>
<!-- ════════ PAGE HEADER ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
    <div class="page-header">
        <div><div class="page-title"><i class="fa-solid fa-pen" style="color:var(--primary);font-size:18px"></i> Editar Conta a Pagar</div></div>
        <div class="page-actions"><a href="<?=BASE_URL?>/financeiro/pagar.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Voltar</a></div>
    </div>
    </div>
</div>
<?php if($erros): ?><div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:14px 18px;margin-bottom:20px"><?php foreach($erros as $e): ?><div style="color:#DC2626;font-size:13px;font-weight:500"><i class="fa-solid fa-circle-xmark"></i> <?=h($e)?></div><?php endforeach; ?></div><?php endif; ?>
<form method="POST">
<?=csrfField()?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden;margin-bottom:20px">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-file-invoice" style="color:var(--primary)"></i> Dados da Despesa</div>
    <div style="padding:22px;display:flex;flex-direction:column;gap:16px">
        <div class="form-group" style="margin:0"><label class="form-label">Descrição *</label><input type="text" name="descricao" class="form-control" value="<?=h($conta['descricao'])?>"></div>
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px">
            <div class="form-group" style="margin:0"><label class="form-label">Valor *</label><input type="text" name="valor" id="campoValor" class="form-control" value="<?=number_format($conta['valor'],2,',','.')?>"></div>
            <div class="form-group" style="margin:0"><label class="form-label">Vencimento</label><input type="text" name="data_vencimento" id="dataVenc" class="form-control" value="<?=$conta['data_vencimento']?date('d/m/Y',strtotime($conta['data_vencimento'])):''?>" maxlength="10"></div>
            <div class="form-group" style="margin:0"><label class="form-label">Status</label><select name="status" class="form-control"><?php foreach(['aberta'=>'Aberta','parcial'=>'Parcial','paga'=>'Paga','cancelada'=>'Cancelada'] as $v=>$l): ?><option value="<?=$v?>" <?=$conta['status']===$v?'selected':''?>><?=$l?></option><?php endforeach; ?></select></div>
        </div>
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px">
            <div class="form-group" style="margin:0"><label class="form-label">Fornecedor</label><select name="fornecedor_id" class="form-control"><option value="">— Sem fornecedor —</option><?php foreach($fornecedores as $fo): ?><option value="<?=$fo['id']?>" <?=$conta['fornecedor_id']==$fo['id']?'selected':''?>><?=h($fo['nome'])?></option><?php endforeach; ?></select></div>
            <div class="form-group" style="margin:0"><label class="form-label">Categoria</label><select name="categoria" class="form-control"><option value="">— Selecione —</option><?php foreach($categorias as $cat): ?><option value="<?=$cat?>" <?=$conta['categoria']===$cat?'selected':''?>><?=$cat?></option><?php endforeach; ?></select></div>
            <div class="form-group" style="margin:0"><label class="form-label">Forma de Pagamento</label><select name="forma_pagamento_id" class="form-control"><option value="">— Selecione —</option><?php foreach($formas as $fp): ?><option value="<?=$fp['id']?>" <?=$conta['forma_pagamento_id']==$fp['id']?'selected':''?>><?=h($fp['nome'])?></option><?php endforeach; ?></select></div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div class="form-group" style="margin:0"><label class="form-label">Nota Fiscal / Ref.</label><input type="text" name="nota_fiscal" class="form-control" value="<?=h($conta['nota_fiscal']??'')?>"></div>
            <div class="form-group" style="margin:0"><label class="form-label">Observações</label><textarea name="observacoes" class="form-control" rows="2"><?=h($conta['observacoes'])?></textarea></div>
        </div>
    </div>
</div>
<div style="display:flex;gap:12px;justify-content:flex-end">
    <a href="<?=BASE_URL?>/financeiro/pagar.php" class="btn btn-outline"><i class="fa-solid fa-xmark"></i> Cancelar</a>
    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Salvar</button>
</div>
</form>
<?php $scriptsExtras='<script>
document.getElementById("campoValor").addEventListener("input",function(){let v=this.value.replace(/\D/g,"");v=(parseFloat(v||0)/100).toFixed(2).replace(".",",");this.value=v;});
document.getElementById("dataVenc").addEventListener("input",function(){let v=this.value.replace(/\D/g,"").slice(0,8);if(v.length>4)v=v.replace(/(\d{2})(\d{2})(\d{0,4})/,"$1/$2/$3");else if(v.length>2)v=v.replace(/(\d{2})(\d{0,2})/,"$1/$2");this.value=v;});
</script>';
require_once dirname(__DIR__).'/includes/footer.php'; ?>
