<?php
require_once dirname(__DIR__) . '/middleware/session.php';
require_once __DIR__ . '/helpers.php';

$paginaAtual  = 'fin_dashboard';
$tituloPagina = 'Dashboard Financeiro';
$db = getDB();

// ── Totais a receber (pendentes) ──────────────────────────────
$totRec = $db->query("
    SELECT
        COALESCE(SUM(CASE WHEN status='aberta'  THEN valor-valor_pago END), 0) aberta,
        COALESCE(SUM(CASE WHEN status='parcial' THEN valor-valor_pago END), 0) parcial,
        COALESCE(SUM(CASE WHEN status='vencida' THEN valor-valor_pago END), 0) vencida_rec,
        COALESCE(SUM(CASE WHEN status='paga'    THEN valor_pago       END), 0) recebido
    FROM contas_receber WHERE status != 'cancelada'
")->fetch();

// ── Totais a pagar (pendentes) ────────────────────────────────
$totPag = $db->query("
    SELECT
        COALESCE(SUM(CASE WHEN status='aberta'  THEN valor-valor_pago END), 0) aberta,
        COALESCE(SUM(CASE WHEN status='parcial' THEN valor-valor_pago END), 0) parcial,
        COALESCE(SUM(CASE WHEN status='vencida' THEN valor-valor_pago END), 0) vencida_pag,
        COALESCE(SUM(CASE WHEN status='paga'    THEN valor_pago       END), 0) pago
    FROM contas_pagar WHERE status != 'cancelada'
")->fetch();

// ── Saldo bancário ────────────────────────────────────────────
$saldoBancos = (float) $db->query(
    "SELECT COALESCE(SUM(saldo_atual),0) FROM fin_contas_bancarias WHERE ativo=1"
)->fetchColumn();

// ── Projeção 30 dias ──────────────────────────────────────────
$proj = $db->query("
    SELECT
        (SELECT COALESCE(SUM(valor-valor_pago),0) FROM contas_receber
         WHERE status IN ('aberta','parcial','vencida')
         AND data_vencimento BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 30 DAY)
        ) entradas,
        (SELECT COALESCE(SUM(valor-valor_pago),0) FROM contas_pagar
         WHERE status IN ('aberta','parcial','vencida')
         AND data_vencimento BETWEEN CURDATE() AND DATE_ADD(CURDATE(),INTERVAL 30 DAY)
        ) saidas
")->fetch();
$proj['saldo'] = $proj['entradas'] - $proj['saidas'];

// ── Gráfico mensal — usa view_financeiro_mensal nativa ────────
$fluxoMensal = $db->query("
    SELECT mes_ano, tipo,
           SUM(valor_previsto) previsto,
           SUM(valor_recebido) recebido
    FROM view_financeiro_mensal
    WHERE mes_ano LIKE '" . date('Y') . "-%'
    GROUP BY mes_ano, tipo
    ORDER BY mes_ano
")->fetchAll();

// Estrutura por mês
$mesesLabels = ['Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'];
$dadosMes    = array_fill(1, 12, ['entradas'=>0,'saidas'=>0]);
foreach ($fluxoMensal as $f) {
    $mes = (int) substr($f['mes_ano'], 5, 2);
    if ($f['tipo'] === 'receber') $dadosMes[$mes]['entradas'] += $f['recebido'];
    else                          $dadosMes[$mes]['saidas']   += $f['recebido'];
}

// ── Vencimentos próximos 7 dias — Receber ────────────────────
$venc7Rec = $db->query("
    SELECT cr.id, cr.data_vencimento, cr.valor, cr.valor_pago, cr.descricao,
           cr.parcela_numero, cr.parcela_total,
           COALESCE(cl.nome, cl.razao_social) cliente_nome
    FROM contas_receber cr
    LEFT JOIN clientes cl ON cl.id = cr.cliente_id
    WHERE cr.status IN ('aberta','parcial','vencida')
    AND cr.data_vencimento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    ORDER BY cr.data_vencimento LIMIT 6
")->fetchAll();

// ── Vencimentos próximos 7 dias — Pagar ──────────────────────
$venc7Pag = $db->query("
    SELECT cp.id, cp.data_vencimento, cp.valor, cp.valor_pago, cp.descricao,
           cp.parcela_numero, cp.parcela_total,
           f.nome_exibicao fornecedor_nome
    FROM contas_pagar cp
    LEFT JOIN fornecedores f ON f.id = cp.fornecedor_id
    WHERE cp.status IN ('aberta','parcial','vencida')
    AND cp.data_vencimento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
    ORDER BY cp.data_vencimento LIMIT 6
")->fetchAll();

// ── Saldos por banco ──────────────────────────────────────────
$bancos = $db->query(
    "SELECT nome, saldo_atual FROM fin_contas_bancarias WHERE ativo=1 ORDER BY nome"
)->fetchAll();

require_once dirname(__DIR__) . '/includes/header.php';
?>
<!-- ════════ PAGE HEADER ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">

    <div class="page-header">
        <div>
            <div class="page-title">Dashboard Financeiro</div>
            <div class="page-subtitle">Visão geral das finanças — <?= date('d/m/Y') ?></div>
        </div>
        <div class="page-actions">
            <a href="<?= BASE_URL ?>/financeiro/receber_form.php" class="btn btn-success">
                <i class="fa-solid fa-plus"></i> Nova Receita
            </a>
            <a href="<?= BASE_URL ?>/financeiro/pagar_form.php" class="btn btn-danger">
                <i class="fa-solid fa-plus"></i> Nova Despesa
            </a>
        </div>
    </div>
</div>    

<!-- KPIs -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:16px;margin-bottom:24px">
    <?php
    $totalPendRec = $totRec['aberta'] + $totRec['parcial'];
    $totalPendPag = $totPag['aberta'] + $totPag['parcial'];
    $totalVenc    = $totRec['vencida_rec'] + $totPag['vencida_pag'];
    $kpis = [
        ['A Receber',   $totalPendRec, 'var(--success)', 'fa-arrow-down-to-line',    'pendente'],
        ['A Pagar',     $totalPendPag, 'var(--danger)',  'fa-arrow-up-from-line',    'pendente'],
        ['Saldo Contas',$saldoBancos,  'var(--primary)', 'fa-wallet',                ''],
        ['Vencidos',    $totalVenc,    $totalVenc>0?'var(--danger)':'var(--success)','fa-triangle-exclamation',''],
    ];
    foreach ($kpis as [$lbl,$val,$cor,$ico,$sub]):
    ?>
    <div class="card" style="border-left:4px solid <?= $cor ?>">
        <div class="card-body" style="display:flex;align-items:center;gap:14px">
            <div style="width:46px;height:46px;border-radius:12px;background:color-mix(in srgb,<?= $cor ?> 12%,transparent);display:flex;align-items:center;justify-content:center;flex-shrink:0">
                <i class="fa-solid <?= $ico ?>" style="color:<?= $cor ?>;font-size:18px"></i>
            </div>
            <div>
                <div style="font-size:11px;font-weight:700;letter-spacing:.7px;text-transform:uppercase;color:var(--text-muted)"><?= $lbl ?></div>
                <div class="mono" style="font-size:20px;font-weight:800;color:<?= $cor ?>"><?= moedaBR($val) ?></div>
                <?php if ($sub): ?><div style="font-size:11px;color:var(--text-muted)"><?= $sub ?></div><?php endif; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<?php if ($totalVenc > 0): ?>
<div class="alert alert-danger" style="margin-bottom:20px">
    <i class="fa-solid fa-triangle-exclamation"></i>
    <div>
        <strong>Atenção!</strong> Há <?= moedaBR($totalVenc) ?> em contas vencidas.
        <a href="<?= BASE_URL ?>/financeiro/receber.php?status=vencida" style="color:inherit;text-decoration:underline;margin-left:6px">Ver receber →</a>
        <a href="<?= BASE_URL ?>/financeiro/pagar.php?status=vencida" style="color:inherit;text-decoration:underline;margin-left:6px">Ver pagar →</a>
    </div>
</div>
<?php endif; ?>

<!-- GRÁFICO + SALDOS -->
<div style="display:grid;grid-template-columns:1fr 290px;gap:16px;margin-bottom:24px">
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-chart-bar"></i> Recebimentos e Pagamentos <?= date('Y') ?></div>
        </div>
        <div class="card-body"><canvas id="chartFluxo" height="240"></canvas></div>
    </div>

    <div style="display:flex;flex-direction:column;gap:16px">
        <!-- Saldos bancários -->
        <div class="card" style="flex:1">
            <div class="card-header"><div class="card-title"><i class="fa-solid fa-building-columns"></i> Saldos</div></div>
            <?php if ($bancos): ?>
            <?php foreach ($bancos as $b): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:11px 20px;border-bottom:1px solid var(--border)">
                <span style="font-size:13px;color:var(--text-muted)"><?= h($b['nome']) ?></span>
                <span class="mono" style="font-weight:700;color:<?= $b['saldo_atual']>=0?'var(--success)':'var(--danger)' ?>"><?= moedaBR($b['saldo_atual']) ?></span>
            </div>
            <?php endforeach; ?>
            <?php else: ?>
            <div style="padding:20px;text-align:center;color:var(--text-muted);font-size:13px">Configure as contas no fluxo de caixa</div>
            <?php endif; ?>
        </div>

        <!-- Projeção -->
        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fa-solid fa-calendar-week"></i> Próximos 30 dias</div></div>
            <div class="card-body" style="padding:14px 20px">
                <div style="display:flex;justify-content:space-between;margin-bottom:8px;font-size:13px">
                    <span style="color:var(--success)">↓ Entradas previstas</span>
                    <strong class="mono" style="color:var(--success)"><?= moedaBR($proj['entradas']) ?></strong>
                </div>
                <div style="display:flex;justify-content:space-between;margin-bottom:12px;font-size:13px">
                    <span style="color:var(--danger)">↑ Saídas previstas</span>
                    <strong class="mono" style="color:var(--danger)"><?= moedaBR($proj['saidas']) ?></strong>
                </div>
                <div style="display:flex;justify-content:space-between;padding-top:10px;border-top:1px solid var(--border);font-size:14px">
                    <strong>Resultado</strong>
                    <strong class="mono" style="color:<?= $proj['saldo']>=0?'var(--primary)':'var(--danger)' ?>"><?= moedaBR($proj['saldo']) ?></strong>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- VENCIMENTOS -->
<div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-clock" style="color:var(--warning)"></i> A Receber — próx. 7 dias</div>
            <a href="<?= BASE_URL ?>/financeiro/receber.php" class="card-action">Ver todos</a>
        </div>
        <div class="table-wrap"><table>
            <thead><tr><th>Venc.</th><th>Descrição / Cliente</th><th>Saldo</th></tr></thead>
            <tbody>
            <?php foreach ($venc7Rec as $v): ?>
            <tr>
                <td style="white-space:nowrap"><?= dataBR($v['data_vencimento']) ?></td>
                <td>
                    <a href="<?= BASE_URL ?>/financeiro/receber_detalhe.php?id=<?= $v['id'] ?>" style="font-weight:600;color:var(--text-main)"><?= h($v['descricao']) ?></a>
                    <?php if ($v['parcela_total'] > 1): ?><small style="color:var(--text-muted)"> (<?= $v['parcela_numero']?>/<?= $v['parcela_total']?>)</small><?php endif; ?>
                    <?php if ($v['cliente_nome']): ?><br><small style="color:var(--text-muted)"><?= h($v['cliente_nome']) ?></small><?php endif; ?>
                </td>
                <td class="mono" style="color:var(--success);font-weight:700"><?= moedaBR($v['valor']-$v['valor_pago']) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$venc7Rec): ?><tr><td colspan="3" style="text-align:center;padding:24px;color:var(--text-muted)">Nenhum vencimento</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </div>

    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-clock" style="color:var(--danger)"></i> A Pagar — próx. 7 dias</div>
            <a href="<?= BASE_URL ?>/financeiro/pagar.php" class="card-action">Ver todos</a>
        </div>
        <div class="table-wrap"><table>
            <thead><tr><th>Venc.</th><th>Descrição / Fornecedor</th><th>Saldo</th></tr></thead>
            <tbody>
            <?php foreach ($venc7Pag as $v): ?>
            <tr>
                <td style="white-space:nowrap"><?= dataBR($v['data_vencimento']) ?></td>
                <td>
                    <a href="<?= BASE_URL ?>/financeiro/pagar_detalhe.php?id=<?= $v['id'] ?>" style="font-weight:600;color:var(--text-main)"><?= h($v['descricao']) ?></a>
                    <?php if ($v['parcela_total'] > 1): ?><small style="color:var(--text-muted)"> (<?= $v['parcela_numero']?>/<?= $v['parcela_total']?>)</small><?php endif; ?>
                    <?php if ($v['fornecedor_nome']): ?><br><small style="color:var(--text-muted)"><?= h($v['fornecedor_nome']) ?></small><?php endif; ?>
                </td>
                <td class="mono" style="color:var(--danger);font-weight:700"><?= moedaBR($v['valor']-$v['valor_pago']) ?></td>
            </tr>
            <?php endforeach; ?>
            <?php if (!$venc7Pag): ?><tr><td colspan="3" style="text-align:center;padding:24px;color:var(--text-muted)">Nenhum vencimento</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </div>
</div>

<?php
$labels  = array_values($mesesLabels);
$entMes  = array_map(fn($m) => (float)$m['entradas'], array_values($dadosMes));
$saiMes  = array_map(fn($m) => (float)$m['saidas'],   array_values($dadosMes));

$scriptsExtras = "
<script src='https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js'></script>
<script>
new Chart(document.getElementById('chartFluxo').getContext('2d'),{
    type:'bar',
    data:{
        labels:".json_encode($labels).",
        datasets:[
            {label:'Recebido', data:".json_encode($entMes).",backgroundColor:'rgba(16,185,129,.75)',borderRadius:5},
            {label:'Pago',     data:".json_encode($saiMes).",backgroundColor:'rgba(239,68,68,.75)', borderRadius:5}
        ]
    },
    options:{
        responsive:true,
        interaction:{mode:'index'},
        plugins:{legend:{position:'top',labels:{font:{family:'Sora',size:12}}}},
        scales:{y:{ticks:{callback:v=>'R\$'+v.toLocaleString('pt-BR',{minimumFractionDigits:2}),font:{family:'JetBrains Mono',size:10}}}}
    }
});
</script>";

require_once dirname(__DIR__) . '/includes/footer.php';
?>
