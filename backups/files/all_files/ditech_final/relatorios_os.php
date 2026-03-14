<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('relatorios','visualizar');
$paginaAtual  = 'relatorios';
$tituloPagina = 'Relatório de OS';
$db = getDB();

$mes     = (int)input('mes','GET',date('n'));
$ano     = (int)input('ano','GET',date('Y'));
$tecnico = (int)input('tecnico_id','GET',0);
$status  = input('status','GET','');
$dataIni = "$ano-".str_pad($mes,2,'0',STR_PAD_LEFT)."-01";
$dataFim = date('Y-m-t',strtotime($dataIni));

$where=["o.data_abertura BETWEEN '$dataIni' AND '$dataFim'"]; $params=[];
if($tecnico){$where[]="o.tecnico_id=:tec";$params[':tec']=$tecnico;}
if($status){$where[]="o.status=:st";$params[':st']=$status;}
$sqlBase="FROM ordens_servico o LEFT JOIN clientes c ON c.id=o.cliente_id LEFT JOIN tecnicos t ON t.id=o.tecnico_id WHERE ".implode(' AND ',$where);

$stmt=$db->prepare("SELECT o.numero,o.status,o.data_abertura,o.data_finalizacao,o.valor_total,o.prioridade,COALESCE(c.nome,c.razao_social) AS cliente_nome,t.nome AS tecnico_nome,o.equipamento_tipo,o.problema_relatado $sqlBase ORDER BY o.data_abertura DESC");
$stmt->execute($params);$os=$stmt->fetchAll();

$tecnicos=$db->query("SELECT id,nome FROM tecnicos WHERE ativo=1 ORDER BY nome")->fetchAll();
$meses=['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
require_once dirname(__DIR__).'/includes/header.php';
?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
<div class="page-header">
    <div><div class="page-title"><i class="fa-solid fa-clipboard-list" style="color:var(--primary)"></i> Relatório de Ordens de Serviço</div></div>
    <div class="page-actions">
        <a href="<?=BASE_URL?>/relatorios/index.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Relatórios</a>
        <button onclick="window.print()" class="btn btn-outline"><i class="fa-solid fa-print"></i> Imprimir</button>
    </div>
</div>
</div>

<form method="GET" style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);padding:16px 20px;margin-bottom:20px;display:flex;gap:10px;flex-wrap:wrap;align-items:center">
    <select name="mes" style="padding:8px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);outline:none">
        <?php for($m=1;$m<=12;$m++):?><option value="<?=$m?>" <?=$m===$mes?'selected':''?>><?=$meses[$m-1]?></option><?php endfor;?>
    </select>
    <select name="ano" style="padding:8px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);outline:none">
        <?php for($y=date('Y');$y>=date('Y')-3;$y--):?><option value="<?=$y?>" <?=$y===$ano?'selected':''?>><?=$y?></option><?php endfor;?>
    </select>
    <select name="tecnico_id" style="padding:8px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);outline:none">
        <option value="">Todos os técnicos</option>
        <?php foreach($tecnicos as $tc):?><option value="<?=$tc['id']?>" <?=$tecnico==$tc['id']?'selected':''?>><?=h($tc['nome'])?></option><?php endforeach;?>
    </select>
    <select name="status" style="padding:8px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);outline:none">
        <option value="">Todos os status</option>
        <?php foreach(['aberta'=>'Aberta','em_andamento'=>'Em Andamento','finalizada'=>'Finalizada','cancelada'=>'Cancelada','entregue'=>'Entregue'] as $v=>$l):?><option value="<?=$v?>" <?=$status===$v?'selected':''?>><?=$l?></option><?php endforeach;?>
    </select>
    <button type="submit" class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Filtrar</button>
    <span style="font-size:12px;color:var(--text-muted);margin-left:auto"><strong><?=count($os)?></strong> OS encontradas · Faturamento: <strong><?=moeda(array_sum(array_column($os,'valor_total')))?></strong></span>
</form>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
<div style="overflow-x:auto">
<table style="width:100%;border-collapse:collapse;font-size:12px">
    <thead><tr><?php foreach(['OS','Abertura','Finalização','Cliente','Técnico','Equipamento','Status','Valor'] as $th):?><th style="padding:10px 12px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border);white-space:nowrap"><?=$th?></th><?php endforeach;?></tr></thead>
    <tbody>
    <?php if(empty($os)):?>
    <tr><td colspan="8" style="padding:40px;text-align:center;color:var(--text-muted)">Nenhuma OS no período.</td></tr>
    <?php else: foreach($os as $o):
        $corSt=['aberta'=>'var(--primary)','em_andamento'=>'var(--warning)','finalizada'=>'var(--success)','cancelada'=>'var(--danger)','entregue'=>'#10B981'];
        $cor=$corSt[$o['status']]??'var(--text-muted)';
    ?>
    <tr onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background=''">
        <td style="padding:10px 12px;border-bottom:1px solid var(--border)"><a href="<?=BASE_URL?>/os/ver.php?id=<?=$o['id']??''?>" style="font-family:'JetBrains Mono',monospace;font-size:11px;font-weight:700;color:var(--primary)"><?=h($o['numero'])?></a></td>
        <td style="padding:10px 12px;border-bottom:1px solid var(--border);font-family:'JetBrains Mono',monospace;font-size:11px;color:var(--text-muted)"><?=dataFormatada($o['data_abertura'])?></td>
        <td style="padding:10px 12px;border-bottom:1px solid var(--border);font-family:'JetBrains Mono',monospace;font-size:11px;color:var(--text-muted)"><?=$o['data_finalizacao']?dataFormatada($o['data_finalizacao']):'—'?></td>
        <td style="padding:10px 12px;border-bottom:1px solid var(--border);font-weight:600"><?=h(truncar($o['cliente_nome']??'—',25))?></td>
        <td style="padding:10px 12px;border-bottom:1px solid var(--border);color:var(--text-muted)"><?=h($o['tecnico_nome']??'—')?></td>
        <td style="padding:10px 12px;border-bottom:1px solid var(--border);color:var(--text-muted)"><?=h(truncar($o['equipamento_tipo']??'—',20))?></td>
        <td style="padding:10px 12px;border-bottom:1px solid var(--border)"><span style="font-size:10px;font-weight:700;padding:2px 8px;border-radius:20px;background:<?=$cor?>1a;color:<?=$cor?>"><?=ucfirst(str_replace('_',' ',$o['status']))?></span></td>
        <td style="padding:10px 12px;border-bottom:1px solid var(--border);font-weight:700"><?=moeda($o['valor_total'])?></td>
    </tr>
    <?php endforeach;endif;?>
    </tbody>
    <?php if(!empty($os)):?>
    <tfoot><tr>
        <td colspan="7" style="padding:10px 12px;font-size:12px;font-weight:700;color:var(--text-main);background:var(--body-bg)">Total (<?=count($os)?> OS)</td>
        <td style="padding:10px 12px;font-size:14px;font-weight:800;color:var(--primary);background:var(--body-bg)"><?=moeda(array_sum(array_column($os,'valor_total')))?></td>
    </tr></tfoot>
    <?php endif;?>
</table>
</div>
</div>
<?php require_once dirname(__DIR__).'/includes/footer.php';?>
