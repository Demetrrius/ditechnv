<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$editando = basename($_SERVER['PHP_SELF'])==='editar.php';
$auth->exigirPermissao('contratos',$editando?'editar':'criar');
$paginaAtual  = 'contratos';
$tituloPagina = $editando?'Editar Contrato':'Novo Contrato';
$db = getDB(); $erros=[];

$c=['id'=>'','numero'=>'','titulo'=>'','objeto'=>'','cliente_id'=>'','status'=>'ativo','tipo'=>'mensal','data_inicio'=>'','data_fim'=>'','valor_mensal'=>'','desconto'=>'','valor_total'=>'','descricao'=>'','condicoes'=>'','observacoes'=>''];

if($editando){
    $id=(int)input('id','GET',0);
    $stmt=$db->prepare("SELECT * FROM contratos WHERE id=?");$stmt->execute([$id]);
    $dados=$stmt->fetch();
    if(!$dados){$auth->setFlash('erro','Contrato não encontrado.');redirecionar('/contratos/index.php');}
    $c=array_merge($c,$dados);
}

$clientes=$db->query("SELECT id, COALESCE(nome,razao_social) AS nome FROM clientes WHERE ativo=1 ORDER BY nome")->fetchAll();
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!$auth->validarCSRF($_POST['csrf_token']??'')){$erros[]='Token inválido.';}else{
        
        $tituloDigitado = input('titulo'); // Captura o que foi digitado no único campo

        $c=array_merge($c,[
            'titulo'        => $tituloDigitado,
            'objeto'        => $tituloDigitado, // DUPLICA: O banco recebe o título no campo objeto
            'cliente_id'    => (int)input('cliente_id') ?: null,
            'status'        => input('status'),
            'tipo'          => input('tipo'),
            'data_inicio'   => dataParaBanco(input('data_inicio'))?:null,
            'data_fim'      => dataParaBanco(input('data_fim'))?:null,
            'valor_mensal'  => valorParaFloat(input('valor_mensal', 'POST', '0')) ?: 0,
            'desconto'      => valorParaFloat(input('desconto', 'POST', '0')) ?: 0,
            'valor_total'   => valorParaFloat(input('valor_total', 'POST', '0')) ?: 0,
            'descricao'     => input('descricao'),            
            'condicoes'     => input('condicoes'),
            'observacoes'   => input('observacoes')
        ]);

        if(empty($c['titulo']))$erros[]='Título / Objeto obrigatório.';
        if(empty($c['data_inicio']))$erros[]='Data de início obrigatória.';
        
        if(empty($erros)){
            // Removido a duplicidade de 'objeto' que estava aqui
            $cols = ['titulo', 'objeto', 'cliente_id', 'status', 'tipo', 'data_inicio', 'data_fim', 'valor_mensal', 'desconto', 'valor_total', 'descricao', 'condicoes', 'observacoes'];
            if($editando){
                $set=implode(',',array_map(fn($col)=>"$col=:$col",$cols));
                $bind=array_combine(array_map(fn($col)=>":$col",$cols),array_map(fn($col)=>$c[$col]??null,$cols));
                $bind[':id']=$c['id'];
                $db->prepare("UPDATE contratos SET $set WHERE id=:id")->execute($bind);
            }
            else{
                $num=gerarNumero('contrato');
                $cs=implode(',',$cols).',numero,usuario_id';
                $bs=implode(',',array_map(fn($col)=>":$col",$cols)).',:numero,:uid';
                $bind=array_combine(array_map(fn($col)=>":$col",$cols),array_map(fn($col)=>$c[$col]??null,$cols));
                $bind[':numero']=$num;
                $bind[':uid']=$auth->getId();
                $db->prepare("INSERT INTO contratos ($cs) VALUES ($bs)")->execute($bind);
            }
            $auth->setFlash('sucesso',$editando?'Contrato atualizado!':'Contrato criado!');
            redirecionar('/contratos/index.php');
        }
    }
}

require_once dirname(__DIR__).'/includes/header.php';
?>


<div class="page-header">
    <div><div class="page-title"><i class="fa-solid fa-file-contract" style="color:var(--primary);font-size:18px"></i> <?=h($tituloPagina)?></div></div>
    <div class="page-actions"><a href="<?=BASE_URL?>/contratos/index.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Voltar</a></div>
</div>
</div>
<?php if($erros):?><div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:14px 18px;margin-bottom:20px"><?php foreach($erros as $e):?><div style="color:#DC2626;font-size:13px;font-weight:500"><i class="fa-solid fa-circle-xmark"></i> <?=h($e)?></div><?php endforeach;?></div><?php endif;?>

<form method="POST">
<?=csrfField()?>
<div style="display:grid;grid-template-columns:1fr 300px;gap:20px">
<div style="display:flex;flex-direction:column;gap:20px">

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-file-contract" style="color:var(--primary)"></i> Dados do Contrato</div>
<div style="padding:22px;display:flex;flex-direction:column;gap:16px">
    
    <div class="form-group" style="margin:0"><label class="form-label">Título / Objeto *</label><input type="text" name="titulo" class="form-control" value="<?=h($c['titulo'])?>" autofocus placeholder="Ex: Contrato de Manutenção Preventiva Mensal"></div>
    
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
        <div class="form-group" style="margin:0"><label class="form-label">Cliente</label><select name="cliente_id" class="form-control"><option value="">— Sem cliente —</option><?php foreach($clientes as $cl):?><option value="<?=$cl['id']?>" <?=$c['cliente_id']==$cl['id']?'selected':''?>><?=h($cl['nome'])?></option><?php endforeach;?></select></div>
        <div class="form-group" style="margin:0"><label class="form-label">Tipo de Contrato</label>
            <select name="tipo" class="form-control">
                <?php foreach(['mensal'=>'Mensalidade','anual'=>'Anual','avulso'=>'Avulso','personalizado'=>'Personalizado'] as $v=>$l):?><option value="<?=$v?>" <?=$c['tipo']===$v?'selected':''?>><?=$l?></option><?php endforeach;?>
            </select>
        </div>
    </div>
    <div class="form-group" style="margin:0"><label class="form-label">Descrição dos Serviços</label><textarea name="descricao" class="form-control" rows="4" placeholder="Descreva os serviços cobertos pelo contrato..."><?=h($c['descricao'])?></textarea></div>
    <div class="form-group" style="margin:0"><label class="form-label">Condições / Cláusulas</label><textarea name="condicoes" class="form-control" rows="4" placeholder="Condições de pagamento, SLA, penalidades..."><?=h($c['condicoes'])?></textarea></div>
    <div class="form-group" style="margin:0"><label class="form-label">Observações internas</label><textarea name="observacoes" class="form-control" rows="2"><?=h($c['observacoes'])?></textarea></div>
</div>
</div>

</div>
<div style="display:flex;flex-direction:column;gap:16px">

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-calendar" style="color:var(--primary)"></i> Vigência</div>
<div style="padding:16px 20px;display:flex;flex-direction:column;gap:14px">
    <div class="form-group" style="margin:0"><label class="form-label">Início *</label><input type="text" name="data_inicio" id="dataIni" class="form-control" value="<?=h($c['data_inicio']?date('d/m/Y',strtotime($c['data_inicio'])):'')?>" placeholder="dd/mm/aaaa" maxlength="10"></div>
    <div class="form-group" style="margin:0"><label class="form-label">Término</label><input type="text" name="data_fim" id="dataFim" class="form-control" value="<?=h($c['data_fim']?date('d/m/Y',strtotime($c['data_fim'])):'')?>" placeholder="dd/mm/aaaa" maxlength="10"></div>
    <div class="form-group" style="margin:0"><label class="form-label">Status</label><select name="status" class="form-control"><option value="ativo" <?=$c['status']==='ativo'?'selected':''?>>Ativo</option><option value="inativo" <?=$c['status']==='inativo'?'selected':''?>>Inativo</option><option value="suspenso" <?=$c['status']==='suspenso'?'selected':''?>>Suspenso</option><option value="encerrado" <?=$c['status']==='encerrado'?'selected':''?>>Encerrado</option></select></div>
</div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-calculator" style="color:var(--primary)"></i> Valores</div>
<div style="padding:16px 20px;display:flex;flex-direction:column;gap:14px">
    <div class="form-group" style="margin:0"><label class="form-label">Valor Mensal (R$)</label><input type="text" name="valor_mensal" id="campoMensal" class="form-control" value="<?=h($c['valor_mensal']?number_format($c['valor_mensal'],2,',','.'):'')?>" placeholder="0,00">    </div>
    <div class="form-group" style="margin:0"><label class="form-label" style="color: #DC2626; font-weight: bold;">Desconto (R$)</label><input type="text" name="desconto" id="campoDesconto" class="form-control" value="<?=h($c['desconto']?number_format($c['desconto'],2,',','.'):'0,00')?>" placeholder="0,00" style="border: 1px solid #FECACA; background: #FFF5F5;"></div>
    <div class="form-group" style="margin:0"><label class="form-label">Valor Total (R$)</label><input type="text" name="valor_total" id="campoTotal" class="form-control" value="<?=h($c['valor_total']?number_format($c['valor_total'],2,',','.'):'')?>" placeholder="0,00">    </div></div>
</div>
</div>

<button type="submit" class="btn btn-primary" style="justify-content:center"><i class="fa-solid fa-floppy-disk"></i> <?=$editando?'Salvar':'Criar Contrato'?></button>
<a href="<?=BASE_URL?>/contratos/index.php" class="btn btn-outline" style="justify-content:center"><i class="fa-solid fa-xmark"></i> Cancelar</a>
</div>
</div>
</form>


<?php $scriptsExtras='<script>
["campoMensal","campoTotal","campoDesconto"].forEach(id=>{document.getElementById(id).addEventListener("input",function(){let v=this.value.replace(/\D/g,"");v=(parseFloat(v||0)/100).toFixed(2).replace(".",",");this.value=v;});});
["dataIni","dataFim"].forEach(id=>{document.getElementById(id).addEventListener("input",function(){let v=this.value.replace(/\D/g,"").slice(0,8);if(v.length>4)v=v.replace(/(\d{2})(\d{2})(\d{0,4})/,"$1/$2/$3");else if(v.length>2)v=v.replace(/(\d{2})(\d{0,2})/,"$1/$2");this.value=v;});});
</script>';


require_once dirname(__DIR__).'/includes/footer.php';?>


<script>
document.addEventListener('input', function(e) {
    if (e.target.id === 'campoMensal' || e.target.id === 'campoDesconto') {
        const mensalInput = document.getElementById('campoMensal');
        const descontoInput = document.getElementById('campoDesconto');
        const totalInput = document.getElementById('campoTotal');

        const limparMoeda = (v) => parseFloat(v.replace(/\./g, '').replace(',', '.')) || 0;

        const vMensal = limparMoeda(mensalInput.value);
        const vDesconto = limparMoeda(descontoInput.value);
        const resultado = vMensal - vDesconto;

        totalInput.value = resultado.toLocaleString('pt-BR', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }
});
</script>