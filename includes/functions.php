<?php
/**
 * ============================================================
 *  DiTech — Funções Auxiliares Globais
 *  Arquivo: includes/functions.php
 * ============================================================
 */

if (!function_exists('h')) {
    function h(?string $v): string {
        return htmlspecialchars($v ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('input')) {
    function input(string $nome, string $origem = 'POST', mixed $padrao = ''): mixed {
        return match(strtoupper($origem)) {
            'GET'     => $_GET[$nome]     ?? $padrao,
            'POST'    => $_POST[$nome]    ?? $padrao,
            'SESSION' => $_SESSION[$nome] ?? $padrao,
            default   => $padrao,
        };
    }
}

if (!function_exists('csrfField')) {
    function csrfField(): string {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return '<input type="hidden" name="csrf_token" value="' . h($_SESSION['csrf_token']) . '">';
    }
}

if (!function_exists('getDB')) {
    function getDB(): PDO {
        static $pdo = null;
        if ($pdo === null) {
            $cfg = require dirname(__DIR__) . '/config/database.php';
            $dsn = "mysql:host={$cfg['host']};dbname={$cfg['dbname']};charset=utf8mb4";
            $pdo = new PDO($dsn, $cfg['user'], $cfg['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return $pdo;
    }
}

if (!function_exists('moeda')) {
    function moeda(float|string|null $v): string {
        return 'R$ ' . number_format((float)($v ?? 0), 2, ',', '.');
    }
}

if (!function_exists('dataFormatada')) {
    function dataFormatada(?string $data, bool $hora = false): string {
        if (empty($data)) return '—';
        $formato = $hora ? 'd/m/Y H:i' : 'd/m/Y';
        $dt = DateTime::createFromFormat('Y-m-d H:i:s', $data)
           ?: DateTime::createFromFormat('Y-m-d', $data);
        return $dt ? $dt->format($formato) : h($data);
    }
}

if (!function_exists('dataParaBanco')) {
    function dataParaBanco(?string $v): ?string {
        if (empty($v)) return null;
        $dt = DateTime::createFromFormat('d/m/Y', trim($v));
        return $dt ? $dt->format('Y-m-d') : null;
    }
}

if (!function_exists('valorParaFloat')) {
    function valorParaFloat(string|null $v): float {
        if (empty($v)) return 0.0;
        return (float) str_replace(['.', ','], ['', '.'], $v);
    }
}

if (!function_exists('gerarNumero')) {
    function gerarNumero(string $tabela): string {
        $db     = getDB();
        $coluna = match($tabela) {
            'os'    => 'ordens_servico',
            'venda' => 'vendas',
            default => $tabela,
        };
        $ultimo = $db->query("SELECT MAX(CAST(numero AS UNSIGNED)) FROM {$coluna}")->fetchColumn();
        return str_pad((int)$ultimo + 1, 2, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('pode')) {
    function pode(string $modulo, string $acao): bool {
        global $auth;
        if (!isset($auth) || !$auth->estaLogado()) return false;
        try {
            return $auth->temPermissao($modulo, $acao);
        } catch (Throwable) {
            return false;
        }
    }
}

if (!function_exists('contarNotificacoes')) {
    function contarNotificacoes(): int {
        global $auth;
        if (!isset($auth) || !$auth->estaLogado()) return 0;
        try {
            $db   = getDB();
            $uid  = $auth->getId();
            $stmt = $db->prepare("
                SELECT COUNT(*) FROM notificacoes
                WHERE lida = 0
                  AND (usuario_id = :uid OR usuario_id IS NULL)
            ");
            $stmt->execute([':uid' => $uid]);
            return (int)$stmt->fetchColumn();
        } catch (Throwable) {
            return 0;
        }
    }
}

if (!function_exists('exibirFlash')) {
    function exibirFlash(): string {
        global $auth;
        $tipos = [
            'sucesso' => ['alert-success', 'fa-circle-check'],
            'erro'    => ['alert-danger',  'fa-circle-xmark'],
            'aviso'   => ['alert-warning', 'fa-triangle-exclamation'],
            'info'    => ['alert-info',    'fa-circle-info'],
        ];
        foreach ($tipos as $chave => [$classe, $icone]) {
            $msg = null;
            if (isset($auth) && method_exists($auth, 'getFlash')) {
                $msg = $auth->getFlash($chave);
            } elseif (!empty($_SESSION['flash_' . $chave])) {
                $msg = $_SESSION['flash_' . $chave];
                unset($_SESSION['flash_' . $chave]);
            }
            if ($msg) {
                return '<div class="alert ' . $classe . '" id="flashMessage">'
                     . '<i class="fa-solid ' . $icone . '"></i>'
                     . '<div>' . h($msg) . '</div>'
                     . '<button class="alert-close" onclick="this.parentElement.remove()">'
                     . '<i class="fa-solid fa-xmark"></i></button>'
                     . '</div>';
            }
        }
        return '';
    }
}

if (!function_exists('redirecionar')) {
    function redirecionar(string $url): never {
        header('Location: ' . BASE_URL . $url);
        exit;
    }
}

if (!function_exists('badgePerfil')) {
    function badgePerfil(?string $perfil): string {
        $p = strtolower(trim($perfil ?? ''));
        $map = [
            'administrador' => ['badge-admin',      '👑'],
            'gerente'       => ['badge-gerente',     '📊'],
            'financeiro'    => ['badge-financeiro',  '💰'],
            'atendente'     => ['badge-atendente',   '🎧'],
            'tecnico'       => ['badge-tecnico',     '🛠️'],
            'técnico'       => ['badge-tecnico',     '🛠️'],
        ];
        [$classe, $icone] = $map[$p] ?? ['badge-secondary', '👤'];
        return '<span class="badge-perfil ' . $classe . '">'
             . '<span class="badge-icon">' . $icone . '</span>'
             . h($perfil ?: '—')
             . '</span>';
    }
}

if (!function_exists('badgeAtivo')) {
    function badgeAtivo(bool|int $ativo): string {
        return $ativo
            ? '<span class="badge-status badge-success">&#x25CF; Ativo</span>'
            : '<span class="badge-status badge-danger">&#x25CF; Inativo</span>';
    }
}
