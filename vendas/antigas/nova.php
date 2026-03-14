<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('vendas','criar');
$paginaAtual  = 'vendas';
$tituloPagina = 'Nova Venda (PDV)';
$db           = getDB();
$erros        = [];

$clientes = $db->query("SELECT id, COALESCE(nome,razao_social) AS nome FROM clientes WHERE ativo=1 ORDER BY nome")->fetchAll();
$formas   = $db->query("SELECT id, nome, tipo, dias, parcelas FROM formas_pagamento WHERE ativo=1 ORDER BY nome")->fetchAll();
$produtos = $db->query("SELECT id, nome, codigo, preco_venda, estoque_atual, unidade FROM produtos WHERE ativo=1 AND estoque_atual>0 ORDER BY nome")->fetchAll();

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!$auth->validarCSRF($_POST['csrf_token']??'')) { 
        $erros[]='Token inválido.'; 
    } else {
        // ✅ CORRIGIDO: Validação apropriada
        $clienteId = (int)input('cliente_id') ?: null;
        $formaId   = (int)input('forma_pagamento_id') ?: null;
        $desconto  = valorParaFloat(input('desconto','POST','0'));
        $obs       = input('observacoes');
        $itens     = $_POST['itens'] ?? [];

        // ✅ VALIDAÇÕES CLARAS
        if (empty($itens)) 
            $erros[]='Adicione ao menos um produto.';
        
        if (!$clienteId && !empty($itens)) 
            $erros[]='Selecione um cliente.';
        
        if (!$formaId && !empty($itens)) 
            $erros[]='Selecione uma forma de pagamento.';

        if (empty($erros)) {
            $db->beginTransaction();
            try {
                $ultimo  = $db->query("SELECT MAX(CAST(numero AS UNSIGNED)) FROM vendas")->fetchColumn();
                $numero  = str_pad((int)$ultimo + 1, 2, '0', STR_PAD_LEFT);
                $subtotal = 0;
                foreach ($itens as $it) $subtotal += (float)($it['valor_unitario']??0) * (int)($it['quantidade']??1);
                $total = max(0, $subtotal - $desconto);

                // Detecta forma de pagamento
                $forma = null;
                foreach ($formas as $f) {
                    if ($f['id'] == $formaId) {
                        $forma = $f;
                        break;
                    }
                }
                
                // Determina status
                $statusVenda = 'confirmada';
                if ($forma && $forma['tipo'] === 'prazo') {
                    $statusVenda = (($forma['parcelas'] ?? 1) > 1) ? 'parcelada' : 'a_prazo';
                }

                // Insere venda
                $db->prepare("INSERT INTO vendas (numero,cliente_id,usuario_id,status,subtotal,valor_desconto,valor_total,forma_pagamento_id) VALUES (?,?,?,?,?,?,?,?)")
                   ->execute([$numero,$clienteId,$auth->getId(),$statusVenda,$subtotal,$desconto,$total,$formaId]);
                $vendaId = (int)$db->lastInsertId();

                // Insere itens
                foreach ($itens as $it) {
                    if (empty($it['produto_id'])) continue;
                    $qtd = max(1,(int)$it['quantidade']);
                    $vu  = (float)$it['valor_unitario'];
                    $db->prepare("INSERT INTO venda_itens (venda_id,produto_id,quantidade,valor_unitario,valor_total) VALUES (?,?,?,?,?)")->execute([$vendaId,$it['produto_id'],$qtd,$vu,$vu*$qtd]);
                    $db->prepare("UPDATE produtos SET estoque_atual=estoque_atual-? WHERE id=?")->execute([$qtd,$it['produto_id']]);
                    
                    $saldoAnt = (float)$db->query("SELECT estoque_atual FROM produtos WHERE id={$it['produto_id']}")->fetchColumn();
                    $saldoPos  = max(0, $saldoAnt - $qtd);
                    $db->prepare("INSERT INTO movimentacoes_estoque (produto_id,tipo,quantidade,saldo_anterior,saldo_posterior,documento,observacao,usuario_id) VALUES (?,'saida',?,?,?,?,?,?)")
                       ->execute([$it['produto_id'],$qtd,$saldoAnt,$saldoPos,"Venda $numero","Venda PDV $numero",$auth->getId()]);
                }

                // ✅ LÓGICA DE PARCELAMENTO (usa valores do usuário ou padrão da forma)
                if ($forma && $forma['tipo'] === 'prazo') {
                    // Usar valores do usuário se foram fornecidos, senão usar padrão da forma
                    $diasUsuario = (int)input('dias_prazo', 'POST', $forma['dias']);
                    $parcelasUsuario = (int)input('parcelas_prazo', 'POST', $forma['parcelas']);
                    
                    $numParcelas = max(1, $parcelasUsuario);
                    $dias = max(0, $diasUsuario);
                    $valorParcela = $total / $numParcelas;
                    
                    $dataBase = new DateTime('now');
                    if ($dias > 0) {
                        $dataBase->modify("+{$dias} days");
                    }
                    
                    for ($i = 0; $i < $numParcelas; $i++) {
                        $dataVenc = clone $dataBase;
                        if ($i > 0) {
                            $dataVenc->modify("+{$i} months");
                        }
                        
                        $nomeParcela = $numParcelas > 1 ? ($i+1).'/'.$numParcelas : null;
                        
                        $db->prepare("INSERT INTO contas_receber (cliente_id,descricao,valor,data_vencimento,status,forma_pagamento_id,parcela,observacoes,usuario_id) VALUES (?,?,?,?,?,?,?,?,?)")
                           ->execute([
                               $clienteId,
                               "Venda $numero",
                               $valorParcela,
                               $dataVenc->format('Y-m-d'),
                               'aberta',
                               $formaId,
                               $nomeParcela,
                               $obs,
                               $auth->getId()
                           ]);
                    }
                } else {
                    $db->prepare("INSERT INTO contas_receber (cliente_id,descricao,valor,data_vencimento,status,forma_pagamento_id,usuario_id) VALUES (?,?,?,CURDATE(),'paga',?,?)")
                       ->execute([$clienteId,"Venda $numero",$total,$formaId?:null,$auth->getId()]);
                }

                $db->commit();
                header('Location: ' . BASE_URL . '/vendas/sucesso.php?id=' . $vendaId);
                exit;
            } catch(Exception $e) { 
                $db->rollBack(); 
                $erros[]='Erro: '.$e->getMessage(); 
            }
        }
    }
}
require_once dirname(__DIR__).'/includes/header.php';
?>
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
<div class="page-header">
    <div><div class="page-title"><i class="fa-solid fa-cash-register" style="color:var(--primary);font-size:20px"></i> Nova Venda — PDV</div></div>
    <div class="page-actions"><a href="<?=BASE_URL?>/vendas/index.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Voltar</a></div>
</div>
</div>

<?php if($erros): ?><div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:14px 18px;margin-bottom:20px"><?php foreach($erros as $e): ?><div style="color:#DC2626;font-size:13px;font-weight:500"><i class="fa-solid fa-circle-xmark"></i> <?=h($e)?></div><?php endforeach; ?></div><?php endif; ?>

<form method="POST" id="formVenda">
<?=csrfField()?>
<div style="display:grid;grid-template-columns:1fr 320px;gap:20px">

<div style="display:flex;flex-direction:column;gap:20px">
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);display:flex;align-items:center;justify-content:space-between">
        <div style="font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-cart-shopping" style="color:var(--primary)"></i> Itens da Venda</div>
        <button type="button" onclick="adicionarItem()" class="btn btn-sm btn-outline"><i class="fa-solid fa-plus"></i> Adicionar Item</button>
    </div>
    <div style="padding:16px 22px">
        <div style="display:flex;align-items:center;gap:8px;background:var(--body-bg);border:2px solid var(--primary);border-radius:10px;padding:10px 14px;margin-bottom:12px">
            <i class="fa-solid fa-magnifying-glass" style="color:var(--primary);font-size:13px"></i>
            <input type="text" id="buscaProduto" placeholder="Nome ou código do produto..."
                   style="border:none;background:none;outline:none;font-family:'Sora',sans-serif;font-size:13px;color:var(--text-main);width:100%"
                   onkeyup="buscarRapido(this.value)">
        </div>
        <div id="sugestoes" style="display:none;background:var(--card-bg);border:1px solid var(--border);border-radius:10px;margin-bottom:12px;overflow:hidden;box-shadow:var(--shadow-md)"></div>
        <div id="listaItens">
            <div id="semItens" style="padding:30px;text-align:center;color:var(--text-muted)">
                <i class="fa-solid fa-cart-shopping" style="font-size:32px;display:block;margin-bottom:10px;opacity:.3"></i>
                Use a busca ou "Adicionar Item" para começar.
            </div>
        </div>
    </div>
</div>
</div>

<div style="display:flex;flex-direction:column;gap:16px">
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 20px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-user" style="color:var(--primary)"></i> Cliente e Pagamento</div>
    <div style="padding:16px 20px;display:flex;flex-direction:column;gap:12px">
        <div class="form-group" style="margin:0"><label class="form-label">Cliente</label>
            <select name="cliente_id" class="form-control"><option value="">— Venda balcão —</option><?php foreach($clientes as $cl): ?><option value="<?=$cl['id']?>"><?=h($cl['nome'])?></option><?php endforeach; ?></select></div>
        <div class="form-group" style="margin:0"><label class="form-label">Forma de Pagamento</label>
            <select name="forma_pagamento_id" class="form-control" onchange="atualizarInfoPagamento(this)" id="selectForma"><option value="">— Selecione —</option><?php foreach($formas as $fp): ?><option value="<?=$fp['id']?>" data-tipo="<?=$fp['tipo']?>" data-dias="<?=$fp['dias']?>" data-parcelas="<?=$fp['parcelas']?>"><?=h($fp['nome'])?></option><?php endforeach; ?></select></div>
        
        <!-- Info sobre a forma de pagamento -->
        <div id="infoForma" style="display:none;padding:12px 14px;border-radius:10px;background:rgba(245,158,11,.1);border:1px solid rgba(245,158,11,.3);font-size:12px">
            <div style="margin-bottom:6px"><strong id="tipoForma"></strong></div>
            <div id="detalhesForma" style="color:var(--text-muted)"></div>
        </div>
        
        <!-- Campos de PRAZO (aparecem só quando forma é "prazo") -->
        <div id="camposPrazo" style="display:none">
            <div class="form-group" style="margin:0"><label class="form-label">Dias para Vencimento</label>
                <input type="number" name="dias_prazo" id="diasPrazo" class="form-control" min="1" max="365" placeholder="Ex: 30">
            </div>
            <div class="form-group" style="margin:0"><label class="form-label">Número de Parcelas</label>
                <input type="number" name="parcelas_prazo" id="parcelasPrazo" class="form-control" min="1" max="12" placeholder="Ex: 3">
            </div>
        </div>
        
        <div class="form-group" style="margin:0"><label class="form-label">Desconto (R$)</label>
            <input type="text" name="desconto" id="campoDesconto" class="form-control" value="0,00"></div>
        <div class="form-group" style="margin:0"><label class="form-label">Observações</label>
            <textarea name="observacoes" class="form-control" rows="2"></textarea></div>
    </div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:2px solid var(--primary);overflow:hidden">
    <div style="padding:14px 20px;border-bottom:1px solid var(--border);background:rgba(0,102,255,.04);font-size:13px;font-weight:700;color:var(--primary)"><i class="fa-solid fa-calculator"></i> Resumo</div>
    <div style="padding:16px 20px">
        <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border);font-size:13px"><span style="color:var(--text-muted)">Subtotal</span><span id="rSubtotal" style="font-weight:600">R$ 0,00</span></div>
        <div style="display:flex;justify-content:space-between;padding:7px 0;border-bottom:1px solid var(--border);font-size:13px"><span style="color:var(--text-muted)">Desconto</span><span id="rDesconto" style="font-weight:600;color:var(--danger)">R$ 0,00</span></div>
        <div style="display:flex;justify-content:space-between;padding:12px 0 0;font-size:22px"><span style="font-weight:800">TOTAL</span><span id="rTotal" style="font-weight:900;color:var(--primary)">R$ 0,00</span></div>
        <button type="submit" class="btn btn-success" style="width:100%;justify-content:center;font-size:15px;padding:13px;margin-top:14px"><i class="fa-solid fa-circle-check"></i> Finalizar Venda</button>
    </div>
</div>
</div>
</div>
</form>

<?php $scriptsExtras='<script>
const PRODS='.json_encode($produtos).';
const PMAP={};PRODS.forEach(p=>PMAP[p.id]=p);
let idx=0;

function fmt(v){return"R$ "+parseFloat(v||0).toFixed(2).replace(".",",");}

function adicionarItem(pid,preco){
    document.getElementById("semItens").style.display="none";
    const i=idx++;
    const row=document.createElement("div");
    row.id="row_"+i;
    row.style.cssText="display:grid;grid-template-columns:1fr 80px 130px 32px;gap:10px;margin-bottom:10px;align-items:end;padding:12px;background:var(--body-bg);border-radius:12px;border:1px solid var(--border)";
    row.innerHTML=`
      <div>
        <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:5px">Produto</div>
        <select name="itens[${i}][produto_id]" class="form-control" onchange="selProd(this,${i})">
          <option value="">— Selecione —</option>
          ${PRODS.map(p=>`<option value="${p.id}" ${p.id==pid?"selected":""} data-preco="${p.preco_venda}">${p.nome}${p.codigo?" ("+p.codigo+")":""} — Est:${p.estoque_atual}</option>`).join("")}
        </select>
        <input type="hidden" name="itens[${i}][valor_unitario]" id="vu_${i}" value="${preco||0}">
      </div>
      <div>
        <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:5px">Qtd</div>
        <input type="number" name="itens[${i}][quantidade]" value="1" min="1" class="form-control" style="text-align:center" onchange="recalc()">
      </div>
      <div>
        <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);margin-bottom:5px">Valor Unit.</div>
        <input type="text" id="vuE_${i}" class="form-control" placeholder="0,00"
               value="${preco?parseFloat(preco).toFixed(2).replace(".",","):""}"
               oninput="updVU(this,${i})">
      </div>
      <button type="button" onclick="rmRow(\'row_${i}\')"
        style="width:32px;height:38px;border-radius:9px;border:1px solid var(--danger);background:rgba(239,68,68,.1);color:var(--danger);cursor:pointer;display:flex;align-items:center;justify-content:center;margin-top:auto">
        <i class="fa-solid fa-trash" style="font-size:11px"></i>
      </button>`;
    document.getElementById("listaItens").appendChild(row);
    if(pid) recalc();
}

function selProd(sel,i){
    const p=parseFloat(sel.options[sel.selectedIndex].dataset.preco||0);
    document.getElementById("vu_"+i).value=p;
    document.getElementById("vuE_"+i).value=p.toFixed(2).replace(".",",");
    recalc();
}
function updVU(el,i){
    let v=el.value.replace(/\D/g,"");
    v=(parseFloat(v||0)/100).toFixed(2);
    el.value=v.replace(".",",");
    document.getElementById("vu_"+i).value=v;
    recalc();
}
function rmRow(id){document.getElementById(id)?.remove();recalc();}

function recalc(){
    let sub=0;
    document.querySelectorAll("[name^=\'itens\'][name$=\'[valor_unitario]\']").forEach(inp=>{
        const i=inp.name.match(/\[(\d+)\]/)[1];
        const q=parseFloat(document.querySelector(`[name="itens[${i}][quantidade]"]`)?.value||1);
        sub+=parseFloat(inp.value||0)*q;
    });
    const d=parseFloat(document.getElementById("campoDesconto").value.replace(",",".")||0);
    const t=Math.max(0,sub-d);
    document.getElementById("rSubtotal").textContent=fmt(sub);
    document.getElementById("rDesconto").textContent=fmt(d);
    document.getElementById("rTotal").textContent=fmt(t);
}

let deb;
function buscarRapido(q){
    clearTimeout(deb);
    const box=document.getElementById("sugestoes");
    if(q.length<2){box.style.display="none";return;}
    deb=setTimeout(()=>{
        const r=PRODS.filter(p=>p.nome.toLowerCase().includes(q.toLowerCase())||(p.codigo&&p.codigo.toLowerCase().includes(q.toLowerCase()))).slice(0,8);
        if(!r.length){box.style.display="none";return;}
        box.style.display="block";
        box.innerHTML=r.map(p=>`<div onclick="addRapido(${p.id})" style="padding:10px 14px;cursor:pointer;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center;transition:background .15s" onmouseover="this.style.background=\'var(--body-bg)\'" onmouseout="this.style.background=\'\'">
            <div><div style="font-size:13px;font-weight:600;color:var(--text-main)">${p.nome}</div><div style="font-size:11px;color:var(--text-muted)">Est: ${p.estoque_atual} ${p.unidade||""}</div></div>
            <span style="font-size:14px;font-weight:700;color:var(--primary)">R$ ${parseFloat(p.preco_venda).toFixed(2).replace(".",",")}</span>
        </div>`).join("");
    },200);
}
function addRapido(id){
    const p=PMAP[id];if(!p)return;
    adicionarItem(id,p.preco_venda);
    document.getElementById("buscaProduto").value="";
    document.getElementById("sugestoes").style.display="none";
}
document.getElementById("campoDesconto").addEventListener("input",function(){
    let v=this.value.replace(/\D/g,"");
    v=(parseFloat(v||0)/100).toFixed(2).replace(".",",");
    this.value=v;recalc();
});
document.addEventListener("click",e=>{
    if(!e.target.closest("#buscaProduto")&&!e.target.closest("#sugestoes"))
        document.getElementById("sugestoes").style.display="none";
});

// ✅ Atualizar info da forma de pagamento
function atualizarInfoPagamento(select) {
    const infoDiv = document.getElementById("infoForma");
    const camposPrazo = document.getElementById("camposPrazo");
    const tipoSpan = document.getElementById("tipoForma");
    const detalhesSpan = document.getElementById("detalhesForma");
    const inputDias = document.getElementById("diasPrazo");
    const inputParcelas = document.getElementById("parcelasPrazo");
    
    if (!select.value) {
        infoDiv.style.display = "none";
        camposPrazo.style.display = "none";
        return;
    }
    
    const option = select.options[select.selectedIndex];
    const tipo = (option.dataset.tipo || "vista").trim().toLowerCase();
    const dias = parseInt(option.dataset.dias || 0);
    const parcelas = parseInt(option.dataset.parcelas || 1);
    
    console.log("Forma selecionada:", {nome: option.text, tipo, dias, parcelas});
    
    if (tipo === "vista" || tipo === "" || !tipo) {
        // À vista - não mostra info nem campos prazo
        infoDiv.style.display = "none";
        camposPrazo.style.display = "none";
        console.log("À vista - ocultando info e campos");
    } else if (tipo === "prazo") {
        // Prazo - mostra info e CAMPOS DE ENTRADA
        infoDiv.style.display = "block";
        camposPrazo.style.display = "block";
        
        // Preenche os campos com valores padrão da forma
        inputDias.value = dias;
        inputParcelas.value = parcelas;
        
        if (parcelas > 1) {
            tipoSpan.textContent = "💳 VENDA PARCELADA";
            if (dias === 0) {
                detalhesSpan.innerHTML = `<strong>${parcelas} parcelas</strong> começando hoje`;
            } else {
                detalhesSpan.innerHTML = `<strong>${parcelas} parcelas</strong> com 1ª parcela em <strong>${dias} dias</strong>`;
            }
            console.log("Parcelada - mostrando campos de entrada");
        } else {
            tipoSpan.textContent = "📅 VENDA A PRAZO";
            detalhesSpan.innerHTML = `Vencimento em <strong>${dias} dias</strong>`;
            console.log("A prazo - mostrando campos de entrada");
        }
        
        // Atualizar preview enquanto usuário digita
        inputDias.addEventListener("input", function() {
            atualizarPreviewPrazo();
        });
        inputParcelas.addEventListener("input", function() {
            atualizarPreviewPrazo();
        });
    }
}

// ✅ Atualizar preview enquanto usuário edita dias/parcelas
function atualizarPreviewPrazo() {
    const diasAtual = parseInt(document.getElementById("diasPrazo").value || 0);
    const parcelasAtual = parseInt(document.getElementById("parcelasPrazo").value || 1);
    const detalhesSpan = document.getElementById("detalhesForma");
    const tipoSpan = document.getElementById("tipoForma");
    
    if (parcelasAtual > 1) {
        tipoSpan.textContent = "💳 VENDA PARCELADA";
        if (diasAtual === 0) {
            detalhesSpan.innerHTML = `<strong>${parcelasAtual} parcelas</strong> começando hoje`;
        } else {
            detalhesSpan.innerHTML = `<strong>${parcelasAtual} parcelas</strong> com 1ª parcela em <strong>${diasAtual} dias</strong>`;
        }
    } else {
        tipoSpan.textContent = "📅 VENDA A PRAZO";
        detalhesSpan.innerHTML = `Vencimento em <strong>${diasAtual} dias</strong>`;
    }
    console.log("Preview atualizado:", {dias: diasAtual, parcelas: parcelasAtual});
}

// ✅ Inicializar ao carregar a página
document.addEventListener("DOMContentLoaded", function() {
    const selectForma = document.getElementById("selectForma");
    if (selectForma && selectForma.value) {
        atualizarInfoPagamento(selectForma);
    }
});
</script>';
require_once dirname(__DIR__).'/includes/footer.php'; ?>