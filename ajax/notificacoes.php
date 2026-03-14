<?php
/**
 * ============================================================
 *  DiTech — AJAX: Notificações
 *  Arquivo: ajax/notificacoes.php
 *  Retorna JSON com notificações não lidas do usuário logado
 * ============================================================
 */
require_once dirname(__DIR__) . '/middleware/session.php';

header('Content-Type: application/json; charset=utf-8');

if (!$auth->estaLogado()) {
    echo json_encode([]);
    exit;
}

$db  = getDB();
$uid = $auth->getId();

$stmt = $db->prepare("
    SELECT id, tipo, titulo, mensagem, link, lida,
           CASE
               WHEN criado_em >= DATE_SUB(NOW(), INTERVAL 1 HOUR)
                   THEN CONCAT(TIMESTAMPDIFF(MINUTE, criado_em, NOW()), ' min atrás')
               WHEN criado_em >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
                   THEN CONCAT(TIMESTAMPDIFF(HOUR, criado_em, NOW()), 'h atrás')
               WHEN DATE(criado_em) = CURDATE()
                   THEN 'Hoje'
               WHEN DATE(criado_em) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)
                   THEN 'Ontem'
               ELSE DATE_FORMAT(criado_em, '%d/%m/%Y')
           END AS tempo
    FROM   notificacoes
    WHERE  (usuario_id = :uid OR usuario_id IS NULL)
      AND  lida = 0
    ORDER  BY criado_em DESC
    LIMIT  15
");
$stmt->execute([':uid' => $uid]);
echo json_encode($stmt->fetchAll());
