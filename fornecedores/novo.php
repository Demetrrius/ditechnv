<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$editando = basename($_SERVER['PHP_SELF'])==='editar.php';
$auth->exigirPermissao('fornecedores',$editando?'editar':'criar');
$paginaAtual  = 'fornecedores';
$tituloPagina = $editando?'Editar Fornecedor':'Novo Fornecedor';
$db           = getDB();
$erros        = [];

$f = ['id'=>'','tipo'=>'PJ','nome'=>'','razao_social'=>'','nome_fantasia'=>'','cnpj'=>'','cpf'=>'','ie'=>'','rg'=>'','contato_responsavel'=>'','telefone'=>'','celular'=>'','email'=>'','site'=>'','cep'=>'','logradouro'=>'','numero'=>'','complemento'=>'','bairro'=>'','cidade'=>'','estado'=>'','observacoes'=>'','ativo'=>1];

if ($editando) {
    $id = (int)input('id','GET',0);
    $stmt = $db->prepare("SELECT * FROM fornecedores WHERE id=?");
    $stmt->execute([$id]);
    $dados = $stmt->fetch();
    if (!$dados) { $auth->setFlash('erro','Fornecedor não encontrado.'); redirecionar('/fornecedores/index.php'); }
    $f = array_merge($f,$dados);
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!$auth->validarCSRF($_POST['csrf_token']??'')) { $erros[]='Token inválido.'; } else {
        $f = array_merge($f,[
            'tipo'               => input('tipo'),
            'nome'               => input('nome'),
            'razao_social'       => input('razao_social'),
            'nome_fantasia'      => input('nome_fantasia'),
            'cnpj'               => preg_replace('/\D/','',input('cnpj')),
            'cpf'                => preg_replace('/\D/','',input('cpf')),
            'ie'                 => input('ie'),
            'rg'                 => input('rg'),
            'contato_responsavel'=> input('contato_responsavel'),
            'telefone'           => input('telefone'),
            'celular'            => input('celular'),
            'email'              => input('email'),
            'site'               => input('site'),
            'cep'                => preg_replace('/\D/','',input('cep')),
            'logradouro'         => input('logradouro'),
            'numero'             => input('numero'),
            'complemento'        => input('complemento'),
            'bairro'             => input('bairro'),
            'cidade'             => input('cidade'),
            'estado'             => input('estado'),
            'observacoes'        => input('observacoes'),
            'ativo'              => (int)(bool)input('ativo'),
        ]);

        if ($f['tipo']==='PJ' && empty($f['razao_social'])) $erros[]='Razão social obrigatória.';
        if ($f['tipo']==='PF' && empty($f['nome']))          $erros[]='Nome obrigatório.';

        if (empty($erros)) {
            $cols = ['tipo','nome','razao_social','nome_fantasia','cnpj','cpf','ie','rg','contato_responsavel','telefone','celular','email','site','cep','logradouro','numero','complemento','bairro','cidade','estado','observacoes','ativo'];
            if ($editando) {
                $set  = implode(',',array_map(fn($c)=>"$c=:$c",$cols));
                $bind = array_combine(array_map(fn($c)=>":$c",$cols),array_map(fn($c)=>$f[$c]??null,$cols));
                $bind[':id']=$f['id'];
                $db->prepare("UPDATE fornecedores SET $set WHERE id=:id")->execute($bind);
                $auth->setFlash('sucesso','Fornecedor atualizado!');
            } else {
                $cs = implode(',',$cols); $bs = implode(',',array_map(fn($c)=>":$c",$cols));
                $bind = array_combine(array_map(fn($c)=>":$c",$cols),array_map(fn($c)=>$f[$c]??null,$cols));
                $db->prepare("INSERT INTO fornecedores ($cs) VALUES ($bs)")->execute($bind);
                $auth->setFlash('sucesso','Fornecedor cadastrado!');
            }
            redirecionar('/fornecedores/index.php');
        }
    }
}
require_once dirname(__DIR__).'/includes/header.php';
?>
<!-- ════════ PAGE HEADER ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">

<div class="page-header">
    <div><div class="page-title"><i class="fa-solid <?=$editando?'fa-pen':'fa-plus'?>" style="color:var(--primary);font-size:18px"></i> <?=$tituloPagina?></div></div>
    <div class="page-actions"><a href="<?=BASE_URL?>/fornecedores/index.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Voltar</a></div>
</div>
</div>

<?php if($erros): ?><div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:14px 18px;margin-bottom:20px"><?php foreach($erros as $e): ?><div style="color:#DC2626;font-size:13px;font-weight:500"><i class="fa-solid fa-circle-xmark"></i> <?=h($e)?></div><?php endforeach; ?></div><?php endif; ?>

<form method="POST">
<?=csrfField()?>

<!-- Tipo -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden;margin-bottom:20px">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-building" style="color:var(--primary)"></i> Tipo de Fornecedor</div>
    <div style="padding:22px;display:flex;gap:16px">
        <?php foreach(['PJ'=>['fa-building','Pessoa Jurídica'],'PF'=>['fa-user','Pessoa Física']] as $v=>[$ico,$lbl]): ?>
        <label style="display:flex;align-items:center;gap:10px;padding:14px 20px;border:2px solid <?=$f['tipo']===$v?'var(--primary)':'var(--border)'?>;border-radius:12px;cursor:pointer;flex:1;transition:all .2s" class="tipo-label" id="lblT_<?=$v?>">
            <input type="radio" name="tipo" value="<?=$v?>" <?=$f['tipo']===$v?'checked':''?> style="display:none" onchange="trocarTipo('<?=$v?>')">
            <i class="fa-solid <?=$ico?>" style="font-size:20px;color:<?=$f['tipo']===$v?'var(--primary)':'var(--text-muted)'?>"></i>
            <div><div style="font-size:13px;font-weight:700;color:<?=$f['tipo']===$v?'var(--primary)':'var(--text-main)'?>"><?=$lbl?></div></div>
        </label>
        <?php endforeach; ?>
    </div>
</div>

<!-- Dados PJ -->
<div id="dadosPJ" style="display:<?=$f['tipo']==='PJ'?'block':'none'?>">
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden;margin-bottom:20px">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-id-card" style="color:var(--primary)"></i> Dados Empresariais</div>
    <div style="padding:22px;display:flex;flex-direction:column;gap:16px">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div class="form-group" style="margin:0"><label class="form-label">Razão Social *</label><input type="text" name="razao_social" class="form-control" value="<?=h($f['razao_social'])?>"></div>
            <div class="form-group" style="margin:0"><label class="form-label">Nome Fantasia</label><input type="text" name="nome_fantasia" class="form-control" value="<?=h($f['nome_fantasia'])?>"></div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px">
            <div class="form-group" style="margin:0"><label class="form-label">CNPJ</label><input type="text" name="cnpj" class="form-control" id="campoCNPJ" value="<?=h($f['cnpj']?preg_replace('/(\d{2})(\d{3})(\d{3})(\d{4})(\d{2})/','$1.$2.$3/$4-$5',$f['cnpj']):'')?>" placeholder="00.000.000/0000-00" maxlength="18"></div>
            <div class="form-group" style="margin:0"><label class="form-label">Inscrição Estadual</label><input type="text" name="ie" class="form-control" value="<?=h($f['ie'])?>"></div>
            <div class="form-group" style="margin:0"><label class="form-label">Responsável</label><input type="text" name="contato_responsavel" class="form-control" value="<?=h($f['contato_responsavel'])?>"></div>
        </div>
    </div>
</div>
</div>

<!-- Dados PF -->
<div id="dadosPF" style="display:<?=$f['tipo']==='PF'?'block':'none'?>">
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden;margin-bottom:20px">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-id-card" style="color:var(--primary)"></i> Dados Pessoais</div>
    <div style="padding:22px;display:flex;flex-direction:column;gap:16px">
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px">
            <div class="form-group" style="margin:0"><label class="form-label">Nome Completo *</label><input type="text" name="nome" class="form-control" value="<?=h($f['nome'])?>"></div>
            <div class="form-group" style="margin:0"><label class="form-label">CPF</label><input type="text" name="cpf" class="form-control" id="campoCPF" value="<?=h($f['cpf']?preg_replace('/(\d{3})(\d{3})(\d{3})(\d{2})/','$1.$2.$3-$4',$f['cpf']):'')?>" placeholder="000.000.000-00" maxlength="14"></div>
            <div class="form-group" style="margin:0"><label class="form-label">RG</label><input type="text" name="rg" class="form-control" value="<?=h($f['rg'])?>"></div>
        </div>
    </div>
</div>
</div>

<!-- Contato -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden;margin-bottom:20px">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-phone" style="color:var(--primary)"></i> Contato</div>
    <div style="padding:22px;display:grid;grid-template-columns:repeat(4,1fr);gap:16px">
        <div class="form-group" style="margin:0"><label class="form-label">Telefone</label><input type="text" name="telefone" class="form-control" id="campoTel" value="<?=h($f['telefone'])?>" placeholder="(00) 0000-0000" maxlength="15"></div>
        <div class="form-group" style="margin:0"><label class="form-label">Celular / WhatsApp</label><input type="text" name="celular" class="form-control" id="campoCel" value="<?=h($f['celular'])?>" placeholder="(00) 00000-0000" maxlength="15"></div>
        <div class="form-group" style="margin:0"><label class="form-label">E-mail</label><input type="email" name="email" class="form-control" value="<?=h($f['email'])?>"></div>
        <div class="form-group" style="margin:0"><label class="form-label">Site</label><input type="text" name="site" class="form-control" value="<?=h($f['site'])?>" placeholder="www.exemplo.com.br"></div>
    </div>
</div>

<!-- Endereço -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden;margin-bottom:20px">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-location-dot" style="color:var(--primary)"></i> Endereço</div>
    <div style="padding:22px;display:flex;flex-direction:column;gap:16px">
        <div style="display:grid;grid-template-columns:140px 1fr 80px 1fr;gap:16px">
            <div class="form-group" style="margin:0"><label class="form-label">CEP</label><input type="text" name="cep" id="campoCEP" class="form-control" value="<?=h($f['cep']?preg_replace('/(\d{5})(\d{3})/','$1-$2',$f['cep']):'')?>" placeholder="00000-000" maxlength="9" onblur="buscarCEP(this.value)"></div>
            <div class="form-group" style="margin:0"><label class="form-label">Logradouro</label><input type="text" name="logradouro" id="campoLog" class="form-control" value="<?=h($f['logradouro'])?>"></div>
            <div class="form-group" style="margin:0"><label class="form-label">Número</label><input type="text" name="numero" class="form-control" value="<?=h($f['numero'])?>"></div>
            <div class="form-group" style="margin:0"><label class="form-label">Complemento</label><input type="text" name="complemento" class="form-control" value="<?=h($f['complemento'])?>"></div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 80px;gap:16px">
            <div class="form-group" style="margin:0"><label class="form-label">Bairro</label><input type="text" name="bairro" id="campoBairro" class="form-control" value="<?=h($f['bairro'])?>"></div>
            <div class="form-group" style="margin:0"><label class="form-label">Cidade</label><input type="text" name="cidade" id="campoCidade" class="form-control" value="<?=h($f['cidade'])?>"></div>
            <div class="form-group" style="margin:0"><label class="form-label">UF</label>
                <select name="estado" id="campoUF" class="form-control">
                    <option value="">UF</option>
                    <?php foreach(['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'] as $uf): ?>
                    <option value="<?=$uf?>" <?=$f['estado']===$uf?'selected':''?>><?=$uf?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- Obs + status -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden;margin-bottom:24px">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-note-sticky" style="color:var(--primary)"></i> Observações</div>
    <div style="padding:22px;display:grid;grid-template-columns:1fr auto;gap:16px;align-items:start">
        <div class="form-group" style="margin:0"><textarea name="observacoes" class="form-control" rows="3" placeholder="Condições de pagamento, prazo, produtos fornecidos..."><?=h($f['observacoes'])?></textarea></div>
        <label style="display:flex;align-items:center;gap:10px;padding:12px 16px;border:1.5px solid var(--border);border-radius:10px;cursor:pointer;margin-top:24px">
            <input type="checkbox" name="ativo" value="1" <?=$f['ativo']?'checked':''?> style="accent-color:var(--primary);width:16px;height:16px">
            <span style="font-size:13px;font-weight:600">Fornecedor ativo</span>
        </label>
    </div>
</div>

<div style="display:flex;gap:12px;justify-content:flex-end">
    <a href="<?=BASE_URL?>/fornecedores/index.php" class="btn btn-outline"><i class="fa-solid fa-xmark"></i> Cancelar</a>
    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> <?=$editando?'Salvar Alterações':'Cadastrar Fornecedor'?></button>
</div>
</form>

<?php $scriptsExtras='<script>
function trocarTipo(t){
    document.getElementById("dadosPJ").style.display=t==="PJ"?"block":"none";
    document.getElementById("dadosPF").style.display=t==="PF"?"block":"none";
    document.querySelectorAll(".tipo-label").forEach(lb=>{
        const inp=lb.querySelector("input");const a=inp.value===t;
        lb.style.borderColor=a?"var(--primary)":"var(--border)";
        lb.querySelector("i").style.color=a?"var(--primary)":"var(--text-muted)";
        lb.querySelector("div>div").style.color=a?"var(--primary)":"var(--text-main)";
    });
}
// Máscaras
function mask(el,pattern){el.addEventListener("input",function(){let v=this.value.replace(/\D/g,"");let r="",i=0;for(let c of pattern){if(i>=v.length)break;r+=(/\d/.test(c)?v[i++]:c);}this.value=r;});}
mask(document.getElementById("campoCNPJ"),"00.000.000/0000-00");
mask(document.getElementById("campoCPF"),"000.000.000-00");
mask(document.getElementById("campoCEP"),"00000-000");
mask(document.getElementById("campoTel"),"(00) 0000-0000");
mask(document.getElementById("campoCel"),"(00) 00000-0000");
async function buscarCEP(cep){
    cep=cep.replace(/\D/g,"");if(cep.length!==8)return;
    const r=await fetch(BASE_URL+"/ajax/busca_cep.php?cep="+cep);
    const d=await r.json();if(d.erro)return;
    document.getElementById("campoLog").value=d.logradouro||"";
    document.getElementById("campoBairro").value=d.bairro||"";
    document.getElementById("campoCidade").value=d.cidade||"";
    document.getElementById("campoUF").value=d.estado||"";
}
</script>';
require_once dirname(__DIR__).'/includes/footer.php'; ?>