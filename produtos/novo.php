<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$editando = basename($_SERVER['PHP_SELF'])==='editar.php';
$auth->exigirPermissao('produtos',$editando?'editar':'criar');
$paginaAtual  = 'produtos';
$tituloPagina = $editando?'Editar Produto':'Novo Produto';
$db           = getDB();
$erros        = [];

// DECLARAÇÃO DE VARIAVEIS TABELAS CATEGORIAS DE PRODUTOS E FONECEDORES
/*
    CRIA O JOINS ENTRE AS TABELAS 
*/
$categorias = $db->query("
    SELECT id, nome 
    FROM categorias_produto 
    ORDER BY nome")
->fetchAll();

$fornecedores = $db->query("
    SELECT id, COALESCE(razao_social, nome) AS nome
    FROM fornecedores 
    WHERE ativo = 1 
    ORDER BY nome
")->fetchAll();

$unidades_medida = $db->query("
    SELECT id, sigla 
    FROM unidades_medida 
    ORDER BY nome ASC")
->fetchAll();

$p = [
    'id'                 => '',
    'codigo'             => '',
    'nome'               => '',
    'descricao'          => '',
    'categoria_id'       => '',
    'fornecedor_id'      => '',
    'unidade_medida_id'  => '',
    'marca'              => '',
    'modelo'             => '',
    'unidade'            => 'UN',
    'preco_custo'        => '',
    'preco_venda'        => '',
    'estoque_atual'      => '0',
    'estoque_minimo'     => '0',
    'localizacao'        => '',
    'ativo'              => 1
];

if ($editando) {
    $id = (int)input('id','GET',0);
    $stmt = $db->prepare("SELECT * FROM produtos WHERE id=?");
    $stmt->execute([$id]);
    $dados = $stmt->fetch();
    if (!$dados) { $auth->setFlash('erro','Produto não encontrado.'); redirecionar('/produtos/index.php'); }
    $p = $dados;
}

if ($_SERVER['REQUEST_METHOD']==='POST') {
    if (!$auth->validarCSRF($_POST['csrf_token']??'')) { $erros[]='Token inválido.'; } else {
        $p = array_merge($p,[
            'codigo'            => input('codigo'),
            'codigo_barras'     => input('codigo_barras'),
            'nome'              => input('nome'),
            'descricao'         => input('descricao'),
            'categoria_id'      => (int)input('categoria_id') ?: null,
            'fornecedor_id'     => (int)input('fornecedor_id') ?: null,
            'unidade_medida_id' => (int)input('unidade_medida_id') ?: null,
            'marca'             => input('marca'),
            'modelo'            => input('modelo'),            
            'preco_custo'       => valorParaFloat(input('preco_custo','POST','0')),
            'preco_venda'       => valorParaFloat(input('preco_venda','POST','0')),
            'estoque_minimo'    => (int)input('estoque_minimo','POST',0),
            'localizacao'       => input('localizacao'),
            'ativo'             => (int)(bool)input('ativo'),
        ]);
        if (empty($p['nome'])) $erros[]='Nome do produto obrigatório.';
        if ($p['preco_venda']<=0) $erros[]='Preço de venda deve ser maior que zero.';

        if (empty($erros)) {
            $campos = ['codigo','codigo_barras','nome','descricao','categoria_id','fornecedor_id','unidade_medida_id','marca','modelo','preco_custo','preco_venda','estoque_minimo','localizacao','ativo'];
            if ($editando) {
                $set  = implode(', ',array_map(fn($c)=>"$c=:$c",$campos));
                $bind = array_combine(array_map(fn($c)=>":$c",$campos),array_map(fn($c)=>$p[$c]??null,$campos));
                $bind[':id'] = $p['id'];
                $db->prepare("UPDATE produtos SET $set WHERE id=:id")->execute($bind);
                $auth->setFlash('sucesso','Produto atualizado!');
            } else {
                $estAtual = max(0,(int)input('estoque_atual','POST',0));
                $campos[] = 'estoque_atual';
                $p['estoque_atual'] = $estAtual;
                $cols  = implode(',',$campos);
                $binds = implode(',',array_map(fn($c)=>":$c",$campos));
                $bind  = array_combine(array_map(fn($c)=>":$c",$campos),array_map(fn($c)=>$p[$c]??null,$campos));
                $db->prepare("INSERT INTO produtos ($cols) VALUES ($binds)")->execute($bind);
            }
            $auth->setFlash('sucesso',$editando?'Produto atualizado!':'Produto cadastrado!');
            redirecionar('/produtos/index.php');
        }
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- ════════ PAGE HEADER ════════ -->
    <div style="background:var(--card-bg); border-radius:20px; border:1px solid var(--border); box-shadow:var(--shadow-md); padding:28px 28px 0; margin-bottom:20px">
        <div class="page-header">
            <div>
                <div class="page-title">
                    <i class="fa-solid <?= $editando ? 'fa-pen' : 'fa-plus' ?>" style="color:var(--primary); font-size:18px"></i> 
                    <?= $tituloPagina ?>
                </div>
            </div>
            <div class="page-actions">
                <a href="<?= BASE_URL ?>/produtos/index.php" class="btn btn-outline">
                    <i class="fa-solid fa-arrow-left"></i> Voltar
                </a>
            </div>
        </div>
    </div>

    <?php if ($erros): ?>
        <div style="background:#FEF2F2; border:1px solid #FECACA; border-radius:12px; padding:14px 18px; margin-bottom:20px">
            <?php foreach ($erros as $e): ?>
                <div style="color:#DC2626; font-size:13px; font-weight:500">
                    <i class="fa-solid fa-circle-xmark"></i> <?= h($e) ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="POST">
        <?= csrfField() ?>

        <div style="background:var(--card-bg); border-radius:20px; border:1px solid var(--border); box-shadow:var(--shadow-md); overflow:hidden; margin-bottom:20px">
            <div style="padding:16px 22px; border-bottom:1px solid var(--border); background:var(--body-bg); font-size:13px; font-weight:700; color:var(--text-main)">
                <i class="fa-solid fa-box" style="color:var(--primary)"></i> Identificação
            </div>
            <div style="padding:22px; display:flex; flex-direction:column; gap:16px">
                
                <div style="display:grid; grid-template-columns:140px 1fr 1fr 1fr; gap:16px">
                    <div class="form-group" style="margin:0">
                        <label class="form-label">Código Ref.</label>
                        <input type="text" name="codigo" class="form-control" value="<?= h($p['codigo']) ?>" placeholder="SKU, refer...">
                    </div>
                    <div class="form-group" style="margin:0">
                        <label class="form-label">Nome *</label>
                        <input type="text" name="nome" class="form-control" value="<?= h($p['nome']) ?>" placeholder="Nome do produto">
                    </div>
                    <div class="form-group" style="margin:0">
                        <label class="form-label">Categoria</label>
                        <select name="categoria_id" class="form-control">
                            <option value="">— Selecione —</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $p['categoria_id'] == $cat['id'] ? 'selected' : '' ?>>
                                    <?= h($cat['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group" style="margin:0">
                        <label class="form-label">UNIDADE</label>
                        <select name="unidade_medida_id" class="form-control">
                            <option value="">— SELECIONE —</option>
                            <?php foreach ($unidades_medida as $un): ?>
                                <option value="<?= $un['id'] ?>" <?= $p['unidade_medida_id'] == $un['id'] ? 'selected' : '' ?>>
                                    <?= h($un['sigla']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px">
                    <div class="form-group" style="margin:0">
                        <label class="form-label">Fornecedor</label>
                        <select name="fornecedor_id" class="form-control">
                            <option value="">— Sem fornecedor —</option>
                            <?php foreach ($fornecedores as $fo): ?>
                                <option value="<?= $fo['id'] ?>" <?= $p['fornecedor_id'] == $fo['id'] ? 'selected' : '' ?>>
                                    <?= h($fo['nome']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group" style="margin:0">
                        <label class="form-label">Marca</label>
                        <input type="text" name="marca" class="form-control" value="<?= h($p['marca'] ?? '') ?>" placeholder="Fabricante">
                    </div>

                    <div class="form-group" style="margin:0">
                        <label class="form-label">Modelo</label>
                        <input type="text" name="modelo" class="form-control" value="<?= h($p['modelo'] ?? '') ?>" placeholder="Modelo/referência">
                    </div>
                </div>

                <div class="form-group" style="margin:0">
                    <label class="form-label">Descrição</label>
                    <textarea name="descricao" class="form-control" rows="3" placeholder="Descrição detalhada..."><?= h($p['descricao']) ?></textarea>
                </div>
            </div>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px">

            <div style="background:var(--card-bg); border-radius:20px; border:1px solid var(--border); box-shadow:var(--shadow-md); overflow:hidden">
                <div style="padding:16px 22px; border-bottom:1px solid var(--border); background:var(--body-bg); font-size:13px; font-weight:700; color:var(--text-main)">
                    <i class="fa-solid fa-tag" style="color:var(--primary)"></i> Preços
                </div>
                <div style="padding:22px; display:flex; flex-direction:column; gap:14px">
                    <div class="form-group" style="margin:0">
                        <label class="form-label">Preço de Custo (R$)</label>
                        <input type="text" name="preco_custo" id="campoCusto" class="form-control" value="<?= h($p['preco_custo'] ? number_format($p['preco_custo'], 2, ',', '.') : '') ?>" placeholder="0,00">
                    </div>
                    <div class="form-group" style="margin:0">
                        <label class="form-label">Preço de Venda (R$) *</label>
                        <input type="text" name="preco_venda" id="campoVenda" class="form-control" value="<?= h($p['preco_venda'] ? number_format($p['preco_venda'], 2, ',', '.') : '') ?>" placeholder="0,00">
                    </div>
                    <div id="margemInfo" style="display:none; font-size:12px; color:var(--success); font-weight:600; background:rgba(16,185,129,.08); padding:8px 12px; border-radius:8px"></div>
                </div>
            </div>

            <div style="background:var(--card-bg); border-radius:20px; border:1px solid var(--border); box-shadow:var(--shadow-md); overflow:hidden">
                <div style="padding:16px 22px; border-bottom:1px solid var(--border); background:var(--body-bg); font-size:13px; font-weight:700; color:var(--text-main)">
                    <i class="fa-solid fa-warehouse" style="color:var(--primary)"></i> Estoque
                </div>
                <div style="padding:22px; display:flex; flex-direction:column; gap:14px">
                    <?php if (!$editando): ?>
                        <div class="form-group" style="margin:0">
                            <label class="form-label">Estoque Inicial</label>
                            <input type="number" name="estoque_atual" class="form-control" value="<?= h($p['estoque_atual']) ?>" min="0">
                        </div>
                    <?php else: ?>
                        <div style="background:var(--body-bg); padding:12px; border-radius:10px; font-size:13px">
                            <span style="color:var(--text-muted)">Estoque atual:</span>
                            <strong style="color:var(--text-main); font-size:18px"><?= $p['estoque_atual'] ?></strong>
                            <span style="color:var(--text-muted)"><?= h($p['unidade'] ?? '') ?></span>
                            <br>
                            <a href="<?= BASE_URL ?>/produtos/entrada.php?produto_id=<?= $p['id'] ?>" style="color:var(--primary); font-size:12px; font-weight:600; margin-top:4px; display:inline-block">
                                <i class="fa-solid fa-arrow-down"></i> Registrar entrada
                            </a>
                        </div>
                    <?php endif; ?>
                    <div class="form-group" style="margin:0">
                        <label class="form-label">Estoque Mínimo (alerta)</label>
                        <input type="number" name="estoque_minimo" class="form-control" value="<?= h($p['estoque_minimo']) ?>" min="0">
                    </div>
                    <div class="form-group" style="margin:0">
                        <label class="form-label">Localização no estoque</label>
                        <input type="text" name="localizacao" class="form-control" value="<?= h($p['localizacao'] ?? '') ?>" placeholder="Prateleira A-3, Gaveta 2...">
                    </div>
                    <label style="display:flex; align-items:center; gap:10px; padding:10px; border:1.5px solid var(--border); border-radius:10px; cursor:pointer">
                        <input type="checkbox" name="ativo" value="1" <?= $p['ativo'] ? 'checked' : '' ?> style="accent-color:var(--primary); width:16px; height:16px">
                        <span style="font-size:13px; font-weight:600; color:var(--text-main)">Produto ativo</span>
                    </label>
                </div>
            </div>

        </div>

        <div style="display:flex; gap:12px; justify-content:flex-end">
            <a href="<?= BASE_URL ?>/produtos/index.php" class="btn btn-outline">
                <i class="fa-solid fa-xmark"></i> Cancelar
            </a>
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> <?= $editando ? 'Salvar Alterações' : 'Cadastrar Produto' ?>
            </button>
        </div>
    </form>
</div>


<?php
$scriptsExtras = '
<script>
    // Máscara e evento de input para os campos de custo e venda
    ["campoCusto", "campoVenda"].forEach(id => {
        document.getElementById(id)?.addEventListener("input", function() {
            let v = this.value.replace(/\D/g, "");
            v = (parseFloat(v || 0) / 100).toFixed(2).replace(".", ",");
            this.value = v;
            calcMargem();
        });
    });

    // Função para calcular e exibir a margem de lucro
    function calcMargem() {
        const campoC = document.getElementById("campoCusto")?.value.replace(",", ".") || 0;
        const campoV = document.getElementById("campoVenda")?.value.replace(",", ".") || 0;
        const c = parseFloat(campoC);
        const v = parseFloat(campoV);
        const el = document.getElementById("margemInfo");

        if (c > 0 && v > 0) {
            const m = ((v - c) / v * 100).toFixed(1);
            const lucro = (v - c).toFixed(2).replace(".", ",");
            el.style.display = "block";
            el.textContent = "Margem: " + m + "% | Lucro: R$ " + lucro;
        } else {
            el.style.display = "none";
        }
    }
</script>';

require_once dirname(__DIR__) . '/includes/footer.php';
?>
