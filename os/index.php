<?php
/**
 * ============================================================
 *  DiTech — Ordens de Serviço: Listagem
 *  Arquivo: os/index.php
 * ============================================================
 */
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('os', 'visualizar');

$paginaAtual  = 'os';
$tituloPagina = 'Ordens de Serviço';
$db           = getDB();

// ── Filtros ───────────────────────────────────────────────────
$busca      = input('busca',     'GET', '');
$status     = input('status',    'GET', '');
$tecnico_id = (int)input('tecnico_id', 'GET', 0);
$prioridade = input('prioridade','GET', '');
$dataIni    = input('data_ini',  'GET', '');
$dataFim    = input('data_fim',  'GET', '');
$pagina     = max(1, (int)input('pagina','GET',1));
$porPagina  = 15;
$offset     = ($pagina - 1) * $porPagina;

// ── WHERE dinâmico ────────────────────────────────────────────
$where  = ['1=1'];
$params = [];

if ($busca !== '') {
    $where[]        = "(os.numero LIKE :busca OR c.nome LIKE :busca OR c.razao_social LIKE :busca OR os.problema_relatado LIKE :busca OR os.equipamento_modelo LIKE :busca)";
    $params[':busca'] = "%{$busca}%";
}
if ($status !== '') {
    $where[]          = "os.status = :status";
    $params[':status']= $status;
}
if ($tecnico_id > 0) {
    $where[]              = "os.tecnico_id = :tecnico_id";
    $params[':tecnico_id']= $tecnico_id;
}
if ($prioridade !== '') {
    $where[]               = "os.prioridade = :prioridade";
    $params[':prioridade'] = $prioridade;
}
if ($dataIni !== '') {
    $where[]             = "DATE(os.data_abertura) >= :data_ini";
    $params[':data_ini'] = dataParaBanco($dataIni) ?? $dataIni;
}
if ($dataFim !== '') {
    $where[]             = "DATE(os.data_abertura) <= :data_fim";
    $params[':data_fim'] = dataParaBanco($dataFim) ?? $dataFim;
}

$sqlBase = "FROM ordens_servico os
            JOIN  clientes c  ON c.id  = os.cliente_id
            LEFT JOIN tecnicos t ON t.id = os.tecnico_id
            WHERE " . implode(' AND ', $where);

// Total
$stmtCount = $db->prepare("SELECT COUNT(*) {$sqlBase}");
$stmtCount->execute($params);
$totalRegistros = (int) $stmtCount->fetchColumn();
$totalPaginas   = (int) ceil($totalRegistros / $porPagina);

// Dados
$stmt = $db->prepare("SELECT os.id, os.numero, os.status, os.prioridade,
    os.data_abertura, os.data_previsao, os.valor_total,
    os.equipamento_tipo, os.equipamento_marca, os.equipamento_modelo,
    os.problema_relatado,
    COALESCE(c.nome, c.razao_social) AS cliente_nome,
    c.celular AS cliente_celular,
    t.nome AS tecnico_nome
    {$sqlBase}
    ORDER BY FIELD(os.prioridade,'urgente','alta','normal','baixa'), os.data_abertura DESC
    LIMIT :limit OFFSET :offset");
foreach ($params as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':limit',  $porPagina, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset,    PDO::PARAM_INT);
$stmt->execute();
$ordens = $stmt->fetchAll();

// Técnicos para filtro
$tecnicos = $db->query("SELECT id, nome FROM tecnicos WHERE ativo=1 ORDER BY nome")->fetchAll();

// Totais por status (KPIs)
$kpis = $db->query("
    SELECT
        COUNT(*) AS total,
        SUM(status='aberta')               AS abertas,
        SUM(status='em_andamento')         AS andamento,
        SUM(status='aguardando_peca')      AS aguardando,
        SUM(status='finalizada' AND DATE(data_conclusao)=CURDATE()) AS finalizadas_hoje,
        SUM(status IN ('aberta','em_andamento') AND data_previsao < CURDATE()) AS atrasadas
    FROM ordens_servico
")->fetch();

require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- <div style=" border-radius: 15px; padding: 10px; margin: 1px; box-shadow: 0 4px 10px ; overflow: hidden;">
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
    
-->
    
    

<!-- ════════ PAGE HEADER ════════ -->
 <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
    
    <div class="page-header">
        <div>
            
            <div class="page-title">Ordens de Serviço</div>
            <div class="page-subtitle">Gerencie todo o ciclo de atendimento técnico</div>
        </div>
        <div class="page-actions">
            <?php if (pode('os','criar')): ?>
            <a href="<?= BASE_URL ?>/os/nova.php" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Nova OS
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>



<!-- ════════ KPI CARDS ════════ -->
<div style="display:grid;grid-template-columns:repeat(5,1fr);gap:14px;margin-bottom:24px">
<?php
$cards = [
    ['Total',           $kpis['total'],            'fa-list-check',          'var(--primary)', 'rgba(0,102,255,.1)'],
    ['Abertas',         $kpis['abertas'],           'fa-folder-open',         'var(--info)',    'rgba(6,182,212,.1)'],
    ['Em Andamento',    $kpis['andamento'],         'fa-screwdriver-wrench',  'var(--warning)', 'rgba(245,158,11,.1)'],
    ['Aguardando',      $kpis['aguardando'],        'fa-clock',               'var(--text-muted)','rgba(107,114,153,.1)'],
    ['Atrasadas',       $kpis['atrasadas'],         'fa-triangle-exclamation','var(--danger)',  'rgba(239,68,68,.1)'],
];
foreach ($cards as [$lbl,$val,$ico,$cor,$bg]):
?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-sm);padding:16px 18px;cursor:pointer;transition:transform .2s,box-shadow .2s"
     onmouseover="this.style.transform='translateY(-2px)';this.style.boxShadow='var(--shadow-md)'"
     onmouseout="this.style.transform='';this.style.boxShadow='var(--shadow-sm)'">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
        <span style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted)"><?= $lbl ?></span>
        <div style="width:32px;height:32px;border-radius:9px;background:<?= $bg ?>;display:flex;align-items:center;justify-content:center">
            <i class="fa-solid <?= $ico ?>" style="color:<?= $cor ?>;font-size:13px"></i>
        </div>
    </div>
    <div style="font-size:26px;font-weight:800;color:<?= $val>0&&$lbl==='Atrasadas'?'var(--danger)':'var(--text-main)' ?>;letter-spacing:-1px"><?= $val ?></div>
</div>
<?php endforeach; ?>
</div>

<!-- ════════ CARD PRINCIPAL ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">

    <!-- Filtros -->
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px;flex-wrap:wrap">

        <!-- Busca -->
        <div style="display:flex;align-items:center;gap:8px;background:var(--body-bg);border:1.5px solid var(--border);border-radius:10px;padding:8px 13px;flex:1;min-width:200px"
             onfocusin="this.style.borderColor='var(--primary)'" onfocusout="this.style.borderColor='var(--border)'">
            <i class="fa-solid fa-magnifying-glass" style="color:var(--text-muted);font-size:12px"></i>
            <input type="text" id="campoBusca" value="<?= h($busca) ?>"
                   placeholder="Buscar por número, cliente, equipamento..."
                   style="border:none;background:none;outline:none;font-family:'Sora',sans-serif;font-size:13px;color:var(--text-main);width:100%">
        </div>

        <!-- Status -->
        <select id="filtroStatus" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);cursor:pointer;outline:none">
            <option value="">Todos os status</option>
            <option value="aberta"               <?= $status==='aberta'               ?'selected':''?>>Aberta</option>
            <option value="em_andamento"         <?= $status==='em_andamento'         ?'selected':''?>>Em andamento</option>
            <option value="aguardando_peca"      <?= $status==='aguardando_peca'      ?'selected':''?>>Aguardando peça</option>
            <option value="aguardando_aprovacao" <?= $status==='aguardando_aprovacao' ?'selected':''?>>Ag. aprovação</option>
            <option value="finalizada"           <?= $status==='finalizada'           ?'selected':''?>>Finalizada</option>
            <option value="cancelada"            <?= $status==='cancelada'            ?'selected':''?>>Cancelada</option>
            <option value="entregue"             <?= $status==='entregue'             ?'selected':''?>>Entregue</option>
        </select>

        <!-- Técnico -->
        <select id="filtroTecnico" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);cursor:pointer;outline:none">
            <option value="0">Todos os técnicos</option>
            <?php foreach ($tecnicos as $t): ?>
            <option value="<?= $t['id'] ?>" <?= $tecnico_id==$t['id']?'selected':''?>><?= h($t['nome']) ?></option>
            <?php endforeach; ?>
        </select>

        <!-- Prioridade -->
        <select id="filtroPrioridade" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);cursor:pointer;outline:none">
            <option value="">Todas as prioridades</option>
            <option value="urgente"<?= $prioridade==='urgente'?'selected':''?>>🔴 Urgente</option>
            <option value="alta"   <?= $prioridade==='alta'   ?'selected':''?>>🟠 Alta</option>
            <option value="normal" <?= $prioridade==='normal' ?'selected':''?>>🟡 Normal</option>
            <option value="baixa"  <?= $prioridade==='baixa'  ?'selected':''?>>🟢 Baixa</option>
        </select>

        <!-- Período -->
        <input type="text" id="dataIni" value="<?= h($dataIni) ?>" placeholder="De: dd/mm/aaaa" maxlength="10"
               style="padding:9px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);outline:none;width:140px">
        <input type="text" id="dataFim" value="<?= h($dataFim) ?>" placeholder="Até: dd/mm/aaaa" maxlength="10"
               style="padding:9px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);outline:none;width:140px">

        <button onclick="aplicarFiltros()" class="btn btn-primary btn-sm">
            <i class="fa-solid fa-filter"></i> Filtrar
        </button>

        <?php if ($busca||$status||$tecnico_id||$prioridade||$dataIni||$dataFim): ?>
        <a href="<?= BASE_URL ?>/os/index.php" style="font-size:12px;color:var(--danger);font-weight:600;white-space:nowrap">
            <i class="fa-solid fa-xmark"></i> Limpar
        </a>
        <?php endif; ?>

        <span style="font-size:12px;color:var(--text-muted);white-space:nowrap;margin-left:auto">
            <?= $totalRegistros ?> OS encontrada<?= $totalRegistros!==1?'s':''?>
        </span>
    </div>

    <!-- Tabela -->
    <div style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse;font-size:13px">
            <thead>
                <tr>
                    <?php foreach(['Nº OS','Cliente','Equipamento','Técnico','Abertura','Previsão','Valor','Prioridade','Status',''] as $th): ?>
                    <th style="padding:11px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border);white-space:nowrap"><?= $th ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($ordens)): ?>
                <tr><td colspan="10" style="padding:50px;text-align:center;color:var(--text-muted)">
                    <i class="fa-solid fa-screwdriver-wrench" style="font-size:36px;display:block;margin-bottom:12px;opacity:.3"></i>
                    Nenhuma OS encontrada.
                </td></tr>
            <?php else: ?>
            <?php foreach ($ordens as $os):
                $atrasada = in_array($os['status'],['aberta','em_andamento'])
                    && !empty($os['data_previsao'])
                    && strtotime($os['data_previsao']) < time();
                $corPrioridade = match($os['prioridade']) {
                    'urgente' => '#EF4444',
                    'alta'    => '#F59E0B',
                    'normal'  => '#6B7A99',
                    'baixa'   => '#10B981',
                    default   => '#6B7A99',
                };
            ?>
            <tr style="transition:background .15s;cursor:pointer;<?= $atrasada?'border-left:3px solid var(--danger)':'' ?>"
                onmouseover="this.style.background='var(--body-bg)'"
                onmouseout="this.style.background=''"
                onclick="window.location='<?= BASE_URL ?>/os/ver.php?id=<?= $os['id'] ?>'">

                <td style="padding:12px 14px;border-bottom:1px solid var(--border)">
                    <span style="font-family:'JetBrains Mono',monospace;font-size:11px;font-weight:700;color:var(--primary);background:rgba(0,102,255,.08);padding:3px 8px;border-radius:6px"><?= h($os['numero']) ?></span>
                    <?php if ($atrasada): ?>
                    <div style="font-size:10px;color:var(--danger);font-weight:600;margin-top:3px"><i class="fa-solid fa-clock"></i> Atrasada</div>
                    <?php endif; ?>
                </td>

                <td style="padding:12px 14px;border-bottom:1px solid var(--border);max-width:160px">
                    <div style="font-weight:600;color:var(--text-main);white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= h($os['cliente_nome']) ?></div>
                    <?php if ($os['cliente_celular']): ?>
                    <div style="font-size:11px;color:var(--text-muted)"><?= h($os['cliente_celular']) ?></div>
                    <?php endif; ?>
                </td>

                <td style="padding:12px 14px;border-bottom:1px solid var(--border);max-width:160px">
                    <?php if ($os['equipamento_tipo'] || $os['equipamento_marca']): ?>
                    <div style="font-size:12px;font-weight:600;color:var(--text-main)"><?= h($os['equipamento_tipo']) ?></div>
                    <div style="font-size:11px;color:var(--text-muted)"><?= h(trim($os['equipamento_marca'].' '.$os['equipamento_modelo'])) ?></div>
                    <?php else: ?>
                    <div style="font-size:12px;color:var(--text-muted);font-style:italic"><?= h(truncar($os['problema_relatado'],40)) ?></div>
                    <?php endif; ?>
                </td>

                <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-size:12px;color:var(--text-muted);white-space:nowrap">
                    <?= h($os['tecnico_nome'] ?? '—') ?>
                </td>

                <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-size:12px;color:var(--text-muted);white-space:nowrap;font-family:'JetBrains Mono',monospace">
                    <?= dataFormatada($os['data_abertura']) ?>
                </td>

                <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-size:12px;white-space:nowrap;font-family:'JetBrains Mono',monospace;color:<?= $atrasada?'var(--danger)':'var(--text-muted)' ?>;font-weight:<?= $atrasada?'700':'400' ?>">
                    <?= $os['data_previsao'] ? dataFormatada($os['data_previsao']) : '—' ?>
                </td>

                <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-size:13px;font-weight:700;color:var(--text-main);white-space:nowrap">
                    <?= moeda($os['valor_total']) ?>
                </td>

                <td style="padding:12px 14px;border-bottom:1px solid var(--border)">
                    <span style="font-size:11px;font-weight:600;color:<?= $corPrioridade ?>;text-transform:capitalize">
                        ● <?= ucfirst($os['prioridade']) ?>
                    </span>
                </td>

                <td style="padding:12px 14px;border-bottom:1px solid var(--border)">
                    <?= badgeOS($os['status']) ?>
                </td>

                <td style="padding:12px 14px;border-bottom:1px solid var(--border)" onclick="event.stopPropagation()">
                    <div style="display:flex;gap:5px">
                        <a href="<?= BASE_URL ?>/os/ver.php?id=<?= $os['id'] ?>" title="Visualizar"
                           style="width:28px;height:28px;border-radius:7px;border:1px solid var(--border);background:var(--body-bg);display:flex;align-items:center;justify-content:center;color:var(--text-muted);transition:all .2s"
                           onmouseover="this.style.borderColor='var(--primary)';this.style.color='var(--primary)'"
                           onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'">
                            <i class="fa-solid fa-eye" style="font-size:11px"></i>
                        </a>
                        <?php if (pode('os','editar') && !in_array($os['status'],['finalizada','cancelada','entregue'])): ?>
                        <a href="<?= BASE_URL ?>/os/editar.php?id=<?= $os['id'] ?>" title="Editar"
                           style="width:28px;height:28px;border-radius:7px;border:1px solid var(--border);background:var(--body-bg);display:flex;align-items:center;justify-content:center;color:var(--text-muted);transition:all .2s"
                           onmouseover="this.style.borderColor='var(--warning)';this.style.color='var(--warning)'"
                           onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'">
                            <i class="fa-solid fa-pen" style="font-size:11px"></i>
                        </a>
                        <?php endif; ?>
                        <a href="<?= BASE_URL ?>/os/imprimir.php?id=<?= $os['id'] ?>" title="Imprimir PDF" target="_blank"
                           style="width:28px;height:28px;border-radius:7px;border:1px solid var(--border);background:var(--body-bg);display:flex;align-items:center;justify-content:center;color:var(--text-muted);transition:all .2s"
                           onmouseover="this.style.borderColor='var(--success)';this.style.color='var(--success)'"
                           onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'">
                            <i class="fa-solid fa-print" style="font-size:11px"></i>
                        </a>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Paginação -->
    <?php if ($totalPaginas > 1): ?>
    <div style="padding:16px 20px;border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between">
        <span style="font-size:12px;color:var(--text-muted)">Página <?= $pagina ?> de <?= $totalPaginas ?></span>
        <div style="display:flex;gap:4px">
            <?php if ($pagina > 1): ?>
            <a href="?<?= http_build_query(array_merge($_GET,['pagina'=>$pagina-1])) ?>"
               style="width:32px;height:32px;border-radius:8px;border:1px solid var(--border);background:var(--card-bg);display:flex;align-items:center;justify-content:center;font-size:12px;color:var(--text-muted)">
                <i class="fa-solid fa-chevron-left"></i></a>
            <?php endif; ?>
            <?php for ($p=max(1,$pagina-2); $p<=min($totalPaginas,$pagina+2); $p++): ?>
            <a href="?<?= http_build_query(array_merge($_GET,['pagina'=>$p])) ?>"
               style="width:32px;height:32px;border-radius:8px;border:1px solid <?= $p===$pagina?'var(--primary)':'var(--border)'?>;background:<?= $p===$pagina?'var(--primary)':'var(--card-bg)'?>;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:600;color:<?= $p===$pagina?'white':'var(--text-muted)'?>">
                <?= $p ?></a>
            <?php endfor; ?>
            <?php if ($pagina < $totalPaginas): ?>
            <a href="?<?= http_build_query(array_merge($_GET,['pagina'=>$pagina+1])) ?>"
               style="width:32px;height:32px;border-radius:8px;border:1px solid var(--border);background:var(--card-bg);display:flex;align-items:center;justify-content:center;font-size:12px;color:var(--text-muted)">
                <i class="fa-solid fa-chevron-right"></i></a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php
$scriptsExtras = '
<script>
let debounce;
document.getElementById("campoBusca").addEventListener("input",function(){
    clearTimeout(debounce);
    debounce=setTimeout(aplicarFiltros,400);
});
function aplicarFiltros(){
    const p=new URLSearchParams();
    const b=document.getElementById("campoBusca").value.trim();
    const s=document.getElementById("filtroStatus").value;
    const t=document.getElementById("filtroTecnico").value;
    const pr=document.getElementById("filtroPrioridade").value;
    const di=document.getElementById("dataIni").value;
    const df=document.getElementById("dataFim").value;
    if(b)p.set("busca",b);
    if(s)p.set("status",s);
    if(t&&t!="0")p.set("tecnico_id",t);
    if(pr)p.set("prioridade",pr);
    if(di)p.set("data_ini",di);
    if(df)p.set("data_fim",df);
    window.location.href="?"+p.toString();
}
// Máscara data
["dataIni","dataFim"].forEach(id=>{
    document.getElementById(id).addEventListener("input",function(){
        let v=this.value.replace(/\D/g,"").slice(0,8);
        if(v.length>4)v=v.replace(/(\d{2})(\d{2})(\d{0,4})/,"$1/$2/$3");
        else if(v.length>2)v=v.replace(/(\d{2})(\d{0,2})/,"$1/$2");
        this.value=v;
    });
});
</script>';
require_once dirname(__DIR__) . '/includes/footer.php';
?>
