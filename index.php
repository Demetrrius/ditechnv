<?php
/**
 * ============================================================
 *  DiTech — Ponto de Entrada
 *  Arquivo: index.php (raiz do projeto)
 *  Descrição: Redireciona automaticamente para o dashboard
 *             se logado, ou para o login se não estiver.
 *             Nunca exibe conteúdo diretamente.
 * ============================================================
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/src/Auth.php';

$auth = new Auth();

if ($auth->estaLogado()) {
    header('Location: ' . BASE_URL . '/dashboard.php');
} else {
    header('Location: ' . BASE_URL . '/login.php');
}
exit;
