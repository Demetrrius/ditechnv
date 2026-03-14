</div>
<footer style="
    flex-shrink: 0;
    background: var(--card-bg);
    color: var(--text-muted);
    text-align: center;
    font-size: 12px;
    font-weight: 500;
    padding: 12px 24px;
    letter-spacing: .3px;
    border-top: 1px solid var(--border);
">
     <div class="brand-name"><h5> &copy; <?= date('Y') ?> Di<span>Tech</span> </div>
    
</footer>
</div>

</main>
<script>
/* ════════════════════════════════════════════════════════════
    DiTech — Scripts Globais
════════════════════════════════════════════════════════════ */

const BASE_URL = '<?= BASE_URL ?>';
const CSRF_TOKEN = '<?= h($auth->getTokenCSRF()) ?>';




/* ── Sidebar toggle ───────────────────────────────────────── */
function toggleSidebar() {
    const sidebar = document.getElementById('sidebar');
    const collapsed = sidebar.classList.toggle('collapsed');
    document.body.classList.toggle('sidebar-collapsed', collapsed);
    // Fecha flyouts ao expandir
    if (!collapsed) sbCloseFlyout();
    localStorage.setItem('ditech-sidebar', collapsed ? '1' : '0');
}

/* ── Accordion dos grupos ────────────────────────────────── */
function sbToggleGrp(id) {
    const sidebar = document.getElementById('sidebar');
    // Se colapsado, abre flyout em vez do accordion
    if (sidebar.classList.contains('collapsed')) {
        const grpMap = {
            'grp-atendimento': 'atendimento',
            'grp-comercial': 'comercial',
            'grp-financeiro': 'financeiro',
            'grp-servicos': 'servicos',
            'grp-sistema': 'sistema'
        };
        if (grpMap[id]) {
            sbOpenFlyout(grpMap[id]);
            return;
        }
    }
    const grp = document.getElementById(id);
    if (!grp) return;
    grp.classList.toggle('open');
}

/* ── Flyout (modo colapsado) ─────────────────────────────── */
let _sbFlyActive = null;

function sbOpenFlyout(group) {
    const flyout = document.getElementById('fly-' + group);
    const overlay = document.getElementById('sbOverlay');
    if (!flyout) return;
    if (_sbFlyActive === group) {
        sbCloseFlyout();
        return;
    }
    sbCloseFlyout(false);
    flyout.classList.add('open');
    if (overlay) overlay.classList.add('open');
    _sbFlyActive = group;
}

function sbCloseFlyout(reset = true) {
    document.querySelectorAll('.sb-flyout.open').forEach(el => el.classList.remove('open'));
    const overlay = document.getElementById('sbOverlay');
    if (overlay) overlay.classList.remove('open');
    if (reset) _sbFlyActive = null;
}

// Restaura estado da sidebar
(function() {
    if (localStorage.getItem('ditech-sidebar') === '1') {
        const sidebar = document.getElementById('sidebar');
        if (sidebar) {
            sidebar.classList.add('collapsed');
            document.body.classList.add('sidebar-collapsed');
        }
    }
})();

/* ── Painéis (notificações e tema) ────────────────────────── */
let notifOpen = false,
    themeOpen = false;

function toggleNotifPanel() {
    notifOpen = !notifOpen;
    themeOpen = false;
    document.getElementById('notifPanel').classList.toggle('open', notifOpen);
    document.getElementById('themePanel').classList.remove('open');
    document.getElementById('overlay').classList.toggle('show', notifOpen || themeOpen);
    if (notifOpen) carregarNotificacoes();
}

function toggleThemePanel() {
    themeOpen = !themeOpen;
    notifOpen = false;
    document.getElementById('themePanel').classList.toggle('open', themeOpen);
    document.getElementById('notifPanel').classList.remove('open');
    document.getElementById('overlay').classList.toggle('show', notifOpen || themeOpen);
}

function closeAllPanels() {
    notifOpen = themeOpen = false;
    document.getElementById('notifPanel').classList.remove('open');
    document.getElementById('themePanel').classList.remove('open');
    document.getElementById('overlay').classList.remove('show');
}

/* ── Carregar notificações via AJAX ───────────────────────── */
function carregarNotificacoes() {
    fetch(BASE_URL + '/ajax/notificacoes.php', {
            headers: {
                'X-CSRF-Token': CSRF_TOKEN
            }
        })
        .then(r => r.json())
        .then(data => {
            const list = document.getElementById('notifList');
            if (!data.length) {
                list.innerHTML =
                    '<div class="notif-empty"><i class="fa-regular fa-bell-slash" style="font-size:28px;display:block;margin-bottom:8px"></i>Nenhuma notificação</div>';
                return;
            }
            const icones = {
                agendamento: {
                    bg: 'rgba(245,158,11,.1)',
                    cor: '#F59E0B',
                    icon: 'fa-calendar-xmark'
                },
                conta_vencer: {
                    bg: 'rgba(245,158,11,.1)',
                    cor: '#F59E0B',
                    icon: 'fa-money-bill-wave'
                },
                conta_vencida: {
                    bg: 'rgba(239,68,68,.1)',
                    cor: '#EF4444',
                    icon: 'fa-triangle-exclamation'
                },
                estoque_baixo: {
                    bg: 'rgba(239,68,68,.1)',
                    cor: '#EF4444',
                    icon: 'fa-boxes-stacked'
                },
                backup: {
                    bg: 'rgba(239,68,68,.1)',
                    cor: '#EF4444',
                    icon: 'fa-database'
                },
                os_atraso: {
                    bg: 'rgba(245,158,11,.1)',
                    cor: '#F59E0B',
                    icon: 'fa-screwdriver-wrench'
                },
                sistema: {
                    bg: 'rgba(0,102,255,.1)',
                    cor: '#0066FF',
                    icon: 'fa-gear'
                },
                outro: {
                    bg: 'rgba(107,114,153,.1)',
                    cor: '#6B7A99',
                    icon: 'fa-bell'
                },
            };
            list.innerHTML = data.map(n => {
                const cfg = icones[n.tipo] || icones.outro;
                return `
            <div class="notif-item ${n.lida == 0 ? 'unread' : ''}" onclick="abrirNotif(${n.id}, '${n.link || ''}')">
                <div class="notif-dot" style="background:${cfg.bg}">
                    <i class="fa-solid ${cfg.icon}" style="color:${cfg.cor}"></i>
                </div>
                <div>
                    <div class="notif-msg">${n.titulo}</div>
                    <div style="font-size:12px;color:var(--text-muted);margin-top:2px">${n.mensagem}</div>
                    <div class="notif-time">${n.tempo}</div>
                </div>
            </div>`;
            }).join('');
        })
        .catch(() => {
            document.getElementById('notifList').innerHTML =
                '<div class="notif-empty">Erro ao carregar notificações.</div>';
        });
}

function abrirNotif(id, link) {
    fetch(BASE_URL + '/ajax/marcar_notif.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': CSRF_TOKEN
        },
        body: JSON.stringify({
            id
        })
    });
    if (link) window.location = link;
}

/* ── Tema de cores ────────────────────────────────────────── */
const temasTodos = ['theme-emerald', 'theme-violet', 'theme-ruby', 'theme-amber'];

function setTheme(cls, el) {
    document.querySelectorAll('.theme-swatch').forEach(s => s.classList.remove('active'));
    if (el) el.classList.add('active');
    temasTodos.forEach(t => document.body.classList.remove(t));
    if (cls) document.body.classList.add(cls);
    localStorage.setItem('ditech-theme', cls);
}

function setMode(mode) {
    const body = document.body;
    const isDark = mode === 'dark';

    // Remove classes anteriores
    body.classList.remove('mode-dark', 'mode-light');

    // Adiciona a classe apropriada
    body.classList.add(isDark ? 'mode-dark' : 'mode-light');

    // Atualiza variáveis CSS do tema principal
    const varsMain = isDark ?
        {
            '--body-bg': '#0E1421',
            '--card-bg': '#151E2E',
            '--text-main': '#E8EEF8',
            '--text-muted': '#7A8BAD',
            '--border': '#1E2D45'
        } :
        {
            '--body-bg': '#F0F4FF',
            '--card-bg': '#FFFFFF',
            '--text-main': '#0D1B3E',
            '--text-muted': '#6B7A99',
            '--border': '#E2E8F8'
        };

    Object.entries(varsMain).forEach(([k, v]) => document.documentElement.style.setProperty(k, v));

    // Salva preferência
    localStorage.setItem('ditech-mode', mode);
}

// Restaura tema e modo ao carregar
(function() {
    const t = localStorage.getItem('ditech-theme') || '';
    const m = localStorage.getItem('ditech-mode') || 'light';

    // Aplica o modo e as variáveis CSS
    setMode(m);

    if (t) {
        document.body.classList.add(t);
        document.querySelectorAll('.theme-swatch').forEach(s => {
            if ((s.getAttribute('onclick') || '').includes("'" + t + "'")) s.classList.add('active');
        });
    } else {
        const primeiro = document.querySelector('.theme-swatch');
        if (primeiro) primeiro.classList.add('active');
    }
})();

function resetarTema() {
    temasTodos.forEach(t => document.body.classList.remove(t));
    localStorage.removeItem('ditech-theme');
    localStorage.removeItem('ditech-mode');
    document.querySelectorAll('.theme-swatch').forEach(s => s.classList.remove('active'));
    const primeiro = document.querySelector('.theme-swatch');
    if (primeiro) primeiro.classList.add('active');
    setMode('light');
}

/* ── Logout com confirmação ───────────────────────────────── */
function confirmarLogout() {
    if (confirm('Deseja realmente sair do sistema?')) {
        window.location = BASE_URL + '/logout.php?token=' + CSRF_TOKEN;
    }
}

/* ── Auto-ocultar alertas flash ───────────────────────────── */
document.querySelectorAll('.alert').forEach(a => {
    setTimeout(() => {
        a.style.transition = 'opacity .5s';
        a.style.opacity = '0';
        setTimeout(() => a.remove(), 500);
    }, 5000);
});

/* ── Busca global (Enter) ─────────────────────────────────── */
const buscaInput = document.getElementById('buscaGlobal');
if (buscaInput) {
    buscaInput.addEventListener('keydown', e => {
        if (e.key === 'Enter' && buscaInput.value.trim()) {
            window.location = BASE_URL + '/busca.php?q=' + encodeURIComponent(buscaInput.value.trim());
        }
    });
}

/* ── Tratamento Inteligente de Case (Maiúsculas/Minúsculas) ── */
document.addEventListener('input', function(e) {
    const el = e.target;
    if (el.tagName === 'INPUT' || el.tagName === 'TEXTAREA') {
        const start = el.selectionStart;
        const end = el.selectionEnd;
        const type = el.getAttribute('type') ? el.getAttribute('type').toLowerCase() : 'text';
        const name = el.name ? el.name.toLowerCase() : '';

        // Campos que DEVEM ser minúsculos (e-mail, senha, login, usuario)
        const isLowerCaseField =
            type === 'email' ||
            type === 'password' ||
            name.includes('email') ||
            name.includes('login') ||
            name.includes('usuario') ||
            name.includes('senha');

        if (isLowerCaseField) {
            // Se não for senha, força o valor para minúsculo no banco
            if (type !== 'password') {
                el.value = el.value.toLowerCase();
            }
            // Se for senha, não altera o valor real para não quebrar o login
            return;
        }

        // Restante dos campos (nome, marca, modelo, etc) força MAIÚSCULO
        el.value = el.value.toUpperCase();

        if (start !== null) el.setSelectionRange(start, end);
    }
}, false);

/* ── Fechar painéis com ESC ───────────────────────────────── */
document.addEventListener('keydown', e => {
    if (e.key === 'Escape') {
        closeAllPanels();
        sbCloseFlyout();
    }
});
</script>

<?php
if (isset($scriptsExtras)) echo $scriptsExtras;
?>

<script>
function fecharFlash() {
    const flash = document.getElementById("flashMessage");
    if (flash) {
        flash.style.opacity = "0";
        setTimeout(() => flash.remove(), 300);
    }
}
setTimeout(() => {
    fecharFlash();
}, 5000);
</script>


</body>

</html>