<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('produtos','editar');
$paginaAtual  = 'produtos';
$tituloPagina = 'Entrada de Estoque';
$db           = getDB();
$erros        = [];

$produtoPreSel = (int)input('produto_id','GET',0);
$produtos = $db->query("
    SELECT id, nome, codigo, estoque_atual, unidade FROM produtos WHERE ativo=1 ORDER BY nome")->fetchAll();

$f = ['produto_id'=>$produtoPreSel,'quantidade'=>'','tipo'=>'entrada','custo_unitario'=>'','fornecedor_id'=>'','unidade_medida_id'=>'','nota_fiscal'=>'','observacoes'=>''];
$fornecedores = $db->query("
    SELECT id, COALESCE(razao_social) AS nome FROM fornecedores WHERE ativo=1 ORDER BY nome")->fetchAll();
$unidades_mendida = $db->query("
    SELECT id, sigla FROM unidades_medida ORDER BY nome ")->fetchAll();


if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!$auth->validarCSRF($_POST['csrf_token']??'')) { $erros[]='Token inválido.'; } else {
        $f = [
            'produto_id'        => (int)input('produto_id'),
            'quantidade'        => (int)input('quantidade','POST',0),
            'tipo'              => input('tipo'),
            'custo_unitario'    => valorParaFloat(input('custo_unitario','POST','0')),
            'fornecedor_id'     => (int)input('fornecedor_id')||null,
            'unidade_medida_id' => (int)input('unidade_medida_id')|| null,
            'nota_fiscal'       => input('nota_fiscal'),
            'observacoes'       => input('observacoes'),
        ];
        if (!$f['produto_id'])  $erros[]='Selecione o produto.';
        if ($f['quantidade']<=0) $erros[]='Quantidade deve ser maior que zero.';

        if (empty($erros)) {
            $db->beginTransaction();
            try {
                $op    = $f['tipo']==='saida' ? -1 : 1;
                $delta = $f['quantidade'] * $op;

                // Verifica estoque para saída
                if ($f['tipo']==='saida') {
                    $estAtual = (int)$db->query("SELECT estoque_atual FROM produtos WHERE id={$f['produto_id']}")->fetchColumn();
                    if ($estAtual < $f['quantidade']) throw new Exception("Estoque insuficiente. Disponível: {$estAtual}");
                }

                $db->prepare("UPDATE produtos SET estoque_atual=estoque_atual+? WHERE id=?")->execute([$delta,$f['produto_id']]);
                $db->prepare("INSERT INTO movimentacoes_estoque (produto_id,tipo,quantidade,custo_unitario,fornecedor_id,unidade_medida_id,nota_fiscal,observacoes,usuario_id) VALUES (?,?,?,?,?,?,?,?,?)")
                   ->execute([$f['produto_id'],$f['tipo'],$f['quantidade'],$f['custo_unitario'],$f['fornecedor_id'],$f['unidade_medida_id'],$f['nota_fiscal'],$f['observacoes'],$auth->getId()]);

                // Atualiza custo médio se entrada
                if (in_array($f['tipo'],['entrada','compra']) && $f['custo_unitario']>0) {
                    $db->prepare("UPDATE produtos SET preco_custo=? WHERE id=?")->execute([$f['custo_unitario'],$f['produto_id']]);
                }

                $db->commit();
                $auth->setFlash('sucesso','Movimentação registrada com sucesso!');
                redirecionar('/produtos/index.php');
            } catch(Exception $e) { $db->rollBack(); $erros[]='Erro: '.$e->getMessage(); }
        }
    }
}

$produtoSel = null;
if ($f['produto_id']) {
    $stmt = $db->prepare("SELECT * FROM produtos WHERE id=?");
    $stmt->execute([$f['produto_id']]);
    $produtoSel = $stmt->fetch();
}

require_once dirname(__DIR__).'/includes/header.php';
?>

<div style=" border-radius: 15px; padding: 10px; margin: 1px; box-shadow: 0 4px 10px ; overflow: hidden;">

<div class="page-header">
    <div><div class="page-title"><i class="fa-solid fa-arrow-down" style="color:var(--success);font-size:18px"></i> Movimentação de Estoque</div></div>
    <div class="page-actions"><a href="<?=BASE_URL?>/produtos/index.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Voltar</a></div>
</div>
</div>

<?php if($erros): ?>
    <div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:14px 18px;margin-bottom:20px">
        <?php foreach($erros as $e): ?>
            <div style="color:#DC2626;font-size:13px;font-weight:500"><i class="fa-solid fa-circle-xmark"></i> 
                <?=h($e)?>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 280px;gap:20px">
<form method="POST">
<?=csrfField()?>

<div style="display:flex;flex-direction:column;gap:20px">
    
        <!--  Tipo de movimentação -->

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-box" style="color:var(--primary)"></i> Produto e Tipo</div>
    <div style="padding:22px;display:flex;flex-direction:column;gap:16px">
        <!-- Tipo de movimentação -->
        <div>
            <label class="form-label">Tipo de Movimentação</label>
            <div style="display:grid;grid-template-columns:repeat(4,1fr);gap:10px">
                <?php foreach(['entrada'=>['fa-arrow-down','Entrada','var(--success)'],'compra'=>['fa-cart-shopping','Compra','var(--primary)'],'ajuste'=>['fa-sliders','Ajuste','var(--warning)'],'saida'=>['fa-arrow-up','Saída','var(--danger)']] as $val=>[$ico,$lbl,$cor]): ?>
                <label style="display:flex;flex-direction:column;align-items:center;gap:6px;padding:12px;border:2px solid <?=$f['tipo']===$val?$cor:'var(--border)'?>;border-radius:12px;cursor:pointer" class="tipo-btn" id="lblTipo_<?=$val?>">
                    <input type="radio" name="tipo" value="<?=$val?>" <?=$f['tipo']===$val?'checked':''?> style="display:none" onchange="trocarTipo('<?=$val?>','<?=$cor?>')">
                    <i class="fa-solid <?=$ico?>" style="font-size:18px;color:<?=$f['tipo']===$val?$cor:'var(--text-muted)'?>"></i>
                    <span style="font-size:11px;font-weight:600;color:<?=$f['tipo']===$val?$cor:'var(--text-muted)'?>"><?=$lbl?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="form-group" style="margin:0">
            <label class="form-label">Produto *</label>
            <select name="produto_id" id="selectProduto" class="form-control" onchange="atualizarProduto(this.value)" required>
                <option value="">— Selecione o produto —</option>
                <?php foreach($produtos as $prod): ?><option value="<?=$prod['id']?>" <?=$f['produto_id']==$prod['id']?'selected':''?>><?=h($prod['nome'])?> <?=$prod['codigo']?'('.$prod['codigo'].')':''?> — Estoque: <?=$prod['estoque_atual']?> <?=h($prod['unidade']??'')?></option><?php endforeach; ?>
            </select>
        </div>
        <div style="display:grid;grid-template-columns:140px 1fr;gap:16px">
            <div class="form-group" style="margin:0"><label class="form-label">Quantidade *</label><input type="number" name="quantidade" class="form-control" value="<?=h($f['quantidade'])?>" min="1" required></div>
            <div class="form-group" style="margin:0"><label class="form-label">Custo Unitário (R$)</label><input type="text" name="custo_unitario" id="campoCusto" class="form-control" value="<?=h($f['custo_unitario']?number_format($f['custo_unitario'],2,',','.'):'')?>" placeholder="0,00"></div>
        </div>
    </div>
</div>

<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg);font-size:13px;font-weight:700;color:var(--text-main)"><i class="fa-solid fa-truck" style="color:var(--primary)"></i> Origem / Destino</div>
    <div style="padding:22px;display:flex;flex-direction:column;gap:16px">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
            <div class="form-group" style="margin:0"><label class="form-label">Fornecedor</label><select name="fornecedor_id" class="form-control"><option value="">— Sem fornecedor —</option><?php foreach($fornecedores as $fo): ?><option value="<?=$fo['id']?>" <?=$f['fornecedor_id']==$fo['id']?'selected':''?>><?=h($fo['nome'])?></option><?php endforeach; ?></select></div>
            <?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('produtos', 'editar');

$paginaAtual  = 'produtos';
$tituloPagina = 'Entrada de Estoque';
$db           = getDB();
$erros        = [];

// 1. CARREGAMENTO DE DADOS
$produtoPreSel = (int)input('produto_id', 'GET', 0);
$produtos = $db->query("SELECT id, nome, codigo, estoque_atual, unidade, preco_custo, preco_venda, estoque_minimo FROM produtos WHERE ativo=1 ORDER BY nome")->fetchAll();
$fornecedores = $db->query("SELECT id, COALESCE(razao_social) AS nome FROM fornecedores WHERE ativo=1 ORDER BY nome")->fetchAll();

$f = [
    'produto_id'     => $produtoPreSel,
    'quantidade'     => '',
    'tipo'           => 'entrada',
    'custo_unitario' => '',
    'fornecedor_id'  => '',
    'nota_fiscal'    => '',
    'observacoes'    => ''
];

// 2. PROCESSAMENTO DO FORMULÁRIO
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validarCSRF($_POST['csrf_token'] ?? '')) {
        $erros[] = 'Token inválido.';
    } else {
        $f = [
            'produto_id'     => (int)input('produto_id'),
            'quantidade'     => (int)input('quantidade', 'POST', 0),
            'tipo'           => input('tipo'),
            'custo_unitario' => valorParaFloat(input('custo_unitario', 'POST', '0')),
            'fornecedor_id'  => (int)input('fornecedor_id') ?: null,
            'nota_fiscal'    => input('nota_fiscal'),
            'observacoes'    => input('observacoes'),
        ];

        if (!$f['produto_id'])  $erros[] = 'Selecione o produto.';
        if ($f['quantidade'] <= 0) $erros[] = 'Quantidade deve ser maior que zero.';

        if (empty($erros)) {
            $db->beginTransaction();
            try {
                $op    = $f['tipo'] === 'saida' ? -1 : 1;
                $delta = $f['quantidade'] * $op;

                // Validação de estoque para saída
                if ($f['tipo'] === 'saida') {
                    $estAtual = (int)$db->query("SELECT estoque_atual FROM produtos WHERE id={$f['produto_id']}")->fetchColumn();
                    if ($estAtual < $f['quantidade']) {
                        throw new Exception("Estoque insuficiente. Disponível: {$estAtual}");
                    }
                }

                // Atualiza Saldo de Estoque
                $db->prepare("UPDATE produtos SET estoque_atual = estoque_atual + ? WHERE id = ?")
                   ->execute([$delta, $f['produto_id']]);
                
                // Registra Histórico (Movimentação)
                $db->prepare("INSERT INTO movimentacoes_estoque (produto_id, tipo, quantidade, custo_unitario, fornecedor_id, unidade_medida_id, nota_fiscal, observacoes, usuario_id) VALUES (?,?,?,?,?,?,?,?,?)")
                    ->execute([
                        $f['produto_id'], $f['tipo'], $f['quantidade'], 
                        $f['custo_unitario'], $f['fornecedor_id'],$f['unidade_medida_id'],
                        $f['nota_fiscal'], $f['observacoes'], $auth->getId()
                    ]);

                // REVISÃO: Atualização de Custo Unitário no Cadastro
                // Só atualiza se for entrada/compra e o valor for maior que zero para evitar corromper dados
                if (in_array($f['tipo'], ['entrada', 'compra']) && $f['custo_unitario'] > 0) {
                    $db->prepare("UPDATE produtos SET preco_custo = ? WHERE id = ?")
                       ->execute([$f['custo_unitario'], $f['produto_id']]);
                }

                $db->commit();
                $auth->setFlash('sucesso', 'Movimentação registrada com sucesso!');
                redirecionar('/produtos/index.php');
            } catch (Exception $e) {
                $db->rollBack();
                $erros[] = 'Erro: ' . $e->getMessage();
            }
        }
    }
}

// Busca dados do produto para a sidebar
$produtoSel = null;
if ($f['produto_id']) {
    $stmt = $db->prepare("SELECT * FROM produtos WHERE id = ?");
    $stmt->execute([$f['produto_id']]);
    $produtoSel = $stmt->fetch();
}


require_once dirname(__DIR__) . '/includes/header.php';
?>

<div style="border-radius: 15px; padding: 10px; margin: 1px; box-shadow: 0 4px 10px; overflow: hidden;">
    
    <!-- Cabeçalho -->
    <div style="background:var(--card-bg); border-radius:20px; border:1px solid var(--border); box-shadow:var(--shadow-md); padding:28px 28px 0; margin-bottom:20px">
        <div class="page-header">
            <div>
                <div class="page-title">
                    <i class="fa-solid fa-arrow-down" style="color:var(--success); font-size:18px"></i> Movimentação de Estoque
                </div>
            </div>
            <div class="page-actions">
                <a href="<?= BASE_URL ?>/produtos/index.php" class="btn btn-outline"><i class="fa-solid fa-arrow-left"></i> Voltar</a>
            </div>
        </div>
    </div>

    <?php if ($erros): ?>
        <div style="background:#FEF2F2; border:1px solid #FECACA; border-radius:12px; padding:14px 18px; margin-bottom:20px">
            <?php foreach ($erros as $e): ?>
                <div style="color:#DC2626; font-size:13px; font-weight:500"><i class="fa-solid fa-circle-xmark"></i> <?= h($e) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div style="display:grid; grid-template-columns:1fr 280px; gap:20px">
        <form method="POST">
            <?= csrfField() ?>
            <div style="display:flex; flex-direction:column; gap:20px">
                
                <!-- Identificação -->
                <div style="background:var(--card-bg); border-radius:20px; border:1px solid var(--border); box-shadow:var(--shadow-md); overflow:hidden">
                    <div style="padding:16px 22px; border-bottom:1px solid var(--border); background:var(--body-bg); font-size:13px; font-weight:700; color:var(--text-main)">
                        <i class="fa-solid fa-box" style="color:var(--primary)"></i> Produto e Tipo
                    </div>
                    <div style="padding:22px; display:flex; flex-direction:column; gap:16px">
                        <div>
                            <label class="form-label">Tipo de Movimentação</label>
                            <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:10px">
                                <?php 
                                $tipos = [
                                    'entrada' => ['fa-arrow-down', 'Entrada', 'var(--success)'],
                                    'compra'  => ['fa-cart-shopping', 'Compra', 'var(--primary)'],
                                    'ajuste'  => ['fa-sliders', 'Ajuste', 'var(--warning)'],
                                    'saida'   => ['fa-arrow-up', 'Saída', 'var(--danger)']
                                ];
                                foreach ($tipos as $val => [$ico, $lbl, $cor]): ?>
                                    <label style="display:flex; flex-direction:column; align-items:center; gap:6px; padding:12px; border:2px solid <?= $f['tipo']===$val?$cor:'var(--border)' ?>; border-radius:12px; cursor:pointer" class="tipo-btn">
                                        <input type="radio" name="tipo" value="<?= $val ?>" <?= $f['tipo']===$val?'checked':'' ?> style="display:none" onchange="trocarTipo('<?= $val ?>','<?= $cor ?>')">
                                        <i class="fa-solid <?= $ico ?>" style="font-size:18px; color:<?= $f['tipo']===$val?$cor:'var(--text-muted)' ?>"></i>
                                        <span style="font-size:11px; font-weight:600; color:<?= $f['tipo']===$val?$cor:'var(--text-muted)' ?>"><?= $lbl ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="form-group" style="margin:0">
                            <label class="form-label">Produto *</label>
                            <select name="produto_id" id="selectProduto" class="form-control" onchange="atualizarProduto(this.value)" required>
                                <option value="">— Selecione o produto —</option>
                                <?php foreach ($produtos as $prod): ?>
                                    <option value="<?= $prod['id'] ?>" <?= $f['produto_id'] == $prod['id'] ? 'selected' : '' ?>>
                                        <?= h($prod['nome']) ?> <?= $prod['codigo'] ? "({$prod['codigo']})" : "" ?> — Estoque: <?= $prod['estoque_atual'] ?> <?= h($prod['unidade'] ?? '') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div style="display:grid; grid-template-columns:140px 1fr; gap:16px">
                            <div class="form-group" style="margin:0">
                                <label class="form-label">Quantidade *</label>
                                <input type="number" name="quantidade" class="form-control" value="<?= h($f['quantidade']) ?>" min="1" required>
                            </div>
                            <div class="form-group" style="margin:0">
                                <label class="form-label">Custo Unitário (R$)</label>
                                <input type="text" name="custo_unitario" id="campoCusto" class="form-control" value="<?= h($f['custo_unitario'] ? number_format($f['custo_unitario'], 2, ',', '.') : '') ?>" placeholder="0,00">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Origem / Destino -->
                <div style="background:var(--card-bg); border-radius:20px; border:1px solid var(--border); box-shadow:var(--shadow-md); overflow:hidden">
                    <div style="padding:16px 22px; border-bottom:1px solid var(--border); background:var(--body-bg); font-size:13px; font-weight:700; color:var(--text-main)">
                        <i class="fa-solid fa-truck" style="color:var(--primary)"></i> Origem / Destino
                    </div>
                    <div style="padding:22px; display:flex; flex-direction:column; gap:16px">
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px">
                            <div class="form-group" style="margin:0">
                                <label class="form-label">Fornecedor</label>
                                <select name="fornecedor_id" class="form-control">
                                    <option value="">— Sem fornecedor —</option>
                                    <?php foreach ($fornecedores as $fo): ?>
                                        <option value="<?= $fo['id'] ?>" <?= $f['fornecedor_id'] == $fo['id'] ? 'selected' : '' ?>><?= h($fo['nome']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="form-group" style="margin:0">
                                <label class="form-label">Nota Fiscal / Ref.</label>
                                <input type="text" name="nota_fiscal" class="form-control" value="<?= h($f['nota_fiscal']) ?>" placeholder="NF, pedido...">
                            </div>
                        </div>
                        <div class="form-group" style="margin:0">
                            <label class="form-label">Observações</label>
                            <textarea name="observacoes" class="form-control" rows="3" placeholder="Motivo, referência..."><?= h($f['observacoes']) ?></textarea>
                        </div>
                    </div>
                </div>

                <div style="display:flex; gap:12px; justify-content:flex-end">
                    <a href="<?= BASE_URL ?>/produtos/index.php" class="btn btn-outline"><i class="fa-solid fa-xmark"></i> Cancelar</a>
                    <button type="submit" class="btn btn-primary"><i class="fa-solid fa-floppy-disk"></i> Registrar Movimentação</button>
                </div>
            </div>
        </form>

        <!-- Sidebar Info -->
        <div>
            <div id="infoProduto" style="background:var(--card-bg); border-radius:20px; border:1px solid var(--border); box-shadow:var(--shadow-md); overflow:hidden; <?= $produtoSel ? '' : 'display:none' ?>">
                <div style="padding:16px 20px; border-bottom:1px solid var(--border); background:var(--body-bg); font-size:13px; font-weight:700; color:var(--text-main)">
                    <i class="fa-solid fa-chart-bar" style="color:var(--primary)"></i> Produto
                </div>
                <div style="padding:16px 20px" id="infoProdutoBody">
                    <?php if ($produtoSel): ?>
                        <div style="font-size:14px; font-weight:700; color:var(--text-main); margin-bottom:12px"><?= h($produtoSel['nome']) ?></div>
                        <?php 
                        $info = [
                            ['Código', $produtoSel['codigo'] ?: '—'],
                            ['Estoque Atual', $produtoSel['estoque_atual'] . ' ' . ($produtoSel['unidade'] ?? '')],
                            ['Estoque Mín.', $produtoSel['estoque_minimo'] . ' ' . ($produtoSel['unidade'] ?? '')],
                            ['Preço Custo', 'R$ ' . number_format($produtoSel['preco_custo'], 2, ',', '.')],
                            ['Preço Venda', 'R$ ' . number_format($produtoSel['preco_venda'], 2, ',', '.')]
                        ];
                        foreach ($info as [$k, $v]): ?>
                            <div style="display:flex; justify-content:space-between; padding:7px 0; border-bottom:1px solid var(--border); font-size:13px">
                                <span style="color:var(--text-muted)"><?= $k ?></span>
                                <span style="font-weight:600"><?= h($v) ?></span>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$produtosJS = json_encode(array_combine(array_column($produtos, 'id'), $produtos));
$scriptsExtras = '
<script>
const PRODUTOS_MAP = ' . $produtosJS . ';
const CORES_TIPO = {entrada:"var(--success)", compra:"var(--primary)", ajuste:"var(--warning)", saida:"var(--danger)"};

function trocarTipo(val, cor) {
    document.querySelectorAll(".tipo-btn").forEach(lb => {
        const inp = lb.querySelector("input");
        const isSelected = inp.value === val;
        lb.style.borderColor = isSelected ? CORES_TIPO[inp.value] : "var(--border)";
        lb.querySelector("i").style.color = isSelected ? CORES_TIPO[inp.value] : "var(--text-muted)";
        lb.querySelector("span").style.color = isSelected ? CORES_TIPO[inp.value] : "var(--text-muted)";
    });
}

function atualizarProduto(id) {
    const p = PRODUTOS_MAP[id];
    const box = document.getElementById("infoProduto");
    const body = document.getElementById("infoProdutoBody");
    if (!p) { box.style.display = "none"; return; }
    
    box.style.display = "block";
    const critico = p.estoque_atual <= p.estoque_minimo && p.estoque_minimo > 0;
    const cor = p.estoque_atual == 0 ? "var(--danger)" : critico ? "var(--warning)" : "var(--success)";
    
    const rows = [
        ["Código", p.codigo || "—"],
        ["Estoque Atual", `<span style="color:${cor}; font-weight:800; font-size:16px">${p.estoque_atual}</span> ${p.unidade || ""}`],
        ["Estoque Mín.", p.estoque_minimo + " " + (p.unidade || "")],
        ["Preço Custo", "R$ " + parseFloat(p.preco_custo).toFixed(2).replace(".", ",")],
        ["Preço Venda", "R$ " + parseFloat(p.preco_venda).toFixed(2).replace(".", ",")]
    ];

    body.innerHTML = `<div style="font-size:14px; font-weight:700; color:var(--text-main); margin-bottom:12px">${p.nome}</div>` +
        rows.map(([k, v]) => `<div style="display:flex; justify-content:space-between; padding:7px 0; border-bottom:1px solid var(--border); font-size:13px"><span style="color:var(--text-muted)">${k}</span><span style="font-weight:600">${v}</span></div>`).join("");
}

document.getElementById("campoCusto").addEventListener("input", function() {
    let v = this.value.replace(/\\D/g, "");
    v = (parseFloat(v || 0) / 100).toFixed(2).replace(".", ",");
    this.value = v;
});
</script>';

require_once dirname(__DIR__) . '/includes/footer.php';
?>
