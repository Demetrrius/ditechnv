<?php
/**
 * ============================================================
 *  DiTech — Classe de Autenticação
 *  Arquivo: src/Auth.php
 * ============================================================
 */

require_once dirname(__DIR__) . '/config/database.php';

class Auth
{
    private PDO $db;

    public function __construct()
    {
        $this->db = getDB();
        $this->iniciarSessao();
    }

    // ══════════════════════════════════════════════════════════
    //  SESSÃO
    // ══════════════════════════════════════════════════════════

    private function iniciarSessao(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_name(SESSION_NAME);
            session_set_cookie_params([
                'lifetime' => SESSION_LIFETIME,
                'path'     => '/',
                'secure'   => false,
                'httponly' => true,
                'samesite' => 'Strict',
            ]);
            session_start();
        }
    }

    public function estaLogado(): bool
    {
        if (empty($_SESSION['usuario_id'])) {
            return false;
        }

        if (isset($_SESSION['ultimo_acesso'])) {
            $inativo = time() - $_SESSION['ultimo_acesso'];
            if ($inativo > SESSION_TIMEOUT) {
                $this->logout('timeout');
                return false;
            }
        }

        $_SESSION['ultimo_acesso'] = time();
        return true;
    }

    public function exigirLogin(): void
    {
        if (!$this->estaLogado()) {
            $url = urlencode($_SERVER['REQUEST_URI'] ?? '');
            header('Location: ' . BASE_URL . '/login.php?redirect=' . $url);
            exit;
        }
    }

    // ══════════════════════════════════════════════════════════
    //  LOGIN
    // ══════════════════════════════════════════════════════════

    public function login(string $login, string $senha, bool $lembrar = false): array
    {
        $login = trim($login);

        if (empty($login) || empty($senha)) {
            return ['sucesso' => false, 'mensagem' => 'Informe o login e a senha.'];
        }

        $bloqueio = $this->verificarBloqueio($login);
        if ($bloqueio['bloqueado']) {
            $min = ceil($bloqueio['restante'] / 60);
            return [
                'sucesso'  => false,
                'mensagem' => "Conta temporariamente bloqueada. Tente novamente em {$min} minuto(s).",
            ];
        }

        // USA PARAMETROS POSICIONAIS ? — evita HY093 por named param duplicado
        $stmt = $this->db->prepare(
            "SELECT u.id, u.nome, u.login, u.email, u.senha,
                    u.ativo, u.foto, u.perfil_id, p.nome AS perfil_nome
             FROM   usuarios u
             JOIN   perfis_acesso  p ON p.id = u.perfil_id
             WHERE  u.login = ?
                OR  u.email = ?
             LIMIT  1"
        );
        $stmt->execute([$login, $login]);
        $usuario = $stmt->fetch();

        if (!$usuario) {
            $this->registrarLog(null, $login, 'login_erro', 'Usuario nao encontrado');
            return ['sucesso' => false, 'mensagem' => 'Login ou senha incorretos.'];
        }

        if (!$usuario['ativo']) {
            $this->registrarLog($usuario['id'], $login, 'login_erro', 'Conta inativa');
            return ['sucesso' => false, 'mensagem' => 'Sua conta esta desativada. Contate o administrador.'];
        }

        if (!password_verify($senha, $usuario['senha'])) {
            $tentativas = $this->contarTentativas($login);
            $restam     = MAX_LOGIN_ATTEMPTS - $tentativas;
            $this->registrarLog($usuario['id'], $login, 'login_erro', 'Senha incorreta');

            if ($restam <= 0) {
                return ['sucesso' => false, 'mensagem' => 'Conta bloqueada por excesso de tentativas. Aguarde 15 minutos.'];
            }

            return [
                'sucesso'  => false,
                'mensagem' => "Login ou senha incorretos. Tentativas restantes: {$restam}.",
            ];
        }

        if (password_needs_rehash($usuario['senha'], PASSWORD_BCRYPT, ['cost' => BCRYPT_COST])) {
            $novoHash = password_hash($senha, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
            $this->db->prepare("UPDATE usuarios SET senha = ? WHERE id = ?")
                     ->execute([$novoHash, $usuario['id']]);
        }

        $this->criarSessao($usuario);
        $this->atualizarUltimoAcesso($usuario['id']);
        $this->registrarLog($usuario['id'], $login, 'login_ok', '');

        return ['sucesso' => true, 'mensagem' => 'Login realizado com sucesso.'];
    }

    private function criarSessao(array $usuario): void
    {
        session_regenerate_id(true);

        $_SESSION['usuario_id']    = $usuario['id'];
        $_SESSION['usuario_nome']  = $usuario['nome'];
        $_SESSION['usuario_login'] = $usuario['login'];
        $_SESSION['usuario_email'] = $usuario['email'];
        $_SESSION['usuario_foto']  = $usuario['foto'];
        $_SESSION['perfil_id']     = $usuario['perfil_id'];
        $_SESSION['perfil_nome']   = $usuario['perfil_nome'];
        $_SESSION['ultimo_acesso'] = time();
        $_SESSION['ip_origem']     = $this->getIP();
        $_SESSION['token_csrf']    = bin2hex(random_bytes(32));
    }

    // ══════════════════════════════════════════════════════════
    //  LOGOUT
    // ══════════════════════════════════════════════════════════

    public function logout(string $motivo = 'manual'): void
    {
        if (!empty($_SESSION['usuario_id'])) {
            $this->registrarLog($_SESSION['usuario_id'], $_SESSION['usuario_login'] ?? '', 'logout', $motivo);
        }

        $_SESSION = [];
        session_destroy();

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(), '', time() - 42000,
                $params['path'], $params['domain'],
                $params['secure'], $params['httponly']
            );
        }

        $query = $motivo === 'timeout' ? '?motivo=timeout' : '';
        header('Location: ' . BASE_URL . '/login.php' . $query);
        exit;
    }

    // ══════════════════════════════════════════════════════════
    //  PERMISSOES
    // ══════════════════════════════════════════════════════════

    public function temPermissao(string $modulo, string $acao = 'visualizar'): bool
    {
        if (!$this->estaLogado()) return false;

        if ($_SESSION['perfil_id'] == 1) return true;

        $acoes_validas = ['visualizar', 'criar', 'editar', 'excluir'];
        if (!in_array($acao, $acoes_validas)) return false;

        $cacheKey = "perm_{$modulo}_{$acao}";
        if (isset($_SESSION[$cacheKey])) {
            return (bool) $_SESSION[$cacheKey];
        }

        $stmt = $this->db->prepare(
            "SELECT `{$acao}` FROM permissoes
             WHERE  perfil_id = ?
               AND  modulo    = ?
             LIMIT  1"
        );
        $stmt->execute([$_SESSION['perfil_id'], $modulo]);

        $result = $stmt->fetchColumn();
        $_SESSION[$cacheKey] = (bool) $result;

        return (bool) $result;
    }

    public function exigirPermissao(string $modulo, string $acao = 'visualizar'): void
    {
        $this->exigirLogin();

        if (!$this->temPermissao($modulo, $acao)) {
            $_SESSION['flash_erro'] = 'Voce nao tem permissao para acessar esta area.';
            header('Location: ' . BASE_URL . '/dashboard.php');
            exit;
        }
    }

    // ══════════════════════════════════════════════════════════
    //  DADOS DO USUARIO LOGADO
    // ══════════════════════════════════════════════════════════

    public function getId(): ?int
    {
        return $_SESSION['usuario_id'] ?? null;
    }

    public function getNome(): string
    {
        return $_SESSION['usuario_nome'] ?? '';
    }

    public function getIniciais(): string
    {
        $partes = explode(' ', trim($this->getNome()));
        $ini    = strtoupper(substr($partes[0], 0, 1));
        if (count($partes) > 1) {
            $ini .= strtoupper(substr(end($partes), 0, 1));
        }
        return $ini;
    }

    public function getPerfil(): string
    {
        return $_SESSION['perfil_nome'] ?? '';
    }

    public function getTokenCSRF(): string
    {
        return $_SESSION['token_csrf'] ?? '';
    }

    public function validarCSRF(string $token): bool
    {
        return hash_equals($_SESSION['token_csrf'] ?? '', $token);
    }

    // ══════════════════════════════════════════════════════════
    //  CONTROLE DE TENTATIVAS
    // ══════════════════════════════════════════════════════════

    private function verificarBloqueio(string $login): array
    {
        $ip = $this->getIP();

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM log_acesso
             WHERE  (login = ? OR ip = ?)
               AND  acao      = 'login_erro'
               AND  criado_em >= DATE_SUB(NOW(), INTERVAL ? SECOND)"
        );
        $stmt->execute([$login, $ip, LOCKOUT_TIME]);
        $tentativas = (int) $stmt->fetchColumn();

        if ($tentativas >= MAX_LOGIN_ATTEMPTS) {
            $stmt2 = $this->db->prepare(
                "SELECT TIMESTAMPDIFF(SECOND, MAX(criado_em), NOW())
                 FROM   log_acesso
                 WHERE  (login = ? OR ip = ?)
                   AND  acao = 'login_erro'"
            );
            $stmt2->execute([$login, $ip]);
            $decorrido = (int) $stmt2->fetchColumn();

            return ['bloqueado' => true, 'restante' => max(0, LOCKOUT_TIME - $decorrido)];
        }

        return ['bloqueado' => false, 'restante' => 0];
    }

    private function contarTentativas(string $login): int
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM log_acesso
             WHERE  login     = ?
               AND  acao      = 'login_erro'
               AND  criado_em >= DATE_SUB(NOW(), INTERVAL ? SECOND)"
        );
        $stmt->execute([$login, LOCKOUT_TIME]);
        return (int) $stmt->fetchColumn();
    }

    private function registrarTentativa(string $login, bool $sucesso): void {}

    private function limparTentativas(string $login): void {}

    // ══════════════════════════════════════════════════════════
    //  LOG DE AUDITORIA
    // ══════════════════════════════════════════════════════════

    private function registrarLog(?int $usuarioId, string $login, string $acao, string $detalhes = ''): void
    {
        try {
            $this->db->prepare(
                "INSERT INTO log_acesso (usuario_id, login, ip, acao, detalhes)
                 VALUES (?, ?, ?, ?, ?)"
            )->execute([$usuarioId, $login, $this->getIP(), $acao, $detalhes]);
        } catch (PDOException $e) {
            error_log('Auth log error: ' . $e->getMessage());
        }
    }

    private function atualizarUltimoAcesso(int $id): void
    {
        $this->db->prepare("UPDATE usuarios SET ultimo_acesso = NOW() WHERE id = ?")
                 ->execute([$id]);
    }

    // ══════════════════════════════════════════════════════════
    //  UTILITARIOS
    // ══════════════════════════════════════════════════════════

    private function getIP(): string
    {
        foreach (['HTTP_CF_CONNECTING_IP', 'HTTP_X_REAL_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $h) {
            if (!empty($_SERVER[$h])) {
                $ip = trim(explode(',', $_SERVER[$h])[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) return $ip;
            }
        }
        return '0.0.0.0';
    }

    public static function hashSenha(string $senha): string
    {
        return password_hash($senha, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
    }

    public function getFlash(string $tipo = 'erro'): string
    {
        $key = "flash_{$tipo}";
        $msg = $_SESSION[$key] ?? '';
        unset($_SESSION[$key]);
        return $msg;
    }

    public function setFlash(string $tipo, string $mensagem): void
    {
        $_SESSION["flash_{$tipo}"] = $mensagem;
    }
}
