<?php
/**
 * ============================================================
 * DiTech — Dashboard Principal
 * Arquivo: dashboard.php
 * Descrição: Painel de controle com KPIs, gráfico financeiro,
 * OS recentes, agenda do dia, estoque crítico e
 * ranking de técnicos — tudo com dados reais do banco.
 * ============================================================
 */

require_once __DIR__ . '/middleware/session.php';

// Caso o middleware não tenha instanciado, tentamos recuperar a global
if (!isset($auth)) {
    global $auth;
}

// Verifica se a instância existe antes de chamar o método para evitar o Fatal Error
if ($auth) {
    $auth->exigirLogin();
} else {
    die("Erro crítico: Sistema de autenticação não carregado.");
}

$paginaAtual  = 'dashboard';
$tituloPagina = 'Dashboard';
$db           = getDB();

/* ════════════════════════════════════════════════════════════
   KPIs — Cards de resumo
════════════════════════════════════════════════════════════ */

// OS abertas (aberta + em andamento + aguardando)
$osAbertas = (int) $db->query("
    SELECT COUNT(*) FROM ordens_servico
    WHERE status IN ('aberta','em_andamento','aguardando_peca','aguardando_aprovacao')
")->fetchColumn();

// OS abertas semana passada (para calcular variação)
$osSemanaPast = (int) $db->query("
    SELECT COUNT(*) FROM ordens_servico
    WHERE status IN ('aberta','em_andamento','aguardando_peca','aguardando_aprovacao')
      AND data_abertura < DATE_SUB(NOW(), INTERVAL 7 DAY)
")->fetchColumn();

// Receita do mês atual
$receitaMes = (float) $db->query("
    SELECT COALESCE(SUM(valor_pago), 0)
    FROM   contas_receber
    WHERE  MONTH(data_pagamento) = MONTH(CURDATE())
      AND  YEAR(data_pagamento)  = YEAR(CURDATE())
      AND  status = 'paga'
")->fetchColumn();

// Receita mês anterior (para variação %)
$receitaMesAnt = (float) $db->query("
    SELECT COALESCE(SUM(valor_pago), 0)
    FROM   contas_receber
    WHERE  MONTH(data_pagamento) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))
      AND  YEAR(data_pagamento)  = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))
      AND  status = 'paga'
")->fetchColumn();

$varReceita = $receitaMesAnt > 0
    ? round((($receitaMes - $receitaMesAnt) / $receitaMesAnt) * 100, 1)
    : 0;

// Agendamentos de hoje
$agendaHoje = (int) $db->query("
    SELECT COUNT(*) FROM agendamentos
    WHERE DATE(data_inicio) = CURDATE()
      AND status IN ('agendado','confirmado','em_andamento')
")->fetchColumn();

// Agendamentos pendentes (sem confirmação)
$agendaPendentes = (int) $db->query("
    SELECT COUNT(*) FROM agendamentos
    WHERE DATE(data_inicio) = CURDATE()
      AND status = 'agendado'
")->fetchColumn();

// Contas a receber vencidas
$contasVencidas = (float) $db->query("
    SELECT COALESCE(SUM(valor - valor_pago - desconto), 0)
    FROM   contas_receber
    WHERE  status IN ('aberta','parcial')
      AND  data_vencimento < CURDATE()
")->fetchColumn();

$titulos_vencidos = (int) $db->query("
    SELECT COUNT(*) FROM contas_receber
    WHERE  status IN ('aberta','parcial')
      AND  data_vencimento < CURDATE()
")->fetchColumn();

/* ════════════════════════════════════════════════════════════
   GRÁFICO — Receitas e Despesas dos últimos 12 meses
════════════════════════════════════════════════════════════ */
$stmt = $db->query("
    SELECT
        DATE_FORMAT(m, '%b/%y') AS mes_label,
        COALESCE(r.total, 0)    AS receitas,
        COALESCE(p.total, 0)    AS despesas
    FROM (
        SELECT DATE_FORMAT(DATE_SUB(CURDATE(), INTERVAL seq MONTH), '%Y-%m-01') AS m
        FROM (
            SELECT 0 seq UNION SELECT 1 UNION SELECT 2 UNION SELECT 3
            UNION  SELECT 4 UNION SELECT 5 UNION SELECT 6 UNION SELECT 7
            UNION  SELECT 8 UNION SELECT 9 UNION SELECT 10 UNION SELECT 11
        ) s
        ORDER BY m ASC
    ) meses
    LEFT JOIN (
        SELECT DATE_FORMAT(data_pagamento, '%Y-%m-01') AS mes, SUM(valor_pago) AS total
        FROM   contas_receber WHERE status = 'paga'
        GROUP  BY mes
    ) r ON r.mes = meses.m
    LEFT JOIN (
        SELECT DATE_FORMAT(data_pagamento, '%Y-%m-01') AS mes, SUM(valor_pago) AS total
        FROM   contas_pagar WHERE status = 'paga'
        GROUP  BY mes
    ) p ON p.mes = meses.m
");
$dadosGrafico = $stmt->fetchAll();

$labelsGrafico   = array_column($dadosGrafico, 'mes_label');
$receitasGrafico = array_column($dadosGrafico, 'receitas');
$despesasGrafico = array_column($dadosGrafico, 'despesas');

$totalRecebido = array_sum($receitasGrafico);
$totalPago     = array_sum($despesasGrafico);
$saldoLiquido  = $totalRecebido - $totalPago;

/* ════════════════════════════════════════════════════════════
   OS RECENTES (últimas 8)
════════════════════════════════════════════════════════════ */
$osRecentes = $db->query("
    SELECT os.id, os.numero, os.status, os.data_abertura,
           os.problema_relatado, os.equipamento_tipo,
           COALESCE(c.nome, c.razao_social) AS cliente_nome
    FROM   ordens_servico os
    JOIN   clientes c ON c.id = os.cliente_id
    ORDER  BY os.data_abertura DESC
    LIMIT  8
")->fetchAll();

/* ════════════════════════════════════════════════════════════
   AGENDA DO DIA
════════════════════════════════════════════════════════════ */
$agendaDia = $db->query("
    SELECT a.id, a.titulo, a.data_inicio, a.status, a.tipo,
           COALESCE(c.nome, c.razao_social) AS cliente_nome,
           t.nome AS tecnico_nome
    FROM   agendamentos a
    LEFT JOIN clientes  c ON c.id = a.cliente_id
    LEFT JOIN tecnicos  t ON t.id = a.tecnico_id
    WHERE  DATE(a.data_inicio) = CURDATE()
    ORDER  BY a.data_inicio ASC
    LIMIT  6
")->fetchAll();

/* ════════════════════════════════════════════════════════════
   ESTOQUE CRÍTICO (produtos no ou abaixo do mínimo)
════════════════════════════════════════════════════════════ */
$estoqueCritico = $db->query("
    SELECT p.id, p.nome, p.estoque_atual, p.estoque_minimo,
           cp.nome AS categoria
    FROM   produtos p
    JOIN   categorias_produto cp ON cp.id = p.categoria_id
    WHERE  p.estoque_atual <= p.estoque_minimo
      AND  p.ativo = 1
    ORDER  BY (p.estoque_atual / GREATEST(p.estoque_minimo, 1)) ASC
    LIMIT  5
")->fetchAll();

/* ════════════════════════════════════════════════════════════
   TÉCNICOS — OS ativas por técnico
════════════════════════════════════════════════════════════ */
$tecnicos = $db->query("
    SELECT t.id, t.nome, t.especialidade,
           COUNT(os.id) AS total_os
    FROM   tecnicos t
    LEFT JOIN ordens_servico os
           ON os.tecnico_id = t.id
          AND os.status IN ('aberta','em_andamento','aguardando_peca')
    WHERE  t.ativo = 1
    GROUP  BY t.id
    ORDER  BY total_os DESC
    LIMIT  5
")->fetchAll();

/* ════════════════════════════════════════════════════════════
   AÇÕES RÁPIDAS — OS finalizadas hoje
════════════════════════════════════════════════════════════ */
$osFinalizadasHoje = (int) $db->query("
    SELECT COUNT(*) FROM ordens_servico
    WHERE  DATE(data_conclusao) = CURDATE()
      AND  status = 'finalizada'
")->fetchColumn();

// Cores dos avatares para técnicos
$coresTecnico = [
    'linear-gradient(135deg,#3B82F6,#0066FF)',
    'linear-gradient(135deg,#10B981,#059669)',
    'linear-gradient(135deg,#F59E0B,#D97706)',
    'linear-gradient(135deg,#8B5CF6,#7C3AED)',
    'linear-gradient(135deg,#EF4444,#DC2626)',
];

// Iniciais do nome
function iniciais(string $nome): string {
    $p = explode(' ', trim($nome));
    $i = strtoupper(substr($p[0], 0, 1));
    if (count($p) > 1) $i .= strtoupper(substr(end($p), 0, 1));
    return $i;
}

require_once __DIR__ . '/includes/header.php';
?>

<!-- ════════ PAGE HEADER ════════ -->
<div
    style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
    <div class="page-header">
        <div>
            <div class="page-title">Painel de Controle</div>
            <div class="page-subtitle">
                <span class="pulse-dot"></span>
                &nbsp; <?= saudacao() ?>, <strong><?= h(explode(' ', $auth->getNome())[0]) ?></strong>!
                &nbsp;·&nbsp; <?= date('l, d \d\e F \d\e Y') ?>
                <?php if ($osFinalizadasHoje > 0): ?>
                &nbsp;·&nbsp; <span style="color:var(--success)">✓ <?= $osFinalizadasHoje ?> OS
                    finalizada<?= $osFinalizadasHoje > 1 ? 's' : '' ?> hoje</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="page-actions">
            <a href="<?= BASE_URL ?>/relatorios/index.php" class="btn btn-outline">
                <i class="fa-solid fa-file-export"></i> Relatórios
            </a>
            <?php if (pode('os', 'criar')): ?>
            <a href="<?= BASE_URL ?>/os/nova.php" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i> Nova OS
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>


<div style="display:flex;gap:12px;margin-bottom:24px;flex-wrap:wrap">
    <?php if (pode('os', 'criar')): ?>
    <a href="<?= BASE_URL ?>/os/nova.php" class="btn btn-outline">
        <i class="fa-solid fa-screwdriver-wrench" style="color:var(--primary)"></i> Abrir OS
    </a>
    <?php endif; ?>
    <?php if (pode('agendamentos', 'criar')): ?>
    <a href="<?= BASE_URL ?>/agendamentos/novo.php" class="btn btn-outline">
        <i class="fa-solid fa-calendar-plus" style="color:var(--primary)"></i> Agendar
    </a>
    <?php endif; ?>
    <?php if (pode('clientes', 'criar')): ?>
    <a href="<?= BASE_URL ?>/clientes/novo.php" class="btn btn-outline">
        <i class="fa-solid fa-user-plus" style="color:var(--primary)"></i> Novo Cliente
    </a>
    <?php endif; ?>
    <?php if (pode('vendas', 'criar')): ?>
    <a href="<?= BASE_URL ?>/vendas/nova.php" class="btn btn-outline">
        <i class="fa-solid fa-cart-plus" style="color:var(--primary)"></i> Venda Rápida
    </a>
    <?php endif; ?>
    <?php if (pode('contratos', 'criar')): ?>
    <a href="<?= BASE_URL ?>/contratos/novo.php" class="btn btn-outline">
        <i class="fa-solid fa-file-contract" style="color:var(--primary)"></i> Gerar Contrato
    </a>
    <?php endif; ?>
    <?php if (pode('manutencao', 'criar')): ?>
    <a href="<?= BASE_URL ?>/manutencao/index.php?acao=backup" class="btn btn-outline">
        <i class="fa-solid fa-database" style="color:var(--primary)"></i> Backup Agora
    </a>
    <?php endif; ?>
</div>

<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:18px;margin-bottom:24px">

    <div class="card" style="border-top:3px solid var(--primary);cursor:default">
        <div style="padding:20px 22px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
                <span
                    style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted)">OS
                    Abertas</span>
                <div
                    style="width:40px;height:40px;border-radius:11px;background:rgba(0,102,255,.1);display:flex;align-items:center;justify-content:center">
                    <i class="fa-solid fa-screwdriver-wrench" style="color:var(--primary);font-size:16px"></i>
                </div>
            </div>
            <div style="font-size:32px;font-weight:800;letter-spacing:-1px;font-variant-numeric:tabular-nums">
                <?= $osAbertas ?></div>
            <div style="margin-top:8px;font-size:12px;color:var(--text-muted)">
                <?php $diffOS = $osAbertas - $osSemanaPast; ?>
                <?php if ($diffOS > 0): ?>
                <span style="color:var(--warning);font-weight:600"><i class="fa-solid fa-arrow-trend-up"></i>
                    +<?= $diffOS ?></span> esta semana
                <?php elseif ($diffOS < 0): ?>
                <span style="color:var(--success);font-weight:600"><i class="fa-solid fa-arrow-trend-down"></i>
                    <?= $diffOS ?></span> esta semana
                <?php else: ?>
                <span style="color:var(--text-muted)">Sem variação esta semana</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="card" style="border-top:3px solid var(--success);cursor:default">
        <div style="padding:20px 22px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
                <span
                    style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted)">Receita
                    do Mês</span>
                <div
                    style="width:40px;height:40px;border-radius:11px;background:rgba(16,185,129,.1);display:flex;align-items:center;justify-content:center">
                    <i class="fa-solid fa-circle-dollar-to-slot" style="color:var(--success);font-size:16px"></i>
                </div>
            </div>
            <div style="font-size:22px;font-weight:800;letter-spacing:-.5px"><?= moeda($receitaMes) ?></div>
            <div style="margin-top:8px;font-size:12px;color:var(--text-muted)">
                <?php if ($varReceita > 0): ?>
                <span style="color:var(--success);font-weight:600"><i class="fa-solid fa-arrow-trend-up"></i>
                    +<?= $varReceita ?>%</span> vs. mês anterior
                <?php elseif ($varReceita < 0): ?>
                <span style="color:var(--danger);font-weight:600"><i class="fa-solid fa-arrow-trend-down"></i>
                    <?= $varReceita ?>%</span> vs. mês anterior
                <?php else: ?>
                <span style="color:var(--text-muted)">Primeiro registro do mês</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="card" style="border-top:3px solid var(--warning);cursor:default">
        <div style="padding:20px 22px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
                <span
                    style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted)">Agendamentos
                    Hoje</span>
                <div
                    style="width:40px;height:40px;border-radius:11px;background:rgba(245,158,11,.1);display:flex;align-items:center;justify-content:center">
                    <i class="fa-solid fa-calendar-check" style="color:var(--warning);font-size:16px"></i>
                </div>
            </div>
            <div style="font-size:32px;font-weight:800;letter-spacing:-1px"><?= $agendaHoje ?></div>
            <div style="margin-top:8px;font-size:12px;color:var(--text-muted)">
                <?php if ($agendaPendentes > 0): ?>
                <span style="color:var(--warning);font-weight:600"><i class="fa-solid fa-clock"></i>
                    <?= $agendaPendentes ?> sem confirmação</span>
                <?php else: ?>
                <span style="color:var(--success);font-weight:600"><i class="fa-solid fa-check"></i> Todos
                    confirmados</span>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="card" style="border-top:3px solid var(--danger);cursor:default">
        <div style="padding:20px 22px">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:14px">
                <span
                    style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted)">A
                    Receber (venc.)</span>
                <div
                    style="width:40px;height:40px;border-radius:11px;background:rgba(239,68,68,.1);display:flex;align-items:center;justify-content:center">
                    <i class="fa-solid fa-triangle-exclamation" style="color:var(--danger);font-size:16px"></i>
                </div>
            </div>
            <div
                style="font-size:22px;font-weight:800;letter-spacing:-.5px;color:<?= $contasVencidas > 0 ? 'var(--danger)' : 'var(--text-main)' ?>">
                <?= moeda($contasVencidas) ?></div>
            <div style="margin-top:8px;font-size:12px;color:var(--text-muted)">
                <?php if ($titulos_vencidos > 0): ?>
                <span style="color:var(--danger);font-weight:600">
                    <i class="fa-solid fa-circle-exclamation"></i> <?= $titulos_vencidos ?>
                    título<?= $titulos_vencidos > 1 ? 's' : '' ?> vencido<?= $titulos_vencidos > 1 ? 's' : '' ?>
                </span>
                <?php else: ?>
                <span style="color:var(--success);font-weight:600"><i class="fa-solid fa-check"></i> Nenhum título
                    vencido</span>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 340px;gap:20px;margin-bottom:20px">
    <div class="card">
        <div class="card-header">
            <div class="card-title">
                <i class="fa-solid fa-chart-line"></i>
                Receitas vs Despesas — Últimos 12 meses
            </div>
        </div>

        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:0;border-bottom:1px solid var(--border)">
            <div style="padding:14px 20px;border-right:1px solid var(--border)">
                <div
                    style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:5px">
                    Total Recebido</div>
                <div style="font-size:17px;font-weight:800;color:var(--success)"><?= moeda($totalRecebido) ?></div>
            </div>
            <div style="padding:14px 20px;border-right:1px solid var(--border)">
                <div
                    style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:5px">
                    Total Pago</div>
                <div style="font-size:17px;font-weight:800;color:var(--danger)"><?= moeda($totalPago) ?></div>
            </div>
            <div style="padding:14px 20px">
                <div
                    style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:5px">
                    Saldo Líquido</div>
                <div
                    style="font-size:17px;font-weight:800;color:<?= $saldoLiquido >= 0 ? 'var(--primary)' : 'var(--danger)' ?>">
                    <?= moeda($saldoLiquido) ?></div>
            </div>
        </div>

        <div style="padding:20px 22px;height:220px;position:relative">
            <canvas id="graficoFinanceiro"></canvas>
        </div>

        <div style="display:flex;gap:20px;padding:12px 22px;border-top:1px solid var(--border)">
            <div style="display:flex;align-items:center;gap:7px;font-size:12px;color:var(--text-muted)">
                <div style="width:12px;height:12px;border-radius:3px;background:var(--primary)"></div> Receitas
            </div>
            <div style="display:flex;align-items:center;gap:7px;font-size:12px;color:var(--text-muted)">
                <div style="width:12px;height:12px;border-radius:3px;background:var(--danger);opacity:.7"></div>
                Despesas
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-calendar-day"></i> Agenda de Hoje</div>
            <a class="card-action" href="<?= BASE_URL ?>/agendamentos/index.php">Ver todos</a>
        </div>

        <?php if (empty($agendaDia)): ?>
        <div style="padding:40px 20px;text-align:center;color:var(--text-muted)">
            <i class="fa-regular fa-calendar-check"
                style="font-size:32px;display:block;margin-bottom:10px;opacity:.4"></i>
            Nenhum agendamento para hoje
        </div>
        <?php else: ?>
        <?php foreach ($agendaDia as $ag): ?>
        <div style="display:flex;gap:14px;padding:13px 20px;border-bottom:1px solid var(--border);cursor:pointer;transition:background .2s"
            onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background=''"
            onclick="window.location='<?= BASE_URL ?>/agendamentos/ver.php?id=<?= $ag['id'] ?>'">
            <div style="display:flex;flex-direction:column;align-items:center;min-width:46px">
                <div
                    style="font-size:13px;font-weight:700;font-family:'JetBrains Mono',monospace;color:var(--text-main)">
                    <?= date('H:i', strtotime($ag['data_inicio'])) ?></div>
                <div style="width:2px;flex:1;background:var(--border);margin-top:4px;min-height:14px"></div>
            </div>
            <div style="flex:1;min-width:0">
                <div
                    style="font-size:13px;font-weight:600;color:var(--text-main);white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                    <?= h($ag['titulo']) ?></div>
                <div style="font-size:11px;color:var(--text-muted);margin-top:2px">
                    <i class="fa-solid fa-user-gear"></i>
                    <?= h($ag['tecnico_nome'] ?? 'Sem técnico') ?>
                </div>
            </div>
            <?php
            $corAg = match($ag['status']) {
                'confirmado'   => 'var(--success)',
                'em_andamento' => 'var(--warning)',
                'cancelado'    => 'var(--danger)',
                default        => 'var(--info)',
            };
            ?>
            <div style="width:8px;height:8px;border-radius:50%;background:<?= $corAg ?>;margin-top:5px;flex-shrink:0">
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:20px">
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-clock-rotate-left"></i> OS Recentes</div>
            <a class="card-action" href="<?= BASE_URL ?>/os/index.php">Ver todas</a>
        </div>

        <?php if (empty($osRecentes)): ?>
        <div style="padding:40px 20px;text-align:center;color:var(--text-muted)">
            <i class="fa-solid fa-screwdriver-wrench"
                style="font-size:32px;display:block;margin-bottom:10px;opacity:.4"></i>
            Nenhuma OS cadastrada
        </div>
        <?php else: ?>
        <?php foreach ($osRecentes as $os): ?>
        <div style="display:flex;align-items:center;gap:12px;padding:11px 20px;border-bottom:1px solid var(--border);cursor:pointer;transition:background .2s"
            onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background=''"
            onclick="window.location='<?= BASE_URL ?>/os/ver.php?id=<?= $os['id'] ?>'">
            <span
                style="font-size:10px;font-weight:700;font-family:'JetBrains Mono',monospace;color:var(--primary);background:rgba(0,102,255,.08);padding:3px 7px;border-radius:5px;white-space:nowrap"><?= h($os['numero']) ?></span>
            <div style="flex:1;min-width:0">
                <div
                    style="font-size:12px;font-weight:600;color:var(--text-main);white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                    <?= h($os['cliente_nome']) ?></div>
                <div
                    style="font-size:11px;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                    <?= h(truncar($os['problema_relatado'], 40)) ?></div>
            </div>
            <?= badgeOS($os['status']) ?>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title">
                <i class="fa-solid fa-triangle-exclamation" style="color:var(--danger)"></i>
                Estoque Crítico
            </div>
            <a class="card-action" href="<?= BASE_URL ?>/produtos/index.php">Ver estoque</a>
        </div>

        <?php if (empty($estoqueCritico)): ?>
        <div style="padding:40px 20px;text-align:center;color:var(--text-muted)">
            <i class="fa-solid fa-boxes-stacked" style="font-size:32px;display:block;margin-bottom:10px;opacity:.4"></i>
            Estoque dentro do normal!
        </div>
        <?php else: ?>
        <div style="padding:8px 20px">
            <?php foreach ($estoqueCritico as $prod):
            $perc = $prod['estoque_minimo'] > 0
                ? min(100, round(($prod['estoque_atual'] / $prod['estoque_minimo']) * 100))
                : 0;
            $corBarra = $prod['estoque_atual'] <= 0 ? 'var(--danger)' : ($perc < 50 ? 'var(--warning)' : 'var(--info)');
        ?>
            <div style="padding:11px 0;border-bottom:1px solid var(--border)">
                <div style="display:flex;align-items:center;gap:10px">
                    <div
                        style="width:34px;height:34px;background:rgba(239,68,68,.1);border-radius:9px;display:flex;align-items:center;justify-content:center;flex-shrink:0">
                        <i class="fa-solid fa-box" style="color:var(--danger);font-size:14px"></i>
                    </div>
                    <div style="flex:1;min-width:0">
                        <div
                            style="font-size:12px;font-weight:600;color:var(--text-main);white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                            <?= h($prod['nome']) ?></div>
                        <div style="font-size:11px;color:var(--danger);font-weight:600;margin-top:1px">
                            <?= $prod['estoque_atual'] <= 0 ? 'Zerado' : 'Restam ' . $prod['estoque_atual'] ?> · Mín:
                            <?= $prod['estoque_minimo'] ?>
                        </div>
                        <div
                            style="height:4px;background:var(--border);border-radius:2px;margin-top:5px;overflow:hidden">
                            <div
                                style="height:100%;width:<?= $perc ?>%;background:<?= $corBarra ?>;border-radius:2px;transition:width .5s">
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-user-gear"></i> Técnicos — OS Ativas</div>
            <a class="card-action" href="<?= BASE_URL ?>/tecnicos/index.php">Detalhes</a>
        </div>

        <?php if (empty($tecnicos)): ?>
        <div style="padding:40px 20px;text-align:center;color:var(--text-muted)">
            <i class="fa-solid fa-user-slash" style="font-size:32px;display:block;margin-bottom:10px;opacity:.4"></i>
            Nenhum técnico cadastrado
        </div>
        <?php else: ?>
        <div style="padding:8px 20px">
            <?php foreach ($tecnicos as $i => $tec): ?>
            <div style="display:flex;align-items:center;gap:12px;padding:11px 0;border-bottom:1px solid var(--border)">
                <div
                    style="width:36px;height:36px;border-radius:50%;background:<?= $coresTecnico[$i % count($coresTecnico)] ?>;display:flex;align-items:center;justify-content:center;color:white;font-weight:700;font-size:12px;flex-shrink:0">
                    <?= iniciais($tec['nome']) ?>
                </div>
                <div style="flex:1;min-width:0">
                    <div style="font-size:13px;font-weight:600;color:var(--text-main)"><?= h($tec['nome']) ?></div>
                    <div style="font-size:11px;color:var(--text-muted);margin-top:1px">
                        <?= h($tec['especialidade'] ?? '—') ?></div>
                </div>
                <span
                    style="font-size:12px;font-weight:700;color:var(--primary);background:rgba(0,102,255,.08);padding:3px 10px;border-radius:20px;white-space:nowrap">
                    <?= $tec['total_os'] ?> OS
                </span>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>


<?php
// Script do gráfico (Chart.js via CDN)
$scriptsExtras = '
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
(function() {
    const labels    = ' . json_encode($labelsGrafico) . ';
    const receitas  = ' . json_encode(array_map('floatval', $receitasGrafico)) . ';
    const despesas  = ' . json_encode(array_map('floatval', $despesasGrafico)) . ';

    const style   = getComputedStyle(document.documentElement);
    const primary = style.getPropertyValue("--primary").trim()   || "#0066FF";
    const danger  = style.getPropertyValue("--danger").trim()    || "#EF4444";
    const border  = style.getPropertyValue("--border").trim()    || "#E2E8F8";
    const textMuted = style.getPropertyValue("--text-muted").trim() || "#6B7A99";

    new Chart(document.getElementById("graficoFinanceiro"), {
        type: "bar",
        data: {
            labels,
            datasets: [
                {
                    label: "Receitas",
                    data: receitas,
                    backgroundColor: primary + "CC",
                    borderColor: primary,
                    borderWidth: 1,
                    borderRadius: 5,
                    borderSkipped: false,
                },
                {
                    label: "Despesas",
                    data: despesas,
                    backgroundColor: danger + "88",
                    borderColor: danger,
                    borderWidth: 1,
                    borderRadius: 5,
                    borderSkipped: false,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: "index", intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: ctx => " R$ " + ctx.parsed.y.toLocaleString("pt-BR", { minimumFractionDigits: 2 })
                    }
                }
            },
            scales: {
                x: {
                    grid: { color: border },
                    ticks: { color: textMuted, font: { family: "Sora", size: 10 } }
                },
                y: {
                    grid: { color: border },
                    ticks: {
                        color: textMuted,
                        font: { family: "JetBrains Mono", size: 10 },
                        callback: v => "R$ " + v.toLocaleString("pt-BR")
                    }
                }
            }
        }
    });
})();
</script>';

require_once __DIR__ . '/includes/footer.php';
?>