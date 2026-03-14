/* ============================================================
   DiTech — Sidebar v3: Flyout JS
   Adicione estas funções no seu main.js
   ============================================================ */

let _sbActive = null;

/**
 * Abre o flyout de um grupo.
 * @param {HTMLElement} btn   - O botão .sb-icon clicado
 * @param {string}      group - ID do grupo (ex: 'atendimento')
 */
function sbOpen(btn, group) {
    const flyout  = document.getElementById('fly-' + group);
    const overlay = document.getElementById('sbOverlay');
    if (!flyout) return;

    // Se já está aberto, fecha (toggle)
    if (_sbActive === group) {
        sbClose();
        return;
    }

    // Fechar qualquer outro aberto
    sbClose(false);

    flyout.classList.add('open');
    overlay.classList.add('open');
    btn.classList.add('fly-open');
    _sbActive = group;
}

/** Fecha todos os flyouts */
function sbClose(resetActive = true) {
    document.querySelectorAll('.sb-flyout.open').forEach(el => el.classList.remove('open'));
    document.querySelectorAll('.sb-icon.fly-open').forEach(el => el.classList.remove('fly-open'));
    const overlay = document.getElementById('sbOverlay');
    if (overlay) overlay.classList.remove('open');
    if (resetActive) _sbActive = null;
}

/** Fecha ao pressionar ESC */
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') sbClose();
});
