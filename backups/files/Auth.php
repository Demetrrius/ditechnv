<?php
/**
 * ============================================================
 *  DiTech — Classe de Autenticação
 *  Arquivo: src/Auth.php
 *  Descrição: Gerencia login, logout, sessões, bloqueio por
 *             tentativas e verificação de permissões por módulo.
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

    /**
     * Inicia a sessão com configurações seguras.
     */
    private function iniciarSessao(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_name(SESSION_NAME);

            session_set_cookie_params([
                'lifetime' => SESSION_LIFETIME,
                'path'     => '/',
                'secure'   => false,         // true em produção com HTTPS
                'httponly' => true,           // Impede acesso via JavaScript
                'samesite' => 'Strict',       // Proteção CSRF
            ]);

            session_start();
        }
    }

    /**
     * Verifica se o usuário está logado e se a sessão não expirou por inatividade.
     */
    public function estaLogado(): bool
    {
        if (empty($_SESSION['usuario_id'])) {
            return false;
        }

        // Verifica timeout de inatividade
        if (isset($_SESSION['ultimo_acesso'])) {
            $inativo = time() - $_SESSION['ultimo_acesso'];
            if ($inativo > SESSION_TIMEOUT) {
                $this->logout('timeout');
                return false;
            }
        }

        // Atualiza timestamp de última atividade
        $_SESSION['ultimo_acesso'] = time();
        return true;
    }

    /**
     * Redireciona para o login se não estiver autenticado.
     */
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

    /**
     * Tenta autenticar o usuário.
     *
     * @return array ['sucesso' => bool, 'mensagem' => string]
     */
    public function login(string $login, string $senha, bool $lembrar = false): array
    {
        $login = trim($login);

        // ── Valida campos vazios ──────────────────────────────
        if (empty($login) || empty($senha)) {
            return ['sucesso' => false, 'mensagem' => 'Informe o login e a senha.'];
        }

        // ── Verifica bloqueio por tentativas ─────────────────
        $bloqueio = $this->verificarBloqueio($login);
        if ($bloqueio['bloqueado']) {
            $min = ceil($bloqueio['restante'] / 60);
            return [
                'sucesso'  => false,
                'mensagem' => "Conta temporariamente bloqueada. Tente novamente em {$min} minuto(s).",
            ];
        }

        // ── Busca o usuário no banco ──────────────────────────
        $stmt = $this->db->prepare("
            SELECT u.id, u.nome, u.login, u.email, u.senha_hash,
                   u.ativo, u.foto, u.perfil_id, p.nome AS perfil_nome
            FROM   usuarios u
            JOIN   perfis   p ON p.id = u.perfil_id
            WHERE  u.login = :login
               OR  u.email = :login
            LIMIT  1
        ");
        $stmt->execute([':login' => $login]);
        $usuario = $stmt->fetch();

        // ── Usuário não encontrado ────────────────────────────
        if (!$usuario) {
            $this->registrarTentativa($login, false);
            $this->registrarLog(null, $login, 'login_erro', 'Usuário não encontrado');
            return ['sucesso' => false, 'mensagem' => 'Login ou senha incorretos.'];
        }

        // ── Usuário inativo ───────────────────────────────────
        if (!$usuario['ativo']) {
            $this->registrarLog($usuario['id'], $login, 'login_erro', 'Conta inativa');
            return ['sucesso' => false, 'mensagem' => 'Sua conta está desativada. Contate o administrador.'];
        }

        // ── Verifica a senha ──────────────────────────────────
        if (!password_verify($senha, $usuario['senha_hash'])) {
            $this->registrarTentativa($login, false);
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

        // ── Atualiza hash se necessário (rehash automático) ───
        if (password_needs_rehash($usuario['senha_hash'], PASSWORD_BCRYPT, ['cost' => BCRYPT_COST])) {
            $novoHash = password_hash($senha, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
            $this->db->prepare("UPDATE usuarios SET senha_hash = ? WHERE id = ?")
                     ->execute([$novoHash, $usuario['id']]);
        }

        // ── LOGIN BEM-SUCEDIDO ────────────────────────────────
        $this->limparTentativas($login);
        $this->criarSessao($usuario);
        $this->atualizarUltimoAcesso($usuario['id']);
        $this->registrarLog($usuario['id'], $login, 'login_ok');

        return ['sucesso' => true, 'mensagem' => 'Login realizado com sucesso.'];
    }

    /**
     * Grava os dados do usuário na sessão.
     */
    private function criarSessao(array $usuario): void
    {
        // Regenera o ID da sessão para evitar session fixation
        session_regenerate_id(true);

        $_SESSION['usuario_id']     = $usuario['id'];
        $_SESSION['usuario_nome']   = $usuario['nome'];
        $_SESSION['usuario_login']  = $usuario['login'];
        $_SESSION['usuario_email']  = $usuario['email'];
        $_SESSION['usuario_foto']   = $usuario['foto'];
        $_SESSION['perfil_id']      = $usuario['perfil_id'];
        $_SESSION['perfil_nome']    = $usuario['perfil_nome'];
        $_SESSION['ultimo_acesso']  = time();
        $_SESSION['ip_origem']      = $this->getIP();
        $_SESSION['token_csrf']     = bin2hex(random_bytes(32));
    }

    // ══════════════════════════════════════════════════════════
    //  LOGOUT
    // ══════════════════════════════════════════════════════════

    /**
     * Encerra a sessão do usuário.
     *
     * @param string $motivo 'manual' | 'timeout'
     */
    public function logout(string $motivo = 'manual'): void
    {
        if (!empty($_SESSION['usuario_id'])) {
            $this->registrarLog($_SESSION['usuario_id'], $_SESSION['usuario_login'] ?? '', 'logout', $motivo);
        }

        // Destroi todos os dados da sessão
        $_SESSION = [];
        session_destroy();

        // Remove o cookie de sessão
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
    //  PERMISSÕES
    // ══════════════════════════════════════════════════════════

    /**
     * Verifica se o usuário logado tem permissão em um módulo.
     *
     * @param string $modulo    Ex: 'clientes', 'os', 'financeiro'
     * @param string $acao      'visualizar' | 'criar' | 'editar' | 'excluir'
     */
    public function temPermissao(string $modulo, string $acao = 'visualizar'): bool
    {
        if (!$this->estaLogado()) return false;

        // Administrador tem acesso total
        if ($_SESSION['perfil_id'] == 1) return true;

        $acoes_validas = ['visualizar', 'criar', 'editar', 'excluir'];
        if (!in_array($acao, $acoes_validas)) return false;

        // Cache de permissões na sessão para evitar múltiplas queries
        $cacheKey = "perm_{$modulo}_{$acao}";
        if (isset($_SESSION[$cacheKey])) {
            return (bool) $_SESSION[$cacheKey];
        }

        $stmt = $this->db->prepare("
            SELECT `{$acao}` FROM permissoes
            WHERE  perfil_id = :perfil_id
              AND  modulo    = :modulo
            LIMIT  1
        ");
        $stmt->execute([
            ':perfil_id' => $_SESSION['perfil_id'],
            ':modulo'    => $modulo,
        ]);

        $result = $stmt->fetchColumn();
        $_SESSION[$cacheKey] = (bool) $result;

        return (bool) $result;
    }

    /**
     * Exige permissão ou redireciona com mensagem de erro.
     */
    public function exigirPermissao(string $modulo, string $acao = 'visualizar'): void
    {
        $this->exigirLogin();

        if (!$this->temPermissao($modulo, $acao)) {
            $_SESSION['flash_erro'] = 'Você não tem permissão para acessar esta área.';
            header('Location: ' . BASE_URL . '/dashboard.php');
            exit;
        }
    }

    // ══════════════════════════════════════════════════════════
    //  DADOS DO USUÁRIO LOGADO
    // ══════════════════════════════════════════════════════════

    /** Retorna o ID do usuário logado. */
    public function getId(): ?int
    {
        return $_SESSION['usuario_id'] ?? null;
    }

    /** Retorna o nome do usuário logado. */
    public function getNome(): string
    {
        return $_SESSION['usuario_nome'] ?? '';
    }

    /** Retorna as iniciais do nome para o avatar. */
    public function getIniciais(): string
    {
        $partes = explode(' ', trim($this->getNome()));
        $ini    = strtoupper(substr($partes[0], 0, 1));
        if (count($partes) > 1) {
            $ini .= strtoupper(substr(end($partes), 0, 1));
        }
        return $ini;
    }

    /** Retorna o nome do perfil do usuário logado. */
    public function getPerfil(): string
    {
        return $_SESSION['perfil_nome'] ?? '';
    }

    /** Retorna o token CSRF da sessão atual. */
    public function getTokenCSRF(): string
    {
        return $_SESSION['token_csrf'] ?? '';
    }

    /**
     * Valida o token CSRF enviado pelo formulário.
     */
    public function validarCSRF(string $token): bool
    {
        return hash_equals($_SESSION['token_csrf'] ?? '', $token);
    }

    // ══════════════════════════════════════════════════════════
    //  CONTROLE DE TENTATIVAS DE LOGIN (anti brute-force)
    // ══════════════════════════════════════════════════════════

    private function verificarBloqueio(string $login): array
    {
        $ip = $this->getIP();

        // Conta tentativas falhas nos últimos LOCKOUT_TIME segundos
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM logs_sistema
            WHERE  (login = :login OR ip = :ip)
              AND  acao      = 'login_erro'
              AND  criado_em >= DATE_SUB(NOW(), INTERVAL :segundos SECOND)
        ");
        $stmt->execute([
            ':login'    => $login,
            ':ip'       => $ip,
            ':segundos' => LOCKOUT_TIME,
        ]);

        $tentativas = (int) $stmt->fetchColumn();

        if ($tentativas >= MAX_LOGIN_ATTEMPTS) {
            // Calcula tempo restante de bloqueio
            $stmt2 = $this->db->prepare("
                SELECT TIMESTAMPDIFF(SECOND, MAX(criado_em), NOW()) AS segundos_desde
                FROM   log_acesso
                WHERE  (login = :login OR ip = :ip)
                  AND  acao = 'login_erro'
            ");
            $stmt2->execute([':login' => $login, ':ip' => $ip]);
            $decorrido = (int) $stmt2->fetchColumn();
            $restante  = LOCKOUT_TIME - $decorrido;

            return ['bloqueado' => true, 'restante' => max(0, $restante)];
        }

        return ['bloqueado' => false, 'restante' => 0];
    }

    private function contarTentativas(string $login): int
    {
        $stmt = $this->db->prepare("
            SELECT COUNT(*) FROM log_acesso
            WHERE  login    = :login
              AND  acao     = 'login_erro'
              AND  criado_em >= DATE_SUB(NOW(), INTERVAL :segundos SECOND)
        ");
        $stmt->execute([':login' => $login, ':segundos' => LOCKOUT_TIME]);
        return (int) $stmt->fetchColumn();
    }

    private function registrarTentativa(string $login, bool $sucesso): void
    {
        // Já registrado pelo registrarLog — método mantido para extensibilidade futura
    }

    private function limparTentativas(string $login): void
    {
        // As tentativas ficam no log para auditoria.
        // O bloqueio se baseia no tempo, não em exclusão de registros.
    }

    // ══════════════════════════════════════════════════════════
    //  LOG DE AUDITORIA
    // ══════════════════════════════════════════════════════════

    private function registrarLog(?int $usuarioId, string $login, string $acao, string $detalhes = ''): void
    {
        try {
            $stmt = $this->db->prepare("
                INSERT INTO log_acesso (usuario_id, login, ip, acao, detalhes)
                VALUES (:uid, :login, :ip, :acao, :det)
            ");
            $stmt->execute([
                ':uid'   => $usuarioId,
                ':login' => $login,
                ':ip'    => $this->getIP(),
                ':acao'  => $acao,
                ':det'   => $detalhes,
            ]);
        } catch (PDOException $e) {
            // Log não deve quebrar o sistema
            error_log('Auth log error: ' . $e->getMessage());
        }
    }

    private function atualizarUltimoAcesso(int $id): void
    {
        $this->db->prepare("UPDATE usuarios SET ultimo_acesso = NOW() WHERE id = ?")
                 ->execute([$id]);
    }

    // ══════════════════════════════════════════════════════════
    //  UTILITÁRIOS
    // ══════════════════════════════════════════════════════════

    /** Retorna o IP real do cliente (considera proxy/CDN). */
    private function getIP(): string
    {
        $headers = [
            'HTTP_CF_CONNECTING_IP',   // Cloudflare
            'HTTP_X_REAL_IP',
            'HTTP_X_FORWARDED_FOR',
            'REMOTE_ADDR',
        ];

        foreach ($headers as $h) {
            if (!empty($_SERVER[$h])) {
                $ip = trim(explode(',', $_SERVER[$h])[0]);
                if (filter_var($ip, FILTER_VALIDATE_IP)) {
                    return $ip;
                }
            }
        }

        return '0.0.0.0';
    }

    /**
     * Gera uma senha hash segura — use ao cadastrar/resetar senhas.
     */
    public static function hashSenha(string $senha): string
    {
        return password_hash($senha, PASSWORD_BCRYPT, ['cost' => BCRYPT_COST]);
    }

    /**
     * Retorna mensagem flash e limpa da sessão (uso único).
     */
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