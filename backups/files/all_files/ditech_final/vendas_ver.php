<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('vendas','visualizar');
$paginaAtual  = 'vendas';
$db           = getDB();
$id = (int)input('id','GET',0);

$stmt = $db->prepare("SELECT v.*,
    COALESCE(c.nome,c.razao_social) AS cliente_nome, c.celular AS cliente_cel,
    u.nome AS usuario_nome, fp.nome AS forma_nome
    FROM vendas v
    LEFT JOIN clientes c ON c.id=v.cliente_id
    LEFT JOIN usuarios u ON u.id=v.usuario_id
    LEFT JOIN formas_pagamento fp ON fp.id=v.forma_pagamento_id
    WHERE v.id=?");
$stmt->execute([$id]);
$venda = $stmt->fetch();
if (!$venda) { $auth->setFlash('erro','Venda não encontrada.'); redirecionar('/vendas/index.php'); }
$tituloPagina = 'Venda '.$venda['numero'];

$itens = $db->query("SELECT vi.*, p.nome AS produto_nome, p.codigo FROM venda_itens vi JOIN produtos p ON p.id=vi.produto_id WHERE vi.venda_id=$id")->fetchAll();

// Cancelar via GET
if (isset($_GET['cancelar']) && pode('vendas','editar')) {
    if ($auth->validarCSRF($_GET['token']??'')) {
        if ($venda['status']==='finalizada') {
            $db->beginTransaction();
            try {
                $db->prepare("UPDATE vendas SET status='cancelada' WHERE id=?")->execute([$id]);
                foreach ($itens as $it) {
                    $db->prepare("UPDATE produtos SET estoque_atual=estoque_atual+? WHERE id=?")->execute([$it['quantidade'],$it['produto_id']]);
                    $db->prepare("INSERT INTO movimentacoes_estoque (produto_id,tipo,quantidade,observacoes,usuario_id) VALUES (?,'entrada',?,?,?)")->execute([$it['produto_id'],$it['quantidade'],"Cancelamento venda ".$venda['numero'],$auth->getId()]);
                }
                $db->prepare("UPDATE contas_receber SET status='cancelada' WHERE descricao=? AND cliente_id=?")->execute(["Venda ".$venda['numero'],$venda['cliente_id']]);
                $db->commit();
                $auth->setFlash('sucesso','Venda cancelada e estoque restaurado.');
            } catch(Exception $e) { $db->rollBack(); $auth->setFlash('erro','Erro ao cancelar: '.$e->getMessage()); }
        }
        redirecionar('/vendas/ver.php?id='.$id);
    }
}
$token = h($auth->getTokenCSRF());
require_once dirname(__DIR__).'/includes/header.php';
?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
<div class="page-header">
    <div>
        <div style="display:flex;align-items:center;gap:12px;margin-bottom:6px">
            <div class="page-title"><?=h($venda['numero'])?></div>
            <span style="font-size:12px;font-weight:600;padding:4px 12px;border-radius:20px;background:<?=$venda['status']==='finalizada'?'rgba(16,185,129,.12)':'rgba(239,68,68,.12)'?>;color:<?=$venda['status']==='finalizada'?'var(--success)':'var(--danger)'?>">
                <?=ucfirst($venda['status'])?>
            </span>
        </div>
        <div class="page-subtitle"><?=dataFormatada($venda['data_venda'],true)?> · <?=h($venda['usuario_nome'])?></div>
    </div>
    <div class="page-actions">
        <a href="<?=BASE_URL?>/vendas/imprimir.php?id=<?=$id?>" class="btn btn-outline" target="_blank"><i class="fa-solid fa-print"></i> Imprimir</a>
        <?php if($venda['status']==='finalizada' && pode('vendas','editar')): ?>
        <a href="?id=<?=$id?>&cancelar=1&token=<?=$token?>" class="btn btn-outline" style="border-color:var(--danger);color:var(--danger)" onclick="return confirm('Cancelar esta venda e restaurar estoque?')"><i class="fa-solid fa-ban"></i> Cancelar Venda</a>
        <?php endif; ?>
        <a href="<?=BASE_URL?>/vendas/index.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Voltar</a>
    </div>
</div>
</div>

<div style="display:grid;grid-template-columns:1fr 280px;gap:20px">
<div style="display:flex;flex-direction:column;gap:20px">

<!-- Itens -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-cart-shopping" style="color:var(--primary)"></i> Itens da Venda</div>
    <table style="width:100%;border-collapse:collapse;font-size:13px">
        <thead><tr>
            <?php foreach(['Produto','Código','Qtd','Valor Unit.','Total'] as $th): ?>
            <th style="padding:10px 16px;text-align:left;font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);background:var(--body-bg);border-bottom:1px solid var(--border)"><?=$th?></th>
            <?php endforeach; ?>
        </tr></thead>
        <tbody>
        <?php foreach($itens as $it): ?>
        <tr>
            <td style="padding:12px 16px;border-bottom:1px solid var(--border);font-weight:600"><?=h($it['produto_nome'])?></td>
            <td style="padding:12px 16px;border-bottom:1px solid var(--border);font-family:'JetBrains Mono',monospace;font-size:11px;color:var(--text-muted)"><?=h($it['codigo']??'—')?></td>
            <td style="padding:12px 16px;border-bottom:1px solid var(--border);text-align:center;font-weight:700"><?=$it['quantidade']?></td>
            <td style="padding:12px 16px;border-bottom:1px solid var(--border)"><?=moeda($it['valor_unitario'])?></td>
            <td style="padding:12px 16px;border-bottom:1px solid var(--border);font-weight:700;color:var(--primary)"><?=moeda($it['valor_total'])?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
</div>

<!-- Lateral -->
<div style="display:flex;flex-direction:column;gap:16px">

<?php if($venda['cliente_nome']): ?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-user" style="color:var(--primary)"></i> Cliente</div>
    <div style="padding:14px 20px">
        <div style="font-size:14px;font-weight:700;color:var(--text-main)"><?=h($venda['cliente_nome'])?></div>
        <?php if($venda['cliente_cel']): ?><div style="font-size:12px;color:var(--text-muted);margin-top:4px"><i class="fa-solid fa-phone" style="width:14px"></i> <?=h($venda['cliente_cel'])?></div><?php endif; ?>
    </div>
</div>
<?php endif; ?>

<div style="background:var(--card-bg);border-radius:20px;border:2px solid var(--primary);overflow:hidden">
    <div style="padding:14px 20px;border-bottom:1px solid var(--border);background:rgba(0,102,255,.04);font-size:13px;font-weight:700;color:var(--primary)"><i class="fa-solid fa-calculator"></i> Financeiro</div>
    <div style="padding:14px 20px">
        <?php foreach([['Subtotal',moeda($venda['valor_subtotal']),''],['Desconto',moeda($venda['valor_desconto']),'var(--danger)'],['Forma Pagamento',h($venda['forma_nome']??'—'),'']] as [$k,$v,$c]): ?>
        <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border);font-size:13px"><span style="color:var(--text-muted)"><?=$k?></span><span style="font-weight:600;<?=$c?"color:$c":''?>"><?=$v?></span></div>
        <?php endforeach; ?>
        <div style="display:flex;justify-content:space-between;padding:12px 0 0;font-size:20px"><span style="font-weight:800">TOTAL</span><span style="font-weight:900;color:var(--primary)"><?=moeda($venda['valor_total'])?></span></div>
    </div>
</div>

<?php if($venda['observacoes']): ?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:16px 20px;font-size:13px;color:var(--text-muted)"><?=nl2br(h($venda['observacoes']))?></div>
<?php endif; ?>

</div>
</div>

<?php require_once dirname(__DIR__).'/includes/footer.php'; ?>
