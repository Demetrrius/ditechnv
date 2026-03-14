<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('categorias_servico', 'excluir');
$db = getDB();

$id = (int)input('id', 'GET', 0);
if (!$id) { header('Location: ' . BASE_URL . '/categorias_servico/index.php'); exit; }

// Verificar se existe
$stmt = $db->prepare("SELECT id FROM categorias_servico WHERE id = :id");
$stmt->execute([':id' => $id]);
if (!$stmt->fetchColumn()) {
    $_SESSION['toast'] = ['tipo' => 'erro', 'msg' => 'Categoria não encontrada.'];
    header('Location: ' . BASE_URL . '/categorias_servico/index.php');
    exit;
}

// Bloquear exclusão se houver serviços vinculados
$stmtChk = $db->prepare("SELECT COUNT(*) FROM servicos WHERE categoria_id = :id");
$stmtChk->execute([':id' => $id]);
if ((int)$stmtChk->fetchColumn() > 0) {
    $_SESSION['toast'] = ['tipo' => 'erro', 'msg' => 'Não é possível excluir: existem serviços vinculados a esta categoria.'];
    header('Location: ' . BASE_URL . '/categorias_servico/index.php');
    exit;
}

$stmtDel = $db->prepare("DELETE FROM categorias_servico WHERE id = :id");
$stmtDel->execute([':id' => $id]);

$_SESSION['toast'] = ['tipo' => 'sucesso', 'msg' => 'Categoria excluída com sucesso!'];
header('Location: ' . BASE_URL . '/categorias_servico/index.php');
exit;
