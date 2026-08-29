# Flujo de trabajo: desarrollo → producción

Ciclo para pasar cambios de tu PC (XAMPP) al servidor de producción (Ubuntu).

```
   PC de desarrollo (XAMPP)                  Repositorio Git            Servidor de producción (Ubuntu)
   C:\xampp\htdocs\laravel\crea-diagramas   (GitHub/GitLab/…)          /var/www/html/crea-diagramas
   ── programas y pruebas ──►  git push  ──►  (remoto)  ──►  ./deploy.sh  ──►  en línea
```

Usuario de despliegue en el servidor: **`deploy`**. Dominio: **editor-diagramas.netjernetworks.net**.

---

## 0. Configuración una sola vez (primera instalación en el servidor)

```bash
cd /var/www/html/crea-diagramas

# Propietario y permisos correctos (algunos archivos los crea www-data)
sudo chown -R deploy:www-data .
sudo find . -type d -exec chmod 2775 {} +      # dirs con setgid: heredan grupo www-data
sudo find . -type f -exec chmod 664 {} +
sudo usermod -aG www-data deploy               # deploy dentro del grupo www-data

# Que git ignore cambios de bits de permiso (evita 'M storage/.../.gitignore')
git config core.fileMode false
```

Y **desde tu PC de desarrollo** (una vez), para que los scripts vengan ejecutables al
clonar/actualizar (Windows no guarda el bit de ejecución; sin esto, en el servidor sale
`-bash: ./deploy.sh: Permission denied`):

```bash
git update-index --chmod=+x deploy.sh deploy/backup.sh deploy/make-selfsigned-cert.sh
git commit -m "Scripts de despliegue ejecutables"
git push
```

> Mientras no hagas esto, en el servidor ejecuta con **`bash deploy.sh`** (no requiere el bit
> de ejecución) o dale permiso con `chmod +x deploy.sh` antes de `./deploy.sh`.
>
> **Este fue el problema que ya vivimos:** el `git clone` traía `deploy.sh` sin bit de
> ejecución; al dárselo con `chmod +x` en el servidor, git lo marcaba como cambio y bloqueaba
> el `pull`. La solución permanente es poner el bit desde Windows con `git update-index --chmod=+x`
> (arriba); la inmediata, correrlo con `bash deploy.sh`. El `deploy.sh` además hace
> `git config core.fileMode false` + `reset --hard`, que elimina ese ruido de raíz.

---

## 1. En tu PC (desarrollo)

```bash
cd C:\xampp\htdocs\laravel\crea-diagramas

# subir cambios al repositorio remoto
git add .
git commit -m "Descripción del cambio"
git push origin main
```

> Nunca subas `.env` ni `vendor/` ni `node_modules/` (ya están en `.gitignore`).
> Recuerda: tras tocar JS del editor 2D modular (`resources/js/network-editor/*`) o del
> visor 3D (`resources/js/iso/*`), el servidor recompila solo con `npm run build` dentro de
> `deploy.sh`; no necesitas subir `public/build/`.

---

## 2. En el servidor de producción

Entra como el usuario `deploy` y ejecuta el script (que hace el `git pull` y todo lo demás).
**No lo corras con `sudo`** — se ejecuta como `deploy`; solo el paso de permisos usa sudo internamente.

```bash
ssh deploy@IP-DEL-SERVIDOR
cd /var/www/html/crea-diagramas
./deploy.sh
# si diera 'command not found' (sin bit de ejecución):  bash deploy.sh
```

Eso: baja el código nuevo, instala dependencias, compila assets (editor 2D + visor 3D),
corre migraciones, limpia/cachea y ajusta propietario/permisos. Si algo falla, te avisa y
deja la app operable.

### Variables opcionales del deploy

```bash
BRANCH=main ./deploy.sh                     # desplegar otra rama
SKIP_GIT=1 ./deploy.sh                       # no tocar git (solo recompilar/migrar)
SKIP_PERMS=1 ./deploy.sh                      # no ajustar propietario/permisos
DEPLOY_OWNER=deploy:www-data ./deploy.sh      # propietario a fijar (default ya es este)
PHP_BIN=/usr/bin/php8.2 ./deploy.sh           # binarios si no están en PATH
```

---

## 3. Reglas de oro

- **No edites archivos en el servidor** (sobre todo `deploy.sh`). Todo cambio se hace en tu PC y se sube por git. Editar en el servidor rompe el `git pull`.
- **No corras `sudo ./deploy.sh`**: se corre como `deploy` (`./deploy.sh`); el script usa `sudo` solo donde lo necesita.
- **Migraciones nuevas**: el `deploy.sh` las corre solo (`migrate --force`). Antes de un despliegue con migraciones, haz respaldo: `./deploy/backup.sh`.
- **Datos**: en producción siembra solo roles (`db:seed --class=RoleSeeder --force`) y crea el admin con `php artisan app:create-super-admin`. Los clientes demo (`ClientSeeder`) son opcionales y solo para pruebas.

---

## 4. El servidor es un ESPEJO del remoto

Regla de oro: **nunca hagas `git commit` ni edites archivos en el servidor.** El `deploy.sh`
sincroniza con `git fetch` + `git reset --hard origin/main`, es decir, **fuerza al servidor a
quedar idéntico al remoto** y descarta cualquier cambio/commit local. Esto evita de raíz los
líos de git (cambios de permisos, ramas divergentes, ediciones locales).

`git reset --hard` **no toca** archivos ignorados: `.env`, `storage/app` (uploads/logo/íconos),
`vendor/` y `node_modules/` se conservan.

Si alguna vez el `git pull` manual se queja de "divergent branches" (porque quedó un commit
local viejo en el servidor), límpialo una vez:

```bash
cd /var/www/html/crea-diagramas
git fetch origin
git reset --hard origin/main      # servidor idéntico al remoto
./deploy.sh
```

Recordatorio de causas ya resueltas por el script:
- `command not found` / `Permission denied` en `./deploy.sh` → faltaba el bit de ejecución (Windows no lo guarda; el `reset --hard` lo deja sin permiso). Solución inmediata: `bash deploy.sh`. Permanente: marcar los scripts ejecutables en git (sección 0).
- `Operation not permitted` en chmod → archivos creados por www-data; el script hace `sudo chown` antes.
- `M storage/.../.gitignore` / ramas divergentes → el `reset --hard` + `core.fileMode false` los eliminan.

---

## 5. Rollback rápido (si un despliegue sale mal)

```bash
cd /var/www/html/crea-diagramas
php artisan down
git checkout <commit_estable_anterior>     # git log --oneline para ver los commits
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate:rollback --force        # solo si el fallo fue por una migración
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```

Para más detalle, ver `docs/DESPLIEGUE.md`.
