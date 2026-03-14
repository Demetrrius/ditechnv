<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('tecnicos','visualizar');
$paginaAtual  = 'tecnicos';
$tituloPagina = 'Técnicos';
$db           = getDB();

$busca  = input('busca','GET','');
$pagina = max(1,(int)input('pagina','GET',1));
$porPag = 15; $offset = ($pagina-1)*$porPag;

$where=['t.ativo=1']; $params=[];
if($busca){ $where[]="(t.nome LIKE :b OR t.email LIKE :b OR t.especialidade LIKE :b)"; $params[':b']="%$busca%"; }
$sqlBase="FROM tecnicos t WHERE ".implode(' AND ',$where);
$stmtC=$db->prepare("SELECT COUNT(*) $sqlBase"); $stmtC->execute($params);
$totalReg=(int)$stmtC->fetchColumn(); $totalPags=(int)ceil($totalReg/$porPag);

$stmtL=$db->prepare("SELECT t.*,
    (SELECT COUNT(*) FROM ordens_servico o WHERE o.tecnico_id=t.id) AS total_os,
    (SELECT COUNT(*) FROM ordens_servico o WHERE o.tecnico_id=t.id AND o.status='em_andamento') AS os_andamento
    $sqlBase ORDER BY t.nome LIMIT :lim OFFSET :off");
foreach($params as $k=>$v) $stmtL->bindValue($k,$v);
$stmtL->bindValue(':lim',$porPag,PDO::PARAM_INT); $stmtL->bindValue(':off',$offset,PDO::PARAM_INT);
$stmtL->execute(); $tecnicos=$stmtL->fetchAll();

require_once dirname(__DIR__).'/includes/header.php';
?>


<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
<!-- ════════ PAGE HEADER ════════ -->
<div class="page-header">
    <div><div class="page-title">Técnicos</div><div class="page-subtitle">Equipe de suporte e manutenção</div></div>
    <div class="page-actions">
        <?php if(pode('tecnicos','criar')): ?>
        <a href="<?=BASE_URL?>/tecnicos/novo.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Novo Técnico</a>
        <?php endif; ?>
    </div>
</div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px">
        <div style="display:flex;align-items:center;gap:8px;background:var(--body-bg);border:1.5px solid var(--border);border-radius:10px;padding:8px 13px;flex:1;max-width:400px" onfocusin="this.style.borderColor='var(--primary)'" onfocusout="this.style.borderColor='var(--border)'">
            <i class="fa-solid fa-magnifying-glass" style="color:var(--text-muted);font-size:12px"></i>
            <input type="text" id="campoBusca" value="<?=h($busca)?>" placeholder="Buscar por nome, e-mail, especialidade..." style="border:none;background:none;outline:none;font-family:'Sora',sans-serif;font-size:13px;color:var(--text-main);width:100%">
        </div>
        <span style="font-size:12px;color:var(--text-muted);margin-left:auto"><?=$totalReg?> técnico<?=$totalReg!==1?'s':''?></span>
    </div>

    <!-- Cards grid -->
    <?php if(empty($tecnicos)): ?>
    <div style="padding:50px;text-align:center;color:var(--text-muted)">
        <i class="fa-solid fa-user-gear" style="font-size:36px;display:block;margin-bottom:12px;opacity:.3"></i>Nenhum técnico encontrado.
    </div>
    <?php else: ?>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:0">
        <?php foreach($tecnicos as $i=>$t):
            $col=$i%3; $borderR=$col<2?'border-right:1px solid var(--border);':'';
        ?>
        <div style="padding:20px;border-bottom:1px solid var(--border);<?=$borderR?>transition:background .15s;cursor:pointer"
             onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background=''"
             onclick="window.location='<?=BASE_URL?>/tecnicos/editar.php?id=<?=$t['id']?>'">
            <div style="display:flex;align-items:center;gap:14px;margin-bottom:14px">
                <div style="width:44px;height:44px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--accent));display:flex;align-items:center;justify-content:center;color:white;font-size:16px;font-weight:800;flex-shrink:0">
                    <?=strtoupper(substr($t['nome'],0,1))?>
                </div>
                <div>
                    <div style="font-size:14px;font-weight:700;color:var(--text-main)"><?=h($t['nome'])?></div>
                    <?php if($t['especialidade']): ?>
                    <div style="font-size:11px;color:var(--text-muted)"><?=h($t['especialidade'])?></div>
                    <?php endif; ?>
                </div>
            </div>
            <div style="display:flex;flex-direction:column;gap:5px;margin-bottom:14px">
                <?php if($t['celular']): ?><div style="font-size:12px;color:var(--text-muted)"><i class="fa-solid fa-phone" style="width:14px;color:var(--primary);opacity:.6"></i> <?=h($t['celular'])?></div><?php endif; ?>
                <?php if($t['email']): ?><div style="font-size:12px;color:var(--text-muted)"><i class="fa-solid fa-envelope" style="width:14px;color:var(--primary);opacity:.6"></i> <?=h($t['email'])?></div><?php endif; ?>
            </div>
            <div style="display:flex;gap:8px">
                <div style="background:rgba(0,102,255,.08);border-radius:8px;padding:6px 12px;text-align:center;flex:1">
                    <div style="font-size:16px;font-weight:800;color:var(--primary)"><?=$t['total_os']?></div>
                    <div style="font-size:10px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.8px">Total OS</div>
                </div>
                <div style="background:rgba(245,158,11,.08);border-radius:8px;padding:6px 12px;text-align:center;flex:1">
                    <div style="font-size:16px;font-weight:800;color:var(--warning)"><?=$t['os_andamento']?></div>
                    <div style="font-size:10px;color:var(--text-muted);text-transform:uppercase;letter-spacing:.8px">Andamento</div>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php if($totalPags>1): ?>
    <div style="padding:16px 20px;border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between">
        <span style="font-size:12px;color:var(--text-muted)">Página <?=$pagina?> de <?=$totalPags?></span>
        <div style="display:flex;gap:4px">
            <?php if($pagina>1): ?><a href="?<?=http_build_query(array_merge($_GET,['pagina'=>$pagina-1]))?>" style="width:32px;height:32px;border-radius:8px;border:1px solid var(--border);background:var(--card-bg);display:flex;align-items:center;justify-content:center;font-size:12px;color:var(--text-muted)"><i class="fa-solid fa-chevron-left"></i></a><?php endif; ?>
            <?php for($p=max(1,$pagina-2);$p<=min($totalPags,$pagina+2);$p++): ?><a href="?<?=http_build_query(array_merge($_GET,['pagina'=>$p]))?>" style="width:32px;height:32px;border-radius:8px;border:1px solid <?=$p===$pagina?'var(--primary)':'var(--border)'?>;background:<?=$p===$pagina?'var(--primary)':'var(--card-bg)'?>;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:600;color:<?=$p===$pagina?'white':'var(--text-muted)'?>"><?=$p?></a><?php endfor; ?>
            <?php if($pagina<$totalPags): ?><a href="?<?=http_build_query(array_merge($_GET,['pagina'=>$pagina+1]))?>" style="width:32px;height:32px;border-radius:8px;border:1px solid var(--border);background:var(--card-bg);display:flex;align-items:center;justify-content:center;font-size:12px;color:var(--text-muted)"><i class="fa-solid fa-chevron-right"></i></a><?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
    <?php endif; ?>
</div>
<?php $scriptsExtras='<script>let deb;document.getElementById("campoBusca").addEventListener("input",function(){clearTimeout(deb);deb=setTimeout(()=>{const p=new URLSearchParams();if(this.value.trim())p.set("busca",this.value.trim());window.location.href="?"+p.toString();},400);});</script>';
require_once dirname(__DIR__).'/includes/footer.php'; ?>