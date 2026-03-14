<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('usuarios','visualizar');
$paginaAtual  = 'usuarios';
$tituloPagina = 'Usuários';
$db = getDB();

$busca  = input('busca','GET','');
$pagina = max(1,(int)input('pagina','GET',1));
$porPag = 15; $offset=($pagina-1)*$porPag;

$where=['1=1']; $params=[];
if($busca){$where[]="(u.nome LIKE :b OR u.login LIKE :b OR u.email LIKE :b)";$params[':b']="%$busca%";}
$sqlBase="FROM usuarios u LEFT JOIN perfis_acesso p ON p.id=u.perfil_id WHERE ".implode(' AND ',$where);
$stmtC=$db->prepare("SELECT COUNT(*) $sqlBase");$stmtC->execute($params);
$totalReg=(int)$stmtC->fetchColumn();$totalPags=(int)ceil($totalReg/$porPag);
$stmtL=$db->prepare("SELECT u.id,u.nome,u.login,u.email,u.ativo,u.ultimo_acesso,p.nome AS perfil_nome $sqlBase ORDER BY u.nome LIMIT :lim OFFSET :off");
foreach($params as $k=>$v)$stmtL->bindValue($k,$v);
$stmtL->bindValue(':lim',$porPag,PDO::PARAM_INT);$stmtL->bindValue(':off',$offset,PDO::PARAM_INT);
$stmtL->execute();$usuarios=$stmtL->fetchAll();

require_once dirname(__DIR__).'/includes/header.php';
?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
<div class="page-header">
    <div><div class="page-title">Usuários do Sistema</div><div class="page-subtitle">Gerenciar contas e permissões de acesso</div></div>
    <div class="page-actions">
        <?php if(pode('usuarios','criar')):?><a href="<?=BASE_URL?>/usuarios/novo.php" class="btn btn-primary"><i class="fa-solid fa-plus"></i> Novo Usuário</a><?php endif;?>
    </div>
</div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px">
        <div style="display:flex;align-items:center;gap:8px;background:var(--body-bg);border:1.5px solid var(--border);border-radius:10px;padding:8px 13px;flex:1;max-width:400px" onfocusin="this.style.borderColor='var(--primary)'" onfocusout="this.style.borderColor='var(--border)'">
            <i class="fa-solid fa-magnifying-glass" style="color:var(--text-muted);font-size:12px"></i>
            <input type="text" id="campoBusca" value="<?=h($busca)?>" placeholder="Buscar usuário, login, e-mail..." style="border:none;background:none;outline:none;font-family:'Sora',sans-serif;font-size:13px;color:var(--text-main);width:100%">
        </div>
        <span style="font-size:12px;color:var(--text-muted);margin-left:auto"><?=$totalReg?> usuário<?=$totalReg!==1?'s':''?></span>
    </div>
    <div style="overflow-x:auto">
    <table style="width:100%;border-collapse:collapse;font-size:13px">
        <thead><tr><?php foreach(['Usuário','Login','E-mail','Perfil','Último Acesso','Status',''] as $th):?><th style="padding:11px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border);white-space:nowrap"><?=$th?></th><?php endforeach;?></tr></thead>
        <tbody>
        <?php if(empty($usuarios)):?>
        <tr><td colspan="7" style="padding:50px;text-align:center;color:var(--text-muted)"><i class="fa-solid fa-users" style="font-size:36px;display:block;margin-bottom:12px;opacity:.3"></i>Nenhum usuário encontrado.</td></tr>
        <?php else: foreach($usuarios as $u):?>
        <tr style="transition:background .15s" onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background=''">
            <td style="padding:12px 14px;border-bottom:1px solid var(--border)">
                <div style="display:flex;align-items:center;gap:10px">
                    <div style="width:34px;height:34px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--accent));display:flex;align-items:center;justify-content:center;color:white;font-size:13px;font-weight:800;flex-shrink:0"><?=strtoupper(substr($u['nome'],0,1))?></div>
                    <span style="font-weight:600"><?=h($u['nome'])?></span>
                </div>
            </td>
            <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-family:'JetBrains Mono',monospace;font-size:12px;color:var(--text-muted)"><?=h($u['login'])?></td>
            <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-size:12px;color:var(--text-muted)"><?=h($u['email']??'—')?></td>
            <td style="padding:12px 14px;border-bottom:1px solid var(--border)"><span style="font-size:11px;font-weight:600;padding:3px 9px;border-radius:20px;background:rgba(0,102,255,.08);color:var(--primary)"><?=h($u['perfil_nome']??'—')?></span></td>
            <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-family:'JetBrains Mono',monospace;font-size:11px;color:var(--text-muted)"><?=$u['ultimo_acesso']?date('d/m/Y H:i',strtotime($u['ultimo_acesso'])):'Nunca'?></td>
            <td style="padding:12px 14px;border-bottom:1px solid var(--border)"><span style="font-size:11px;font-weight:600;padding:3px 9px;border-radius:20px;background:<?=$u['ativo']?'rgba(16,185,129,.12)':'rgba(239,68,68,.12)'?>;color:<?=$u['ativo']?'var(--success)':'var(--danger)'?>"><?=$u['ativo']?'Ativo':'Inativo'?></span></td>
            <td style="padding:12px 14px;border-bottom:1px solid var(--border)">
                <?php if(pode('usuarios','editar') && $u['id']!=$auth->getId()):?>
                <a href="<?=BASE_URL?>/usuarios/editar.php?id=<?=$u['id']?>" style="width:28px;height:28px;border-radius:7px;border:1px solid var(--border);background:var(--body-bg);display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:11px" onmouseover="this.style.borderColor='var(--warning)';this.style.color='var(--warning)'" onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'"><i class="fa-solid fa-pen"></i></a>
                <?php endif;?>
            </td>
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
<?php $scriptsExtras='<script>let deb;document.getElementById("campoBusca").addEventListener("input",function(){clearTimeout(deb);deb=setTimeout(()=>{const p=new URLSearchParams();if(this.value.trim())p.set("busca",this.value.trim());window.location.href="?"+p.toString();},400);});</script>';
require_once dirname(__DIR__).'/includes/footer.php';?>
