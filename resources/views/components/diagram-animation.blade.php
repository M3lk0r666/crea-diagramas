@props(['class' => ''])
{{-- Animación inline (SVG + CSS) en bucle: 1) se "construye" el diagrama en 2D
     (badge "Editor 2D"); 2) cross-fade a una representación ISOMÉTRICA faux-3D
     (badge "Vista 3D") que flota; 3) reinicia. Sin archivos externos ni WebGL.
     Las animaciones se activan con la clase .da-run (presente por defecto para que
     funcione aunque no haya JS; el JS solo reinicia el ciclo). Reutilizable. --}}
<div class="da-wrap da-run {{ $class }}" aria-hidden="true">

    {{-- Badges de fase --}}
    <div class="da-badge">
        <span class="da-lbl lbl-2d"><span class="dot" style="background:#3b82f6"></span>Editor 2D</span>
        <span class="da-lbl lbl-3d"><span class="dot" style="background:#14b8a6"></span>Vista 3D</span>
    </div>

    {{-- ── Fase 1: diagrama 2D ─────────────────────────────────────────────── --}}
    <svg viewBox="0 0 480 300" class="da-svg da-2d" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <pattern id="daGrid" width="24" height="24" patternUnits="userSpaceOnUse">
                <path d="M24 0H0V24" fill="none" stroke="#e2e8f0" stroke-width="1" />
            </pattern>
        </defs>
        <rect x="0" y="0" width="480" height="300" fill="url(#daGrid)" opacity="0.6" />

        <g class="da-edges" stroke-linecap="round" fill="none">
            <line class="da-edge e1" x1="120" y1="86" x2="240" y2="150" />
            <line class="da-edge e2" x1="240" y1="150" x2="372" y2="96" />
            <line class="da-edge e3" x1="240" y1="150" x2="300" y2="238" />
            <line class="da-flow f1" x1="120" y1="86" x2="240" y2="150" />
            <line class="da-flow f2" x1="240" y1="150" x2="372" y2="96" />
            <line class="da-flow f3" x1="240" y1="150" x2="300" y2="238" />
        </g>

        <g class="da-node n1">
            <rect x="86" y="62" width="68" height="44" rx="9" fill="#1e40af" />
            <rect x="98" y="92" width="44" height="7" rx="3" fill="#60a5fa" />
            <text x="120" y="84" text-anchor="middle" class="da-t">Router</text>
        </g>
        <g class="da-node n2">
            <rect x="188" y="132" width="104" height="36" rx="8" fill="#111827" />
            <rect x="188" y="132" width="104" height="8" rx="4" fill="#14b8a6" />
            <g fill="#0ea5e9" class="da-ports">
                <rect x="196" y="150" width="8" height="10" rx="1.5" />
                <rect x="208" y="150" width="8" height="10" rx="1.5" />
                <rect x="220" y="150" width="8" height="10" rx="1.5" />
                <rect x="232" y="150" width="8" height="10" rx="1.5" />
                <rect x="244" y="150" width="8" height="10" rx="1.5" />
                <rect x="256" y="150" width="8" height="10" rx="1.5" />
                <rect x="268" y="150" width="8" height="10" rx="1.5" />
            </g>
        </g>
        <g class="da-node n3">
            <rect x="340" y="72" width="64" height="48" rx="8" fill="#334155" />
            <rect x="350" y="82" width="44" height="5" rx="2.5" fill="#94a3b8" />
            <rect x="350" y="92" width="44" height="5" rx="2.5" fill="#94a3b8" />
            <circle cx="356" cy="108" r="3" fill="#22c55e" />
        </g>
        <g class="da-node n4">
            <rect x="270" y="216" width="60" height="44" rx="8" fill="#0e7490" />
            <rect x="282" y="226" width="36" height="20" rx="3" fill="#cffafe" />
        </g>
    </svg>

    {{-- ── Fase 2: representación ISOMÉTRICA (faux-3D) ─────────────────────── --}}
    <svg viewBox="0 0 480 300" class="da-svg da-3d" xmlns="http://www.w3.org/2000/svg">
        <g class="da3d-float">
            <polygon points="240,60 430,155 240,250 50,155" fill="#eef2ff" stroke="#c7d2fe" stroke-width="1" opacity="0.7" />
            <g stroke-linecap="round" fill="none">
                <line class="da3d-edge" x1="150" y1="120" x2="245" y2="150" />
                <line class="da3d-edge" x1="245" y1="150" x2="335" y2="120" />
                <line class="da3d-edge" x1="245" y1="150" x2="270" y2="205" />
                <line class="da3d-flow ff1" x1="150" y1="120" x2="245" y2="150" />
                <line class="da3d-flow ff2" x1="245" y1="150" x2="335" y2="120" />
                <line class="da3d-flow ff3" x1="245" y1="150" x2="270" y2="205" />
            </g>
            {{-- Router --}}
            <polygon points="118,120 150,136 150,152 118,136" fill="#1e40af" />
            <polygon points="182,120 182,136 150,152 150,136" fill="#2563eb" />
            <polygon points="150,104 182,120 150,136 118,120" fill="#3b82f6" />
            {{-- Switch --}}
            <polygon points="213,150 245,166 245,182 213,166" fill="#0f172a" />
            <polygon points="277,150 277,166 245,182 245,166" fill="#1f2937" />
            <polygon points="245,134 277,150 245,166 213,150" fill="#334155" />
            <polygon points="245,134 261,142 245,150 229,142" fill="#14b8a6" opacity="0.85" />
            {{-- Server --}}
            <polygon points="303,120 335,136 335,152 303,136" fill="#334155" />
            <polygon points="367,120 367,136 335,152 335,136" fill="#475569" />
            <polygon points="335,104 367,120 335,136 303,120" fill="#64748b" />
            {{-- PC --}}
            <polygon points="238,205 270,221 270,237 238,221" fill="#0e7490" />
            <polygon points="302,205 302,221 270,237 270,221" fill="#0891b2" />
            <polygon points="270,189 302,205 270,221 238,205" fill="#22d3ee" />
        </g>
    </svg>
</div>

<style>
    .da-wrap { width: 100%; position: relative; }
    .da-svg { width: 100%; height: auto; display: block; }
    .da-t { fill: #fff; font: 600 11px system-ui, sans-serif; }
    .da-3d { position: absolute; inset: 0; opacity: 0; }

    /* Badges de fase */
    .da-badge { position: absolute; left: 12px; top: 12px; z-index: 2; }
    .da-lbl { position: absolute; left: 0; top: 0; white-space: nowrap; display: inline-flex; align-items: center; gap: 6px;
              font: 600 12px system-ui, sans-serif; color: #0f172a; background: rgba(255,255,255,.9);
              border: 1px solid #e2e8f0; border-radius: 999px; padding: 4px 10px; box-shadow: 0 2px 6px rgba(0,0,0,.06); }
    .da-lbl .dot { width: 8px; height: 8px; border-radius: 50%; }
    .lbl-2d { opacity: 1; }
    .lbl-3d { opacity: 0; }

    /* ── Todo lo animado se activa bajo .da-run (quitarla/ponerla reinicia el ciclo) ── */
    .da-run .lbl-2d { animation: daFadeOut .5s ease 4.8s forwards; }
    .da-run .lbl-3d { animation: daFadeIn .7s ease 5.1s forwards; }

    .da-node { opacity: 0; transform-box: fill-box; transform-origin: center; }
    .da-run .da-node { animation: daPop .6s cubic-bezier(.2,.9,.3,1.2) both; }
    .da-run .da-node.n1 { animation-delay: .2s; }
    .da-run .da-node.n2 { animation-delay: .6s; }
    .da-run .da-node.n3 { animation-delay: 1.0s; }
    .da-run .da-node.n4 { animation-delay: 1.4s; }

    .da-edge { stroke: #94a3b8; stroke-width: 2.5; stroke-dasharray: 320; stroke-dashoffset: 320; }
    .da-run .da-edge { animation: daDraw .7s ease forwards; }
    .da-run .da-edge.e1 { animation-delay: 1.8s; }
    .da-run .da-edge.e2 { animation-delay: 2.3s; }
    .da-run .da-edge.e3 { animation-delay: 2.8s; }

    .da-flow { stroke-width: 2.5; stroke-dasharray: 5 9; opacity: 0; }
    .da-run .da-flow { animation: daAppear .01s linear forwards, daFlow 1s linear infinite; }
    .da-run .da-flow.f1 { stroke: #3b82f6; animation-delay: 2.5s, 2.5s; }
    .da-run .da-flow.f2 { stroke: #22c55e; animation-delay: 3.0s, 3.0s; }
    .da-run .da-flow.f3 { stroke: #6366f1; animation-delay: 3.5s, 3.5s; }

    .da-run .da-ports rect { animation: daBlink 1.6s ease-in-out infinite; }
    .da-run .da-ports rect:nth-child(2n) { animation-delay: .8s; }

    .da-run .da-2d { animation: daFadeOut .8s ease 4.8s forwards; }
    .da-run .da-3d { animation: daFadeIn 1s ease 5.1s forwards; }
    .da3d-float { transform-box: fill-box; transform-origin: center; }
    .da-run .da3d-float { animation: da3dFloat 5s ease-in-out 6s infinite; }
    .da3d-edge { stroke: #94a3b8; stroke-width: 2.5; }
    .da3d-flow { stroke-width: 2.5; stroke-dasharray: 5 9; }
    .da-run .da3d-flow { animation: daFlow 1s linear infinite; }
    .da3d-flow.ff1 { stroke: #3b82f6; }
    .da3d-flow.ff2 { stroke: #22c55e; }
    .da3d-flow.ff3 { stroke: #6366f1; }

    @keyframes daPop { 0% { opacity: 0; transform: scale(.55); } 70% { opacity: 1; transform: scale(1.06); } 100% { opacity: 1; transform: scale(1); } }
    @keyframes daDraw { to { stroke-dashoffset: 0; } }
    @keyframes daAppear { to { opacity: 1; } }
    @keyframes daFlow { to { stroke-dashoffset: -28; } }
    @keyframes daBlink { 0%,100% { opacity: .35; } 50% { opacity: 1; } }
    @keyframes daFadeOut { to { opacity: 0; } }
    @keyframes daFadeIn { from { opacity: 0; } to { opacity: 1; } }
    @keyframes da3dFloat { 0%,100% { transform: translateY(0); } 50% { transform: translateY(-7px); } }

    @media (prefers-reduced-motion: reduce) {
        .da-run .da-node, .da-run .da-edge, .da-run .da-flow, .da-run .da-ports rect,
        .da-run .da-2d, .da-run .da-3d, .da-run .da3d-float, .da-run .da3d-flow,
        .da-run .lbl-2d, .da-run .lbl-3d { animation: none !important; }
        .da-2d { opacity: 0 !important; }
        .da-3d { opacity: 1 !important; }
        .lbl-2d { opacity: 0 !important; }
        .lbl-3d { opacity: 1 !important; }
        .da-node, .da-edge { opacity: 1 !important; stroke-dashoffset: 0 !important; }
    }
</style>

<script>
    (function () {
        var CYCLE = 11000; // duración total antes de reiniciar (ms)
        function init() {
            document.querySelectorAll('.da-wrap:not([data-da-init])').forEach(function (w) {
                w.setAttribute('data-da-init', '1');
                if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                setInterval(function () {
                    w.classList.remove('da-run');
                    void w.offsetWidth; // reflow → reinicia las animaciones
                    w.classList.add('da-run');
                }, CYCLE);
            });
        }
        if (document.readyState !== 'loading') init();
        else document.addEventListener('DOMContentLoaded', init);
    })();
</script>
