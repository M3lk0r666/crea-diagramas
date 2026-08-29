// Constantes compartidas del visor 3D (colores, escala, presets de enlace).

export const COLORS = {
    background: 0xf1f5f9, // fondo de la escena
    ground: 0xe2e8f0,     // piso sólido (recibe sombra)
    grid: 0xcbd5e1,       // rejilla del piso
    gridCenter: 0x94a3b8, // líneas centrales de la rejilla
};

// Escala: unidades de escena por píxel del canvas 2D.
// El diagrama 2D usa cientos/miles de px; lo reducimos para el mundo 3D.
export const SCALE = 0.04;

// Puertos en la base (estilo isoflow): se reparten en LÍNEA a lo largo del borde
// frontal del equipo (el que mira a la cámara). En la vista iso, una línea en +x se
// proyecta como una diagonal descendente. Tanto los puntos como el anclaje de las
// conexiones usan el mismo offset para quedar alineados y que el cable "salga" del punto.
// La plataforma (rectángulo claro) sobre la base tiene media-anchura HW y media-
// profundidad HD. Los anillos de puerto se ubican en su PERÍMETRO, en la dirección
// (rumbo) hacia el equipo conectado (lo calcula edges.js).
export const PORT_PLATE = { hw: 2.3, hd: 1.9, r: 0.5 };

// Colores de los 7+1 presets de conexión (deben coincidir con el editor 2D).
export const LINK_COLORS = {
    intra: '#3B82F6',
    inter: '#F97316',
    wan: '#EF4444',
    lan: '#22C55E',
    trunk: '#EAB308',
    ospf: '#A855F7',
    stack: '#7C3AED',
    enlace: '#0EA5E9',
    gray: '#9CA3AF',
};
