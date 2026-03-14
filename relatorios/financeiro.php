<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('relatorios','visualizar');
$paginaAtual  = 'relatorios';
$tituloPagina = 'Relatório Financeiro';
$db = getDB();

$mes  = (int)input('mes','GET',date('n'));
$ano  = (int)input('ano','GET',date('Y'));
$di   = "$ano-".str_pad($mes,2,'0',STR_PAD_LEFT)."-01";
$df   = date('Y-m-t',strtotime($di));
$meses=['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];

$recebimentos = $db->query("SELECT cr.descricao, cr.data_pagamento, cr.valor_pago, COALESCE(c.nome,c.razao_social) AS cliente, fp.nome AS forma FROM contas_receber cr LEFT JOIN clientes c ON c.id=cr.cliente_id LEFT JOIN formas_pagamento fp ON fp.id=cr.forma_pagamento_id WHERE cr.status='paga' AND cr.data_pagamento BETWEEN '$di' AND '$df' ORDER BY cr.data_pagamento")->fetchAll();

$despesas = $db->query("SELECT cp.descricao, cp.categoria, cp.data_pagamento, cp.valor_pago, COALESCE(f.nome,f.razao_social) AS fornecedor FROM contas_pagar cp LEFT JOIN fornecedores f ON f.id=cp.fornecedor_id WHERE cp.status='paga' AND cp.data_pagamento BETWEEN '$di' AND '$df' ORDER BY cp.data_pagamento")->fetchAll();

$totalRec  = array_sum(array_column($recebimentos,'valor_pago'));
$totalDesp = array_sum(array_column($despesas,'valor_pago'));
$saldo     = $totalRec - $totalDesp;

require_once dirname(__DIR__).'/includes/header.php';
?>
<!-- ════════ PAGE HEADER ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">

<div class="page-header">
    <div><div class="page-title"><i class="fa-solid fa-chart-line" style="color:var(--success)"></i> Relatório Financeiro</div></div>
    <div class="page-actions">
        <a href="<?=BASE_URL?>/relatorios/index.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Relatórios</a>
        <button onclick="window.print()" class="btn btn-outline"><i class="fa-solid fa-print"></i> Imprimir</button>
    </div>
</div>
</div>


<form method="GET" style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);padding:16px 20px;margin-bottom:20px;display:flex;gap:10px;align-items:center">
    <select name="mes" style="padding:8px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);outline:none"><?php for($m=1;$m<=12;$m++):?><option value="<?=$m?>" <?=$m===$mes?'selected':''?>><?=$meses[$m-1]?></option><?php endfor;?></select>
    <select name="ano" style="padding:8px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);outline:none"><?php for($y=date('Y');$y>=date('Y')-3;$y--):?><option value="<?=$y?>" <?=$y===$ano?'selected':''?>><?=$y?></option><?php endfor;?></select>
    <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Filtrar</button>
</form>

<div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px">
    <?php foreach([['Recebimentos',moeda($totalRec),'var(--success)','rgba(16,185,129,.1)'],['Despesas',moeda($totalDesp),'var(--danger)','rgba(239,68,68,.1)'],['Saldo',moeda($saldo),$saldo>=0?'var(--primary)':'var(--danger)',$saldo>=0?'rgba(0,102,255,.1)':'rgba(239,68,68,.1)']] as [$lbl,$val,$cor,$bg]):?>
    <div style="background:var(--card-bg);border-radius:20px;border:2px solid <?=$cor?>;padding:20px;text-align:center"><div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:8px"><?=$lbl?></div><div style="font-size:24px;font-weight:900;color:<?=$cor?>"><?=$val?></div></div>
    <?php endforeach;?>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-circle-dollar-to-slot" style="color:var(--success)"></i> Recebimentos</div>
<table style="width:100%;border-collapse:collapse;font-size:12px">
    <thead><tr><?php foreach(['Data','Descrição','Cliente','Forma','Valor'] as $th):?><th style="padding:9px 12px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border)"><?=$th?></th><?php endforeach;?></tr></thead>
    <tbody>
    <?php if(empty($recebimentos)):?><tr><td colspan="5" style="padding:30px;text-align:center;color:var(--text-muted)">Sem recebimentos no período.</td></tr>
    <?php else: foreach($recebimentos as $r):?>
    <tr onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background=''">
        <td style="padding:9px 12px;border-bottom:1px solid var(--border);font-family:'JetBrains Mono',monospace;font-size:11px;white-space:nowrap"><?=dataFormatada($r['data_pagamento'])?></td>
        <td style="padding:9px 12px;border-bottom:1px solid var(--border)"><div style="max-width:120px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?=h($r['descricao'])?></div></td>
        <td style="padding:9px 12px;border-bottom:1px solid var(--border);color:var(--text-muted)"><?=h(truncar($r['cliente']??'—',15))?></td>
        <td style="padding:9px 12px;border-bottom:1px solid var(--border);color:var(--text-muted)"><?=h($r['forma']??'—')?></td>
        <td style="padding:9px 12px;border-bottom:1px solid var(--border);font-weight:700;color:var(--success)"><?=moeda($r['valor_pago'])?></td>
    </tr>
    <?php endforeach;endif;?>
    <?php if(!empty($recebimentos)):?><tr><td colspan="4" style="padding:9px 12px;font-weight:700;background:var(--body-bg)">Total</td><td style="padding:9px 12px;font-weight:800;color:var(--success);background:var(--body-bg)"><?=moeda($totalRec)?></td></tr><?php endif;?>
    </tbody>
</table>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-money-bill-wave" style="color:var(--danger)"></i> Despesas</div>
<table style="width:100%;border-collapse:collapse;font-size:12px">
    <thead><tr><?php foreach(['Data','Descrição','Categoria','Fornecedor','Valor'] as $th):?><th style="padding:9px 12px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border)"><?=$th?></th><?php endforeach;?></tr></thead>
    <tbody>
    <?php if(empty($despesas)):?><tr><td colspan="5" style="padding:30px;text-align:center;color:var(--text-muted)">Sem despesas no período.</td></tr>
    <?php else: foreach($despesas as $d):?>
    <tr onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background=''">
        <td style="padding:9px 12px;border-bottom:1px solid var(--border);font-family:'JetBrains Mono',monospace;font-size:11px;white-space:nowrap"><?=dataFormatada($d['data_pagamento'])?></td>
        <td style="padding:9px 12px;border-bottom:1px solid var(--border)"><div style="max-width:120px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?=h($d['descricao'])?></div></td>
        <td style="padding:9px 12px;border-bottom:1px solid var(--border);color:var(--text-muted)"><?=h($d['categoria']??'—')?></td>
        <td style="padding:9px 12px;border-bottom:1px solid var(--border);color:var(--text-muted)"><?=h(truncar($d['fornecedor']??'—',15))?></td>
        <td style="padding:9px 12px;border-bottom:1px solid var(--border);font-weight:700;color:var(--danger)"><?=moeda($d['valor_pago'])?></td>
    </tr>
    <?php endforeach;endif;?>
    <?php if(!empty($despesas)):?><tr><td colspan="4" style="padding:9px 12px;font-weight:700;background:var(--body-bg)">Total</td><td style="padding:9px 12px;font-weight:800;color:var(--danger);background:var(--body-bg)"><?=moeda($totalDesp)?></td></tr><?php endif;?>
    </tbody>
</table>
</div>

</div>
<?php require_once dirname(__DIR__).'/includes/footer.php';?>