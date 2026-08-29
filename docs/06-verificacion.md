# 06 — Verificación end-to-end (Fase 6)

> Guía para validar el módulo completo en el entorno local (XAMPP).
> La verificación estática de consistencia (rutas ↔ vistas ↔ controladores ↔ modelos ↔ assets) ya está OK.

---

## A. Preparación (una vez)

Ejecuta en la raíz del proyecto (`C:\xampp\htdocs\laravel\crea-diagramas`):

```bash
php artisan storage:link      # publica storage/app/public → public/storage (íconos SVG)
composer install              # si falta alguna dependencia
npm install && npm run build  # compila CSS/JS (ya validado que compila)
php artisan migrate:fresh --seed
```

> `migrate:fresh` **borra la base de datos** y la recrea con datos demo. Si ya tienes datos que conservar, usa `php artisan migrate` + `php artisan db:seed --class=ClientSeeder`.

Verificación rápida por consola:

```bash
php artisan route:list --name=assembler   # 6 rutas admin.assembler.*
php artisan route:list --name=clients     # 4 rutas admin.clients.*
php artisan tinker --execute="echo App\Models\Client::count().' clientes / '.App\Models\DiagramProject::count().' diagramas';"
```

Esperado: 6 + 4 rutas sin errores; 4 clientes y 9 diagramas demo.

---

## B. Módulo Clientes  (`/admin/clients`)

- [ ] El sidebar muestra **Clientes**; la vista lista los 4 clientes demo con su nº de diagramas.
- [ ] **Nuevo cliente** → modal → crear. Aparece en la tabla con mensaje de éxito.
- [ ] Crear con un nombre **repetido** → el modal se reabre mostrando “Ya existe un cliente con ese nombre”.
- [ ] **Editar** (lápiz) → modal precargado → guardar cambios.
- [ ] **Buscar** por nombre o descripción filtra la tabla.
- [ ] **Eliminar** (papelera) → confirma; si el cliente tiene diagramas, el aviso menciona la cascada. Al aceptar, se borran cliente y sus diagramas.

---

## C. Listado de Diagramas  (`/admin/assembler`)

- [ ] Las tarjetas se muestran **agrupadas por cliente**, con un encabezado y el conteo por grupo.
- [ ] **Filtrar por cliente** deja solo los diagramas de ese cliente; **Quitar filtro** vuelve a todos.
- [ ] Botones de la tarjeta (**Abrir editor** / eliminar) alineados y de igual altura.
- [ ] **+ Nuevo diagrama** abre un **modal** (no navega). Si hay un cliente filtrado, viene preseleccionado.
- [ ] Crear con datos válidos → redirige al **editor** del diagrama nuevo.
- [ ] Enviar el modal sin cliente/nombre → se reabre con los errores en español.

---

## D. Editor vectorial  (`/admin/assembler/{id}/vectorial`)

**Primera vez:** se abre la ventana de **Ayuda/atajos** (luego con la tecla `?` o el botón `?`).

### Elementos
- [ ] Click en un ícono de la paleta → aparece un nodo centrado.
- [ ] **Arrastrar** un ícono al lienzo → se crea donde sueltas y abre el modal **Nombre + IP**.
- [ ] Doble-clic en un nodo → editar Nombre e IP; la IP se muestra en azul bajo el nombre.
- [ ] Buscador de la paleta filtra los íconos; están en **3 columnas**.
- [ ] **Tabla VLAN**: doble-clic → editor con **título + filas** (agregar/quitar) → guardar.
- [ ] **Info Box**: doble-clic → editor con **título + contenido** → guardar.
- [ ] **Texto** libre desde la barra.

### Conexiones
- [ ] Herramienta **Conectar** (o `C`) → click nodo A → click nodo B → **modal** con puerto origen/destino, color (7 presets) y trazo (recto/ortogonal). “Aceptar” dibuja con etiquetas de puerto; “Omitir” sin puertos.
- [ ] Al **mover un nodo**, sus líneas y etiquetas lo siguen; la línea sale del **borde** del equipo.
- [ ] Seleccionar un enlace → **doble-clic en la línea agrega un punto**; arrastra los puntos azules; **doble-clic en un punto lo quita**.
- [ ] En **Propiedades** aparece el botón **Cambiar a recto/ortogonal**.

### Capas
- [ ] Panel **Capas**: crear capa, hacerla activa, renombrar, eliminar.
- [ ] El **ojo** oculta/muestra los elementos de esa capa (también fuera de las exportaciones).
- [ ] **Mover selección aquí** reasigna los elementos seleccionados a la capa activa.

### Vista / utilidades
- [ ] Checkbox **Grid** muestra/oculta la cuadrícula (persiste al recargar).
- [ ] **Tema** Azul / Blanco / Negro (persiste).
- [ ] **Layout** ordena los nodos; **Ajustar** encuadra el contenido.
- [ ] Zoom con rueda; Pan con Espacio+arrastrar; **Deshacer/Rehacer** (Ctrl+Z / Ctrl+Y).

### Guardado y restauración
- [ ] **Ctrl+S** o botón Guardar → “Guardado ✓ hora”.
- [ ] **Recargar la página** → el diagrama se restaura idéntico (nodos, IPs, conexiones, puntos, puertos, VLAN, Info, capas, trazo).
- [ ] Autoguardado cada 30 s (queda registrado el estado).

### Exportación
- [ ] **PNG** (fondo transparente), **JPEG** (fondo blanco), **SVG**, **Región** → descargan recortado al contenido, sin handles ni cuadrícula.

---

## E. Criterio de aprobación

La Fase 6 se considera superada cuando A–D pasan sin errores en consola del navegador ni excepciones de Laravel, y la recarga del editor restaura el diagrama exactamente como se guardó.
