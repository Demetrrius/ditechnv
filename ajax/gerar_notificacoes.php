<?php
/**
 * ============================================================
 *  DiTech — AJAX: Gerar Notificações Automáticas
 *  Arquivo: ajax/gerar_notificacoes.php
 *  Chamado silenciosamente junto com notificacoes.php
 * ============================================================
 */
require_once dirname(__DIR__) . '/middleware/session.php';

header('Content-Type: application/json; charset=utf-8');

if (!$auth->estaLogado()) {
    echo json_encode(['ok' => false]);
    exit;
}

$db   = getDB();
$uid  = $auth->getId();
$hoje = date('Y-m-d');
$geradas = 0;

/**
 * Evita duplicar notificações não lidas do mesmo link.
 * Se já existe uma notificação não lida para o mesmo link, não insere.
 */
function notifJaExiste(PDO $db, ?int $usuario_id, string $link): bool
{
    $stmt = $db->prepare("
        SELECT COUNT(*) FROM notificacoes
        WHERE link = :link
          AND lida = 0
          AND (usuario_id = :uid OR usuario_id IS NULL)
    ");
    $stmt->execute([':link' => $link, ':uid' => $usuario_id]);
    return (int)$stmt->fetchColumn() > 0;
}

function inserirNotif(PDO $db, ?int $uid, string $tipo, string $titulo, string $mensagem, string $link): void
{
    if (notifJaExiste($db, $uid, $link)) return;
    $db->prepare("
        INSERT INTO notificacoes (usuario_id, tipo, titulo, mensagem, link, lida)
        VALUES (:uid, :tipo, :titulo, :mensagem, :link, 0)
    ")->execute([
        ':uid'      => $uid,
        ':tipo'     => $tipo,
        ':titulo'   => $titulo,
        ':mensagem' => $mensagem,
        ':link'     => $link,
    ]);
}

// ── 1. OS ABERTAS ATRASADAS ───────────────────────────────────
// data_previsao vencida e status ainda aberto
$osAtrasadas = $db->prepare("
    SELECT o.id, o.numero, o.data_previsao,
           COALESCE(c.nome, c.razao_social) AS cliente
    FROM   ordens_servico o
    LEFT   JOIN clientes c ON c.id = o.cliente_id
    WHERE  o.status IN ('aberta','em_andamento','aguardando_pecas')
      AND  o.data_previsao IS NOT NULL
      AND  o.data_previsao < CURDATE()
");
$osAtrasadas->execute();
foreach ($osAtrasadas->fetchAll() as $os) {
    $diasAtraso = (int)((strtotime($hoje) - strtotime($os['data_previsao'])) / 86400);
    $link = '/os/ver.php?id=' . $os['id'];
    inserirNotif(
        $db, $uid,
        'os_atraso',
        '⏰ OS Atrasada — ' . $os['numero'],
        "A OS #{$os['numero']} do cliente {$os['cliente']} está atrasada há {$diasAtraso} dia(s). Previsão era " . date('d/m/Y', strtotime($os['data_previsao'])) . '.',
        $link
    );
    $geradas++;
}

// ── 2. ESTOQUE BAIXO ─────────────────────────────────────────
// estoque_atual <= estoque_minimo
$estoqueBaixo = $db->prepare("
    SELECT id, nome, estoque_atual, estoque_minimo
    FROM   produtos
    WHERE  ativo = 1
      AND  estoque_minimo IS NOT NULL
      AND  estoque_atual <= estoque_minimo
");
$estoqueBaixo->execute();
foreach ($estoqueBaixo->fetchAll() as $p) {
    $link = '/produtos/ver.php?id=' . $p['id'];
    inserirNotif(
        $db, $uid,
        'estoque_baixo',
        '📦 Estoque Baixo — ' . $p['nome'],
        "O produto \"{$p['nome']}\" está com estoque crítico: {$p['estoque_atual']} un. (mínimo: {$p['estoque_minimo']} un.).",
        $link
    );
    $geradas++;
}

// ── 3. CONTAS A VENCER (próximos 7 dias) ─────────────────────
$contasVencer = $db->prepare("
    SELECT id, descricao, valor, data_vencimento
    FROM   contas_pagar
    WHERE  status IN ('aberta','parcial')
      AND  data_vencimento BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 7 DAY)
");
$contasVencer->execute();
foreach ($contasVencer->fetchAll() as $c) {
    $diasRestantes = (int)((strtotime($c['data_vencimento']) - strtotime($hoje)) / 86400);
    $valorFmt = 'R$ ' . number_format($c['valor'], 2, ',', '.');
    $link = '/financeiro/contas_pagar.php?id=' . $c['id'];
    $quando = $diasRestantes === 0 ? 'vence hoje' : "vence em {$diasRestantes} dia(s)";
    inserirNotif(
        $db, $uid,
        'conta_vencer',
        '💰 Conta a Vencer — ' . date('d/m/Y', strtotime($c['data_vencimento'])),
        "A conta \"{$c['descricao']}\" ({$valorFmt}) {$quando}.",
        $link
    );
    $geradas++;
}

// ── 4. CONTAS VENCIDAS ────────────────────────────────────────
$contasVencidas = $db->prepare("
    SELECT id, descricao, valor, data_vencimento
    FROM   contas_pagar
    WHERE  status IN ('aberta','parcial')
      AND  data_vencimento < CURDATE()
");
$contasVencidas->execute();
foreach ($contasVencidas->fetchAll() as $c) {
    $diasAtraso = (int)((strtotime($hoje) - strtotime($c['data_vencimento'])) / 86400);
    $valorFmt = 'R$ ' . number_format($c['valor'], 2, ',', '.');
    $link = '/financeiro/contas_pagar.php?id=' . $c['id'];
    inserirNotif(
        $db, $uid,
        'conta_vencida',
        '🔴 Conta Vencida — ' . date('d/m/Y', strtotime($c['data_vencimento'])),
        "A conta \"{$c['descricao']}\" ({$valorFmt}) está vencida há {$diasAtraso} dia(s).",
        $link
    );
    $geradas++;
}

echo json_encode(['ok' => true, 'geradas' => $geradas]);
