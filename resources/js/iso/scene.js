// Escena, renderer, luces y piso del visor 3D.
// V1 (pase de calidad visual): tone mapping ACES, environment map (PBR con reflejos),
// sombras de contacto suaves, luz direccional que proyecta sombra y piso sólido.
import * as THREE from 'three';
import { RoomEnvironment } from 'three/addons/environments/RoomEnvironment.js';
import { COLORS } from './config.js';

/**
 * Crea la escena base y el renderer, y los monta en el contenedor dado.
 * @param {HTMLElement} container
 * @returns {{ scene: THREE.Scene, renderer: THREE.WebGLRenderer }}
 */
export function createScene(container) {
    const scene = new THREE.Scene();
    scene.background = new THREE.Color(COLORS.background);

    const renderer = new THREE.WebGLRenderer({ antialias: true, preserveDrawingBuffer: true });
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.setSize(container.clientWidth, container.clientHeight);
    // Color + tono cinematográfico (evita el look "plano" del render por defecto)
    renderer.outputColorSpace = THREE.SRGBColorSpace;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.05;
    // Sombras de contacto suaves
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    container.appendChild(renderer.domElement);

    // Environment map (PBR): reflejos/iluminación de ambiente sin cargar un HDRI externo.
    const pmrem = new THREE.PMREMGenerator(renderer);
    scene.environment = pmrem.fromScene(new RoomEnvironment(), 0.04).texture;
    scene.environmentIntensity = 0.35; // sutil: solo da vida al PBR, no aplasta los colores

    // ── Luces ────────────────────────────────────────────────────────────────
    scene.add(new THREE.AmbientLight(0xffffff, 0.35));
    scene.add(new THREE.HemisphereLight(0xffffff, 0xdfe6ef, 0.5)); // cielo / rebote del piso

    const dir = new THREE.DirectionalLight(0xffffff, 1.15);
    dir.position.set(80, 140, 60);
    dir.castShadow = true;
    dir.shadow.mapSize.set(2048, 2048);
    dir.shadow.radius = 6;            // borde suave (con PCFSoft)
    dir.shadow.bias = -0.0005;        // evita "shadow acne"
    const sc = dir.shadow.camera;     // frustum ortográfico que cubre el diagrama
    sc.left = -160; sc.right = 160; sc.top = 160; sc.bottom = -160;
    sc.near = 1; sc.far = 600;
    sc.updateProjectionMatrix();
    scene.add(dir);

    // ── Piso sólido (recibe sombra) + rejilla sutil encima ─────────────────────
    const ground = new THREE.Mesh(
        new THREE.PlaneGeometry(1600, 1600),
        new THREE.MeshStandardMaterial({ color: COLORS.ground, roughness: 1, metalness: 0 })
    );
    ground.rotation.x = -Math.PI / 2;
    ground.position.y = -0.05; // justo bajo los objetos (base en y=0)
    ground.receiveShadow = true;
    scene.add(ground);

    const grid = new THREE.GridHelper(600, 120, COLORS.gridCenter, COLORS.grid);
    grid.position.y = 0;
    grid.material.opacity = 0.35;
    grid.material.transparent = true;
    scene.add(grid);

    return { scene, renderer };
}
