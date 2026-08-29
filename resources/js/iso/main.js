// Punto de entrada del visor 3D. Orquesta los módulos.
// 3D-1: escena + cámara iso.  3D-2: nodos (cubos) + etiquetas + encuadre.
import * as THREE from 'three';
import { createScene } from './scene.js';
import { createIsoCamera, createControls, setIsoView, resizeIsoCamera, setRotate } from './camera.js';
import { loadModel } from './loader.js';
import { createNodes, applyModels } from './nodes.js';
import { createEntities } from './entities.js';
import { createDevices3d, applyDeviceModels } from './devices3d.js';
import { createPanels } from './panels.js';
import { createEdges } from './edges.js';
import { createFlow } from './flow.js';
import { createPorts3d } from './ports3d.js';
import { createRingDrag } from './ringDrag.js';
import { createAnchors } from './anchors.js';
import { createPicker } from './picker.js';
import { createPopover } from './popover.js';
import { captureViewer } from './capture.js';
import { createLabelRenderer } from './labels.js';
import { createViewTools } from './viewtools.js';
import { createLegend } from './legend.js';
import { createEdgeHover } from './edgeHover.js';
import { createDeclutter } from './declutter.js';
import { showEmptyState } from './empty.js';

const container = document.getElementById('viewer');

if (container) {
    const { scene, renderer } = createScene(container);
    const camera = createIsoCamera(container);
    const controls = createControls(camera, renderer.domElement);
    const labelRenderer = createLabelRenderer(container);

    // Modelo (desde el canvas_json) → nodos
    const model = loadModel(window.DIAGRAM);

    // V4.2 — estado vacío: sin elementos (o formato anterior) → mensaje claro
    const _total = model.nodes.length + model.entities.length + model.devices.length;
    const _empty = _total === 0;
    if (_empty) {
        const isV3 = window.DIAGRAM && window.DIAGRAM.version === '3.0';
        showEmptyState(container, isV3 ? 'empty' : 'legacy');
        controls.enabled = false; // nada que mostrar → no permitir mover/zoom el lienzo vacío
    }
    const nodeMap = createNodes(scene, model);
    createEntities(scene, model, nodeMap); // entidades como nodos conectables
    createDevices3d(scene, model, nodeMap); // Shapes (switch 24/48) — antes de createEdges
    createPanels(scene, model);            // VLAN / Info boxes como paneles en el mapa
    const edgeGroup = createEdges(scene, model, nodeMap, { w: container.clientWidth, h: container.clientHeight });
    const flow = createFlow(edgeGroup.userData.lines); // flujo = guiones que corren (apagado)
    const portRings = createPorts3d(scene, nodeMap); // aros de puerto en la base
    createAnchors(scene, model, nodeMap);  // líneas punteadas de anclaje
    createRingDrag({ renderer, camera, controls, rings: portRings }); // arrastrar aros (solo en la vista)
    fitCamera(model);

    // ── V3: herramientas de cámara (presets/encaje/enfoque) ────────────────────
    function getSceneBox() {
        const b = new THREE.Box3();
        nodeMap.forEach((ent) => b.expandByPoint(new THREE.Vector3(ent.pos.x, 0, ent.pos.z)));
        if (b.isEmpty()) return { center: new THREE.Vector3(), size: new THREE.Vector3(10, 0, 10) };
        const center = new THREE.Vector3(), size = new THREE.Vector3();
        b.getCenter(center); b.getSize(size);
        return { center, size };
    }
    const viewTools = createViewTools({ camera, controls, sceneBox: getSceneBox });

    // Doble clic sobre un equipo → enfocarlo
    const _ray = new THREE.Raycaster();
    const _m = new THREE.Vector2();
    renderer.domElement.addEventListener('dblclick', (e) => {
        const r = renderer.domElement.getBoundingClientRect();
        _m.x = ((e.clientX - r.left) / r.width) * 2 - 1;
        _m.y = -((e.clientY - r.top) / r.height) * 2 + 1;
        _ray.setFromCamera(_m, camera);
        const meshes = [...nodeMap.values()].map((en) => en.mesh).filter((mm) => mm.visible);
        const hits = _ray.intersectObjects(meshes, true);
        if (!hits.length) return;
        let o = hits[0].object, ent = null;
        outer: for (const en of nodeMap.values()) { let p = o; while (p) { if (p === en.mesh) { ent = en; break outer; } p = p.parent; } }
        if (ent) viewTools.focusOn(ent.pos);
    });

    // Declutter de etiquetas según el zoom (+ toggle "Etiquetas")
    const declutter = createDeclutter({ camera, container });
    document.getElementById('btn-labels')?.addEventListener('click', (e) => {
        const on = !declutter.isEnabled();
        declutter.setEnabled(on);
        const b = e.currentTarget;
        b.classList.toggle('active', !on); // "activo" = etiquetas forzadas (declutter off)
        b.innerHTML = on ? '<i class="ri-price-tag-3-line"></i> Etiquetas' : '<i class="ri-price-tag-3-fill"></i> Etiquetas: todas';
    });

    // Leyenda de colores + hover en cables
    createLegend(container, model);
    createEdgeHover({
        renderer, camera, edgeGroup,
        edges: edgeGroup.userData.edgesData || [],
        nodeNames: new Map([...nodeMap.values()].map((en) => [en.node.id, en.node.label])),
        container,
    });

    // ── Filtro por capa (selector) ───────────────────────────────────────────
    let _currentLayer = null; // null = todas
    function showLayer(id) {
        _currentLayer = id;
        scene.traverse((o) => { if (o.userData && o.userData.diagLayer !== undefined) o.visible = (id === null || o.userData.diagLayer === id); });
        renderer.render(scene, camera); labelRenderer.render(scene, camera);
    }
    (function setupLayerSelector() {
        const sel = document.getElementById('iso-layer'); if (!sel) return;
        const used = new Set(); scene.traverse((o) => { if (o.userData && o.userData.diagLayer) used.add(o.userData.diagLayer); });
        const list = (model.layers || []).filter((l) => used.has(l.id));
        if (list.length <= 1) { sel.style.display = 'none'; return; } // nada que elegir
        sel.innerHTML = '<option value="__all__">Todas las capas</option>' +
            list.map((l) => `<option value="${l.id}">${(l.name || l.id).replace(/[&<>]/g, '')}</option>`).join('');
        sel.style.display = '';
        sel.addEventListener('change', () => showLayer(sel.value === '__all__' ? null : sel.value));
    })();

    // Reemplaza cubos (nodos) y cajas (Shapes) por modelos GLB cuando existan
    // (progresivo; los que falten se quedan como placeholder).
    Promise.all([
        applyModels(scene, nodeMap),        // nodos SVG → {iconKey}.glb
        applyDeviceModels(scene, nodeMap),  // Shapes → shape-{plantilla}.glb
    ]).then(() => showLayer(_currentLayer)); // re-aplica el filtro de capa a los modelos cargados

    // Selección por clic: resaltado + popover + animación de flujo del subconjunto
    let picker;
    const incidence = edgeGroup.userData.incidence; // nodeId → [edgeIndex...]
    const popover = createPopover(model, { onClose: () => picker && picker.clear() });
    picker = createPicker({
        renderer, camera, scene, nodeMap, edgeGroup,
        // Al seleccionar un equipo: popover + animar sus conexiones
        onSelectNode: (ent) => { popover.show(ent); flow.setHighlight(new Set(incidence.get(ent.node.id) || [])); },
        // Al seleccionar una conexión: iluminar ambos extremos (lo hace el picker) + animarla
        onSelectEdge: (info) => { popover.hide(); flow.setHighlight(new Set([info.edgeIndex])); },
        // Al deseleccionar: cerrar popover y quitar el resaltado de flujo
        onClear: () => { popover.hide(); flow.setHighlight(null); },
    });

    // Exportar imagen (PNG) del 3D — incluye las etiquetas/paneles HTML (html2canvas)
    document.getElementById('btn-shot')?.addEventListener('click', async () => {
        renderer.render(scene, camera);
        labelRenderer.render(scene, camera);
        const name = ((window.DIAGRAM_META && window.DIAGRAM_META.name) || 'diagrama') + '-3d.png';
        try { await captureViewer(container, name); } catch (e) { /* fallback: solo WebGL */
            const a = document.createElement('a'); a.href = renderer.domElement.toDataURL('image/png'); a.download = name; a.click();
        }
    });

    // Botones de vista (transición suave): Iso / Top / Frente / Ajustar
    document.getElementById('btn-iso')?.addEventListener('click', () => viewTools.setView('iso'));
    document.getElementById('btn-top')?.addEventListener('click', () => viewTools.setView('top'));
    document.getElementById('btn-front')?.addEventListener('click', () => viewTools.setView('front'));
    document.getElementById('btn-fit')?.addEventListener('click', () => viewTools.fit());

    // Botón "Girar": alterna la rotación libre en 3 ejes (por defecto apagada)
    let rotateOn = false;
    document.getElementById('btn-rotate')?.addEventListener('click', (e) => {
        rotateOn = !rotateOn;
        setRotate(controls, rotateOn);
        const b = e.currentTarget;
        b.classList.toggle('active', rotateOn);
        b.innerHTML = rotateOn ? '<i class="ri-3d-view"></i> Girar: ON' : '<i class="ri-3d-view"></i> Girar';
    });

    // Botón "Flujo": anima partículas viajando por las conexiones
    document.getElementById('btn-flow')?.addEventListener('click', (e) => {
        const on = !flow.isEnabled();
        flow.setEnabled(on);
        const b = e.currentTarget;
        b.classList.toggle('active', on);
        b.innerHTML = on ? '<i class="ri-flashlight-line"></i> Flujo: ON' : '<i class="ri-flashlight-line"></i> Flujo';
    });

    window.addEventListener('resize', () => {
        resizeIsoCamera(camera, container);
        renderer.setSize(container.clientWidth, container.clientHeight);
        labelRenderer.setSize(container.clientWidth, container.clientHeight);
        // Las líneas planas (Line2) necesitan la resolución del lienzo para su grosor
        (edgeGroup.userData.lines || []).forEach((l) => l.material.resolution.set(container.clientWidth, container.clientHeight));
    });

    // Ajusta el zoom ortográfico para que el contenido quepa al abrir
    function fitCamera(m) {
        let ext = 0;
        [...m.nodes, ...(m.entities || []), ...(m.devices || [])].forEach((n) => { ext = Math.max(ext, Math.abs(n.x), Math.abs(n.z)); });
        if (ext > 0) {
            camera.zoom = Math.max(0.2, Math.min(8, 72 / (ext * 1.15))); // encuadre más cercano
            camera.updateProjectionMatrix();
        }
    }

    let _last = performance.now();
    function animate() {
        requestAnimationFrame(animate);
        const now = performance.now();
        const dt = Math.min(0.05, (now - _last) / 1000); // s (acotado por si hay pausas)
        _last = now;
        controls.update();
        viewTools.update(dt); // transición de cámara (si hay una activa)
        flow.update(dt);
        renderer.render(scene, camera);
        labelRenderer.render(scene, camera);
        declutter.apply(); // atenúa/oculta etiquetas según el zoom (sólo al cambiar)
    }
    animate();
    declutter.apply(true); // estado inicial

    // Para las próximas sub-fases (edges, GLB…)
    window.__iso = { scene, camera, renderer, controls, model, nodeMap, edgeGroup, flow };
}
