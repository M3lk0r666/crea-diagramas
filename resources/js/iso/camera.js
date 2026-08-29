// Cámara ortográfica (para look isométrico) y controles de órbita.
import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

const VIEW = 70; // "medio alto" del volumen visible; menor = más zoom

/**
 * Cámara ortográfica: sin punto de fuga → aspecto isométrico/plano.
 * @param {HTMLElement} container
 */
export function createIsoCamera(container) {
    const aspect = container.clientWidth / container.clientHeight;
    const cam = new THREE.OrthographicCamera(-VIEW * aspect, VIEW * aspect, VIEW, -VIEW, -2000, 2000);
    setIsoView(cam);
    return cam;
}

/** Coloca la cámara en el ángulo isométrico clásico mirando al origen. */
export function setIsoView(cam) {
    cam.position.set(120, 120, 120);
    cam.up.set(0, 1, 0);
    cam.lookAt(0, 0, 0);
}

/** Recalcula el frustum ortográfico al cambiar el tamaño. */
export function resizeIsoCamera(cam, container) {
    const aspect = container.clientWidth / container.clientHeight;
    cam.left = -VIEW * aspect;
    cam.right = VIEW * aspect;
    cam.top = VIEW;
    cam.bottom = -VIEW;
    cam.updateProjectionMatrix();
}

/** Controles: por defecto isométrica FIJA (sin rotar), solo desplazar + zoom. */
export function createControls(cam, dom) {
    const controls = new OrbitControls(cam, dom);
    controls.enableDamping = true;
    controls.dampingFactor = 0.08;
    controls.zoomToCursor = true;
    controls.screenSpacePanning = true; // desplazar en el plano de la pantalla
    setRotate(controls, false);
    return controls;
}

/** Activa/desactiva la rotación libre (giro en 3 ejes). */
export function setRotate(controls, on) {
    controls.enableRotate = on;
    controls.mouseButtons = on
        ? { LEFT: THREE.MOUSE.ROTATE, MIDDLE: THREE.MOUSE.DOLLY, RIGHT: THREE.MOUSE.PAN }
        : { LEFT: THREE.MOUSE.PAN, MIDDLE: THREE.MOUSE.DOLLY, RIGHT: THREE.MOUSE.PAN };
}
