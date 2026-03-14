<?php
/**
 * ============================================================
 *  DiTech — Configuração de Conexão com o Banco de Dados
 *  Arquivo: config/database.php
 *  Descrição: Define constantes do sistema e retorna uma
 *             instância PDO pronta para uso em todo o projeto.
 * ============================================================
 */

// ── Fuso horário do sistema (Brasil) ──────────────────────────
date_default_timezone_set('America/Sao_Paulo');

// ── Configurações do Banco de Dados ───────────────────────────
define('DB_HOST',    'localhost');
define('DB_PORT',    '3308');
define('DB_NAME',    'ditech');
define('DB_USER',    'root');       // Altere se necessário
define('DB_PASS',    '123456');           // Altere se necessário
define('DB_CHARSET', 'utf8mb4');

// ── Configurações gerais do sistema ───────────────────────────
define('SISTEMA_NOME',    'DiTech');
define('SISTEMA_VERSAO',  '1.0.0');
define('BASE_URL',        'http://localhost:8080/ditechnv');
define('BASE_PATH',       dirname(__DIR__));  // Raiz do projeto

// ── Configurações de sessão ────────────────────────────────────
define('SESSION_NAME',     'ditech_sess');
define('SESSION_LIFETIME', 7200);   // 2 horas em segundos
define('SESSION_TIMEOUT',  1800);   // 30 min de inatividade

// ── Configurações de segurança ─────────────────────────────────
define('MAX_LOGIN_ATTEMPTS', 5);    // Tentativas antes de bloquear
define('LOCKOUT_TIME',       900);  // 15 minutos de bloqueio (segundos)
define('BCRYPT_COST',        12);   // Custo do hash de senha

// ── Ambiente (development | production) ───────────────────────
define('APP_ENV', 'development');

// Exibe erros apenas em desenvolvimento
if (APP_ENV === 'development') {
    ini_set('display_errors', 1);
    ini_set('display_startup_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}

// ══════════════════════════════════════════════════════════════
//  FUNÇÃO: Retorna conexão PDO (Singleton simples)
// ══════════════════════════════════════════════════════════════
function getDB(): PDO
{
    static $pdo = null;         // Mantém a mesma instância durante a requisição

    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            DB_HOST, DB_PORT, DB_NAME, DB_CHARSET
        );

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,   // Lança exceções em erros
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,         // Retorna arrays associativos
            PDO::ATTR_EMULATE_PREPARES   => false,                     // Prepared statements reais
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci",
        ];

        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Em produção, logue o erro e exiba mensagem genérica
            if (APP_ENV === 'development') {
                die('<pre style="color:red;font-family:monospace;padding:20px">
                    <strong>❌ Erro de conexão com o banco de dados:</strong><br>
                    ' . htmlspecialchars($e->getMessage()) . '
                </pre>');
            } else {
                error_log('DB Connection Error: ' . $e->getMessage());
                die('<h3 style="color:red;font-family:sans-serif;text-align:center;margin-top:50px">
                    Serviço temporariamente indisponível. Tente novamente em instantes.
                </h3>');
            }
        }
    }

    return $pdo;
}
