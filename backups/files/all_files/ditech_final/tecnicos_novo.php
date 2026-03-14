<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$editando = basename($_SERVER['PHP_SELF'])==='editar.php';
$auth->exigirPermissao('tecnicos',$editando?'editar':'criar');
$paginaAtual  = 'tecnicos';
$tituloPagina = $editando?'Editar Técnico':'Novo Técnico';
$db = getDB(); $erros = [];

$t=['id'=>'','nome'=>'','email'=>'','celular'=>'','telefone'=>'','especialidade'=>'','cpf'=>'','rg'=>'','data_nascimento'=>'','cep'=>'','logradouro'=>'','numero'=>'','complemento'=>'','bairro'=>'','cidade'=>'','estado'=>'','observacoes'=>'','comissao_percentual'=>'0','ativo'=>1];

if ($editando) {
    $id=(int)input('id','GET',0);
    $stmt=$db->prepare("SELECT * FROM tecnicos WHERE id=?"); $stmt->execute([$id]);
    $dados=$stmt->fetch();
    if(!$dados){$auth->setFlash('erro','Técnico não encontrado.');redirecionar('/tecnicos/index.php');}
    $t=array_merge($t,$dados);
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if(!$auth->validarCSRF($_POST['csrf_token']??'')){$erros[]='Token inválido.';}else{
        $t=array_merge($t,['nome'=>input('nome'),'email'=>input('email'),'celular'=>input('celular'),'telefone'=>input('telefone'),'especialidade'=>input('especialidade'),'cpf'=>preg_replace('/\D/','',input('cpf')),'rg'=>input('rg'),'data_nascimento'=>dataParaBanco(input('data_nascimento'))?:null,'cep'=>preg_replace('/\D/','',input('cep')),'logradouro'=>input('logradouro'),'numero'=>input('numero'),'complemento'=>input('complemento'),'bairro'=>input('bairro'),'cidade'=>input('cidade'),'estado'=>input('estado'),'observacoes'=>input('observacoes'),'comissao_percentual'=>str_replace(',','.',input('comissao_percentual','POST','0')),'ativo'=>(int)(bool)input('ativo')]);
        if(empty($t['nome']))$erros[]='Nome obrigatório.';
        if(empty($erros)){
            $cols=['nome','email','celular','telefone','especialidade','cpf','rg','data_nascimento','cep','logradouro','numero','complemento','bairro','cidade','estado','observacoes','comissao_percentual','ativo'];
            if($editando){$set=implode(',',array_map(fn($c)=>"$c=:$c",$cols));$bind=array_combine(array_map(fn($c)=>":$c",$cols),array_map(fn($c)=>$t[$c]??null,$cols));$bind[':id']=$t['id'];$db->prepare("UPDATE tecnicos SET $set WHERE id=:id")->execute($bind);}
            else{$cs=implode(',',$cols);$bs=implode(',',array_map(fn($c)=>":$c",$cols));$bind=array_combine(array_map(fn($c)=>":$c",$cols),array_map(fn($c)=>$t[$c]??null,$cols));$db->prepare("INSERT INTO tecnicos ($cs) VALUES ($bs)")->execute($bind);}
            $auth->setFlash('sucesso',$editando?'Técnico atualizado!':'Técnico cadastrado!');
            redirecionar('/tecnicos/index.php');
        }
    }
}
require_once dirname(__DIR__).'/includes/header.php';
?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
<div class="page-header">
    <div><div class="page-title"><i class="fa-solid fa-user-gear" style="color:var(--primary);font-size:18px"></i> <?=h($tituloPagina)?></div></div>
    <div class="page-actions"><a href="<?=BASE_URL?>/tecnicos/index.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Voltar</a></div>
</div>
</div>
<?php if($erros):?><div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:14px 18px;margin-bottom:20px"><?php foreach($erros as $e):?><div style="color:#DC2626;font-size:13px;font-weight:500"><i class="fa-solid fa-circle-xmark"></i> <?=h($e)?></div><?php endforeach;?></div><?php endif;?>
<form method="POST">
<?=csrfField()?>
<div style="display:grid;grid-template-columns:1fr 300px;gap:20px">
<div style="display:flex;flex-direction:column;gap:20px">

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-id-card" style="color:var(--primary)"></i> Dados Pessoais</div>
<div style="padding:22px;display:flex;flex-direction:column;gap:16px">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
        <div class="form-group" style="margin:0"><label class="form-label">Nome Completo *</label><input type="text" name="nome" class="form-control" value="<?=h($t['nome'])?>" autofocus></div>
        <div class="form-group" style="margin:0"><label class="form-label">Especialidade</label><input type="text" name="especialidade" class="form-control" value="<?=h($t['especialidade'])?>" placeholder="Ex: Redes, Hardware, Impressoras..."></div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px">
        <div class="form-group" style="margin:0"><label class="form-label">CPF</label><input type="text" name="cpf" id="campoCPF" class="form-control" value="<?=h($t['cpf']?preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/','$1.$2.$3-$4',$t['cpf']):'')?>" placeholder="000.000.000-00" maxlength="14"></div>
        <div class="form-group" style="margin:0"><label class="form-label">RG</label><input type="text" name="rg" class="form-control" value="<?=h($t['rg'])?>"></div>
        <div class="form-group" style="margin:0"><label class="form-label">Data Nascimento</label><input type="text" name="data_nascimento" id="dataNasc" class="form-control" value="<?=h($t['data_nascimento']?date('d/m/Y',strtotime($t['data_nascimento'])):'')?>" placeholder="dd/mm/aaaa" maxlength="10"></div>
    </div>
</div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-phone" style="color:var(--primary)"></i> Contato</div>
<div style="padding:22px;display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px">
    <div class="form-group" style="margin:0"><label class="form-label">E-mail</label><input type="email" name="email" class="form-control" value="<?=h($t['email'])?>"></div>
    <div class="form-group" style="margin:0"><label class="form-label">Celular</label><input type="text" name="celular" id="campoCel" class="form-control" value="<?=h($t['celular'])?>" placeholder="(00) 00000-0000" maxlength="15"></div>
    <div class="form-group" style="margin:0"><label class="form-label">Telefone</label><input type="text" name="telefone" id="campoTel" class="form-control" value="<?=h($t['telefone'])?>" placeholder="(00) 0000-0000" maxlength="15"></div>
</div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-location-dot" style="color:var(--primary)"></i> Endereço</div>
<div style="padding:22px;display:flex;flex-direction:column;gap:16px">
    <div style="display:grid;grid-template-columns:140px 1fr 80px 1fr;gap:16px">
        <div class="form-group" style="margin:0"><label class="form-label">CEP</label><input type="text" name="cep" id="campoCEP" class="form-control" value="<?=h($t['cep']?preg_replace('/(\d{5})(\d{3})/','$1-$2',$t['cep']):'')?>" placeholder="00000-000" maxlength="9" onblur="buscarCEP(this.value)"></div>
        <div class="form-group" style="margin:0"><label class="form-label">Logradouro</label><input type="text" name="logradouro" id="campoLog" class="form-control" value="<?=h($t['logradouro'])?>"></div>
        <div class="form-group" style="margin:0"><label class="form-label">Número</label><input type="text" name="numero" class="form-control" value="<?=h($t['numero'])?>"></div>
        <div class="form-group" style="margin:0"><label class="form-label">Complemento</label><input type="text" name="complemento" class="form-control" value="<?=h($t['complemento'])?>"></div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr 80px;gap:16px">
        <div class="form-group" style="margin:0"><label class="form-label">Bairro</label><input type="text" name="bairro" id="campoBairro" class="form-control" value="<?=h($t['bairro'])?>"></div>
        <div class="form-group" style="margin:0"><label class="form-label">Cidade</label><input type="text" name="cidade" id="campoCidade" class="form-control" value="<?=h($t['cidade'])?>"></div>
        <div class="form-group" style="margin:0"><label class="form-label">UF</label><select name="estado" id="campoUF" class="form-control"><option value="">UF</option><?php foreach(['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'] as $uf):?><option value="<?=$uf?>" <?=$t['estado']===$uf?'selected':''?>><?=$uf?></option><?php endforeach;?></select></div>
    </div>
</div>
</div>

</div>
<div style="display:flex;flex-direction:column;gap:16px">

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-sliders" style="color:var(--primary)"></i> Configurações</div>
<div style="padding:16px 20px;display:flex;flex-direction:column;gap:14px">
    <div class="form-group" style="margin:0"><label class="form-label">Comissão (%)</label><input type="text" name="comissao_percentual" class="form-control" value="<?=h(number_format((float)$t['comissao_percentual'],1,',','.'))?>" placeholder="0,0"><div style="font-size:11px;color:var(--text-muted);margin-top:4px">% sobre OS finalizadas</div></div>
    <label style="display:flex;align-items:center;gap:10px;padding:12px;border:1.5px solid var(--border);border-radius:10px;cursor:pointer"><input type="checkbox" name="ativo" value="1" <?=$t['ativo']?'checked':''?> style="accent-color:var(--primary);width:16px;height:16px"><span style="font-size:13px;font-weight:600">Técnico ativo</span></label>
</div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-note-sticky" style="color:var(--primary)"></i> Observações</div>
<div style="padding:16px 20px"><textarea name="observacoes" class="form-control" rows="4" placeholder="Habilidades, certificações..."><?=h($t['observacoes'])?></textarea></div>
</div>

<button type="submit" class="btn btn-primary" style="justify-content:center"><i class="fa-solid fa-floppy-disk"></i> <?=$editando?'Salvar':'Cadastrar'?></button>
<a href="<?=BASE_URL?>/tecnicos/index.php" class="btn btn-outline" style="justify-content:center"><i class="fa-solid fa-xmark"></i> Cancelar</a>

</div>
</div>
</form>
<?php $scriptsExtras='<script>
function mask(el,p){el.addEventListener("input",function(){let v=this.value.replace(/\D/g,""),r="",i=0;for(let c of p){if(i>=v.length)break;r+=(/\d/.test(c)?v[i++]:c);}this.value=r;});}
mask(document.getElementById("campoCPF"),"000.000.000-00");
mask(document.getElementById("campoCEP"),"00000-000");
mask(document.getElementById("campoCel"),"(00) 00000-0000");
mask(document.getElementById("campoTel"),"(00) 0000-0000");
document.getElementById("dataNasc").addEventListener("input",function(){let v=this.value.replace(/\D/g,"").slice(0,8);if(v.length>4)v=v.replace(/(\d{2})(\d{2})(\d{0,4})/,"$1/$2/$3");else if(v.length>2)v=v.replace(/(\d{2})(\d{0,2})/,"$1/$2");this.value=v;});
async function buscarCEP(cep){cep=cep.replace(/\D/g,"");if(cep.length!==8)return;const r=await fetch(BASE_URL+"/ajax/busca_cep.php?cep="+cep);const d=await r.json();if(d.erro)return;document.getElementById("campoLog").value=d.logradouro||"";document.getElementById("campoBairro").value=d.bairro||"";document.getElementById("campoCidade").value=d.cidade||"";document.getElementById("campoUF").value=d.estado||"";}
</script>';
require_once dirname(__DIR__).'/includes/footer.php';?>
