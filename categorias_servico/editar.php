<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('categorias_servico', 'editar');
$paginaAtual  = 'categorias_servico';
$tituloPagina = 'Editar Categoria de Serviço';
$db = getDB();

$id = (int)input('id', 'GET', 0);
if (!$id) { header('Location: ' . BASE_URL . '/categorias_servico/index.php'); exit; }

$categoria = $db->prepare("SELECT * FROM categorias_servico WHERE id = :id");
$categoria->execute([':id' => $id]);
$categoria = $categoria->fetch();
if (!$categoria) { header('Location: ' . BASE_URL . '/categorias_servico/index.php'); exit; }

// Serviços vinculados
$stmtSvs = $db->prepare("SELECT id, nome, ativo FROM servicos WHERE categoria_id = :id ORDER BY nome");
$stmtSvs->execute([':id' => $id]);
$servicos = $stmtSvs->fetchAll();

$erros = [];
$dados = ['nome' => $categoria['nome'], 'descricao' => $categoria['descricao'] ?? ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dados['nome']     = trim(input('nome', 'POST', ''));
    $dados['descricao'] = trim(input('descricao', 'POST', ''));

    if (!$dados['nome']) {
        $erros[] = 'O nome da categoria é obrigatório.';
    } elseif (mb_strlen($dados['nome']) > 80) {
        $erros[] = 'O nome deve ter no máximo 80 caracteres.';
    }
    if ($dados['descricao'] && mb_strlen($dados['descricao']) > 255) {
        $erros[] = 'A descrição deve ter no máximo 255 caracteres.';
    }

    if (empty($erros)) {
        $stmtChk = $db->prepare("SELECT id FROM categorias_servico WHERE nome = :nome AND id != :id");
        $stmtChk->execute([':nome' => $dados['nome'], ':id' => $id]);
        if ($stmtChk->fetchColumn()) {
            $erros[] = 'Já existe outra categoria com este nome.';
        }
    }

    if (empty($erros)) {
        $stmt = $db->prepare("UPDATE categorias_servico SET nome = :nome, descricao = :descricao WHERE id = :id");
        $stmt->execute([
            ':nome'     => $dados['nome'],
            ':descricao' => $dados['descricao'] ?: null,
            ':id'        => $id,
        ]);
        $_SESSION['toast'] = ['tipo' => 'sucesso', 'msg' => 'Categoria atualizada com sucesso!'];
        header('Location: ' . BASE_URL . '/categorias_servico/index.php');
        exit;
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- ════════ PAGE HEADER ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">


    <div class="page-header">
        <div>
            <div class="page-title">Editar Categoria</div>
            <div class="page-subtitle"><?= h($categoria['nome']) ?></div>
        </div>
        <div class="page-actions">
            <a href="<?= BASE_URL ?>/categorias_servico/index.php" class="btn btn-secondary">
                <i class="fa-solid fa-arrow-left"></i> Voltar
            </a>
        </div>
    </div>
</div>

<!-- Alertas de erro -->
<?php if (!empty($erros)): ?>
    <div style="background:rgba(239,68,68,.08);border:1px solid rgba(239,68,68,.3);border-radius:14px;padding:14px 18px;margin-bottom:20px;display:flex;gap:10px;align-items:flex-start">
        <i class="fa-solid fa-circle-exclamation" style="color:var(--danger);margin-top:2px;flex-shrink:0"></i>
        <ul style="margin:0;padding:0;list-style:none;font-size:13px;color:var(--danger)">
            <?php foreach ($erros as $e): ?>
                <li><?= h($e) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div style="display:grid;grid-template-columns:1fr 340px;gap:20px;align-items:start">

    <!-- Formulário principal -->
    <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px">
        <form method="POST" autocomplete="off">

            <!-- Nome -->
            <div style="margin-bottom:20px">
                <label style="display:block;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);margin-bottom:7px">
                    Nome <span style="color:var(--danger)">*</span>
                </label>
                <input type="text" name="nome" value="<?= h($dados['nome']) ?>"
                       maxlength="80" autofocus required
                       placeholder="Ex: Funilaria, Elétrica, Revisão..."
                       style="width:100%;padding:10px 14px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:13px;color:var(--text-main);outline:none;box-sizing:border-box;transition:border-color .2s"
                       onfocus="this.style.borderColor='var(--primary)'"
                       onblur="this.style.borderColor='var(--border)'">
                <div id="nomeCount" style="font-size:11px;color:var(--text-muted);margin-top:4px;text-align:right">
                    <?= mb_strlen($dados['nome']) ?>/80
                </div>
            </div>

            <!-- Descrição -->
            <div style="margin-bottom:28px">
                <label style="display:block;font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted);margin-bottom:7px">
                    Descrição <span style="font-weight:400;text-transform:none;letter-spacing:0">(opcional)</span>
                </label>
                <textarea name="descricao" maxlength="255" rows="3"
                          placeholder="Breve descrição da categoria..."
                          style="width:100%;padding:10px 14px;border:1.5px solid var(--border);border-radius:10px;background:var(--body-bg);font-family:'Sora',sans-serif;font-size:13px;color:var(--text-main);outline:none;box-sizing:border-box;resize:vertical;transition:border-color .2s"
                          onfocus="this.style.borderColor='var(--primary)'"
                          onblur="this.style.borderColor='var(--border)'"><?= h($dados['descricao']) ?></textarea>
                <div id="descCount" style="font-size:11px;color:var(--text-muted);margin-top:4px;text-align:right">
                    <?= mb_strlen($dados['descricao']) ?>/255
                </div>
            </div>

            <!-- Ações -->
            <div style="display:flex;gap:10px;align-items:center">
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-floppy-disk"></i> Salvar Alterações
                </button>
                <a href="<?= BASE_URL ?>/categorias_servico/index.php" class="btn btn-secondary">
                    Cancelar
                </a>
                <?php if (empty($servicos) && pode('categorias_servico', 'excluir')): ?>
                    <a href="<?= BASE_URL ?>/categorias_servico/excluir.php?id=<?= $id ?>"
                       style="margin-left:auto"
                       class="btn"
                       onclick="return confirm('Tem certeza que deseja excluir esta categoria?')"
                       style="color:var(--danger);border-color:var(--danger)">
                        <i class="fa-solid fa-trash"></i> Excluir
                    </a>
                <?php endif; ?>
            </div>

        </form>
    </div>

    <!-- Painel lateral: serviços vinculados -->
    <div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden">
        <div style="padding:16px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between">
            <span style="font-size:12px;font-weight:700;text-transform:uppercase;letter-spacing:.6px;color:var(--text-muted)">
                Serviços Vinculados
            </span>
            <span style="font-size:11px;font-weight:600;padding:2px 8px;border-radius:20px;background:rgba(0,102,255,.08);color:var(--primary)">
                <?= count($servicos) ?>
            </span>
        </div>
        <?php if (empty($servicos)): ?>
            <div style="padding:28px 20px;text-align:center;color:var(--text-muted)">
                <i class="fa-solid fa-wrench" style="font-size:24px;display:block;margin-bottom:8px;opacity:.3"></i>
                <span style="font-size:12px">Nenhum serviço nesta categoria</span>
            </div>
        <?php else: ?>
            <div style="max-height:360px;overflow-y:auto">
                <?php foreach ($servicos as $sv): ?>
                    <div style="padding:10px 20px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;gap:10px">
                        <div>
                            <div style="font-size:13px;font-weight:600"><?= h($sv['nome']) ?></div>
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;flex-shrink:0">
                            <span style="font-size:10px;font-weight:600;padding:2px 7px;border-radius:20px;background:<?= $sv['ativo'] ? 'rgba(16,185,129,.12)' : 'rgba(107,114,153,.1)' ?>;color:<?= $sv['ativo'] ? 'var(--success)' : 'var(--text-muted)' ?>">
                                <?= $sv['ativo'] ? 'Ativo' : 'Inativo' ?>
                            </span>
                            <?php if (pode('servicos', 'editar')): ?>
                                <a href="<?= BASE_URL ?>/servicos/editar.php?id=<?= $sv['id'] ?>"
                                   style="color:var(--text-muted);font-size:11px"
                                   onmouseover="this.style.color='var(--primary)'"
                                   onmouseout="this.style.color='var(--text-muted)'"
                                   title="Editar serviço">
                                    <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div>

<?php
$scriptsExtras = '<script>
const nomeInput = document.querySelector("[name=nome]");
const descInput = document.querySelector("[name=descricao]");
const nomeCount = document.getElementById("nomeCount");
const descCount  = document.getElementById("descCount");
nomeInput.addEventListener("input", () => nomeCount.textContent = nomeInput.value.length + "/80");
descInput.addEventListener("input", () => descCount.textContent  = descInput.value.length + "/255");
</script>';
require_once dirname(__DIR__) . '/includes/footer.php';
?>
