<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('contratos','visualizar');
$paginaAtual  = 'contratos';
$tituloPagina = 'Contratos';
$db = getDB();

$busca  = input('busca','GET','');
$status = input('status','GET','');
$pagina = max(1,(int)input('pagina','GET',1));
$porPag = 15; $offset=($pagina-1)*$porPag;

$where=['1=1'];$params=[];
if($busca){$where[]="(c.numero LIKE :b OR COALESCE(cl.nome,cl.razao_social) LIKE :b OR c.titulo LIKE :b)";$params[':b']="%$busca%";}
if($status){$where[]="c.status=:s";$params[':s']=$status;}
$sqlBase="FROM contratos c LEFT JOIN clientes cl ON cl.id=c.cliente_id WHERE ".implode(' AND ',$where);
$stmtC=$db->prepare("SELECT COUNT(*) $sqlBase");$stmtC->execute($params);
$totalReg=(int)$stmtC->fetchColumn();$totalPags=(int)ceil($totalReg/$porPag);
$stmtL=$db->prepare("SELECT c.id,c.numero,c.titulo,c.status,c.data_inicio,c.data_fim,c.valor_mensal,c.valor_total,COALESCE(cl.nome,cl.razao_social) AS cliente_nome $sqlBase ORDER BY c.data_inicio DESC LIMIT :lim OFFSET :off");
foreach($params as $k=>$v)$stmtL->bindValue($k,$v);
$stmtL->bindValue(':lim',$porPag,PDO::PARAM_INT);$stmtL->bindValue(':off',$offset,PDO::PARAM_INT);
$stmtL->execute();$contratos=$stmtL->fetchAll();

$kpis=$db->query("SELECT COUNT(*) AS total, SUM(status='ativo') AS ativos, COALESCE(SUM(CASE WHEN status='ativo' THEN valor_mensal END),0) AS mrr, SUM(data_fim<CURDATE() AND status='ativo') AS vencidos FROM contratos")->fetch();

$corStatus=['ativo'=>['var(--success)','rgba(16,185,129,.12)'],'inativo'=>['var(--text-muted)','rgba(107,114,153,.1)'],'suspenso'=>['var(--warning)','rgba(245,158,11,.12)'],'encerrado'=>['var(--danger)','rgba(239,68,68,.12)']];

require_once dirname(__DIR__).'/includes/header.php';
?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
<div class="page-header">
    <div><div class="page-title">Contratos</div><div class="page-subtitle">Gestão de contratos de manutenção e serviços recorrentes</div></div>
    <div class="page-actions">
        <?php if(pode('contratos','criar')):?><a href="<?=BASE_URL?>/contratos/novo.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Novo Contrato</a><?php endif;?>
    </div>
</div>
</div>

<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:24px">
<?php foreach([['Total',number_format($kpis['total']),'fa-file-contract','var(--primary)','rgba(0,102,255,.1)'],['Ativos',$kpis['ativos'],'fa-circle-check','var(--success)','rgba(16,185,129,.1)'],['MRR',moeda($kpis['mrr']),'fa-chart-line','var(--info)','rgba(6,182,212,.1)'],['Vencidos',$kpis['vencidos'],'fa-triangle-exclamation','var(--danger)','rgba(239,68,68,.1)']] as [$lbl,$val,$ico,$cor,$bg]):?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-sm);padding:16px 18px">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px"><span style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted)"><?=$lbl?></span><div style="width:32px;height:32px;border-radius:9px;background:<?=$bg?>;display:flex;align-items:center;justify-content:center"><i class="fa-solid <?=$ico?>" style="color:<?=$cor?>;font-size:13px"></i></div></div>
    <div style="font-size:<?=is_string($val)&&strlen($val)>5?'18px':'28px'?>;font-weight:800;color:<?=$lbl==='Vencidos'&&$val>0?'var(--danger)':'var(--text-main)'?>"><?=$val?></div>
</div>
<?php endforeach;?>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px;flex-wrap:wrap">
        <div style="display:flex;align-items:center;gap:8px;background:var(--body-bg);border:1.5px solid var(--border);border-radius:10px;padding:8px 13px;flex:1" onfocusin="this.style.borderColor='var(--primary)'" onfocusout="this.style.borderColor='var(--border)'">
            <i class="fa-solid fa-magnifying-glass" style="color:var(--text-muted);font-size:12px"></i>
            <input type="text" id="campoBusca" value="<?=h($busca)?>" placeholder="Buscar por número, cliente ou título..." style="border:none;background:none;outline:none;font-family:'Sora',sans-serif;font-size:13px;color:var(--text-main);width:100%">
        </div>
        <select id="filtroStatus" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);cursor:pointer;outline:none">
            <option value="">Todos os status</option>
            <?php foreach(['ativo'=>'Ativo','inativo'=>'Inativo','suspenso'=>'Suspenso','encerrado'=>'Encerrado'] as $v=>$l):?><option value="<?=$v?>" <?=$status===$v?'selected':''?>><?=$l?></option><?php endforeach;?>
        </select>
        <span style="font-size:12px;color:var(--text-muted);margin-left:auto"><?=$totalReg?> contrato<?=$totalReg!==1?'s':''?></span>
    </div>
    <div style="overflow-x:auto">
    <table style="width:100%;border-collapse:collapse;font-size:13px">
        <thead><tr><?php foreach(['Nº','Título','Cliente','Início','Fim','Mensal','Total','Status',''] as $th):?><th style="padding:11px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border);white-space:nowrap"><?=$th?></th><?php endforeach;?></tr></thead>
        <tbody>
        <?php if(empty($contratos)):?>
        <tr><td colspan="9" style="padding:50px;text-align:center;color:var(--text-muted)"><i class="fa-solid fa-file-contract" style="font-size:36px;display:block;margin-bottom:12px;opacity:.3"></i>Nenhum contrato encontrado.</td></tr>
        <?php else: foreach($contratos as $ct):
            [$cor,$bg]=$corStatus[$ct['status']]??['var(--text-muted)','rgba(0,0,0,.05)'];
            $vencendo=$ct['data_fim']&&$ct['data_fim']<date('Y-m-d')&&$ct['status']==='ativo';
        ?>
        <tr style="transition:background .15s;cursor:pointer" onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background=''" onclick="window.location='<?=BASE_URL?>/contratos/ver.php?id=<?=$ct['id']?>'">
            <td style="padding:12px 14px;border-bottom:1px solid var(--border)"><span style="font-family:'JetBrains Mono',monospace;font-size:11px;font-weight:700;color:var(--primary);background:rgba(0,102,255,.08);padding:3px 8px;border-radius:6px"><?=h($ct['numero'])?></span></td>
            <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-weight:600;max-width:200px"><div style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?=h($ct['titulo'])?></div></td>
            <td style="padding:12px 14px;border-bottom:1px solid var(--border)"><?=h($ct['cliente_nome']??'—')?></td>
            <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-family:'JetBrains Mono',monospace;font-size:11px;color:var(--text-muted)"><?=dataFormatada($ct['data_inicio'])?></td>
            <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-family:'JetBrains Mono',monospace;font-size:11px;color:<?=$vencendo?'var(--danger)':'var(--text-muted)'?>;font-weight:<?=$vencendo?'700':'400'?>"><?=$ct['data_fim']?dataFormatada($ct['data_fim']):'—'?></td>
            <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-weight:700"><?=$ct['valor_mensal']?moeda($ct['valor_mensal']):'—'?></td>
            <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-weight:700"><?=$ct['valor_total']?moeda($ct['valor_total']):'—'?></td>
            <td style="padding:12px 14px;border-bottom:1px solid var(--border)"><span style="font-size:11px;font-weight:600;padding:3px 10px;border-radius:20px;background:<?=$bg?>;color:<?=$cor?>"><?=ucfirst($ct['status'])?></span></td>
            <td style="padding:12px 14px;border-bottom:1px solid var(--border)" onclick="event.stopPropagation()"><div style="display:flex;gap:5px"><a href="<?=BASE_URL?>/contratos/ver.php?id=<?=$ct['id']?>" style="width:28px;height:28px;border-radius:7px;border:1px solid var(--border);background:var(--body-bg);display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:11px" onmouseover="this.style.borderColor='var(--primary)';this.style.color='var(--primary)'" onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'"><i class="fa-solid fa-eye"></i></a><?php if(pode('contratos','editar')):?><a href="<?=BASE_URL?>/contratos/editar.php?id=<?=$ct['id']?>" style="width:28px;height:28px;border-radius:7px;border:1px solid var(--border);background:var(--body-bg);display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:11px" onmouseover="this.style.borderColor='var(--warning)';this.style.color='var(--warning)'" onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'"><i class="fa-solid fa-pen"></i></a><?php endif;?></div></td>
        </tr>
        <?php endforeach;endif;?>
        </tbody>
    </table>
    </div>
    <?php if($totalPags>1):?>
    <div style="padding:16px 20px;border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between">
        <span style="font-size:12px;color:var(--text-muted)">Página <?=$pagina?> de <?=$totalPags?></span>
        <div style="display:flex;gap:4px"><?php if($pagina>1):?><a href="?<?=http_build_query(array_merge($_GET,['pagina'=>$pagina-1]))?>" style="width:32px;height:32px;border-radius:8px;border:1px solid var(--border);background:var(--card-bg);display:flex;align-items:center;justify-content:center;font-size:12px;color:var(--text-muted)"><i class="fa-solid fa-chevron-left"></i></a><?php endif;?><?php for($p=max(1,$pagina-2);$p<=min($totalPags,$pagina+2);$p++):?><a href="?<?=http_build_query(array_merge($_GET,['pagina'=>$p]))?>" style="width:32px;height:32px;border-radius:8px;border:1px solid <?=$p===$pagina?'var(--primary)':'var(--border)'?>;background:<?=$p===$pagina?'var(--primary)':'var(--card-bg)'?>;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:600;color:<?=$p===$pagina?'white':'var(--text-muted)'?>"><?=$p?></a><?php endfor;?><?php if($pagina<$totalPags):?><a href="?<?=http_build_query(array_merge($_GET,['pagina'=>$pagina+1]))?>" style="width:32px;height:32px;border-radius:8px;border:1px solid var(--border);background:var(--card-bg);display:flex;align-items:center;justify-content:center;font-size:12px;color:var(--text-muted)"><i class="fa-solid fa-chevron-right"></i></a><?php endif;?></div>
    </div>
    <?php endif;?>
</div>
<?php $scriptsExtras='<script>let deb;document.getElementById("campoBusca").addEventListener("input",function(){clearTimeout(deb);deb=setTimeout(aplicar,400);});document.getElementById("filtroStatus").addEventListener("change",aplicar);function aplicar(){const p=new URLSearchParams();const b=document.getElementById("campoBusca").value.trim();const s=document.getElementById("filtroStatus").value;if(b)p.set("busca",b);if(s)p.set("status",s);window.location.href="?"+p.toString();}</script>';
require_once dirname(__DIR__).'/includes/footer.php';?>
