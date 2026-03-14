<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('configuracoes', 'editar');
$paginaAtual  = 'manutencao';
$tituloPagina = 'Manutenção do Sistema';
$db  = getDB();
$aba = input('aba', 'GET', 'status');

$mensagem = '';
$tipoMsg  = '';

// ══════════════════════════════════════════════════════════════════
//  GERADOR DE BACKUP SQL VIA PDO (sem mysqldump)
// ══════════════════════════════════════════════════════════════════
function gerarBackupSQL(PDO $pdo): string
{
    $out  = "-- ============================================================\n";
    $out .= "-- DiTech ERP - Backup gerado em " . date('d/m/Y H:i:s') . "\n";
    $out .= "-- ============================================================\n\n";
    $out .= "SET FOREIGN_KEY_CHECKS=0;\n";
    $out .= "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n";
    $out .= "SET NAMES utf8mb4;\n\n";

    // Busca o tipo de cada objeto para diferenciar Tabelas de Views
    $objetos = $pdo->query("SELECT TABLE_NAME, TABLE_TYPE FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()")->fetchAll(PDO::FETCH_ASSOC);

    foreach ($objetos as $obj) {
        $nome = $obj['TABLE_NAME'];
        $tipo = $obj['TABLE_TYPE'];

        $out .= "-- " . ($tipo === 'VIEW' ? "View" : "Tabela") . ": `{$nome}`\n";
        $out .= "DROP " . ($tipo === 'VIEW' ? "VIEW" : "TABLE") . " IF EXISTS `{$nome}`;\n";

        $create = $pdo->query("SHOW CREATE " . ($tipo === 'VIEW' ? "VIEW" : "TABLE") . " `{$nome}`")->fetch();
        $out   .= ($tipo === 'VIEW' ? $create['Create View'] : $create['Create Table']) . ";\n\n";

        // Se for uma VIEW, não gera comandos INSERT
        if ($tipo === 'VIEW') {
            continue;
        }

        $rows = $pdo->query("SELECT * FROM `{$nome}`")->fetchAll(PDO::FETCH_ASSOC);
        if (empty($rows)) {
            $out .= "-- (sem dados)\n\n";
            continue;
        }

        $cols    = '`' . implode('`, `', array_keys($rows[0])) . '`';
        $blocos  = array_chunk($rows, 100);

        foreach ($blocos as $bloco) {
            $valores = [];
            foreach ($bloco as $row) {
                $vals = [];
                foreach (array_values($row) as $v) {
                    if ($v === null)     { $vals[] = 'NULL'; }
                    elseif (is_numeric($v)) { $vals[] = $v; }
                    else                 { $vals[] = $pdo->quote($v); }
                }
                $valores[] = '(' . implode(', ', $vals) . ')';
            }
            $out .= "INSERT INTO `{$nome}` ({$cols}) VALUES\n";
            $out .= implode(",\n", $valores) . ";\n";
        }
        $out .= "\n";
    }

    $out .= "SET FOREIGN_KEY_CHECKS=1;\n";
    $out .= "-- FIM DO BACKUP\n";
    return $out;
}

// ══════════════════════════════════════════════════════════════════
//  RESTAURADOR SQL VIA PDO
// ══════════════════════════════════════════════════════════════════
function restaurarSQL(PDO $pdo, string $sql): array
{
    $erros = [];
    $ok    = 0;
    $stmt  = '';

    $pdo->exec("SET FOREIGN_KEY_CHECKS=0");

    foreach (explode("\n", $sql) as $linha) {
        $linha = rtrim($linha);
        if ($linha === '' || str_starts_with($linha, '--') || str_starts_with($linha, '/*')) {
            continue;
        }
        $stmt .= ' ' . $linha;
        if (str_ends_with(rtrim($stmt), ';')) {
            $exec = trim($stmt);
            if ($exec !== '' && $exec !== ';') {
                try {
                    $pdo->exec($exec);
                    $ok++;
                } catch (PDOException $e) {
                    if (!preg_match('/Unknown system variable|SESSION variable/i', $e->getMessage())) {
                        $erros[] = substr($exec, 0, 80) . ' => ' . $e->getMessage();
                    }
                }
            }
            $stmt = '';
        }
    }

    $pdo->exec("SET FOREIGN_KEY_CHECKS=1");
    return ['ok' => $ok, 'erros' => $erros];
}

// ══════════════════════════════════════════════════════════════════
//  DOWNLOAD DO BACKUP (antes do header do HTML)
// ══════════════════════════════════════════════════════════════════
if (isset($_GET['acao']) && $_GET['acao'] === 'baixar_backup') {
    if (!$auth->validarCSRF($_GET['token'] ?? '')) {
        die('Token de segurança inválido.');
    }
    try {
        $conteudo = gerarBackupSQL($db);
        $nomeArq  = 'ditech_backup_' . date('Ymd_His') . '.sql';
        if (ob_get_level()) ob_end_clean();
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . $nomeArq . '"');
        header('Content-Length: ' . strlen($conteudo));
        header('Cache-Control: no-cache, no-store');
        echo $conteudo;
        exit;
    } catch (Exception $e) {
        die('Erro ao gerar backup: ' . $e->getMessage());
    }
}

// ══════════════════════════════════════════════════════════════════
//  AÇÕES POST
// ══════════════════════════════════════════════════════════════════
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validarCSRF($_POST['csrf_token'] ?? '')) {
        $mensagem = 'Token de segurança inválido.';
        $tipoMsg  = 'erro';
    } else {
        $acao = input('acao', 'POST', '');

        // Limpar logs
        if ($acao === 'limpar_logs') {
            $dias = max(1, (int)input('dias_log', 'POST', 30));
            $db->prepare("DELETE FROM logs_sistema WHERE criado_em < DATE_SUB(NOW(), INTERVAL ? DAY)")->execute([$dias]);
            $mensagem = "Logs com mais de {$dias} dias removidos com sucesso.";
            $tipoMsg  = 'sucesso';
            $aba      = 'limpeza';
        }

        // Limpar notificações
        if ($acao === 'limpar_notificacoes') {
            $db->exec("DELETE FROM notificacoes WHERE lida=1");
            $mensagem = 'Notificações lidas removidas com sucesso.';
            $tipoMsg  = 'sucesso';
            $aba      = 'limpeza';
        }

        // Recalcular estoque
        if ($acao === 'recalcular_estoque') {
            $db->beginTransaction();
            try {
                $prods = $db->query("SELECT id FROM produtos")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($prods as $pid) {
                    $q = $db->prepare("SELECT COALESCE(SUM(
                        CASE WHEN tipo IN ('entrada','compra','ajuste_positivo') THEN quantidade
                             WHEN tipo IN ('saida','ajuste_negativo') THEN -quantidade
                             ELSE 0 END
                    ),0) FROM movimentacoes_estoque WHERE produto_id=?");
                    $q->execute([$pid]);
                    $saldo = (float)$q->fetchColumn();
                    $db->prepare("UPDATE produtos SET estoque_atual=? WHERE id=?")->execute([max(0, $saldo), $pid]);
                }
                $db->commit();
                $mensagem = 'Estoque recalculado com sucesso! ' . count($prods) . ' produto(s) processado(s).';
                $tipoMsg  = 'sucesso';
            } catch (Exception $e) {
                $db->rollBack();
                $mensagem = 'Erro ao recalcular: ' . $e->getMessage();
                $tipoMsg  = 'erro';
            }
            $aba = 'ferramentas';
        }

        // Gerar lançamentos financeiros
        if ($acao === 'gerar_financeiro_os') {
            $os = $db->query("SELECT o.id, o.numero, o.valor_total, o.cliente_id, o.data_finalizacao
                FROM ordens_servico o
                WHERE o.status IN ('finalizada','entregue')
                  AND o.valor_total > 0
                  AND NOT EXISTS (SELECT 1 FROM contas_receber cr WHERE cr.os_id = o.id)")->fetchAll();
            $gerados = 0;
            foreach ($os as $o) {
                $db->prepare("INSERT INTO contas_receber (os_id,cliente_id,descricao,valor,data_vencimento,status,usuario_id) VALUES (?,?,?,?,?,'aberta',?)")
                   ->execute([$o['id'], $o['cliente_id'], 'OS ' . $o['numero'], $o['valor_total'],
                              $o['data_finalizacao'] ?: date('Y-m-d'), $auth->getId()]);
                $gerados++;
            }
            $mensagem = $gerados > 0
                ? "{$gerados} lançamento(s) financeiro(s) gerado(s) com sucesso."
                : 'Nenhuma OS sem lançamento financeiro encontrada.';
            $tipoMsg  = 'sucesso';
            $aba      = 'ferramentas';
        }

        // RESTAURAÇÃO
        if ($acao === 'restaurar') {
            $aba     = 'backup';
            $arquivo = $_FILES['arquivo_sql'] ?? null;

            if (!$arquivo || $arquivo['error'] !== UPLOAD_ERR_OK) {
                $mensagem = 'Erro no upload. Código: ' . ($arquivo['error'] ?? 'N/D');
                $tipoMsg  = 'erro';
            } elseif (strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION)) !== 'sql') {
                $mensagem = 'Apenas arquivos .sql são aceitos.';
                $tipoMsg  = 'erro';
            } elseif ($arquivo['size'] > 200 * 1024 * 1024) {
                $mensagem = 'Arquivo muito grande. Máximo: 200 MB.';
                $tipoMsg  = 'erro';
            } elseif (strtoupper(trim(input('confirmar_restauracao', 'POST', ''))) !== 'RESTAURAR') {
                $mensagem = 'Digite RESTAURAR no campo de confirmação para prosseguir.';
                $tipoMsg  = 'erro';
            } else {
                $conteudo = file_get_contents($arquivo['tmp_name']);
                if (!$conteudo || strlen($conteudo) < 20) {
                    $mensagem = 'Arquivo SQL inválido ou vazio.';
                    $tipoMsg  = 'erro';
                } else {
                    $resultado = restaurarSQL($db, $conteudo);
                    if (empty($resultado['erros'])) {
                        $mensagem = 'Restauração concluída! ' . $resultado['ok'] . ' statement(s) executado(s).';
                        $tipoMsg  = 'sucesso';
                    } else {
                        $mensagem = 'Restauração com ' . $resultado['ok'] . ' OK e ' . count($resultado['erros']) . ' erro(s).';
                        $tipoMsg  = 'aviso';
                        $_SESSION['restauracao_erros'] = array_slice($resultado['erros'], 0, 15);
                    }
                }
            }
        }
    }
}

// ══════════════════════════════════════════════════════════════════
//  MÉTRICAS
// ══════════════════════════════════════════════════════════════════
$totalClientes  = (int)$db->query("SELECT COUNT(*) FROM clientes WHERE ativo=1")->fetchColumn();
$totalOS        = (int)$db->query("SELECT COUNT(*) FROM ordens_servico")->fetchColumn();
$totalLogs      = (int)$db->query("SELECT COUNT(*) FROM logs_sistema")->fetchColumn();
$logsHoje       = (int)$db->query("SELECT COUNT(*) FROM logs_sistema WHERE DATE(criado_em)=CURDATE()")->fetchColumn();
$osAberta       = (int)$db->query("SELECT COUNT(*) FROM ordens_servico WHERE status IN ('aberta','em_andamento')")->fetchColumn();
$estoqueCritico = (int)$db->query("SELECT COUNT(*) FROM produtos WHERE estoque_atual<=estoque_minimo AND estoque_minimo>0 AND ativo=1")->fetchColumn();
$contasVencidas = (int)$db->query("SELECT COUNT(*) FROM contas_receber WHERE status IN ('aberta','parcial') AND data_vencimento<CURDATE()")->fetchColumn();

$tabelasInfo = $db->query("SELECT TABLE_NAME AS tabela, TABLE_ROWS AS linhas,
    ROUND((DATA_LENGTH+INDEX_LENGTH)/1024,1) AS tamanho_kb
    FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() ORDER BY TABLE_NAME")->fetchAll();

$totalTamanhoKB = (float)array_sum(array_column($tabelasInfo, 'tamanho_kb'));
$ultimosLogs    = $db->query("SELECT l.*, u.nome AS usuario_nome FROM logs_sistema l LEFT JOIN usuarios u ON u.id=l.usuario_id ORDER BY l.criado_em DESC LIMIT 50")->fetchAll();
$onlineUsuarios = $db->query("SELECT nome, ultimo_acesso FROM usuarios WHERE ultimo_acesso >= DATE_SUB(NOW(), INTERVAL 30 MINUTE) ORDER BY ultimo_acesso DESC")->fetchAll();
$csrfToken      = $auth->getTokenCSRF();

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div style=" border-radius: 15px; padding: 10px; margin: 1px; box-shadow: 0 4px 10px ; overflow: hidden;">
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
    <div class="page-header">
        <div>
            <div class="page-title"><i class="fa-solid fa-screwdriver-wrench" style="color:var(--primary);font-size:20px"></i> Manutenção do Sistema</div>
            <div class="page-subtitle">Monitoramento, backup, restauração e ferramentas administrativas</div>
        </div>
    </div>
</div>

<?php if ($mensagem): ?>
<div style="background:<?= $tipoMsg==='sucesso'?'rgba(16,185,129,.1)':($tipoMsg==='aviso'?'rgba(245,158,11,.08)':'#FEF2F2') ?>;border:1px solid <?= $tipoMsg==='sucesso'?'rgba(16,185,129,.3)':($tipoMsg==='aviso'?'rgba(245,158,11,.3)':'#FECACA') ?>;border-radius:12px;padding:14px 18px;margin-bottom:20px;color:<?= $tipoMsg==='sucesso'?'var(--success)':($tipoMsg==='aviso'?'var(--warning)':'#DC2626') ?>;font-size:13px;font-weight:600">
    <i class="fa-solid <?= $tipoMsg==='sucesso'?'fa-circle-check':($tipoMsg==='aviso'?'fa-triangle-exclamation':'fa-circle-xmark') ?>"></i>
    <?= h($mensagem) ?>
    <?php if (!empty($_SESSION['restauracao_erros'])): ?>
    <div style="margin-top:10px;font-weight:400;font-size:12px;max-height:120px;overflow-y:auto;background:rgba(0,0,0,.06);border-radius:8px;padding:10px">
        <?php foreach ($_SESSION['restauracao_erros'] as $e): ?>
        <div style="margin-bottom:4px;font-family:monospace"><?= h($e) ?></div>
        <?php endforeach; unset($_SESSION['restauracao_erros']); ?>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:24px">
<?php foreach ([
    ['Clientes Ativos',  $totalClientes,  'fa-users',               'var(--primary)', 'rgba(0,102,255,.1)'],
    ['Total de OS',      $totalOS,        'fa-clipboard-list',      'var(--info)',     'rgba(6,182,212,.1)'],
    ['OS em Aberto',     $osAberta,       'fa-circle-exclamation',  $osAberta>0?'var(--warning)':'var(--success)',$osAberta>0?'rgba(245,158,11,.1)':'rgba(16,185,129,.1)'],
    ['Estoque Crítico',  $estoqueCritico, 'fa-triangle-exclamation',$estoqueCritico>0?'var(--danger)':'var(--success)',$estoqueCritico>0?'rgba(239,68,68,.1)':'rgba(16,185,129,.1)'],
] as [$lbl,$val,$ico,$cor,$bg]): ?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-sm);padding:16px 18px">
    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
        <span style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted)"><?= $lbl ?></span>
        <div style="width:32px;height:32px;border-radius:9px;background:<?= $bg ?>;display:flex;align-items:center;justify-content:center"><i class="fa-solid <?= $ico ?>" style="color:<?= $cor ?>;font-size:13px"></i></div>
    </div>
    <div style="font-size:28px;font-weight:800;color:var(--text-main)"><?= $val ?></div>
</div>
<?php endforeach; ?>
</div>

<div style="display:flex;gap:4px;margin-bottom:20px;background:var(--card-bg);border:1px solid var(--border);border-radius:14px;padding:6px;width:fit-content;flex-wrap:wrap">
<?php foreach ([
    'status'      => ['fa-heart-pulse',  'Status'],
    'logs'        => ['fa-list-ul',      'Logs'],
    'limpeza'     => ['fa-broom',        'Limpeza'],
    'backup'      => ['fa-database',     'Backup & Restauração'],
    'ferramentas' => ['fa-wrench',       'Ferramentas'],
    'banco'       => ['fa-table',        'Banco de Dados'],
] as $id => [$ico, $lbl]): ?>
<a href="?aba=<?= $id ?>" style="display:flex;align-items:center;gap:7px;padding:8px 16px;border-radius:10px;font-size:12px;font-weight:700;text-decoration:none;background:<?= $aba===$id?'var(--primary)':'transparent' ?>;color:<?= $aba===$id?'white':'var(--text-muted)' ?>;transition:all .2s;white-space:nowrap">
    <i class="fa-solid <?= $ico ?>"></i> <?= $lbl ?>
</a>
<?php endforeach; ?>
</div>

<?php if ($aba === 'status'): ?>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">
<div style="display:flex;flex-direction:column;gap:16px">

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700"><i class="fa-solid fa-heart-pulse" style="color:var(--success)"></i> Saúde do Sistema</div>
    <div style="padding:18px 22px;display:flex;flex-direction:column;gap:10px">
    <?php foreach ([
        ['Banco de dados',   true,                                    'Conectado e operacional'],
        ['Escrita em disco', is_writable(sys_get_temp_dir()),         'Permissão OK'],
        ['Sessão PHP',       session_status()===PHP_SESSION_ACTIVE,   'Sessão ativa'],
        ['Versão PHP',       version_compare(PHP_VERSION,'8.0','>='), 'PHP ' . PHP_VERSION],
        ['Contas vencidas',  $contasVencidas===0,                     $contasVencidas>0?"{$contasVencidas} vencida(s)":'Nenhuma vencida'],
        ['Estoque crítico',  $estoqueCritico===0,                     $estoqueCritico>0?"{$estoqueCritico} crítico(s)":'Estoque normal'],
    ] as [$nome,$ok,$detalhe]): ?>
    <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 14px;background:var(--body-bg);border-radius:10px;border:1px solid <?= $ok?'rgba(16,185,129,.2)':'rgba(239,68,68,.2)' ?>">
        <div style="display:flex;align-items:center;gap:10px">
            <div style="width:8px;height:8px;border-radius:50%;background:<?= $ok?'var(--success)':'var(--danger)' ?>"></div>
            <span style="font-size:13px;font-weight:600"><?= $nome ?></span>
        </div>
        <span style="font-size:11px;font-weight:600;color:<?= $ok?'var(--success)':'var(--danger)' ?>"><?= $detalhe ?></span>
    </div>
    <?php endforeach; ?>
    </div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700"><i class="fa-solid fa-server" style="color:var(--primary)"></i> Ambiente do Servidor</div>
    <div style="padding:18px 22px">
    <?php foreach ([
        ['PHP',             PHP_VERSION],
        ['Sistema',         PHP_OS_FAMILY],
        ['Servidor Web',    $_SERVER['SERVER_SOFTWARE'] ?? 'N/D'],
        ['Data/Hora',       date('d/m/Y H:i:s')],
        ['Memory limit',    ini_get('memory_limit')],
        ['Max upload',      ini_get('upload_max_filesize')],
        ['Logs totais',     number_format($totalLogs) . ' (' . number_format($logsHoje) . ' hoje)'],
        ['Tamanho BD',      number_format($totalTamanhoKB,1) . ' KB · ' . count($tabelasInfo) . ' tabelas'],
    ] as [$k,$v]): ?>
    <div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border);font-size:13px">
        <span style="color:var(--text-muted)"><?= $k ?></span>
        <span style="font-weight:600;font-family:monospace;font-size:12px"><?= h($v) ?></span>
    </div>
    <?php endforeach; ?>
    </div>
</div>
</div>

<div style="display:flex;flex-direction:column;gap:16px">
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700"><i class="fa-solid fa-circle" style="color:var(--success);font-size:10px"></i> Usuários Ativos (30 min)</div>
    <div style="padding:14px 22px">
    <?php if (empty($onlineUsuarios)): ?>
        <div style="text-align:center;color:var(--text-muted);padding:20px;font-size:13px">Nenhum usuário ativo agora.</div>
    <?php else: foreach ($onlineUsuarios as $u): ?>
        <div style="display:flex;align-items:center;gap:12px;padding:9px 0;border-bottom:1px solid var(--border)">
            <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--success),var(--primary));display:flex;align-items:center;justify-content:center;color:white;font-size:12px;font-weight:800"><?= strtoupper(substr($u['nome'],0,1)) ?></div>
            <div style="flex:1"><div style="font-size:13px;font-weight:600"><?= h($u['nome']) ?></div><div style="font-size:11px;color:var(--text-muted)"><?= date('H:i',strtotime($u['ultimo_acesso'])) ?></div></div>
            <div style="width:8px;height:8px;border-radius:50%;background:var(--success)"></div>
        </div>
    <?php endforeach; endif; ?>
    </div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700"><i class="fa-solid fa-bell" style="color:var(--warning)"></i> Alertas Pendentes</div>
    <div style="padding:14px 22px;display:flex;flex-direction:column;gap:10px">
    <?php if ($osAberta===0 && $estoqueCritico===0 && $contasVencidas===0): ?>
        <div style="display:flex;align-items:center;gap:10px;padding:12px;background:rgba(16,185,129,.08);border-radius:10px;color:var(--success);font-size:13px;font-weight:600"><i class="fa-solid fa-circle-check"></i> Tudo certo! Sem alertas.</div>
    <?php else: ?>
        <?php if ($osAberta>0): ?><a href="<?= BASE_URL ?>/os/index.php" style="display:flex;align-items:center;gap:12px;padding:12px;background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.2);border-radius:10px;text-decoration:none"><i class="fa-solid fa-circle-exclamation" style="color:var(--warning);font-size:16px"></i><div><div style="font-size:13px;font-weight:600;color:var(--text-main)"><?= $osAberta ?> OS em aberto/andamento</div><div style="font-size:11px;color:var(--text-muted)">Clique para ver</div></div></a><?php endif; ?>
        <?php if ($estoqueCritico>0): ?><a href="<?= BASE_URL ?>/produtos/index.php" style="display:flex;align-items:center;gap:12px;padding:12px;background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.2);border-radius:10px;text-decoration:none"><i class="fa-solid fa-triangle-exclamation" style="color:var(--danger);font-size:16px"></i><div><div style="font-size:13px;font-weight:600;color:var(--text-main)"><?= $estoqueCritico ?> produto(s) com estoque crítico</div><div style="font-size:11px;color:var(--text-muted)">Clique para ver</div></div></a><?php endif; ?>
        <?php if ($contasVencidas>0): ?><a href="<?= BASE_URL ?>/financeiro/receber.php" style="display:flex;align-items:center;gap:12px;padding:12px;background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.2);border-radius:10px;text-decoration:none"><i class="fa-solid fa-calendar-xmark" style="color:var(--danger);font-size:16px"></i><div><div style="font-size:13px;font-weight:600;color:var(--text-main)"><?= $contasVencidas ?> conta(s) a receber vencida(s)</div><div style="font-size:11px;color:var(--text-muted)">Clique para ver</div></div></a><?php endif; ?>
    <?php endif; ?>
    </div>
</div>
</div>
</div>

<?php elseif ($aba === 'logs'): ?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:14px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between">
        <span style="font-size:13px;font-weight:700"><i class="fa-solid fa-list-ul" style="color:var(--primary)"></i> Últimos 50 eventos</span>
        <span style="font-size:12px;color:var(--text-muted)"><?= number_format($totalLogs) ?> total · <?= number_format($logsHoje) ?> hoje</span>
    </div>
    <div style="overflow-x:auto">
    <table style="width:100%;border-collapse:collapse;font-size:12px">
        <thead><tr>
            <?php foreach(['Data/Hora','Usuário','Ação','Módulo','Descrição','IP'] as $th): ?>
            <th style="padding:9px 12px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border);white-space:nowrap"><?= $th ?></th>
            <?php endforeach; ?>
        </tr></thead>
        <tbody>
        <?php if (empty($ultimosLogs)): ?>
            <tr><td colspan="6" style="padding:40px;text-align:center;color:var(--text-muted)">Nenhum log registrado.</td></tr>
        <?php else: foreach ($ultimosLogs as $log):
            $acaoCor = match(strtolower($log['acao'] ?? '')) {
                'login'  => 'var(--success)', 'logout' => 'var(--text-muted)',
                'criar'  => 'var(--primary)', 'editar' => 'var(--warning)',
                'excluir'=> 'var(--danger)', default  => 'var(--info)'
            }; ?>
        <tr onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background=''">
            <td style="padding:8px 12px;border-bottom:1px solid var(--border);font-family:monospace;font-size:11px;white-space:nowrap;color:var(--text-muted)"><?= date('d/m/Y H:i:s', strtotime($log['criado_em'])) ?></td>
            <td style="padding:8px 12px;border-bottom:1px solid var(--border);font-weight:600"><?= h($log['usuario_nome'] ?? 'Sistema') ?></td>
            <td style="padding:8px 12px;border-bottom:1px solid var(--border)"><span style="font-size:10px;font-weight:700;padding:2px 8px;border-radius:20px;background:<?= $acaoCor ?>1a;color:<?= $acaoCor ?>"><?= h($log['acao'] ?? '—') ?></span></td>
            <td style="padding:8px 12px;border-bottom:1px solid var(--border);font-size:11px;color:var(--text-muted)"><?= h($log['modulo'] ?? '—') ?></td>
            <td style="padding:8px 12px;border-bottom:1px solid var(--border);max-width:280px"><div style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= h($log['descricao'] ?? '—') ?></div></td>
            <td style="padding:8px 12px;border-bottom:1px solid var(--border);font-family:monospace;font-size:11px;color:var(--text-muted)"><?= h($log['ip'] ?? '—') ?></td>
        </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
    </div>
</div>

<?php elseif ($aba === 'limpeza'): ?>
<div style="display:flex;flex-direction:column;gap:16px">
<div style="background:rgba(245,158,11,.06);border:1px solid rgba(245,158,11,.25);border-radius:14px;padding:14px 20px;font-size:13px;color:var(--warning);font-weight:600"><i class="fa-solid fa-triangle-exclamation"></i> Ações de limpeza são irreversíveis. Faça um backup antes de prosseguir.</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700"><i class="fa-solid fa-file-slash" style="color:var(--warning)"></i> Limpar Logs do Sistema</div>
    <div style="padding:22px;display:flex;align-items:center;gap:20px;flex-wrap:wrap">
        <div style="flex:1;min-width:200px">
            <div style="font-size:13px;font-weight:600;margin-bottom:4px">Remover logs antigos</div>
            <div style="font-size:12px;color:var(--text-muted)">Há <?= number_format($totalLogs) ?> registros de log. Remover logs antigos libera espaço no banco.</div>
        </div>
        <form method="POST" id="formLimparLogs" style="display:flex;align-items:center;gap:10px">
            <?= csrfField() ?>
            <input type="hidden" name="acao" value="limpar_logs">
            <select name="dias_log" id="selectDiasLog" class="form-control" style="width:160px">
                <?php foreach([7=>'> 7 dias',30=>'> 30 dias',60=>'> 60 dias',90=>'> 90 dias',180=>'> 6 meses',365=>'> 1 ano'] as $v=>$l): ?>
                <option value="<?= $v ?>"><?= $l ?></option>
                <?php endforeach; ?>
            </select>
            <button type="button" class="btn btn-outline" style="border-color:var(--warning);color:var(--warning);white-space:nowrap"
                onclick="abrirModal('modalLogs')">
                <i class="fa-solid fa-trash"></i> Limpar
            </button>
        </form>
    </div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700"><i class="fa-solid fa-bell-slash" style="color:var(--text-muted)"></i> Limpar Notificações Lidas</div>
    <div style="padding:22px;display:flex;align-items:center;gap:20px;flex-wrap:wrap">
        <div style="flex:1"><div style="font-size:13px;font-weight:600;margin-bottom:4px">Remover notificações já lidas</div><div style="font-size:12px;color:var(--text-muted)">Remove notificações lidas do banco de dados.</div></div>
        <form method="POST" id="formLimparNotif">
            <?= csrfField() ?>
            <input type="hidden" name="acao" value="limpar_notificacoes">
            <button type="button" class="btn btn-outline" style="border-color:var(--text-muted);color:var(--text-muted);white-space:nowrap"
                onclick="abrirModal('modalNotif')">
                <i class="fa-solid fa-broom"></i> Limpar
            </button>
        </form>
    </div>
</div>
</div>

<?php elseif ($aba === 'backup'): ?>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">

<div style="display:flex;flex-direction:column;gap:16px">

    <div style="background:rgba(0,102,255,.06);border:1px solid rgba(0,102,255,.2);border-radius:14px;padding:12px 16px;font-size:13px;color:var(--primary);font-weight:600">
        <i class="fa-solid fa-circle-info"></i> Backup gerado via PHP/PDO — funciona sem mysqldump no servidor.
    </div>

    <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
        <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700"><i class="fa-solid fa-database" style="color:var(--primary)"></i> Gerar Backup do Banco</div>
        <div style="padding:30px 22px;display:flex;flex-direction:column;align-items:center;gap:18px;text-align:center">
            <div style="width:68px;height:68px;border-radius:20px;background:rgba(0,102,255,.1);display:flex;align-items:center;justify-content:center">
                <i class="fa-solid fa-database" style="color:var(--primary);font-size:26px"></i>
            </div>
            <div>
                <div style="font-size:15px;font-weight:700;margin-bottom:6px">Backup Completo SQL</div>
                <div style="font-size:12px;color:var(--text-muted);max-width:300px">Exporta todas as tabelas e dados em formato SQL padrão.</div>
                <div style="font-size:11px;color:var(--text-muted);margin-top:6px">
                    Banco: <strong><?= DB_NAME ?></strong> &middot;
                    <?= count($tabelasInfo) ?> tabelas &middot;
                    <?= number_format($totalTamanhoKB,1) ?> KB
                </div>
            </div>
            <a href="?aba=backup&acao=baixar_backup&token=<?= h($csrfToken) ?>" class="btn btn-primary" style="padding:13px 30px;font-size:14px">
                <i class="fa-solid fa-download"></i> Baixar Backup SQL
            </a>
            <span style="font-size:11px;color:var(--text-muted)">Gerado em: <?= date('d/m/Y H:i') ?></span>
        </div>
    </div>

    <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
        <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700"><i class="fa-solid fa-circle-info" style="color:var(--info)"></i> Boas Práticas</div>
        <div style="padding:18px 22px;font-size:12px;color:var(--text-muted);line-height:2.2">
            <i class="fa-solid fa-check" style="color:var(--success)"></i> Faça backup antes de atualizações<br>
            <i class="fa-solid fa-check" style="color:var(--success)"></i> Guarde em local seguro (nuvem / HD externo)<br>
            <i class="fa-solid fa-check" style="color:var(--success)"></i> Programe backups semanais em produção<br>
            <i class="fa-solid fa-check" style="color:var(--success)"></i> Teste a restauração periodicamente
        </div>
    </div>

</div>

<div style="display:flex;flex-direction:column;gap:16px">

    <div style="background:rgba(239,68,68,.06);border:1px solid rgba(239,68,68,.25);border-radius:14px;padding:12px 16px;font-size:13px;color:var(--danger);font-weight:600">
        <i class="fa-solid fa-skull-crossbones"></i> <strong>ATENÇÃO:</strong> A restauração substitui TODOS os dados atuais. Esta ação é irreversível.
    </div>

    <div style="background:var(--card-bg);border-radius:20px;border:2px solid var(--danger);box-shadow:var(--shadow-md);overflow:hidden">
        <div style="padding:16px 22px;border-bottom:1px solid rgba(239,68,68,.2);background:rgba(239,68,68,.04);font-size:13px;font-weight:700;color:var(--danger)">
            <i class="fa-solid fa-rotate-left"></i> Restaurar Banco de Dados
        </div>
        <div style="padding:22px">
            <form method="POST" enctype="multipart/form-data" id="formRestaurar">
                <?= csrfField() ?>
                <input type="hidden" name="acao" value="restaurar">

                <div id="dropzone"
                     style="border:2px dashed var(--border);border-radius:14px;padding:28px 20px;text-align:center;cursor:pointer;background:var(--body-bg);transition:border-color .2s;margin-bottom:16px">
                    <i class="fa-solid fa-file-arrow-up" id="dropIco" style="font-size:30px;color:var(--text-muted);display:block;margin-bottom:10px"></i>
                    <div id="dropTxt" style="font-size:13px;font-weight:600;color:var(--text-muted)">Clique para selecionar ou arraste o arquivo .sql</div>
                    <div style="font-size:11px;color:var(--text-muted);margin-top:4px">Máximo: 200 MB</div>
                    <input type="file" name="arquivo_sql" id="arquivoSQL" accept=".sql" style="display:none">
                </div>

                <div id="arquivoInfo" style="display:none;background:rgba(0,102,255,.06);border:1px solid rgba(0,102,255,.2);border-radius:10px;padding:12px 14px;margin-bottom:16px;align-items:center;gap:10px">
                    <i class="fa-solid fa-file-code" style="color:var(--primary);font-size:18px"></i>
                    <div style="flex:1">
                        <div id="arquivoNome" style="font-size:13px;font-weight:700;color:var(--primary)"></div>
                        <div id="arquivoTam"  style="font-size:11px;color:var(--text-muted)"></div>
                    </div>
                    <button type="button" id="btnLimparArq" style="background:none;border:none;cursor:pointer;color:var(--text-muted);font-size:18px;line-height:1">&times;</button>
                </div>

                <div class="form-group" style="margin-bottom:16px">
                    <label class="form-label" style="color:var(--danger);font-weight:700">
                        <i class="fa-solid fa-shield-halved"></i>
                        Digite <strong>RESTAURAR</strong> para habilitar o botão:
                    </label>
                    <input type="text" name="confirmar_restauracao" id="campoConfirmar" class="form-control"
                           placeholder="RESTAURAR" autocomplete="off"
                           style="border-color:var(--danger);letter-spacing:3px;font-weight:700;font-size:15px;text-align:center;text-transform:uppercase">
                </div>

                <div id="progressoDiv" style="display:none;margin-bottom:14px">
                    <div style="font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:6px">Restaurando banco de dados, aguarde...</div>
                    <div style="height:8px;background:var(--border);border-radius:4px;overflow:hidden">
                        <div id="progressoBar" style="height:8px;background:var(--primary);border-radius:4px;width:0%;transition:width .4s"></div>
                    </div>
                </div>

                <button type="button" id="btnRestaurar"
                        disabled
                        style="width:100%;padding:14px;font-size:14px;font-weight:700;background:var(--danger);color:white;border:none;border-radius:10px;cursor:not-allowed;opacity:.4;transition:opacity .2s;display:flex;align-items:center;justify-content:center;gap:8px">
                    <i class="fa-solid fa-rotate-left"></i> Restaurar Banco de Dados
                </button>
            </form>
        </div>
    </div>

    <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
        <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700"><i class="fa-solid fa-circle-info" style="color:var(--info)"></i> Como Restaurar</div>
        <div style="padding:18px 22px;font-size:12px;color:var(--text-muted);line-height:2.2">
            <strong style="color:var(--text-main)">Passo a passo:</strong><br>
            <i class="fa-solid fa-1" style="color:var(--primary);width:16px"></i> Selecione o arquivo <strong>.sql</strong> gerado por este sistema<br>
            <i class="fa-solid fa-2" style="color:var(--primary);width:16px"></i> Digite <strong>RESTAURAR</strong> no campo de confirmação<br>
            <i class="fa-solid fa-3" style="color:var(--primary);width:16px"></i> Clique no botão que ficará vermelho e habilitado<br>
            <i class="fa-solid fa-4" style="color:var(--primary);width:16px"></i> Confirme a operação no alerta final<br>
            <i class="fa-solid fa-5" style="color:var(--primary);width:16px"></i> Aguarde e faça logout/login após concluir
        </div>
    </div>

</div>
</div>

<?php elseif ($aba === 'ferramentas'): ?>
<div style="display:flex;flex-direction:column;gap:16px">

<?php foreach ([
    ['Recalcular Estoque','fa-boxes-stacked','var(--warning)','rgba(245,158,11,.1)','Recalcula o estoque atual de todos os produtos com base nas movimentações registradas. Útil para corrigir inconsistências.','recalcular_estoque','Recalcular Estoque','Confirmar recálculo de estoque para todos os produtos?'],
    ['Gerar Lançamentos Financeiros (OS)','fa-file-invoice-dollar','var(--primary)','rgba(0,102,255,.1)','Verifica OS finalizadas sem conta a receber e gera os lançamentos automaticamente no financeiro.','gerar_financeiro_os','Gerar Lançamentos','Gerar contas a receber para OS finalizadas sem lançamento?'],
] as [$titulo,$ico,$cor,$bg,$desc,$acao,$btnTxt,$conf]): ?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:14px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700"><i class="fa-solid <?= $ico ?>" style="color:<?= $cor ?>"></i> <?= $titulo ?></div>
    <div style="padding:22px;display:flex;align-items:center;gap:20px;flex-wrap:wrap">
        <div style="width:48px;height:48px;border-radius:14px;background:<?= $bg ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0"><i class="fa-solid <?= $ico ?>" style="color:<?= $cor ?>;font-size:20px"></i></div>
        <div style="flex:1;font-size:13px;color:var(--text-muted)"><?= $desc ?></div>
        <form method="POST" id="form_<?= $acao ?>">
            <?= csrfField() ?>
            <input type="hidden" name="acao" value="<?= $acao ?>">
            <button type="button" class="btn btn-outline" style="border-color:<?= $cor ?>;color:<?= $cor ?>;white-space:nowrap"
                onclick="abrirModalGenerico('form_<?= $acao ?>','<?= $titulo ?>','<?= addslashes($conf) ?>')">
                <i class="fa-solid <?= $ico ?>"></i> <?= $btnTxt ?>
            </button>
        </form>
    </div>
</div>
<?php endforeach; ?>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700"><i class="fa-solid fa-circle-info" style="color:var(--info)"></i> Sobre o DiTech</div>
    <div style="padding:22px;display:grid;grid-template-columns:repeat(3,1fr);gap:14px">
        <?php foreach([['Sistema','DiTech ERP'],['Versão','1.0.0'],['Build',date('Y.m')],['PHP',PHP_VERSION],['Banco','MariaDB/MySQL'],['Licença','Proprietária']] as [$k,$v]): ?>
        <div style="background:var(--body-bg);border-radius:10px;padding:12px;text-align:center"><div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:4px"><?= $k ?></div><div style="font-size:13px;font-weight:700;color:var(--text-main)"><?= h($v) ?></div></div>
        <?php endforeach; ?>
    </div>
</div>
</div>

<?php elseif ($aba === 'banco'): ?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:14px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between">
        <span style="font-size:13px;font-weight:700"><i class="fa-solid fa-table" style="color:var(--primary)"></i> Tabelas do Banco de Dados</span>
        <span style="font-size:12px;color:var(--text-muted)"><?= count($tabelasInfo) ?> tabelas &middot; <?= number_format($totalTamanhoKB,1) ?> KB total</span>
    </div>
    <div style="overflow-x:auto">
    <table style="width:100%;border-collapse:collapse;font-size:13px">
        <thead><tr>
            <th style="padding:10px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border)">Tabela</th>
            <th style="padding:10px 14px;text-align:right;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border)">Registros (aprox.)</th>
            <th style="padding:10px 14px;text-align:right;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border)">Tamanho</th>
            <th style="padding:10px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border)">Volume</th>
        </tr></thead>
        <tbody>
        <?php $maxKB = max(1, max(array_column($tabelasInfo,'tamanho_kb'))); ?>
        <?php foreach ($tabelasInfo as $ti): ?>
        <tr onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background=''">
            <td style="padding:10px 14px;border-bottom:1px solid var(--border);font-family:monospace;font-size:12px;font-weight:600"><?= h($ti['tabela']) ?></td>
            <td style="padding:10px 14px;border-bottom:1px solid var(--border);text-align:right;font-weight:700;color:var(--primary)"><?= number_format((int)$ti['linhas']) ?></td>
            <td style="padding:10px 14px;border-bottom:1px solid var(--border);text-align:right;font-size:12px;color:var(--text-muted)"><?= number_format($ti['tamanho_kb'],1) ?> KB</td>
            <td style="padding:10px 14px;border-bottom:1px solid var(--border);min-width:120px">
                <div style="height:6px;background:var(--border);border-radius:3px">
                    <div style="height:6px;border-radius:3px;background:var(--primary);opacity:.7;width:<?= min(100,round($ti['tamanho_kb']/$maxKB*100)) ?>%"></div>
                </div>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>

<?php endif; ?>

<script>
(function() {
    var inputArq   = document.getElementById('arquivoSQL');
    var dropzone   = document.getElementById('dropzone');
    var infoDiv    = document.getElementById('arquivoInfo');
    var nomeDiv    = document.getElementById('arquivoNome');
    var tamDiv     = document.getElementById('arquivoTam');
    var dropIco    = document.getElementById('dropIco');
    var dropTxt    = document.getElementById('dropTxt');
    var confirmar  = document.getElementById('campoConfirmar');
    var btnRest    = document.getElementById('btnRestaurar');
    var btnLimpar  = document.getElementById('btnLimparArq');
    var progressoD = document.getElementById('progressoDiv');
    var progressoB = document.getElementById('progressoBar');
    var formRest   = document.getElementById('formRestaurar');

    if (!inputArq) return; // Só roda na aba backup

    // Clique na dropzone
    dropzone.addEventListener('click', function() {
        inputArq.click();
    });

    // Drag over
    dropzone.addEventListener('dragover', function(e) {
        e.preventDefault();
        this.style.borderColor = 'var(--primary)';
        this.style.background  = 'rgba(0,102,255,.04)';
    });

    // Drag leave
    dropzone.addEventListener('dragleave', function() {
        this.style.borderColor = 'var(--border)';
        this.style.background  = 'var(--body-bg)';
    });

    // Drop
    dropzone.addEventListener('drop', function(e) {
        e.preventDefault();
        this.style.borderColor = 'var(--border)';
        this.style.background  = 'var(--body-bg)';
        if (e.dataTransfer.files && e.dataTransfer.files[0]) {
            inputArq.files = e.dataTransfer.files;
            mostrarArquivo(e.dataTransfer.files[0]);
        }
    });

    // Mudança no input file
    inputArq.addEventListener('change', function() {
        if (this.files && this.files[0]) {
            mostrarArquivo(this.files[0]);
        }
    });

    // Mostrar info do arquivo
    function mostrarArquivo(f) {
        dropIco.className  = 'fa-solid fa-file-code';
        dropIco.style.color= 'var(--primary)';
        dropTxt.textContent= f.name;
        dropTxt.style.color= 'var(--primary)';
        nomeDiv.textContent= f.name;
        tamDiv.textContent = formatarBytes(f.size);
        infoDiv.style.display = 'flex';
        verificarBtn();
    }

    // Limpar arquivo
    if (btnLimpar) {
        btnLimpar.addEventListener('click', function(e) {
            e.stopPropagation();
            inputArq.value  = '';
            dropIco.className  = 'fa-solid fa-file-arrow-up';
            dropIco.style.color= 'var(--text-muted)';
            dropTxt.textContent= 'Clique para selecionar ou arraste o arquivo .sql';
            dropTxt.style.color= 'var(--text-muted)';
            infoDiv.style.display = 'none';
            verificarBtn();
        });
    }

    // Campo de confirmação — força maiúsculo
    if (confirmar) {
        confirmar.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
            verificarBtn();
        });
    }

    // Verifica se pode habilitar o botão
    function verificarBtn() {
        if (!btnRest) return;
        var temArq  = inputArq.files && inputArq.files.length > 0;
        var temConf = confirmar && confirmar.value.trim() === 'RESTAURAR';
        if (temArq && temConf) {
            btnRest.disabled          = false;
            btnRest.style.opacity     = '1';
            btnRest.style.cursor      = 'pointer';
        } else {
            btnRest.disabled          = true;
            btnRest.style.opacity     = '.4';
            btnRest.style.cursor      = 'not-allowed';
        }
    }

    // Clique no botão restaurar
    if (btnRest) {
        btnRest.addEventListener('click', function() {
            var nomeArq = nomeDiv ? nomeDiv.textContent : '';
            // Abre modal de confirmação estilo projeto
            document.getElementById('modalRestNome').textContent = nomeArq;
            document.getElementById('modalRestaurar').style.display = 'flex';
            // O submit é feito pelo botão Confirmar do modal
            window._pendingRestaurar = function() {
            if (progressoD) progressoD.style.display = 'block';
            btnRest.disabled      = true;
            btnRest.style.opacity = '.6';
            btnRest.innerHTML     = '<i class="fa-solid fa-spinner fa-spin"></i> Restaurando...';

            // Animação da barra
            var pct = 0;
            var intervalo = setInterval(function() {
                pct += 2;
                if (pct > 90) pct = 90;
                if (progressoB) progressoB.style.width = pct + '%';
            }, 200);

            // Envia o formulário
            formRest.submit();
            };
        });
    }

    // Formatar bytes
    function formatarBytes(b) {
        if (b > 1048576) return (b / 1048576).toFixed(1) + ' MB';
        if (b > 1024)    return (b / 1024).toFixed(1) + ' KB';
        return b + ' B';
    }
})();
</script>

<style>
.ditech-modal-overlay {
    display: none; position: fixed; inset: 0; z-index: 9999;
    background: rgba(13,27,62,.55); backdrop-filter: blur(4px);
    align-items: center; justify-content: center;
    animation: fadeInOv .2s ease;
}
@keyframes fadeInOv { from { opacity:0 } to { opacity:1 } }
.ditech-modal {
    background: var(--card-bg); border-radius: 20px;
    border: 1px solid var(--border); box-shadow: 0 24px 64px rgba(0,0,0,.28);
    width: 100%; max-width: 440px; padding: 32px 28px 24px;
    animation: slideUp .25s cubic-bezier(.34,1.56,.64,1);
    position: relative;
}
@keyframes slideUp { from { transform:translateY(24px); opacity:0 } to { transform:translateY(0); opacity:1 } }
.ditech-modal-icon {
    width: 60px; height: 60px; border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 26px; margin: 0 auto 18px;
}
.ditech-modal-icon.danger { background: rgba(220,38,38,.12); color: #DC2626; border: 2px solid rgba(220,38,38,.25); }
.ditech-modal-icon.warning { background: rgba(245,158,11,.12); color: #D97706; border: 2px solid rgba(245,158,11,.25); }
.ditech-modal-titulo {
    font-size: 18px; font-weight: 800; color: var(--text-main);
    text-align: center; margin-bottom: 8px;
}
.ditech-modal-sub {
    font-size: 13px; color: var(--text-muted); text-align: center;
    line-height: 1.6; margin-bottom: 20px;
}
.ditech-modal-arquivo {
    background: var(--body-bg); border: 1px solid var(--border);
    border-radius: 10px; padding: 10px 14px; margin-bottom: 20px;
    font-size: 12px; color: var(--text-main); font-weight: 600;
    text-align: center; word-break: break-all;
}
.ditech-modal-aviso {
    background: rgba(220,38,38,.07); border: 1px solid rgba(220,38,38,.2);
    border-radius: 10px; padding: 10px 14px; margin-bottom: 22px;
    font-size: 12px; color: #DC2626; font-weight: 600; text-align: center;
}
.ditech-modal-btns {
    display: flex; gap: 10px; justify-content: flex-end;
}
.ditech-modal-btns .btn-cancelar {
    flex: 1; padding: 11px 18px; border-radius: 12px;
    border: 1.5px solid var(--border); background: var(--body-bg);
    color: var(--text-muted); font-size: 13px; font-weight: 700;
    cursor: pointer; font-family: 'Sora', sans-serif; transition: all .15s;
}
.ditech-modal-btns .btn-cancelar:hover { border-color: var(--primary); color: var(--primary); }
.ditech-modal-btns .btn-confirmar-danger {
    flex: 1; padding: 11px 18px; border-radius: 12px;
    border: none; background: #DC2626; color: #fff;
    font-size: 13px; font-weight: 700; cursor: pointer;
    font-family: 'Sora', sans-serif; transition: all .15s;
}
.ditech-modal-btns .btn-confirmar-danger:hover { background: #B91C1C; transform: translateY(-1px); }
.ditech-modal-btns .btn-confirmar-warning {
    flex: 1; padding: 11px 18px; border-radius: 12px;
    border: none; background: #D97706; color: #fff;
    font-size: 13px; font-weight: 700; cursor: pointer;
    font-family: 'Sora', sans-serif; transition: all .15s;
}
.ditech-modal-btns .btn-confirmar-warning:hover { background: #B45309; transform: translateY(-1px); }
.ditech-modal-btns .btn-confirmar-primary {
    flex: 1; padding: 11px 18px; border-radius: 12px;
    border: none; background: var(--primary); color: #fff;
    font-size: 13px; font-weight: 700; cursor: pointer;
    font-family: 'Sora', sans-serif; transition: all .15s;
}
.ditech-modal-btns .btn-confirmar-primary:hover { background: var(--primary-dark); transform: translateY(-1px); }
</style>

<div class="ditech-modal-overlay" id="modalRestaurar">
    <div class="ditech-modal">
        <div class="ditech-modal-icon danger"><i class="fa-solid fa-triangle-exclamation"></i></div>
        <div class="ditech-modal-titulo">Restaurar Banco de Dados</div>
        <div class="ditech-modal-sub">Você está prestes a <strong>substituir completamente</strong> todos os dados atuais do sistema.</div>
        <div class="ditech-modal-arquivo"><i class="fa-solid fa-file-code" style="margin-right:6px"></i><span id="modalRestNome"></span></div>
        <div class="ditech-modal-aviso"><i class="fa-solid fa-lock" style="margin-right:6px"></i>Esta ação é IRREVERSÍVEL e não pode ser desfeita.</div>
        <div class="ditech-modal-btns">
            <button class="btn-cancelar" onclick="fecharModal('modalRestaurar')"><i class="fa-solid fa-xmark"></i> Cancelar</button>
            <button class="btn-confirmar-danger" onclick="fecharModal('modalRestaurar'); if(window._pendingRestaurar) window._pendingRestaurar()"><i class="fa-solid fa-rotate-left"></i> Sim, restaurar</button>
        </div>
    </div>
</div>

<div class="ditech-modal-overlay" id="modalLogs">
    <div class="ditech-modal">
        <div class="ditech-modal-icon warning"><i class="fa-solid fa-trash"></i></div>
        <div class="ditech-modal-titulo">Limpar Logs do Sistema</div>
        <div class="ditech-modal-sub">Os logs do período selecionado serão <strong>removidos permanentemente</strong> do banco de dados.</div>
        <div class="ditech-modal-aviso"><i class="fa-solid fa-triangle-exclamation" style="margin-right:6px"></i>Esta ação não pode ser desfeita. Faça um backup antes de prosseguir.</div>
        <div class="ditech-modal-btns">
            <button class="btn-cancelar" onclick="fecharModal('modalLogs')"><i class="fa-solid fa-xmark"></i> Cancelar</button>
            <button class="btn-confirmar-warning" onclick="fecharModal('modalLogs'); document.getElementById('formLimparLogs').submit()"><i class="fa-solid fa-trash"></i> Sim, limpar</button>
        </div>
    </div>
</div>

<div class="ditech-modal-overlay" id="modalNotif">
    <div class="ditech-modal">
        <div class="ditech-modal-icon warning"><i class="fa-solid fa-bell-slash"></i></div>
        <div class="ditech-modal-titulo">Limpar Notificações</div>
        <div class="ditech-modal-sub">Todas as notificações já lidas serão <strong>removidas</strong> do banco de dados.</div>
        <div class="ditech-modal-btns">
            <button class="btn-cancelar" onclick="fecharModal('modalNotif')"><i class="fa-solid fa-xmark"></i> Cancelar</button>
            <button class="btn-confirmar-warning" onclick="fecharModal('modalNotif'); document.getElementById('formLimparNotif').submit()"><i class="fa-solid fa-broom"></i> Sim, limpar</button>
        </div>
    </div>
</div>

<div class="ditech-modal-overlay" id="modalGenerico">
    <div class="ditech-modal">
        <div class="ditech-modal-icon warning" id="modalGenIco"><i class="fa-solid fa-gear"></i></div>
        <div class="ditech-modal-titulo" id="modalGenTitulo"></div>
        <div class="ditech-modal-sub" id="modalGenSub"></div>
        <div class="ditech-modal-btns">
            <button class="btn-cancelar" onclick="fecharModal('modalGenerico')"><i class="fa-solid fa-xmark"></i> Cancelar</button>
            <button class="btn-confirmar-primary" id="modalGenConfirmar"><i class="fa-solid fa-check"></i> Confirmar</button>
        </div>
    </div>
</div>

<script>
function abrirModal(id) {
    document.getElementById(id).style.display = 'flex';
}
function fecharModal(id) {
    document.getElementById(id).style.display = 'none';
}
// Fechar ao clicar no overlay
document.querySelectorAll('.ditech-modal-overlay').forEach(function(el) {
    el.addEventListener('click', function(e) {
        if (e.target === el) fecharModal(el.id);
    });
});
// Fechar com ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        document.querySelectorAll('.ditech-modal-overlay').forEach(function(el) {
            el.style.display = 'none';
        });
    }
});
// Modal genérico para ações como recalcular_estoque, gerar_financeiro_os
function abrirModalGenerico(formId, titulo, msg) {
    document.getElementById('modalGenTitulo').textContent = titulo;
    document.getElementById('modalGenSub').textContent    = msg;
    var btn = document.getElementById('modalGenConfirmar');
    btn.onclick = function() {
        fecharModal('modalGenerico');
        document.getElementById(formId).submit();
    };
    abrirModal('modalGenerico');
}
</script>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>