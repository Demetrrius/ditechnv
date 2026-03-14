<?php
/**
 * ============================================================
 *  DiTech — Sidebar ATUALIZADA (v2)
 *  Baseada no backup real de 06/03/2026
 *  Adicionados: Dashboard Financeiro, Fluxo de Caixa, Histórico
 * ============================================================
 */
$paginaAtual = $paginaAtual ?? 'dashboard';
$db = getDB();

$totalOS = (int) $db->query("SELECT COUNT(*) FROM ordens_servico WHERE status IN ('aberta','em_andamento','aguardando_peca','aguardando_aprovacao')")->fetchColumn();
$totalAgenda = (int) $db->query("SELECT COUNT(*) FROM agendamentos WHERE DATE(data_inicio)=CURDATE() AND status IN ('agendado','confirmado')")->fetchColumn();

try {
    $totalVencidas = (int) $db->query("
        SELECT (SELECT COUNT(*) FROM contas_receber WHERE status IN ('aberta','vencida') AND data_vencimento < CURDATE())
             + (SELECT COUNT(*) FROM contas_pagar   WHERE status IN ('aberta','vencida') AND data_vencimento < CURDATE()) AS total
    ")->fetchColumn();
} catch (Throwable $e) { $totalVencidas = 0; }

function navAtivo(string $pagina): string { global $paginaAtual; return $paginaAtual === $pagina ? 'active' : ''; }
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <div class="logo-mark">
            <svg viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect width="36" height="36" rx="10" fill="var(--primary)"/>
                <rect x="5" y="7" width="20" height="14" rx="2" stroke="white" stroke-width="1.7" fill="none"/>
                <rect x="12" y="21" width="6" height="3" fill="white" opacity="0.7"/>
                <rect x="9" y="24" width="12" height="1.5" rx="0.75" fill="white" opacity="0.5"/>
                <line x1="9" y1="13" x2="14" y2="13" stroke="var(--accent)" stroke-width="1.4" stroke-linecap="round"/>
                <line x1="9" y1="16" x2="12" y2="16" stroke="var(--accent)" stroke-width="1.4" stroke-linecap="round"/>
                <rect x="27" y="10" width="5" height="8" rx="1.2" stroke="white" stroke-width="1.4" fill="none"/>
                <rect x="28.5" y="17" width="2" height="1" rx="0.5" fill="white" opacity="0.6"/>
            </svg>
        </div>
        <div class="logo-text">
            <div class="logo-name">Di<span>Tech</span></div>
            <div class="logo-tagline">Gestão de Serviços</div>
        </div>
    </div>
    <div class="sidebar-toggle" id="sidebarToggle" onclick="toggleSidebar()" title="Retrair menu">
        <i class="fa-solid fa-chevron-left"></i>
    </div>
    <nav class="sidebar-nav">
        <div class="nav-section-label">Principal</div>
        <a href="<?= BASE_URL ?>/dashboard.php" class="nav-item <?= navAtivo('dashboard') ?>" data-label="Dashboard" title="Dashboard"><i class="nav-icon fa-solid fa-gauge-high"></i><span class="nav-label">Dashboard</span></a>

        <div class="nav-section-label">Atendimento</div>
        <a href="<?= BASE_URL ?>/os/index.php" class="nav-item <?= navAtivo('os') ?>" data-label="Ordens de Serviço" title="Ordem de Serviço"><i class="nav-icon fa-solid fa-screwdriver-wrench"></i><span class="nav-label">Ordens de Serviço</span><?php if ($totalOS>0): ?><span class="nav-badge"><?= $totalOS ?></span><?php endif; ?></a>
        <a href="<?= BASE_URL ?>/agendamentos/index.php" class="nav-item <?= navAtivo('agendamentos') ?>" data-label="Agendamentos" title="Agendamentos"><i class="nav-icon fa-solid fa-calendar-check"></i><span class="nav-label">Agendamentos</span><?php if ($totalAgenda>0): ?><span class="nav-badge"><?= $totalAgenda ?></span><?php endif; ?></a>
        <a href="<?= BASE_URL ?>/clientes/index.php" class="nav-item <?= navAtivo('clientes') ?>" data-label="Clientes" title="Clientes"><i class="nav-icon fa-solid fa-users"></i><span class="nav-label">Clientes</span></a>
        <a href="<?= BASE_URL ?>/tecnicos/index.php" class="nav-item <?= navAtivo('tecnicos') ?>" data-label="Técnicos" title="Técnico"><i class="nav-icon fa-solid fa-user-gear"></i><span class="nav-label">Técnicos</span></a>

        <div class="nav-section-label">Comercial</div>
        <a href="<?= BASE_URL ?>/vendas/index.php" class="nav-item <?= navAtivo('vendas') ?>" data-label="Vendas" title="Vendas"><i class="nav-icon fa-solid fa-cart-shopping"></i><span class="nav-label">Vendas</span></a>
        <a href="<?= BASE_URL ?>/produtos/index.php" class="nav-item <?= navAtivo('produtos') ?>" data-label="Produtos / Estoque" title="Produtos / Estoque"><i class="nav-icon fa-solid fa-boxes-stacked"></i><span class="nav-label">Produtos / Estoque</span></a>
        <a href="<?= BASE_URL ?>/fornecedores/index.php" class="nav-item <?= navAtivo('fornecedores') ?>" data-label="Fornecedores" title="Fornecedores"><i class="nav-icon fa-solid fa-truck"></i><span class="nav-label">Fornecedores</span></a>

        <div class="nav-section-label">Financeiro</div>
        <a href="<?= BASE_URL ?>/financeiro/dashboard.php" class="nav-item <?= navAtivo('fin_dashboard') ?>" data-label="Dashboard Financeiro" title="Dashboard Financeiro"><i class="nav-icon fa-solid fa-chart-pie"></i><span class="nav-label">Dashboard Financeiro</span></a>
        <a href="<?= BASE_URL ?>/financeiro/receber.php" class="nav-item <?= navAtivo('receber') ?>" data-label="Contas a Receber" title="Contas a Receber"><i class="nav-icon fa-solid fa-circle-dollar-to-slot"></i><span class="nav-label">Contas a Receber</span><?php if ($totalVencidas>0): ?><span class="nav-badge"><?= $totalVencidas ?></span><?php endif; ?></a>
        <a href="<?= BASE_URL ?>/financeiro/pagar.php" class="nav-item <?= navAtivo('pagar') ?>" data-label="Contas a Pagar" title="Contas a Pagar"><i class="nav-icon fa-solid fa-money-bill-wave"></i><span class="nav-label">Contas a Pagar</span></a>
        <a href="<?= BASE_URL ?>/financeiro/fluxo_caixa.php" class="nav-item <?= navAtivo('fluxo_caixa') ?>" data-label="Fluxo de Caixa" title="Fluxo de Caixa"><i class="nav-icon fa-solid fa-arrow-right-arrow-left"></i><span class="nav-label">Fluxo de Caixa</span></a>
        <a href="<?= BASE_URL ?>/financeiro/historico.php" class="nav-item <?= navAtivo('historico_fin') ?>" data-label="Histórico Financeiro" title="Histórico Financeiro"><i class="nav-icon fa-solid fa-clock-rotate-left"></i><span class="nav-label">Histórico Financeiro</span></a>
        <a href="<?= BASE_URL ?>/contratos/index.php" class="nav-item <?= navAtivo('contratos') ?>" data-label="Contratos" title="Contratos"><i class="nav-icon fa-solid fa-file-contract"></i><span class="nav-label">Contratos</span></a>

        <div class="nav-section-label">Relatórios</div>
        <a href="<?= BASE_URL ?>/relatorios/index.php" class="nav-item <?= navAtivo('relatorios') ?>" data-label="Relatórios" title="Relatórios"><i class="nav-icon fa-solid fa-chart-bar"></i><span class="nav-label">Relatórios</span></a>

        <div class="nav-section-label">Sistema</div>Serviços
        <a href="<?= BASE_URL ?>/servicos/index.php"Usuários class="nav-item <?= navAtivo('servicos') ?>" data-label="Serviços" title="Serviços"><i class="nav-icon fa-solid fa-list-check"></i><span class="nav-label">Serviços</span></a>
        <a href="<?= BASE_URL ?>/usuarios/index.php" class="nav-item <?= navAtivo('usuarios') ?>" data-label="Usuários" title="Usuários"><i class="nav-icon fa-solid fa-user-shield"></i><span class="nav-label">Usuários</span></a>
        <a href="<?= BASE_URL ?>/sistema/manutencao.php" class="nav-item <?= navAtivo('manutencao') ?>" data-label="Manutenção BD" title="Manutenção BD"><i class="nav-icon fa-solid fa-database"></i><span class="nav-label">Manutenção BD</span></a>
        <a href="<?= BASE_URL ?>/sistema/configuracoes.php" class="nav-item <?= navAtivo('configuracoes') ?>" data-label="Configurações" title="Configurações"><i class="nav-icon fa-solid fa-gear"></i><span class="nav-label">Configurações</span></a>
    </nav>
    <div class="sidebar-bottom">
        <div class="user-card" onclick="window.location='<?= BASE_URL ?>/usuarios/perfil.php'">
            <div class="user-avatar"><?= h($auth->getIniciais()) ?></div>
            <div class="user-info">
                <div class="user-name"><?= h($auth->getNome()) ?></div>
                <div class="user-role"><?= h($auth->getPerfil()) ?></div>
            </div>
        </div>
    </div>
</aside>
