<?php
/**
 * DiTech — OS: Adicionar Anotação ao Histórico
 * Arquivo: os/anotar.php
 */
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('os', 'editar');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') { redirecionar('/os/index.php'); }
if (!$auth->validarCSRF($_POST['csrf_token'] ?? '')) {
    $auth->setFlash('erro', 'Token de segurança inválido.');
    redirecionar('/os/index.php');
}

$osId     = (int)input('os_id');
$descricao = trim(input('descricao'));

if (!$osId || empty($descricao)) {
    $auth->setFlash('erro', 'Dados inválidos.');
    redirecionar('/os/index.php');
}

$db = getDB();

// Verifica se OS existe
$os = $db->prepare("SELECT id, status FROM ordens_servico WHERE id = ?");
$os->execute([$osId]);
$osRow = $os->fetch();
if (!$osRow) { $auth->setFlash('erro', 'OS não encontrada.'); redirecionar('/os/index.php'); }

// Insere anotação no histórico (sem mudança de status)
$db->prepare("
    INSERT INTO os_historico (os_id, usuario_id, status_anterior, status_novo, descricao)
    VALUES (?, ?, ?, ?, ?)
")->execute([$osId, $auth->getId(), null, null, $descricao]);

$auth->setFlash('sucesso', 'Anotação registrada com sucesso!');
redirecionar('/os/ver.php?id=' . $osId);
