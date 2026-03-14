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
<style>
/* ── Reset ─────────────────────────────────────────────────── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

body {
    font-family: 'Sora', sans-serif;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    /* Fundo degradê roxo/azul exato da referência */
    background: linear-gradient(135deg, #6B4FBB 0%, #5B6FD4 40%, #7B8FE8 100%);
    padding: 20px;
    position: relative;
    overflow: hidden;
}

/* Círculos decorativos de fundo */
body::before,
body::after {
    content: '';
    position: absolute;
    border-radius: 50%;
    opacity: 0.15;
    pointer-events: none;
}

body::before {
    width: 500px;
    height: 500px;
    background: radial-gradient(circle, #ffffff, transparent);
    top: -150px;
    left: -150px;
}

body::after {
    width: 400px;
    height: 400px;
    background: radial-gradient(circle, #ffffff, transparent);
    bottom: -120px;
    right: -100px;
}

/* ── Card principal ─────────────────────────────────────────── */
.login-card {
    width: 100%;
    max-width: 400px;
    background: #ffffff;
    border-radius: 20px;
    overflow: hidden;
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.25),
                0 8px 20px rgba(0, 0, 0, 0.15);
    position: relative;
    z-index: 1;
    animation: slideUp 0.5s cubic-bezier(0.34, 1.56, 0.64, 1);
}

@keyframes slideUp {
    from { opacity: 0; transform: translateY(30px) scale(0.97); }
    to   { opacity: 1; transform: translateY(0)    scale(1); }
}

/* ── Header do card (degradê azul/roxo) ─────────────────────── */
.card-header {
    background: linear-gradient(135deg, #5B6FD4 0%, #7B5FCC 100%);
    padding: 36px 32px 32px;
    text-align: center;
    position: relative;
    overflow: hidden;
}

.card-header::before {
    content: '';
    position: absolute;
    width: 200px;
    height: 200px;
    border-radius: 50%;
    background: rgba(255,255,255,0.07);
    top: -60px;
    right: -60px;
}

.card-header::after {
    content: '';
    position: absolute;
    width: 150px;
    height: 150px;
    border-radius: 50%;
    background: rgba(255,255,255,0.05);
    bottom: -40px;
    left: -40px;
}

/* Ícone do monitor/logo */
.logo-icon {
    width: 60px;
    height: 60px;
    margin: 0 auto 16px;
    background: rgba(255, 255, 255, 0.2);
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    z-index: 1;
    backdrop-filter: blur(10px);
}

.logo-icon svg {
    width: 34px;
    height: 34px;
}

.card-title {
    font-size: 26px;
    font-weight: 800;
    color: #ffffff;
    letter-spacing: -0.5px;
    margin-bottom: 6px;
    position: relative;
    z-index: 1;
}

.card-subtitle {
    font-size: 13px;
    color: rgba(255, 255, 255, 0.8);
    font-weight: 400;
    position: relative;
    z-index: 1;
}

/* ── Corpo do card ──────────────────────────────────────────── */
.card-body {
    padding: 32px;
}

/* ── Alerta de erro ─────────────────────────────────────────── */
.alert {
    display: flex;
    align-items: flex-start;
    gap: 10px;
    padding: 12px 16px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 500;
    margin-bottom: 20px;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(-6px); }
    to   { opacity: 1; transform: translateY(0); }
}

.alert-danger {
    background: #FEF2F2;
    color: #DC2626;
    border: 1px solid #FECACA;
}

.alert-warning {
    background: #FFFBEB;
    color: #D97706;
    border: 1px solid #FDE68A;
}

.alert-success {
    background: #F0FDF4;
    color: #16A34A;
    border: 1px solid #BBF7D0;
}

.alert i { font-size: 15px; margin-top: 1px; flex-shrink: 0; }

/* ── Campos de formulário ───────────────────────────────────── */
.field {
    margin-bottom: 16px;
    position: relative;
}

.field-label {
    font-size: 11px;
    font-weight: 600;
    color: #6B7A99;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    margin-bottom: 6px;
    display: block;
}

.input-wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.input-icon {
    position: absolute;
    left: 14px;
    color: #9BA8C0;
    font-size: 14px;
    pointer-events: none;
    transition: color 0.2s;
}

.form-input {
    width: 100%;
    padding: 13px 14px 13px 40px;
    background: #F3F6FF;
    border: 1.5px solid #E2E8F8;
    border-radius: 10px;
    font-family: 'Sora', sans-serif;
    font-size: 14px;
    color: #0D1B3E;
    outline: none;
    transition: all 0.25s;
}

.form-input::placeholder { color: #9BA8C0; }

.form-input:focus {
    background: #ffffff;
    border-color: #5B6FD4;
    box-shadow: 0 0 0 3px rgba(91, 111, 212, 0.12);
}

.form-input:focus + .input-icon,
.input-wrap:focus-within .input-icon {
    color: #5B6FD4;
}

/* Ícone olho — mostrar/ocultar senha */
.toggle-senha {
    position: absolute;
    right: 14px;
    background: none;
    border: none;
    cursor: pointer;
    color: #9BA8C0;
    font-size: 14px;
    padding: 4px;
    transition: color 0.2s;
}

.toggle-senha:hover { color: #5B6FD4; }

/* ── Lembrar-me + Esqueceu ──────────────────────────────────── */
.row-remember {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 24px;
}

.checkbox-wrap {
    display: flex;
    align-items: center;
    gap: 8px;
    cursor: pointer;
}

.checkbox-wrap input[type="checkbox"] {
    width: 16px;
    height: 16px;
    accent-color: #5B6FD4;
    cursor: pointer;
}

.checkbox-label {
    font-size: 13px;
    color: #6B7A99;
    font-weight: 500;
    cursor: pointer;
    user-select: none;
}

.link-forgot {
    font-size: 13px;
    font-weight: 600;
    color: #5B6FD4;
    text-decoration: none;
    transition: color 0.2s;
}

.link-forgot:hover { color: #3B4FB4; text-decoration: underline; }

/* ── Botão Entrar ───────────────────────────────────────────── */
.btn-login {
    width: 100%;
    padding: 14px;
    background: linear-gradient(135deg, #5B6FD4, #7B5FCC);
    color: white;
    border: none;
    border-radius: 12px;
    font-family: 'Sora', sans-serif;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    transition: all 0.25s;
    letter-spacing: 0.3px;
    box-shadow: 0 4px 16px rgba(91, 111, 212, 0.4);
}

.btn-login:hover {
    background: linear-gradient(135deg, #4A5EC3, #6A4EBB);
    transform: translateY(-1px);
    box-shadow: 0 6px 22px rgba(91, 111, 212, 0.5);
}

.btn-login:active {
    transform: translateY(0);
    box-shadow: 0 3px 10px rgba(91, 111, 212, 0.3);
}

.btn-login:disabled {
    opacity: 0.7;
    cursor: not-allowed;
    transform: none;
}

/* Spinner de carregamento */
.spinner {
    display: none;
    width: 18px;
    height: 18px;
    border: 2px solid rgba(255,255,255,0.4);
    border-top-color: #fff;
    border-radius: 50%;
    animation: spin 0.7s linear infinite;
}

@keyframes spin { to { transform: rotate(360deg); } }

/* ── Rodapé do card ─────────────────────────────────────────── */
.card-footer {
    text-align: center;
    padding: 16px 32px 24px;
    border-top: 1px solid #F0F4FF;
}

.footer-text {
    font-size: 12px;
    color: #9BA8C0;
}

/* ── Indicador de Caps Lock ─────────────────────────────────── */
.caps-warning {
    display: none;
    font-size: 11px;
    color: #D97706;
    margin-top: 5px;
    align-items: center;
    gap: 4px;
}

.caps-warning.show { display: flex; }

/* ── Barra de força da senha (visual) ───────────────────────── */
/* (não obrigatória no login, mas útil no futuro) */

/* ── Responsivo ─────────────────────────────────────────────── */
@media (max-width: 440px) {
    .card-header { padding: 28px 24px 24px; }
    .card-body   { padding: 24px; }
    .card-footer { padding: 14px 24px 20px; }
}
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
