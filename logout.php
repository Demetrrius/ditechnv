<?php
/**
 * ============================================================
 *  DiTech — Logout
 *  Arquivo: logout.php (raiz do projeto)
 *  Descrição: Encerra a sessão do usuário com segurança,
 *             registra o logout no log de auditoria e
 *             redireciona para a tela de login.
 * ============================================================
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/src/Auth.php';

$auth = new Auth();

// Valida token CSRF enviado via GET (link de logout)
// ou POST (formulário de logout)
$token = $_GET['token'] ?? $_POST['csrf_token'] ?? '';

if ($auth->estaLogado()) {
    if (!hash_equals($_SESSION['token_csrf'] ?? '', $token)) {
        // Token inválido — ainda faz logout por segurança,
        // mas registra a tentativa suspeita
        error_log('DiTech: Logout com token CSRF inválido. IP: ' . ($_SERVER['REMOTE_ADDR'] ?? ''));
    }
    // Encerra sessão e redireciona para o login
    $auth->logout('manual');
}

// Se não estava logado, redireciona direto
header('Location: ' . BASE_URL . '/login.php');
exit;
