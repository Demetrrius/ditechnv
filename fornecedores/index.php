<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('fornecedores','visualizar');
$paginaAtual  = 'fornecedores';
$tituloPagina = 'Fornecedores';
$db           = getDB();

$busca  = input('busca','GET','');
$pagina = max(1,(int)input('pagina','GET',1));
$porPag = 15; $offset = ($pagina-1)*$porPag;

$where=['f.ativo=1']; $params=[];
if($busca){ $where[]="(COALESCE(f.nome,f.razao_social) LIKE :b OR f.cnpj LIKE :b OR f.email LIKE :b)"; $params[':b']="%$busca%"; }
$sqlBase="FROM fornecedores f WHERE ".implode(' AND ',$where);
$stmtC=$db->prepare("SELECT COUNT(*) $sqlBase"); $stmtC->execute($params);
$totalReg=(int)$stmtC->fetchColumn(); $totalPags=(int)ceil($totalReg/$porPag);
$stmtL=$db->prepare("SELECT f.id,f.tipo,nome_exibicao AS nome,f.cnpj,f.cpf,f.celular,f.email,f.cidade,f.estado,(SELECT COUNT(*) FROM contas_pagar cp WHERE cp.fornecedor_id=f.id) AS total_compras $sqlBase ORDER BY nome LIMIT :lim OFFSET :off");
foreach($params as $k=>$v) $stmtL->bindValue($k,$v);
$stmtL->bindValue(':lim',$porPag,PDO::PARAM_INT); $stmtL->bindValue(':off',$offset,PDO::PARAM_INT);
$stmtL->execute(); $fornecedores=$stmtL->fetchAll();
$totalAtivos=(int)$db->query("SELECT COUNT(*) FROM fornecedores WHERE ativo=1")->fetchColumn();

require_once dirname(__DIR__).'/includes/header.php';
?>

<!-- ════════ PAGE HEADER ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
    <div class="page-header">
        <div><div class="page-title">Fornecedores</div><div class="page-subtitle"><?=$totalAtivos?> fornecedor<?=$totalAtivos!==1?'es':''?> cadastrado<?=$totalAtivos!==1?'s':''?></div></div>
        <div class="page-actions">
            <?php if(pode('fornecedores','criar')): ?>
            <a href="<?=BASE_URL?>/fornecedores/novo.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Novo Fornecedor</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px">
        <div style="display:flex;align-items:center;gap:8px;background:var(--body-bg);border:1.5px solid var(--border);border-radius:10px;padding:8px 13px;flex:1;max-width:400px" onfocusin="this.style.borderColor='var(--primary)'" onfocusout="this.style.borderColor='var(--border)'">
            <i class="fa-solid fa-magnifying-glass" style="color:var(--text-muted);font-size:12px"></i>
            <input type="text" id="campoBusca" value="<?=h($busca)?>" placeholder="Buscar por nome, CNPJ, e-mail..." style="border:none;background:none;outline:none;font-family:'Sora',sans-serif;font-size:13px;color:var(--text-main);width:100%">
        </div>
        <span style="font-size:12px;color:var(--text-muted);margin-left:auto"><?=$totalReg?> resultado<?=$totalReg!==1?'s':''?></span>
    </div>
    <div style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse;font-size:13px">
            <thead><tr>
                <?php foreach(['Nome / Razão Social','Tipo','Documento','Celular','E-mail','Cidade/UF','Compras',''] as $th): ?>
                <th style="padding:11px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border);white-space:nowrap"><?=$th?></th>
                <?php endforeach; ?>
            </tr></thead>
            <tbody>
            <?php if(empty($fornecedores)): ?>
            <tr><td colspan="8" style="padding:50px;text-align:center;color:var(--text-muted)"><i class="fa-solid fa-truck" style="font-size:36px;display:block;margin-bottom:12px;opacity:.3"></i>Nenhum fornecedor encontrado.</td></tr>
            <?php else: foreach($fornecedores as $f): ?>
            <tr style="transition:background .15s;cursor:pointer" onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background=''" onclick="window.location='<?=BASE_URL?>/fornecedores/editar.php?id=<?=$f['id']?>'">
                <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-weight:600"><?=h($f['nome'])?></td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border)">
                    <span style="font-size:11px;font-weight:600;padding:3px 9px;border-radius:20px;background:<?=$f['tipo']==='PJ'?'rgba(0,102,255,.1)':'rgba(16,185,129,.1)'?>;color:<?=$f['tipo']==='PJ'?'var(--primary)':'var(--success)'?>"><?=$f['tipo']?></span>
                </td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-family:'JetBrains Mono',monospace;font-size:11px;color:var(--text-muted)"><?=h($f['tipo']==='PJ'?($f['cnpj']??'—'):($f['cpf']??'—'))?></td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-size:12px;color:var(--text-muted)"><?=h($f['celular']??'—')?></td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-size:12px;color:var(--text-muted)"><?=h($f['email']??'—')?></td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-size:12px;color:var(--text-muted)"><?=h(trim(($f['cidade']??'').' '.($f['estado']??''))?:'—')?></td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border)">
                    <span style="font-size:11px;font-weight:600;padding:3px 9px;border-radius:20px;background:rgba(0,102,255,.08);color:var(--primary)"><?=$f['total_compras']?> compra<?=$f['total_compras']!=1?'s':''?></span>
                </td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border)" onclick="event.stopPropagation()">
                    <?php if(pode('fornecedores','editar')): ?>
                    <a href="<?=BASE_URL?>/fornecedores/editar.php?id=<?=$f['id']?>" style="width:28px;height:28px;border-radius:7px;border:1px solid var(--border);background:var(--body-bg);display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:11px" onmouseover="this.style.borderColor='var(--warning)';this.style.color='var(--warning)'" onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'"><i class="fa-solid fa-pen"></i></a>
                    <?php endif; ?>
                </td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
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
</div>
<?php $scriptsExtras='<script>let deb;document.getElementById("campoBusca").addEventListener("input",function(){clearTimeout(deb);deb=setTimeout(()=>{const p=new URLSearchParams();if(this.value.trim())p.set("busca",this.value.trim());window.location.href="?"+p.toString();},400);});</script>';
require_once dirname(__DIR__).'/includes/footer.php'; ?>