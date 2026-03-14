<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$editando = basename($_SERVER['PHP_SELF'])==='editar.php';
$auth->exigirPermissao('usuarios',$editando?'editar':'criar');
$paginaAtual  = 'usuarios';
$tituloPagina = $editando?'Editar Usuário':'Novo Usuário';
$db = getDB(); $erros=[];

$u=['id'=>'','nome'=>'','login'=>'','email'=>'','perfil_id'=>'','ativo'=>1];

if($editando){
    $id=(int)input('id','GET',0);
    $stmt=$db->prepare("SELECT id,nome,login,email,perfil_id,ativo FROM usuarios WHERE id=?");$stmt->execute([$id]);
    $dados=$stmt->fetch();
    if(!$dados){$auth->setFlash('erro','Usuário não encontrado.');redirecionar('/usuarios/index.php');}
    $u=array_merge($u,$dados);
}

$perfis=$db->query("SELECT id, nome FROM perfis_acesso ORDER BY nome")->fetchAll();

if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!$auth->validarCSRF($_POST['csrf_token']??'')){$erros[]='Token inválido.';}else{
        $nome   = trim(input('nome'));
        $login  = trim(input('login'));
        $email  = trim(input('email'));
        $perfil = (int)input('perfil_id');
        $senha  = input('senha');
        $conf   = input('confirmar_senha');
        $ativo  = (int)(bool)input('ativo');

        if(empty($nome))  $erros[]='Nome obrigatório.';
        if(empty($login)) $erros[]='Login obrigatório.';
        if(!$editando && empty($senha)) $erros[]='Senha obrigatória.';
        if($senha && $senha!==$conf) $erros[]='Senhas não conferem.';
        if($senha && strlen($senha)<6) $erros[]='Senha deve ter ao menos 6 caracteres.';

        // Verifica login duplicado
        $check=$db->prepare("SELECT id FROM usuarios WHERE login=? AND id!=?");
        $check->execute([$login,$u['id']??0]);
        if($check->fetch()) $erros[]='Este login já está em uso.';

        if(empty($erros)){
            if($editando){
                $sql="UPDATE usuarios SET nome=?,login=?,email=?,perfil_id=?,ativo=?";
                $params=[$nome,$login,$email,$perfil,$ativo];
                if($senha){$sql.=",senha=?";$params[]=password_hash($senha,PASSWORD_BCRYPT);}
                $sql.=" WHERE id=?";$params[]=$u['id'];
                $db->prepare($sql)->execute($params);
            }else{
                $db->prepare("INSERT INTO usuarios (nome,login,email,senha,perfil_id,ativo) VALUES (?,?,?,?,?,?)")
                   ->execute([$nome,$login,$email,password_hash($senha,PASSWORD_BCRYPT),$perfil,$ativo]);
            }
            $auth->setFlash('sucesso',$editando?'Usuário atualizado!':'Usuário criado com sucesso!');
            redirecionar('/usuarios/index.php');
        }
        $u=array_merge($u,['nome'=>$nome,'login'=>$login,'email'=>$email,'perfil_id'=>$perfil,'ativo'=>$ativo]);
    }
}
require_once dirname(__DIR__).'/includes/header.php';
?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
<div class="page-header">
    <div><div class="page-title"><i class="fa-solid fa-user-plus" style="color:var(--primary);font-size:18px"></i> <?=h($tituloPagina)?></div></div>
    <div class="page-actions"><a href="<?=BASE_URL?>/usuarios/index.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Voltar</a></div>
</div>
</div>
<?php if($erros):?><div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:14px 18px;margin-bottom:20px"><?php foreach($erros as $e):?><div style="color:#DC2626;font-size:13px;font-weight:500"><i class="fa-solid fa-circle-xmark"></i> <?=h($e)?></div><?php endforeach;?></div><?php endif;?>

<form method="POST">
<?=csrfField()?>
<div style="display:grid;grid-template-columns:1fr 300px;gap:20px">
<div style="display:flex;flex-direction:column;gap:20px">

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-id-card" style="color:var(--primary)"></i> Dados do Usuário</div>
<div style="padding:22px;display:flex;flex-direction:column;gap:16px">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
        <div class="form-group" style="margin:0"><label class="form-label">Nome Completo *</label><input type="text" name="nome" class="form-control" value="<?=h($u['nome'])?>" autofocus></div>
        <div class="form-group" style="margin:0"><label class="form-label">E-mail</label><input type="email" name="email" class="form-control" value="<?=h($u['email'])?>"></div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
        <div class="form-group" style="margin:0"><label class="form-label">Login / Usuário *</label><input type="text" name="login" class="form-control" value="<?=h($u['login'])?>" placeholder="Sem espaços" autocomplete="off"></div>
        <div class="form-group" style="margin:0"><label class="form-label">Perfil de Acesso</label>
            <select name="perfil_id" class="form-control">
                <option value="">— Selecione —</option>
                <?php foreach($perfis as $pf):?><option value="<?=$pf['id']?>" <?=$u['perfil_id']==$pf['id']?'selected':''?>><?=h($pf['nome'])?></option><?php endforeach;?>
            </select>
        </div>
    </div>
</div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-lock" style="color:var(--primary)"></i> <?=$editando?'Alterar Senha (deixe em branco para manter)':'Senha'?></div>
<div style="padding:22px;display:grid;grid-template-columns:1fr 1fr;gap:16px">
    <div class="form-group" style="margin:0">
        <label class="form-label">Senha <?=$editando?'(opcional)':'*'?></label>
        <div style="position:relative">
            <input type="password" name="senha" id="campoSenha" class="form-control" style="padding-right:44px" autocomplete="new-password" <?=$editando?'':'required'?>>
            <button type="button" onclick="toggleSenha('campoSenha',this)" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--text-muted);font-size:13px"><i class="fa-solid fa-eye"></i></button>
        </div>
    </div>
    <div class="form-group" style="margin:0">
        <label class="form-label">Confirmar Senha</label>
        <div style="position:relative">
            <input type="password" name="confirmar_senha" id="campoConf" class="form-control" style="padding-right:44px">
            <button type="button" onclick="toggleSenha('campoConf',this)" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--text-muted);font-size:13px"><i class="fa-solid fa-eye"></i></button>
        </div>
    </div>
</div>
</div>

</div>

<div style="display:flex;flex-direction:column;gap:16px">
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-shield" style="color:var(--primary)"></i> Status</div>
<div style="padding:16px 20px">
    <label style="display:flex;align-items:center;gap:10px;padding:12px;border:1.5px solid var(--border);border-radius:10px;cursor:pointer">
        <input type="checkbox" name="ativo" value="1" <?=$u['ativo']?'checked':''?> style="accent-color:var(--primary);width:16px;height:16px">
        <div><div style="font-size:13px;font-weight:600">Usuário ativo</div><div style="font-size:11px;color:var(--text-muted)">Pode fazer login no sistema</div></div>
    </label>
    <?php if($editando && $u['id']==$auth->getId()):?>
    <div style="margin-top:12px;padding:10px 12px;background:rgba(245,158,11,.08);border-radius:10px;font-size:12px;color:var(--warning);font-weight:600"><i class="fa-solid fa-triangle-exclamation"></i> Este é o seu próprio usuário</div>
    <?php endif;?>
</div>
</div>
<button type="submit" class="btn btn-primary" style="justify-content:center"><i class="fa-solid fa-floppy-disk"></i> <?=$editando?'Salvar Alterações':'Criar Usuário'?></button>
<a href="<?=BASE_URL?>/usuarios/index.php" class="btn btn-outline" style="justify-content:center"><i class="fa-solid fa-xmark"></i> Cancelar</a>
</div>
</div>
</form>
<?php $scriptsExtras='<script>function toggleSenha(id,btn){const el=document.getElementById(id);el.type=el.type==="password"?"text":"password";btn.querySelector("i").className="fa-solid fa-eye"+(el.type==="text"?"-slash":"");}</script>';
require_once dirname(__DIR__).'/includes/footer.php';?>
