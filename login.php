<?php
/**
 * ============================================================
 *  DiTech — Tela de Login
 *  Arquivo: login.php (raiz do projeto)
 *  Descrição: Autenticação do usuário com visual moderno,
 *             proteção CSRF, bloqueio por tentativas e
 *             redirecionamento pós-login.
 * ============================================================
 */

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/src/Auth.php';

$auth = new Auth();

// Se já estiver logado, vai direto pro dashboard
if ($auth->estaLogado()) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}

$erro    = '';
$sucesso = '';
$login   = '';

// ── Mensagem de timeout ───────────────────────────────────────
if (isset($_GET['motivo']) && $_GET['motivo'] === 'timeout') {
    $erro = 'Sua sessão expirou por inatividade. Faça login novamente.';
}

// ── Processa o formulário ─────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Valida token CSRF
    $tokenEnviado = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['token_csrf'] ?? '', $tokenEnviado)) {
        $erro = 'Requisição inválida. Recarregue a página e tente novamente.';
    } else {
        $loginInput = trim($_POST['login']    ?? '');
        $senhaInput =      $_POST['senha']    ?? '';
        $lembrar    =      isset($_POST['lembrar']);

        $resultado = $auth->login($loginInput, $senhaInput, $lembrar);

        if ($resultado['sucesso']) {
            // Redireciona para a página que o usuário tentou acessar (se houver)
            $redirect = filter_var($_GET['redirect'] ?? '', FILTER_SANITIZE_URL);
            $destino  = (!empty($redirect) && str_starts_with($redirect, '/'))
                        ? $redirect
                        : BASE_URL . '/dashboard.php';
            header('Location: ' . $destino);
            exit;
        }

        $erro  = $resultado['mensagem'];
        $login = htmlspecialchars($loginInput, ENT_QUOTES, 'UTF-8');
    }
}

// Gera token CSRF para o formulário
if (empty($_SESSION['token_csrf'])) {
    $_SESSION['token_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['token_csrf'];
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — DiTech</title>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">

<link rel="stylesheet" href="<?= BASE_URL ?>/css/styler-login.css">

<style>
    /* ----------------- LOCAL ONDE HAVIA O STYLER - FOI MOVIDO PARA O "SYTLER-LOGIN" -----------------*/
</style>

</head>
<body>

<div class="login-card">

    <!-- HEADER -->
    <div class="card-header">
        <div class="logo-icon">
            <!-- Ícone monitor + dispositivo (fiel à referência) -->
            <svg viewBox="0 0 34 34" fill="none" xmlns="http://www.w3.org/2000/svg">
                <!-- Monitor -->
                <rect x="1" y="4" width="22" height="16" rx="2.5" stroke="white" stroke-width="1.8" fill="none"/>
                <rect x="8"  y="20" width="8" height="3" fill="white" opacity="0.7"/>
                <rect x="5"  y="23" width="14" height="1.5" rx="0.75" fill="white" opacity="0.5"/>
                <!-- Smartphone ao lado -->
                <rect x="25" y="10" width="8" height="14" rx="1.8" stroke="white" stroke-width="1.6" fill="none"/>
                <rect x="27.5" y="22" width="3" height="1" rx="0.5" fill="white" opacity="0.6"/>
                <!-- Detalhes tela monitor -->
                <line x1="5"  y1="12" x2="11" y2="12" stroke="white" stroke-width="1.3" stroke-linecap="round" opacity="0.8"/>
                <line x1="5"  y1="15" x2="9"  y2="15" stroke="white" stroke-width="1.3" stroke-linecap="round" opacity="0.6"/>
                <!-- Ponto accent -->
                <circle cx="17" cy="13" r="2.5" stroke="white" stroke-width="1.3" fill="none" opacity="0.9"/>
            </svg>
        </div>
        <h1 class="card-title">DiTech</h1>
        <p class="card-subtitle">Sistema de Gestão de Serviços de TI</p>
    </div>

    <!-- BODY -->
    <div class="card-body">

        <!-- Alertas -->
        <?php if ($erro): ?>
        <div class="alert alert-danger">
            <i class="fa-solid fa-circle-xmark"></i>
            <span><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <?php endif; ?>

        <?php if ($sucesso): ?>
        <div class="alert alert-success">
            <i class="fa-solid fa-circle-check"></i>
            <span><?= htmlspecialchars($sucesso, ENT_QUOTES, 'UTF-8') ?></span>
        </div>
        <?php endif; ?>

        <!-- Formulário -->
        <form method="POST" action="" id="formLogin" autocomplete="on" novalidate>

            <!-- Token CSRF -->
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">

            <!-- Campo E-mail / Login -->
            <div class="field">
                <div class="input-wrap">
                    <i class="fa-regular fa-envelope input-icon"></i>
                    <input
                        type="text"
                        id="login"
                        name="login"
                        class="form-input"
                        placeholder="E-mail ou login"
                        value="<?= $login ?>"
                        autocomplete="username"
                        spellcheck="false"
                        required
                        autofocus
                    >
                </div>
            </div>

            <!-- Campo Senha -->
            <div class="field">
                <div class="input-wrap">
                    <i class="fa-solid fa-lock input-icon"></i>
                    <input
                        type="password"
                        id="senha"
                        name="senha"
                        class="form-input"
                        placeholder="Senha"
                        autocomplete="current-password"
                        required
                        style="padding-right: 44px"
                    >
                    <button type="button" class="toggle-senha" id="toggleSenha" tabindex="-1" title="Mostrar/ocultar senha">
                        <i class="fa-regular fa-eye" id="iconeSenha"></i>
                    </button>
                </div>
                <div class="caps-warning" id="capsWarning">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                    Caps Lock ativado
                </div>
            </div>

            <!-- Lembrar-me + Esqueceu -->
            <div class="row-remember">
                <label class="checkbox-wrap">
                    <input type="checkbox" name="lembrar" id="lembrar">
                    <span class="checkbox-label">Lembrar-me</span>
                </label>
                <a href="recuperar_senha.php" class="link-forgot">Esqueceu a senha?</a>
            </div>

            <!-- Botão -->
            <button type="submit" class="btn-login" id="btnLogin">
                <span class="spinner" id="spinner"></span>
                <i class="fa-solid fa-right-to-bracket" id="iconeBtn"></i>
                <span id="textoBtn">Entrar</span>
            </button>

        </form>
    </div>

    <!-- FOOTER -->
    <div class="card-footer">
        <p class="footer-text">© <?= date('Y') ?> DiTech — Todos os direitos reservados</p>
    </div>

</div>

<script>
// ── Mostrar/ocultar senha ─────────────────────────────────────
document.getElementById('toggleSenha').addEventListener('click', function () {
    const input  = document.getElementById('senha');
    const icone  = document.getElementById('iconeSenha');
    const visivel = input.type === 'text';
    input.type   = visivel ? 'password' : 'text';
    icone.className = visivel ? 'fa-regular fa-eye' : 'fa-regular fa-eye-slash';
});

// ── Detector de Caps Lock ─────────────────────────────────────
document.getElementById('senha').addEventListener('keyup', function (e) {
    const caps = e.getModifierState && e.getModifierState('CapsLock');
    document.getElementById('capsWarning').classList.toggle('show', caps);
});

// ── Spinner no envio do formulário ────────────────────────────
document.getElementById('formLogin').addEventListener('submit', function () {
    const btn     = document.getElementById('btnLogin');
    const spinner = document.getElementById('spinner');
    const icone   = document.getElementById('iconeBtn');
    const texto   = document.getElementById('textoBtn');

    // Validação simples antes de enviar
    const login = document.getElementById('login').value.trim();
    const senha = document.getElementById('senha').value;

    if (!login || !senha) return; // HTML5 vai mostrar o erro

    btn.disabled        = true;
    spinner.style.display = 'block';
    icone.style.display   = 'none';
    texto.textContent     = 'Entrando...';
});

// ── Auto-ocultar alertas após 6 segundos ─────────────────────
const alertas = document.querySelectorAll('.alert');
alertas.forEach(function (a) {
    setTimeout(function () {
        a.style.transition = 'opacity 0.5s';
        a.style.opacity    = '0';
        setTimeout(function () { a.remove(); }, 500);
    }, 6000);
});
</script>

</body>
</html>
