<?php
/**
 * ============================================================
 *  DiTech — Clientes: Listagem
 *  Arquivo: clientes/index.php
 * ============================================================
 */
require_once dirname(__DIR__) . '/middleware/session.php';

$auth->exigirPermissao('clientes', 'visualizar');

$paginaAtual  = 'clientes';
$tituloPagina = 'Clientes';
$db           = getDB();

// ── Filtros ───────────────────────────────────────────────────
$busca  = input('busca', 'GET', '');
$tipo   = input('tipo',  'GET', '');
$status = input('status','GET', 'ativo');
$pagina = max(1, (int)input('pagina', 'GET', 1));
$porPagina = 15;
$offset    = ($pagina - 1) * $porPagina;

// ── Query base ────────────────────────────────────────────────
$where  = ['1=1'];
$params = [];

if ($busca !== '') {
    $where[]  = "(c.nome LIKE :busca OR c.razao_social LIKE :busca OR c.cpf LIKE :busca OR c.cnpj LIKE :busca OR c.email LIKE :busca OR c.celular LIKE :busca)";
    $params[':busca'] = "%{$busca}%";
}
if ($tipo !== '') {
    $where[]  = "c.tipo = :tipo";
    $params[':tipo'] = $tipo;
}
if ($status === 'ativo')   { $where[] = "c.ativo = 1"; }
if ($status === 'inativo') { $where[] = "c.ativo = 0"; }

$sql = "SELECT c.id, c.tipo, c.ativo, c.celular, c.email, c.cidade, c.estado, c.criado_em,
               COALESCE(c.nome, c.razao_social) AS nome_exibicao,
               COALESCE(c.cpf, c.cnpj) AS documento,
               (SELECT COUNT(*) FROM ordens_servico os WHERE os.cliente_id = c.id) AS total_os
        FROM   clientes c
        WHERE  " . implode(' AND ', $where) . "
        ORDER  BY c.criado_em DESC
        LIMIT  :limit OFFSET :offset";

$stmtCount = $db->prepare("SELECT COUNT(*) FROM clientes c WHERE " . implode(' AND ', $where));
$stmtCount->execute($params);
$totalRegistros = (int) $stmtCount->fetchColumn();
$totalPaginas   = ceil($totalRegistros / $porPagina);

$stmt = $db->prepare($sql);
foreach ($params as $k => $v) $stmt->bindValue($k, $v);
$stmt->bindValue(':limit',  $porPagina, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset,    PDO::PARAM_INT);
$stmt->execute();
$clientes = $stmt->fetchAll();

// Totais rápidos
$totais = $db->query("SELECT
    COUNT(*) AS total,
    SUM(tipo='PF') AS pf,
    SUM(tipo='PJ') AS pj,
    SUM(ativo=1)   AS ativos
FROM clientes")->fetch();

require_once dirname(__DIR__) . '/includes/header.php';
?>





<!-- ════════ PAGE HEADER ════════ -->
<div
    style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
    <div class="page-header">
        <div>
            <div class="page-title">Clientes</div>
            <div class="page-subtitle">Gerencie clientes Pessoa Física e Jurídica</div>
        </div>
        <div class="page-actions">
            <?php if (pode('clientes','criar')): ?>
            <a href="<?= BASE_URL ?>/clientes/novo.php" class="btn btn-primary">
                <i class="fa-solid fa-user-plus"></i> Novo Cliente
            </a>
            <?php endif; ?>
        </div>
    </div>
</div>



<!-- ════════ CARDS RESUMO ════════ -->
<div style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-bottom:24px">
    <?php
    $resumos = [
        ['Total',    $totais['total'],  'fa-users',           'var(--primary)', 'rgba(0,102,255,.1)'],
        ['Ativos',   $totais['ativos'], 'fa-circle-check',    'var(--success)', 'rgba(16,185,129,.1)'],
        ['Pessoa Física', $totais['pf'],'fa-user',            'var(--info)',    'rgba(6,182,212,.1)'],
        ['Pessoa Jurídica',$totais['pj'],'fa-building',       'var(--warning)', 'rgba(245,158,11,.1)'],
    ];
    foreach ($resumos as [$lbl, $val, $ico, $cor, $bg]): ?>
    <div
        style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-sm);padding:18px 20px">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px">
            <span
                style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted)"><?= $lbl ?></span>
            <div
                style="width:36px;height:36px;border-radius:10px;background:<?= $bg ?>;display:flex;align-items:center;justify-content:center">
                <i class="fa-solid <?= $ico ?>" style="color:<?= $cor ?>;font-size:15px"></i>
            </div>
        </div>
        <div style="font-size:28px;font-weight:800;color:var(--text-main);letter-spacing:-1px"><?= $val ?></div>
    </div>
    <?php endforeach; ?>
</div>

<!-- ════════ CARD PRINCIPAL (com bordas arredondadas) ════════ -->
<div
    style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">

    <!-- Toolbar de filtros -->
    <div
        style="padding:18px 22px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:12px;flex-wrap:wrap">

        <!-- Busca -->
        <div style="display:flex;align-items:center;gap:8px;background:var(--body-bg);border:1.5px solid var(--border);border-radius:10px;padding:8px 14px;flex:1;min-width:200px;transition:all .25s"
            onfocusin="this.style.borderColor='var(--primary)'" onfocusout="this.style.borderColor='var(--border)'">
            <i class="fa-solid fa-magnifying-glass" style="color:var(--text-muted);font-size:13px"></i>
            <input type="text" id="campoBusca" value="<?= h($busca) ?>"
                placeholder="Buscar por nome, CPF, CNPJ, e-mail..."
                style="border:none;background:none;outline:none;font-family:'Sora',sans-serif;font-size:13px;color:var(--text-main);width:100%">
        </div>

        <!-- Filtro tipo -->
        <select id="filtroTipo"
            style="padding:9px 14px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:13px;color:var(--text-main);cursor:pointer;outline:none">
            <option value="" <?= $tipo===''   ? 'selected':'' ?>>Todos os tipos</option>
            <option value="PF" <?= $tipo==='PF' ? 'selected':'' ?>>Pessoa Física</option>
            <option value="PJ" <?= $tipo==='PJ' ? 'selected':'' ?>>Pessoa Jurídica</option>
        </select>

        <!-- Filtro status -->
        <select id="filtroStatus"
            style="padding:9px 14px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:13px;color:var(--text-main);cursor:pointer;outline:none">
            <option value="ativo" <?= $status==='ativo'  ?'selected':''?>>Ativos</option>
            <option value="inativo" <?= $status==='inativo'?'selected':''?>>Inativos</option>
            <option value="" <?= $status===''       ?'selected':''?>>Todos</option>
        </select>

        <span style="font-size:12px;color:var(--text-muted);white-space:nowrap">
            <?= $totalRegistros ?> registro<?= $totalRegistros !== 1 ? 's' : '' ?>
        </span>
    </div>

    <!-- Tabela -->
    <div style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse;font-size:13px">
            <thead>
                <tr>
                    <th
                        style="padding:11px 20px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border);white-space:nowrap">
                        #</th>
                    <th
                        style="padding:11px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border)">
                        Nome / Razão Social</th>
                    <th
                        style="padding:11px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border)">
                        Tipo</th>
                    <th
                        style="padding:11px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border)">
                        Documento</th>
                    <th
                        style="padding:11px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border)">
                        Contato</th>
                    <th
                        style="padding:11px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border)">
                        Cidade</th>
                    <th
                        style="padding:11px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border)">
                        OS</th>
                    <th
                        style="padding:11px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border)">
                        Status</th>
                    <th
                        style="padding:11px 16px;text-align:center;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border)">
                        Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($clientes)): ?>
                <tr>
                    <td colspan="9" style="padding:50px 20px;text-align:center;color:var(--text-muted)">
                        <i class="fa-solid fa-users"
                            style="font-size:36px;display:block;margin-bottom:12px;opacity:.3"></i>
                        Nenhum cliente encontrado.
                        <?php if ($busca || $tipo): ?>
                        <a href="<?= BASE_URL ?>/clientes/index.php"
                            style="color:var(--primary);font-weight:600;display:block;margin-top:8px">Limpar filtros</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php else: ?>
                <?php foreach ($clientes as $c): ?>
                <tr style="transition:background .15s;cursor:pointer"
                    onmouseover="this.style.background='var(--body-bg)'" onmouseout="this.style.background=''"
                    onclick="window.location='<?= BASE_URL ?>/clientes/ver.php?id=<?= $c['id'] ?>'">
                    <td
                        style="padding:13px 20px;border-bottom:1px solid var(--border);color:var(--text-muted);font-size:12px;font-family:'JetBrains Mono',monospace">
                        <?= $c['id'] ?></td>
                    <td style="padding:13px 16px;border-bottom:1px solid var(--border)">
                        <div style="font-weight:600;color:var(--text-main)"><?= h($c['nome_exibicao']) ?></div>
                        <?php if ($c['email']): ?>
                        <div style="font-size:11px;color:var(--text-muted);margin-top:2px"><?= h($c['email']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td style="padding:13px 16px;border-bottom:1px solid var(--border)">
                        <span
                            style="font-size:11px;font-weight:600;padding:3px 10px;border-radius:20px;<?= $c['tipo']==='PF' ? 'background:rgba(6,182,212,.12);color:var(--info)' : 'background:rgba(245,158,11,.12);color:var(--warning)' ?>">
                            <?= $c['tipo'] === 'PF' ? 'Pessoa Física' : 'Pessoa Jurídica' ?>
                        </span>
                    </td>
                    <td
                        style="padding:13px 16px;border-bottom:1px solid var(--border);font-family:'JetBrains Mono',monospace;font-size:12px;color:var(--text-muted)">
                        <?= h($c['documento'] ?: '—') ?></td>
                    <td
                        style="padding:13px 16px;border-bottom:1px solid var(--border);font-size:12px;color:var(--text-muted)">
                        <?= h($c['celular'] ?: '—') ?></td>
                    <td
                        style="padding:13px 16px;border-bottom:1px solid var(--border);font-size:12px;color:var(--text-muted)">
                        <?= h($c['cidade'] ? $c['cidade'].'/'.$c['estado'] : '—') ?></td>
                    <td style="padding:13px 16px;border-bottom:1px solid var(--border)">
                        <span
                            style="font-size:12px;font-weight:700;color:var(--primary);background:rgba(0,102,255,.08);padding:2px 9px;border-radius:20px"><?= $c['total_os'] ?></span>
                    </td>
                    <td style="padding:13px 16px;border-bottom:1px solid var(--border)">
                        <span
                            style="font-size:11px;font-weight:600;padding:3px 10px;border-radius:20px;<?= $c['ativo'] ? 'background:rgba(16,185,129,.12);color:var(--success)' : 'background:rgba(239,68,68,.12);color:var(--danger)' ?>">
                            <?= $c['ativo'] ? 'Ativo' : 'Inativo' ?>
                        </span>
                    </td>
                    <td style="padding:13px 16px;border-bottom:1px solid var(--border);text-align:center"
                        onclick="event.stopPropagation()">
                        <div style="display:flex;gap:6px;justify-content:center">
                            <a href="<?= BASE_URL ?>/clientes/ver.php?id=<?= $c['id'] ?>" title="Visualizar"
                                style="width:30px;height:30px;border-radius:8px;border:1px solid var(--border);background:var(--body-bg);display:flex;align-items:center;justify-content:center;color:var(--text-muted);transition:all .2s"
                                onmouseover="this.style.borderColor='var(--primary)';this.style.color='var(--primary)'"
                                onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'">
                                <i class="fa-solid fa-eye" style="font-size:12px"></i>
                            </a>
                            <?php if (pode('clientes','editar')): ?>
                            <a href="<?= BASE_URL ?>/clientes/editar.php?id=<?= $c['id'] ?>" title="Editar"
                                style="width:30px;height:30px;border-radius:8px;border:1px solid var(--border);background:var(--body-bg);display:flex;align-items:center;justify-content:center;color:var(--text-muted);transition:all .2s"
                                onmouseover="this.style.borderColor='var(--warning)';this.style.color='var(--warning)'"
                                onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'">
                                <i class="fa-solid fa-pen" style="font-size:12px"></i>
                            </a>
                            <?php endif; ?>
                            <?php if (pode('clientes','excluir')): ?>
                            <button
                                onclick="confirmarExclusao(<?= $c['id'] ?>, '<?= h(addslashes($c['nome_exibicao'])) ?>')"
                                title="Excluir"
                                style="width:30px;height:30px;border-radius:8px;border:1px solid var(--border);background:var(--body-bg);cursor:pointer;display:flex;align-items:center;justify-content:center;color:var(--text-muted);transition:all .2s"
                                onmouseover="this.style.borderColor='var(--danger)';this.style.color='var(--danger)'"
                                onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'">
                                <i class="fa-solid fa-trash" style="font-size:12px"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Paginação -->
    <?php if ($totalPaginas > 1): ?>
    <div
        style="padding:16px 22px;border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between">
        <span style="font-size:12px;color:var(--text-muted)">
            Página <?= $pagina ?> de <?= $totalPaginas ?> · <?= $totalRegistros ?> registros
        </span>
        <div style="display:flex;gap:4px">
            <?php if ($pagina > 1): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina-1])) ?>"
                style="width:32px;height:32px;border-radius:8px;border:1px solid var(--border);background:var(--card-bg);display:flex;align-items:center;justify-content:center;font-size:12px;color:var(--text-muted);transition:all .2s"
                onmouseover="this.style.borderColor='var(--primary)';this.style.color='var(--primary)'"
                onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'">
                <i class="fa-solid fa-chevron-left"></i>
            </a>
            <?php endif; ?>
            <?php for ($p = max(1, $pagina-2); $p <= min($totalPaginas, $pagina+2); $p++): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['pagina' => $p])) ?>"
                style="width:32px;height:32px;border-radius:8px;border:1px solid <?= $p===$pagina?'var(--primary)':'var(--border)'?>;background:<?= $p===$pagina?'var(--primary)':'var(--card-bg)'?>;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:600;color:<?= $p===$pagina?'white':'var(--text-muted)'?>">
                <?= $p ?>
            </a>
            <?php endfor; ?>
            <?php if ($pagina < $totalPaginas): ?>
            <a href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina+1])) ?>"
                style="width:32px;height:32px;border-radius:8px;border:1px solid var(--border);background:var(--card-bg);display:flex;align-items:center;justify-content:center;font-size:12px;color:var(--text-muted);transition:all .2s"
                onmouseover="this.style.borderColor='var(--primary)';this.style.color='var(--primary)'"
                onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'">
                <i class="fa-solid fa-chevron-right"></i>
            </a>
            <?php endif; ?>
        </div>
    </div>
    <?php endif; ?>

</div><!-- /card principal -->

<?php
$scriptsExtras = '
<script>
// Filtros com debounce
let debounce;
document.getElementById("campoBusca").addEventListener("input", function() {
    clearTimeout(debounce);
    debounce = setTimeout(aplicarFiltros, 400);
});
document.getElementById("filtroTipo").addEventListener("change", aplicarFiltros);
document.getElementById("filtroStatus").addEventListener("change", aplicarFiltros);

function aplicarFiltros() {
    const params = new URLSearchParams();
    const b = document.getElementById("campoBusca").value.trim();
    const t = document.getElementById("filtroTipo").value;
    const s = document.getElementById("filtroStatus").value;
    if (b) params.set("busca", b);
    if (t) params.set("tipo", t);
    if (s) params.set("status", s);
    window.location.href = "?" + params.toString();
}

function confirmarExclusao(id, nome) {
    if (confirm("Deseja realmente excluir o cliente \"" + nome + "\"?\nEsta ação não poderá ser desfeita.")) {
        window.location.href = "' . BASE_URL . '/clientes/excluir.php?id=" + id + "&token=' . h($auth->getTokenCSRF()) . '";
    }
}
</script>';
require_once dirname(__DIR__) . '/includes/footer.php';
?>