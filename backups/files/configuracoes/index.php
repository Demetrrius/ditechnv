<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('configuracoes','visualizar');
$paginaAtual  = 'configuracoes';
$tituloPagina = 'Configurações';
$db = getDB();
$erros=[];$sucesso='';

// Carrega configurações atuais
$rows=$db->query("SELECT chave,valor FROM configuracoes_sistema")->fetchAll();
$cfg=[];foreach($rows as $r)$cfg[$r['chave']]=$r['valor'];

if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!$auth->validarCSRF($_POST['csrf_token']??'')){$erros[]='Token inválido.';}else{
        $campos=['empresa_nome','empresa_cnpj','empresa_ie','empresa_telefone','empresa_celular','empresa_email','empresa_site','empresa_cep','empresa_logradouro','empresa_numero','empresa_complemento','empresa_bairro','empresa_cidade','empresa_estado','os_prefixo','os_proximo_numero','venda_prefixo','contrato_prefixo','smtp_host','smtp_porta','smtp_usuario','smtp_de_nome','moeda_simbolo','moeda_decimais','timezone'];
        $db->beginTransaction();
        try{
            foreach($campos as $chave){
                $val=input($chave);
                $db->prepare("INSERT INTO configuracoes_sistema (chave,valor) VALUES (?,?) ON DUPLICATE KEY UPDATE valor=?")->execute([$chave,$val,$val]);
            }
            // Senha SMTP só atualiza se preenchida
            if(input('smtp_senha')){
                $v=input('smtp_senha');
                $db->prepare("INSERT INTO configuracoes_sistema (chave,valor) VALUES ('smtp_senha',?) ON DUPLICATE KEY UPDATE valor=?")->execute([$v,$v]);
            }
            $db->commit();
            // Recarrega
            $rows=$db->query("SELECT chave,valor FROM configuracoes_sistema")->fetchAll();
            $cfg=[];foreach($rows as $r)$cfg[$r['chave']]=$r['valor'];
            $sucesso='Configurações salvas com sucesso!';
        }catch(Exception $e){$db->rollBack();$erros[]='Erro: '.$e->getMessage();}
    }
}

$aba=input('aba','GET','empresa');
require_once dirname(__DIR__).'/includes/header.php';
?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
<div class="page-header">
    <div><div class="page-title">Configurações do Sistema</div><div class="page-subtitle">Empresa, numerações, e-mail e preferências</div></div>
</div>
</div>

<?php if($erros):?><div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:14px 18px;margin-bottom:20px"><?php foreach($erros as $e):?><div style="color:#DC2626;font-size:13px;font-weight:500"><i class="fa-solid fa-circle-xmark"></i> <?=h($e)?></div><?php endforeach;?></div><?php endif;?>
<?php if($sucesso):?><div style="background:rgba(16,185,129,.1);border:1px solid rgba(16,185,129,.3);border-radius:12px;padding:14px 18px;margin-bottom:20px;color:var(--success);font-size:13px;font-weight:600"><i class="fa-solid fa-circle-check"></i> <?=h($sucesso)?></div><?php endif;?>

<!-- Abas -->
<div style="display:flex;gap:4px;margin-bottom:20px;background:var(--card-bg);border:1px solid var(--border);border-radius:14px;padding:6px;width:fit-content">
<?php foreach(['empresa'=>['fa-building','Empresa'],'numeracao'=>['fa-hashtag','Numeração'],'email'=>['fa-envelope','E-mail / SMTP'],'preferencias'=>['fa-sliders','Preferências']] as $id=>[$ico,$lbl]):?>
<a href="?aba=<?=$id?>" style="display:flex;align-items:center;gap:7px;padding:8px 16px;border-radius:10px;font-size:12px;font-weight:700;text-decoration:none;background:<?=$aba===$id?'var(--primary)':'transparent'?>;color:<?=$aba===$id?'white':'var(--text-muted)'?>;transition:all .2s">
    <i class="fa-solid <?=$ico?>"></i> <?=$lbl?>
</a>
<?php endforeach;?>
</div>

<form method="POST">
<?=csrfField()?>

<?php if($aba==='empresa'): ?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-building" style="color:var(--primary)"></i> Dados da Empresa</div>
<div style="padding:22px;display:flex;flex-direction:column;gap:16px">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
        <div class="form-group" style="margin:0"><label class="form-label">Nome da Empresa</label><input type="text" name="empresa_nome" class="form-control" value="<?=h($cfg['empresa_nome']??'')?>"></div>
        <div class="form-group" style="margin:0"><label class="form-label">CNPJ</label><input type="text" name="empresa_cnpj" class="form-control" value="<?=h($cfg['empresa_cnpj']??'')?>" placeholder="00.000.000/0000-00"></div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:16px">
        <div class="form-group" style="margin:0"><label class="form-label">Inscrição Estadual</label><input type="text" name="empresa_ie" class="form-control" value="<?=h($cfg['empresa_ie']??'')?>"></div>
        <div class="form-group" style="margin:0"><label class="form-label">Telefone</label><input type="text" name="empresa_telefone" class="form-control" value="<?=h($cfg['empresa_telefone']??'')?>"></div>
        <div class="form-group" style="margin:0"><label class="form-label">Celular / WhatsApp</label><input type="text" name="empresa_celular" class="form-control" value="<?=h($cfg['empresa_celular']??'')?>"></div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
        <div class="form-group" style="margin:0"><label class="form-label">E-mail</label><input type="email" name="empresa_email" class="form-control" value="<?=h($cfg['empresa_email']??'')?>"></div>
        <div class="form-group" style="margin:0"><label class="form-label">Site</label><input type="text" name="empresa_site" class="form-control" value="<?=h($cfg['empresa_site']??'')?>"></div>
    </div>
    <hr style="border:none;border-top:1px solid var(--border)">
    <div style="display:grid;grid-template-columns:140px 1fr 80px 1fr;gap:16px">
        <div class="form-group" style="margin:0"><label class="form-label">CEP</label><input type="text" name="empresa_cep" class="form-control" value="<?=h($cfg['empresa_cep']??'')?>" placeholder="00000-000"></div>
        <div class="form-group" style="margin:0"><label class="form-label">Logradouro</label><input type="text" name="empresa_logradouro" class="form-control" value="<?=h($cfg['empresa_logradouro']??'')?>"></div>
        <div class="form-group" style="margin:0"><label class="form-label">Número</label><input type="text" name="empresa_numero" class="form-control" value="<?=h($cfg['empresa_numero']??'')?>"></div>
        <div class="form-group" style="margin:0"><label class="form-label">Complemento</label><input type="text" name="empresa_complemento" class="form-control" value="<?=h($cfg['empresa_complemento']??'')?>"></div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr 80px;gap:16px">
        <div class="form-group" style="margin:0"><label class="form-label">Bairro</label><input type="text" name="empresa_bairro" class="form-control" value="<?=h($cfg['empresa_bairro']??'')?>"></div>
        <div class="form-group" style="margin:0"><label class="form-label">Cidade</label><input type="text" name="empresa_cidade" class="form-control" value="<?=h($cfg['empresa_cidade']??'')?>"></div>
        <div class="form-group" style="margin:0"><label class="form-label">UF</label><select name="empresa_estado" class="form-control"><option value="">UF</option><?php foreach(['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'] as $uf):?><option value="<?=$uf?>" <?=($cfg['empresa_estado']??'')===$uf?'selected':''?>><?=$uf?></option><?php endforeach;?></select></div>
    </div>
</div>
</div>

<?php elseif($aba==='numeracao'): ?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-hashtag" style="color:var(--primary)"></i> Numeração de Documentos</div>
<div style="padding:22px;display:flex;flex-direction:column;gap:16px">
    <div style="padding:14px;background:rgba(245,158,11,.08);border-radius:10px;font-size:12px;color:var(--warning);font-weight:600"><i class="fa-solid fa-triangle-exclamation"></i> Altere com cuidado — pode causar duplicidade de números.</div>
    <?php foreach([['os_prefixo','Prefixo OS','OS-'],['os_proximo_numero','Próxima OS Nº','1'],['venda_prefixo','Prefixo Venda','VDA-'],['contrato_prefixo','Prefixo Contrato','CTR-']] as [$chave,$lbl,$def]):?>
    <div style="display:grid;grid-template-columns:200px 1fr;gap:16px;align-items:center">
        <label class="form-label" style="margin:0"><?=$lbl?></label>
        <input type="text" name="<?=$chave?>" class="form-control" value="<?=h($cfg[$chave]??$def)?>" style="max-width:240px">
    </div>
    <?php endforeach;?>
    <div style="font-size:12px;color:var(--text-muted);padding:12px;background:var(--body-bg);border-radius:10px">
        <strong>Preview OS:</strong> <?=h($cfg['os_prefixo']??'OS-')?><?=str_pad($cfg['os_proximo_numero']??'1',6,'0',STR_PAD_LEFT)?>
    </div>
</div>
</div>

<?php elseif($aba==='email'): ?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-envelope" style="color:var(--primary)"></i> Configurações de E-mail (SMTP)</div>
<div style="padding:22px;display:flex;flex-direction:column;gap:16px">
    <div style="display:grid;grid-template-columns:1fr 120px;gap:16px">
        <div class="form-group" style="margin:0"><label class="form-label">Servidor SMTP</label><input type="text" name="smtp_host" class="form-control" value="<?=h($cfg['smtp_host']??'')?>" placeholder="smtp.gmail.com"></div>
        <div class="form-group" style="margin:0"><label class="form-label">Porta</label><input type="text" name="smtp_porta" class="form-control" value="<?=h($cfg['smtp_porta']??'587')?>" placeholder="587"></div>
    </div>
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
        <div class="form-group" style="margin:0"><label class="form-label">Usuário / E-mail</label><input type="text" name="smtp_usuario" class="form-control" value="<?=h($cfg['smtp_usuario']??'')?>"></div>
        <div class="form-group" style="margin:0"><label class="form-label">Senha (deixe vazio para manter)</label><input type="password" name="smtp_senha" class="form-control" autocomplete="new-password"></div>
    </div>
    <div class="form-group" style="margin:0"><label class="form-label">Nome do Remetente</label><input type="text" name="smtp_de_nome" class="form-control" value="<?=h($cfg['smtp_de_nome']??'')?>" placeholder="DiTech Suporte"></div>
</div>
</div>

<?php elseif($aba==='preferencias'): ?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-sliders" style="color:var(--primary)"></i> Preferências Gerais</div>
<div style="padding:22px;display:flex;flex-direction:column;gap:16px">
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
        <div class="form-group" style="margin:0"><label class="form-label">Símbolo da Moeda</label><input type="text" name="moeda_simbolo" class="form-control" value="<?=h($cfg['moeda_simbolo']??'R$')?>" placeholder="R$" maxlength="5"></div>
        <div class="form-group" style="margin:0"><label class="form-label">Casas Decimais</label><select name="moeda_decimais" class="form-control"><option value="2" <?=($cfg['moeda_decimais']??'2')==='2'?'selected':''?>>2 decimais</option><option value="0" <?=($cfg['moeda_decimais']??'2')==='0'?'selected':''?>>Sem decimais</option></select></div>
    </div>
    <div class="form-group" style="margin:0"><label class="form-label">Fuso Horário</label>
        <select name="timezone" class="form-control">
            <?php foreach(['America/Sao_Paulo'=>'America/Sao_Paulo (Brasília)','America/Manaus'=>'America/Manaus','America/Belem'=>'America/Belem','America/Fortaleza'=>'America/Fortaleza','America/Cuiaba'=>'America/Cuiaba'] as $v=>$l):?><option value="<?=$v?>" <?=($cfg['timezone']??'America/Sao_Paulo')===$v?'selected':''?>><?=$l?></option><?php endforeach;?>
        </select>
    </div>
</div>
</div>
<?php endif; ?>

<div style="margin-top:20px;display:flex;gap:12px;justify-content:flex-end">
    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Salvar Configurações</button>
</div>
</form>

<?php require_once dirname(__DIR__).'/includes/footer.php';?>