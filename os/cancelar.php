<?php
/**
 * DiTech — OS: Cancelar
 * Arquivo: os/cancelar.php
 */
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('os','editar');

$paginaAtual  = 'os';
$tituloPagina = 'Cancelar OS';
$db           = getDB();
$erros        = [];

$id   = (int)input('id','GET',0);
$stmt = $db->prepare("SELECT os.*, COALESCE(c.nome,c.razao_social) AS cliente_nome FROM ordens_servico os JOIN clientes c ON c.id=os.cliente_id WHERE os.id=?");
$stmt->execute([$id]);
$os   = $stmt->fetch();
if (!$os) { $auth->setFlash('erro','OS não encontrada.'); redirecionar('/os/index.php'); }
if (in_array($os['status'],['cancelada','entregue','finalizada'])) {
    $auth->setFlash('erro','Esta OS não pode ser cancelada.'); redirecionar('/os/ver.php?id='.$id);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validarCSRF($_POST['csrf_token'] ?? '')) {
        $erros[] = 'Token inválido.';
    } else {
        $motivo = trim(input('motivo'));
        if (empty($motivo)) {
            $erros[] = 'Informe o motivo do cancelamento.';
        } else {
            $db->prepare("UPDATE ordens_servico SET status='cancelada' WHERE id=?")->execute([$id]);
            $db->prepare("INSERT INTO os_historico (os_id, usuario_id, status_anterior, status_novo, descricao) VALUES (?,?,?,?,?)")
               ->execute([$id, $auth->getId(), $os['status'], 'cancelada', 'Cancelamento: '.$motivo]);
            $auth->setFlash('sucesso','OS cancelada.');
            redirecionar('/os/index.php');
        }
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div style=" border-radius: 15px; padding: 10px; margin: 1px; box-shadow: 0 4px 10px ; overflow: hidden;">
    
<!-- PAGE HEADER -->
<div class="page-header">
    <div>
        <div class="page-title"><i class="fa-solid fa-ban" style="color:var(--danger);font-size:18px"></i> Cancelar OS <?= h($os['numero']) ?></div>
        <div class="page-subtitle">Cliente: <?= h($os['cliente_nome']) ?></div>
    </div>
    <div class="page-actions">
        <a href="<?= BASE_URL ?>/os/ver.php?id=<?= $id ?>" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Voltar</a>
    </div>
</div>

<?php if ($erros): ?>
<div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:14px 18px;margin-bottom:20px">
    <?php foreach ($erros as $e): ?><div style="color:#DC2626;font-size:13px;font-weight:500"><i class="fa-solid fa-circle-xmark"></i> <?= h($e) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--danger);box-shadow:var(--shadow-md);overflow:hidden;max-width:600px">
    <div style="padding:16px 22px;background:rgba(239,68,68,.06);border-bottom:1px solid var(--border);font-size:13px;font-weight:700;color:var(--danger)">
        <i class="fa-solid fa-triangle-exclamation"></i> Confirmar Cancelamento
    </div>
    <div style="padding:24px">
        <div style="background:rgba(239,68,68,.06);border-radius:12px;padding:14px;margin-bottom:20px;font-size:13px;color:var(--danger);border:1px solid rgba(239,68,68,.2)">
            <i class="fa-solid fa-circle-info"></i>
            Esta ação não pode ser desfeita. A OS será marcada como <strong>Cancelada</strong>.
        </div>
        <form method="POST">
            <?= csrfField() ?>
            <div class="form-group">
                <label class="form-label">Motivo do Cancelamento *</label>
                <textarea name="motivo" class="form-control" rows="4" placeholder="Descreva o motivo do cancelamento..." required></textarea>
            </div>
            <div style="display:flex;gap:12px;justify-content:flex-end;margin-top:20px">
                <a href="<?= BASE_URL ?>/os/ver.php?id=<?= $id ?>" class="btn btn-outline">Não cancelar</a>
                <button type="submit" class="btn btn-danger"><i class="fa-solid fa-ban"></i> Confirmar Cancelamento</button>
            </div>
        </form>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
