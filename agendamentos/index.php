<?php
/**
 * ============================================================
 *  DiTech — Agendamentos: Listagem + Calendário
 *  Arquivo: agendamentos/index.php
 * ============================================================
 */
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('agendamentos', 'visualizar');

$paginaAtual  = 'agendamentos';
$tituloPagina = 'Agendamentos';
$db           = getDB();

// ── Mês/Ano do calendário ────────────────────────────────────
$mes  = (int)input('mes',  'GET', date('n'));
$ano  = (int)input('ano',  'GET', date('Y'));
$mes  = max(1, min(12, $mes));
$ano  = max(2020, min(2040, $ano));

$mesPrev = $mes === 1  ? 12 : $mes - 1;
$anoPrev = $mes === 1  ? $ano - 1 : $ano;
$mesProx = $mes === 12 ? 1  : $mes + 1;
$anoProx = $mes === 12 ? $ano + 1 : $ano;

// ── Filtros da lista ─────────────────────────────────────────
$busca      = input('busca',     'GET', '');
$status     = input('status',    'GET', '');
$tecnico_id = (int)input('tecnico_id', 'GET', 0);
$vista      = input('vista',     'GET', 'lista'); // lista | calendario

// ── Agendamentos do mês (para o calendário) ──────────────────
$inicioMes = sprintf('%04d-%02d-01', $ano, $mes);
$fimMes    = date('Y-m-t', strtotime($inicioMes));

$agMes = $db->prepare("
    SELECT a.id, a.titulo, a.status, a.tipo,
           DATE(a.data_inicio) AS dia,
           TIME(a.data_inicio) AS hora,
           COALESCE(c.nome, c.razao_social) AS cliente_nome,
           t.nome AS tecnico_nome
    FROM   agendamentos a
    LEFT JOIN clientes c ON c.id = a.cliente_id
    LEFT JOIN tecnicos t ON t.id = a.tecnico_id
    WHERE  a.data_inicio BETWEEN :ini AND :fim
    ORDER  BY a.data_inicio ASC
");
$agMes->execute([':ini' => $inicioMes . ' 00:00:00', ':fim' => $fimMes . ' 23:59:59']);
$agendamentosMes = $agMes->fetchAll();

// Agrupa por dia para o calendário
$agPorDia = [];
foreach ($agendamentosMes as $ag) {
    $agPorDia[$ag['dia']][] = $ag;
}

// ── Lista paginada ───────────────────────────────────────────
$where  = ['1=1'];
$params = [];

if ($busca !== '') {
    $where[]        = "(a.titulo LIKE :busca OR c.nome LIKE :busca OR c.razao_social LIKE :busca)";
    $params[':busca'] = "%{$busca}%";
}
if ($status !== '') {
    $where[]          = "a.status = :status";
    $params[':status']= $status;
}
if ($tecnico_id > 0) {
    $where[]              = "a.tecnico_id = :tid";
    $params[':tid']       = $tecnico_id;
}

$pagina    = max(1, (int)input('pagina','GET',1));
$porPagina = 12;
$offset    = ($pagina - 1) * $porPagina;

$sqlBase = "FROM agendamentos a
            LEFT JOIN clientes c ON c.id = a.cliente_id
            LEFT JOIN tecnicos t ON t.id = a.tecnico_id
            WHERE " . implode(' AND ', $where);

$total = (int)$db->prepare("SELECT COUNT(*) {$sqlBase}")->execute($params) ?
         $db->prepare("SELECT COUNT(*) {$sqlBase}")->execute($params) || true : 0;
$stmtC = $db->prepare("SELECT COUNT(*) {$sqlBase}");
$stmtC->execute($params);
$totalRegistros = (int)$stmtC->fetchColumn();
$totalPaginas   = (int)ceil($totalRegistros / $porPagina);

$stmtL = $db->prepare("
    SELECT a.id, a.titulo, a.status, a.tipo, a.data_inicio, a.data_fim,
           COALESCE(c.nome, c.razao_social) AS cliente_nome,
           t.nome AS tecnico_nome
    {$sqlBase}
    ORDER BY a.data_inicio DESC
    LIMIT :lim OFFSET :off
");
foreach ($params as $k => $v) $stmtL->bindValue($k, $v);
$stmtL->bindValue(':lim', $porPagina, PDO::PARAM_INT);
$stmtL->bindValue(':off', $offset,    PDO::PARAM_INT);
$stmtL->execute();
$lista = $stmtL->fetchAll();

// KPIs
$kpis = $db->query("
    SELECT
        SUM(DATE(data_inicio)=CURDATE() AND status IN ('agendado','confirmado','em_andamento')) AS hoje,
        SUM(status='agendado')    AS pendentes,
        SUM(status='confirmado')  AS confirmados,
        SUM(DATE(data_inicio)<CURDATE() AND status NOT IN ('realizado','cancelado')) AS atrasados
    FROM agendamentos
")->fetch();

// Técnicos para filtro
$tecnicos = $db->query("SELECT id, nome FROM tecnicos WHERE ativo=1 ORDER BY nome")->fetchAll();

// Nomes dos meses em PT-BR
$mesesNome = ['','Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
$diasSemana = ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb'];

// Dias do calendário
$primeiroDia     = (int)date('w', strtotime($inicioMes)); // 0=Dom
$totalDiasMes    = (int)date('t', strtotime($inicioMes));

$corStatus = [
    'agendado'   => ['background:rgba(6,182,212,.15)',   'color:var(--info)'],
    'confirmado' => ['background:rgba(16,185,129,.15)',  'color:var(--success)'],
    'em_andamento'=>['background:rgba(245,158,11,.15)', 'color:var(--warning)'],
    'realizado'  => ['background:rgba(107,114,153,.12)','color:var(--text-muted)'],
    'cancelado'  => ['background:rgba(239,68,68,.12)',  'color:var(--danger)'],
];

require_once dirname(__DIR__) . '/includes/header.php';
?>


    
<!-- PAGE HEADER -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
    <div class="page-header">
        <div>
            <div class="page-title">Agendamentos</div>
            <div class="page-subtitle">Gerencie visitas, suporte e entregas</div>
        </div>
        <div class="page-actions">
            <!-- Alternador de vista -->
            <div style="display:flex;border:1.5px solid var(--border);border-radius:10px;overflow:hidden">
                <a href="?<?= http_build_query(array_merge($_GET,['vista'=>'lista'])) ?>"
                   style="padding:8px 16px;font-size:12px;font-weight:600;background:<?= $vista==='lista'?'var(--primary)':'var(--card-bg)' ?>;color:<?= $vista==='lista'?'white':'var(--text-muted)' ?>;transition:all .2s">
                    <i class="fa-solid fa-list"></i> Lista
                </a>
                <a href="?<?= http_build_query(array_merge($_GET,['vista'=>'calendario'])) ?>"
                   style="padding:8px 16px;font-size:12px;font-weight:600;background:<?= $vista==='calendario'?'var(--primary)':'var(--card-bg)' ?>;color:<?= $vista==='calendario'?'white':'var(--text-muted)' ?>;transition:all .2s">
                    <i class="fa-solid fa-calendar-days"></i> Calendário
                </a>
            </div>
            <?php if (pode('agendamentos','criar')): ?>
            <a href="<?= BASE_URL ?>/agendamentos/novo.php" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Novo Agendamento
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- KPI CARDS -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:24px">
<?php foreach ([
    ['Hoje',        $kpis['hoje']??0,       'fa-calendar-day',   'var(--primary)', 'rgba(0,102,255,.1)'],
    ['Pendentes',   $kpis['pendentes']??0,  'fa-clock',          'var(--warning)', 'rgba(245,158,11,.1)'],
    ['Confirmados', $kpis['confirmados']??0,'fa-circle-check',   'var(--success)', 'rgba(16,185,129,.1)'],
    ['Atrasados',   $kpis['atrasados']??0,  'fa-triangle-exclamation','var(--danger)','rgba(239,68,68,.1)'],
] as [$lbl,$val,$ico,$cor,$bg]): ?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-sm);padding:16px 18px">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
        <span style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted)"><?= $lbl ?></span>
        <div style="width:32px;height:32px;border-radius:9px;background:<?= $bg ?>;display:flex;align-items:center;justify-content:center">
            <i class="fa-solid <?= $ico ?>" style="color:<?= $cor ?>;font-size:13px"></i>
        </div>
    </div>
    <div style="font-size:28px;font-weight:800;color:<?= $val>0&&$lbl==='Atrasados'?'var(--danger)':'var(--text-main)' ?>;letter-spacing:-1px"><?= $val ?></div>
</div>
<?php endforeach; ?>
</div>

<?php if ($vista === 'calendario'): ?>
<!-- ══════════════════════════════════════════════════════
     VISTA: CALENDÁRIO
════════════════════════════════════════════════════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">

    <!-- Header do calendário -->
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between">
        <a href="?vista=calendario&mes=<?= $mesPrev ?>&ano=<?= $anoPrev ?>"
           style="width:34px;height:34px;border-radius:9px;border:1px solid var(--border);display:flex;align-items:center;justify-content:center;color:var(--text-muted);transition:all .2s"
           onmouseover="this.style.borderColor='var(--primary)';this.style.color='var(--primary)'"
           onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'">
            <i class="fa-solid fa-chevron-left" style="font-size:12px"></i>
        </a>
        <div style="text-align:center">
            <div style="font-size:18px;font-weight:800;color:var(--text-main)"><?= $mesesNome[$mes] ?></div>
            <div style="font-size:12px;color:var(--text-muted)"><?= $ano ?></div>
        </div>
        <a href="?vista=calendario&mes=<?= $mesProx ?>&ano=<?= $anoProx ?>"
           style="width:34px;height:34px;border-radius:9px;border:1px solid var(--border);display:flex;align-items:center;justify-content:center;color:var(--text-muted);transition:all .2s"
           onmouseover="this.style.borderColor='var(--primary)';this.style.color='var(--primary)'"
           onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'">
            <i class="fa-solid fa-chevron-right" style="font-size:12px"></i>
        </a>
    </div>

    <!-- Dias da semana -->
    <div style="display:grid;grid-template-columns:repeat(7,1fr);border-bottom:1px solid var(--border)">
        <?php foreach ($diasSemana as $i => $ds): ?>
        <div style="padding:10px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:<?= $i===0||$i===6?'var(--danger)':'var(--text-muted)' ?>;background:var(--body-bg)">
            <?= $ds ?>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Grid de dias -->
    <div style="display:grid;grid-template-columns:repeat(7,1fr)">
        <!-- Dias vazios antes do primeiro -->
        <?php for ($i = 0; $i < $primeiroDia; $i++): ?>
        <div style="min-height:100px;border-right:1px solid var(--border);border-bottom:1px solid var(--border);background:var(--body-bg);opacity:.4"></div>
        <?php endfor; ?>

        <!-- Dias do mês -->
        <?php for ($dia = 1; $dia <= $totalDiasMes; $dia++):
            $dataKey  = sprintf('%04d-%02d-%02d', $ano, $mes, $dia);
            $ags      = $agPorDia[$dataKey] ?? [];
            $hoje     = $dataKey === date('Y-m-d');
            $semana   = (int)date('w', strtotime($dataKey));
            $fimSem   = $semana === 0 || $semana === 6;
            $col      = ($primeiroDia + $dia - 1) % 7;
            $ultimaCol= $col === 6;
        ?>
        <div style="min-height:100px;<?= !$ultimaCol?'border-right:1px solid var(--border);':'' ?>border-bottom:1px solid var(--border);padding:6px;position:relative;background:<?= $hoje?'rgba(0,102,255,.04)':'var(--card-bg)' ?>;transition:background .2s"
             onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background='<?= $hoje?'rgba(0,102,255,.04)':'var(--card-bg)' ?>'">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:4px">
                <span style="font-size:13px;font-weight:<?= $hoje?'800':'600' ?>;color:<?= $hoje?'var(--primary)':($fimSem?'var(--danger)':'var(--text-main)') ?>;<?= $hoje?'background:var(--primary);color:white;width:22px;height:22px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:11px;':'' ?>">
                    <?= $dia ?>
                </span>
                <?php if (!empty($ags)): ?>
                <a href="<?= BASE_URL ?>/agendamentos/novo.php?data=<?= $dataKey ?>" style="color:var(--primary);font-size:11px;opacity:.6" title="Agendar neste dia">+</a>
                <?php endif; ?>
            </div>
            <!-- Eventos do dia -->
            <?php foreach (array_slice($ags, 0, 3) as $ag):
                [$bg2,$fg2] = $corStatus[$ag['status']] ?? ['background:rgba(0,102,255,.1)','color:var(--primary)'];
            ?>
            <a href="<?= BASE_URL ?>/agendamentos/ver.php?id=<?= $ag['id'] ?>"
               style="display:block;<?= $bg2 ?>;<?= $fg2 ?>;border-radius:6px;padding:2px 6px;font-size:10px;font-weight:600;margin-bottom:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;cursor:pointer"
               title="<?= h($ag['titulo']) ?> — <?= h($ag['cliente_nome']) ?>">
                <?= substr($ag['hora'],0,5) ?> <?= h(truncar($ag['titulo'],20)) ?>
            </a>
            <?php endforeach; ?>
            <?php if (count($ags) > 3): ?>
            <div style="font-size:10px;color:var(--text-muted);padding:1px 4px">+<?= count($ags)-3 ?> mais</div>
            <?php endif; ?>
        </div>
        <?php endfor; ?>

        <!-- Células vazias para completar a última semana -->
        <?php
        $totalCelulas = $primeiroDia + $totalDiasMes;
        $restante     = $totalCelulas % 7;
        if ($restante > 0):
            for ($i = $restante; $i < 7; $i++):
        ?>
        <div style="min-height:100px;border-right:1px solid var(--border);border-bottom:1px solid var(--border);background:var(--body-bg);opacity:.4"></div>
        <?php
            endfor;
        endif;
        ?>
    </div>

    <!-- Legenda -->
    <div style="padding:14px 22px;border-top:1px solid var(--border);display:flex;gap:16px;flex-wrap:wrap">
        <?php foreach (['agendado'=>'Agendado','confirmado'=>'Confirmado','em_andamento'=>'Em andamento','realizado'=>'Realizado','cancelado'=>'Cancelado'] as $s=>$l):
            [$bg3,$fg3] = $corStatus[$s];
        ?>
        <div style="display:flex;align-items:center;gap:6px;font-size:11px;color:var(--text-muted)">
            <div style="width:12px;height:12px;border-radius:3px;<?= $bg3 ?>"></div> <?= $l ?>
        </div>
        <?php endforeach; ?>
    </div>
</div>

<?php else: ?>
<!-- ══════════════════════════════════════════════════════
     VISTA: LISTA
════════════════════════════════════════════════════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">

    <!-- Filtros -->
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px;flex-wrap:wrap">
        <div style="display:flex;align-items:center;gap:8px;background:var(--body-bg);border:1.5px solid var(--border);border-radius:10px;padding:8px 13px;flex:1;min-width:180px"
             onfocusin="this.style.borderColor='var(--primary)'" onfocusout="this.style.borderColor='var(--border)'">
            <i class="fa-solid fa-magnifying-glass" style="color:var(--text-muted);font-size:12px"></i>
            <input type="text" id="campoBusca" value="<?= h($busca) ?>" placeholder="Buscar por título ou cliente..."
                   style="border:none;background:none;outline:none;font-family:'Sora',sans-serif;font-size:13px;color:var(--text-main);width:100%">
        </div>

        <select id="filtroStatus" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);cursor:pointer;outline:none">
            <option value="">📋Todos os status</option>
            <option value="agendado"    <?= $status==='agendado'   ?'selected':''?>>📅Agendado</option>
            <option value="confirmado"  <?= $status==='confirmado' ?'selected':''?>>✅Confirmado</option>
            <option value="em_andamento"<?= $status==='em_andamento'?'selected':''?>>⏳Em andamento</option>
            <option value="realizado"   <?= $status==='realizado'  ?'selected':''?>>🟢Realizado</option>
            <option value="cancelado"   <?= $status==='cancelado'  ?'selected':''?>>❌Cancelado</option>
        </select>

        <select id="filtroTecnico" style="padding:9px 12px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:12px;color:var(--text-main);cursor:pointer;outline:none">
            <option value="0">Todos os técnicos</option>
            <?php foreach ($tecnicos as $t): ?>
            <option value="<?= $t['id'] ?>" <?= $tecnico_id==$t['id']?'selected':''?>><?= h($t['nome']) ?></option>
            <?php endforeach; ?>
        </select>

        <span style="font-size:12px;color:var(--text-muted);margin-left:auto"><?= $totalRegistros ?> registro<?= $totalRegistros!==1?'s':''?></span>
    </div>

    <!-- Cards de agendamento (layout de cards, não tabela) -->
    <?php if (empty($lista)): ?>
    <div style="padding:50px;text-align:center;color:var(--text-muted)">
        <i class="fa-solid fa-calendar-xmark" style="font-size:36px;display:block;margin-bottom:12px;opacity:.3"></i>
        Nenhum agendamento encontrado.
    </div>
    <?php else: ?>
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:0;border-top:none">
        <?php foreach ($lista as $i => $ag):
            [$bgC,$fgC] = $corStatus[$ag['status']] ?? ['background:rgba(0,102,255,.1)','color:var(--primary)'];
            $col        = $i % 3;
            $borderR    = $col < 2 ? 'border-right:1px solid var(--border);' : '';
        ?>
        <div style="padding:18px 20px;border-bottom:1px solid var(--border);<?= $borderR ?>cursor:pointer;transition:background .2s;position:relative"
             onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background=''"
             onclick="window.location='<?= BASE_URL ?>/agendamentos/ver.php?id=<?= $ag['id'] ?>'">

            <!-- Badge status -->
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
                <span style="font-size:10px;font-weight:700;padding:3px 10px;border-radius:20px;<?= $bgC ?>;<?= $fgC ?>">
                    <?= ucfirst(str_replace('_',' ',$ag['status'])) ?>
                </span>
                <span style="font-size:10px;color:var(--text-muted);font-family:'JetBrains Mono',monospace">
                    <?= date('d/m H:i', strtotime($ag['data_inicio'])) ?>
                </span>
            </div>

            <!-- Título -->
            <div style="font-size:14px;font-weight:700;color:var(--text-main);margin-bottom:6px;line-height:1.3">
                <?= h(truncar($ag['titulo'], 50)) ?>
            </div>

            <!-- Cliente + Técnico -->
            <div style="font-size:12px;color:var(--text-muted);display:flex;flex-direction:column;gap:3px">
                <?php if ($ag['cliente_nome']): ?>
                <div><i class="fa-solid fa-user" style="width:14px;color:var(--primary);opacity:.6"></i> <?= h($ag['cliente_nome']) ?></div>
                <?php endif; ?>
                <?php if ($ag['tecnico_nome']): ?>
                <div><i class="fa-solid fa-user-gear" style="width:14px;color:var(--primary);opacity:.6"></i> <?= h($ag['tecnico_nome']) ?></div>
                <?php endif; ?>
            </div>

            <!-- Tipo -->
            <div style="margin-top:10px">
                <?php
                $tipoLabel = [
                    'visita'          => ['fa-car','Visita técnica'],
                    'suporte_remoto'  => ['fa-desktop','Suporte remoto'],
                    'entrega'         => ['fa-box','Entrega'],
                    'coleta'          => ['fa-truck','Coleta'],
                    'reuniao'         => ['fa-handshake','Reunião'],
                    'outro'           => ['fa-calendar','Outro'],
                ];
                [$tipoIco, $tipoNome] = $tipoLabel[$ag['tipo']] ?? ['fa-calendar','Outro'];
                ?>
                <span style="font-size:11px;color:var(--text-muted);background:var(--body-bg);padding:3px 9px;border-radius:6px;border:1px solid var(--border)">
                    <i class="fa-solid <?= $tipoIco ?>"></i> <?= $tipoNome ?>
                </span>
            </div>

            <!-- Ações rápidas -->
            <div style="position:absolute;top:14px;right:14px;display:flex;gap:5px" onclick="event.stopPropagation()">
                <?php if (pode('agendamentos','editar') && !in_array($ag['status'],['realizado','cancelado'])): ?>
                <a href="<?= BASE_URL ?>/agendamentos/editar.php?id=<?= $ag['id'] ?>" title="Editar"
                   style="width:26px;height:26px;border-radius:7px;border:1px solid var(--border);background:var(--card-bg);display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:11px"
                   onmouseover="this.style.borderColor='var(--warning)';this.style.color='var(--warning)'"
                   onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'">
                    <i class="fa-solid fa-pen"></i>
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Paginação -->
    <?php if ($totalPaginas > 1): ?>
    <div style="padding:16px 22px;border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between">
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
    <?php endif; ?>
</div>
<?php endif; ?>

<?php
$scriptsExtras = '
<script>
let debounce;
document.getElementById("campoBusca")?.addEventListener("input",function(){
    clearTimeout(debounce);
    debounce=setTimeout(aplicarFiltros,400);
});
document.getElementById("filtroStatus")?.addEventListener("change",aplicarFiltros);
document.getElementById("filtroTecnico")?.addEventListener("change",aplicarFiltros);

function aplicarFiltros(){
    const p = new URLSearchParams(window.location.search);
    const b = document.getElementById("campoBusca")?.value.trim();
    const s = document.getElementById("filtroStatus")?.value;
    const t = document.getElementById("filtroTecnico")?.value;
    if(b) p.set("busca",b); else p.delete("busca");
    if(s) p.set("status",s); else p.delete("status");
    if(t&&t!="0") p.set("tecnico_id",t); else p.delete("tecnico_id");
    p.delete("pagina");
    window.location.href = "?" + p.toString();
}
</script>';
require_once dirname(__DIR__) . '/includes/footer.php';
?>
