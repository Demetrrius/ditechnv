<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('produtos','visualizar');
$paginaAtual  = 'produtos';
$tituloPagina = 'Produtos / Estoque';
$db           = getDB();

$busca          = input('busca',     'GET','');
$categoria      = input('categoria', 'GET','');
$unidades_medida= input('unidades_medida','GET','');
$estoque        = input('estoque',   'GET','');
$pagina         = max(1,(int)input('pagina','GET',1));
$porPag         = 15;
$offset         = ($pagina-1)*$porPag;

$where  = ['p.ativo=1'];
$params = [];
if ($busca)    { $where[]='(p.nome LIKE :busca OR p.codigo LIKE :busca OR p.marca LIKE :busca)'; $params[':busca']="%$busca%"; }
if ($categoria){ $where[]='p.categoria_id=:cat'; $params[':cat']=$categoria; }
if ($estoque==='critico')  { $where[]='p.estoque_atual<=p.estoque_minimo AND p.estoque_minimo>0'; }
if ($estoque==='zerado')   { $where[]='p.estoque_atual=0'; }
if ($estoque==='normal')   { $where[]='p.estoque_atual>p.estoque_minimo'; }

// ✅ JOIN com unidades_medida adicionado ao $sqlBase
$sqlBase = "FROM produtos p 
            LEFT JOIN categorias_produto cp ON cp.id = p.categoria_id
            LEFT JOIN unidades_medida um ON um.id = p.unidade_medida_id
            WHERE " . implode(' AND ', $where);

$stmtC = $db->prepare("SELECT COUNT(*) $sqlBase");
$stmtC->execute($params);
$totalReg  = (int)$stmtC->fetchColumn();
$totalPags = (int)ceil($totalReg / $porPag);

// ✅ Removida a query separada de unidades (não é mais necessária aqui)

// ✅ um.sigla AS unidade_sigla adicionado ao SELECT
$stmtL = $db->prepare("
    SELECT p.id, p.nome, p.codigo, p.marca,
           p.preco_custo, p.preco_venda,
           p.estoque_atual, p.estoque_minimo,
           p.unidade, p.unidade_medida_id,
           cp.nome AS categoria_nome,
           um.sigla AS unidade_sigla
    $sqlBase
    ORDER BY p.nome
    LIMIT :lim OFFSET :off
");
foreach ($params as $k => $v) $stmtL->bindValue($k, $v);
$stmtL->bindValue(':lim', $porPag, PDO::PARAM_INT);
$stmtL->bindValue(':off', $offset, PDO::PARAM_INT);
$stmtL->execute();
$produtos = $stmtL->fetchAll();

$categorias = $db->query("SELECT id, nome FROM categorias_produto ORDER BY nome")->fetchAll();

$kpis = $db->query("SELECT
    COUNT(*) AS total,
    SUM(estoque_atual<=estoque_minimo AND estoque_minimo>0) AS criticos,
    SUM(estoque_atual=0) AS zerados,
    COALESCE(SUM(estoque_atual*preco_custo),0) AS valor_estoque
    FROM produtos WHERE ativo=1")->fetch();

require_once dirname(__DIR__).'/includes/header.php';
?>

<!-- ════════ PAGE HEADER ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
    <div class="page-header">        
            <div class="page-title">Produtos / Estoque</div>
            <div class="page-subtitle">Gerencie produtos, preços e movimentações de estoque</div>            
            <div class="page-actions">
                <?php if(pode('produtos','criar')): ?>
                    <a href="<?=BASE_URL?>/produtos/entrada.php" class="btn btn-outline">
                        <i class="fa-solid fa-arrow-down"></i> Entrada
                    </a>
                    <a href="<?=BASE_URL?>/produtos/novo.php" class="btn btn-primary">
                        <i class="fa-solid fa-plus"></i> Novo Produto
                    </a>
                <?php endif; ?> 
            </div>
    </div>    
</div>


<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:24px">
<?php foreach([
    ['Total Produtos',  $kpis['total'],          'fa-boxes-stacked',      'var(--primary)','rgba(0,102,255,.1)'],
    ['Críticos',        $kpis['criticos'],        'fa-triangle-exclamation','var(--warning)','rgba(245,158,11,.1)'],
    ['Sem Estoque',     $kpis['zerados'],         'fa-ban',                'var(--danger)', 'rgba(239,68,68,.1)'],
    ['Valor em Estoque',moeda($kpis['valor_estoque']),'fa-dollar-sign',    'var(--success)','rgba(16,185,129,.1)'],
] as [$lbl,$val,$ico,$cor,$bg]): ?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-sm);padding:16px 18px">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
        <span style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted)"><?=$lbl?></span>
        <div style="width:32px;height:32px;border-radius:9px;background:<?=$bg?>;display:flex;align-items:center;justify-content:center"><i class="fa-solid <?=$ico?>" style="color:<?=$cor?>;font-size:13px"></i></div>
    </div>
    <div style="font-size:<?=is_string($val)?'16px':'28px'?>;font-weight:800;color:var(--text-main)"><?=$val?></div>
</div>
<?php endforeach; ?>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px;flex-wrap:wrap">
        <div style="display:flex;align-items:center;gap:8px;background:var(--body-bg);border:1.5px solid var(--border);border-radius:10px;padding:8px 13px;flex:1;min-width:180px" onfocusin="this.style.borderColor='var(--primary)'" onfocusout="this.style.borderColor='var(--border)'">
            <i class="fa-solid fa-magnifying-glass" style="color:var(--text-muted);font-size:12px"></i>
            <input type="text" id="campoBusca" value="<?=h($busca)?>" placeholder="Buscar por nome, código, marca..." style="border:none;background:none;outline:none;font-family:'Sora',sans-serif;font-size:13px;color:var(--text-main);width:100%">
        </div>
        <select id="filtroCategoria" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);cursor:pointer;outline:none">
            <option value="">Todas as categorias</option>
            <?php foreach($categorias as $cat): ?><option value="<?=$cat['id']?>" <?=$categoria==$cat['id']?'selected':''?>><?=h($cat['nome'])?></option><?php endforeach; ?>
        </select>
        <select id="filtroEstoque" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);cursor:pointer;outline:none">
            <option value="">Todos os estoques</option>
            <option value="critico" <?=$estoque==='critico'?'selected':''?>>⚠️ Crítico</option>
            <option value="zerado"  <?=$estoque==='zerado' ?'selected':''?>>🔴 Zerado</option>
            <option value="normal"  <?=$estoque==='normal' ?'selected':''?>>✅ Normal</option>
        </select>
        <span style="font-size:12px;color:var(--text-muted);margin-left:auto"><?=$totalReg?> produto<?=$totalReg!==1?'s':''?></span>
    </div>

    <div style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse;font-size:13px">
            <thead><tr>
                <?php foreach(['Código','Nome / Categoria','Marca','Custo','Venda','Estoque','Unid.','Mínimo','Status',''] as $th): ?>
                <th style="padding:11px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border);white-space:nowrap"><?=$th?></th>
                <?php endforeach; ?>
            </tr></thead>
            <tbody>
            <?php if(empty($produtos)): ?>
            <tr><td colspan="10" style="padding:50px;text-align:center;color:var(--text-muted)">
                <i class="fa-solid fa-boxes-stacked" style="font-size:36px;display:block;margin-bottom:12px;opacity:.3"></i>Nenhum produto encontrado.
            </td></tr>
            <?php else: foreach($produtos as $p):
                $critico = $p['estoque_atual'] <= $p['estoque_minimo'] && $p['estoque_minimo'] > 0;
                $zerado  = $p['estoque_atual'] == 0;
                $pct     = $p['estoque_minimo']>0 ? min(100, round($p['estoque_atual']/$p['estoque_minimo']*100)) : 100;
                $corBar  = $zerado ? 'var(--danger)' : ($critico ? 'var(--warning)' : 'var(--success)');
            ?>
            <tr style="transition:background .15s;cursor:pointer" onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background=''" onclick="window.location='<?=BASE_URL?>/produtos/editar.php?id=<?=$p['id']?>'">
                <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-family:'JetBrains Mono',monospace;font-size:11px;color:var(--text-muted)"><?=h($p['codigo']??'—')?></td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border)">
                    <div style="font-weight:600;color:var(--text-main)"><?=h($p['nome'])?></div>
                    <?php if(!empty($p['categoria_nome'])): ?>
                    <div style="font-size:11px;color:var(--text-muted);margin-top:3px"><i class="fa-solid fa-tag" style="font-size:9px;margin-right:3px"></i><?=h($p['categoria_nome'])?></div>
                    <?php endif; ?>
                </td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-size:12px;color:var(--text-muted)"><?=h($p['marca']??'—')?></td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-size:12px;color:var(--text-muted)"><?=moeda($p['preco_custo'])?></td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-weight:700"><?=moeda($p['preco_venda'])?></td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border)">
                    <div style="display:flex;align-items:center;gap:8px">
                        <span style="font-weight:700;font-size:14px;color:<?=$corBar?>;min-width:28px"><?=$p['estoque_atual']?></span>
                        <div style="flex:1;height:5px;background:var(--border);border-radius:3px;min-width:50px">
                            <div style="height:5px;border-radius:3px;background:<?=$corBar?>;width:<?=$pct?>%"></div>
                        </div>
                    </div>
                </td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-size:12px;color:var(--text-muted);white-space:nowrap"><?= h($p['unidade_sigla'] ?? $p['unidade'] ?? '—') ?></td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border)">
                    <?php if($zerado): ?>
                    <span style="font-size:11px;font-weight:600;padding:3px 9px;border-radius:20px;background:rgba(239,68,68,.12);color:var(--danger)">Zerado</span>
                    <?php elseif($critico): ?>
                    <span style="font-size:11px;font-weight:600;padding:3px 9px;border-radius:20px;background:rgba(245,158,11,.12);color:var(--warning)">Crítico</span>
                    <?php else: ?>
                    <span style="font-size:11px;font-weight:600;padding:3px 9px;border-radius:20px;background:rgba(16,185,129,.12);color:var(--success)">Normal</span>
                    <?php endif; ?>
                </td>
                <td style="padding:12px 14px;border-bottom:1px solid var(--border)" onclick="event.stopPropagation()">
                    <div style="display:flex;gap:5px">
                        <?php if(pode('produtos','editar')): ?>
                        <a href="<?=BASE_URL?>/produtos/entrada.php?produto_id=<?=$p['id']?>" title="Entrada" style="width:28px;height:28px;border-radius:7px;border:1px solid var(--border);background:var(--body-bg);display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:11px" onmouseover="this.style.borderColor='var(--success)';this.style.color='var(--success)'" onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'"><i class="fa-solid fa-arrow-down"></i></a>
                        <a href="<?=BASE_URL?>/produtos/editar.php?id=<?=$p['id']?>" title="Editar" style="width:28px;height:28px;border-radius:7px;border:1px solid var(--border);background:var(--body-bg);display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:11px" onmouseover="this.style.borderColor='var(--warning)';this.style.color='var(--warning)'" onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'"><i class="fa-solid fa-pen"></i></a>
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
            <?php for($p=max(1,$pagina-2);$p<=min($totalPags,$pagina+2);$p++): ?>
            <a href="?<?=http_build_query(array_merge($_GET,['pagina'=>$p]))?>" style="width:32px;height:32px;border-radius:8px;border:1px solid <?=$p===$pagina?'var(--primary)':'var(--border)'?>;background:<?=$p===$pagina?'var(--primary)':'var(--card-bg)'?>;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:600;color:<?=$p===$pagina?'white':'var(--text-muted)'?>"><?=$p?></a>
            <?php endfor; ?>
            <?php if($pagina<$totalPags): ?><a href="?<?=http_build_query(array_merge($_GET,['pagina'=>$pagina+1]))?>" style="width:32px;height:32px;border-radius:8px;border:1px solid var(--border);background:var(--card-bg);display:flex;align-items:center;justify-content:center;font-size:12px;color:var(--text-muted)"><i class="fa-solid fa-chevron-right"></i></a><?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php $scriptsExtras='<script>
let deb;
document.getElementById("campoBusca").addEventListener("input",function(){clearTimeout(deb);deb=setTimeout(aplicarFiltros,400);});
document.getElementById("filtroCategoria").addEventListener("change",aplicarFiltros);
document.getElementById("filtroEstoque").addEventListener("change",aplicarFiltros);
function aplicarFiltros(){const p=new URLSearchParams();const b=document.getElementById("campoBusca").value.trim();const c=document.getElementById("filtroCategoria").value;const e=document.getElementById("filtroEstoque").value;if(b)p.set("busca",b);if(c)p.set("categoria",c);if(e)p.set("estoque",e);window.location.href="?"+p.toString();}
</script>';
require_once dirname(__DIR__).'/includes/footer.php'; ?>