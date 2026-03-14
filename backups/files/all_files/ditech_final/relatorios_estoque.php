<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('relatorios','visualizar');
$paginaAtual  = 'relatorios';
$tituloPagina = 'Relatório de Estoque';
$db = getDB();

$filtro = input('filtro','GET','critico'); // critico | zerado | todos
$where  = ['p.ativo=1'];
if($filtro==='critico') $where[]='p.estoque_atual<=p.estoque_minimo AND p.estoque_minimo>0';
if($filtro==='zerado')  $where[]='p.estoque_atual=0';

$produtos=$db->query("SELECT p.*,cp.nome AS categoria_nome FROM produtos p LEFT JOIN categorias_produto cp ON cp.id=p.categoria_id WHERE ".implode(' AND ',$where)." ORDER BY p.estoque_atual ASC, p.nome")->fetchAll();
$kpis=$db->query("SELECT COUNT(*) AS total,SUM(estoque_atual=0) AS zerados,SUM(estoque_atual<=estoque_minimo AND estoque_minimo>0) AS criticos,COALESCE(SUM(estoque_atual*preco_custo),0) AS valor FROM produtos WHERE ativo=1")->fetch();

require_once dirname(__DIR__).'/includes/header.php';
?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
<div class="page-header">
    <div><div class="page-title"><i class="fa-solid fa-boxes-stacked" style="color:var(--warning)"></i> Relatório de Estoque</div></div>
    <div class="page-actions"><a href="<?=BASE_URL?>/relatorios/index.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Relatórios</a><button onclick="window.print()" class="btn btn-outline"><i class="fa-solid fa-print"></i> Imprimir</button></div>
</div>
</div>

<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:20px">
<?php foreach([['Total Produtos',$kpis['total'],'fa-boxes-stacked','var(--primary)'],['Zerados',$kpis['zerados'],'fa-ban','var(--danger)'],['Críticos',$kpis['criticos'],'fa-triangle-exclamation','var(--warning)'],['Valor em Estoque',moeda($kpis['valor']),'fa-dollar-sign','var(--success)']] as [$l,$v,$i,$c]):?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);padding:16px 18px"><div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:8px"><?=$l?></div><div style="font-size:<?=is_string($v)&&strlen($v)>5?'16px':'26px'?>;font-weight:800;color:<?=$c?>"><?=$v?></div></div>
<?php endforeach;?>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:14px 20px;border-bottom:1px solid var(--border);display:flex;gap:8px">
    <?php foreach(['todos'=>'Todos','critico'=>'⚠️ Críticos','zerado'=>'🔴 Zerados'] as $v=>$l):?>
    <a href="?filtro=<?=$v?>" style="padding:7px 14px;border-radius:8px;font-size:12px;font-weight:600;text-decoration:none;background:<?=$filtro===$v?'var(--primary)':'var(--body-bg)'?>;color:<?=$filtro===$v?'white':'var(--text-muted)'?>;border:1px solid <?=$filtro===$v?'var(--primary)':'var(--border)'?>"><?=$l?></a>
    <?php endforeach;?>
    <span style="font-size:12px;color:var(--text-muted);margin-left:auto;align-self:center"><?=count($produtos)?> produto<?=count($produtos)!==1?'s':''?></span>
</div>
<div style="overflow-x:auto">
<table style="width:100%;border-collapse:collapse;font-size:13px">
    <thead><tr><?php foreach(['Produto','Código','Categoria','Estoque Atual','Mínimo','Situação','Custo Unit.','Valor em Estoque']) : ?><th style="padding:10px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border);white-space:nowrap"><?=$th ?? ''?></th><?php endforeach;?></tr></thead>
    <tbody>
    <?php if(empty($produtos)):?><tr><td colspan="8" style="padding:40px;text-align:center;color:var(--text-muted)">Nenhum produto com este filtro.</td></tr>
    <?php else: foreach($produtos as $p):
        $zerado=$p['estoque_atual']==0; $critico=$p['estoque_atual']<=$p['estoque_minimo']&&$p['estoque_minimo']>0;
    ?>
    <tr onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background=''">
        <td style="padding:10px 14px;border-bottom:1px solid var(--border);font-weight:600"><?=h($p['nome'])?></td>
        <td style="padding:10px 14px;border-bottom:1px solid var(--border);font-family:'JetBrains Mono',monospace;font-size:11px;color:var(--text-muted)"><?=h($p['codigo']??'—')?></td>
        <td style="padding:10px 14px;border-bottom:1px solid var(--border);font-size:12px;color:var(--text-muted)"><?=h($p['categoria_nome']??'—')?></td>
        <td style="padding:10px 14px;border-bottom:1px solid var(--border);font-weight:800;font-size:16px;color:<?=$zerado?'var(--danger)':($critico?'var(--warning)':'var(--success)')?>"><?=$p['estoque_atual']?></td>
        <td style="padding:10px 14px;border-bottom:1px solid var(--border);color:var(--text-muted)"><?=$p['estoque_minimo']?></td>
        <td style="padding:10px 14px;border-bottom:1px solid var(--border)"><span style="font-size:11px;font-weight:600;padding:3px 9px;border-radius:20px;background:<?=$zerado?'rgba(239,68,68,.12)':($critico?'rgba(245,158,11,.12)':'rgba(16,185,129,.12)')?>;color:<?=$zerado?'var(--danger)':($critico?'var(--warning)':'var(--success)')?>"><?=$zerado?'Zerado':($critico?'Crítico':'Normal')?></span></td>
        <td style="padding:10px 14px;border-bottom:1px solid var(--border)"><?=moeda($p['preco_custo'])?></td>
        <td style="padding:10px 14px;border-bottom:1px solid var(--border);font-weight:700"><?=moeda($p['estoque_atual']*$p['preco_custo'])?></td>
    </tr>
    <?php endforeach;endif;?>
    </tbody>
</table>
</div>
</div>
<?php require_once dirname(__DIR__).'/includes/footer.php';?>
