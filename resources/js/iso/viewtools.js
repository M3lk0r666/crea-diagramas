// V3 — Herramientas de cámara: presets de vista (iso/top/frente), encuadrar al diagrama
// y enfocar un equipo, con transición suave. La cámara es ortográfica: la DIRECCIÓN fija
// el ángulo y el ZOOM el tamaño en pantalla. update(dt) se llama en el loop de main.js.
import * as THREE from 'three';

const easeInOut = (t) => (t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2);
const RADIUS = 220;   // distancia de la cámara (no afecta el tamaño en ortográfica)
const VIEW = 70;      // debe coincidir con camera.js (medio-alto del frustum)

const DIRS = {
    iso: new THREE.Vector3(1, 1, 1),
    // Planta: casi cenital pero con la componente horizontal PURA en +Z (x=0), para que
    // los ejes queden alineados en pantalla (si x y z fueran iguales, el azimut sería 45°
    // y el diagrama se vería en diagonal).
    top: new THREE.Vector3(0, 1, 0.001),
    front: new THREE.Vector3(0, 0.55, 1),
};

export function createViewTools({ camera, controls, sceneBox }) {
    let tween = null;

    function animateTo(pos, target, zoom, dur = 0.6) {
        tween = {
            fp: camera.position.clone(), tp: pos.clone(),
            ft: controls.target.clone(), tt: target.clone(),
            fz: camera.zoom, tz: zoom, t: 0, dur,
        };
    }

    function fitZoom(box) {
        if (!box) return camera.zoom;
        const ext = Math.max(box.size.x, box.size.z, 1) / 2;
        return THREE.MathUtils.clamp(VIEW / (ext * 1.25), 0.2, 6);
    }

    function setView(name) {
        const box = sceneBox && sceneBox();
        const target = box ? box.center.clone() : controls.target.clone();
        const dir = (DIRS[name] || DIRS.iso).clone().normalize().multiplyScalar(RADIUS);
        animateTo(target.clone().add(dir), target, box ? fitZoom(box) : camera.zoom);
    }

    function fit() {
        const box = sceneBox && sceneBox();
        if (!box) return;
        const dir = DIRS.iso.clone().normalize().multiplyScalar(RADIUS);
        animateTo(box.center.clone().add(dir), box.center.clone(), fitZoom(box));
    }

    function focusOn(pos, ext = 6) {
        const dir = DIRS.iso.clone().normalize().multiplyScalar(RADIUS);
        const zoom = THREE.MathUtils.clamp(VIEW / (ext * 1.25), 0.2, 6);
        animateTo(pos.clone().add(dir), pos.clone(), zoom, 0.5);
    }

    function update(dt) {
        if (!tween) return;
        tween.t = Math.min(1, tween.t + dt / tween.dur);
        const k = easeInOut(tween.t);
        camera.position.lerpVectors(tween.fp, tween.tp, k);
        controls.target.lerpVectors(tween.ft, tween.tt, k);
        camera.zoom = tween.fz + (tween.tz - tween.fz) * k;
        camera.updateProjectionMatrix();
        controls.update();
        if (tween.t >= 1) tween = null;
    }

    return { setView, fit, focusOn, update, get animating() { return !!tween; } };
}
