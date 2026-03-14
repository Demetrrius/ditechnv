<?php
/**
 * ============================================================
 *  DiTech — Sidebar v4 — Expansível + Flyout no modo colapsado
 * ============================================================
 */
$paginaAtual = $paginaAtual ?? 'dashboard';
$db = getDB();

$totalOS     = (int) $db->query("SELECT COUNT(*) FROM ordens_servico WHERE status IN ('aberta','em_andamento','aguardando_peca','aguardando_aprovacao')")->fetchColumn();
$totalAgenda = (int) $db->query("SELECT COUNT(*) FROM agendamentos WHERE DATE(data_inicio)=CURDATE() AND status IN ('agendado','confirmado')")->fetchColumn();
try {
    $totalVencidas = (int) $db->query("
        SELECT (SELECT COUNT(*) FROM contas_receber WHERE status IN ('aberta','vencida') AND data_vencimento < CURDATE())
             + (SELECT COUNT(*) FROM contas_pagar   WHERE status IN ('aberta','vencida') AND data_vencimento < CURDATE()) AS total
    ")->fetchColumn();
} catch (Throwable $e) { $totalVencidas = 0; }

function navAtivo(string $p): string { global $paginaAtual; return $paginaAtual === $p ? 'active' : ''; }

$grupoAtivo = match(true) {
    in_array($paginaAtual, ['os','agendamentos','clientes','tecnicos'])                                   => 'atendimento',
    in_array($paginaAtual, ['vendas','produtos','fornecedores'])                                          => 'comercial',
    in_array($paginaAtual, ['fin_dashboard','receber','pagar','fluxo_caixa','historico_fin','contratos']) => 'financeiro',
    in_array($paginaAtual, ['relatorios'])                                                                => 'relatorios',
    in_array($paginaAtual, ['servicos','categorias_servico'])                                             => 'servicos',
    in_array($paginaAtual, ['usuarios','manutencao','configuracoes'])                                     => 'sistema',
    default => ''
};
?>
<link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/sidebar-light.css">
<aside class="sidebar" id="sidebar">

    <!-- Logo + botão toggle -->
    <div class="sidebar-head">
        <div class="sidebar-logo-wrap">
            <svg class="sidebar-svg" viewBox="0 0 36 36" fill="none" xmlns="http://www.w3.org/2000/svg">
                <rect width="36" height="36" rx="10" fill="var(--primary)"/>
                <rect x="5" y="7" width="20" height="14" rx="2" stroke="white" stroke-width="1.7" fill="none"/>
                <rect x="12" y="21" width="6" height="3" fill="white" opacity="0.7"/>
                <rect x="9" y="24" width="12" height="1.5" rx="0.75" fill="white" opacity="0.5"/>
                <line x1="9" y1="13" x2="14" y2="13" stroke="var(--accent,#00D4FF)" stroke-width="1.4" stroke-linecap="round"/>
                <line x1="9" y1="16" x2="12" y2="16" stroke="var(--accent,#00D4FF)" stroke-width="1.4" stroke-linecap="round"/>
                <rect x="27" y="10" width="5" height="8" rx="1.2" stroke="white" stroke-width="1.4" fill="none"/>
                <rect x="28.5" y="17" width="2" height="1" rx="0.5" fill="white" opacity="0.6"/>
            </svg>
            <div class="sidebar-brand">
                <div class="brand-name">Di<span>Tech</span></div>
                <div class="brand-tag">Gestão de Serviços</div>
            </div>
        </div>
        <button class="sidebar-toggle" id="sidebarToggle" onclick="toggleSidebar()" title="Recolher menu">
            <i class="fa-solid fa-chevron-left"></i>
        </button>
    </div>

    <nav class="sidebar-nav">

        <!-- Dashboard -->
        <a href="<?= BASE_URL ?>/dashboard.php"
           class="sbi <?= $paginaAtual === 'dashboard' ? 'active' : '' ?>"
           data-tip="Dashboard">
            <i class="fa-solid fa-gauge-high sbi-icon"></i>
            <span class="sbi-label">Dashboard</span>
        </a>

        <div class="sbi-sep"></div>

        <!-- ATENDIMENTO -->
        <div class="sbi-group <?= $grupoAtivo === 'atendimento' ? 'open' : '' ?>"
             id="grp-atendimento" data-tip="Atendimento">
            <div class="sbi sbi-parent" onclick="sbToggleGrp('grp-atendimento')">
                <i class="fa-solid fa-headset sbi-icon"></i>
                <span class="sbi-label">Atendimento</span>
                <?php if ($totalOS + $totalAgenda > 0): ?>
                    <span class="sbi-badge"><?= $totalOS + $totalAgenda ?></span>
                <?php endif; ?>
                <i class="fa-solid fa-chevron-right sbi-chevron"></i>
            </div>
            <div class="sbi-children">
                <a href="<?= BASE_URL ?>/os/index.php" class="sbi-child <?= navAtivo('os') ?>">
                    <i class="fa-solid fa-screwdriver-wrench"></i> Ordens de Serviço
                    <?php if ($totalOS > 0): ?><span class="sbi-badge-sm"><?= $totalOS ?></span><?php endif; ?>
                </a>
                <a href="<?= BASE_URL ?>/agendamentos/index.php" class="sbi-child <?= navAtivo('agendamentos') ?>">
                    <i class="fa-solid fa-calendar-check"></i> Agendamentos
                    <?php if ($totalAgenda > 0): ?><span class="sbi-badge-sm"><?= $totalAgenda ?></span><?php endif; ?>
                </a>
                <a href="<?= BASE_URL ?>/clientes/index.php" class="sbi-child <?= navAtivo('clientes') ?>">
                    <i class="fa-solid fa-users"></i> Clientes
                </a>
                <a href="<?= BASE_URL ?>/tecnicos/index.php" class="sbi-child <?= navAtivo('tecnicos') ?>">
                    <i class="fa-solid fa-user-gear"></i> Técnicos
                </a>
            </div>
        </div>

        <!-- COMERCIAL -->
        <div class="sbi-group <?= $grupoAtivo === 'comercial' ? 'open' : '' ?>"
             id="grp-comercial" data-tip="Comercial">
            <div class="sbi sbi-parent" onclick="sbToggleGrp('grp-comercial')">
                <i class="fa-solid fa-cart-shopping sbi-icon"></i>
                <span class="sbi-label">Comercial</span>
                <i class="fa-solid fa-chevron-right sbi-chevron"></i>
            </div>
            <div class="sbi-children">
                <a href="<?= BASE_URL ?>/vendas/index.php" class="sbi-child <?= navAtivo('vendas') ?>">
                    <i class="fa-solid fa-receipt"></i> Vendas
                </a>
                <a href="<?= BASE_URL ?>/produtos/index.php" class="sbi-child <?= navAtivo('produtos') ?>">
                    <i class="fa-solid fa-boxes-stacked"></i> Produtos / Estoque
                </a>
                <a href="<?= BASE_URL ?>/fornecedores/index.php" class="sbi-child <?= navAtivo('fornecedores') ?>">
                    <i class="fa-solid fa-truck"></i> Fornecedores
                </a>
            </div>
        </div>

        <!-- FINANCEIRO -->
        <div class="sbi-group <?= $grupoAtivo === 'financeiro' ? 'open' : '' ?>"
             id="grp-financeiro" data-tip="Financeiro">
            <div class="sbi sbi-parent" onclick="sbToggleGrp('grp-financeiro')">
                <i class="fa-solid fa-chart-pie sbi-icon"></i>
                <span class="sbi-label">Financeiro</span>
                <?php if ($totalVencidas > 0): ?>
                    <span class="sbi-badge"><?= $totalVencidas ?></span>
                <?php endif; ?>
                <i class="fa-solid fa-chevron-right sbi-chevron"></i>
            </div>
            <div class="sbi-children">
                <a href="<?= BASE_URL ?>/financeiro/dashboard.php" class="sbi-child <?= navAtivo('fin_dashboard') ?>">
                    <i class="fa-solid fa-gauge-high"></i> Dashboard Financeiro
                </a>
                <a href="<?= BASE_URL ?>/financeiro/receber.php" class="sbi-child <?= navAtivo('receber') ?>">
                    <i class="fa-solid fa-circle-dollar-to-slot"></i> Contas a Receber
                    <?php if ($totalVencidas > 0): ?><span class="sbi-badge-sm"><?= $totalVencidas ?></span><?php endif; ?>
                </a>
                <a href="<?= BASE_URL ?>/financeiro/pagar.php" class="sbi-child <?= navAtivo('pagar') ?>">
                    <i class="fa-solid fa-money-bill-wave"></i> Contas a Pagar
                </a>
                <a href="<?= BASE_URL ?>/financeiro/fluxo_caixa.php" class="sbi-child <?= navAtivo('fluxo_caixa') ?>">
                    <i class="fa-solid fa-arrow-right-arrow-left"></i> Fluxo de Caixa
                </a>
                <a href="<?= BASE_URL ?>/financeiro/historico.php" class="sbi-child <?= navAtivo('historico_fin') ?>">
                    <i class="fa-solid fa-clock-rotate-left"></i> Histórico Financeiro
                </a>
                <a href="<?= BASE_URL ?>/contratos/index.php" class="sbi-child <?= navAtivo('contratos') ?>">
                    <i class="fa-solid fa-file-contract"></i> Contratos
                </a>
            </div>
        </div>

        <!-- Relatórios (link direto) -->
        <a href="<?= BASE_URL ?>/relatorios/index.php"
           class="sbi <?= navAtivo('relatorios') ?>"
           data-tip="Relatórios">
            <i class="fa-solid fa-chart-bar sbi-icon"></i>
            <span class="sbi-label">Relatórios</span>
        </a>

        <div class="sbi-sep"></div>

        <!-- SERVIÇOS -->
        <div class="sbi-group <?= $grupoAtivo === 'servicos' ? 'open' : '' ?>"
             id="grp-servicos" data-tip="Serviços">
            <div class="sbi sbi-parent" onclick="sbToggleGrp('grp-servicos')">
                <i class="fa-solid fa-list-check sbi-icon"></i>
                <span class="sbi-label">Serviços</span>
                <i class="fa-solid fa-chevron-right sbi-chevron"></i>
            </div>
            <div class="sbi-children">
                <a href="<?= BASE_URL ?>/servicos/index.php" class="sbi-child <?= navAtivo('servicos') ?>">
                    <i class="fa-solid fa-list"></i> Lista de Serviços
                </a>
                <a href="<?= BASE_URL ?>/categorias_servico/index.php" class="sbi-child <?= navAtivo('categorias_servico') ?>">
                    <i class="fa-solid fa-tags"></i> Categorias
                </a>
            </div>
        </div>

        <!-- SISTEMA -->
        <div class="sbi-group <?= $grupoAtivo === 'sistema' ? 'open' : '' ?>"
             id="grp-sistema" data-tip="Sistema">
            <div class="sbi sbi-parent" onclick="sbToggleGrp('grp-sistema')">
                <i class="fa-solid fa-gear sbi-icon"></i>
                <span class="sbi-label">Sistema</span>
                <i class="fa-solid fa-chevron-right sbi-chevron"></i>
            </div>
            <div class="sbi-children">
                <a href="<?= BASE_URL ?>/usuarios/index.php" class="sbi-child <?= navAtivo('usuarios') ?>">
                    <i class="fa-solid fa-user-shield"></i> Usuários
                </a>
                <a href="<?= BASE_URL ?>/sistema/manutencao.php" class="sbi-child <?= navAtivo('manutencao') ?>">
                    <i class="fa-solid fa-database"></i> Manutenção BD
                </a>
                <a href="<?= BASE_URL ?>/sistema/configuracoes.php" class="sbi-child <?= navAtivo('configuracoes') ?>">
                    <i class="fa-solid fa-sliders"></i> Configurações
                </a>
            </div>
        </div>

    </nav>

    <!-- Usuário -->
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

<!-- Overlay para fechar flyout no modo colapsado -->
<div class="sb-overlay" id="sbOverlay" onclick="sbCloseFlyout()"></div>

<!-- Flyouts (aparecem apenas quando sidebar está COLAPSADA) -->
<?php
$flyouts = [
    'atendimento' => ['icon'=>'fa-headset','label'=>'Atendimento','items'=>[
        ['url'=>'/os/index.php','icon'=>'fa-screwdriver-wrench','label'=>'Ordens de Serviço','pagina'=>'os','badge'=>$totalOS],
        ['url'=>'/agendamentos/index.php','icon'=>'fa-calendar-check','label'=>'Agendamentos','pagina'=>'agendamentos','badge'=>$totalAgenda],
        ['url'=>'/clientes/index.php','icon'=>'fa-users','label'=>'Clientes','pagina'=>'clientes','badge'=>0],
        ['url'=>'/tecnicos/index.php','icon'=>'fa-user-gear','label'=>'Técnicos','pagina'=>'tecnicos','badge'=>0],
    ]],
    'comercial' => ['icon'=>'fa-cart-shopping','label'=>'Comercial','items'=>[
        ['url'=>'/vendas/index.php','icon'=>'fa-receipt','label'=>'Vendas','pagina'=>'vendas','badge'=>0],
        ['url'=>'/produtos/index.php','icon'=>'fa-boxes-stacked','label'=>'Produtos / Estoque','pagina'=>'produtos','badge'=>0],
        ['url'=>'/fornecedores/index.php','icon'=>'fa-truck','label'=>'Fornecedores','pagina'=>'fornecedores','badge'=>0],
    ]],
    'financeiro' => ['icon'=>'fa-chart-pie','label'=>'Financeiro','items'=>[
        ['url'=>'/financeiro/dashboard.php','icon'=>'fa-gauge-high','label'=>'Dashboard Financeiro','pagina'=>'fin_dashboard','badge'=>0],
        ['url'=>'/financeiro/receber.php','icon'=>'fa-circle-dollar-to-slot','label'=>'Contas a Receber','pagina'=>'receber','badge'=>$totalVencidas],
        ['url'=>'/financeiro/pagar.php','icon'=>'fa-money-bill-wave','label'=>'Contas a Pagar','pagina'=>'pagar','badge'=>0],
        ['url'=>'/financeiro/fluxo_caixa.php','icon'=>'fa-arrow-right-arrow-left','label'=>'Fluxo de Caixa','pagina'=>'fluxo_caixa','badge'=>0],
        ['url'=>'/financeiro/historico.php','icon'=>'fa-clock-rotate-left','label'=>'Histórico Financeiro','pagina'=>'historico_fin','badge'=>0],
        ['url'=>'/contratos/index.php','icon'=>'fa-file-contract','label'=>'Contratos','pagina'=>'contratos','badge'=>0],
    ]],
    'servicos' => ['icon'=>'fa-list-check','label'=>'Serviços','items'=>[
        ['url'=>'/servicos/index.php','icon'=>'fa-list','label'=>'Lista de Serviços','pagina'=>'servicos','badge'=>0],
        ['url'=>'/categorias_servico/index.php','icon'=>'fa-tags','label'=>'Categorias','pagina'=>'categorias_servico','badge'=>0],
    ]],
    'sistema' => ['icon'=>'fa-gear','label'=>'Sistema','items'=>[
        ['url'=>'/usuarios/index.php','icon'=>'fa-user-shield','label'=>'Usuários','pagina'=>'usuarios','badge'=>0],
        ['url'=>'/sistema/manutencao.php','icon'=>'fa-database','label'=>'Manutenção BD','pagina'=>'manutencao','badge'=>0],
        ['url'=>'/sistema/configuracoes.php','icon'=>'fa-sliders','label'=>'Configurações','pagina'=>'configuracoes','badge'=>0],
    ]],
];
foreach ($flyouts as $key => $fly): ?>
<div class="sb-flyout" id="fly-<?= $key ?>">
    <div class="fly-title"><i class="fa-solid <?= $fly['icon'] ?>"></i><?= $fly['label'] ?></div>
    <?php foreach ($fly['items'] as $item): ?>
    <a href="<?= BASE_URL . $item['url'] ?>" class="fly-link <?= navAtivo($item['pagina']) ?>">
        <i class="fa-solid <?= $item['icon'] ?>"></i><?= $item['label'] ?>
        <?php if ($item['badge'] > 0): ?><span class="fly-badge"><?= $item['badge'] ?></span><?php endif; ?>
    </a>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>
