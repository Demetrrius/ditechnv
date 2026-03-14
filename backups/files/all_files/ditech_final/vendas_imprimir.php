<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('vendas','visualizar');
$db = getDB();
$id = (int)input('id','GET',0);
$stmt = $db->prepare("SELECT v.*, COALESCE(c.nome,c.razao_social) AS cliente_nome, COALESCE(c.cpf,c.cnpj) AS cliente_doc, c.tipo AS cliente_tipo, c.celular, c.email, u.nome AS usuario_nome, fp.nome AS forma_nome FROM vendas v LEFT JOIN clientes c ON c.id=v.cliente_id LEFT JOIN usuarios u ON u.id=v.usuario_id LEFT JOIN formas_pagamento fp ON fp.id=v.forma_pagamento_id WHERE v.id=?");
$stmt->execute([$id]);
$venda = $stmt->fetch();
if (!$venda) die('Venda não encontrada.');
$itens = $db->query("SELECT vi.*, p.nome AS produto_nome, p.codigo FROM venda_itens vi JOIN produtos p ON p.id=vi.produto_id WHERE vi.venda_id=$id")->fetchAll();
$cfg = [];
foreach ($db->query("SELECT chave,valor FROM configuracoes_sistema WHERE chave IN ('empresa_nome','empresa_cnpj','empresa_telefone','empresa_email','empresa_endereco','empresa_cidade')")->fetchAll() as $r) $cfg[$r['chave']]=$r['valor'];
$emp = $cfg['empresa_nome']??'DiTech';
function h2($v){ return htmlspecialchars($v??'',ENT_QUOTES,'UTF-8'); }
function m2($v){ return 'R$ '.number_format($v,2,',','.'); }
?><!DOCTYPE html>
<html lang="pt-BR"><head><meta charset="UTF-8"><title>Cupom <?=h2($venda['numero'])?></title>
<style>
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Courier New',monospace;font-size:12px;color:#000;background:#fff;padding:10px;max-width:320px;margin:0 auto;}
.center{text-align:center;}
.bold{font-weight:700;}
.sep{border-top:1px dashed #000;margin:8px 0;}
.row{display:flex;justify-content:space-between;}
.btn-print{position:fixed;bottom:16px;right:16px;padding:10px 18px;background:#0066FF;color:white;border:none;border-radius:8px;font-size:13px;font-weight:700;cursor:pointer;}
@media print{.btn-print{display:none;}@page{margin:5mm;}}
</style></head><body>
<button class="btn-print" onclick="window.print()">🖨️ Imprimir</button>

<div class="center bold" style="font-size:16px;margin-bottom:4px"><?=h2($emp)?></div>
<?php if($cfg['empresa_cnpj']??''): ?><div class="center" style="font-size:11px">CNPJ: <?=h2($cfg['empresa_cnpj'])?></div><?php endif; ?>
<?php if($cfg['empresa_telefone']??''): ?><div class="center" style="font-size:11px"><?=h2($cfg['empresa_telefone'])?></div><?php endif; ?>
<?php if($cfg['empresa_endereco']??''): ?><div class="center" style="font-size:11px"><?=h2($cfg['empresa_endereco'])?></div><?php endif; ?>

<div class="sep"></div>
<div class="center bold">CUPOM DE VENDA</div>
<div class="center" style="font-size:11px">Nº <?=h2($venda['numero'])?> · <?=date('d/m/Y H:i',strtotime($venda['data_venda']))?></div>
<?php if($venda['cliente_nome']): ?><div class="center" style="font-size:11px">Cliente: <?=h2($venda['cliente_nome'])?></div><?php endif; ?>
<div class="sep"></div>

<?php foreach($itens as $it): ?>
<div class="bold"><?=h2($it['produto_nome'])?></div>
<div class="row"><span><?=$it['quantidade']?>x <?=m2($it['valor_unitario'])?></span><span class="bold"><?=m2($it['valor_total'])?></span></div>
<div style="margin-bottom:6px"></div>
<?php endforeach; ?>

<div class="sep"></div>
<div class="row"><span>Subtotal</span><span><?=m2($venda['valor_subtotal'])?></span></div>
<?php if($venda['valor_desconto']>0): ?><div class="row"><span>Desconto</span><span>- <?=m2($venda['valor_desconto'])?></span></div><?php endif; ?>
<div class="row bold" style="font-size:15px;margin-top:4px"><span>TOTAL</span><span><?=m2($venda['valor_total'])?></span></div>
<div class="row" style="margin-top:4px"><span>Pagamento</span><span><?=h2($venda['forma_nome']??'—')?></span></div>
<div class="sep"></div>
<div class="center" style="font-size:11px">Atendido por: <?=h2($venda['usuario_nome'])?></div>
<div class="center" style="font-size:11px;margin-top:8px">Obrigado pela preferência!</div>
</body></html>
