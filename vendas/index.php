<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('vendas','visualizar');
$paginaAtual  = 'vendas';
$tituloPagina = 'Vendas';
$db           = getDB();

// ── Ação: Estornar Venda ──────────────────────────────────────
if (input('acao', 'GET') === 'estornar' && pode('vendas', 'editar')) {
    $vid = (int)input('id', 'GET', 0);
    if ($vid && $auth->validarCSRF(input('csrf', 'GET', ''))) {
        $db->beginTransaction();
        try {
            // 1. Busca a venda e verifica se pode ser estornada
            $stmtV = $db->prepare("SELECT status FROM vendas WHERE id = ?");
            $stmtV->execute([$vid]);
            $venda = $stmtV->fetch();

            if ($venda && $venda['status'] !== 'cancelada') {
                // 2. Devolve os itens ao estoque
                $itens = $db->query("SELECT produto_id, quantidade FROM venda_itens WHERE venda_id = $vid")->fetchAll();
                foreach ($itens as $it) {
                    $db->prepare("UPDATE produtos SET estoque_atual = estoque_atual + ? WHERE id = ?")
                       ->execute([$it['quantidade'], $it['produto_id']]);
                }

                // 3. Cancela os lançamentos financeiros vinculados
                $db->prepare("UPDATE contas_receber SET status = 'cancelada', atualizado_em = NOW() WHERE origem = 'venda' AND origem_id = ?")
                   ->execute([$vid]);

                // 4. Atualiza o status da venda
                $db->prepare("UPDATE vendas SET status = 'cancelada', atualizado_em = NOW() WHERE id = ?")
                   ->execute([$vid]);

                $db->commit();
                if (method_exists($auth, 'setFlash')) {
                    $auth->setFlash('sucesso', 'Venda estornada! Estoque e financeiro atualizados.');
                }
            }
        } catch (Exception $e) {
            $db->rollBack();
            if (method_exists($auth, 'setFlash')) {
                $auth->setFlash('erro', 'Erro ao estornar: ' . $e->getMessage());
            }
        }
        header('Location: ' . BASE_URL . '/vendas/index.php'); exit;
    }
}





$busca   = input('busca',  'GET','');
$status  = input('status', 'GET','');
$dataIni = input('data_ini','GET','');
$dataFim = input('data_fom','GET','');
$pagina  = max(1,(int)input('pagina','GET',1));
$porPag  = 15;
$offset  = ($pagina-1)*$porPag;

$where  = ['1=1'];
$params = [];
if ($busca)  { $where[]="(v.numero LIKE :busca OR COALESCE(c.nome,c.razao_social) LIKE :busca)"; $params[':busca']="%$busca%"; }
if ($status) { $where[]="v.status=:status"; $params[':status']=$status; }
if ($dataIni){ $where[]="DATE(v.data_venda)>=:di"; $params[':di']=dataParaBanco($dataIni)??$dataIni; }
if ($dataFim){ $where[]="DATE(v.data_venda)<=:df"; $params[':df']=dataParaBanco($dataFim)??$dataFim; }

$sqlBase = "FROM vendas v LEFT JOIN clientes c ON c.id=v.cliente_id LEFT JOIN usuarios u ON u.id=v.usuario_id WHERE ".implode(' AND ',$where);
$stmtC=$db->prepare("SELECT COUNT(*) $sqlBase"); $stmtC->execute($params);
$totalReg=(int)$stmtC->fetchColumn(); $totalPags=(int)ceil($totalReg/$porPag);

$stmtL=$db->prepare("SELECT v.id,v.numero,v.status,v.data_venda,v.valor_total,v.valor_desconto,
    COALESCE(c.nome,c.razao_social) AS cliente_nome, u.nome AS usuario_nome
    $sqlBase ORDER BY v.data_venda DESC LIMIT :lim OFFSET :off");
foreach($params as $k=>$v2) $stmtL->bindValue($k,$v2);
$stmtL->bindValue(':lim',$porPag,PDO::PARAM_INT); $stmtL->bindValue(':off',$offset,PDO::PARAM_INT);
$stmtL->execute(); $vendas=$stmtL->fetchAll();

$kpis=$db->query("SELECT
    COUNT(*) AS total,
    COALESCE(SUM(CASE WHEN DATE(data_venda)=CURDATE() THEN valor_total END),0) AS hoje,
    COALESCE(SUM(CASE WHEN MONTH(data_venda)=MONTH(CURDATE()) AND YEAR(data_venda)=YEAR(CURDATE()) THEN valor_total END),0) AS mes,
    COUNT(CASE WHEN DATE(data_venda)=CURDATE() THEN 1 END) AS qtd_hoje
    FROM vendas WHERE status NOT IN ('cancelada','rascunho')")->fetch();

require_once dirname(__DIR__).'/includes/header.php';
?>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
<div class="page-header">
    <div><div class="page-title">Vendas</div><div class="page-subtitle">PDV e histórico de vendas</div></div>
    <div class="page-actions">
        <?php if(pode('vendas','criar')): ?>
        <a href="<?=BASE_URL?>/vendas/nova.php" class="btn btn-primary"><i class="fa-solid fa-cash-register"></i> Nova Venda (PDV)</a>
        <?php endif; ?>
    </div>
</div>
</div>

<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:24px">
<?php foreach([
    ['Total Vendas',    $kpis['total'],    'fa-receipt',           'var(--primary)','rgba(0,102,255,.1)'],
    ['Vendas Hoje',     $kpis['qtd_hoje'], 'fa-calendar-day',      'var(--info)',   'rgba(6,182,212,.1)'],
    ['Faturamento Hoje',moeda($kpis['hoje']),'fa-dollar-sign',     'var(--warning)','rgba(245,158,11,.1)'],
    ['Faturamento Mês', moeda($kpis['mes']),'fa-chart-line',       'var(--success)','rgba(16,185,129,.1)'],
] as [$lbl,$val,$ico,$cor,$bg]): ?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-sm);padding:16px 18px">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
        <span style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted)"><?=$lbl?></span>
        <div style="width:32px;height:32px;border-radius:9px;background:<?=$bg?>;display:flex;align-items:center;justify-content:center"><i class="fa-solid <?=$ico?>" style="color:<?=$cor?>;font-size:13px"></i></div>
    </div>
    <div style="font-size:<?=is_string($val)&&strlen($val)>5?'16px':'26px'?>;font-weight:800;color:var(--text-main)"><?=$val?></div>
</div>
<?php endforeach; ?>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px;flex-wrap:wrap">
        <div style="display:flex;align-items:center;gap:8px;background:var(--body-bg);border:1.5px solid var(--border);border-radius:10px;padding:8px 13px;flex:1;min-width:180px" onfocusin="this.style.borderColor='var(--primary)'" onfocusout="this.style.borderColor='var(--border)'">
            <i class="fa-solid fa-magnifying-glass" style="color:var(--text-muted);font-size:12px"></i>
            <input type="text" id="campoBusca" value="<?=h($busca)?>" placeholder="Buscar por número ou cliente..." style="border:none;background:none;outline:none;font-family:'Sora',sans-serif;font-size:13px;color:var(--text-main);width:100%">
        </div>
        <select id="filtroStatus" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);cursor:pointer;outline:none">
            <option value="">📋Todas</option>
            <option value="confirmada" <?=$status==='confirmada'?'selected':''?>>✅ Confirmada</option>
            <option value="a_prazo"    <?=$status==='a_prazo'   ?'selected':''?>>📅 A Prazo</option>
            <option value="parcelada"  <?=$status==='parcelada' ?'selected':''?>>💳 Parcelada</option>
            <option value="cancelada"  <?=$status==='cancelada' ?'selected':''?>>❌ Cancelada</option>
            <option value="rascunho"   <?=$status==='rascunho'  ?'selected':''?>>📝 Rascunho</option>
        </select>
        <input type="text" id="dataIni" value="<?=h($dataIni)?>" placeholder="De: dd/mm/aaaa" maxlength="10" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);outline:none;width:130px">
        <input type="text" id="dataFim" value="<?=h($dataFim)?>" placeholder="Até: dd/mm/aaaa" maxlength="10" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);outline:none;width:130px">
        <button onclick="aplicarFiltros()" class="btn btn-primary btn-sm"><i class="fa-solid fa-filter"></i> Filtrar</button>
        <span style="font-size:12px;color:var(--text-muted);margin-left:auto"><?=$totalReg?> venda<?=$totalReg!==1?'s':''?></span>
    </div>

    <div style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse;font-size:13px">
            <thead><tr>
                <?php foreach(['Número','Data','Cliente','Operador','Total','Desconto','Status','Ações'] as $th): ?>
                <th style="padding:11px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border);white-space:nowrap"><?=$th?></th>
                <?php endforeach; ?>
            </tr></thead>
            <tbody>
            <?php if(empty($vendas)): ?>
            <tr><td colspan="8" style="padding:50px;text-align:center;color:var(--text-muted)">
                <i class="fa-solid fa-receipt" style="font-size:36px;display:block;margin-bottom:12px;opacity:.3"></i>Nenhuma venda encontrada.
            </td></tr>
            <?php else: foreach($vendas as $vd): ?>
            <tr style="transition:background .15s;cursor:pointer" onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background=''" onclick="window.location='<?=BASE_URL?>/vendas/ver.php?id=<?=$vd['id']?>'">
                <td style="padding:12px 14px;border-bottom:1px solid var(--border)"><span style="font-family:'JetBrains Mono',monospace;font-size:11px;font-weight:700;color:var(--primary);background:rgba(0,102,255,.08);padding:3px 8px;border-radius:6px"><?=h($vd['numero'])?></span></td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-family:'JetBrains Mono',monospace;font-size:12px;color:var(--text-muted)"><?=dataFormatada($vd['data_venda'],true)?></td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-weight:600"><?=h($vd['cliente_nome']??'— Balcão —')?></td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-size:12px;color:var(--text-muted)"><?=h($vd['usuario_nome']??'—')?></td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-weight:800;font-size:14px"><?=moeda($vd['valor_total'])?></td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border);color:var(--danger);font-size:12px"><?=$vd['valor_desconto']>0?moeda($vd['valor_desconto']):'—'?></td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border)">
                    <?php
                    $stBg = match($vd['status']) {
                        'confirmada' => 'rgba(16,185,129,.12)',
                        'a_prazo'    => 'rgba(245,158,11,.12)',
                        'parcelada'  => 'rgba(99,102,241,.12)',
                        'cancelada'  => 'rgba(239,68,68,.12)',
                        default      => 'rgba(107,114,128,.12)',
                    };
                    $stCor = match($vd['status']) {
                        'confirmada' => 'var(--success)',
                        'a_prazo'    => 'var(--warning)',
                        'parcelada'  => '#6366F1',
                        'cancelada'  => 'var(--danger)',
                        default      => 'var(--text-muted)',
                    };
                    $stLabel = match($vd['status']) {
                        'confirmada' => '✅ Confirmada',
                        'a_prazo'    => '📅 A Prazo',
                        'parcelada'  => '💳 Parcelada',
                        'cancelada'  => '❌ Cancelada',
                        'rascunho'   => '📝 Rascunho',
                        default      => ucfirst($vd['status']),
                    };
                    ?>
                    <span style="font-size:11px;font-weight:600;padding:3px 10px;border-radius:20px;background:<?=$stBg?>;color:<?=$stCor?>;white-space:nowrap">
                        <?=$stLabel?>
                    </span>
                </td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border)" onclick="event.stopPropagation()">
                    <div style="display:flex;gap:4px;align-items:center">
                        <a href="<?=BASE_URL?>/vendas/ver.php?id=<?=$vd['id']?>" 
                           class="acao-link"
                           style="width:28px;height:28px;border-radius:7px;border:1px solid var(--border);background:var(--body-bg);display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:11px;transition:all .2s" 
                           onmouseover="this.style.borderColor='var(--primary)';this.style.color='var(--primary)'" 
                           onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'"
                           title="Visualizar">
                            <i class="fa-solid fa-eye"></i>
                        </a>

                        <?php if(in_array($vd['status'], ['confirmada','parcelada','a_prazo'])): ?>
                        <a href="<?=BASE_URL?>/vendas/index.php?acao=estornar&id=<?=$vd['id']?>&csrf=<?=$auth->getTokenCSRF()?>" 
                           class="acao-link"
                           style="width:28px;height:28px;border-radius:7px;border:1px solid var(--border);background:var(--body-bg);display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:11px;transition:all .2s" 
                           onmouseover="this.style.borderColor='var(--warning)';this.style.color='var(--warning)'" 
                           onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'"
                           onclick="return confirm('Deseja estornar esta venda? O estoque e o financeiro serão atualizados.')"
                           title="Estornar Venda">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                        <?php endif; ?>
                    </div>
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

<?php $scriptsExtras='<script>
let deb;
document.getElementById("campoBusca").addEventListener("input",function(){clearTimeout(deb);deb=setTimeout(aplicarFiltros,400);});
document.getElementById("filtroStatus").addEventListener("change",aplicarFiltros);
["dataIni","dataFim"].forEach(id=>{document.getElementById(id).addEventListener("input",function(){let v=this.value.replace(/\D/g,"").slice(0,8);if(v.length>4)v=v.replace(/(\d{2})(\d{2})(\d{0,4})/,"$1/$2/$3");else if(v.length>2)v=v.replace(/(\d{2})(\d{0,2})/,"$1/$2");this.value=v;});});
function aplicarFiltros(){const p=new URLSearchParams();const b=document.getElementById("campoBusca").value.trim();const s=document.getElementById("filtroStatus").value;const di=document.getElementById("dataIni").value;const df=document.getElementById("dataFim").value;if(b)p.set("busca",b);if(s)p.set("status",s);if(di)p.set("data_ini",di);if(df)p.set("data_fim",df);window.location.href="?"+p.toString();}
</script>';
require_once dirname(__DIR__).'/includes/footer.php'; ?>