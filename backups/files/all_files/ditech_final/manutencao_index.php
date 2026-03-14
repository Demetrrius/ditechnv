<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('configuracoes', 'editar'); // apenas admins
$paginaAtual  = 'manutencao';
$tituloPagina = 'Manutenção do Sistema';
$db = getDB();

$mensagem = '';
$tipoMsg  = '';
$aba      = input('aba', 'GET', 'status');

// ── Ações POST ────────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validarCSRF($_POST['csrf_token'] ?? '')) {
        $mensagem = 'Token de segurança inválido.';
        $tipoMsg  = 'erro';
    } else {
        $acao = input('acao', 'POST', '');

        if ($acao === 'limpar_logs') {
            $dias = max(1, (int)input('dias_log', 'POST', 30));
            $db->prepare("DELETE FROM logs_sistema WHERE criado_em < DATE_SUB(NOW(), INTERVAL ? DAY)")->execute([$dias]);
            $apagados = $db->query("SELECT ROW_COUNT()")->fetchColumn();
            $mensagem = "Logs com mais de $dias dias removidos com sucesso.";
            $tipoMsg  = 'sucesso';
        }

        if ($acao === 'limpar_notificacoes') {
            $db->exec("DELETE FROM notificacoes WHERE lida=1");
            $mensagem = 'Notificações lidas removidas.';
            $tipoMsg  = 'sucesso';
        }

        if ($acao === 'backup') {
            // Gera dump SQL básico via mysqldump se disponível
            $cfg  = require dirname(__DIR__) . '/config/database.php';
            $host = $cfg['host'] ?? 'localhost';
            $user = $cfg['usuario'] ?? 'root';
            $pass = $cfg['senha']  ?? '';
            $dbNm = $cfg['banco']  ?? 'ditech';
            $file = sys_get_temp_dir() . '/ditech_backup_' . date('Ymd_His') . '.sql';
            $cmd  = "mysqldump --host=" . escapeshellarg($host)
                  . " --user=" . escapeshellarg($user)
                  . " --password=" . escapeshellarg($pass)
                  . " " . escapeshellarg($dbNm)
                  . " > " . escapeshellarg($file) . " 2>&1";
            exec($cmd, $out, $ret);
            if ($ret === 0 && file_exists($file)) {
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename="' . basename($file) . '"');
                header('Content-Length: ' . filesize($file));
                readfile($file);
                unlink($file);
                exit;
            } else {
                $mensagem = 'Erro ao gerar backup. Verifique se mysqldump está instalado e as credenciais estão corretas.';
                $tipoMsg  = 'erro';
            }
        }

        if ($acao === 'recalcular_estoque') {
            // Recalcula estoque com base nas movimentações (auditoria)
            $db->beginTransaction();
            try {
                $prods = $db->query("SELECT id FROM produtos")->fetchAll(PDO::FETCH_COLUMN);
                foreach ($prods as $pid) {
                    $mov = $db->prepare("SELECT COALESCE(SUM(CASE WHEN tipo IN ('entrada','compra','ajuste_positivo') THEN quantidade WHEN tipo IN ('saida','ajuste_negativo') THEN -quantidade ELSE 0 END),0) FROM movimentacoes_estoque WHERE produto_id=?");
                    $mov->execute([$pid]);
                    $saldo = (float)$mov->fetchColumn();
                    $db->prepare("UPDATE produtos SET estoque_atual=? WHERE id=?")->execute([max(0,$saldo), $pid]);
                }
                $db->commit();
                $mensagem = 'Estoque recalculado com sucesso (' . count($prods) . ' produtos processados).';
                $tipoMsg  = 'sucesso';
            } catch (Exception $e) {
                $db->rollBack();
                $mensagem = 'Erro: ' . $e->getMessage();
                $tipoMsg  = 'erro';
            }
        }

        if ($acao === 'gerar_financeiro_os') {
            // Gera contas a receber para OS finalizadas sem lançamento
            $os = $db->query("SELECT o.id, o.numero, o.valor_total, o.cliente_id, o.data_finalizacao FROM ordens_servico o WHERE o.status IN ('finalizada','entregue') AND o.valor_total>0 AND NOT EXISTS (SELECT 1 FROM contas_receber cr WHERE cr.descricao LIKE CONCAT('%',o.numero,'%') AND cr.os_id=o.id)")->fetchAll();
            $gerados = 0;
            foreach ($os as $o) {
                $db->prepare("INSERT INTO contas_receber (os_id,cliente_id,descricao,valor,data_vencimento,status,usuario_id) VALUES (?,?,?,?,?,'aberta',?)")
                   ->execute([$o['id'], $o['cliente_id'], 'OS ' . $o['numero'], $o['valor_total'], $o['data_finalizacao'] ?: date('Y-m-d'), $auth->getId()]);
                $gerados++;
            }
            $mensagem = $gerados > 0 ? "$gerados lançamentos financeiros gerados." : 'Nenhuma OS sem lançamento encontrada.';
            $tipoMsg  = 'sucesso';
        }
    }
}

// ── Métricas do sistema ───────────────────────────────────────────────────────
$totalClientes  = (int)$db->query("SELECT COUNT(*) FROM clientes WHERE ativo=1")->fetchColumn();
$totalOS        = (int)$db->query("SELECT COUNT(*) FROM ordens_servico")->fetchColumn();
$totalUsuarios  = (int)$db->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
$totalLogs      = (int)$db->query("SELECT COUNT(*) FROM logs_sistema")->fetchColumn();
$logsHoje       = (int)$db->query("SELECT COUNT(*) FROM logs_sistema WHERE DATE(criado_em)=CURDATE()")->fetchColumn();
$osAberta       = (int)$db->query("SELECT COUNT(*) FROM ordens_servico WHERE status IN ('aberta','em_andamento')")->fetchColumn();
$estoqueCritico = (int)$db->query("SELECT COUNT(*) FROM produtos WHERE estoque_atual<=estoque_minimo AND estoque_minimo>0 AND ativo=1")->fetchColumn();
$contasVencidas = (int)$db->query("SELECT COUNT(*) FROM contas_receber WHERE status IN ('aberta','parcial') AND data_vencimento<CURDATE()")->fetchColumn();

// Últimos logs
$ultimosLogs = $db->query("SELECT l.*, u.nome AS usuario_nome FROM logs_sistema l LEFT JOIN usuarios u ON u.id=l.usuario_id ORDER BY l.criado_em DESC LIMIT 50")->fetchAll();

// Usuários online (último acesso há menos de 30 min)
$onlineUsuarios = $db->query("SELECT nome, ultimo_acesso FROM usuarios WHERE ultimo_acesso >= DATE_SUB(NOW(), INTERVAL 30 MINUTE) ORDER BY ultimo_acesso DESC")->fetchAll();

require_once dirname(__DIR__) . '/includes/header.php';
?>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
    <div class="page-header">
        <div>
            <div class="page-title"><i class="fa-solid fa-screwdriver-wrench" style="color:var(--primary);font-size:20px"></i> Manutenção do Sistema</div>
            <div class="page-subtitle">Monitoramento, limpeza, backup e ferramentas administrativas</div>
        </div>
    </div>
</div>

<?php if ($mensagem): ?>
<div style="background:<?= $tipoMsg === 'sucesso' ? 'rgba(16,185,129,.1)' : '#FEF2F2' ?>;border:1px solid <?= $tipoMsg === 'sucesso' ? 'rgba(16,185,129,.3)' : '#FECACA' ?>;border-radius:12px;padding:14px 18px;margin-bottom:20px;color:<?= $tipoMsg === 'sucesso' ? 'var(--success)' : '#DC2626' ?>;font-size:13px;font-weight:600">
    <i class="fa-solid <?= $tipoMsg === 'sucesso' ? 'fa-circle-check' : 'fa-circle-xmark' ?>"></i> <?= h($mensagem) ?>
</div>
<?php endif; ?>

<!-- KPIs do sistema -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:24px">
    <?php foreach ([
        ['Clientes Ativos',    $totalClientes,   'fa-users',               'var(--primary)', 'rgba(0,102,255,.1)'],
        ['Total de OS',        $totalOS,         'fa-clipboard-list',      'var(--info)',     'rgba(6,182,212,.1)'],
        ['OS em Aberto',       $osAberta,        'fa-circle-exclamation',  $osAberta>0?'var(--warning)':'var(--success)', $osAberta>0?'rgba(245,158,11,.1)':'rgba(16,185,129,.1)'],
        ['Estoque Crítico',    $estoqueCritico,  'fa-triangle-exclamation',$estoqueCritico>0?'var(--danger)':'var(--success)', $estoqueCritico>0?'rgba(239,68,68,.1)':'rgba(16,185,129,.1)'],
    ] as [$lbl, $val, $ico, $cor, $bg]): ?>
    <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-sm);padding:16px 18px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
            <span style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted)"><?= $lbl ?></span>
            <div style="width:32px;height:32px;border-radius:9px;background:<?= $bg ?>;display:flex;align-items:center;justify-content:center">
                <i class="fa-solid <?= $ico ?>" style="color:<?= $cor ?>;font-size:13px"></i>
            </div>
        </div>
        <div style="font-size:28px;font-weight:800;color:var(--text-main)"><?= $val ?></div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Navegação por abas -->
<div style="display:flex;gap:4px;margin-bottom:20px;background:var(--card-bg);border:1px solid var(--border);border-radius:14px;padding:6px;width:fit-content;flex-wrap:wrap">
    <?php foreach ([
        'status'    => ['fa-heart-pulse',   'Status'],
        'logs'      => ['fa-list-ul',       'Logs do Sistema'],
        'limpeza'   => ['fa-broom',         'Limpeza'],
        'backup'    => ['fa-database',      'Backup'],
        'ferramentas'=> ['fa-wrench',       'Ferramentas'],
    ] as $id => [$ico, $lbl]): ?>
    <a href="?aba=<?= $id ?>" style="display:flex;align-items:center;gap:7px;padding:8px 16px;border-radius:10px;font-size:12px;font-weight:700;text-decoration:none;background:<?= $aba === $id ? 'var(--primary)' : 'transparent' ?>;color:<?= $aba === $id ? 'white' : 'var(--text-muted)' ?>;transition:all .2s;white-space:nowrap">
        <i class="fa-solid <?= $ico ?>"></i> <?= $lbl ?>
    </a>
    <?php endforeach; ?>
</div>

<!-- ═══════════════ ABA STATUS ═══════════════ -->
<?php if ($aba === 'status'): ?>
<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px">

<div style="display:flex;flex-direction:column;gap:16px">
<!-- Saúde do sistema -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-heart-pulse" style="color:var(--success)"></i> Saúde do Sistema
    </div>
    <div style="padding:18px 22px;display:flex;flex-direction:column;gap:12px">
    <?php
    $checks = [
        ['Banco de dados'    , true,                       'Conectado e operacional'],
        ['Diretório uploads' , is_writable('/tmp'),        'Permissão de escrita'],
        ['Sessão PHP'        , session_status()===PHP_SESSION_ACTIVE, 'Sessão ativa'],
        ['Versão PHP'        , version_compare(PHP_VERSION,'8.0','>='), 'PHP ' . PHP_VERSION],
        ['Contas vencidas'   , $contasVencidas === 0,      $contasVencidas > 0 ? "$contasVencidas vencida(s)" : 'Nenhuma vencida'],
        ['Estoque crítico'   , $estoqueCritico === 0,      $estoqueCritico > 0 ? "$estoqueCritico produto(s) crítico(s)" : 'Estoque normal'],
    ];
    foreach ($checks as [$nome, $ok, $detalhe]):
    ?>
    <div style="display:flex;align-items:center;justify-content:space-between;padding:10px 14px;background:var(--body-bg);border-radius:10px;border:1px solid <?= $ok ? 'rgba(16,185,129,.2)' : 'rgba(239,68,68,.2)' ?>">
        <div style="display:flex;align-items:center;gap:10px">
            <div style="width:8px;height:8px;border-radius:50%;background:<?= $ok ? 'var(--success)' : 'var(--danger)' ?>"></div>
            <span style="font-size:13px;font-weight:600"><?= $nome ?></span>
        </div>
        <span style="font-size:11px;color:<?= $ok ? 'var(--success)' : 'var(--danger)' ?>;font-weight:600"><?= $detalhe ?></span>
    </div>
    <?php endforeach; ?>
    </div>
</div>

<!-- Informações do servidor -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-server" style="color:var(--primary)"></i> Ambiente do Servidor
    </div>
    <div style="padding:18px 22px;display:flex;flex-direction:column;gap:8px">
    <?php foreach ([
        ['PHP',              PHP_VERSION],
        ['Sistema',          PHP_OS_FAMILY],
        ['Servidor Web',     $_SERVER['SERVER_SOFTWARE'] ?? 'N/D'],
        ['Data/Hora servidor', date('d/m/Y H:i:s')],
        ['Memory limit',     ini_get('memory_limit')],
        ['Max upload',       ini_get('upload_max_filesize')],
        ['Logs no sistema',  number_format($totalLogs)],
        ['Logs hoje',        number_format($logsHoje)],
    ] as [$k, $v]): ?>
    <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border);font-size:13px">
        <span style="color:var(--text-muted)"><?= $k ?></span>
        <span style="font-weight:600;font-family:'JetBrains Mono',monospace;font-size:12px"><?= h($v) ?></span>
    </div>
    <?php endforeach; ?>
    </div>
</div>
</div>

<div style="display:flex;flex-direction:column;gap:16px">
<!-- Usuários online -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-circle" style="color:var(--success);font-size:10px"></i> Usuários Ativos (últimos 30 min)
    </div>
    <div style="padding:14px 22px">
    <?php if (empty($onlineUsuarios)): ?>
        <div style="text-align:center;color:var(--text-muted);padding:20px;font-size:13px">Nenhum usuário ativo no momento.</div>
    <?php else: foreach ($onlineUsuarios as $u): ?>
        <div style="display:flex;align-items:center;gap:12px;padding:9px 0;border-bottom:1px solid var(--border)">
            <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--success),var(--primary));display:flex;align-items:center;justify-content:center;color:white;font-size:12px;font-weight:800;flex-shrink:0"><?= strtoupper(substr($u['nome'],0,1)) ?></div>
            <div style="flex:1"><div style="font-size:13px;font-weight:600"><?= h($u['nome']) ?></div><div style="font-size:11px;color:var(--text-muted)"><?= date('H:i',strtotime($u['ultimo_acesso'])) ?></div></div>
            <div style="width:8px;height:8px;border-radius:50%;background:var(--success)"></div>
        </div>
    <?php endforeach; endif; ?>
    </div>
</div>

<!-- Alertas do sistema -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-bell" style="color:var(--warning)"></i> Alertas Pendentes
    </div>
    <div style="padding:14px 22px;display:flex;flex-direction:column;gap:10px">
    <?php if ($osAberta === 0 && $estoqueCritico === 0 && $contasVencidas === 0): ?>
        <div style="display:flex;align-items:center;gap:10px;padding:12px;background:rgba(16,185,129,.08);border-radius:10px;color:var(--success);font-size:13px;font-weight:600">
            <i class="fa-solid fa-circle-check"></i> Tudo certo! Sem alertas no momento.
        </div>
    <?php else: ?>
        <?php if ($osAberta > 0): ?>
        <a href="<?= BASE_URL ?>/os/index.php?status=aberta" style="display:flex;align-items:center;gap:12px;padding:12px;background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.2);border-radius:10px;text-decoration:none">
            <i class="fa-solid fa-circle-exclamation" style="color:var(--warning);font-size:16px"></i>
            <div><div style="font-size:13px;font-weight:600;color:var(--text-main)"><?= $osAberta ?> OS em aberto/andamento</div><div style="font-size:11px;color:var(--text-muted)">Clique para visualizar</div></div>
        </a>
        <?php endif; ?>
        <?php if ($estoqueCritico > 0): ?>
        <a href="<?= BASE_URL ?>/produtos/index.php?estoque=critico" style="display:flex;align-items:center;gap:12px;padding:12px;background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.2);border-radius:10px;text-decoration:none">
            <i class="fa-solid fa-triangle-exclamation" style="color:var(--danger);font-size:16px"></i>
            <div><div style="font-size:13px;font-weight:600;color:var(--text-main)"><?= $estoqueCritico ?> produto(s) com estoque crítico</div><div style="font-size:11px;color:var(--text-muted)">Clique para visualizar</div></div>
        </a>
        <?php endif; ?>
        <?php if ($contasVencidas > 0): ?>
        <a href="<?= BASE_URL ?>/financeiro/receber.php?status=vencida" style="display:flex;align-items:center;gap:12px;padding:12px;background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.2);border-radius:10px;text-decoration:none">
            <i class="fa-solid fa-calendar-xmark" style="color:var(--danger);font-size:16px"></i>
            <div><div style="font-size:13px;font-weight:600;color:var(--text-main)"><?= $contasVencidas ?> conta(s) a receber vencida(s)</div><div style="font-size:11px;color:var(--text-muted)">Clique para visualizar</div></div>
        </a>
        <?php endif; ?>
    <?php endif; ?>
    </div>
</div>
</div>

</div>

<!-- ═══════════════ ABA LOGS ═══════════════ -->
<?php elseif ($aba === 'logs'): ?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:14px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between">
        <span style="font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-list-ul" style="color:var(--primary)"></i> Últimos 50 eventos registrados</span>
        <span style="font-size:12px;color:var(--text-muted)"><?= number_format($totalLogs) ?> logs no total · <?= number_format($logsHoje) ?> hoje</span>
    </div>
    <div style="overflow-x:auto">
    <table style="width:100%;border-collapse:collapse;font-size:12px">
        <thead>
            <tr>
                <?php foreach (['Data/Hora', 'Usuário', 'Ação', 'Módulo', 'Descrição', 'IP'] as $th): ?>
                <th style="padding:9px 12px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border);white-space:nowrap"><?= $th ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($ultimosLogs)): ?>
        <tr><td colspan="6" style="padding:40px;text-align:center;color:var(--text-muted)">Nenhum log registrado.</td></tr>
        <?php else: foreach ($ultimosLogs as $log):
            $acaoCor = match(strtolower($log['acao'] ?? '')) {
                'login'    => 'var(--success)',
                'logout'   => 'var(--text-muted)',
                'criar'    => 'var(--primary)',
                'editar'   => 'var(--warning)',
                'excluir'  => 'var(--danger)',
                default    => 'var(--info)',
            };
        ?>
        <tr onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background=''">
            <td style="padding:8px 12px;border-bottom:1px solid var(--border);font-family:'JetBrains Mono',monospace;font-size:11px;white-space:nowrap;color:var(--text-muted)"><?= date('d/m/Y H:i:s', strtotime($log['criado_em'])) ?></td>
            <td style="padding:8px 12px;border-bottom:1px solid var(--border);font-weight:600"><?= h($log['usuario_nome'] ?? 'Sistema') ?></td>
            <td style="padding:8px 12px;border-bottom:1px solid var(--border)"><span style="font-size:10px;font-weight:700;padding:2px 8px;border-radius:20px;background:<?= $acaoCor ?>1a;color:<?= $acaoCor ?>"><?= h($log['acao'] ?? '—') ?></span></td>
            <td style="padding:8px 12px;border-bottom:1px solid var(--border);font-size:11px;color:var(--text-muted)"><?= h($log['modulo'] ?? '—') ?></td>
            <td style="padding:8px 12px;border-bottom:1px solid var(--border);max-width:300px"><div style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= h($log['descricao'] ?? '—') ?></div></td>
            <td style="padding:8px 12px;border-bottom:1px solid var(--border);font-family:'JetBrains Mono',monospace;font-size:11px;color:var(--text-muted)"><?= h($log['ip'] ?? '—') ?></td>
        </tr>
        <?php endforeach; endif; ?>
        </tbody>
    </table>
    </div>
</div>

<!-- ═══════════════ ABA LIMPEZA ═══════════════ -->
<?php elseif ($aba === 'limpeza'): ?>
<div style="display:flex;flex-direction:column;gap:16px">

<div style="background:rgba(245,158,11,.06);border:1px solid rgba(245,158,11,.25);border-radius:14px;padding:14px 20px;font-size:13px;color:var(--warning);font-weight:600">
    <i class="fa-solid fa-triangle-exclamation"></i>&nbsp; Atenção: as ações de limpeza são irreversíveis. Faça um backup antes de prosseguir.
</div>

<!-- Limpar logs -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-file-slash" style="color:var(--warning)"></i> Limpar Logs do Sistema
    </div>
    <div style="padding:22px;display:flex;align-items:center;gap:20px;flex-wrap:wrap">
        <div style="flex:1;min-width:200px">
            <div style="font-size:13px;font-weight:600;margin-bottom:4px">Remover logs antigos</div>
            <div style="font-size:12px;color:var(--text-muted)">Atualmente há <?= number_format($totalLogs) ?> registros de log. Remover logs reduz o tamanho do banco de dados.</div>
        </div>
        <form method="POST" style="display:flex;align-items:center;gap:10px" onsubmit="return confirm('Confirmar limpeza de logs?')">
            <?= csrfField() ?>
            <input type="hidden" name="acao" value="limpar_logs">
            <select name="dias_log" class="form-control" style="width:160px">
                <?php foreach ([7=>'> 7 dias',30=>'> 30 dias',60=>'> 60 dias',90=>'> 90 dias',180=>'> 6 meses',365=>'> 1 ano'] as $v=>$l): ?>
                <option value="<?= $v ?>"><?= $l ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-outline" style="border-color:var(--warning);color:var(--warning);white-space:nowrap"><i class="fa-solid fa-trash"></i> Limpar</button>
        </form>
    </div>
</div>

<!-- Limpar notificações -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-bell-slash" style="color:var(--text-muted)"></i> Limpar Notificações Lidas
    </div>
    <div style="padding:22px;display:flex;align-items:center;gap:20px;flex-wrap:wrap">
        <div style="flex:1"><div style="font-size:13px;font-weight:600;margin-bottom:4px">Remover notificações já lidas</div><div style="font-size:12px;color:var(--text-muted)">Remove todas as notificações que já foram marcadas como lidas do banco de dados.</div></div>
        <form method="POST" onsubmit="return confirm('Remover notificações lidas?')">
            <?= csrfField() ?>
            <input type="hidden" name="acao" value="limpar_notificacoes">
            <button type="submit" class="btn btn-outline" style="border-color:var(--text-muted);color:var(--text-muted);white-space:nowrap"><i class="fa-solid fa-broom"></i> Limpar</button>
        </form>
    </div>
</div>

</div>

<!-- ═══════════════ ABA BACKUP ═══════════════ -->
<?php elseif ($aba === 'backup'): ?>
<div style="display:flex;flex-direction:column;gap:16px">

<div style="background:rgba(0,102,255,.06);border:1px solid rgba(0,102,255,.2);border-radius:14px;padding:14px 20px;font-size:13px;color:var(--primary);font-weight:600">
    <i class="fa-solid fa-circle-info"></i>&nbsp; Recomendamos fazer backup semanalmente. O arquivo gerado é um dump SQL completo do banco de dados.
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-database" style="color:var(--primary)"></i> Backup do Banco de Dados
    </div>
    <div style="padding:30px 22px;display:flex;flex-direction:column;align-items:center;gap:20px;text-align:center">
        <div style="width:72px;height:72px;border-radius:20px;background:rgba(0,102,255,.1);display:flex;align-items:center;justify-content:center">
            <i class="fa-solid fa-database" style="color:var(--primary);font-size:28px"></i>
        </div>
        <div>
            <div style="font-size:16px;font-weight:700;color:var(--text-main);margin-bottom:6px">Gerar Backup Completo</div>
            <div style="font-size:13px;color:var(--text-muted);max-width:400px">Exporta todo o banco de dados DiTech em formato SQL. O arquivo será baixado automaticamente pelo navegador.</div>
        </div>
        <form method="POST" style="display:flex;flex-direction:column;align-items:center;gap:12px">
            <?= csrfField() ?>
            <input type="hidden" name="acao" value="backup">
            <button type="submit" class="btn btn-primary" style="padding:14px 32px;font-size:15px">
                <i class="fa-solid fa-download"></i> Baixar Backup SQL
            </button>
            <span style="font-size:11px;color:var(--text-muted)">Gerado em: <?= date('d/m/Y H:i') ?></span>
        </form>
    </div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-circle-info" style="color:var(--info)"></i> Instruções de Restauração
    </div>
    <div style="padding:22px">
        <div style="font-size:13px;color:var(--text-muted);line-height:1.8">
            <strong style="color:var(--text-main)">Para restaurar o backup:</strong><br>
            1. Acesse seu servidor de banco de dados (phpMyAdmin ou linha de comando)<br>
            2. Selecione o banco de dados <code style="background:var(--body-bg);padding:2px 6px;border-radius:4px;font-size:12px">ditech</code><br>
            3. Importe o arquivo <code style="background:var(--body-bg);padding:2px 6px;border-radius:4px;font-size:12px">.sql</code> baixado<br>
            4. Via terminal: <code style="background:var(--body-bg);padding:2px 6px;border-radius:4px;font-size:12px">mysql -u usuario -p ditech &lt; backup.sql</code>
        </div>
    </div>
</div>
</div>

<!-- ═══════════════ ABA FERRAMENTAS ═══════════════ -->
<?php elseif ($aba === 'ferramentas'): ?>
<div style="display:flex;flex-direction:column;gap:16px">

<?php foreach ([
    [
        'Recalcular Estoque',
        'fa-boxes-stacked',
        'var(--warning)',
        'rgba(245,158,11,.1)',
        'Recalcula o estoque atual de todos os produtos com base nas movimentações registradas. Útil para corrigir inconsistências.',
        'recalcular_estoque',
        'Recalcular Estoque',
        'Confirmar recálculo de estoque? Esta operação pode demorar.',
    ],
    [
        'Gerar Lançamentos Financeiros (OS)',
        'fa-file-invoice-dollar',
        'var(--primary)',
        'rgba(0,102,255,.1)',
        'Verifica todas as OS finalizadas sem conta a receber correspondente e gera os lançamentos automaticamente.',
        'gerar_financeiro_os',
        'Gerar Lançamentos',
        'Gerar contas a receber para OS sem lançamento?',
    ],
] as [$titulo, $ico, $cor, $bg, $desc, $acao, $btnTxt, $confirm]): ?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:14px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid <?= $ico ?>" style="color:<?= $cor ?>"></i> <?= $titulo ?>
    </div>
    <div style="padding:22px;display:flex;align-items:center;gap:20px;flex-wrap:wrap">
        <div style="width:48px;height:48px;border-radius:14px;background:<?= $bg ?>;display:flex;align-items:center;justify-content:center;flex-shrink:0">
            <i class="fa-solid <?= $ico ?>" style="color:<?= $cor ?>;font-size:20px"></i>
        </div>
        <div style="flex:1;min-width:200px">
            <div style="font-size:13px;color:var(--text-muted)"><?= $desc ?></div>
        </div>
        <form method="POST" onsubmit="return confirm('<?= addslashes($confirm) ?>')">
            <?= csrfField() ?>
            <input type="hidden" name="acao" value="<?= $acao ?>">
            <button type="submit" class="btn btn-outline" style="border-color:<?= $cor ?>;color:<?= $cor ?>;white-space:nowrap">
                <i class="fa-solid <?= $ico ?>"></i> <?= $btnTxt ?>
            </button>
        </form>
    </div>
</div>
<?php endforeach; ?>

<!-- Info sobre o sistema -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)">
        <i class="fa-solid fa-circle-info" style="color:var(--info)"></i> Sobre o DiTech
    </div>
    <div style="padding:22px;display:grid;grid-template-columns:repeat(3,1fr);gap:14px">
        <?php foreach ([
            ['Sistema',  'DiTech ERP'],
            ['Versão',   '1.0.0'],
            ['Build',    date('Y.m')],
            ['PHP',      PHP_VERSION],
            ['Banco',    'MariaDB/MySQL'],
            ['Licença',  'Proprietária'],
        ] as [$k, $v]): ?>
        <div style="background:var(--body-bg);border-radius:10px;padding:12px;text-align:center">
            <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:4px"><?= $k ?></div>
            <div style="font-size:13px;font-weight:700;color:var(--text-main)"><?= h($v) ?></div>
        </div>
        <?php endforeach; ?>
    </div>
</div>

</div>
<?php endif; ?>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
