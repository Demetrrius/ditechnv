<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('servicos','visualizar');
$paginaAtual  = 'servicos';
$tituloPagina = 'Serviços';
$db = getDB();

$busca     = input('busca','GET','');
$categoria = (int)input('categoria_id','GET',0);
$pagina    = max(1,(int)input('pagina','GET',1));
$porPag    = 15; $offset=($pagina-1)*$porPag;

$where=['s.ativo=1']; $params=[];
if($busca){$where[]="(s.nome LIKE :b OR s.descricao LIKE :b)";$params[':b']="%$busca%";}
if($categoria){$where[]="s.categoria_id=:cat";$params[':cat']=$categoria;}
$sqlBase="FROM servicos s LEFT JOIN categorias_servico cs ON cs.id=s.categoria_id WHERE ".implode(' AND ',$where);
$stmtC=$db->prepare("SELECT COUNT(*) $sqlBase");$stmtC->execute($params);
$totalReg=(int)$stmtC->fetchColumn();$totalPags=(int)ceil($totalReg/$porPag);

$stmtL=$db->prepare("SELECT s.*, cs.nome AS categoria,(SELECT COUNT(*) FROM os_servicos os2 WHERE os2.servico_id=s.id) AS total_uso $sqlBase ORDER BY s.nome LIMIT :lim OFFSET :off");
foreach($params as $k=>$v)$stmtL->bindValue($k,$v);
$stmtL->bindValue(':lim',$porPag,PDO::PARAM_INT);$stmtL->bindValue(':off',$offset,PDO::PARAM_INT);
$stmtL->execute();$servicos=$stmtL->fetchAll();

$categorias=$db->query("SELECT cs.id, cs.nome FROM categorias_servico cs INNER JOIN servicos s ON s.categoria_id=cs.id WHERE s.ativo=1 GROUP BY cs.id,cs.nome ORDER BY cs.nome")->fetchAll();

require_once dirname(__DIR__).'/includes/header.php';
?>
<!-- ════════ PAGE HEADER ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">

<div class="page-header">
    <div><div class="page-title">Serviços</div><div class="page-subtitle">Catálogo de serviços e tabela de preços</div></div>
    <div class="page-actions">
        <?php if(pode('servicos','criar')):?><a href="<?=BASE_URL?>/servicos/novo.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Novo Serviço</a><?php endif;?>
    </div>
</div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px;flex-wrap:wrap">
        <div style="display:flex;align-items:center;gap:8px;background:var(--body-bg);border:1.5px solid var(--border);border-radius:10px;padding:8px 13px;flex:1" onfocusin="this.style.borderColor='var(--primary)'" onfocusout="this.style.borderColor='var(--border)'">
            <i class="fa-solid fa-magnifying-glass" style="color:var(--text-muted);font-size:12px"></i>
            <input type="text" id="campoBusca" value="<?=h($busca)?>" placeholder="Buscar serviço..." style="border:none;background:none;outline:none;font-family:'Sora',sans-serif;font-size:13px;color:var(--text-main);width:100%">
        </div>
        <select id="filtroCategoria" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);cursor:pointer;outline:none">
            <option value="">Todas as categorias</option>
            <?php foreach($categorias as $cat):?><option value="<?=$cat['id']?>" <?=$categoria==$cat['id']?'selected':''?>><?=h($cat['nome'])?></option><?php endforeach;?>
        </select>
        <span style="font-size:12px;color:var(--text-muted);margin-left:auto"><?=$totalReg?> serviço<?=$totalReg!==1?'s':''?></span>
    </div>
    <div style="overflow-x:auto">
    <table style="width:100%;border-collapse:collapse;font-size:13px">
        <thead><tr><?php foreach(['Serviço','Categoria','Preço','Duração Est.','Usos','Status',''] as $th):?><th style="padding:11px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border);white-space:nowrap"><?=$th?></th><?php endforeach;?></tr></thead>
        <tbody>
        <?php if(empty($servicos)):?>
        <tr><td colspan="7" style="padding:50px;text-align:center;color:var(--text-muted)"><i class="fa-solid fa-wrench" style="font-size:36px;display:block;margin-bottom:12px;opacity:.3"></i>Nenhum serviço encontrado.</td></tr>
        <?php else: foreach($servicos as $sv):?>
        <tr style="transition:background .15s;cursor:pointer" onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background=''" onclick="window.location='<?=BASE_URL?>/servicos/editar.php?id=<?=$sv['id']?>'">
            <td style="padding:12px 14px;border-bottom:1px solid var(--border)"><div style="font-weight:600"><?=h($sv['nome'])?></div><?php if($sv['descricao']):?><div style="font-size:11px;color:var(--text-muted);margin-top:2px"><?=h(truncar($sv['descricao'],60))?></div><?php endif;?></td>
            <td style="padding:12px 14px;border-bottom:1px solid var(--border)"><?=$sv['categoria']??''?'<span style="font-size:11px;font-weight:600;padding:3px 9px;border-radius:20px;background:rgba(0,102,255,.08);color:var(--primary)">'.h($sv['categoria']).'</span>':'—'?></td>
            <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-weight:700"><?=moeda((float)($sv['valor']??0))?></td>
            <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-size:12px;color:var(--text-muted)"><?=$sv['duracao_estimada']?h($sv['duracao_estimada']).' min':'—'?></td>
            <td style="padding:12px 14px;border-bottom:1px solid var(--border)"><span style="font-size:12px;font-weight:600;color:var(--primary)"><?=$sv['total_uso']?>x</span></td>
            <td style="padding:12px 14px;border-bottom:1px solid var(--border)"><span style="font-size:11px;font-weight:600;padding:3px 9px;border-radius:20px;background:<?=$sv['ativo']?'rgba(16,185,129,.12)':'rgba(107,114,153,.1)'?>;color:<?=$sv['ativo']?'var(--success)':'var(--text-muted)'?>"><?=$sv['ativo']?'Ativo':'Inativo'?></span></td>
            <td style="padding:12px 14px;border-bottom:1px solid var(--border)" onclick="event.stopPropagation()"><?php if(pode('servicos','editar')):?><a href="<?=BASE_URL?>/servicos/editar.php?id=<?=$sv['id']?>" style="width:28px;height:28px;border-radius:7px;border:1px solid var(--border);background:var(--body-bg);display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:11px" onmouseover="this.style.borderColor='var(--warning)';this.style.color='var(--warning)'" onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'"><i class="fa-solid fa-pen"></i></a><?php endif;?></td>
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
<?php $scriptsExtras='<script>let deb;document.getElementById("campoBusca").addEventListener("input",function(){clearTimeout(deb);deb=setTimeout(aplicar,400);});document.getElementById("filtroCategoria").addEventListener("change",aplicar);function aplicar(){const p=new URLSearchParams();const b=document.getElementById("campoBusca").value.trim();const c=document.getElementById("filtroCategoria").value;if(b)p.set("busca",b);if(c)p.set("categoria",c);window.location.href="?"+p.toString();}</script>';
require_once dirname(__DIR__).'/includes/footer.php';?>
