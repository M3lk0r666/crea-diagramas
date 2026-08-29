Modelos 3D (GLB) para la Vista 3D / isométrica
==============================================

Coloca aquí los modelos de los equipos, uno por archivo, nombrados EXACTAMENTE
con la clave del ícono (las mismas 23 claves del editor 2D). Ejemplos:

    access_switch.glb
    core_switch.glb
    router.glb
    firewall.glb
    server_rack.glb
    ap.glb
    pc_desktop.glb
    ...

El visor mapea automáticamente iconKey -> /assets/models3d/{clave}.glb.
Los que falten se muestran como cubo placeholder, así puedes ir agregándolos
de a poco.

------------------------------------------------------------------------------
SHAPES (equipos genéricos por plantilla: switch 24/48, router, firewall, etc.)
------------------------------------------------------------------------------
Los "Shapes" (categoría "Shapes" de la paleta) usan un nombre con prefijo
"shape-" + el id de la plantilla, para NO chocar con los GLB de los íconos SVG
(que arriba usan su iconKey). Nombres EXACTOS:

    shape-switch-24.glb
    shape-switch-48.glb
    shape-router.glb
    shape-firewall.glb
    shape-patch-panel.glb
    shape-access-point.glb
    shape-switch-stack.glb

El visor mapea plantilla -> /assets/models3d/shape-{plantilla}.glb. Los que
falten se muestran como CAJA placeholder (con su franja de color). Puedes
reutilizar un modelo existente copiándolo con el nombre nuevo (p. ej.
`copy router.glb shape-router.glb`) o hacer uno dedicado.

Nota: soltar un .glb nuevo sólo requiere RECARGAR la Vista 3D (no recompilar).

Recomendaciones de export desde Blender:
- Formato: glTF Binary (.glb), con "+Y Up".
- Origen del objeto en la BASE centrada (para que se apoye en el piso).
- Aplica transforms (Ctrl+A -> All Transforms) antes de exportar.
- Low-poly, materiales Principled BSDF con colores planos, sin Draco por ahora.
- Diseña cada equipo cabiendo ~1 unidad (el visor normaliza tamaño y base de todos modos).
