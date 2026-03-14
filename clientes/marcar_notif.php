<?php
/**
 * ============================================================
 *  DiTech — AJAX: Marcar notificação como lida
 *  Arquivo: ajax/marcar_notif.php
 * ============================================================
 */
require_once dirname(__DIR__) . '/middleware/session.php';

header('Content-Type: application/json; charset=utf-8');

if (!$auth->estaLogado()) { echo json_encode(['ok' => false]); exit; }

$data = json_decode(file_get_contents('php://input'), true);
$id   = (int)($data['id'] ?? 0);

if ($id > 0) {
    $db = getDB();
    $db->prepare("UPDATE notificacoes SET lida = 1 WHERE id = ? AND (usuario_id = ? OR usuario_id IS NULL)")
       ->execute([$id, $auth->getId()]);
}

echo json_encode(['ok' => true]);
