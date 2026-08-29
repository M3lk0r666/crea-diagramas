// network-editor/clipboard.js
// ─────────────────────────────────────────────────────────────────────────────
// Portapapeles del editor (F-CTX): copiar / cortar / pegar. Registra los comandos
// copy/cut/paste en NE.commands. Reusa la función global cloneObjects() del
// monolito (la misma que Duplicar) → al pegar recrea los elementos y las
// conexiones entre los copiados, con un desplazamiento creciente por pegado.
//
// Nota: el buffer guarda referencias a los objetos fuente; sus props siguen en
// memoria aunque se hayan quitado del lienzo (cortar), así que pegar funciona.
// Al CORTAR no se conservan los edges entre los nodos (se borran); al COPIAR sí.
// ─────────────────────────────────────────────────────────────────────────────

const PASTE_OFFSET = 24;

export function createClipboard(NE) {
    const canvas = () => NE.state && NE.state.canvas;
    let buffer = [];       // objetos fuente (referencias)
    let pastes = 0;        // nº de pegados desde la última copia (para desplazar)
    const hasSel = () => { const c = canvas(); return !!(c && c.getActiveObject()); };
    const call = (name, ...a) => { const f = window[name]; if (typeof f === 'function') return f(...a); };

    function snapshot() {
        const c = canvas(); if (!c) return [];
        return c.getActiveObjects().filter((o) =>
            o && o.evented !== false && !o.isHandle && !o.isPortHandle && !o.isPort &&
            !o.isPage && !o.isAnchorLine && o.elementType !== 'badge');
    }

    function copy() {
        const objs = snapshot();
        if (objs.length) { buffer = objs; pastes = 0; }
    }
    function cut() {
        const objs = snapshot();
        if (!objs.length) return;
        buffer = objs; pastes = 0;
        call('deleteSelected'); // borra la selección actual
    }
    function paste() {
        if (!buffer.length) return;
        const c = canvas(); if (!c || typeof window.cloneObjects !== 'function') return;
        pastes += 1;
        c.discardActiveObject();
        window.cloneObjects(buffer, PASTE_OFFSET * pastes, null, true); // clona + selecciona
    }

    if (NE.commands) {
        NE.commands.register('copy',  { label: 'Copiar', shortcut: 'Ctrl+C', enabled: hasSel, run: copy });
        NE.commands.register('cut',   { label: 'Cortar', shortcut: 'Ctrl+X', enabled: hasSel, run: cut });
        NE.commands.register('paste', { label: 'Pegar', shortcut: 'Ctrl+V', enabled: () => buffer.length > 0, run: paste });
    }

    // Atajos Ctrl+C/X/V (se ignoran si se está editando texto en un input o en el lienzo)
    document.addEventListener('keydown', (e) => {
        if (!(e.ctrlKey || e.metaKey)) return;
        const t = e.target;
        if (t && (t.tagName === 'INPUT' || t.tagName === 'TEXTAREA' || t.isContentEditable)) return;
        const ao = canvas() && canvas().getActiveObject();
        if (ao && ao.isEditing) return;
        const k = (e.key || '').toLowerCase();
        if (k === 'c') { copy(); }
        else if (k === 'x') { e.preventDefault(); cut(); }
        else if (k === 'v') { e.preventDefault(); paste(); }
    });
    NE.clipboard = { copy, cut, paste, hasContent: () => buffer.length > 0 };
    return NE.clipboard;
}
