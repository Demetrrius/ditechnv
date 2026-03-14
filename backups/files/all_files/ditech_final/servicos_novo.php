<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$editando = basename($_SERVER['PHP_SELF'])==='editar.php';
$auth->exigirPermissao('servicos',$editando?'editar':'criar');
$paginaAtual  = 'servicos';
$tituloPagina = $editando?'Editar Serviço':'Novo Serviço';
$db = getDB(); $erros=[];

$s=['id'=>'','nome'=>'','descricao'=>'','categoria'=>'','preco'=>'','duracao_estimada'=>'','garantia_dias'=>'0','observacoes'=>'','ativo'=>1];

if($editando){
    $id=(int)input('id','GET',0);
    $stmt=$db->prepare("SELECT * FROM servicos WHERE id=?");$stmt->execute([$id]);
    $dados=$stmt->fetch();
    if(!$dados){$auth->setFlash('erro','Serviço não encontrado.');redirecionar('/servicos/index.php');}
    $s=array_merge($s,$dados);
}

if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!$auth->validarCSRF($_POST['csrf_token']??'')){$erros[]='Token inválido.';}else{
        $s=array_merge($s,['nome'=>input('nome'),'descricao'=>input('descricao'),'categoria'=>input('categoria'),'preco'=>valorParaFloat(input('preco','POST','0')),'duracao_estimada'=>(int)input('duracao_estimada','POST',0)?:null,'garantia_dias'=>(int)input('garantia_dias','POST',0),'observacoes'=>input('observacoes'),'ativo'=>(int)(bool)input('ativo')]);
        if(empty($s['nome']))$erros[]='Nome obrigatório.';
        if($s['preco']<0)$erros[]='Preço inválido.';
        if(empty($erros)){
            $cols=['nome','descricao','categoria','preco','duracao_estimada','garantia_dias','observacoes','ativo'];
            if($editando){$set=implode(',',array_map(fn($c)=>"$c=:$c",$cols));$bind=array_combine(array_map(fn($c)=>":$c",$cols),array_map(fn($c)=>$s[$c]??null,$cols));$bind[':id']=$s['id'];$db->prepare("UPDATE servicos SET $set WHERE id=:id")->execute($bind);}
            else{$cs=implode(',',$cols);$bs=implode(',',array_map(fn($c)=>":$c",$cols));$bind=array_combine(array_map(fn($c)=>":$c",$cols),array_map(fn($c)=>$s[$c]??null,$cols));$db->prepare("INSERT INTO servicos ($cs) VALUES ($bs)")->execute($bind);}
            $auth->setFlash('sucesso',$editando?'Serviço atualizado!':'Serviço cadastrado!');
            redirecionar('/servicos/index.php');
        }
    }
}

$categorias=['Formatação e Sistema','Hardware e Peças','Redes e Conectividade','Impressoras','Backup e Recuperação','Suporte Remoto','Instalação e Configuração','Treinamento','Visita Técnica','Outros'];
require_once dirname(__DIR__).'/includes/header.php';
?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
<div class="page-header">
    <div><div class="page-title"><i class="fa-solid fa-wrench" style="color:var(--primary);font-size:18px"></i> <?=h($tituloPagina)?></div></div>
    <div class="page-actions"><a href="<?=BASE_URL?>/servicos/index.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Voltar</a></div>
</div>
</div>
<?php if($erros):?><div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:14px 18px;margin-bottom:20px"><?php foreach($erros as $e):?><div style="color:#DC2626;font-size:13px;font-weight:500"><i class="fa-solid fa-circle-xmark"></i> <?=h($e)?></div><?php endforeach;?></div><?php endif;?>

<form method="POST">
<?=csrfField()?>
<div style="display:grid;grid-template-columns:1fr 280px;gap:20px">
<div style="display:flex;flex-direction:column;gap:20px">

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-wrench" style="color:var(--primary)"></i> Dados do Serviço</div>
<div style="padding:22px;display:flex;flex-direction:column;gap:16px">
    <div class="form-group" style="margin:0"><label class="form-label">Nome do Serviço *</label><input type="text" name="nome" class="form-control" value="<?=h($s['nome'])?>" autofocus placeholder="Ex: Formatação e instalação Windows 11"></div>
    <div class="form-group" style="margin:0"><label class="form-label">Descrição</label><textarea name="descricao" class="form-control" rows="3" placeholder="Descreva o que inclui este serviço..."><?=h($s['descricao'])?></textarea></div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
        <div class="form-group" style="margin:0"><label class="form-label">Categoria</label>
            <select name="categoria" class="form-control">
                <option value="">— Selecione —</option>
                <?php foreach($categorias as $cat):?><option value="<?=$cat?>" <?=$s['categoria']===$cat?'selected':''?>><?=$cat?></option><?php endforeach;?>
            </select>
        </div>
        <div class="form-group" style="margin:0"><label class="form-label">Observações internas</label><input type="text" name="observacoes" class="form-control" value="<?=h($s['observacoes'])?>" placeholder="Notas para uso interno"></div>
    </div>
</div>
</div>

</div>

<div style="display:flex;flex-direction:column;gap:16px">
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-tag" style="color:var(--primary)"></i> Preço e Tempo</div>
<div style="padding:16px 20px;display:flex;flex-direction:column;gap:14px">
    <div class="form-group" style="margin:0"><label class="form-label">Preço (R$) *</label><input type="text" name="preco" id="campoPreco" class="form-control" value="<?=h($s['preco']?number_format($s['preco'],2,',','.'):'')?>" placeholder="0,00"></div>
    <div class="form-group" style="margin:0"><label class="form-label">Duração estimada (min)</label><input type="number" name="duracao_estimada" class="form-control" value="<?=h($s['duracao_estimada']??'')?>" min="1" placeholder="Ex: 60"></div>
    <div class="form-group" style="margin:0"><label class="form-label">Garantia (dias)</label>
        <select name="garantia_dias" class="form-control">
            <?php foreach([0=>'Sem garantia',30=>'30 dias',60=>'60 dias',90=>'90 dias',180=>'180 dias',365=>'1 ano'] as $v=>$l):?>
            <option value="<?=$v?>" <?=$s['garantia_dias']==$v?'selected':''?>><?=$l?></option>
            <?php endforeach;?>
        </select>
    </div>
    <label style="display:flex;align-items:center;gap:10px;padding:12px;border:1.5px solid var(--border);border-radius:10px;cursor:pointer">
        <input type="checkbox" name="ativo" value="1" <?=$s['ativo']?'checked':''?> style="accent-color:var(--primary);width:16px;height:16px">
        <span style="font-size:13px;font-weight:600">Serviço ativo</span>
    </label>
</div>
</div>

<button type="submit" class="btn btn-primary" style="justify-content:center"><i class="fa-solid fa-floppy-disk"></i> <?=$editando?'Salvar':'Cadastrar'?></button>
<a href="<?=BASE_URL?>/servicos/index.php" class="btn btn-outline" style="justify-content:center"><i class="fa-solid fa-xmark"></i> Cancelar</a>
</div>
</div>
</form>
<?php $scriptsExtras='<script>document.getElementById("campoPreco").addEventListener("input",function(){let v=this.value.replace(/\D/g,"");v=(parseFloat(v||0)/100).toFixed(2).replace(".",",");this.value=v;});</script>';
require_once dirname(__DIR__).'/includes/footer.php';?>
