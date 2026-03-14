<?php
/**
 * DiTech — AJAX: OS abertas de um cliente
 * Arquivo: ajax/os_cliente.php
 * Retorna JSON com OS ativas do cliente para o formulário de agendamento
 */
require_once dirname(__DIR__) . '/middleware/session.php';
header('Content-Type: application/json; charset=utf-8');
if (!$auth->estaLogado()) { echo json_encode([]); exit; }

$clienteId = (int)input('cliente_id','GET',0);
if (!$clienteId) { echo json_encode([]); exit; }

$db   = getDB();
$stmt = $db->prepare("
    SELECT id, numero, problema_relatado
    FROM   ordens_servico
    WHERE  cliente_id = ?
      AND  status IN ('aberta','em_andamento','aguardando_peca','aguardando_aprovacao')
    ORDER  BY data_abertura DESC
    LIMIT  20
");
$stmt->execute([$clienteId]);
echo json_encode($stmt->fetchAll());
