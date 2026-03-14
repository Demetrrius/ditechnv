<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('relatorios','visualizar');
$paginaAtual='relatorios'; $tituloPagina='Relatório de Clientes';
$db=getDB();

$clientes=$db->query("SELECT c.id,COALESCE(c.nome,c.razao_social) AS nome,c.tipo,c.celular,c.cidade,c.estado,c.criado_em,
    COUNT(DISTINCT o.id) AS total_os,
    SUM(o.status='finalizada') AS os_finalizadas,
    COALESCE(SUM(o.valor_total),0) AS faturamento,
    MAX(o.data_abertura) AS ultima_os
    FROM clientes c LEFT JOIN ordens_servico o ON o.cliente_id=c.id
    WHERE c.ativo=1 GROUP BY c.id ORDER BY faturamento DESC")->fetchAll();

require_once dirname(__DIR__).'/includes/header.php';
?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
<div class="page-header">
    <div><div class="page-title"><i class="fa-solid fa-users" style="color:var(--info)"></i> Relatório de Clientes</div></div>
    <div class="page-actions"><a href="<?=BASE_URL?>/relatorios/index.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Relatórios</a><button onclick="window.print()" class="btn btn-outline"><i class="fa-solid fa-print"></i> Imprimir</button></div>
</div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:14px 20px;border-bottom:1px solid var(--border);font-size:12px;color:var(--text-muted)"><strong><?=count($clientes)?></strong> clientes ativos · ordenados por faturamento</div>
<div style="overflow-x:auto">
<table style="width:100%;border-collapse:collapse;font-size:13px">
    <thead><tr><?php foreach(['#','Cliente','Tipo','Cidade/UF','Total OS','Finalizadas','Faturamento','Última OS','Cadastro'] as $th):?><th style="padding:10px 12px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border);white-space:nowrap"><?=$th?></th><?php endforeach;?></tr></thead>
    <tbody>
    <?php foreach($clientes as $i=>$cl):?>
    <tr onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background=''">
        <td style="padding:10px 12px;border-bottom:1px solid var(--border);color:var(--text-muted);font-size:11px"><?=$i+1?></td>
        <td style="padding:10px 12px;border-bottom:1px solid var(--border)"><a href="<?=BASE_URL?>/clientes/ver.php?id=<?=$cl['id']?>" style="font-weight:600;color:var(--primary)"><?=h($cl['nome'])?></a></td>
        <td style="padding:10px 12px;border-bottom:1px solid var(--border)"><span style="font-size:11px;font-weight:600;padding:2px 8px;border-radius:20px;background:<?=$cl['tipo']==='PJ'?'rgba(0,102,255,.1)':'rgba(16,185,129,.1)'?>;color:<?=$cl['tipo']==='PJ'?'var(--primary)':'var(--success)'?>"><?=$cl['tipo']?></span></td>
        <td style="padding:10px 12px;border-bottom:1px solid var(--border);font-size:12px;color:var(--text-muted)"><?=h(trim(($cl['cidade']??'').' '.($cl['estado']??''))?:'—')?></td>
        <td style="padding:10px 12px;border-bottom:1px solid var(--border);text-align:center;font-weight:700"><?=$cl['total_os']?></td>
        <td style="padding:10px 12px;border-bottom:1px solid var(--border);text-align:center;color:var(--success);font-weight:600"><?=$cl['os_finalizadas']?></td>
        <td style="padding:10px 12px;border-bottom:1px solid var(--border);font-weight:700;color:var(--primary)"><?=moeda($cl['faturamento'])?></td>
        <td style="padding:10px 12px;border-bottom:1px solid var(--border);font-family:'JetBrains Mono',monospace;font-size:11px;color:var(--text-muted)"><?=$cl['ultima_os']?dataFormatada($cl['ultima_os']):'—'?></td>
        <td style="padding:10px 12px;border-bottom:1px solid var(--border);font-family:'JetBrains Mono',monospace;font-size:11px;color:var(--text-muted)"><?=dataFormatada($cl['criado_em'])?></td>
    </tr>
    <?php endforeach;?>
    </tbody>
</table>
</div>
</div>
<?php require_once dirname(__DIR__).'/includes/footer.php';?>
