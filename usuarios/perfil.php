<?php
/**
 * ============================================================
 *  DiTech — Perfil do Usuário
 *  Arquivo: usuarios/perfil.php
 * ============================================================
 */
require_once dirname(__DIR__) . '/middleware/session.php';

$paginaAtual  = 'usuarios';
$tituloPagina = 'Meu Perfil';
$db           = getDB();
$uid          = $auth->getId();
$erros        = [];
$sucessos     = [];

// ── Carrega dados completos do usuário ────────────────────────
$usuario = $db->prepare("SELECT * FROM usuarios WHERE id = ?");
$usuario->execute([$uid]);
$usuario = $usuario->fetch();

if (!$usuario) {
    $auth->setFlash('erro', 'Usuário não encontrado.');
    redirecionar('/dashboard.php');
}

// ── Estatísticas rápidas ──────────────────────────────────────
$statsOS = $db->prepare("
    SELECT
        COUNT(*) AS total,
        COUNT(CASE WHEN status = 'aberta'       THEN 1 END) AS abertas,
        COUNT(CASE WHEN status = 'concluida'    THEN 1 END) AS concluidas,
        COUNT(CASE WHEN DATE(criado_em) = CURDATE() THEN 1 END) AS hoje
    FROM ordens_servico WHERE usuario_abertura_id = ?
");
$statsOS->execute([$uid]);
$statsOS = $statsOS->fetch();

$statsVendas = $db->prepare("
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(valor_total),0) AS faturamento,
        COUNT(CASE WHEN DATE(data_venda) = CURDATE() THEN 1 END) AS hoje
    FROM vendas WHERE usuario_id = ? AND status NOT IN ('cancelada','rascunho')
");
$statsVendas->execute([$uid]);
$statsVendas = $statsVendas->fetch();

// ── Últimos acessos ───────────────────────────────────────────
$ultimosAcessos = $db->prepare("
    SELECT criado_em, ip, acao, detalhes
    FROM log_acesso
    WHERE usuario_id = ?
    ORDER BY criado_em DESC
    LIMIT 5
");

$ultimosAcessos->execute([$uid]);
$ultimosAcessos = $ultimosAcessos->fetchAll();

// ── Processa formulários ──────────────────────────────────────
$aba = input('aba', 'POST', '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$auth->validarCSRF($_POST['csrf_token'] ?? '')) {
        $erros[] = 'Token de segurança inválido.';
    } else {

        // ── Aba: Dados pessoais ───────────────────────────────
        if ($aba === 'dados') {
            $nome  = trim(input('nome'));
            $email = trim(input('email'));

            if (empty($nome))  $erros[] = 'O nome é obrigatório.';
            if (empty($email)) $erros[] = 'O e-mail é obrigatório.';
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $erros[] = 'E-mail inválido.';

            // Verifica e-mail duplicado
            if (empty($erros)) {
                $dup = $db->prepare("SELECT id FROM usuarios WHERE email = ? AND id != ?");
                $dup->execute([$email, $uid]);
                if ($dup->fetch()) $erros[] = 'Este e-mail já está em uso por outro usuário.';
            }

            if (empty($erros)) {
                $db->prepare("UPDATE usuarios SET nome = ?, email = ?, atualizado_em = NOW() WHERE id = ?")
                   ->execute([$nome, $email, $uid]);
                $sucessos[] = 'Dados atualizados com sucesso!';
                // Recarrega usuário
                $usuario = $db->prepare("SELECT * FROM usuarios WHERE id = ?");
                $usuario->execute([$uid]);
                $usuario = $usuario->fetch();
            }
        }

        // ── Aba: Alterar senha ────────────────────────────────
        if ($aba === 'senha') {
            $senhaAtual = input('senha_atual');
            $novaSenha  = input('nova_senha');
            $confirmar  = input('confirmar_senha');

            if (empty($senhaAtual)) $erros[] = 'Informe a senha atual.';
            if (empty($novaSenha))  $erros[] = 'Informe a nova senha.';
            if (strlen($novaSenha) < 6) $erros[] = 'A nova senha deve ter pelo menos 6 caracteres.';
            if ($novaSenha !== $confirmar) $erros[] = 'As senhas não coincidem.';

            if (empty($erros)) {
                if (!password_verify($senhaAtual, $usuario['senha'])) {
                    $erros[] = 'Senha atual incorreta.';
                } else {
                    $hash = password_hash($novaSenha, PASSWORD_DEFAULT);
                    $db->prepare("UPDATE usuarios SET senha = ?, atualizado_em = NOW() WHERE id = ?")
                       ->execute([$hash, $uid]);
                    $sucessos[] = 'Senha alterada com sucesso!';
                }
            }
        }
    }
}

// Iniciais para avatar
$iniciais = $auth->getIniciais();
$perfil   = $auth->getPerfil();

require_once dirname(__DIR__) . '/includes/header.php';
?>

<!-- ════════ PAGE HEADER ════════ -->
<div class="page-header">
    <div>
        <div class="page-title">
            <i class="fa-solid fa-circle-user" style="color:var(--primary)"></i>
            Meu Perfil
        </div>
        <div class="page-subtitle">Gerencie suas informações pessoais e segurança</div>
    </div>
</div>

<?php if ($erros): ?>
<div class="alert alert-danger" style="margin-bottom:20px">
    <i class="fa-solid fa-triangle-exclamation"></i>
    <div><?php foreach ($erros as $e): ?><div><?= h($e) ?></div><?php endforeach ?></div>
    <button class="alert-close" onclick="this.parentElement.remove()"><i class="fa-solid fa-xmark"></i></button>
</div>
<?php endif ?>

<?php if ($sucessos): ?>
<div class="alert alert-success" style="margin-bottom:20px">
    <i class="fa-solid fa-circle-check"></i>
    <div><?php foreach ($sucessos as $s): ?><div><?= h($s) ?></div><?php endforeach ?></div>
    <button class="alert-close" onclick="this.parentElement.remove()"><i class="fa-solid fa-xmark"></i></button>
</div>
<?php endif ?>

<div style="display:grid;grid-template-columns:300px 1fr;gap:20px;align-items:start">

<!-- ════════ COLUNA ESQUERDA: Avatar + Info ════════ -->
<div style="display:flex;flex-direction:column;gap:16px">

    <!-- Card Avatar -->
    <div class="card">
        <div class="card-body" style="text-align:center;padding:32px 22px">
            <div style="width:88px;height:88px;border-radius:50%;background:linear-gradient(135deg,var(--primary),var(--accent));display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:32px;font-weight:800;color:white;box-shadow:0 8px 24px rgba(0,102,255,.3)">
                <?= h($iniciais) ?>
            </div>
            <div style="font-size:18px;font-weight:800;color:var(--text-main);margin-bottom:4px"><?= h($usuario['nome']) ?></div>
            <div style="margin-bottom:12px">
                <span class="badge-status badge-primary" style="font-size:12px"><?= h($perfil) ?></span>
            </div>
            <div style="font-size:12px;color:var(--text-muted);margin-bottom:4px">
                <i class="fa-solid fa-envelope" style="margin-right:6px"></i><?= h($usuario['email']) ?>
            </div>
            <div style="font-size:12px;color:var(--text-muted)">
                <i class="fa-solid fa-calendar" style="margin-right:6px"></i>
                Desde <?= date('d/m/Y', strtotime($usuario['criado_em'])) ?>
            </div>
            <div style="margin-top:12px;display:flex;align-items:center;justify-content:center;gap:6px;font-size:12px;color:var(--success)">
                <span class="pulse-dot"></span> Ativo
            </div>
        </div>
    </div>

    <!-- Card Estatísticas OS -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-screwdriver-wrench"></i> Ordens de Serviço</div>
        </div>
        <div class="card-body" style="padding:16px 22px">
            <?php foreach ([
                ['Total abertas por mim', $statsOS['total'],     'var(--primary)'],
                ['Em aberto',             $statsOS['abertas'],   'var(--warning)'],
                ['Concluídas',            $statsOS['concluidas'],'var(--success)'],
                ['Abertas hoje',          $statsOS['hoje'],      'var(--info)'],
            ] as [$lbl, $val, $cor]): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--border)">
                <span style="font-size:12px;color:var(--text-muted)"><?= $lbl ?></span>
                <span style="font-size:15px;font-weight:800;color:<?= $cor ?>"><?= (int)$val ?></span>
            </div>
            <?php endforeach ?>
        </div>
    </div>

    <!-- Card Estatísticas Vendas -->
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-cash-register"></i> Vendas</div>
        </div>
        <div class="card-body" style="padding:16px 22px">
            <?php foreach ([
                ['Total de vendas',   (int)$statsVendas['total'],              'var(--primary)', false],
                ['Faturamento total', moeda($statsVendas['faturamento']),       'var(--success)', true],
                ['Vendas hoje',       (int)$statsVendas['hoje'],               'var(--info)',    false],
            ] as [$lbl, $val, $cor, $str]): ?>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:8px 0;border-bottom:1px solid var(--border)">
                <span style="font-size:12px;color:var(--text-muted)"><?= $lbl ?></span>
                <span style="font-size:<?= $str ? '13px' : '15px' ?>;font-weight:800;color:<?= $cor ?>"><?= $val ?></span>
            </div>
            <?php endforeach ?>
        </div>
    </div>

    <!-- Card Últimos Acessos -->
    <?php if (!empty($ultimosAcessos)): ?>
    <div class="card">
        <div class="card-header">
            <div class="card-title"><i class="fa-solid fa-shield-halved"></i> Últimos Acessos</div>
        </div>
        <div class="card-body" style="padding:0">
            <?php foreach ($ultimosAcessos as $acesso): ?>
            <div style="padding:10px 22px;border-bottom:1px solid var(--border);font-size:12px">
                <div style="font-weight:600;color:var(--text-main)"><?= date('d/m/Y H:i', strtotime($acesso['criado_em'])) ?></div>
                <div style="color:var(--text-muted)">
                    <i class="fa-solid fa-location-dot" style="margin-right:4px"></i><?= h($acesso['ip'] ?? '—') ?>
                    &nbsp;·&nbsp;
                    <i class="fa-solid fa-tag" style="margin-right:4px"></i><?= h($acesso['acao'] ?? '—') ?>
                </div>
            </div>
            <?php endforeach ?>
        </div>
    </div>
    <?php endif ?>

</div>

<!-- ════════ COLUNA DIREITA: Formulários ════════ -->
<div style="display:flex;flex-direction:column;gap:20px">

    <!-- Abas -->
    <div style="display:flex;gap:4px;background:var(--card-bg);border:1px solid var(--border);border-radius:14px;padding:6px;box-shadow:var(--shadow-sm)">
        <button type="button" onclick="trocarAba('dados')" id="btnAbaDados"
            style="flex:1;padding:10px;border-radius:10px;border:none;cursor:pointer;font-family:'Sora',sans-serif;font-size:13px;font-weight:600;transition:all .2s;background:var(--primary);color:white">
            <i class="fa-solid fa-user"></i> Dados Pessoais
        </button>
        <button type="button" onclick="trocarAba('senha')" id="btnAbaSenha"
            style="flex:1;padding:10px;border-radius:10px;border:none;cursor:pointer;font-family:'Sora',sans-serif;font-size:13px;font-weight:600;transition:all .2s;background:transparent;color:var(--text-muted)">
            <i class="fa-solid fa-lock"></i> Alterar Senha
        </button>
    </div>

    <!-- ── Formulário: Dados Pessoais ── -->
    <div id="abaDados">
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-user"></i> Informações Pessoais</div>
            </div>
            <div class="card-body">
                <form method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="aba" value="dados">

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px">
                        <div class="form-group" style="margin:0">
                            <label class="form-label">Nome Completo *</label>
                            <input type="text" name="nome" class="form-control"
                                   value="<?= h($usuario['nome']) ?>"
                                   placeholder="Seu nome completo" required>
                        </div>
                        <div class="form-group" style="margin:0">
                            <label class="form-label">E-mail *</label>
                            <input type="email" name="email" class="form-control"
                                   value="<?= h($usuario['email']) ?>"
                                   placeholder="seu@email.com" required
                                   style="text-transform:lowercase">
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:20px">
                        <div class="form-group" style="margin:0">
                            <label class="form-label">Perfil de Acesso</label>
                            <input type="text" class="form-control" value="<?= h($perfil) ?>" disabled
                                   style="opacity:.6;cursor:not-allowed">
                            <div style="font-size:11px;color:var(--text-muted);margin-top:4px">
                                <i class="fa-solid fa-info-circle"></i> Apenas administradores podem alterar o perfil.
                            </div>
                        </div>
                        <div class="form-group" style="margin:0">
                            <label class="form-label">Membro desde</label>
                            <input type="text" class="form-control"
                                   value="<?= date('d/m/Y', strtotime($usuario['criado_em'])) ?>" disabled
                                   style="opacity:.6;cursor:not-allowed">
                        </div>
                    </div>

                    <div style="display:flex;justify-content:flex-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-floppy-disk"></i> Salvar Alterações
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- ── Formulário: Alterar Senha ── -->
    <div id="abaSenha" style="display:none">
        <div class="card">
            <div class="card-header">
                <div class="card-title"><i class="fa-solid fa-lock"></i> Alterar Senha</div>
            </div>
            <div class="card-body">

                <!-- Dicas de segurança -->
                <div style="background:rgba(0,102,255,.05);border:1px solid rgba(0,102,255,.15);border-radius:10px;padding:14px 16px;margin-bottom:20px;font-size:12px;color:var(--text-muted)">
                    <div style="font-weight:700;color:var(--primary);margin-bottom:6px"><i class="fa-solid fa-shield-check"></i> Dicas para uma senha segura</div>
                    <div>• Mínimo de 6 caracteres</div>
                    <div>• Misture letras maiúsculas, minúsculas e números</div>
                    <div>• Evite informações pessoais como datas e nomes</div>
                </div>

                <form method="POST">
                    <?= csrfField() ?>
                    <input type="hidden" name="aba" value="senha">

                    <div class="form-group">
                        <label class="form-label">Senha Atual *</label>
                        <div style="position:relative">
                            <input type="password" name="senha_atual" id="campoSenhaAtual" class="form-control"
                                   placeholder="Digite sua senha atual"
                                   style="text-transform:none;padding-right:44px" required>
                            <button type="button" onclick="toggleSenha('campoSenhaAtual','iconeSenhaAtual')"
                                style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--text-muted);font-size:15px">
                                <i class="fa-solid fa-eye" id="iconeSenhaAtual"></i>
                            </button>
                        </div>
                    </div>

                    <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px">
                        <div class="form-group" style="margin:0">
                            <label class="form-label">Nova Senha *</label>
                            <div style="position:relative">
                                <input type="password" name="nova_senha" id="campoNovaSenha" class="form-control"
                                       placeholder="Mínimo 6 caracteres"
                                       style="text-transform:none;padding-right:44px"
                                       oninput="verificarForca(this.value)"
                                       required minlength="6">
                                <button type="button" onclick="toggleSenha('campoNovaSenha','iconeNovaSenha')"
                                    style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--text-muted);font-size:15px">
                                    <i class="fa-solid fa-eye" id="iconeNovaSenha"></i>
                                </button>
                            </div>
                            <!-- Barra de força -->
                            <div style="margin-top:8px">
                                <div style="height:4px;border-radius:4px;background:var(--border);overflow:hidden">
                                    <div id="barraForca" style="height:100%;width:0%;border-radius:4px;transition:all .3s"></div>
                                </div>
                                <div id="labelForca" style="font-size:10px;font-weight:600;margin-top:4px;color:var(--text-muted)"></div>
                            </div>
                        </div>
                        <div class="form-group" style="margin:0">
                            <label class="form-label">Confirmar Nova Senha *</label>
                            <div style="position:relative">
                                <input type="password" name="confirmar_senha" id="campoConfirmar" class="form-control"
                                       placeholder="Repita a nova senha"
                                       style="text-transform:none;padding-right:44px"
                                       oninput="verificarMatch()"
                                       required>
                                <button type="button" onclick="toggleSenha('campoConfirmar','iconeConfirmar')"
                                    style="position:absolute;right:12px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;color:var(--text-muted);font-size:15px">
                                    <i class="fa-solid fa-eye" id="iconeConfirmar"></i>
                                </button>
                            </div>
                            <div id="matchLabel" style="font-size:10px;font-weight:600;margin-top:4px"></div>
                        </div>
                    </div>

                    <div style="display:flex;justify-content:flex-end;margin-top:20px">
                        <button type="submit" class="btn btn-primary">
                            <i class="fa-solid fa-key"></i> Alterar Senha
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

</div><!-- /coluna direita -->
</div><!-- /grid -->

<?php
$scriptsExtras = '<script>

// ── Abas ────────────────────────────────────────────────────
function trocarAba(aba) {
    const abas   = ["dados","senha"];
    const btns   = { dados:"btnAbaDados", senha:"btnAbaSenha" };
    abas.forEach(a => {
        document.getElementById("aba" + a.charAt(0).toUpperCase() + a.slice(1)).style.display = a === aba ? "block" : "none";
        const btn = document.getElementById(btns[a]);
        btn.style.background = a === aba ? "var(--primary)" : "transparent";
        btn.style.color      = a === aba ? "white"          : "var(--text-muted)";
    });
}

// ── Abre aba correta se houve POST com erro ────────────────
<?php if (in_array($aba, ["senha"])): ?>
trocarAba("<?= $aba ?>");
<?php endif ?>

// ── Mostrar/ocultar senha ────────────────────────────────────
function toggleSenha(campoId, iconeId) {
    const campo = document.getElementById(campoId);
    const icone = document.getElementById(iconeId);
    if (campo.type === "password") {
        campo.type = "text";
        icone.classList.replace("fa-eye","fa-eye-slash");
    } else {
        campo.type = "password";
        icone.classList.replace("fa-eye-slash","fa-eye");
    }
}

// ── Força da senha ───────────────────────────────────────────
function verificarForca(v) {
    let forca = 0;
    if (v.length >= 6)  forca++;
    if (v.length >= 10) forca++;
    if (/[A-Z]/.test(v)) forca++;
    if (/[0-9]/.test(v)) forca++;
    if (/[^A-Za-z0-9]/.test(v)) forca++;

    const cores  = ["#EF4444","#F59E0B","#F59E0B","#10B981","#10B981"];
    const labels = ["Muito fraca","Fraca","Razoável","Forte","Muito forte"];
    const pct    = Math.round((forca / 5) * 100);

    document.getElementById("barraForca").style.width      = pct + "%";
    document.getElementById("barraForca").style.background = cores[forca - 1] || "#E2E8F8";
    document.getElementById("labelForca").textContent      = v.length ? labels[forca - 1] || "" : "";
    document.getElementById("labelForca").style.color      = cores[forca - 1] || "var(--text-muted)";
    verificarMatch();
}

// ── Conferência das senhas ───────────────────────────────────
function verificarMatch() {
    const nova  = document.getElementById("campoNovaSenha").value;
    const conf  = document.getElementById("campoConfirmar").value;
    const label = document.getElementById("matchLabel");
    if (!conf) { label.textContent = ""; return; }
    if (nova === conf) {
        label.textContent = "✓ As senhas coincidem";
        label.style.color = "var(--success)";
    } else {
        label.textContent = "✗ As senhas não coincidem";
        label.style.color = "var(--danger)";
    }
}
</script>';

require_once dirname(__DIR__) . '/includes/footer.php';
?>
