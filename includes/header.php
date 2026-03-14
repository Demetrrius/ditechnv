<?php
/**
 * ============================================================
 * DiTech — Header (Topbar)
 * Arquivo: includes/header.php
 * Descrição: Abre o HTML da página, carrega CSS global,
 * renderiza a topbar com busca, notificações,
 * troca de tema e dados do usuário.
 *
 * Variáveis esperadas antes do include:
 * $tituloPagina (string) — título da aba do navegador
 * $paginaAtual  (string) — módulo ativo para breadcrumb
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
    'manutencao'   => ['Manutenção BD',     'Sistema'],
    'configuracoes'=> ['Configurações',     'Sistema'],
];

$bcTmp = isset($breadcrumbs[$paginaAtual]) ? $breadcrumbs[$paginaAtual] : [$tituloPagina, ''];
$bcLabel = $bcTmp[0];
$bcPai   = $bcTmp[1];
$totalNotif = contarNotificacoes();
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= h($tituloPagina) ?> — DiTech</title>

    <link
        href="https://fonts.googleapis.com/css2?family=Sora:wght@300;400;500;600;700;800&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/css/styler-sistema.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/ajax/gerar_notificacoes.php">




    <style>
    /* ════════════════════════════════════════════════════════════
    VARIÁVEIS DE TEMA
════════════════════════════════════════════════════════════ */
    :root {
        --primary: #0066FF;
        --primary-dark: #0047CC;
        --primary-light: #3385FF;
        --accent: #00D4FF;
        --sidebar-bg: #F4F6FB;
        --primary-rgb: 0, 102, 255;
        --sidebar-text: #3D4E6B;
        --sidebar-text-main: #0D1B3E;
        --sidebar-hover: rgba(0, 102, 255, 0.09);
        --sidebar-active: rgba(0, 102, 255, 0.13);
        --sidebar-border: #DDE3F0;
        --sidebar-width: 260px;
        --topbar-h: 64px;
        --body-bg: #F0F4FF;
        --card-bg: #FFFFFF;
        --text-main: #0D1B3E;
        --text-muted: #6B7A99;
        --border: #E2E8F8;
        --success: #10B981;
        --warning: #F59E0B;
        --danger: #EF4444;
        --info: #06B6D4;
        --shadow-sm: 0 2px 8px rgba(0, 40, 120, 0.08);
        --shadow-md: 0 4px 20px rgba(0, 40, 120, 0.12);
        --shadow-lg: 0 8px 40px rgba(0, 40, 120, 0.18);
        --radius: 14px;
        --radius-sm: 8px;
        --transition: 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* Temas de cor */
    .theme-emerald {
        --primary: #059669;
        --primary-dark: #047857;
        --primary-light: #10B981;
        --accent: #34D399;
        --sidebar-bg: #052E16;
        --primary-rgb: 5, 150, 105;
        --sidebar-border: rgba(5, 150, 105, .25);
        --sidebar-hover: rgba(5, 150, 105, .15);
        --sidebar-active: rgba(5, 150, 105, .25);
    }

    .theme-violet {
        --primary: #7C3AED;
        --primary-dark: #6D28D9;
        --primary-light: #8B5CF6;
        --accent: #A78BFA;
        --sidebar-bg: #120D24;
        --primary-rgb: 124, 58, 237;
        --sidebar-border: rgba(124, 58, 237, .25);
        --sidebar-hover: rgba(124, 58, 237, .15);
        --sidebar-active: rgba(124, 58, 237, .25);
    }

    .theme-ruby {
        --primary: #DC2626;
        --primary-dark: #B91C1C;
        --primary-light: #EF4444;
        --accent: #F87171;
        --sidebar-bg: #1C0808;
        --primary-rgb: 220, 38, 38;
        --sidebar-border: rgba(220, 38, 38, .25);
        --sidebar-hover: rgba(220, 38, 38, .15);
        --sidebar-active: rgba(220, 38, 38, .25);
    }

    .theme-amber {
        --primary: #D97706;
        --primary-dark: #B45309;
        --primary-light: #F59E0B;
        --accent: #FCD34D;
        --sidebar-bg: #1C1208;
        --primary-rgb: 217, 119, 6;
        --sidebar-border: rgba(217, 119, 6, .25);
        --sidebar-hover: rgba(217, 119, 6, .15);
        --sidebar-active: rgba(217, 119, 6, .25);
    }

    /* ════════════════════════════════════════════════════════════
    RESET & BASE
════════════════════════════════════════════════════════════ */
    *,
    *::before,
    *::after {
        box-sizing: border-box;
        margin: 0;
        padding: 0;
    }

    html {
        scroll-behavior: smooth;
    }

    body {
        font-family: 'Sora', sans-serif;
        background: var(--body-bg);
        color: var(--text-main);
        min-height: 100vh;
        overflow-x: hidden;
        transition: background var(--transition), color var(--transition);
    }

    a {
        text-decoration: none;
        color: inherit;
    }

    img {
        max-width: 100%;
    }

    ::-webkit-scrollbar {
        width: 5px;
        height: 5px;
    }

    ::-webkit-scrollbar-track {
        background: transparent;
    }

    ::-webkit-scrollbar-thumb {
        background: var(--border);
        border-radius: 3px;
    }

    ::-webkit-scrollbar-thumb:hover {
        background: var(--text-muted);
    }

    /* ════════════════════════════════════════════════════════════
    SIDEBAR v4 — Expansível + Accordion + Flyout colapsado
════════════════════════════════════════════════════════════ */
    .sidebar {
        position: fixed;
        top: 0;
        left: 0;
        bottom: 0;
        width: var(--sidebar-width);
        background: var(--sidebar-bg);
        display: flex;
        flex-direction: column;
        z-index: 1000;
        transition: width var(--transition);
        overflow: hidden;
        border-right: 1px solid var(--sidebar-border);
    }

    .sidebar.collapsed {
        width: 64px;
    }

    /* Cabeçalho: logo + toggle */
    .sidebar-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 0 10px 0 14px;
        height: var(--topbar-h);
        border-bottom: 1px solid var(--sidebar-border);
        flex-shrink: 0;
        position: relative;
        overflow: visible;
    }

    .sidebar-logo-wrap {
        display: flex;
        align-items: center;
        gap: 11px;
        overflow: visible;
        min-width: 0;
    }

    .sidebar-svg {
        width: 36px;
        height: 36px;
        min-width: 36px;
        flex-shrink: 0;
    }

    .sidebar-brand {
        white-space: nowrap;
        transition: opacity var(--transition), width var(--transition);
        min-width: 0;
    }

    .sidebar.collapsed .sidebar-brand {
        opacity: 0;
        width: 0;
        pointer-events: none;
    }

    .brand-name {
        font-size: 19px;
        font-weight: 800;
        letter-spacing: -.5px;
        color: var(--sidebar-text-main);
        line-height: 1;
    }

    .brand-name span {
        color: var(--accent);
    }

    .brand-tag {
        font-size: 9px;
        font-weight: 500;
        letter-spacing: 1.8px;
        text-transform: uppercase;
        color: var(--sidebar-text);
        opacity: .55;
        margin-top: 2px;
    }

    .sidebar-toggle {
        width: 26px;
        height: 26px;
        flex-shrink: 0;
        background: var(--primary);
        border: 2px solid var(--sidebar-bg);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        color: white;
        font-size: 9px;
        transition: background var(--transition), transform var(--transition);
        box-shadow: 0 2px 8px rgba(0, 0, 0, .35);
        position: relative;
        z-index: 2;
    }

    .sidebar-toggle:hover {
        background: var(--primary-dark);
    }

    .sidebar.collapsed .sidebar-toggle i {
        transform: rotate(180deg);
    }

    /* Nav */
    .sidebar-nav {
        flex: 1;
        overflow-y: auto;
        overflow-x: hidden;
        padding: 10px 0;
        scrollbar-width: thin;
        scrollbar-color: var(--sidebar-border) transparent;
    }

    /* Separador */
    .sbi-sep {
        height: 1px;
        background: var(--sidebar-border);
        margin: 7px 14px;
        transition: opacity var(--transition);
    }

    /* Item base (link direto ou parent de grupo) */
    .sbi {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 9px 12px;
        margin: 1px 7px;
        color: var(--sidebar-text);
        border-radius: var(--radius-sm);
        cursor: pointer;
        white-space: nowrap;
        font-size: 13px;
        font-weight: 500;
        transition: background var(--transition), color var(--transition);
        position: relative;
        text-decoration: none;
    }

    .sbi:hover {
        background: var(--sidebar-hover);
        color: var(--sidebar-text-main);
    }

    .sbi.active {
        background: var(--sidebar-active);
        color: var(--primary);
        font-weight: 600;
    }

    .sbi.active::before {
        content: '';
        position: absolute;
        left: -7px;
        top: 22%;
        bottom: 22%;
        width: 3px;
        background: var(--primary);
        border-radius: 0 3px 3px 0;
    }

    .sbi-icon {
        width: 20px;
        text-align: center;
        font-size: 15px;
        flex-shrink: 0;
        color: var(--primary-light);
        transition: color var(--transition);
    }

    .sbi:hover .sbi-icon,
    .sbi.active .sbi-icon {
        color: var(--accent);
    }

    .sbi-label {
        flex: 1;
        overflow: hidden;
        text-overflow: ellipsis;
        transition: opacity var(--transition);
    }

    .sidebar.collapsed .sbi-label {
        opacity: 0;
        pointer-events: none;
    }

    /* Badge do item */
    .sbi-badge {
        background: var(--danger);
        color: #fff;
        font-size: 10px;
        font-weight: 700;
        padding: 2px 6px;
        border-radius: 12px;
        min-width: 18px;
        text-align: center;
        flex-shrink: 0;
        transition: opacity var(--transition);
    }

    .sidebar.collapsed .sbi-badge {
        opacity: 0;
    }

    /* Chevron do grupo */
    .sbi-chevron {
        font-size: 9px;
        color: var(--sidebar-text);
        opacity: .5;
        transition: transform var(--transition), opacity var(--transition);
        flex-shrink: 0;
    }

    .sidebar.collapsed .sbi-chevron {
        opacity: 0;
    }

    .sbi-group.open>.sbi-parent .sbi-chevron {
        transform: rotate(90deg);
    }

    /* Grupo accordion */
    .sbi-group {
        overflow: hidden;
    }

    .sbi-children {
        max-height: 0;
        overflow: hidden;
        transition: max-height .3s cubic-bezier(.4, 0, .2, 1);
    }

    .sbi-group.open>.sbi-children {
        max-height: 500px;
    }

    .sidebar.collapsed .sbi-children {
        max-height: 0 !important;
    }

    /* Sub-item */
    .sbi-child {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 7px 12px 7px 42px;
        margin: 1px 7px;
        border-radius: var(--radius-sm);
        font-size: 12.5px;
        color: rgba(200, 214, 240, .55);
        text-decoration: none;
        transition: background var(--transition), color var(--transition);
        position: relative;
        white-space: nowrap;
    }

    .sbi-child::before {
        content: '';
        position: absolute;
        left: 27px;
        width: 5px;
        height: 5px;
        border-radius: 50%;
        background: currentColor;
        opacity: .4;
        flex-shrink: 0;
    }

    .sbi-child:hover {
        background: var(--sidebar-hover);
        color: var(--sidebar-text-main);
    }

    .sbi-child:hover::before {
        opacity: 1;
    }

    .sbi-child.active {
        background: var(--sidebar-active);
        color: var(--accent);
        font-weight: 600;
    }

    .sbi-child.active::before {
        background: var(--accent);
        opacity: 1;
    }

    .sbi-child i {
        font-size: 11px;
        color: inherit;
        flex-shrink: 0;
    }

    .sbi-badge-sm {
        margin-left: auto;
        background: var(--danger);
        color: #fff;
        font-size: 9px;
        font-weight: 700;
        padding: 1px 5px;
        border-radius: 10px;
        flex-shrink: 0;
    }

    /* Tooltip no modo colapsado (itens diretos) */
    .sidebar.collapsed .sbi[data-tip]:hover::after {
        content: attr(data-tip);
        position: absolute;
        left: 62px;
        top: 50%;
        transform: translateY(-50%);
        background: var(--sidebar-bg);
        color: #fff;
        padding: 5px 11px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
        border: 1px solid var(--sidebar-border);
        box-shadow: var(--shadow-md);
        z-index: 1200;
    }

    /* Tooltip para grupos colapsados */
    .sidebar.collapsed .sbi-group[data-tip]>.sbi-parent:hover::after {
        content: attr(data-tip);
        position: absolute;
        left: 62px;
        top: 50%;
        transform: translateY(-50%);
        background: var(--sidebar-bg);
        color: #fff;
        padding: 5px 11px;
        border-radius: 8px;
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
        border: 1px solid var(--sidebar-border);
        box-shadow: var(--shadow-md);
        z-index: 1200;
    }

    /* Usuário */
    .sidebar-bottom {
        padding: 10px 8px;
        border-top: 1px solid var(--sidebar-border);
        flex-shrink: 0;
        overflow: visible;
    }

    .user-card {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 9px 11px;
        border-radius: var(--radius-sm);
        cursor: pointer;
        transition: background var(--transition);
        overflow: visible;
    }

    .user-card:hover {
        background: var(--sidebar-hover);
    }

    .user-avatar {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--primary), var(--accent));
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 700;
        font-size: 12px;
        flex-shrink: 0;
    }

    .user-info {
        white-space: nowrap;
        opacity: 1;
        transition: opacity var(--transition);
        min-width: 0;
    }

    .sidebar.collapsed .user-info {
        opacity: 0;
    }

    .user-name {
        font-size: 13px;
        font-weight: 600;
        color: var(--sidebar-text-main);
        line-height: 1.2;
    }

    .user-role {
        font-size: 11px;
        color: var(--sidebar-text);
        opacity: .55;
    }

    /* ── Flyout (só aparece quando sidebar colapsada) ── */
    .sb-overlay {
        display: none;
        position: fixed;
        inset: 0;
        z-index: 490;
    }

    .sb-overlay.open {
        display: block;
    }

    .sb-flyout {
        position: fixed;
        top: 0;
        left: 64px;
        height: 100vh;
        width: 210px;
        background: var(--sidebar-bg);
        border-right: 1px solid var(--sidebar-border);
        box-shadow: 6px 0 28px rgba(0, 0, 0, .45);
        z-index: 995;
        display: flex;
        flex-direction: column;
        padding: 18px 0 14px;
        transform: translateX(-110%);
        opacity: 0;
        transition: transform .2s cubic-bezier(.4, 0, .2, 1), opacity .2s;
        pointer-events: none;
    }

    .sb-flyout.open {
        transform: translateX(0);
        opacity: 1;
        pointer-events: auto;
    }

    .fly-title {
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        color: rgba(200, 214, 240, .35);
        padding: 0 14px 10px;
        display: flex;
        align-items: center;
        gap: 7px;
        border-bottom: 1px solid var(--sidebar-border);
        margin-bottom: 6px;
    }

    .fly-link {
        display: flex;
        align-items: center;
        gap: 9px;
        padding: 8px 14px;
        font-size: 13px;
        font-weight: 500;
        color: rgba(200, 214, 240, .5);
        text-decoration: none;
        border-radius: 8px;
        margin: 1px 7px;
        transition: background .15s, color .15s;
    }

    .fly-link i {
        width: 15px;
        text-align: center;
        font-size: 12px;
        flex-shrink: 0;
    }

    .fly-link:hover {
        background: var(--sidebar-hover);
        color: #fff;
    }

    .fly-link.active {
        background: var(--sidebar-active);
        color: var(--accent);
        font-weight: 600;
    }

    .fly-badge {
        margin-left: auto;
        background: var(--danger);
        color: #fff;
        font-size: 10px;
        font-weight: 700;
        padding: 1px 6px;
        border-radius: 10px;
    }

    /* ════════════════════════════════════════════════════════════
    TOPBAR
════════════════════════════════════════════════════════════ */
    .topbar {
        position: relative;
        flex-shrink: 0;
        height: var(--topbar-h);
        background: var(--card-bg);
        border-bottom: 1px solid var(--border);
        display: flex;
        align-items: center;
        padding: 0 24px;
        gap: 16px;
        z-index: 10;
    }

    .topbar-breadcrumb {
        font-size: 13px;
        color: var(--text-muted);
        display: flex;
        align-items: center;
        gap: 6px;
    }

    .topbar-breadcrumb strong {
        color: var(--text-main);
        font-weight: 600;
    }

    .topbar-spacer {
        flex: 1;
    }

    .topbar-search {
        display: flex;
        align-items: center;
        gap: 8px;
        background: var(--body-bg);
        border: 1px solid var(--border);
        border-radius: 10px;
        padding: 7px 14px;
        width: 240px;
        transition: all var(--transition);
    }

    .topbar-search:focus-within {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(0, 102, 255, .1);
        background: white;
    }

    .topbar-search input {
        border: none;
        background: none;
        outline: none;
        font-family: 'Sora', sans-serif;
        font-size: 13px;
        color: var(--text-main);
        width: 100%;
    }

    .topbar-search input::placeholder {
        color: var(--text-muted);
    }

    .topbar-search i {
        color: var(--text-muted);
        font-size: 13px;
    }

    .topbar-actions {
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .topbar-btn {
        width: 38px;
        height: 38px;
        border-radius: var(--radius-sm);
        border: none;
        background: none;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        color: var(--text-muted);
        font-size: 16px;
        transition: all var(--transition);
        position: relative;
    }

    .topbar-btn:hover {
        background: var(--body-bg);
        color: var(--primary);
    }

    .topbar-btn .notif-badge {
        position: absolute;
        top: 4px;
        right: 4px;
        background: var(--danger);
        color: white;
        font-size: 9px;
        font-weight: 700;
        min-width: 16px;
        height: 16px;
        border-radius: 8px;
        padding: 0 4px;
        display: flex;
        align-items: center;
        justify-content: center;
        border: 2px solid var(--card-bg);
    }

    .topbar-divider {
        width: 1px;
        height: 24px;
        background: var(--border);
        margin: 0 4px;
    }

    .topbar-user {
        display: flex;
        align-items: center;
        gap: 10px;
        cursor: pointer;
        padding: 6px 10px;
        border-radius: var(--radius-sm);
        transition: background var(--transition);
    }

    .topbar-user:hover {
        background: var(--body-bg);
    }

    .topbar-user-avatar {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: linear-gradient(135deg, var(--primary), var(--accent));
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-weight: 700;
        font-size: 12px;
    }

    .topbar-user-name {
        font-size: 13px;
        font-weight: 600;
        color: var(--text-main);
        line-height: 1.2;
    }

    .topbar-user-role {
        font-size: 11px;
        color: var(--text-muted);
    }

    /* ════════════════════════════════════════════════════════════
    MAIN CONTENT
════════════════════════════════════════════════════════════ */
    .main-content {
        position: fixed;
        top: 0;
        left: var(--sidebar-width);
        right: 0;
        bottom: 0;
        padding: 20px;
        /* gap uniforme em todos os lados */
        transition: left var(--transition);
        display: flex;
        flex-direction: column;
        box-sizing: border-box;
    }

    body.sidebar-collapsed .main-content {
        left: 64px;
    }

    /* Card unificado: topbar + conteúdo + rodapé */
    .card-wrapper {
        flex: 1;
        min-height: 0;
        /* essencial para flex + overflow filho */
        display: flex;
        flex-direction: column;
        border-radius: 16px;
        border: 1px solid var(--border);
        box-shadow: 0 4px 20px rgba(0, 40, 120, .10);
        overflow: hidden;
    }

    /* Conteúdo interno — só ele rola */
    .page-content {
        flex: 1;
        min-height: 0;
        /* permite que o flex encolha e role */
        overflow-y: auto;
        overflow-x: hidden;
        background: var(--card-bg);
        padding: 28px 28px 32px;
        animation: fadeInPage .35s ease;
    }

    /* ════════════════════════════════════════════════════════════
    COMPONENTES GLOBAIS
════════════════════════════════════════════════════════════ */

    /* Botões */
    .btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 18px;
        border-radius: var(--radius-sm);
        border: none;
        cursor: pointer;
        font-family: 'Sora', sans-serif;
        font-size: 13px;
        font-weight: 600;
        transition: all var(--transition);
        white-space: nowrap;
    }

    .btn-primary {
        background: var(--primary);
        color: white;
        box-shadow: 0 4px 14px rgba(0, 102, 255, .3);
    }

    .btn-primary:hover {
        background: var(--primary-dark);
        transform: translateY(-1px);
        box-shadow: 0 6px 20px rgba(0, 102, 255, .4);
    }

    .btn-success {
        background: var(--success);
        color: white;
        box-shadow: 0 4px 14px rgba(16, 185, 129, .3);
    }

    .btn-success:hover {
        background: #059669;
        transform: translateY(-1px);
    }

    .btn-danger {
        background: var(--danger);
        color: white;
    }

    .btn-danger:hover {
        background: #DC2626;
        transform: translateY(-1px);
    }

    .btn-outline {
        background: transparent;
        color: var(--text-main);
        border: 1px solid var(--border);
    }

    .btn-outline:hover {
        background: var(--body-bg);
        border-color: var(--primary);
        color: var(--primary);
    }

    .btn-sm {
        padding: 6px 12px;
        font-size: 12px;
    }

    .btn-icon {
        width: 34px;
        height: 34px;
        padding: 0;
        justify-content: center;
        border-radius: var(--radius-sm);
    }

    /* Cards */
    .card {
        background: var(--card-bg);
        border-radius: var(--radius);
        border: 1px solid var(--border);
        box-shadow: var(--shadow-sm);
        overflow: hidden;
    }

    .card-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 18px 22px;
        border-bottom: 1px solid var(--border);
    }

    .card-title {
        font-size: 14px;
        font-weight: 700;
        color: var(--text-main);
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .card-title i {
        color: var(--primary);
        font-size: 13px;
    }

    .card-body {
        padding: 20px 22px;
    }

    .card-footer {
        padding: 14px 22px;
        border-top: 1px solid var(--border);
        background: var(--body-bg);
    }

    .card-action {
        font-size: 12px;
        color: var(--primary);
        font-weight: 600;
        cursor: pointer;
        padding: 4px 10px;
        border-radius: 6px;
        transition: background var(--transition);
    }

    .card-action:hover {
        background: rgba(0, 102, 255, .08);
    }

    /* Alertas flash */
    .alert {
        display: flex;
        align-items: flex-start;
        gap: 10px;
        padding: 13px 16px;
        border-radius: var(--radius-sm);
        font-size: 13px;
        font-weight: 500;
        margin-bottom: 20px;
        position: relative;
        animation: alertIn .3s ease;
    }

    @keyframes alertIn {
        from {
            opacity: 0;
            transform: translateY(-6px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .alert-success {
        background: #F0FDF4;
        color: #16A34A;
        border: 1px solid #BBF7D0;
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

    .alert-info {
        background: #F0F9FF;
        color: #0369A1;
        border: 1px solid #BAE6FD;
    }

    .alert i {
        font-size: 15px;
        margin-top: 1px;
        flex-shrink: 0;
    }

    .alert-close {
        position: absolute;
        right: 12px;
        top: 50%;
        transform: translateY(-50%);
        background: none;
        border: none;
        cursor: pointer;
        font-size: 18px;
        color: inherit;
        opacity: .6;
    }

    .alert-close:hover {
        opacity: 1;
    }

    /* Badges de status */
    .badge-status {
        display: inline-flex;
        align-items: center;
        padding: 3px 10px;
        border-radius: 20px;
        font-size: 11px;
        font-weight: 600;
        white-space: nowrap;
    }

    .badge-success {
        background: rgba(16, 185, 129, .12);
        color: var(--success);
    }

    .badge-warning {
        background: rgba(245, 158, 11, .12);
        color: var(--warning);
    }

    .badge-danger {
        background: rgba(239, 68, 68, .12);
        color: var(--danger);
    }

    .badge-info {
        background: rgba(6, 182, 212, .12);
        color: var(--info);
    }

    .badge-primary {
        background: rgba(0, 102, 255, .12);
        color: var(--primary);
    }

    .badge-secondary {
        background: rgba(107, 114, 153, .12);
        color: var(--text-muted);
    }

    /* Tabelas */
    .table-wrap {
        overflow-x: auto;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        font-size: 13px;
    }

    thead th {
        padding: 11px 16px;
        text-align: left;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .8px;
        color: var(--text-muted);
        background: var(--body-bg);
        border-bottom: 1px solid var(--border);
        white-space: nowrap;
    }

    tbody td {
        padding: 13px 16px;
        border-bottom: 1px solid var(--border);
        color: var(--text-main);
        vertical-align: middle;
    }

    tbody tr:last-child td {
        border-bottom: none;
    }

    tbody tr:hover {
        background: var(--body-bg);
    }

    /* Paginação */
    .pagination {
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .page-btn {
        width: 32px;
        height: 32px;
        border-radius: var(--radius-sm);
        border: 1px solid var(--border);
        background: var(--card-bg);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 600;
        color: var(--text-muted);
        transition: all var(--transition);
    }

    .page-btn:hover {
        border-color: var(--primary);
        color: var(--primary);
    }

    .page-btn.active {
        background: var(--primary);
        border-color: var(--primary);
        color: white;
    }

    /* Formulários */
    .form-group {
        margin-bottom: 18px;
    }

    .form-label {
        display: block;
        font-size: 12px;
        font-weight: 600;
        color: var(--text-muted);
        text-transform: uppercase;
        letter-spacing: .7px;
        margin-bottom: 7px;
    }

    .form-control {
        width: 100%;
        padding: 10px 14px;
        background: var(--body-bg);
        border: 1.5px solid var(--border);
        border-radius: var(--radius-sm);
        font-family: 'Sora', sans-serif;
        font-size: 13.5px;
        color: var(--text-main);
        outline: none;
        transition: all var(--transition);
        text-transform: uppercase;
    }

    .form-control:focus {
        background: var(--card-bg);
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(0, 102, 255, .1);
    }

    .form-control::placeholder {
        color: var(--text-muted);
        text-transform: none;
    }

    select.form-control {
        cursor: pointer;
    }

    textarea.form-control {
        resize: vertical;
        min-height: 90px;
    }

    .form-control.is-invalid {
        border-color: var(--danger);
    }

    .invalid-feedback {
        font-size: 11px;
        color: var(--danger);
        margin-top: 4px;
    }

    /* Page header */
    .page-header {
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        margin-bottom: 28px;
        flex-wrap: wrap;
        gap: 16px;
    }

    .page-title {
        font-size: 24px;
        font-weight: 800;
        color: var(--text-main);
        letter-spacing: -.5px;
    }

    .page-subtitle {
        font-size: 13px;
        color: var(--text-muted);
        margin-top: 4px;
    }

    .page-actions {
        display: flex;
        gap: 10px;
        flex-wrap: wrap;
    }

    /* Pulse dot */
    .pulse-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background: var(--success);
        position: relative;
    }

    .pulse-dot::after {
        content: '';
        position: absolute;
        inset: -3px;
        border-radius: 50%;
        border: 2px solid var(--success);
        animation: pulse 1.5s ease infinite;
    }

    @keyframes pulse {
        0% {
            transform: scale(1);
            opacity: .8;
        }

        100% {
            transform: scale(1.8);
            opacity: 0;
        }
    }

    /* Overlays e painéis */
    .overlay {
        display: none;
        position: fixed;
        inset: 0;
        background: rgba(0, 0, 0, .3);
        z-index: 700;
        backdrop-filter: blur(2px);
    }

    .overlay.show {
        display: block;
    }

    /* Painel de notificações */
    .notif-panel {
        position: fixed;
        top: var(--topbar-h);
        right: -380px;
        width: 360px;
        bottom: 0;
        background: var(--card-bg);
        border-left: 1px solid var(--border);
        box-shadow: var(--shadow-lg);
        z-index: 800;
        transition: right var(--transition);
        display: flex;
        flex-direction: column;
    }

    .notif-panel.open {
        right: 0;
    }

    .notif-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 18px 20px;
        border-bottom: 1px solid var(--border);
    }

    .notif-title {
        font-size: 15px;
        font-weight: 700;
        color: var(--text-main);
    }

    .notif-list {
        flex: 1;
        overflow-y: auto;
    }

    .notif-item {
        display: flex;
        gap: 12px;
        padding: 14px 20px;
        border-bottom: 1px solid var(--border);
        cursor: pointer;
        transition: background var(--transition);
    }

    .notif-item:hover {
        background: var(--body-bg);
    }

    .notif-item.unread {
        background: rgba(0, 102, 255, .03);
    }

    .notif-dot {
        width: 36px;
        height: 36px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
        flex-shrink: 0;
    }

    .notif-msg {
        font-size: 13px;
        color: var(--text-main);
        font-weight: 500;
        line-height: 1.4;
    }

    .notif-time {
        font-size: 11px;
        color: var(--text-muted);
        margin-top: 4px;
    }

    .notif-empty {
        padding: 40px 20px;
        text-align: center;
        color: var(--text-muted);
        font-size: 13px;
    }

    /* Painel de tema */
    .theme-panel {
        position: fixed;
        top: var(--topbar-h);
        right: -320px;
        width: 300px;
        background: var(--card-bg);
        border-left: 1px solid var(--border);
        box-shadow: var(--shadow-lg);
        z-index: 800;
        transition: right var(--transition);
    }

    .theme-panel.open {
        right: 0;
    }

    .theme-panel-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        padding: 16px 20px;
        border-bottom: 1px solid var(--border);
    }

    .theme-panel-title {
        font-size: 14px;
        font-weight: 700;
        color: var(--text-main);
    }

    .theme-colors {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 8px;
        padding: 0 20px 16px;
    }

    .theme-swatch {
        width: 100%;
        aspect-ratio: 1;
        border-radius: 12px;
        cursor: pointer;
        border: 3px solid transparent;
        transition: all var(--transition);
        position: relative;
    }

    .theme-swatch.active {
        border-color: var(--text-main);
        transform: scale(1.1);
    }

    .theme-swatch:hover {
        transform: scale(1.05);
    }

    .theme-swatch.active::after {
        content: '✓';
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 14px;
        font-weight: 700;
    }

    .theme-section-label {
        font-size: 10px;
        font-weight: 700;
        letter-spacing: 1.5px;
        text-transform: uppercase;
        color: var(--text-muted);
        padding: 14px 20px 8px;
    }

    /* JetBrains Mono para números */
    .mono {
        font-family: 'JetBrains Mono', monospace;
    }

    /* Link interno */
    .link-numero {
        color: var(--primary);
        font-weight: 600;
        font-family: 'JetBrains Mono', monospace;
        font-size: 12px;
    }

    .link-numero:hover {
        text-decoration: underline;
    }

    /* Animação de entrada das páginas */
    .page-content {
        animation: fadeInPage .35s ease;
    }

    @keyframes fadeInPage {
        from {
            opacity: 0;
            transform: translateY(8px);
        }

        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Responsivo */
    @media (max-width:768px) {
        .topbar-search {
            display: none;
        }

        .page-content {
            padding: 16px;
            border-radius: 0;
        }

        .topbar-user-info {
            display: none;
        }
    }

    /* ════════════════════════════════════════════════════════════
    IMPRESSÃO GLOBAL — esconde sidebar/topbar ao imprimir
════════════════════════════════════════════════════════════ */
    @media print {
        @page {
            margin: 12mm 10mm;
            size: A4;
        }

        .sidebar,
        .topbar,
        .notif-panel,
        .theme-panel,
        .overlay,
        .page-actions,
        .topbar-actions,
        .btn-print-hide,
        .no-print,
        .alert-close,
        .sidebar-toggle {
            display: none !important;
        }

        body {
            background: white !important;
            font-size: 11px;
        }

        .main-content {
            margin-left: 0 !important;
            padding: 0 !important;
            width: 100% !important;
        }

        .page-content {
            padding: 0 !important;
            animation: none !important;
        }

        .card,
        .section,
        table,
        .page-header {
            break-inside: avoid;
        }

        a {
            color: inherit !important;
            text-decoration: none !important;
        }
    }

    /* ════════════════════════════════════════════════════════════
    TEXTOS EM MAICULO / MINUSCULO —
════════════════════════════════════════════════════════════ */
    /* Garante que campos de e-mail e senha nunca fiquem em maiúsculas visualmente */
    input[type="email"],
    input[type="password"],
    input[type="acao"],
    input[name*="email"i],
    input[name*="senha"i],
    input[name="restaurar "i] {
        text-transform: lowercase !important;
    }

    /* Garante que o restante dos inputs de texto fiquem em maiúsculas por padrão */
    input[type="text"]:not([name*="email"i]):not([name*="senha"i]):not([name*="restaurar"i]),
    textarea,
    #buscaGlobal {
        text-transform: uppercase;
    }


    /* ════════════════════════════════════════════════════════════
   GLOW — Logo (quadrado) + Avatar (círculo)
════════════════════════════════════════════════════════════ */
    .sidebar-svg {
        border-radius: 10px;
        box-shadow:
            0 0 0 3px rgba(var(--primary-rgb), 0.25),
            0 0 18px rgba(var(--primary-rgb), 0.45),
            0 4px 14px rgba(0, 0, 0, 0.15);
        transition: box-shadow .22s ease, transform .22s ease;
        cursor: pointer;
    }

    .sidebar-logo-wrap:hover .sidebar-svg {
        box-shadow:
            0 0 0 4px rgba(var(--primary-rgb), 0.40),
            0 0 26px rgba(var(--primary-rgb), 0.65),
            0 6px 20px rgba(0, 0, 0, 0.20);
        transform: scale(1.06);
    }

    .user-avatar {
        box-shadow:
            0 0 0 3px rgba(var(--primary-rgb), 0.25),
            0 0 16px rgba(var(--primary-rgb), 0.45),
            0 3px 12px rgba(0, 0, 0, 0.15);
        transition: box-shadow .22s ease, transform .22s ease;
    }

    .user-card:hover .user-avatar {
        box-shadow:
            0 0 0 4px rgba(var(--primary-rgb), 0.40),
            0 0 24px rgba(var(--primary-rgb), 0.65),
            0 5px 18px rgba(0, 0, 0, 0.20);
        transform: scale(1.08);
    }

    /* ════════════════════════════════════════════════════════════
   MODO CLARO — sidebar sempre branca, independente do tema de cor
════════════════════════════════════════════════════════════ */
    body.mode-light .sidebar,
    body.mode-light .sb-flyout {
        background: #FFFFFF !important;
    }

    body.mode-light .sidebar {
        border-right-color: #E2E8F0 !important;
        box-shadow: 4px 0 20px rgba(0, 40, 120, 0.08) !important;
    }

    body.mode-light .sidebar-head {
        border-bottom-color: #E2E8F0 !important;
        background: #FFFFFF !important;
    }

    body.mode-light .sidebar-bottom {
        border-top-color: #E2E8F0 !important;
        background: #FFFFFF !important;
    }

    body.mode-light .sbi-sep {
        background: #E2E8F0 !important;
    }

    body.mode-light .brand-name {
        color: #0D1B3E !important;
    }

    body.mode-light .brand-tag {
        color: #6B7A99 !important;
        opacity: 1 !important;
    }

    body.mode-light .sbi {
        color: #3D4E6B !important;
    }

    body.mode-light .sbi:hover {
        color: #0D1B3E !important;
        background: rgba(0, 102, 255, 0.07) !important;
    }

    body.mode-light .sbi.active {
        color: var(--primary) !important;
        background: rgba(0, 102, 255, 0.12) !important;
    }

    body.mode-light .sbi-icon {
        color: #8496B8 !important;
    }

    body.mode-light .sbi:hover .sbi-icon,
    body.mode-light .sbi.active .sbi-icon {
        color: var(--primary) !important;
    }

    body.mode-light .sbi-chevron {
        color: #8496B8 !important;
    }

    body.mode-light .sbi-child {
        color: rgba(61, 78, 107, 0.75) !important;
    }

    body.mode-light .sbi-child:hover {
        color: #0D1B3E !important;
        background: rgba(0, 102, 255, 0.07) !important;
    }

    body.mode-light .sbi-child.active {
        color: var(--primary) !important;
        background: rgba(0, 102, 255, 0.12) !important;
        font-weight: 600 !important;
    }

    body.mode-light .sbi-child::before {
        background: rgba(61, 78, 107, 0.3) !important;
    }

    body.mode-light .sbi-child.active::before {
        background: var(--primary) !important;
    }

    body.mode-light .user-name {
        color: #0D1B3E !important;
    }

    body.mode-light .user-role {
        color: #6B7A99 !important;
    }

    body.mode-light .fly-link {
        color: #3D4E6B !important;
    }

    body.mode-light .fly-link:hover {
        color: #0D1B3E !important;
        background: rgba(0, 102, 255, 0.07) !important;
    }

    body.mode-light .fly-link.active {
        color: var(--primary) !important;
        background: rgba(0, 102, 255, 0.12) !important;
    }

    body.mode-light .fly-title {
        color: #8496B8 !important;
        border-bottom-color: #E2E8F0 !important;
    }

    body.mode-light .sb-flyout {
        border-right-color: #E2E8F0 !important;
        box-shadow: 6px 0 24px rgba(0, 40, 120, 0.1) !important;
    }

    body.mode-light .sidebar-toggle {
        background: var(--primary) !important;
        border-color: #FFFFFF !important;
    }

    /* ════════════════════════════════════════════════════════════
   MODO ESCURO — sidebar sempre escura
════════════════════════════════════════════════════════════ */
    body.mode-dark .sidebar,
    body.mode-dark .sb-flyout {
        background: #0A0F1E !important;
    }

    body.mode-dark .sidebar {
        border-right-color: rgba(0, 102, 255, 0.15) !important;
        box-shadow: 4px 0 24px rgba(0, 0, 0, 0.35) !important;
    }

    body.mode-dark .sidebar-head {
        border-bottom-color: rgba(0, 102, 255, 0.15) !important;
        background: #0A0F1E !important;
    }

    body.mode-dark .sidebar-bottom {
        border-top-color: rgba(0, 102, 255, 0.15) !important;
        background: #0A0F1E !important;
    }

    body.mode-dark .sbi-sep {
        background: rgba(0, 102, 255, 0.15) !important;
    }

    body.mode-dark .brand-name {
        color: #ffffff !important;
    }

    body.mode-dark .brand-tag {
        color: rgba(255, 255, 255, 0.4) !important;
        opacity: 1 !important;
    }

    body.mode-dark .sbi {
        color: rgba(255, 255, 255, 0.55) !important;
    }

    body.mode-dark .sbi:hover {
        color: rgba(255, 255, 255, 0.9) !important;
        background: rgba(255, 255, 255, 0.06) !important;
    }

    body.mode-dark .sbi.active {
        color: var(--primary) !important;
        background: rgba(0, 102, 255, 0.2) !important;
    }

    body.mode-dark .sbi-icon {
        color: rgba(255, 255, 255, 0.4) !important;
    }

    body.mode-dark .sbi:hover .sbi-icon,
    body.mode-dark .sbi.active .sbi-icon {
        color: var(--accent) !important;
    }

    body.mode-dark .sbi-chevron {
        color: rgba(255, 255, 255, 0.3) !important;
    }

    body.mode-dark .sbi-child {
        color: rgba(255, 255, 255, 0.45) !important;
    }

    body.mode-dark .sbi-child:hover {
        color: rgba(255, 255, 255, 0.9) !important;
        background: rgba(255, 255, 255, 0.06) !important;
    }

    body.mode-dark .sbi-child.active {
        color: var(--primary) !important;
    }

    body.mode-dark .user-name {
        color: rgba(255, 255, 255, 0.85) !important;
    }

    body.mode-dark .user-role {
        color: rgba(255, 255, 255, 0.35) !important;
    }

    body.mode-dark .fly-link {
        color: rgba(255, 255, 255, 0.5) !important;
    }

    body.mode-dark .fly-link:hover {
        color: rgba(255, 255, 255, 0.9) !important;
        background: rgba(255, 255, 255, 0.06) !important;
    }

    body.mode-dark .fly-link.active {
        color: var(--primary) !important;
    }

    body.mode-dark .fly-title {
        color: rgba(255, 255, 255, 0.35) !important;
        border-bottom-color: rgba(255, 255, 255, 0.06) !important;
    }

    body.mode-dark .sb-flyout {
        border-right-color: rgba(255, 255, 255, 0.07) !important;
    }
    </style>

    <script>
    /**
     * Transforma automaticamente inputs de texto em MAIÚSCULAS
     * Aplicado globalmente em inputs .form-control e textarea
     */
    document.addEventListener('input', function(e) {
        if (e.target.classList.contains('form-control') || e.target.tagName === 'TEXTAREA') {
            const start = e.target.selectionStart;
            const end = e.target.selectionEnd;
            e.target.value = e.target.value.toUpperCase();
            e.target.setSelectionRange(start, end);
        }
    }, false);
    </script>

</head>

<body id="appBody">

    <div class="overlay" id="overlay" onclick="closeAllPanels()"></div>

    <?php require_once __DIR__ . '/sidebar.php'; ?>

    <div class="notif-panel" id="notifPanel">
        <div class="notif-header">
            <div class="notif-title">🔔 Notificações</div>
            <button class="btn btn-sm btn-outline" onclick="toggleNotifPanel()">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="notif-list" id="notifList">
            <div class="notif-empty"><i class="fa-regular fa-bell-slash"
                    style="font-size:28px;display:block;margin-bottom:8px"></i>Carregando...</div>
        </div>
    </div>

    <div class="theme-panel" id="themePanel">
        <div class="theme-panel-header">
            <div class="theme-panel-title">🎨 Personalizar Tema</div>
            <button class="btn btn-sm btn-outline" onclick="toggleThemePanel()">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="theme-section-label">Cor Principal</div>
        <div class="theme-colors">
            <div class="theme-swatch" style="background:#0066FF" onclick="setTheme('',this)" title="Azul DiTech"></div>
            <div class="theme-swatch" style="background:#059669" onclick="setTheme('theme-emerald',this)"
                title="Esmeralda"></div>
            <div class="theme-swatch" style="background:#7C3AED" onclick="setTheme('theme-violet',this)"
                title="Violeta"></div>
            <div class="theme-swatch" style="background:#DC2626" onclick="setTheme('theme-ruby',this)" title="Rubi">
            </div>
            <div class="theme-swatch" style="background:#D97706" onclick="setTheme('theme-amber',this)" title="Âmbar">
            </div>
        </div>
        <div class="theme-section-label">Modo</div>
        <div style="display:flex;gap:8px;padding:0 20px 20px">
            <button onclick="setMode('light')" class="btn btn-outline" style="flex:1;justify-content:center">☀️
                Claro</button>
            <button onclick="setMode('dark')" class="btn btn-outline" style="flex:1;justify-content:center">🌙
                Escuro</button>
        </div>
        <div style="padding:0 20px 14px">
            <button onclick="resetarTema()" class="btn btn-outline"
                style="width:100%;justify-content:center;border-color:var(--danger);color:var(--danger)">
                <i class="fa-solid fa-rotate-left"></i> Restaurar Tema Padrão (Azul)
            </button>
        </div>
        <div style="padding:12px 20px;border-top:1px solid var(--border);font-size:11px;color:var(--text-muted)">
            Preferências salvas automaticamente no navegador.
        </div>
    </div>

    <main class="main-content" id="mainContent">
        <div class="card-wrapper" id="cardWrapper">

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

                    <button class="topbar-btn" title="Personalizar tema" onclick="toggleThemePanel()">
                        <i class="fa-solid fa-palette"></i>
                    </button>

                    <button class="topbar-btn" title="Notificações" onclick="toggleNotifPanel()">
                        <i class="fa-solid fa-bell"></i>
                        <?php if ($totalNotif > 0): ?>
                        <span class="notif-badge"><?= $totalNotif > 99 ? '99+' : $totalNotif ?></span>
                        <?php endif; ?>
                    </button>

                    <div class="topbar-divider"></div>

                    <button class="topbar-btn" title="Trocar usuário"
                        onclick="window.location='<?= BASE_URL ?>/logout.php?token=<?= h($auth->getTokenCSRF()) ?>'">
                        <i class="fa-solid fa-user-group"></i>
                    </button>

                    <button class="topbar-btn" title="Sair do sistema" onclick="confirmarLogout()">
                        <i class="fa-solid fa-right-from-bracket"></i>
                    </button>

                    <div class="topbar-divider"></div>

                    <div class="topbar-user" onclick="window.location='<?= BASE_URL ?>/usuarios/perfil.php'">
                        <div class="topbar-user-avatar"><?= h($auth->getIniciais()) ?></div>
                        <div class="topbar-user-info">
                            <div class="topbar-user-name"><?= h($auth->getNome()) ?></div>
                            <div class="topbar-user-role"><?= h($auth->getPerfil()) ?></div>
                        </div>
                    </div>

                </div>
            </header>

            <div class="page-content">