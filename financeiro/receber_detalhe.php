<?php
require_once dirname(__DIR__) . '/middleware/session.php';
require_once __DIR__ . '/helpers.php';

$paginaAtual  = 'receber';
$tituloPagina = 'Detalhe — Conta a Receber';
$db = getDB();

$id = (int)input('id','GET',0);
$stmt = $db->prepare("
    SELECT cr.*, COALESCE(cl.nome,cl.razao_social) cliente_nome,
           fp.nome forma_nome, fp.tipo forma_tipo
    FROM contas_receber cr
    LEFT JOIN clientes cl ON cl.id=cr.cliente_id
    LEFT JOIN formas_pagamento fp ON fp.id=cr.forma_pagamento_id
    WHERE cr.id=?
");
$stmt->execute([$id]);
$conta = $stmt->fetch();
if (!$conta) { $auth->setFlash('erro','Conta não encontrada.'); header('Location: '.BASE_URL.'/financeiro/receber.php'); exit; }

// ── ESTORNO ───────────────────────────────────────────────────
if (input('acao','GET')==='estornar' && $auth->validarCSRF(input('csrf','GET',''))) {
    if ($conta['valor_pago'] > 0) {
        $db->beginTransaction();
        try {
            $bancoId = null;
            // Reverte no fluxo de caixa
            $fc = $db->prepare("SELECT conta_bancaria_id FROM fin_fluxo_caixa WHERE origem='receber' AND origem_id=? ORDER BY criado_em DESC LIMIT 1");
            $fc->execute([$id]); $fc = $fc->fetch();
            if ($fc) $bancoId = $fc['conta_bancaria_id'];
            removerFluxo('receber', $id);

            // Reverte saldo bancário
            if ($bancoId) {
                $db->prepare("UPDATE fin_contas_bancarias SET saldo_atual=saldo_atual-?, atualizado_em=NOW() WHERE id=?")
                   ->execute([$conta['valor_pago'], $bancoId]);
            }

            // Reverte a conta
            $novoStatus = isVencido($conta['data_vencimento']) ? 'vencida' : 'aberta';
            $db->prepare("UPDATE contas_receber SET valor_pago=0, status=?, data_pagamento=NULL, atualizado_em=NOW() WHERE id=?")
               ->execute([$novoStatus, $id]);

            registrarHistorico('contas_receber', $id, 'estornado', 'Estorno de '.moedaBR($conta['valor_pago']), $conta['valor_pago']);
            $db->commit();
            $auth->setFlash('sucesso','Pagamento estornado com sucesso.');
        } catch (Throwable $e) { $db->rollBack(); $auth->setFlash('erro',$e->getMessage()); }
    }
    header('Location: '.BASE_URL.'/financeiro/receber_detalhe.php?id='.$id); exit;
}

// ── BAIXA (POST) ──────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD']==='POST' && input('acao','POST')==='baixar') {
    if (!$auth->validarCSRF($_POST['csrf_token']??'')) { $auth->setFlash('erro','Token inválido.'); header('Location: '.BASE_URL.'/financeiro/receber_detalhe.php?id='.$id); exit; }

    $valorBaixa  = parseMoeda(input('valor','POST','0'));
    $dataBaixa   = input('data_baixa','POST',date('Y-m-d'));
    $bancoId     = (int)input('conta_bancaria_id','POST',0) ?: null;
    $novaFormaId = (int)input('forma_pagamento_id','POST',0) ?: null;
    $obs         = trim(input('observacoes','POST',''));

    $saldo = round($conta['valor'] - $conta['valor_pago'], 2);

    if ($valorBaixa <= 0)              { $auth->setFlash('erro','Valor inválido.'); }
    elseif ($valorBaixa > $saldo+0.005){ $auth->setFlash('erro', sprintf('Valor (%s) maior que saldo (%s).', moedaBR($valorBaixa), moedaBR($saldo))); }
    elseif (in_array($conta['status'],['paga','cancelada'])) { $auth->setFlash('erro','Esta conta não pode ser baixada.'); }
    else {
        $db->beginTransaction();
        try {
            $novoPago   = round($conta['valor_pago'] + $valorBaixa, 2);
            $novoStatus = ($novoPago >= $conta['valor'] - 0.005) ? 'paga' : 'parcial';
            $dataPag    = ($novoStatus === 'paga') ? $dataBaixa : $conta['data_pagamento'];
            $formaFinal = $novaFormaId ?: $conta['forma_pagamento_id'];

            $db->prepare("
                UPDATE contas_receber
                SET valor_pago=?, status=?, data_pagamento=?, forma_pagamento_id=?,
                    observacoes=CONCAT_WS(' | ', NULLIF(observacoes,''), ?),
                    atualizado_em=NOW()
                WHERE id=?
            ")->execute([$novoPago, $novoStatus, $dataPag, $formaFinal, $obs ?: null, $id]);

            // Atualiza saldo bancário
            if ($bancoId) {
                $db->prepare("UPDATE fin_contas_bancarias SET saldo_atual=saldo_atual+?, atualizado_em=NOW() WHERE id=?")
                   ->execute([$valorBaixa, $bancoId]);
            }

            // Fluxo de caixa
            lancarFluxo($dataBaixa,'entrada',$valorBaixa, 'Recebimento: '.$conta['descricao'], $bancoId,'receber',$id);

            registrarHistorico('contas_receber',$id,'baixado','Recebimento de '.moedaBR($valorBaixa), $valorBaixa);
            $db->commit();
            $auth->setFlash('sucesso','Recebimento de '.moedaBR($valorBaixa).' registrado!');
        } catch (Throwable $e) { $db->rollBack(); $auth->setFlash('erro',$e->getMessage()); }
    }
    header('Location: '.BASE_URL.'/financeiro/receber_detalhe.php?id='.$id); exit;
}

// ── Parcelas do grupo ─────────────────────────────────────────
$parcelas = [];
if ($conta['grupo_id']) {
    $pg = $db->prepare("
        SELECT cr.*, fp.nome forma_nome
        FROM contas_receber cr
        LEFT JOIN formas_pagamento fp ON fp.id=cr.forma_pagamento_id
        WHERE cr.grupo_id=? ORDER BY cr.parcela_numero
    ");
    $pg->execute([$conta['grupo_id']]);
    $parcelas = $pg->fetchAll();
}

// ── Histórico desta conta ─────────────────────────────────────
$historico = $db->prepare("SELECT * FROM fin_historico WHERE tabela='contas_receber' AND registro_id=? ORDER BY criado_em DESC LIMIT 20");
$historico->execute([$id]);
$historico = $historico->fetchAll();

$bancos = $db->query("SELECT id, nome FROM fin_contas_bancarias WHERE ativo=1 ORDER BY nome")->fetchAll();
$formas = $db->query("SELECT id, nome FROM formas_pagamento WHERE ativo=1 ORDER BY nome")->fetchAll();
$saldo  = max(0, round($conta['valor'] - $conta['valor_pago'], 2));

require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- ════════ PAGE HEADER ════════ -->
<div   style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
    <!-- Breadcrumb -->
    <div style="font-size:13px;color:var(--text-muted);margin-bottom:20px">
        <a href="<?= BASE_URL ?>/financeiro/receber.php" style="color:var(--primary)">Contas a Receber</a>
        <span style="margin:0 6px;color:var(--border)">›</span>
        <strong>#<?= $id ?> — <?= h($conta['descricao']) ?></strong>
    </div>
</div>

<!-- Card cabeçalho -->
<div class="card" style="margin-bottom:20px;border-left:4px solid var(--success)">
    <div class="card-body">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;flex-wrap:wrap;gap:16px">
            <div style="flex:1">
                <h3 style="font-size:17px;font-weight:800;margin-bottom:8px"><?= h($conta['descricao']) ?></h3>
                <div style="display:flex;flex-wrap:wrap;gap:16px;font-size:13px;color:var(--text-muted)">
                    <?php if ($conta['cliente_nome']): ?>
                    <span><i class="fa-solid fa-user me-1"></i><?= h($conta['cliente_nome']) ?></span>
                    <?php endif; ?>
                    <span><i class="fa-solid fa-calendar me-1"></i>Emissão: <?= dataBR($conta['data_emissao']) ?></span>
                    <span><i class="fa-solid fa-calendar-xmark me-1"></i>Vencimento: <?= dataBR($conta['data_vencimento']) ?></span>
                    <?php if ($conta['forma_nome']): ?>
                    <span><i class="fa-solid fa-credit-card me-1"></i><?= h($conta['forma_nome']) ?></span>
                    <?php endif; ?>
                    <?php if ($conta['parcela_total'] > 1): ?>
                    <span><i class="fa-solid fa-list-ol me-1"></i>Parcela <?= $conta['parcela_numero']?>/<?= $conta['parcela_total']?></span>
                    <?php endif; ?>
                </div>
                <?php if ($conta['observacoes']): ?>
                <p style="font-size:12px;color:var(--text-muted);margin-top:8px;margin-bottom:0"><?= h($conta['observacoes']) ?></p>
                <?php endif; ?>
            </div>
            <div style="text-align:right;min-width:180px">
                <?= badgeStatus($conta['status']) ?>
                <div class="mono" style="font-size:22px;font-weight:800;color:var(--success);margin-top:6px"><?= moedaBR($conta['valor']) ?></div>
                <?php if ($conta['valor_pago'] > 0): ?>
                <div style="font-size:12px;color:var(--text-muted)">Pago: <?= moedaBR($conta['valor_pago']) ?></div>
                <div style="background:var(--border);border-radius:4px;height:5px;margin-top:6px;overflow:hidden">
                    <?php $pct=min(100,round($conta['valor_pago']/$conta['valor']*100)); ?>
                    <div style="height:100%;width:<?= $pct ?>%;background:var(--success);border-radius:4px"></div>
                </div>
                <small style="color:var(--text-muted)"><?= $pct ?>% recebido</small>
                <?php endif; ?>
                <?php if ($conta['data_pagamento']): ?>
                <div style="font-size:12px;color:var(--success);margin-top:4px"><i class="fa-solid fa-check-circle me-1"></i>Pago em <?= dataBR($conta['data_pagamento']) ?></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- GRID: baixa + série + histórico -->
<div style="display:grid;grid-template-columns:1fr <?= ($parcelas || $historico) ? '320px' : '0' ?>;gap:20px;align-items:start">
    <div>

<!-- FORMULÁRIO DE BAIXA -->
<?php if (in_array($conta['status'],['aberta','parcial','vencida'])): ?>
<div class="card" style="margin-bottom:20px">
    <div class="card-header">
        <div class="card-title"><i class="fa-solid fa-cash-register" style="color:var(--success)"></i> Registrar Recebimento</div>
    </div>
    <div class="card-body">
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= h($auth->getTokenCSRF()) ?>">
            <input type="hidden" name="acao" value="baixar">
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px">
                <div class="form-group" style="margin:0">
                    <label class="form-label">Valor a Receber <span style="color:var(--danger)">*</span></label>
                    <div style="position:relative">
                        <span style="position:absolute;left:10px;top:50%;transform:translateY(-50%);color:var(--success);font-weight:700;font-size:12px">R$</span>
                        <input type="text" name="valor" id="vlBaixa" class="form-control" required
                               style="padding-left:30px;font-family:'JetBrains Mono',monospace;font-weight:700"
                               value="<?= number_format($saldo,2,',','.') ?>">
                    </div>
                    <div style="font-size:11px;color:var(--text-muted);margin-top:3px">Saldo: <?= moedaBR($saldo) ?></div>
                </div>
                <div class="form-group" style="margin:0">
                    <label class="form-label">Data do Recebimento</label>
                    <input type="date" name="data_baixa" class="form-control" value="<?= date('Y-m-d') ?>" required>
                </div>
                <div class="form-group" style="margin:0">
                    <label class="form-label">Forma de Pagamento</label>
                    <select name="forma_pagamento_id" class="form-control">
                        <option value="">— Manter atual —</option>
                        <?php foreach ($formas as $f): ?>
                        <option value="<?= $f['id'] ?>" <?= $conta['forma_pagamento_id']==$f['id']?'selected':'' ?>><?= h($f['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin:0">
                    <label class="form-label">Conta Bancária</label>
                    <select name="conta_bancaria_id" class="form-control">
                        <option value="">— Não registrar —</option>
                        <?php foreach ($bancos as $b): ?>
                        <option value="<?= $b['id'] ?>"><?= h($b['nome']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group" style="margin:0;grid-column:2/-1">
                    <label class="form-label">Observação</label>
                    <input type="text" name="observacoes" class="form-control" placeholder="Opcional">
                </div>
            </div>
            <div style="margin-top:14px">
                <button type="submit" class="btn btn-success"><i class="fa-solid fa-check"></i> Confirmar Recebimento</button>
            </div>
        </form>
    </div>
</div>
<?php elseif ($conta['status']==='paga' && $conta['valor_pago']>0): ?>
<div class="alert alert-success" style="margin-bottom:20px">
    <i class="fa-solid fa-circle-check"></i>
    <div>
        Conta quitada em <?= dataBR($conta['data_pagamento']) ?> — <?= moedaBR($conta['valor_pago']) ?>.
        <a href="<?= BASE_URL ?>/financeiro/receber_detalhe.php?id=<?= $id ?>&acao=estornar&csrf=<?= h($auth->getTokenCSRF()) ?>"
           style="color:inherit;text-decoration:underline;margin-left:8px"
           onclick="return confirm('Estornar este recebimento?')">↺ Estornar</a>
    </div>
</div>
<?php elseif ($conta['status']==='cancelada'): ?>
<div class="alert alert-warning"><i class="fa-solid fa-ban"></i> Conta cancelada.</div>
<?php endif; ?>

    </div><!-- fim col-esq -->

    <!-- COLUNA DIREITA: parcelas da série + histórico -->
    <?php if ($parcelas || $historico): ?>
    <div style="display:flex;flex-direction:column;gap:16px">

        <?php if ($parcelas): ?>
        <div class="card" style="position:sticky;top:80px">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-list-check"></i> Parcelas do Grupo</div>
            </div>
            <div class="table-wrap"><table>
                <thead><tr><th>#</th><th>Venc.</th><th>Valor</th><th>Status</th></tr></thead>
                <tbody>
                <?php foreach ($parcelas as $p): ?>
                <tr style="<?= $p['id']==$id?'background:rgba(0,102,255,.06)':'' ?>">
                    <td><a href="<?= BASE_URL ?>/financeiro/receber_detalhe.php?id=<?= $p['id'] ?>" class="link-numero"><?= $p['parcela_numero']?>/<?= $p['parcela_total']?></a></td>
                    <td style="font-size:12px"><?= dataBR($p['data_vencimento']) ?></td>
                    <td class="mono" style="font-size:12px;font-weight:700"><?= moedaBR($p['valor']) ?></td>
                    <td><?= badgeStatus($p['status']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        </div>
        <?php endif; ?>

        <?php if ($historico): ?>
        <div class="card">
            <div class="card-header"><div class="card-title"><i class="fa-solid fa-clock-rotate-left"></i> Histórico</div></div>
            <div style="padding:0">
            <?php foreach ($historico as $h):
                $acaoCor = ['criado'=>'primary','editado'=>'warning','baixado'=>'success','cancelado'=>'danger','estornado'=>'secondary'];
                $cor = $acaoCor[$h['acao']]??'secondary';
            ?>
            <div style="padding:10px 16px;border-bottom:1px solid var(--border);font-size:12px">
                <div style="display:flex;justify-content:space-between;margin-bottom:2px">
                    <span class="badge-status badge-<?= $cor ?>"><?= ucfirst($h['acao']) ?></span>
                    <?php if ($h['valor']): ?><span class="mono" style="font-weight:700;color:var(--success)"><?= moedaBR($h['valor']) ?></span><?php endif; ?>
                </div>
                <div style="color:var(--text-muted)"><?= h($h['descricao']) ?></div>
                <div style="color:var(--text-muted);margin-top:2px"><?= date('d/m/Y H:i',strtotime($h['criado_em'])) ?></div>
            </div>
            <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

    </div>
    <?php endif; ?>

</div><!-- fim grid -->

<?php
$scriptsExtras = '
<script>
document.getElementById("vlBaixa").addEventListener("input",function(){
    let v=this.value.replace(/\D/g,"");
    v=(parseInt(v||"0")/100).toFixed(2);
    this.value=v.replace(".",",").replace(/\B(?=(\d{3})+(?!\d))/g,".");
});
</script>';
require_once dirname(__DIR__) . '/includes/footer.php';
?>
