<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('financeiro','criar');
$paginaAtual  = 'pagar';
$tituloPagina = 'Nova Conta a Pagar';
$db           = getDB();
$erros        = [];

$fornecedores = $db->query("SELECT id, nome_exibicao AS nome FROM fornecedores WHERE ativo=1 ORDER BY nome")->fetchAll();
$formas       = $db->query("SELECT id, nome FROM formas_pagamento WHERE ativo=1 ORDER BY nome")->fetchAll();
$categorias   = ['Aluguel','Energia','Internet','Telefone','Salário','Comissões','Impostos','Fornecedores','Peças/Estoque','Manutenção','Marketing','Material de escritório','Software/Licenças','Serviços terceiros','Outros'];

$f = ['fornecedor_id'=>'','descricao'=>'','categoria'=>'','valor'=>'','data_vencimento'=>'','parcelas'=>1,'forma_pagamento_id'=>'','nota_fiscal'=>'','observacoes'=>''];

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!$auth->validarCSRF($_POST['csrf_token']??'')) { $erros[]='Token inválido.'; } else {
        $f = [
            'fornecedor_id'     => (int)input('fornecedor_id')||null,
            'descricao'         => input('descricao'),
            'categoria'         => input('categoria'),
            'valor'             => valorParaFloat(input('valor','POST','0')),
            'data_vencimento'   => dataParaBanco(input('data_vencimento')),
            'parcelas'          => max(1,(int)input('parcelas','POST',1)),
            'forma_pagamento_id'=> (int)input('forma_pagamento_id')||null,
            'nota_fiscal'       => input('nota_fiscal'),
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
                    $db->prepare("INSERT INTO contas_pagar (fornecedor_id,descricao,categoria,valor,data_vencimento,forma_pagamento_id,parcela,nota_fiscal,observacoes,usuario_id) VALUES (?,?,?,?,?,?,?,?,?,?)")
                       ->execute([$f['fornecedor_id'],$f['descricao'],$f['categoria'],$valorParcela,$dataVenc->format('Y-m-d'),$f['forma_pagamento_id'],$numParcela,$f['nota_fiscal'],$f['observacoes'],$auth->getId()]);
                }
                $db->commit();
                $auth->setFlash('sucesso','Conta'.($f['parcelas']>1?'s ('.$f['parcelas'].' parcelas)':'').' criada'.($f['parcelas']>1?'s':'').' com sucesso!');
                redirecionar('/financeiro/pagar.php');
            } catch(Exception $e) { $db->rollBack(); $erros[]='Erro: '.$e->getMessage(); }
        }
    }
}
require_once dirname(__DIR__).'/includes/header.php';
?>

<!-- ════════ PAGE HEADER ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
    <div class="page-header">
        <div><div class="page-title"><i class="fa-solid fa-plus" style="color:var(--primary);font-size:18px"></i> Nova Conta a Pagar</div></div>
        <div class="page-actions"><a href="<?=BASE_URL?>/financeiro/pagar.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Voltar</a></div>
    </div>
    </div>
</div>

<?php if($erros): ?><div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:14px 18px;margin-bottom:20px"><?php foreach($erros as $e): ?><div style="color:#DC2626;font-size:13px;font-weight:500;display:flex;align-items:center;gap:8px;margin-bottom:4px"><i class="fa-solid fa-circle-xmark"></i><?=h($e)?></div><?php endforeach; ?></div><?php endif; ?>

<form method="POST">
<?=csrfField()?>
<div style="display:grid;grid-template-columns:1fr 300px;gap:20px">
<div style="display:flex;flex-direction:column;gap:20px">

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-file-invoice" style="color:var(--primary)"></i> Dados da Despesa</div>
    <div style="padding:22px;display:flex;flex-direction:column;gap:16px">
        <div class="form-group" style="margin:0">
            <label class="form-label">Descrição *</label>
            <input type="text" name="descricao" class="form-control" value="<?=h($f['descricao'])?>" placeholder="Ex: Aluguel março, Nota fiscal 1234, Salário técnico...">
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div class="form-group" style="margin:0">
                <label class="form-label">Fornecedor</label>
                <select name="fornecedor_id" class="form-control">
                    <option value="">— Sem fornecedor —</option>
                    <?php foreach($fornecedores as $fi): ?><option value="<?=$fi['id']?>" <?=$f['fornecedor_id']==$fi['id']?'selected':''?>><?=h($fi['nome'])?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Categoria</label>
                <select name="categoria" class="form-control">
                    <option value="">— Selecione —</option>
                    <?php foreach($categorias as $cat): ?><option value="<?=$cat?>" <?=$f['categoria']===$cat?'selected':''?>><?=$cat?></option><?php endforeach; ?>
                </select>
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div class="form-group" style="margin:0">
                <label class="form-label">Forma de Pagamento</label>
                <select name="forma_pagamento_id" class="form-control">
                    <option value="">— Selecione —</option>
                    <?php foreach($formas as $fp): ?><option value="<?=$fp['id']?>" <?=$f['forma_pagamento_id']==$fp['id']?'selected':''?>><?=h($fp['nome'])?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Nota Fiscal / Ref.</label>
                <input type="text" name="nota_fiscal" class="form-control" value="<?=h($f['nota_fiscal'])?>" placeholder="NF-e, boleto...">
            </div>
        </div>
        <div class="form-group" style="margin:0">
            <label class="form-label">Observações</label>
            <textarea name="observacoes" class="form-control" rows="3" placeholder="Informações adicionais..."><?=h($f['observacoes'])?></textarea>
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
    <button type="submit" class="btn btn-primary" style="justify-content:center"><i class="fa-solid fa-floppy-disk"></i> Salvar Despesa</button>
    <a href="<?=BASE_URL?>/financeiro/pagar.php" class="btn btn-outline" style="justify-content:center"><i class="fa-solid fa-xmark"></i> Cancelar</a>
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
