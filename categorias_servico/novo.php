<?php
require_once dirname(__DIR__) . '/middleware/session.php';
$auth->exigirPermissao('categorias_servico', 'criar');
$paginaAtual  = 'categorias_servico';
$tituloPagina = 'Nova Categoria de Serviço';
$db = getDB();

$erros = [];
$dados = ['nome' => '', 'descricao' => ''];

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
        // Verificar duplicidade
        $stmtChk = $db->prepare("SELECT id FROM categorias_servico WHERE nome = :nome");
        $stmtChk->execute([':nome' => $dados['nome']]);
        if ($stmtChk->fetchColumn()) {
            $erros[] = 'Já existe uma categoria com este nome.';
        }
    }

    if (empty($erros)) {
        $stmt = $db->prepare("INSERT INTO categorias_servico (nome, descricao) VALUES (:nome, :descricao)");
        $stmt->execute([
            ':nome'     => $dados['nome'],
            ':descricao' => $dados['descricao'] ?: null,
        ]);
        $_SESSION['toast'] = ['tipo' => 'sucesso', 'msg' => 'Categoria criada com sucesso!'];
        header('Location: ' . BASE_URL . '/categorias_servico/index.php');
        exit;
    }
}

require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- Cabeçalho -->

    <div class="page-header">
        <div>
            <div class="page-title">Nova Categoria</div>
            <div class="page-subtitle">Cadastrar nova categoria de serviço</div>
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

<!-- Formulário -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px;max-width:640px">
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
        <div style="display:flex;gap:10px">
            <button type="submit" class="btn btn-primary">
                <i class="fa-solid fa-floppy-disk"></i> Salvar Categoria
            </button>
            <a href="<?= BASE_URL ?>/categorias_servico/index.php" class="btn btn-secondary">
                Cancelar
            </a>
        </div>

    </form>
</div>

<?php
$scriptsExtras = '<script>
const nomeInput = document.querySelector("[name=nome]");
const descInput = document.querySelector("[name=descricao]");
const nomeCount = document.getElementById("nomeCount");
const descCount = document.getElementById("descCount");
nomeInput.addEventListener("input", () => nomeCount.textContent = nomeInput.value.length + "/80");
descInput.addEventListener("input", () => descCount.textContent = descInput.value.length + "/255");
</script>';
require_once dirname(__DIR__) . '/includes/footer.php';
?>
