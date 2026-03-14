<?php
/**
 * ============================================================
 *  DiTech — Header (Topbar)
 *  Arquivo: includes/header.php
 *  Descrição: Abre o HTML da página, carrega CSS global,
 *             renderiza a topbar com busca, notificações,
 *             troca de tema e dados do usuário.
 *
 *  Variáveis esperadas antes do include:
 *    $tituloPagina (string) — título da aba do navegador
 *    $paginaAtual  (string) — módulo ativo para breadcrumb
 * ============================================================
 */

$tituloPagina = $tituloPagina ?? 'DiTech';
$paginaAtual  = $paginaAtual  ?? 'dashboard';

// Breadcrumb map
$breadcrumbs = [
    'dashboard'    => ['Dashboard',         ''],
    'os'           => ['Ordens de Serviço', 'Atendimento'],
    'agendamentos' => ['Agendamentos',      'Atendimento'],
    'clientes'     => ['Clientes',          'Atendimento'],
    'tecnicos'     => ['Técnicos',          'Atendimento'],
    'vendas'       => ['Vendas',            'Comercial'],
    'produtos'     => ['Produtos/Estoque',  'Comercial'],
    'fornecedores' => ['Fornecedores',      'Comercial'],
    'receber'      => ['Contas a Receber',  'Financeiro'],
    'pagar'        => ['Contas a Pagar',    'Financeiro'],
    'contratos'    => ['Contratos',         'Financeiro'],
    'relatorios'   => ['Relatórios',        ''],
    'servicos'     => ['Serviços',          'Sistema'],
    'usuarios'     => ['Usuários',          'Sistema'],
    'manutencao'   => ['Manutenção BD',      'Configurações'],
    'configuracoes'=> ['Configurações',      'Configurações'],
];

[$bcLabel, $bcPai] = $breadcrumbs[$paginaAtual] ?? [$tituloPagina, ''];
$totalNotif = contarNotificacoes();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= h($tituloPagina) ?> — DiTech</title>
<link href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
<link rel="stylesheet" href="<?= BASE_URL ?>/css/styler.css">
</head>
<body id="appBody">

<div class="overlay" id="overlay" onclick="closeAllPanels()"></div>

<?php require_once __DIR__ . '/sidebar.php'; ?>

<!-- ═══════════ TOPBAR ═══════════ -->
<header class="topbar" id="topbar">

    <div class="topbar-breadcrumb">
        <i class="fa-solid fa-house"></i>
        <?php if ($bcPai): ?>
            <span style="color:var(--border)">›</span>
            <span><?= h($bcPai) ?></span>
        <?php endif; ?>
        <span style="color:var(--border)">›</span>
        <strong><?= h($bcLabel) ?></strong>
    </div>

    <div class="topbar-spacer"></div>

    <div class="topbar-search">
        <i class="fa-solid fa-magnifying-glass"></i>
        <input type="text" placeholder="Buscar clientes, OS, produtos..." id="buscaGlobal">
    </div>

    <div class="topbar-actions">

        <!-- Paleta de cores -->
        <button class="topbar-btn" title="Personalizar tema" onclick="toggleThemePanel()">
            <i class="fa-solid fa-palette"></i>
        </button>

        <!-- Notificações -->
        <button class="topbar-btn" title="Notificações" onclick="toggleNotifPanel()">
            <i class="fa-solid fa-bell"></i>
            <?php if ($totalNotif > 0): ?>
            <span class="notif-badge"><?= $totalNotif > 99 ? '99+' : $totalNotif ?></span>
            <?php endif; ?>
        </button>

        <div class="topbar-divider"></div>

        <!-- Trocar usuário -->
        <button class="topbar-btn" title="Trocar usuário"
                onclick="window.location='<?= BASE_URL ?>/logout.php?token=<?= h($auth->getTokenCSRF()) ?>'">
            <i class="fa-solid fa-user-group"></i>
        </button>

        <!-- Sair -->
        <button class="topbar-btn" title="Sair do sistema"
                onclick="confirmarLogout()">
            <i class="fa-solid fa-right-from-bracket"></i>
        </button>

        <div class="topbar-divider"></div>

        <!-- Usuário -->
        <div class="topbar-user" onclick="window.location='<?= BASE_URL ?>/usuarios/perfil.php'">
            <div class="topbar-user-avatar"><?= h($auth->getIniciais()) ?></div>
            <div class="topbar-user-info">
                <div class="topbar-user-name"><?= h($auth->getNome()) ?></div>
                <div class="topbar-user-role"><?= h($auth->getPerfil()) ?></div>
            </div>
        </div>

    </div>
</header>

<!-- ═══════════ PAINEL NOTIFICAÇÕES ═══════════ -->
<div class="notif-panel" id="notifPanel">
    <div class="notif-header">
        <div class="notif-title">🔔 Notificações</div>
        <button class="btn btn-sm btn-outline" onclick="toggleNotifPanel()">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <div class="notif-list" id="notifList">
        <div class="notif-empty"><i class="fa-regular fa-bell-slash" style="font-size:28px;display:block;margin-bottom:8px"></i>Carregando...</div>
    </div>
</div>

<!-- ═══════════ PAINEL TEMA ═══════════ -->
<div class="theme-panel" id="themePanel">
    <div class="theme-panel-header">
        <div class="theme-panel-title">🎨 Personalizar Tema</div>
        <button class="btn btn-sm btn-outline" onclick="toggleThemePanel()">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <div class="theme-section-label">Cor Principal</div>
    <div class="theme-colors">
        <div class="theme-swatch" style="background:#0066FF" onclick="setTheme('',this)"            title="Azul DiTech"></div>
        <div class="theme-swatch" style="background:#059669" onclick="setTheme('theme-emerald',this)" title="Esmeralda"></div>
        <div class="theme-swatch" style="background:#7C3AED" onclick="setTheme('theme-violet',this)"  title="Violeta"></div>
        <div class="theme-swatch" style="background:#DC2626" onclick="setTheme('theme-ruby',this)"    title="Rubi"></div>
        <div class="theme-swatch" style="background:#D97706" onclick="setTheme('theme-amber',this)"   title="Âmbar"></div>
    </div>
    <div class="theme-section-label">Modo</div>
    <div style="display:flex;gap:8px;padding:0 20px 20px">
        <button onclick="setMode('light')" class="btn btn-outline" style="flex:1;justify-content:center">☀️ Claro</button>
        <button onclick="setMode('dark')"  class="btn btn-outline" style="flex:1;justify-content:center">🌙 Escuro</button>
    </div>
    <div style="padding:12px 20px;border-top:1px solid var(--border);font-size:11px;color:var(--text-muted)">
        Preferências salvas automaticamente no navegador.
    </div>
</div>

<!-- ═══════════ MAIN CONTENT (aberto aqui, fechado no footer) ═══════════ -->
<main class="main-content" id="mainContent">
<div class="page-content">

<?= exibirFlash() ?>
