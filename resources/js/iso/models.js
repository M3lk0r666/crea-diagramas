// Carga modelos GLB por iconKey desde /assets/models3d/{key}.glb.
// Con caché por clave y normalización (base al piso, escala a un ancho objetivo).
// Si el archivo no existe o falla, devuelve null → el visor deja el cubo placeholder.
import * as THREE from 'three';
import { GLTFLoader } from 'three/addons/loaders/GLTFLoader.js';

const BASE = '/assets/models3d/';
const loader = new GLTFLoader();
const cache = new Map(); // key → Promise<THREE.Object3D|null> (plantilla)

function loadTemplate(key) {
    if (cache.has(key)) return cache.get(key);
    const p = new Promise((resolve) => {
        loader.load(
            BASE + key + '.glb',
            (gltf) => resolve(gltf.scene),
            undefined,
            () => { console.warn('[3D] no se pudo cargar', BASE + key + '.glb'); resolve(null); } // no existe / error → placeholder
        );
    });
    cache.set(key, p);
    return p;
}

/**
 * Devuelve una instancia lista para colocar (base en y=0, centrada, escalada),
 * o null si no hay modelo para esa clave.
 * @param {string} key   iconKey
 * @param {number} targetW  ancho objetivo en unidades de escena
 */
export async function loadNodeModel(key, targetW) {
    if (!key) return null;
    const tpl = await loadTemplate(key);
    if (!tpl) return null;

    const obj = tpl.clone(true);

    // Escalar al ancho objetivo (según su mayor dimensión horizontal)
    let box = new THREE.Box3().setFromObject(obj);
    const size = new THREE.Vector3(); box.getSize(size);
    const maxDim = Math.max(size.x, size.y, size.z);
    if (!isFinite(maxDim) || maxDim <= 0.0001 || maxDim > 100000) {
        console.warn('[3D] modelo con tamaño anómalo, se usa cubo:', key, size);
        return null; // geometría degenerada / elemento suelto → mejor el cubo
    }
    const s = targetW / (Math.max(size.x, size.z) || 1);
    obj.scale.setScalar(s);
    obj.updateMatrixWorld(true);

    // Centrar en X/Z y apoyar la base en y=0
    box = new THREE.Box3().setFromObject(obj);
    const c = new THREE.Vector3(); box.getCenter(c);
    obj.position.x -= c.x;
    obj.position.z -= c.z;
    obj.position.y -= box.min.y;

    const wrapper = new THREE.Group();
    wrapper.add(obj);
    return wrapper;
}
