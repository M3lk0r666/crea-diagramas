// Captura del visor completo (WebGL + etiquetas HTML CSS2D) en una imagen.
import html2canvas from 'html2canvas';
import { COLORS } from './config.js';

/**
 * Genera una imagen PNG del contenedor #viewer. Incluye las capas HTML
 * (nombres, puertos, tablas VLAN/Info) que van sobre el canvas 3D.
 */
export async function captureViewer(container, filename) {
    const canvas = await html2canvas(container, {
        backgroundColor: cssColor(COLORS.background),
        logging: false,
        scale: Math.min(window.devicePixelRatio || 1, 2),
        useCORS: true,
    });
    const a = document.createElement('a');
    a.href = canvas.toDataURL('image/png');
    a.download = filename;
    a.click();
}

function cssColor(hex) {
    return '#' + hex.toString(16).padStart(6, '0');
}
