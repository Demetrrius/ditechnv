<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('contratos','visualizar');
$paginaAtual  = 'contratos';
$db = getDB();
$id = (int)input('id','GET',0);
$stmt=$db->prepare("SELECT c.*,COALESCE(cl.nome,cl.razao_social) AS cliente_nome, cl.celular, cl.email AS cliente_email, cl.cnpj, cl.cpf, cl.tipo AS cliente_tipo, u.nome AS usuario_nome FROM contratos c LEFT JOIN clientes cl ON cl.id=c.cliente_id LEFT JOIN usuarios u ON u.id=c.usuario_id WHERE c.id=?");
$stmt->execute([$id]);$contrato=$stmt->fetch();
if(!$contrato){$auth->setFlash('erro','Contrato não encontrado.');redirecionar('/contratos/index.php');}
$tituloPagina='Contrato '.$contrato['numero'];
$corStatus=['ativo'=>['var(--success)','rgba(16,185,129,.12)'],'inativo'=>['var(--text-muted)','rgba(107,114,153,.1)'],'suspenso'=>['var(--warning)','rgba(245,158,11,.12)'],'encerrado'=>['var(--danger)','rgba(239,68,68,.12)']];
[$cor,$bg]=$corStatus[$contrato['status']]??['var(--text-muted)','rgba(0,0,0,.05)'];
require_once dirname(__DIR__).'/includes/header.php';
?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
<div class="page-header">
    <div>
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:6px">
            <div class="page-title"><?=h($contrato['numero'])?></div>
            <span style="font-size:12px;font-weight:600;padding:4px 12px;border-radius:20px;background:<?=$bg?>;color:<?=$cor?>"><?=ucfirst($contrato['status'])?></span>
        </div>
        <div class="page-subtitle"><?=h($contrato['titulo'])?></div>
    </div>
    <div class="page-actions">
        <?php if(pode('contratos','editar')):?><a href="<?=BASE_URL?>/contratos/editar.php?id=<?=$id?>" class="btn btn-outline"><i class="fa-solid fa-pen"></i> Editar</a><?php endif;?>
        <a href="<?=BASE_URL?>/contratos/imprimir.php?id=<?=$id?>" class="btn btn-outline" target="_blank"><i class="fa-solid fa-print"></i> Imprimir</a>
        <a href="<?=BASE_URL?>/contratos/index.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Voltar</a>
    </div>
</div>
</div>

<div style="display:grid;grid-template-columns:1fr 280px;gap:20px">
<div style="display:flex;flex-direction:column;gap:20px">

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-file-lines" style="color:var(--primary)"></i> Descrição dos Serviços</div>
<div style="padding:22px;font-size:13px;line-height:1.8;color:var(--text-main)"><?=nl2br(h($contrato['descricao']??'—'))?></div>
</div>

<?php if($contrato['condicoes']):?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-scale-balanced" style="color:var(--primary)"></i> Condições e Cláusulas</div>
<div style="padding:22px;font-size:13px;line-height:1.8;color:var(--text-main)"><?=nl2br(h($contrato['condicoes']))?></div>
</div>
<?php endif;?>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-circle-info" style="color:var(--primary)"></i> Informações Gerais</div>
<div style="padding:22px;display:grid;grid-template-columns:repeat(3,1fr);gap:14px">
    <?php foreach([['Tipo',ucfirst($contrato['tipo']??'—')],['Início',dataFormatada($contrato['data_inicio'])],['Término',$contrato['data_fim']?dataFormatada($contrato['data_fim']):'Indeterminado'],['Valor Mensal',$contrato['valor_mensal']?moeda($contrato['valor_mensal']):'—'],['Valor Total',$contrato['valor_total']?moeda($contrato['valor_total']):'—'],['Criado por',$contrato['usuario_nome']??'—']] as [$k,$v]):?>
    <div style="background:var(--body-bg);border-radius:10px;padding:12px">
        <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:4px"><?=$k?></div>
        <div style="font-size:13px;font-weight:600;color:var(--text-main)"><?=h($v)?></div>
    </div>
    <?php endforeach;?>
</div>
</div>

</div>

<div style="display:flex;flex-direction:column;gap:16px">

<?php if($contrato['cliente_nome']):?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-user" style="color:var(--primary)"></i> Cliente</div>
<div style="padding:14px 20px">
    <div style="font-size:14px;font-weight:700;margin-bottom:8px"><a href="<?=BASE_URL?>/clientes/ver.php?id=<?=$contrato['cliente_id']?>" style="color:var(--primary)"><?=h($contrato['cliente_nome'])?></a></div>
    <?php if($contrato['celular']):?><div style="font-size:12px;color:var(--text-muted);margin-bottom:4px"><i class="fa-solid fa-phone" style="width:14px"></i> <?=h($contrato['celular'])?></div><?php endif;?>
    <?php if($contrato['cliente_email']):?><div style="font-size:12px;color:var(--text-muted)"><i class="fa-solid fa-envelope" style="width:14px"></i> <?=h($contrato['cliente_email'])?></div><?php endif;?>
    <?php $doc=$contrato['cliente_tipo']==='PJ'?$contrato['cnpj']:$contrato['cpf'];if($doc):?><div style="font-size:12px;color:var(--text-muted);margin-top:6px;font-family:'JetBrains Mono',monospace"><?=$doc?></div><?php endif;?>
</div>
</div>
<?php endif;?>

<?php if($contrato['valor_mensal']||$contrato['valor_total']):?>
<div style="background:var(--card-bg);border-radius:20px;border:2px solid var(--primary);overflow:hidden">
<div style="padding:14px 20px;border-bottom:1px solid var(--border);background:rgba(0,102,255,.04);font-size:13px;font-weight:700;color:var(--primary)"><i class="fa-solid fa-calculator"></i> Financeiro</div>
<div style="padding:14px 20px">
    <?php if($contrato['valor_mensal']):?><div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border);font-size:13px"><span style="color:var(--text-muted)">Mensal</span><span style="font-weight:700"><?=moeda($contrato['valor_mensal'])?></span></div><?php endif;?>
    <?php if($contrato['valor_total']):?><div style="display:flex;justify-content:space-between;padding:10px 0 0;font-size:18px"><span style="font-weight:700">Total</span><span style="font-weight:900;color:var(--primary)"><?=moeda($contrato['valor_total'])?></span></div><?php endif;?>
</div>
</div>
<?php endif;?>

<?php if($contrato['observacoes']):?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:16px 20px;font-size:13px;color:var(--text-muted)"><?=nl2br(h($contrato['observacoes']))?></div>
<?php endif;?>

</div>
</div>
<?php require_once dirname(__DIR__).'/includes/footer.php';?>
