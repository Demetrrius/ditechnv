<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('financeiro','editar');
$paginaAtual  = 'financeiro';
$db           = getDB();
$erros        = [];

$id   = (int)input('id',  'GET',0);
$tipo = input('tipo','GET','receber'); // receber | pagar
$tabela   = $tipo==='pagar' ? 'contas_pagar' : 'contas_receber';
$tabelaPag= $tipo==='pagar' ? 'pagamentos_pagar' : 'pagamentos_os';

$stmt = $db->prepare("SELECT cr.*, COALESCE(c.nome,c.razao_social,f.nome,f.razao_social) AS entidade_nome,
    (cr.valor - cr.valor_pago - cr.desconto) AS saldo
    FROM {$tabela} cr
    LEFT JOIN " . ($tipo==='pagar'?'fornecedores f ON f.id=cr.fornecedor_id':'clientes c ON c.id=cr.cliente_id') . "
    WHERE cr.id=?");
$stmt->execute([$id]);
$conta = $stmt->fetch();
if (!$conta || $conta['saldo']<=0.01) { $auth->setFlash('erro','Conta não encontrada ou já quitada.'); redirecionar('/financeiro/'.($tipo==='pagar'?'pagar':'receber').'.php'); }

$tituloPagina = 'Registrar '.($tipo==='pagar'?'Pagamento':'Recebimento');
$formas = $db->query("SELECT id, nome FROM formas_pagamento WHERE ativo=1 ORDER BY nome")->fetchAll();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!$auth->validarCSRF($_POST['csrf_token']??'')) { $erros[]='Token inválido.'; } else {
        $valor      = valorParaFloat(input('valor','POST','0'));
        $dataPag    = dataParaBanco(input('data_pagamento'));
        $formaId    = (int)input('forma_pagamento_id')||null;
        $desconto   = valorParaFloat(input('desconto','POST','0'));
        $obs        = input('observacoes');

        if ($valor<=0)           $erros[]='Valor deve ser maior que zero.';
        if ($valor>$conta['saldo']+0.01) $erros[]='Valor maior que o saldo em aberto.';
        if (empty($dataPag))     $erros[]='Data de pagamento obrigatória.';

        if (empty($erros)) {
            $db->beginTransaction();
            try {
                $novoPago     = $conta['valor_pago'] + $valor;
                $novoDesconto = $conta['desconto'] + $desconto;
                $novoSaldo    = $conta['valor'] - $novoPago - $novoDesconto;
                $novoStatus   = $novoSaldo<=0.01 ? 'paga' : 'parcial';

                $db->prepare("UPDATE {$tabela} SET valor_pago=?, desconto=?, status=?, data_pagamento=? WHERE id=?")
                   ->execute([$novoPago, $novoDesconto, $novoStatus, $dataPag, $id]);

                // Registra o pagamento no log
                if ($tipo==='receber') {
                    $db->prepare("INSERT INTO pagamentos_os (os_id,conta_receber_id,forma_pagamento_id,valor,data_pagamento,observacoes,usuario_id) VALUES (?,?,?,?,?,?,?)")
                       ->execute([$conta['os_id']??null, $id, $formaId, $valor, $dataPag, $obs, $auth->getId()]);
                }

                $db->commit();
                $auth->setFlash('sucesso', ($tipo==='pagar'?'Pagamento':'Recebimento').' registrado! Status: '.ucfirst($novoStatus).'.');
                redirecionar('/financeiro/'.($tipo==='pagar'?'pagar':'receber').'.php');
            } catch(Exception $e) { $db->rollBack(); $erros[]='Erro: '.$e->getMessage(); }
        }
    }
}
require_once dirname(__DIR__).'/includes/header.php';
?>

<!-- ════════ PAGE HEADER ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
    <div class="page-header">
        <div>
            <div class="page-title"><i class="fa-solid fa-circle-dollar-to-slot" style="color:var(--success);font-size:18px"></i> <?=h($tituloPagina)?></div>
            <div class="page-subtitle"><?=h($conta['descricao'])?> · Saldo: <strong><?=moeda($conta['saldo'])?></strong></div>
        </div>
        <div class="page-actions"><a href="<?=BASE_URL?>/financeiro/<?=$tipo==='pagar'?'pagar':'receber'?>.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Voltar</a></div>
    </div>
    </div>
</div>

<?php if($erros): ?><div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:14px 18px;margin-bottom:20px"><?php foreach($erros as $e): ?><div style="color:#DC2626;font-size:13px;font-weight:500;display:flex;align-items:center;gap:8px"><i class="fa-solid fa-circle-xmark"></i><?=h($e)?></div><?php endforeach; ?></div><?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 280px;gap:20px">
<form method="POST">
<?=csrfField()?>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-money-bill-wave" style="color:var(--success)"></i> Dados do <?=h($tituloPagina)?></div>
    <div style="padding:22px;display:flex;flex-direction:column;gap:16px">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div class="form-group" style="margin:0">
                <label class="form-label">Valor Recebido/Pago *</label>
                <input type="text" name="valor" id="campoValor" class="form-control"
                       value="<?=number_format($conta['saldo'],2,',','.')?>" placeholder="0,00">
                <div style="font-size:11px;color:var(--text-muted);margin-top:4px">Saldo em aberto: <strong><?=moeda($conta['saldo'])?></strong></div>
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Data do <?=$tipo==='pagar'?'Pagamento':'Recebimento'?> *</label>
                <input type="text" name="data_pagamento" id="dataPag" class="form-control"
                       value="<?=date('d/m/Y')?>" placeholder="dd/mm/aaaa" maxlength="10">
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div class="form-group" style="margin:0">
                <label class="form-label">Forma de Pagamento</label>
                <select name="forma_pagamento_id" class="form-control">
                    <option value="">— Selecione —</option>
                    <?php foreach($formas as $fp): ?><option value="<?=$fp['id']?>"><?=h($fp['nome'])?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Desconto / Abatimento (R$)</label>
                <input type="text" name="desconto" id="campoDesconto" class="form-control" value="0,00" placeholder="0,00">
            </div>
        </div>
        <div class="form-group" style="margin:0">
            <label class="form-label">Observações</label>
            <textarea name="observacoes" class="form-control" rows="3" placeholder="Referência, observações do pagamento..."></textarea>
        </div>
        <div style="display:flex;gap:12px;justify-content:flex-end">
            <a href="<?=BASE_URL?>/financeiro/<?=$tipo==='pagar'?'pagar':'receber'?>.php" class="btn btn-outline"><i class="fa-solid fa-xmark"></i> Cancelar</a>
            <button type="submit" class="btn btn-success"><i class="fa-solid fa-circle-check"></i> Confirmar <?=$tipo==='pagar'?'Pagamento':'Recebimento'?></button>
        </div>
    </div>
</div>

</form>

<!-- Resumo da conta -->
<div style="display:flex;flex-direction:column;gap:16px">
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-file-invoice" style="color:var(--primary)"></i> Resumo</div>
    <div style="padding:16px 20px">
        <?php foreach([
            ['Entidade',    $conta['entidade_nome']??'—'],
            ['Descrição',   truncar($conta['descricao'],40)],
            ['Valor Total', moeda($conta['valor'])],
            ['Já Pago',     moeda($conta['valor_pago'])],
            ['Desconto',    moeda($conta['desconto'])],
            ['Saldo',       moeda($conta['saldo'])],
            ['Vencimento',  dataFormatada($conta['data_vencimento'])],
            ['Status',      ucfirst($conta['status'])],
        ] as [$k,$v]): ?>
        <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border);font-size:13px">
            <span style="color:var(--text-muted)"><?=$k?></span>
            <span style="font-weight:600;color:var(--text-main)"><?=h($v)?></span>
        </div>
        <?php endforeach; ?>
    </div>
</div>
</div>
</div>

<?php $scriptsExtras='<script>
["campoValor","campoDesconto"].forEach(id=>{document.getElementById(id)?.addEventListener("input",function(){let v=this.value.replace(/\D/g,"");v=(parseFloat(v||0)/100).toFixed(2).replace(".",",");this.value=v;});});
document.getElementById("dataPag").addEventListener("input",function(){let v=this.value.replace(/\D/g,"").slice(0,8);if(v.length>4)v=v.replace(/(\d{2})(\d{2})(\d{0,4})/,"$1/$2/$3");else if(v.length>2)v=v.replace(/(\d{2})(\d{0,2})/,"$1/$2");this.value=v;});
</script>';
require_once dirname(__DIR__).'/includes/footer.php'; ?>
