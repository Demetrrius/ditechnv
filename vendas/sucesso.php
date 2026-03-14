<?php
/**
 * DiTech — Venda Concluída
 * Tela de sucesso pós-venda com opção de imprimir cupom
 */
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('vendas', 'visualizar');

$db = getDB();
$id = (int)input('id', 'GET', 0);

$stmt = $db->prepare("
    SELECT v.*,
           COALESCE(c.nome, c.razao_social, 'Consumidor') AS cliente_nome,
           u.nome AS usuario_nome
    FROM   vendas v
    LEFT JOIN clientes c ON c.id = v.cliente_id
    LEFT JOIN usuarios u ON u.id = v.usuario_id
    WHERE  v.id = ?
");
$stmt->execute([$id]);
$venda = $stmt->fetch();
if (!$venda) { redirecionar('/vendas/index.php'); }

$itens = $db->query("
    SELECT vi.quantidade, vi.valor_total, p.nome AS produto_nome
    FROM   venda_itens vi
    JOIN   produtos p ON p.id = vi.produto_id
    WHERE  vi.venda_id = {$id}
")->fetchAll();

$paginaAtual  = 'vendas';
$tituloPagina = 'Venda Concluída';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<style>
.sucesso-wrapper {
    min-height: 70vh;
    display: flex; align-items: center; justify-content: center;
}
.sucesso-card {
    background: var(--card-bg);
    border-radius: 24px;
    border: 1px solid var(--border);
    box-shadow: var(--shadow-lg);
    padding: 48px 40px;
    max-width: 480px;
    width: 100%;
    text-align: center;
}
.icone-ok {
    width: 80px; height: 80px;
    border-radius: 50%;
    background: rgba(16,185,129,.12);
    border: 3px solid var(--success);
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 20px;
    font-size: 36px;
    animation: popIn .4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
}
@keyframes popIn {
    from { transform: scale(0); opacity: 0; }
    to   { transform: scale(1); opacity: 1; }
}
.sucesso-titulo {
    font-size: 26px; font-weight: 800;
    color: var(--text-main); margin-bottom: 6px;
}
.sucesso-sub {
    font-size: 14px; color: var(--text-muted); margin-bottom: 24px;
}
.venda-resumo {
    background: var(--body-bg);
    border-radius: 14px;
    border: 1px solid var(--border);
    padding: 16px 20px;
    margin-bottom: 28px;
    text-align: left;
}
.resumo-linha {
    display: flex; justify-content: space-between;
    font-size: 13px; padding: 4px 0;
    border-bottom: 1px solid var(--border);
    color: var(--text-muted);
}
.resumo-linha:last-child { border-bottom: none; }
.resumo-linha strong { color: var(--text-main); }
.resumo-total {
    display: flex; justify-content: space-between;
    font-size: 18px; font-weight: 800;
    color: var(--success);
    padding: 10px 0 0;
    margin-top: 6px;
    border-top: 2px solid var(--border);
}
.acoes {
    display: flex; flex-direction: column; gap: 10px;
}
.btn-cupom {
    background: var(--primary); color: #fff;
    border: none; border-radius: 12px;
    padding: 14px 24px; font-size: 14px; font-weight: 700;
    cursor: pointer; display: flex; align-items: center;
    justify-content: center; gap: 8px;
    font-family: 'Sora', sans-serif;
    transition: all .2s;
    text-decoration: none;
}
.btn-cupom:hover { background: var(--primary-dark); transform: translateY(-1px); }
.btn-nova-venda {
    background: rgba(16,185,129,.1); color: var(--success);
    border: 1.5px solid var(--success); border-radius: 12px;
    padding: 12px 24px; font-size: 13px; font-weight: 700;
    cursor: pointer; display: flex; align-items: center;
    justify-content: center; gap: 8px;
    font-family: 'Sora', sans-serif;
    text-decoration: none; transition: all .2s;
}
.btn-nova-venda:hover { background: rgba(16,185,129,.2); }
.btn-ver {
    color: var(--text-muted); font-size: 12px;
    text-align: center; cursor: pointer;
    text-decoration: underline; display: block;
    margin-top: 4px;
}
.btn-ver:hover { color: var(--primary); }
</style>

<div class="sucesso-wrapper">
<div class="sucesso-card">

    <div class="icone-ok">✅</div>

    <div class="sucesso-titulo">Venda Concluída!</div>
    <div class="sucesso-sub">
        <?= h($venda['numero'] ?? '#' . $id) ?>
        <?php if (!empty($venda['cliente_nome'])): ?>
         · <?= h($venda['cliente_nome']) ?>
        <?php endif; ?>
    </div>

    <!-- Resumo da venda -->
    <div class="venda-resumo">
        <?php foreach ($itens as $it): ?>
        <div class="resumo-linha">
            <span><?= h($it['produto_nome']) ?> <strong>x<?= (int)$it['quantidade'] ?></strong></span>
            <strong><?= moeda($it['valor_total']) ?></strong>
        </div>
        <?php endforeach; ?>
        <?php if ($venda['valor_desconto'] > 0): ?>
        <div class="resumo-linha">
            <span>Desconto</span>
            <span style="color:var(--danger)">- <?= moeda($venda['valor_desconto']) ?></span>
        </div>
        <?php endif; ?>
        <div class="resumo-total">
            <span>Total</span>
            <span><?= moeda($venda['valor_total']) ?></span>
        </div>
    </div>

    <!-- Ações -->
    <div class="acoes">
        <a href="<?= BASE_URL ?>/vendas/imprimir.php?id=<?= $id ?>&auto=1"
           target="_blank" class="btn-cupom">
            🖨️ Imprimir Cupom
        </a>
        <a href="<?= BASE_URL ?>/vendas/nova.php" class="btn-nova-venda">
            ➕ Nova Venda
        </a>
        <a href="<?= BASE_URL ?>/vendas/ver.php?id=<?= $id ?>" class="btn-ver">
            Ver detalhes da venda
        </a>
    </div>

</div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
