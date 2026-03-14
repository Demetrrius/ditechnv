<?php
require_once dirname(__DIR__) . '/middleware/session.php';
header('Content-Type: application/json');

if (!$auth->estaLogado()) {
    echo json_encode(['erro' => 'Não autenticado.']); exit;
}

$db   = getDB();
$id   = (int)($_POST['id']   ?? 0);
$nome = trim($_POST['nome']  ?? '');
$ativo= (int)(bool)($_POST['ativo'] ?? 1);

if (empty($nome)) {
    echo json_encode(['erro' => 'Nome obrigatório.']); exit;
}

try {
    if ($id > 0) {
        $db->prepare("UPDATE formas_pagamento SET nome=?, ativo=? WHERE id=?")->execute([$nome, $ativo, $id]);
    } else {
        $db->prepare("INSERT INTO formas_pagamento (nome, ativo) VALUES (?, ?)")->execute([$nome, $ativo]);
        $id = (int)$db->lastInsertId();
    }
    echo json_encode(['sucesso' => true, 'id' => $id]);
} catch (Exception $e) {
    echo json_encode(['erro' => $e->getMessage()]);
}
