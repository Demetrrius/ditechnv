<?php
/**
 * ============================================================
 *  DiTech — Financeiro: Registrar Pagamento de OS
 *  Arquivo: financeiro/registrar_pagamento.php
 * ============================================================
 */
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('os', 'editar');

$paginaAtual  = 'receber';
$db           = getDB();
$erros        = [];

$osId = (int)input('os_id', 'GET', 0);
if (!$osId) { $auth->setFlash('erro', 'OS não informada.'); redirecionar('/os/index.php'); }

// Busca a OS com saldo
$stmt = $db->prepare("
    SELECT os.*,
           COALESCE(c.nome, c.razao_social) AS cliente_nome
    FROM   ordens_servico os
    JOIN   clientes c ON c.id = os.cliente_id
    WHERE  os.id = ?
");
$stmt->execute([$osId]);
$os = $stmt->fetch();
if (!$os) { $auth->setFlash('erro', 'OS não encontrada.'); redirecionar('/os/index.php'); }

$totalPago = (float)$db->query("SELECT COALESCE(SUM(valor),0) FROM pagamentos_os WHERE os_id = {$osId}")->fetchColumn();
$saldo     = $os['valor_total'] - $totalPago;
$tituloPagina = 'Registrar Pagamento — OS ' . $os['numero'];

// Formas de pagamento
$formas = $db->query("SELECT id, nome FROM formas_pagamento WHERE ativo = 1 ORDER BY nome")->fetchAll();

$f = [
    'forma_pagamento_id' => '',
    'valor'              => number_format($saldo, 2, ',', '.'),
    'parcelas'           => 1,
    'observacao'         => '',
];

// ── POST ─────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validarCSRF($_POST['csrf_token'] ?? '')) {
        $erros[] = 'Token inválido.';
    } else {
        $f = [
            'forma_pagamento_id' => (int)input('forma_pagamento_id') ?: null,
            'valor'              => valorParaFloat(input('valor', 'POST', '0')),
            'parcelas'           => max(1, (int)input('parcelas', 'POST', 1)),
            'observacao'         => input('observacao'),
        ];

        if (!$f['forma_pagamento_id']) $erros[] = 'Selecione a forma de pagamento.';
        if ($f['valor'] <= 0)          $erros[] = 'Valor deve ser maior que zero.';
        if ($f['valor'] > $saldo + 0.01) $erros[] = 'Valor não pode ser maior que o saldo devedor (' . moeda($saldo) . ').';

        if (empty($erros)) {
            $db->beginTransaction();
            try {
                // Registra o pagamento
                $db->prepare("
                    INSERT INTO pagamentos_os (os_id, forma_pagamento_id, valor, parcelas, observacao)
                    VALUES (?, ?, ?, ?, ?)
                ")->execute([
                    $osId,
                    $f['forma_pagamento_id'],
                    $f['valor'],
                    $f['parcelas'],
                    $f['observacao'],
                ]);

                // Recalcula total pago
                $novoTotalPago = $totalPago + $f['valor'];
                $novoSaldo     = $os['valor_total'] - $novoTotalPago;

                // Se quitou, marca OS como paga (se finalizada/entregue)
                if ($novoSaldo <= 0.01 && in_array($os['status'], ['finalizada', 'entregue'])) {
                    $db->prepare("UPDATE ordens_servico SET pago = 1 WHERE id = ?")
                       ->execute([$osId]);
                }

                // Registra no histórico da OS
                $db->prepare("
                    INSERT INTO os_historico (os_id, usuario_id, descricao)
                    VALUES (?, ?, ?)
                ")->execute([
                    $osId,
                    $auth->getId(),
                    'Pagamento de ' . moeda($f['valor']) . ' em ' . $f['parcelas'] . 'x registrado via ' .
                    ($db->query("SELECT nome FROM formas_pagamento WHERE id = {$f['forma_pagamento_id']}")->fetchColumn() ?: '—')
                ]);

                $db->commit();
                $auth->setFlash('sucesso', 'Pagamento de ' . moeda($f['valor']) . ' registrado com sucesso!');
                redirecionar('/os/ver.php?id=' . $osId);

            } catch (Exception $e) {
                $db->rollBack();
                $erros[] = 'Erro ao registrar: ' . $e->getMessage();
            }
        }
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Cabeçalho -->
    <div class="page-header">
        <div>
            <div class="page-title">
                <i class="fa-solid fa-circle-dollar-to-slot" style="color:var(--success);font-size:18px"></i>
                Registrar Pagamento
            </div>
            <div class="page-subtitle">
                OS: <strong><?= h($os['numero']) ?></strong> &nbsp;·&nbsp;
                Cliente: <strong><?= h($os['cliente_nome']) ?></strong>
            </div>
        </div>
        <div class="page-actions">
            <a href="<?= BASE_URL ?>/os/ver.php?id=<?= $osId ?>" class="btn btn-outline">
                <i class="fa-solid fa-arrow-left"></i> Voltar
            </a>
        </div>
    </div>
</div>

<!-- Erros -->
<?php if ($erros): ?>
    <div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:14px 18px;margin-bottom:20px">
        <?php foreach ($erros as $e): ?>
            <div style="color:#DC2626;font-size:13px;font-weight:500">
                <i class="fa-solid fa-circle-xmark"></i> <?= h($e) ?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 300px;gap:20px">

    <!-- Formulário -->
    <form method="POST">
        <?= csrfField() ?>
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
                <i class="fa-solid fa-money-bill-wave" style="color:var(--success)"></i> Dados do Pagamento
            </div>
            <div style="padding:24px;display:flex;flex-direction:column;gap:18px">

                <!-- Forma de pagamento -->
                <div class="form-group" style="margin:0">
                    <label class="form-label">Forma de Pagamento *</label>
                    <select name="forma_pagamento_id" class="form-control" required>
                        <option value="">— Selecione —</option>
                        <?php foreach ($formas as $fp): ?>
                            <option value="<?= $fp['id'] ?>" <?= $f['forma_pagamento_id'] == $fp['id'] ? 'selected' : '' ?>>
                                <?= h($fp['nome']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <!-- Valor + Parcelas -->
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                    <div class="form-group" style="margin:0">
                        <label class="form-label">Valor (R$) *</label>
                        <input type="text" name="valor" id="campoValor" class="form-control"
                               value="<?= h($f['valor']) ?>" placeholder="0,00" required>
                    </div>
                    <div class="form-group" style="margin:0">
                        <label class="form-label">Parcelas</label>
                        <input type="number" name="parcelas" class="form-control"
                               value="<?= h($f['parcelas']) ?>" min="1" max="48">
                    </div>
                </div>

                <!-- Observação -->
                <div class="form-group" style="margin:0">
                    <label class="form-label">Observação</label>
                    <textarea name="observacao" class="form-control" rows="3"
                              placeholder="Referência, número do comprovante..."><?= h($f['observacao']) ?></textarea>
                </div>

                <!-- Ações -->
                <div style="display:flex;gap:12px;justify-content:flex-end;padding-top:8px">
                    <a href="<?= BASE_URL ?>/os/ver.php?id=<?= $osId ?>" class="btn btn-outline">
                        <i class="fa-solid fa-xmark"></i> Cancelar
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-floppy-disk"></i> Confirmar Pagamento
                    </button>
                </div>

            </div>
        </div>
    </form>

    <!-- Resumo financeiro -->
    <div style="display:flex;flex-direction:column;gap:16px">
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
                <i class="fa-solid fa-calculator" style="color:var(--primary)"></i> Resumo
            </div>
            <div style="padding:18px 20px">
                <?php foreach ([
                    ['Valor Total OS',  $os['valor_total'], 'var(--text-main)'],
                    ['Total Pago',      $totalPago,         'var(--success)'],
                ] as [$k, $v, $cor]): ?>
                <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border);font-size:13px">
                    <span style="color:var(--text-muted)"><?= $k ?></span>
                    <span style="color:<?= $cor ?>;font-weight:600"><?= moeda($v) ?></span>
                </div>
                <?php endforeach; ?>
                <div style="display:flex;justify-content:space-between;padding:12px 0 0;font-size:16px">
                    <span style="font-weight:700;color:var(--text-main)">Saldo Devedor</span>
                    <span style="font-weight:800;color:<?= $saldo > 0 ? 'var(--danger)' : 'var(--success)' ?>">
                        <?= moeda($saldo) ?>
                    </span>
                </div>
            </div>
        </div>

        <?php if ($saldo <= 0): ?>
        <div style="background:rgba(16,185,129,.08);border:1px solid rgba(16,185,129,.25);border-radius:14px;padding:16px 18px;text-align:center">
            <i class="fa-solid fa-circle-check" style="color:var(--success);font-size:24px;margin-bottom:8px;display:block"></i>
            <div style="font-size:13px;font-weight:700;color:var(--success)">OS Quitada!</div>
            <div style="font-size:12px;color:var(--text-muted);margin-top:4px">Sem saldo devedor.</div>
        </div>
        <?php endif; ?>
    </div>

</div>

<?php
$scriptsExtras = '
<script>
document.getElementById("campoValor").addEventListener("input", function () {
    let v = this.value.replace(/\D/g, "");
    v = (parseFloat(v || 0) / 100).toFixed(2).replace(".", ",");
    this.value = v;
});
</script>';

require_once dirname(__DIR__) . '/includes/footer.php';
?>
