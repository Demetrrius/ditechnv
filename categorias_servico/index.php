<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('categorias_servico', 'visualizar');
$paginaAtual  = 'categorias_servico';
$tituloPagina = 'Categorias de Serviço';
$db = getDB();

$busca  = input('busca', 'GET', '');
$pagina = max(1, (int)input('pagina', 'GET', 1));
$porPag = 15;
$offset = ($pagina - 1) * $porPag;

$where  = ['1=1'];
$params = [];
if ($busca) {
    $where[]    = "(cs.nome LIKE :b OR cs.descricao LIKE :b)";
    $params[':b'] = "%$busca%";
}

$sqlBase = "FROM categorias_servico cs WHERE " . implode(' AND ', $where);

$stmtC = $db->prepare("SELECT COUNT(*) $sqlBase");
$stmtC->execute($params);
$totalReg  = (int)$stmtC->fetchColumn();
$totalPags = (int)ceil($totalReg / $porPag);

$stmtL = $db->prepare("
    SELECT cs.*,
           (SELECT COUNT(*) FROM servicos s WHERE s.categoria_id = cs.id AND s.ativo = 1) AS total_servicos
    $sqlBase
    ORDER BY cs.nome
    LIMIT :lim OFFSET :off
");
foreach ($params as $k => $v) $stmtL->bindValue($k, $v);
$stmtL->bindValue(':lim', $porPag, PDO::PARAM_INT);
$stmtL->bindValue(':off', $offset, PDO::PARAM_INT);
$stmtL->execute();
$categorias = $stmtL->fetchAll();

require_once dirname(__DIR__) . '/includes/header.php';
?>
<!-- ════════ PAGE HEADER ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">


    <div class="page-header">
        <div>
            <div class="page-title">Categorias de Serviço</div>
            <div class="page-subtitle">Organize os serviços por categoria</div>
        </div>
        <div class="page-actions">
            <?php if (pode('categorias_servico', 'criar')): ?>
                <a href="<?= BASE_URL ?>/categorias_servico/novo.php" class="btn btn-primary">
                    <i class="fa-solid fa-plus"></i> Nova Categoria
                </a>
            <?php endif; ?>
        </div>
    </div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">

    <!-- Barra de busca -->
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:10px;flex-wrap:wrap">
        <div style="display:flex;align-items:center;gap:8px;background:var(--body-bg);border:1.5px solid var(--border);border-radius:10px;padding:8px 13px;flex:1"
             onfocusin="this.style.borderColor='var(--primary)'"
             onfocusout="this.style.borderColor='var(--border)'">
            <i class="fa-solid fa-magnifying-glass" style="color:var(--text-muted);font-size:12px"></i>
            <input type="text" id="campoBusca" value="<?= h($busca) ?>"
                   placeholder="Buscar categoria..."
                   style="border:none;background:none;outline:none;font-family:'Sora',sans-serif;font-size:13px;color:var(--text-main);width:100%">
        </div>
        <span style="font-size:12px;color:var(--text-muted);margin-left:auto">
            <?= $totalReg ?> categoria<?= $totalReg !== 1 ? 's' : '' ?>
        </span>
    </div>

    <!-- Tabela -->
    <div style="overflow-x:auto">
        <table style="width:100%;border-collapse:collapse;font-size:13px">
            <thead>
                <tr>
                    <?php foreach (['#', 'Nome', 'Descrição', 'Serviços Ativos', ''] as $th): ?>
                        <th style="padding:11px 14px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border);white-space:nowrap">
                            <?= $th ?>
                        </th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php if (empty($categorias)): ?>
                <tr>
                    <td colspan="5" style="padding:50px;text-align:center;color:var(--text-muted)">
                        <i class="fa-solid fa-tags" style="font-size:36px;display:block;margin-bottom:12px;opacity:.3"></i>
                        Nenhuma categoria encontrada.
                    </td>
                </tr>
            <?php else: foreach ($categorias as $cat): ?>
                <tr style="transition:background .15s;cursor:pointer"
                    onmouseover="this.style.background='var(--body-bg)'"
                    onmouseout="this.style.background=''"
                    onclick="window.location='<?= BASE_URL ?>/categorias_servico/editar.php?id=<?= $cat['id'] ?>'">

                    <td style="padding:12px 14px;border-bottom:1px solid var(--border);color:var(--text-muted);font-size:12px">
                        <?= $cat['id'] ?>
                    </td>
                    <td style="padding:12px 14px;border-bottom:1px solid var(--border)">
                        <div style="font-weight:600;display:flex;align-items:center;gap:8px">
                            <span style="width:8px;height:8px;border-radius:50%;background:var(--primary);display:inline-block;flex-shrink:0"></span>
                            <?= h($cat['nome']) ?>
                        </div>
                    </td>
                    <td style="padding:12px 14px;border-bottom:1px solid var(--border);font-size:12px;color:var(--text-muted)">
                        <?= $cat['descricao'] ? h(truncar($cat['descricao'], 80)) : '—' ?>
                    </td>
                    <td style="padding:12px 14px;border-bottom:1px solid var(--border)">
                        <?php if ($cat['total_servicos'] > 0): ?>
                            <span style="font-size:12px;font-weight:600;padding:3px 9px;border-radius:20px;background:rgba(0,102,255,.08);color:var(--primary)">
                                <?= $cat['total_servicos'] ?> serviço<?= $cat['total_servicos'] !== 1 ? 's' : '' ?>
                            </span>
                        <?php else: ?>
                            <span style="font-size:12px;color:var(--text-muted)">—</span>
                        <?php endif; ?>
                    </td>
                    <td style="padding:12px 14px;border-bottom:1px solid var(--border)" onclick="event.stopPropagation()">
                        <?php if (pode('categorias_servico', 'editar')): ?>
                            <div style="display:flex;gap:6px;justify-content:flex-end">
                                <a href="<?= BASE_URL ?>/categorias_servico/editar.php?id=<?= $cat['id'] ?>"
                                   style="width:28px;height:28px;border-radius:7px;border:1px solid var(--border);background:var(--body-bg);display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:11px"
                                   onmouseover="this.style.borderColor='var(--warning)';this.style.color='var(--warning)'"
                                   onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'"
                                   title="Editar">
                                    <i class="fa-solid fa-pen"></i>
                                </a>
                                <?php if ($cat['total_servicos'] == 0 && pode('categorias_servico', 'excluir')): ?>
                                    <a href="<?= BASE_URL ?>/categorias_servico/excluir.php?id=<?= $cat['id'] ?>"
                                       style="width:28px;height:28px;border-radius:7px;border:1px solid var(--border);background:var(--body-bg);display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:11px"
                                       onmouseover="this.style.borderColor='var(--danger)';this.style.color='var(--danger)'"
                                       onmouseout="this.style.borderColor='var(--border)';this.style.color='var(--text-muted)'"
                                       onclick="return confirm('Excluir esta categoria?')"
                                       title="Excluir">
                                        <i class="fa-solid fa-trash"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Paginação -->
    <?php if ($totalPags > 1): ?>
        <div style="padding:16px 20px;border-top:1px solid var(--border);display:flex;align-items:center;justify-content:space-between">
            <span style="font-size:12px;color:var(--text-muted)">Página <?= $pagina ?> de <?= $totalPags ?></span>
            <div style="display:flex;gap:4px">
                <?php if ($pagina > 1): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina - 1])) ?>"
                       style="width:32px;height:32px;border-radius:8px;border:1px solid var(--border);background:var(--card-bg);display:flex;align-items:center;justify-content:center;font-size:12px;color:var(--text-muted)">
                        <i class="fa-solid fa-chevron-left"></i>
                    </a>
                <?php endif; ?>
                <?php for ($p = max(1, $pagina - 2); $p <= min($totalPags, $pagina + 2); $p++): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['pagina' => $p])) ?>"
                       style="width:32px;height:32px;border-radius:8px;border:1px solid <?= $p === $pagina ? 'var(--primary)' : 'var(--border)' ?>;background:<?= $p === $pagina ? 'var(--primary)' : 'var(--card-bg)' ?>;display:flex;align-items:center;justify-content:center;font-size:12px;font-weight:600;color:<?= $p === $pagina ? 'white' : 'var(--text-muted)' ?>">
                        <?= $p ?>
                    </a>
                <?php endfor; ?>
                <?php if ($pagina < $totalPags): ?>
                    <a href="?<?= http_build_query(array_merge($_GET, ['pagina' => $pagina + 1])) ?>"
                       style="width:32px;height:32px;border-radius:8px;border:1px solid var(--border);background:var(--card-bg);display:flex;align-items:center;justify-content:center;font-size:12px;color:var(--text-muted)">
                        <i class="fa-solid fa-chevron-right"></i>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php
$scriptsExtras = '<script>
let deb;
document.getElementById("campoBusca").addEventListener("input", function () {
    clearTimeout(deb);
    deb = setTimeout(aplicar, 400);
});
function aplicar() {
    const p = new URLSearchParams();
    const b = document.getElementById("campoBusca").value.trim();
    if (b) p.set("busca", b);
    window.location.href = "?" + p.toString();
}
</script>';
require_once dirname(__DIR__) . '/includes/footer.php';
?>
