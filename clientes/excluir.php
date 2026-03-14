<?php
/**
 * DiTech — Clientes: Exclusão lógica
 * Arquivo: clientes/excluir.php
 */
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('clientes','excluir');

$id    = (int)input('id','GET',0);
$token = input('token','GET','');

if (!$auth->validarCSRF($token)) {
    $auth->setFlash('erro','Token de segurança inválido.');
    redirecionar('/clientes/index.php');
}

$db = getDB();

// Verifica se tem OS ativas
$osAtivas = (int)$db->prepare("SELECT COUNT(*) FROM ordens_servico WHERE cliente_id = ? AND status NOT IN ('finalizada','cancelada','entregue')")->execute([$id]) ? $db->query("SELECT COUNT(*) FROM ordens_servico WHERE cliente_id = {$id} AND status NOT IN ('finalizada','cancelada','entregue')")->fetchColumn() : 0;

if ($osAtivas > 0) {
    $auth->setFlash('erro','Não é possível excluir: cliente possui OS ativas.');
    redirecionar('/clientes/index.php');
}

// Exclusão lógica
$db->prepare("UPDATE clientes SET ativo = 0 WHERE id = ?")->execute([$id]);
$auth->setFlash('sucesso','Cliente desativado com sucesso.');
redirecionar('/clientes/index.php');
