<?php
require_once dirname(__DIR__) . '/middleware/session.php';
require_once __DIR__ . '/helpers.php';

$paginaAtual  = 'pagar';
$tituloPagina = 'Contas a Pagar';
$db = getDB();

// Ação cancelar
if (input('acao','GET')==='cancelar') {
    $cid=(int)input('id','GET',0);
    if ($cid && $auth->validarCSRF(input('csrf','GET',''))) {
        $row=$db->prepare("SELECT grupo_id FROM contas_pagar WHERE id=?");
        $row->execute([$cid]); $row=$row->fetch();
        if ($row && $row['grupo_id']) {
            $db->prepare("UPDATE contas_pagar SET status='cancelada',atualizado_em=NOW() WHERE grupo_id=? AND status IN ('aberta','parcial','vencida')")->execute([$row['grupo_id']]);
        } else {
            $db->prepare("UPDATE contas_pagar SET status='cancelada',atualizado_em=NOW() WHERE id=?")->execute([$cid]);
        }
        removerFluxo('pagar',$cid);
        registrarHistorico('contas_pagar',$cid,'cancelado','Conta cancelada');
        // DiTech usa $auth->setFlash() com chaves 'sucesso'/'erro'
        if (method_exists($auth,'setFlash')) {
            $auth->setFlash('sucesso','Conta cancelada com sucesso.');
        } else {
            $_SESSION['flash_sucesso'] = 'Conta cancelada com sucesso.';
        }
    }
    header('Location: '.BASE_URL.'/financeiro/pagar.php'); exit;
}

// ── Filtros
// strtolower() garante comparação correta mesmo que o JS/CSS do DiTech
// converta os valores para maiúsculo antes de enviar o formulário.
$filtStatus  = strtolower(trim(input('status',       'GET','')));
$filtForn    = trim(input('fornecedor_id','GET',''));
$filtDe      = trim(input('de',           'GET',''));
$filtAte     = trim(input('ate',          'GET',''));
$filtBusca   = trim(input('busca',        'GET',''));

$where=["cp.status!='cancelada'"]; $params=[];
if ($filtStatus) { $where[]='cp.status=?';          $params[]=$filtStatus; }
if ($filtForn)   { $where[]='cp.fornecedor_id=?';    $params[]=$filtForn; }
if ($filtDe)     { $where[]='cp.data_vencimento>=?'; $params[]=$filtDe; }
if ($filtAte)    { $where[]='cp.data_vencimento<=?'; $params[]=$filtAte; }
if ($filtBusca)  { $where[]='cp.descricao LIKE ?';   $params[]='%'.$filtBusca.'%'; }

$stmt=$db->prepare("
    SELECT cp.*, f.nome_exibicao fornecedor_nome, fp.nome forma_nome
    FROM contas_pagar cp
    LEFT JOIN fornecedores f ON f.id=cp.fornecedor_id
    LEFT JOIN formas_pagamento fp ON fp.id=cp.forma_pagamento_id
    WHERE ".implode(' AND ',$where)."
    ORDER BY cp.data_vencimento ASC, cp.id DESC
");
$stmt->execute($params);
$contas=$stmt->fetchAll();

$totais=$db->query("
    SELECT
        COALESCE(SUM(CASE WHEN status='aberta'  THEN valor-valor_pago END),0) aberta,
        COALESCE(SUM(CASE WHEN status='parcial' THEN valor-valor_pago END),0) parcial,
        COALESCE(SUM(CASE WHEN status='paga'    THEN valor_pago       END),0) pago,
        COALESCE(SUM(CASE WHEN status='vencida' THEN valor-valor_pago END),0) vencida
    FROM contas_pagar WHERE status!='cancelada'
")->fetch();

$fornecedores=$db->query("SELECT id,nome_exibicao nome FROM fornecedores WHERE ativo=1 ORDER BY nome_exibicao")->fetchAll();

require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- ════════ PAGE HEADER ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">

<div class="page-header">
    <div>
            <div class="page-title">Contas a Pagar</div>
            <div class="page-subtitle"><?= count($contas) ?> registros encontrados</div>
        </div>
        <div class="page-actions">
            <a href="<?= BASE_URL ?>/financeiro/pagar_form.php" class="btn btn-danger">
                <i class="fa-solid fa-plus"></i> Nova Conta
            </a>
        </div>
    </div>
</div>

<!-- KPIs -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(175px,1fr));gap:14px;margin-bottom:24px">
    <?php foreach ([
        ['Abertas',  $totais['aberta'],  'var(--warning)', 'fa-hourglass-half'],
        ['Parcial',  $totais['parcial'], 'var(--info)',    'fa-circle-half-stroke'],
        ['Pago',     $totais['pago'],    'var(--success)', 'fa-circle-check'],
        ['Vencido',  $totais['vencida'], 'var(--danger)',  'fa-triangle-exclamation'],
    ] as [$lbl,$val,$cor,$ico]): ?>
    <div class="card" style="border-top:3px solid <?= $cor ?>">
        <div class="card-body" style="padding:13px 16px;display:flex;align-items:center;gap:10px">
            <i class="fa-solid <?= $ico ?>" style="color:<?= $cor ?>;font-size:17px;flex-shrink:0"></i>
            <div>
                <div style="font-size:10px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;color:var(--text-muted)"><?= $lbl ?></div>
                <div class="mono" style="font-size:16px;font-weight:800;color:<?= $cor ?>"><?= moedaBR($val) ?></div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Filtros -->
<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <div class="card-title"><i class="fa-solid fa-filter"></i> Filtros</div>
        <?php if ($filtStatus||$filtBusca||$filtForn||$filtDe||$filtAte): ?>
        <a href="<?= BASE_URL ?>/financeiro/pagar.php" class="card-action" style="color:var(--danger)"><i class="fa-solid fa-xmark"></i> Limpar</a>
        <?php endif; ?>
    </div>
    <div class="card-body" style="padding:14px 20px">
        <!-- Linha 1: filtros de status como botões (evita conflito com JS de selects do DiTech) -->
        <div style="margin-bottom:12px">
            <div style="font-size:10px;font-weight:700;letter-spacing:.8px;text-transform:uppercase;color:var(--text-muted);margin-bottom:6px">Status</div>
            <div style="display:flex;flex-wrap:wrap;gap:6px">
                <?php
                $statusOpts = ['' => 'Todos', 'aberta' => 'Aberta', 'parcial' => 'Parcial', 'paga' => 'Paga', 'vencida' => 'Vencida', 'cancelada' => 'Cancelada'];
                $statusCores = ['aberta'=>'#f59e0b','parcial'=>'#3b82f6','paga'=>'#10b981','vencida'=>'#ef4444','cancelada'=>'#6b7280',''=>'#6b7280'];
                foreach ($statusOpts as $v => $l):
                    $ativo = ($filtStatus === $v);
                    $cor   = $statusCores[$v] ?? '#6b7280';
                    // Monta URL mantendo outros filtros ativos
                    $qs = http_build_query(array_filter(['status' => $v, 'fornecedor_id' => $filtForn, 'de' => $filtDe, 'ate' => $filtAte, 'busca' => $filtBusca]));
                ?>
                <a href="<?= BASE_URL ?>/financeiro/pagar.php?<?= $qs ?>"
                   style="padding:5px 14px;border-radius:20px;font-size:12px;font-weight:700;text-decoration:none;letter-spacing:.3px;
                          border:1.5px solid <?= $cor ?>;
                          background:<?= $ativo ? $cor : 'transparent' ?>;
                          color:<?= $ativo ? '#fff' : $cor ?>;">
                    <?= $l ?>
                </a>
                <?php endforeach; ?>
            </div>
        </div>
        <!-- Linha 2: outros filtros -->
        <form method="GET" style="display:grid;grid-template-columns:2fr 1.5fr 1fr 1fr auto;gap:10px;align-items:end">
            <input type="hidden" name="status" value="<?= h($filtStatus) ?>">
            <div class="form-group" style="margin:0"><label class="form-label">Buscar</label><input type="text" name="busca" class="form-control" placeholder="Descrição..." value="<?= h($filtBusca) ?>"></div>
            <div class="form-group" style="margin:0"><label class="form-label">Fornecedor</label>
                <select name="fornecedor_id" class="form-control">
                    <option value="">Todos</option>
                    <?php foreach ($fornecedores as $f): ?><option value="<?= $f['id'] ?>" <?= $filtForn==$f['id']?'selected':'' ?>><?= h($f['nome']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0"><label class="form-label">De</label><input type="date" name="de" class="form-control" value="<?= h($filtDe) ?>"></div>
            <div class="form-group" style="margin:0"><label class="form-label">Até</label><input type="date" name="ate" class="form-control" value="<?= h($filtAte) ?>"></div>
            <button type="submit" class="btn btn-primary"><i class="fa-solid fa-search"></i></button>
        </form>
    </div>
</div>

<!-- Tabela -->
<div class="card">
    <div class="table-wrap"><table>
        <thead><tr><th>#</th><th>Descrição</th><th>Fornecedor</th><th>Categoria</th><th>Vencimento</th><th>Parc.</th><th>Valor</th><th>Pago</th><th>Saldo</th><th>Status</th><th>Ações</th></tr></thead>
        <tbody>
        <?php foreach ($contas as $c):
            $venc  = isVencido($c['data_vencimento']) && in_array($c['status'],['aberta','parcial']);
            $saldo = max(0,$c['valor']-$c['valor_pago']);
        ?>
        <tr style="<?= $venc?'background:rgba(239,68,68,.04)':($c['status']==='paga'?'background:rgba(16,185,129,.03)':'') ?>">
            <td><span class="link-numero">#<?= $c['id'] ?></span></td>
            <td>
                <a href="<?= BASE_URL ?>/financeiro/pagar_detalhe.php?id=<?= $c['id'] ?>" style="font-weight:600;color:var(--text-main)"><?= h($c['descricao']) ?></a>
                <?php if ($c['nota_fiscal']): ?><br><small style="color:var(--text-muted)">NF: <?= h($c['nota_fiscal']) ?></small><?php endif; ?>
            </td>
            <td><?= h($c['fornecedor_nome']??'—') ?></td>
            <td style="font-size:12px;color:var(--text-muted)"><?= h($c['categoria']??'—') ?></td>
            <td style="<?= $venc?'color:var(--danger);font-weight:700':'' ?>;white-space:nowrap">
                <?= dataBR($c['data_vencimento']) ?>
                <?php if ($venc): ?><br><small style="color:var(--danger)"><?= diasAtraso($c['data_vencimento'])?>d</small><?php endif; ?>
            </td>
            <td style="text-align:center">
                <?php if ($c['parcela_total']>1): ?>
                <span style="background:var(--body-bg);padding:2px 8px;border-radius:6px;font-size:11px;font-weight:700;color:var(--text-muted)"><?= $c['parcela_numero']?>/<?= $c['parcela_total']?></span>
                <?php else: echo '—'; endif; ?>
            </td>
            <td class="mono" style="font-weight:700"><?= moedaBR($c['valor']) ?></td>
            <td class="mono" style="color:var(--danger)"><?= moedaBR($c['valor_pago']) ?></td>
            <td class="mono" style="color:<?= $saldo>0?'var(--warning)':'var(--text-muted)' ?>;font-weight:<?= $saldo>0?'700':'400'?>"><?= moedaBR($saldo) ?></td>
            <td><?= badgeStatus($c['status']) ?></td>
            <td>
                <div style="display:flex;gap:5px">
                    <?php if (in_array($c['status'],['aberta','parcial','vencida'])): ?>
                    <a href="<?= BASE_URL ?>/financeiro/pagar_detalhe.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-danger" title="Registrar pagamento"><i class="fa-solid fa-money-bill-wave"></i></a>
                    <?php endif; ?>
                    <?php if (!in_array($c['status'],['paga','cancelada'])): ?>
                    <a href="<?= BASE_URL ?>/financeiro/pagar.php?acao=cancelar&id=<?= $c['id'] ?>&csrf=<?= h($auth->getTokenCSRF()) ?>"
                       class="btn btn-sm btn-outline" style="color:var(--danger);border-color:var(--danger)"
                       onclick="return confirm('Cancelar?')"><i class="fa-solid fa-ban"></i></a>
                    <?php endif; ?>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        <?php if (!$contas): ?>
        <tr><td colspan="11" style="text-align:center;padding:40px;color:var(--text-muted)"><i class="fa-solid fa-inbox" style="font-size:28px;display:block;margin-bottom:8px"></i>Nenhuma conta encontrada</td></tr>
        <?php endif; ?>
        </tbody>
    </table></div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
