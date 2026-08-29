# PLAN — Multiusuario (cuentas, propiedad, roles y compartición)

> Cómo pasar de "una sola persona" a **varios usuarios** trabajando cada uno sobre sus
> proyectos (consultarlos, editarlos), sin pisarse. Creado: 2026-08-26.

## Estado actual (de qué partimos)
- **Auth ya instalado:** Jetstream + Fortify (login, registro, perfil, 2FA) y Sanctum. Las
  rutas del editor (`admin.*`) ya van detrás de `auth`.
- **Roles instalados pero NO cableados:** `spatie/laravel-permission` está migrado (tablas
  de permisos), pero el modelo `User` **aún no usa** el trait `HasRoles`. Teams de Jetstream
  están **desactivados** (`Features::teams()` comentado).
- **Modelo de datos:** `diagram_projects` pertenece a un **cliente** (`client_id`), **no a un
  usuario**. No hay `user_id`/dueño → **cualquier usuario autenticado ve TODOS los proyectos**.
- **Librería de shapes/imágenes** (personalizados, `shape-assets`, `shape-templates.json`) es
  **global/compartida** entre todos.

## Problema a resolver
1. **Credenciales compartidas = malo:** dos personas con la misma cuenta se pisan; si abren el
   **mismo diagrama** a la vez, el autoguardado es "el último gana" (pérdida silenciosa).
2. **Sin propiedad:** hoy no hay separación "mis proyectos" vs "los de otro".

---

## Fase 1 — Cuentas reales + propiedad (ESENCIAL, esfuerzo bajo-medio)
Objetivo: cada persona con su cuenta y **sus** proyectos.

1. **Altas de usuario.** Decidir: ¿registro abierto (Fortify ya lo trae) o **el admin crea
   usuarios**? (recom. admin crea/invita para un entorno de trabajo).
2. **Propiedad en proyectos.** Migración: `diagram_projects.user_id` (dueño) →
   `foreignId('user_id')->constrained('users')`. Estrategia segura: crear **nullable**,
   **backfill** (asignar los existentes a un usuario admin), luego volver obligatorio.
   - `DiagramProject`: `belongsTo(User)`; `User`: `hasMany(DiagramProject)`; agregar `user_id`
     a `$fillable` y asignar `Auth::id()` al crear.
3. **Alcance (scoping).** `index` lista **solo los del usuario** (o los compartidos, Fase 2);
   `vectorialEditor`/`update`/`destroy` **autorizan** que sea el dueño.
4. **Policy.** `DiagramProjectPolicy` (view/update/delete = dueño) + `authorize()` en el
   controlador. Sencillo y robusto.
5. **Clientes:** decidir si el **catálogo de clientes** es compartido (recom.: catálogo común
   de la empresa) o por usuario. Lo natural: clientes compartidos, **proyectos con dueño**.

Con esto se acaba el caos de credenciales y cada quien tiene su espacio. Aprovecha Jetstream.

### Riesgos/decisiones F1
- Backfill de proyectos existentes (asignarlos a un dueño) antes de exigir `user_id`.
- ¿Los clientes son compartidos? (recom. sí).

---

## Fase 2 — Compartir + roles (si hace falta, esfuerzo medio)
1. **Roles con spatie** (ya instalado): añadir `HasRoles` a `User`, **seed** de roles
   `admin` / `editor` / `lector`, asignarlos. Gates/policies por rol:
   - *admin:* gestiona usuarios, clientes y todo; *editor:* crea/edita sus proyectos (y los
     compartidos con permiso de edición); *lector:* solo consulta.
2. **Compartir proyectos.** Dos caminos:
   - **Simple (recom. para empezar):** pivote `diagram_project_user (project_id, user_id,
     permission)` para compartir un proyecto con personas concretas (ver/editar).
   - **Por equipos:** activar `Features::teams()` de Jetstream y que los proyectos pertenezcan
     a un **team** (workspace compartido). Más potente, pero cambia más el modelo.
3. **UI de admin:** pantalla para gestionar usuarios/roles (Jetstream ya trae la base de
   perfil; falta el CRUD de usuarios y asignación de roles).

---

## Fase 3 — Librería compartida vs por usuario (esfuerzo bajo)
- Hoy los shapes/imágenes son **globales**. Decidir:
  - **Compartida (recom.):** "librería de la empresa" que todos usan; edición limitada a
    admin/editor (los shapes base ya están protegidos; faltaría limitar crear/eliminar por rol).
  - **Por usuario/equipo:** subcarpetas y `shape-templates.json` **por usuario/team**;
    aísla las librerías. Sólo si se requiere privacidad entre usuarios.

---

## Concurrencia (importante, aparte de las fases)
- **Hoy:** autoguardado "último que guarda gana" → dos personas en el **mismo** diagrama se
  sobrescriben en silencio.
- **Mínimo recomendable (esfuerzo bajo):** **concurrencia optimista** — guardar con la marca
  de versión/`updated_at`; si en el servidor cambió desde que abriste, **avisar** ("alguien
  más actualizó este diagrama") en vez de sobrescribir; o un **candado suave** ("lo está
  editando X").
- **Colaboración en tiempo real** (varios en el mismo lienzo a la vez, tipo draw.io/Figma):
  proyecto **grande aparte** (websockets con Laravel Reverb + fusión de cambios/CRDT). Sólo si
  de verdad se necesita edición simultánea del mismo diagrama.

---

## Recomendación
- Si serán varios usuarios, **la Fase 1 es prácticamente obligatoria** (evita pérdida de
  trabajo y mezcla de proyectos) y es de **bajo esfuerzo** porque la base de auth ya está.
- **Fase 2** vale la pena si hay responsabilidades distintas (admin vs editor vs lector) o se
  necesita compartir proyectos; si todos son "editores por igual" con lo suyo, F1 basta.
- **Fase 3:** lo más simple es mantener la **librería compartida** (empresa) y, a lo sumo,
  limitar por rol quién crea/borra shapes.
- **Concurrencia:** agregar el **aviso por versión** (barato) aunque no se haga tiempo real.

## Decisiones confirmadas (2026-08-26)
- **Sí serán varios usuarios** accediendo al editor → se ejecutan las 3 fases.
- **Roles:** Admin, Editor, Visor (Lector). Además, **panel de administración con
  checkboxes** para marcar/desmarcar funciones por rol (permisos granulares, no solo el
  rol fijo). → Esto se implementa en **F2** (spatie ya está instalado).
- **Compartir:** librería/clientes **compartidos a nivel empresa**, y **compartir un
  diagrama concreto de un cliente entre usuarios**: p.ej. UsuarioA lo crea y avanza una
  parte, y lo **comparte** con UsuarioB para que continúe/agregue. → **F2** (pivote
  `diagram_project_user` con permiso ver/editar).

## Ejecución por sub-fases (validable cada una)
- **F1a — Propiedad + alcance + policy** (HECHO, a validar): ver "Estado".
- **F1b — Altas de usuario (gestión):** panel para que el admin cree/invite usuarios (o
  habilitar el registro de Fortify). Pendiente.
- **F2a — Roles** (admin/editor/lector) con spatie + panel de permisos por checkbox.
- **F2b — Compartir diagrama** entre usuarios (pivote + UI "Compartir con…").
- **F3 — Librería** (decisión: compartida de empresa, con límite por rol para crear/borrar).
- **Concurrencia — aviso por versión** (recomendado, aparte de las fases).

## Estado
- [~] **F1a — propiedad + alcance + policy** — implementado, **a validar**:
  - [x] migración `user_id` (nullable + backfill al primer usuario) · [x] modelos
    (`DiagramProject::user()`, `User::diagramProjects()`) · [x] `store()` asigna `Auth::id()` ·
    [x] `index()` filtra por dueño · [x] `DiagramProjectPolicy` (view/update/delete = dueño) +
    `authorize()` en editor/iso/update/destroy · [x] `Controller` base con `AuthorizesRequests`.
  - **Falta correr en el servidor:** `php artisan migrate` (y limpiar caché si aplica).
- [~] **F1b-1 — registro sin fricción + rol por defecto** — implementado, **a validar**:
  - [x] `User` usa `HasRoles` (spatie) · [x] `RoleSeeder` crea roles admin/editor/lector
    (idempotente) + bootstrap: primer usuario→admin, demás sin rol→editor · [x]
    `CreateNewUser` (Fortify) asigna **editor** al registrarse · [x] `DatabaseSeeder` llama
    `RoleSeeder`. Registro de Fortify ya venía habilitado y sin verificación de email.
  - **Decisión aplicada:** el usuario se registra y **ya trabaja** (editor), sin esperar a un
    admin. El admin solo ajusta o crea usuarios cuando quiera (F1b-2).
  - **Falta correr en el servidor:** `php artisan db:seed --class=RoleSeeder`
    (y `php artisan permission:cache-reset`). Para hacer admin a alguien más, por ahora vía
    tinker: `User::find(ID)->syncRoles(['admin'])` — la UI llega en F1b-2.
- [~] **F1b-2 + F2 (juntos) — Usuarios + Roles y permisos** — implementado, **a validar**
  (basado en los mockups del portal de inventario, adaptando módulos a este editor):
  - [x] **Super Admin protegido**: migración `is_protected` en users; `Gate::before` concede
    todo al rol `super-admin`; el 1er usuario pasa a super-admin protegido (no borrable ni
    degradable). RoleSeeder reescrito: crea permisos del catálogo, roles
    super-admin/admin/editor/lector y sus defaults.
  - [x] **Catálogo de permisos** `config/permissions.php` + `App\Support\PermissionCatalog`
    (fuente única): módulos Diagramas/Clientes/Shapes/Imágenes/Usuarios × ver/crear/editar/
    eliminar + especiales (exportar, compartir, gestionar roles).
  - [x] **Pantalla Usuarios** (`UsersManager` Livewire): lista con búsqueda/paginación, alta en
    panel lateral (nombre/correo/contraseña/rol), editar, borrar; Super Admin con candado.
  - [x] **Pantalla Roles y permisos** (`RolesPermissions` Livewire): selector de rol, matriz
    módulo×acción + permisos especiales, guardar; Super Admin de solo lectura (bypass).
  - [x] **Aplicación real**: rutas `admin.users`/`admin.roles` (`can:`), sidebar sección
    Administración (visible por permiso), y `can:` en diagramas (crear/editar/eliminar),
    shapes/imágenes (uploads/borrado) y ClientsManager (CRUD + botones ocultos con `@can`).
  - **Deploy (correr en el servidor):**
    1. `php artisan migrate`
    2. `php artisan db:seed --class=RoleSeeder`  (roles + permisos; NO crea usuarios)
    3. `php artisan app:create-super-admin`  (pregunta **correo + contraseña** del Super Admin
       protegido; re-ejecutarlo RESTABLECE la contraseña si se pierde el acceso)
    4. `php artisan permission:cache-reset`
  - **Comando** `app:create-super-admin` (app/Console/Commands/CreateSuperAdmin.php): interactivo
    o con flags `--email= --password= --name=` para CI. Marca la cuenta `is_protected`.
  - **Nota de alcance:** super-admin NO es asignable desde la UI (cuenta de último recurso);
    crear roles personalizados ("+ Crear rol") queda como mejora siguiente.
- [~] **F2b — compartir diagrama + "ver todos"** — implementado, **a validar**:
  - [x] Pivote `diagram_project_user` (permission view/edit) + relaciones `sharedUsers()` /
    `sharedDiagramProjects()` + helper `sharePermissionFor()`.
  - [x] Permiso especial `diagramas.ver_todos` (admin por defecto; super-admin por Gate::before).
  - [x] `DiagramProjectPolicy`: ver = dueño | ver_todos | compartido; editar = dueño |
    compartido-editar; eliminar/compartir = dueño (super-admin bypass).
  - [x] `index` lista propios + compartidos (o TODOS si `ver_todos`), con badge de dueño.
  - [x] **UI Compartir** (`DiagramShare` Livewire): botón por tarjeta (dueño/super) → modal
    para agregar usuario + permiso (ver/editar), cambiar y quitar accesos.
  - **Correr en el servidor:** `php artisan migrate` · `php artisan db:seed --class=RoleSeeder`
    (crea el permiso nuevo) · `php artisan permission:cache-reset` · `php artisan optimize:clear`.
  - **Nota:** tu cuenta (super-admin) ya ve todo. Para que el **rol admin** vea todo, marca
    "Ver todos los diagramas" en Roles y permisos (el rol admin ya existente no lo toma solo).
    Un **lector** compartido con "editar" podrá abrir pero no guardar (su rol es de solo lectura);
    para editar compartidos, dale rol editor.
- [x] **F3 — Librería de recursos: DECIDIDO = compartida de empresa (Opción A).**
  - Los shapes (`shape-templates.json`), imágenes (`media/shape-assets`, `media/personalizados`)
    y paquetes de vendor son **comunes a todos**: cualquier usuario puede **usarlos** en el editor.
  - **Quién la administra** ya lo gobiernan los permisos de F2: `shapes.ver`/`imagenes.ver` los
    tienen todos (incl. lector, para usarlos); `shapes.crear|editar|eliminar` e `imagenes.*` solo
    editor/admin/super. Los shapes **base** siguen sin poder borrarse (protegidos en el builder).
  - **Sin cambios de código**: es el estado actual + los permisos ya cableados. Opción B (privada
    por usuario) / C (híbrida) quedan descartadas salvo que se requiera privacidad entre usuarios.
- Concurrencia:
  - [~] **Presencia de edición** — implementado, **a validar**: tabla `diagram_project_editors`
    (heartbeat), endpoint `admin.assembler.presence` (authorize view), módulo `presence.js`
    (latido cada 15s + `sendBeacon(leave)` al salir) y **badge centrado en la barra de estado**
    (ámbar con pulso) "«Fulano» está editando este diagrama". Correr: `php artisan migrate` +
    `npm run build`.
  - [~] **Aviso por versión (guardado)** — implementado, **a validar**: columna `version` en
    `diagram_projects` (se incrementa al guardar); el editor manda `base_version`; si el servidor
    ya avanzó (otra persona guardó) responde **409** y `presence.js` muestra un **banner rojo**
    con **Recargar** / **Guardar de todos modos** (fuerza, sobrescribe). El autosave se pausa
    hasta resolver, para no pisar en silencio. Correr: `php artisan migrate` + `npm run build`.
    Con esto el bloque de concurrencia (presencia + versión) queda completo.
