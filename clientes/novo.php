<?php
/**
 * ============================================================
 *  DiTech — Clientes: Novo / Editar
 *  Arquivo: clientes/novo.php  (editar.php inclui este)
 * ============================================================
 */
require_once dirname(__DIR__) . '/middleware/session.php';

$editando = basename($_SERVER['PHP_SELF']) === 'editar.php';
$auth->exigirPermissao('clientes', $editando ? 'editar' : 'criar');

$paginaAtual  = 'clientes';
$tituloPagina = $editando ? 'Editar Cliente' : 'Novo Cliente';
$db           = getDB();
$erros        = [];
$cliente      = [
    'id'=>'','tipo'=>'PF','nome'=>'','cpf'=>'','rg'=>'','data_nascimento'=>'',
    'razao_social'=>'','nome_fantasia'=>'','cnpj'=>'','inscricao_estadual'=>'',
    'contato_responsavel'=>'','telefone'=>'','celular'=>'','email'=>'',
    'cep'=>'','logradouro'=>'','numero'=>'','complemento'=>'','bairro'=>'',
    'cidade'=>'','estado'=>'','observacoes'=>'','ativo'=>1,
];

// ── Carrega dados para edição ─────────────────────────────────
if ($editando) {
    $id = (int)input('id', 'GET', 0);
    $stmt = $db->prepare("SELECT * FROM clientes WHERE id = ?");
    $stmt->execute([$id]);
    $dados = $stmt->fetch();
    if (!$dados) { $auth->setFlash('erro','Cliente não encontrado.'); redirecionar('/clientes/index.php'); }
    $cliente = $dados;
}

// ── Processa formulário ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
        $erros[] = 'Token de segurança inválido. Recarregue a página.';
    } else {
        // Anti-duplicidade: bloqueia reenvio do mesmo formulário
        $formToken = $_POST['form_token'] ?? '';
        if (!empty($formToken) && isset($_SESSION['ultimo_form_token']) && $_SESSION['ultimo_form_token'] === $formToken) {
            redirecionar($editando ? '/clientes/ver.php?id=' . (int)input('id','GET',0) : '/clientes/index.php');
            exit;
        }
        $_SESSION['ultimo_form_token'] = $formToken;

        $tipo = input('tipo');
        $cliente = array_merge($cliente, [
            'tipo'               => $tipo,
            'nome'               => input('nome'),
            'cpf'  => preg_replace('/\D/','', input('cpf'))  ?: null,
            'rg'                 => input('rg'),
            'data_nascimento'    => (function() {
                $v = input('data_nascimento');
                if (!$v) return null;
                $d = DateTime::createFromFormat('d/m/Y', $v);
                return $d ? $d->format('Y-m-d') : null;
            })(),
            'razao_social'       => input('razao_social'),
            'nome_fantasia'      => input('nome_fantasia'),
            'cnpj'               => preg_replace('/\D/','', input('cnpj')) ?: null,
            'inscricao_estadual' => input('inscricao_estadual'),
            'contato_responsavel'=> input('contato_responsavel'),
            'telefone'           => preg_replace('/\D/','', input('telefone')),
            'celular'            => preg_replace('/\D/','', input('celular')),
            'email'              => input('email'),
            'cep'                => preg_replace('/\D/','', input('cep')),
            'logradouro'         => input('logradouro'),
            'numero'             => input('numero'),
            'complemento'        => input('complemento'),
            'bairro'             => input('bairro'),
            'cidade'             => input('cidade'),
            'estado'             => strtoupper(input('estado')),
            'observacoes'        => input('observacoes'),
            'ativo'              => (int)(bool)input('ativo'),
        ]);

        // Validações
        if ($tipo === 'PF') {
            if (empty($cliente['nome']))  $erros[] = 'O nome é obrigatório.';
            if (!empty($cliente['cpf']) && strlen($cliente['cpf']) !== 11) $erros[] = 'CPF inválido.';
        } else {
            if (empty($cliente['razao_social'])) $erros[] = 'A razão social é obrigatória.';
            if (!empty($cliente['cnpj']) && strlen($cliente['cnpj']) !== 14) $erros[] = 'CNPJ inválido.';
        }
        if (!empty($cliente['email']) && !filter_var($cliente['email'], FILTER_VALIDATE_EMAIL)) {
            $erros[] = 'E-mail inválido.';
        }

        // Unicidade CPF/CNPJ
        if (empty($erros)) {
            $campo = $tipo === 'PF' ? 'cpf' : 'cnpj';
            $val   = $tipo === 'PF' ? $cliente['cpf'] : $cliente['cnpj'];
            if (!empty($val)) {
                $q = $db->prepare("SELECT id FROM clientes WHERE {$campo} = ? AND id != ?");
                $q->execute([$val, $cliente['id'] ?: 0]);
                if ($q->fetch()) $erros[] = ($tipo==='PF'?'CPF':'CNPJ') . ' já cadastrado.';
            }
        }

        if (empty($erros)) {
            $campos = ['tipo','nome','cpf','rg','data_nascimento','razao_social','nome_fantasia',
                       'cnpj','inscricao_estadual','contato_responsavel','telefone','celular',
                       'email','cep','logradouro','numero','complemento','bairro','cidade',
                       'estado','observacoes','ativo'];

            if ($editando) {
                $set  = implode(', ', array_map(fn($c) => "{$c} = :{$c}", $campos));
                $sql  = "UPDATE clientes SET {$set} WHERE id = :id";
                $bind = array_combine(array_map(fn($c)=>':'.$c,$campos), array_map(fn($c)=>$cliente[$c]??null,$campos));
                $bind[':id'] = $cliente['id'];
                $db->prepare($sql)->execute($bind);
                $auth->setFlash('sucesso', 'Cliente atualizado com sucesso!');
                redirecionar('/clientes/ver.php?id=' . $cliente['id']);
                exit;
            } else {
                $cols  = implode(', ', $campos);
                $binds = implode(', ', array_map(fn($c)=>':'.$c, $campos));
                $sql   = "INSERT INTO clientes ({$cols}) VALUES ({$binds})";
                $bind  = array_combine(array_map(fn($c)=>':'.$c,$campos), array_map(fn($c)=>$cliente[$c]??null,$campos));
                $db->prepare($sql)->execute($bind);
                $novoId = $db->lastInsertId();
                $auth->setFlash('sucesso', 'Cliente cadastrado com sucesso!');
                redirecionar('/clientes/ver.php?id=' . $novoId);
                exit;
            }
        }
    }
}

$estados = ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG',
            'PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];

require_once dirname(__DIR__) . '/includes/header.php';
?>


    

<!-- ════════ PAGE HEADER ════════ -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);padding:28px 28px 0;margin-bottom:20px">
    <div class="page-header">
        <div>
            <div class="page-title">
                <i class="fa-solid <?= $editando ? 'fa-pen' : 'fa-user-plus' ?>" style="color:var(--primary);font-size:20px"></i>
                <?= $editando ? 'Editar Cliente' : 'Novo Cliente' ?>
            </div>
            <div class="page-subtitle"><?= $editando ? 'Atualize os dados do cliente' : 'Preencha os dados do novo cliente' ?></div>
        </div>
        <div class="page-actions">
            <a href="<?= BASE_URL ?>/clientes/index.php" class="btn btn-outline">
                <i class="fa-solid fa-arrow-left"></i> Voltar
            </a>
        </div>
    </div>
</div>

<!-- ════════ ERROS ════════ -->
<?php if ($erros): ?>
<div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:14px 18px;margin-bottom:20px">
    <?php foreach ($erros as $e): ?>
    <div style="color:#DC2626;font-size:13px;font-weight:500;display:flex;align-items:center;gap:8px;margin-bottom:4px">
        <i class="fa-solid fa-circle-xmark"></i> <?= htmlspecialchars($e) ?>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- ════════ FORMULÁRIO (card arredondado) ════════ -->
<form method="POST" id="formCliente">
<?php
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
<input type="hidden" name="form_token" value="<?= bin2hex(random_bytes(16)) ?>">

<!-- Tipo de pessoa -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden;margin-bottom:20px">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg)">
        <div style="font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
            <i class="fa-solid fa-id-card" style="color:var(--primary)"></i>
            Tipo de Cadastro
        </div>
    </div>
    <div style="padding:20px 22px">
        <div style="display:flex;gap:12px">
            <label style="flex:1;display:flex;align-items:center;gap:12px;padding:14px 18px;border:2px solid <?= $cliente['tipo']==='PF'?'var(--primary)':'var(--border)' ?>;border-radius:12px;cursor:pointer;transition:all .2s" id="lblPF">
                <input type="radio" name="tipo" value="PF" <?= $cliente['tipo']==='PF'?'checked':'' ?> style="accent-color:var(--primary);width:16px;height:16px" onchange="trocarTipo('PF')">
                <div>
                    <div style="font-size:14px;font-weight:700;color:var(--text-main)">Pessoa Física</div>
                    <div style="font-size:11px;color:var(--text-muted)">CPF, RG, data de nascimento</div>
                </div>
            </label>
            <label style="flex:1;display:flex;align-items:center;gap:12px;padding:14px 18px;border:2px solid <?= $cliente['tipo']==='PJ'?'var(--primary)':'var(--border)' ?>;border-radius:12px;cursor:pointer;transition:all .2s" id="lblPJ">
                <input type="radio" name="tipo" value="PJ" <?= $cliente['tipo']==='PJ'?'checked':'' ?> style="accent-color:var(--primary);width:16px;height:16px" onchange="trocarTipo('PJ')">
                <div>
                    <div style="font-size:14px;font-weight:700;color:var(--text-main)">Pessoa Jurídica</div>
                    <div style="font-size:11px;color:var(--text-muted)">CNPJ, razão social, nome fantasia</div>
                </div>
            </label>
        </div>
    </div>
</div>

<!-- Dados Pessoais / Empresariais -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden;margin-bottom:20px">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg)">
        <div style="font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
            <i class="fa-solid fa-user" style="color:var(--primary)"></i>
            <span id="tituloSecaoDados">Dados Pessoais</span>
        </div>
    </div>
    <div style="padding:22px">

        <!-- PF -->
        <div id="secaoPF" style="display:<?= $cliente['tipo']==='PF'?'block':'none' ?>">
            <div style="display:grid;grid-template-columns:1fr 180px 140px;gap:16px;margin-bottom:16px">
                <div class="form-group" style="margin:0">
                    <label class="form-label">Nome Completo *</label>
                    <input type="text" name="nome" class="form-control" value="<?= htmlspecialchars($cliente['nome']) ?>" placeholder="Nome completo">
                </div>
                <div class="form-group" style="margin:0">
                    <label class="form-label">CPF</label>
                    <input type="text" name="cpf" id="campoCPF" class="form-control" value="<?= htmlspecialchars(formatarCPF($cliente['cpf'])) ?>" placeholder="000.000.000-00" maxlength="14">
                </div>
                <div class="form-group" style="margin:0">
                    <label class="form-label">RG</label>
                    <input type="text" name="rg" class="form-control" value="<?= htmlspecialchars($cliente['rg']) ?>" placeholder="00.000.000-0">
                </div>
            </div>
            <div style="display:grid;grid-template-columns:160px 1fr;gap:16px">
                <div class="form-group" style="margin:0">
                    <label class="form-label">Data de Nascimento</label>
                    <input type="text" name="data_nascimento" class="form-control"
                           value="<?= $cliente['data_nascimento'] ? date('d/m/Y', strtotime($cliente['data_nascimento'])) : '' ?>"
                           placeholder="dd/mm/aaaa" maxlength="10">
                </div>
            </div>
        </div>

        <!-- PJ -->
        <div id="secaoPJ" style="display:<?= $cliente['tipo']==='PJ'?'block':'none' ?>">
            <div style="display:grid;grid-template-columns:1fr 200px;gap:16px;margin-bottom:16px">
                <div class="form-group" style="margin:0">
                    <label class="form-label">Razão Social *</label>
                    <input type="text" name="razao_social" class="form-control" value="<?= htmlspecialchars($cliente['razao_social']) ?>" placeholder="Razão Social da empresa">
                </div>
                <div class="form-group" style="margin:0">
                    <label class="form-label">CNPJ</label>
                    <input type="text" name="cnpj" id="campoCNPJ" class="form-control" value="<?= htmlspecialchars(formatarCNPJ($cliente['cnpj'])) ?>" placeholder="00.000.000/0000-00" maxlength="18">
                </div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 200px 200px;gap:16px">
                <div class="form-group" style="margin:0">
                    <label class="form-label">Nome Fantasia</label>
                    <input type="text" name="nome_fantasia" class="form-control" value="<?= htmlspecialchars($cliente['nome_fantasia']) ?>" placeholder="Nome fantasia">
                </div>
                <div class="form-group" style="margin:0">
                    <label class="form-label">Inscrição Estadual</label>
                    <input type="text" name="inscricao_estadual" class="form-control" value="<?= htmlspecialchars($cliente['inscricao_estadual']) ?>">
                </div>
                <div class="form-group" style="margin:0">
                    <label class="form-label">Contato Responsável</label>
                    <input type="text" name="contato_responsavel" class="form-control" value="<?= htmlspecialchars($cliente['contato_responsavel']) ?>" placeholder="Nome do responsável">
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Contato -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden;margin-bottom:20px">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg)">
        <div style="font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
            <i class="fa-solid fa-phone" style="color:var(--primary)"></i>
            Contato
        </div>
    </div>
    <div style="padding:22px">
        <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px">
            <div class="form-group" style="margin:0">
                <label class="form-label">Telefone</label>
                <input type="text" name="telefone" id="campoTelefone" class="form-control" value="<?= htmlspecialchars(formatarTelefone($cliente['telefone'])) ?>" placeholder="(00) 0000-0000" maxlength="15">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Celular / WhatsApp</label>
                <input type="text" name="celular" id="campoCelular" class="form-control" value="<?= htmlspecialchars(formatarTelefone($cliente['celular'])) ?>" placeholder="(00) 00000-0000" maxlength="16">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">E-mail</label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($cliente['email']) ?>" placeholder="email@exemplo.com.br">
            </div>
        </div>
    </div>
</div>

<!-- Endereço -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden;margin-bottom:20px">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg)">
        <div style="font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
            <i class="fa-solid fa-location-dot" style="color:var(--primary)"></i>
            Endereço
        </div>
    </div>
    <div style="padding:22px">
        <div style="display:grid;grid-template-columns:140px 1fr 80px;gap:16px;margin-bottom:16px">
            <div class="form-group" style="margin:0">
                <label class="form-label">CEP</label>
                <div style="position:relative">
                    <input type="text" name="cep" id="campoCEP" class="form-control" value="<?= htmlspecialchars(formatarCEP($cliente['cep'])) ?>" placeholder="00000-000" maxlength="9">
                    <div id="cepSpinner" style="display:none;position:absolute;right:10px;top:50%;transform:translateY(-50%)">
                        <i class="fa-solid fa-circle-notch fa-spin" style="color:var(--primary);font-size:13px"></i>
                    </div>
                </div>
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Logradouro</label>
                <input type="text" name="logradouro" id="campoLogradouro" class="form-control" value="<?= htmlspecialchars($cliente['logradouro']) ?>" placeholder="Rua, Avenida, Travessa...">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Número</label>
                <input type="text" name="numero" class="form-control" value="<?= htmlspecialchars($cliente['numero']) ?>" placeholder="Nº">
            </div>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr 80px;gap:16px">
            <div class="form-group" style="margin:0">
                <label class="form-label">Complemento</label>
                <input type="text" name="complemento" class="form-control" value="<?= htmlspecialchars($cliente['complemento']) ?>" placeholder="Apto, Sala...">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Bairro</label>
                <input type="text" name="bairro" id="campoBairro" class="form-control" value="<?= htmlspecialchars($cliente['bairro']) ?>">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">Cidade</label>
                <input type="text" name="cidade" id="campoCidade" class="form-control" value="<?= htmlspecialchars($cliente['cidade']) ?>">
            </div>
            <div class="form-group" style="margin:0">
                <label class="form-label">UF</label>
                <select name="estado" id="campoEstado" class="form-control">
                    <option value="">—</option>
                    <?php foreach ($estados as $uf): ?>
                    <option value="<?= $uf ?>" <?= $cliente['estado']===$uf?'selected':'' ?>><?= $uf ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    </div>
</div>

<!-- Observações + Status -->
<div style="background:var(--card-bg);border-radius:20px;border:1px solid var(--border);box-shadow:var(--shadow-md);overflow:hidden;margin-bottom:24px">
    <div style="padding:16px 22px;border-bottom:1px solid var(--border);background:var(--body-bg)">
        <div style="font-size:13px;font-weight:700;color:var(--text-main);display:flex;align-items:center;gap:8px">
            <i class="fa-solid fa-note-sticky" style="color:var(--primary)"></i>
            Observações e Status
        </div>
    </div>
    <div style="padding:22px;display:grid;grid-template-columns:1fr 200px;gap:20px;align-items:start">
        <div class="form-group" style="margin:0">
            <label class="form-label">Observações</label>
            <textarea name="observacoes" class="form-control" rows="3" placeholder="Informações adicionais sobre o cliente..."><?= htmlspecialchars($cliente['observacoes']) ?></textarea>
        </div>
        <div>
            <label class="form-label">Status</label>
            <label style="display:flex;align-items:center;gap:12px;padding:14px;border:1.5px solid var(--border);border-radius:12px;cursor:pointer">
                <input type="checkbox" name="ativo" value="1" <?= $cliente['ativo']?'checked':'' ?> style="accent-color:var(--primary);width:18px;height:18px">
                <div>
                    <div style="font-size:13px;font-weight:600;color:var(--text-main)">Cliente Ativo</div>
                    <div style="font-size:11px;color:var(--text-muted)">Aparece nas buscas e OS</div>
                </div>
            </label>
        </div>
    </div>
</div>

<!-- Botões -->
<div style="display:flex;gap:12px;justify-content:flex-end">
    <a href="<?= BASE_URL ?>/clientes/index.php" class="btn btn-outline">
        <i class="fa-solid fa-xmark"></i> Cancelar
    </a>
    <button type="submit" class="btn btn-primary" id="btnSalvar">
        <i class="fa-solid fa-floppy-disk"></i>
        <?= $editando ? 'Salvar Alterações' : 'Cadastrar Cliente' ?>
    </button>
</div>

</form>

<?php
// Funções de formatação para exibição
function formatarCPF(?string $v): string {
    $v = preg_replace('/\D/','',$v??'');
    if (strlen($v)===11) return substr($v,0,3).'.'.substr($v,3,3).'.'.substr($v,6,3).'-'.substr($v,9,2);
    return $v;
}
function formatarCNPJ(?string $v): string {
    $v = preg_replace('/\D/','',$v??'');
    if (strlen($v)===14) return substr($v,0,2).'.'.substr($v,2,3).'.'.substr($v,5,3).'/'.substr($v,8,4).'-'.substr($v,12,2);
    return $v;
}
function formatarTelefone(?string $v): string {
    $v = preg_replace('/\D/','',$v??'');
    if (strlen($v)===11) return '('.substr($v,0,2).') '.substr($v,2,5).'-'.substr($v,7,4);
    if (strlen($v)===10) return '('.substr($v,0,2).') '.substr($v,2,4).'-'.substr($v,6,4);
    return $v;
}
function formatarCEP(?string $v): string {
    $v = preg_replace('/\D/','',$v??'');
    if (strlen($v)===8) return substr($v,0,5).'-'.substr($v,5,3);
    return $v;
}

$scriptsExtras = '
<script>
const BASE_URL = "' . BASE_URL . '";

function trocarTipo(tipo) {
    document.getElementById("secaoPF").style.display = tipo==="PF" ? "block" : "none";
    document.getElementById("secaoPJ").style.display = tipo==="PJ" ? "block" : "none";
    document.getElementById("tituloSecaoDados").textContent = tipo==="PF" ? "Dados Pessoais" : "Dados Empresariais";
    document.getElementById("lblPF").style.borderColor = tipo==="PF" ? "var(--primary)" : "var(--border)";
    document.getElementById("lblPJ").style.borderColor = tipo==="PJ" ? "var(--primary)" : "var(--border)";
}

// ── Máscara CPF ──────────────────────────────────────────────
document.getElementById("campoCPF")?.addEventListener("input", function() {
    let v = this.value.replace(/\D/g,"").slice(0,11);
    if (v.length>9) v = v.replace(/(\d{3})(\d{3})(\d{3})(\d{0,2})/,"$1.$2.$3-$4");
    else if (v.length>6) v = v.replace(/(\d{3})(\d{3})(\d{0,3})/,"$1.$2.$3");
    else if (v.length>3) v = v.replace(/(\d{3})(\d{0,3})/,"$1.$2");
    this.value = v;
});

// ── Máscara CNPJ ─────────────────────────────────────────────
document.getElementById("campoCNPJ")?.addEventListener("input", function() {
    let v = this.value.replace(/\D/g,"").slice(0,14);
    if (v.length>12) v = v.replace(/(\d{2})(\d{3})(\d{3})(\d{4})(\d{0,2})/,"$1.$2.$3/$4-$5");
    else if (v.length>8) v = v.replace(/(\d{2})(\d{3})(\d{3})(\d{0,4})/,"$1.$2.$3/$4");
    else if (v.length>5) v = v.replace(/(\d{2})(\d{3})(\d{0,3})/,"$1.$2.$3");
    else if (v.length>2) v = v.replace(/(\d{2})(\d{0,3})/,"$1.$2");
    this.value = v;
});

// ── Máscara Telefone ─────────────────────────────────────────
function mascaraTelefone(el) {
    el.addEventListener("input", function() {
        let v = this.value.replace(/\D/g,"").slice(0,11);
        if (v.length>6) v = v.length===11
            ? v.replace(/(\d{2})(\d{5})(\d{4})/,"($1) $2-$3")
            : v.replace(/(\d{2})(\d{4})(\d{0,4})/,"($1) $2-$3");
        else if (v.length>2) v = v.replace(/(\d{2})(\d{0,5})/,"($1) $2");
        this.value = v;
    });
}
mascaraTelefone(document.getElementById("campoTelefone"));
mascaraTelefone(document.getElementById("campoCelular"));

// ── Máscara CEP + busca automática ───────────────────────────
document.getElementById("campoCEP").addEventListener("input", function() {
    let v = this.value.replace(/\D/g,"").slice(0,8);
    if (v.length>5) v = v.replace(/(\d{5})(\d{0,3})/,"$1-$2");
    this.value = v;
    if (v.replace("-","").length===8) buscarCEP(v.replace("-",""));
});

function buscarCEP(cep) {
    document.getElementById("cepSpinner").style.display = "block";
    fetch(BASE_URL + "/ajax/busca_cep.php?cep=" + cep)
    .then(r => r.json())
    .then(d => {
        document.getElementById("cepSpinner").style.display = "none";
        if (d.erro) return;
        document.getElementById("campoLogradouro").value = d.logradouro;
        document.getElementById("campoBairro").value     = d.bairro;
        document.getElementById("campoCidade").value     = d.cidade;
        document.getElementById("campoEstado").value     = d.estado;
        document.querySelector("[name=complemento]").value = d.complemento || "";
        document.querySelector("[name=numero]").focus();
    })
    .catch(() => { document.getElementById("cepSpinner").style.display = "none"; });
}
</script>';

require_once dirname(__DIR__) . '/includes/footer.php';
?>