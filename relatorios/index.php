<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('relatorios','visualizar');
$paginaAtual  = 'relatorios';
$tituloPagina = 'Relatórios';
$db = getDB();

// Período padrão: mês atual
$mes = (int)input('mes','GET',date('n'));
$ano = (int)input('ano','GET',date('Y'));
$dataIni = "$ano-".str_pad($mes,2,'0',STR_PAD_LEFT)."-01";
$dataFim = date('Y-m-t', strtotime($dataIni));

// ── KPIs do período ──────────────────────────────────────────────────────────
$kpiOS = $db->query("SELECT
    COUNT(*) AS total,
    SUM(status='finalizada') AS finalizadas,
    SUM(status='em_andamento') AS andamento,
    COALESCE(SUM(valor_total),0) AS faturamento
    FROM ordens_servico
    WHERE data_abertura BETWEEN '$dataIni' AND '$dataFim'")->fetch();

$kpiFin = $db->query("SELECT
    COALESCE(SUM(CASE WHEN status='paga' THEN valor_pago END),0) AS recebido,
    COALESCE(SUM(CASE WHEN status IN ('aberta','parcial') THEN valor-valor_pago-desconto END),0) AS a_receber,
    COALESCE(SUM(CASE WHEN status IN ('aberta','parcial') AND data_vencimento<CURDATE() THEN valor-valor_pago-desconto END),0) AS inadimplente
    FROM contas_receber
    WHERE data_vencimento BETWEEN '$dataIni' AND '$dataFim'")->fetch();

$kpiPagar = $db->query("SELECT COALESCE(SUM(CASE WHEN status='paga' THEN valor_pago END),0) AS pago FROM contas_pagar WHERE data_vencimento BETWEEN '$dataIni' AND '$dataFim'")->fetch();

$lucro = $kpiFin['recebido'] - $kpiPagar['pago'];

// ── OS por técnico ───────────────────────────────────────────────────────────
$porTecnico = $db->query("SELECT t.nome AS tecnico,
    COUNT(o.id) AS total,
    SUM(o.status='finalizada') AS finalizadas,
    COALESCE(SUM(o.valor_total),0) AS valor
    FROM ordens_servico o
    LEFT JOIN tecnicos t ON t.id=o.tecnico_id
    WHERE o.data_abertura BETWEEN '$dataIni' AND '$dataFim'
    GROUP BY o.tecnico_id, t.nome
    ORDER BY total DESC LIMIT 10")->fetchAll();

// ── OS por status ────────────────────────────────────────────────────────────
$porStatus = $db->query("SELECT status, COUNT(*) AS total FROM ordens_servico WHERE data_abertura BETWEEN '$dataIni' AND '$dataFim' GROUP BY status ORDER BY total DESC")->fetchAll();

// ── Top serviços ─────────────────────────────────────────────────────────────
$topServicos = $db->query("SELECT s.nome, COUNT(os.id) AS total, COALESCE(SUM(os.valor_total),0) AS receita
    FROM os_servicos os JOIN servicos s ON s.id=os.servico_id
    JOIN ordens_servico o ON o.id=os.os_id
    WHERE o.data_abertura BETWEEN '$dataIni' AND '$dataFim'
    GROUP BY s.id, s.nome ORDER BY total DESC LIMIT 8")->fetchAll();

// ── Produtos mais usados ─────────────────────────────────────────────────────
$topPecas = $db->query("SELECT p.nome, SUM(op.quantidade) AS total_uso, COALESCE(SUM(op.valor_total),0) AS valor
    FROM os_produtos op JOIN produtos p ON p.id=op.produto_id
    JOIN ordens_servico o ON o.id=op.os_id
    WHERE o.data_abertura BETWEEN '$dataIni' AND '$dataFim'
    GROUP BY p.id, p.nome ORDER BY total_uso DESC LIMIT 8")->fetchAll();

// ── Faturamento diário (últimos 30 dias) ─────────────────────────────────────
$faturDiario = $db->query("SELECT DATE(data_abertura) AS dia, COALESCE(SUM(valor_total),0) AS valor
    FROM ordens_servico WHERE status='finalizada' AND data_abertura BETWEEN '$dataIni' AND '$dataFim'
    GROUP BY DATE(data_abertura) ORDER BY dia")->fetchAll();

// ── Novos clientes ───────────────────────────────────────────────────────────
$novosClientes = $db->query("SELECT COUNT(*) FROM clientes WHERE DATE(criado_em) BETWEEN '$dataIni' AND '$dataFim'")->fetchColumn();

require_once dirname(__DIR__).'/includes/header.php';

$meses=['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
$corStatus=['aberta'=>['var(--primary)','rgba(0,102,255,.12)'],'em_andamento'=>['var(--warning)','rgba(245,158,11,.12)'],'aguardando_peca'=>['#8B5CF6','rgba(139,92,246,.12)'],'aguardando_aprovacao'=>['var(--info)','rgba(6,182,212,.12)'],'finalizada'=>['var(--success)','rgba(16,185,129,.12)'],'cancelada'=>['var(--danger)','rgba(239,68,68,.12)'],'entregue'=>['#10B981','rgba(16,185,129,.12)']];
?>
<!-- ════════ PAGE HEADER ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">

<div class="page-header">
    <div><div class="page-title">Relatórios</div><div class="page-subtitle">Análises e indicadores do negócio</div></div>
    <div class="page-actions">
        <form method="GET" style="display:flex;gap:8px;align-items:center">
            <select name="mes" style="padding:8px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);outline:none">
                <?php for($m=1;$m<=12;$m++):?><option value="<?=$m?>" <?=$m===$mes?'selected':''?>><?=$meses[$m-1]?></option><?php endfor;?>
            </select>
            <select name="ano" style="padding:8px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);outline:none">
                <?php for($y=date('Y');$y>=date('Y')-3;$y--):?><option value="<?=$y?>" <?=$y===$ano?'selected':''?>><?=$y?></option><?php endfor;?>
            </select>
            <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Aplicar</button>
        </form>
        <a href="<?=BASE_URL?>/relatorios/exportar.php?mes=<?=$mes?>&ano=<?=$ano?>" class="btn btn-outline"><i class="fa-solid fa-download"></i> Exportar</a>
    </div>
</div>
</div>
                

<div style="background:rgba(0,102,255,.06);border:1px solid rgba(0,102,255,.2);border-radius:12px;padding:10px 16px;margin-bottom:20px;font-size:13px;color:var(--primary);font-weight:600;display:flex;align-items:center;gap:8px">
    <i class="fa-solid fa-calendar-check"></i>
    Período: <?=$meses[$mes-1]?> <?=$ano?> &nbsp;·&nbsp; <?=date('d/m/Y',strtotime($dataIni))?> até <?=date('d/m/Y',strtotime($dataFim))?>
</div>

<!-- KPIs principais -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:24px">
<?php foreach([
    ['OS Abertas',     $kpiOS['total'],          'fa-clipboard-list',     'var(--primary)','rgba(0,102,255,.1)'],
    ['OS Finalizadas', $kpiOS['finalizadas'],     'fa-circle-check',       'var(--success)','rgba(16,185,129,.1)'],
    ['Faturamento OS', moeda($kpiOS['faturamento']),'fa-file-invoice-dollar','var(--info)',  'rgba(6,182,212,.1)'],
    ['Novos Clientes', $novosClientes,            'fa-user-plus',          'var(--accent)', 'rgba(99,102,241,.1)'],
] as [$lbl,$val,$ico,$cor,$bg]):?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-sm);padding:16px 18px">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
        <span style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted)"><?=$lbl?></span>
        <div style="width:32px;height:32px;border-radius:9px;background:<?=$bg?>;display:flex;align-items:center;justify-content:center"><i class="fa-solid <?=$ico?>" style="color:<?=$cor?>;font-size:13px"></i></div>
    </div>
    <div style="font-size:<?=is_string($val)&&strlen($val)>5?'18px':'28px'?>;font-weight:800;color:var(--text-main)"><?=$val?></div>
</div>
<?php endforeach;?>
</div>

<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:24px">
<?php foreach([
    ['Recebido',    moeda($kpiFin['recebido']),    'fa-circle-dollar-to-slot','var(--success)','rgba(16,185,129,.1)'],
    ['A Receber',   moeda($kpiFin['a_receber']),   'fa-hourglass-half',       'var(--warning)','rgba(245,158,11,.1)'],
    ['Inadimplente',moeda($kpiFin['inadimplente']),'fa-triangle-exclamation', 'var(--danger)', 'rgba(239,68,68,.1)'],
    ['Lucro Período',moeda($lucro),                'fa-chart-line',           $lucro>=0?'var(--success)':'var(--danger)',$lucro>=0?'rgba(16,185,129,.1)':'rgba(239,68,68,.1)'],
] as [$lbl,$val,$ico,$cor,$bg]):?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-sm);padding:16px 18px">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
        <span style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted)"><?=$lbl?></span>
        <div style="width:32px;height:32px;border-radius:9px;background:<?=$bg?>;display:flex;align-items:center;justify-content:center"><i class="fa-solid <?=$ico?>" style="color:<?=$cor?>;font-size:13px"></i></div>
    </div>
    <div style="font-size:16px;font-weight:800;color:<?=$lbl==='Inadimplente'&&$kpiFin['inadimplente']>0?'var(--danger)':($lbl==='Lucro Período'&&$lucro<0?'var(--danger)':'var(--text-main)')?>"><?=$val?></div>
</div>
<?php endforeach;?>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px">

<!-- OS por Status -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-chart-pie" style="color:var(--primary)"></i> OS por Status</div>
<div style="padding:18px 22px;display:flex;flex-direction:column;gap:10px">
    <?php if(empty($porStatus)):?>
    <div style="text-align:center;color:var(--text-muted);padding:20px;font-size:13px">Nenhuma OS no período.</div>
    <?php else:
    $totalOS=array_sum(array_column($porStatus,'total'));
    foreach($porStatus as $row):
        [$cor,$bg]=$corStatus[$row['status']]??['var(--text-muted)','rgba(0,0,0,.05)'];
        $pct=$totalOS>0?round($row['total']/$totalOS*100):0;
    ?>
    <div>
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:5px">
            <div style="display:flex;align-items:center;gap:8px">
                <span style="width:10px;height:10px;border-radius:50%;background:<?=$cor?>;display:inline-block"></span>
                <span style="font-size:12px;font-weight:600;color:var(--text-main)"><?=ucfirst(str_replace('_',' ',$row['status']))?></span>
            </div>
            <div style="display:flex;gap:10px;align-items:center">
                <span style="font-size:12px;color:var(--text-muted)"><?=$pct?>%</span>
                <span style="font-size:13px;font-weight:700;color:<?=$cor?>"><?=$row['total']?></span>
            </div>
        </div>
        <div style="height:6px;background:var(--border);border-radius:3px"><div style="height:6px;border-radius:3px;background:<?=$cor?>;width:<?=$pct?>%"></div></div>
    </div>
    <?php endforeach;endif;?>
</div>
</div>

<!-- Top Serviços -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-star" style="color:var(--warning)"></i> Serviços Mais Executados</div>
<div style="padding:0">
<?php if(empty($topServicos)):?>
<div style="text-align:center;color:var(--text-muted);padding:30px;font-size:13px">Nenhum serviço no período.</div>
<?php else: foreach($topServicos as $i=>$sv):?>
<div style="display:flex;align-items:center;gap:12px;padding:12px 22px;border-bottom:1px solid var(--border)">
    <div style="width:24px;height:24px;border-radius:50%;background:<?=$i<3?'var(--primary)':'var(--border)'?>;color:<?=$i<3?'white':'var(--text-muted)'?>;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;flex-shrink:0"><?=$i+1?></div>
    <div style="flex:1;min-width:0"><div style="font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?=h($sv['nome'])?></div><div style="font-size:11px;color:var(--text-muted)"><?=moeda($sv['receita'])?></div></div>
    <span style="font-size:13px;font-weight:700;color:var(--primary)"><?=$sv['total']?>x</span>
</div>
<?php endforeach;endif;?>
</div>
</div>

</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px">

<!-- Produção por técnico -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-user-gear" style="color:var(--primary)"></i> Produção por Técnico</div>
<div style="overflow-x:auto">
<table style="width:100%;border-collapse:collapse;font-size:13px">
    <thead><tr><?php foreach(['Técnico','Total OS','Finalizadas','Faturamento'] as $th):?><th style="padding:10px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border)"><?=$th?></th><?php endforeach;?></tr></thead>
    <tbody>
    <?php if(empty($porTecnico)):?>
    <tr><td colspan="4" style="padding:30px;text-align:center;color:var(--text-muted)">Nenhum dado.</td></tr>
    <?php else: foreach($porTecnico as $tc):?>
    <tr onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background=''">
        <td style="padding:10px 14px;border-bottom:1px solid var(--border);font-weight:600"><?=h($tc['tecnico']??'Sem técnico')?></td>
        <td style="padding:10px 14px;border-bottom:1px solid var(--border);text-align:center;font-weight:700"><?=$tc['total']?></td>
        <td style="padding:10px 14px;border-bottom:1px solid var(--border);text-align:center;color:var(--success);font-weight:600"><?=$tc['finalizadas']?></td>
        <td style="padding:10px 14px;border-bottom:1px solid var(--border);font-weight:700"><?=moeda($tc['valor'])?></td>
    </tr>
    <?php endforeach;endif;?>
    </tbody>
</table>
</div>
</div>

<!-- Top Peças -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-box" style="color:var(--primary)"></i> Peças Mais Utilizadas</div>
<div style="padding:0">
<?php if(empty($topPecas)):?>
<div style="text-align:center;color:var(--text-muted);padding:30px;font-size:13px">Nenhuma peça utilizada no período.</div>
<?php else: foreach($topPecas as $i=>$pc):?>
<div style="display:flex;align-items:center;gap:12px;padding:12px 22px;border-bottom:1px solid var(--border)">
    <div style="width:24px;height:24px;border-radius:50%;background:<?=$i<3?'rgba(99,102,241,1)':'var(--border)'?>;color:<?=$i<3?'white':'var(--text-muted)'?>;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;flex-shrink:0"><?=$i+1?></div>
    <div style="flex:1;min-width:0"><div style="font-size:13px;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?=h($pc['nome'])?></div><div style="font-size:11px;color:var(--text-muted)"><?=moeda($pc['valor'])?></div></div>
    <span style="font-size:13px;font-weight:700;color:var(--accent)"><?=$pc['total_uso']?> un.</span>
</div>
<?php endforeach;endif;?>
</div>
</div>

</div>

<!-- Faturamento diário -->
<?php if(!empty($faturDiario)):?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden;margin-bottom:20px">
<div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-chart-area" style="color:var(--primary)"></i> Faturamento Diário no Período</div>
<div style="padding:22px">
    <canvas id="chartFatur" height="80"></canvas>
</div>
</div>
<?php endif;?>

<!-- Links para relatórios específicos -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px">
<?php foreach([
    ['OS por Período',    '/relatorios/os.php',        'fa-clipboard-list',  'var(--primary)'],
    ['Financeiro',        '/relatorios/financeiro.php', 'fa-chart-line',      'var(--success)'],
    ['Estoque Crítico',   '/relatorios/estoque.php',    'fa-boxes-stacked',   'var(--warning)'],
    ['Clientes Ativos',   '/relatorios/clientes.php',   'fa-users',           'var(--info)'],
] as [$lbl,$url,$ico,$cor]):?>
<a href="<?=BASE_URL.$url?>?mes=<?=$mes?>&ano=<?=$ano?>" style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-sm);padding:20px;display:flex;align-items:center;gap:14px;text-decoration:none;transition:all .2s" onmouseover="this.style.borderColor='<?=$cor?>';this.style.transform='translateY(-2px)'" onmouseout="this.style.borderColor='var(--border)';this.style.transform=''">
    <div style="width:40px;height:40px;border-radius:12px;background:<?=str_replace(')',', .12)',$cor)?>;display:flex;align-items:center;justify-content:center;flex-shrink:0"><i class="fa-solid <?=$ico?>" style="color:<?=$cor?>;font-size:16px"></i></div>
    <span style="font-size:13px;font-weight:700;color:var(--text-main)"><?=$lbl?></span>
</a>
<?php endforeach;?>
</div>

<?php
$chartData=json_encode(['labels'=>array_map(fn($r)=>date('d/m',strtotime($r['dia'])),$faturDiario),'values'=>array_map(fn($r)=>(float)$r['valor'],$faturDiario)]);
$scriptsExtras='<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
<script>
const d='.$chartData.';
if(d.labels.length){new Chart(document.getElementById("chartFatur"),{type:"bar",data:{labels:d.labels,datasets:[{label:"Faturamento OS",data:d.values,backgroundColor:"rgba(0,102,255,.2)",borderColor:"var(--primary)",borderWidth:2,borderRadius:6}]},options:{responsive:true,plugins:{legend:{display:false}},scales:{y:{ticks:{callback:v=>"R$ "+v.toLocaleString("pt-BR",{minimumFractionDigits:0})},grid:{color:"rgba(0,0,0,.05)"}},x:{grid:{display:false}}}}});}
</script>';
require_once dirname(__DIR__).'/includes/footer.php';?>
