<?php
/**
 * ============================================================
 *  DiTech — Agendamentos: Visualização + Ações
 *  Arquivo: agendamentos/ver.php
 * ============================================================
 */
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('agendamentos', 'visualizar');

$paginaAtual  = 'agendamentos';
$db           = getDB();

$id = (int)input('id','GET',0);
$stmt = $db->prepare("
    SELECT a.*,
           COALESCE(c.nome, c.razao_social) AS cliente_nome,
           c.celular AS cliente_cel, c.email AS cliente_email,
           c.logradouro, c.numero AS end_num, c.bairro, c.cidade, c.estado,
           t.nome  AS tecnico_nome,
           u.nome  AS usuario_nome,
           os.numero AS os_numero
    FROM   agendamentos a
    LEFT JOIN clientes  c  ON c.id  = a.cliente_id
    LEFT JOIN tecnicos  t  ON t.id  = a.tecnico_id
    LEFT JOIN usuarios  u  ON u.id  = a.usuario_id
    LEFT JOIN ordens_servico os ON os.id = a.os_id
    WHERE  a.id = ?
");
$stmt->execute([$id]);
$ag = $stmt->fetch();
if (!$ag) { $auth->setFlash('erro','Agendamento não encontrado.'); redirecionar('/agendamentos/index.php'); }

$tituloPagina = 'Agendamento — ' . $ag['titulo'];
$token = h($auth->getTokenCSRF());

// Ação rápida de status via GET
if (isset($_GET['acao']) && pode('agendamentos','editar')) {
    if ($auth->validarCSRF($_GET['token'] ?? '')) {
        $novoStatus = match($_GET['acao']) {
            'confirmar'  => 'confirmado',
            'iniciar'    => 'em_andamento',
            'realizar'   => 'realizado',
            'cancelar'   => 'cancelado',
            default      => null,
        };
        if ($novoStatus) {
            $db->prepare("UPDATE agendamentos SET status=? WHERE id=?")->execute([$novoStatus, $id]);
            $auth->setFlash('sucesso','Status atualizado!');
            redirecionar('/agendamentos/ver.php?id='.$id);
        }
    }
}

$tipoLabel = [
    'visita'         => ['fa-car',       'Visita Técnica'],
    'suporte_remoto' => ['fa-desktop',   'Suporte Remoto'],
    'entrega'        => ['fa-box',       'Entrega'],
    'coleta'         => ['fa-truck',     'Coleta'],
    'reuniao'        => ['fa-handshake', 'Reunião'],
    'outro'          => ['fa-calendar',  'Outro'],
];
[$ticoIco, $tipoNome] = $tipoLabel[$ag['tipo']] ?? ['fa-calendar','Outro'];

$statusCor = [
    'agendado'    => ['var(--info)',    'rgba(6,182,212,.1)'],
    'confirmado'  => ['var(--success)','rgba(16,185,129,.1)'],
    'em_andamento'=> ['var(--warning)','rgba(245,158,11,.1)'],
    'realizado'   => ['var(--text-muted)','rgba(107,114,153,.1)'],
    'cancelado'   => ['var(--danger)', 'rgba(239,68,68,.1)'],
];
[$scor,$sbg] = $statusCor[$ag['status']] ?? ['var(--primary)','rgba(0,102,255,.1)'];

require_once dirname(__DIR__) . '/includes/header.php';
?>


    
<!-- PAGE HEADER -->

<div class="page-header">
    <div>
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:6px">
            <div class="page-title"><?= h($ag['titulo']) ?></div>
            <span style="font-size:12px;font-weight:600;padding:4px 12px;border-radius:20px;background:<?= $sbg ?>;color:<?= $scor ?>">
                <?= ucfirst(str_replace('_',' ',$ag['status'])) ?>
            </span>
        </div>
        <div class="page-subtitle">
            <i class="fa-solid <?= $ticoIco ?>"></i> <?= $tipoNome ?>
            &nbsp;·&nbsp; <?= date('d/m/Y H:i', strtotime($ag['data_inicio'])) ?>
            <?php if ($ag['data_fim']): ?> → <?= date('d/m/Y H:i', strtotime($ag['data_fim'])) ?><?php endif; ?>
        </div>
    </div>
    <div class="page-actions">
        <!-- Ações rápidas de status -->
        <?php if ($ag['status']==='agendado' && pode('agendamentos','editar')): ?>
        <a href="?id=<?= $id ?>&acao=confirmar&token=<?= $token ?>" class="btn btn-outline" style="border-color:var(--success);color:var(--success)">
            <i class="fa-solid fa-circle-check"></i> Confirmar
        </a>
        <?php endif; ?>
        <?php if (in_array($ag['status'],['agendado','confirmado']) && pode('agendamentos','editar')): ?>
        <a href="?id=<?= $id ?>&acao=iniciar&token=<?= $token ?>" class="btn btn-outline" style="border-color:var(--warning);color:var(--warning)">
            <i class="fa-solid fa-play"></i> Iniciar
        </a>
        <?php endif; ?>
        <?php if ($ag['status']==='em_andamento' && pode('agendamentos','editar')): ?>
        <a href="?id=<?= $id ?>&acao=realizar&token=<?= $token ?>" class="btn btn-outline" style="border-color:var(--primary);color:var(--primary)">
            <i class="fa-solid fa-flag-checkered"></i> Marcar como Realizado
        </a>
        <?php endif; ?>
        <?php if (!in_array($ag['status'],['realizado','cancelado']) && pode('agendamentos','editar')): ?>
        <a href="<?= BASE_URL ?>/agendamentos/editar.php?id=<?= $id ?>" class="btn btn-outline">
            <i class="fa-solid fa-pen"></i> Editar
        </a>
        <a href="?id=<?= $id ?>&acao=cancelar&token=<?= $token ?>" class="btn btn-outline"
           style="border-color:var(--danger);color:var(--danger)"
           onclick="return confirm('Confirma o cancelamento deste agendamento?')">
            <i class="fa-solid fa-ban"></i> Cancelar
        </a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/agendamentos/index.php" class="btn btn-outline">
            <i class="fa-solid fa-arrow-left"></i> Voltar
        </a>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 300px;gap:20px">

    <!-- Principal -->
    <div style="display:flex;flex-direction:column;gap:20px">

        <!-- Detalhes do agendamento -->
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-calendar" style="color:var(--primary)"></i> Detalhes
            </div>
            <div style="padding:22px;display:grid;grid-template-columns:repeat(3,1fr);gap:16px">
                <?php
                $det = [
                    ['Tipo',        $tipoNome],
                    ['Status',      ucfirst(str_replace('_',' ',$ag['status']))],
                    ['Criado por',  $ag['usuario_nome'] ?? '—'],
                    ['Início',      date('d/m/Y H:i', strtotime($ag['data_inicio']))],
                    ['Fim',         $ag['data_fim'] ? date('d/m/Y H:i', strtotime($ag['data_fim'])) : '—'],
                    ['OS Vinculada',$ag['os_numero'] ? $ag['os_numero'] : '—'],
                ];
                foreach ($det as [$k,$v]):
                ?>
                <div style="background:var(--body-bg);border-radius:10px;padding:12px">
                    <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:4px"><?= $k ?></div>
                    <div style="font-size:13px;font-weight:600;color:var(--text-main)">
                        <?php if ($k==='OS Vinculada' && $ag['os_id']): ?>
                        <a href="<?= BASE_URL ?>/os/ver.php?id=<?= $ag['os_id'] ?>" style="color:var(--primary)"><?= h($v) ?></a>
                        <?php else: ?><?= h($v) ?><?php endif; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Observações -->
        <?php if ($ag['observacoes']): ?>
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-note-sticky" style="color:var(--primary)"></i> Observações
            </div>
            <div style="padding:22px;font-size:13px;color:var(--text-main);line-height:1.7;background:var(--body-bg);margin:0;border-radius:0">
                <?= nl2br(h($ag['observacoes'])) ?>
            </div>
        </div>
        <?php endif; ?>

    </div>

    <!-- Lateral -->
    <div style="display:flex;flex-direction:column;gap:20px">

        <!-- Cliente -->
        <?php if ($ag['cliente_nome']): ?>
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-user" style="color:var(--primary)"></i> Cliente
            </div>
            <div style="padding:16px 20px">
                <div style="font-size:14px;font-weight:700;color:var(--text-main);margin-bottom:8px">
                    <a href="<?= BASE_URL ?>/clientes/ver.php?id=<?= $ag['cliente_id'] ?>" style="color:var(--primary)"><?= h($ag['cliente_nome']) ?></a>
                </div>
                <?php if ($ag['cliente_cel']): ?>
                <div style="font-size:12px;color:var(--text-muted);margin-bottom:4px"><i class="fa-solid fa-phone" style="width:14px"></i> <?= h($ag['cliente_cel']) ?></div>
                <?php endif; ?>
                <?php if ($ag['cliente_email']): ?>
                <div style="font-size:12px;color:var(--text-muted);margin-bottom:4px"><i class="fa-solid fa-envelope" style="width:14px"></i> <?= h($ag['cliente_email']) ?></div>
                <?php endif; ?>
                <?php if ($ag['logradouro']): ?>
                <div style="font-size:12px;color:var(--text-muted);margin-top:8px;padding-top:8px;border-top:1px solid var(--border)">
                    <i class="fa-solid fa-location-dot" style="width:14px"></i>
                    <?= h($ag['logradouro']) ?>, <?= h($ag['end_num']) ?> — <?= h($ag['bairro']) ?><br>
                    <?= h($ag['cidade']) ?>/<?= h($ag['estado']) ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Técnico -->
        <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
            <div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
                <i class="fa-solid fa-user-gear" style="color:var(--primary)"></i> Técnico
            </div>
            <div style="padding:16px 20px;font-size:13px;color:var(--text-main);font-weight:<?= $ag['tecnico_nome']?'600':'400' ?>">
                <?= h($ag['tecnico_nome'] ?? 'Não atribuído') ?>
            </div>
        </div>

        <?php if (pode('agendamentos','criar')): ?>
        <a href="<?= BASE_URL ?>/agendamentos/novo.php" class="btn btn-primary" style="justify-content:center">
            <i class="fa-solid fa-plus"></i> Novo Agendamento
        </a>
        <?php endif; ?>

    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
