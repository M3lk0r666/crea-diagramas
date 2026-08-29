# Despliegue a producción — Editor de Diagramas (crea-diagramas)

Guía reproducible para instalar el sistema en un servidor **Ubuntu Server + Apache + MySQL** desde cero, con el usuario `deploy`. Sigue los pasos en orden.

> Todos los archivos de apoyo están en la carpeta `deploy/` del proyecto:
> `deploy.sh` (raíz), `deploy/make-selfsigned-cert.sh`, `deploy/backup.sh`,
> `deploy/apache-crea-diagramas.conf`, `deploy/apache-crea-diagramas-ssl.conf`,
> `deploy/env.production.example`, `deploy/crontab.example`.

---

## 1. Requisitos del servidor

- **Ubuntu Server 22.04 LTS** (o superior).
- **PHP 8.2+** con extensiones: `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip`.
- **MySQL 8** (o MariaDB 10.6+).
- **Apache 2.4** con módulos `rewrite`, `ssl`, `headers`.
- **Composer 2**.
- **Node.js 18+ y npm** (imprescindible: compila el editor 2D modular y el visor 3D con Vite).
- **Git**.

### 1.1 Instalar paquetes

```bash
sudo apt update
sudo apt install -y apache2 mysql-server git unzip \
  php php-cli php-fpm php-mysql php-mbstring php-xml php-curl php-zip \
  php-gd php-bcmath php-intl libapache2-mod-php
# Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
# Node LTS
curl -fsSL https://deb.nodesource.com/setup_18.x | sudo -E bash -
sudo apt install -y nodejs
```

### 1.2 Usuario de despliegue

```bash
sudo adduser deploy
sudo usermod -aG www-data deploy
```

---

## 2. Base de datos

```bash
sudo mysql
```
```sql
CREATE DATABASE crea_diagramas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'crea_user'@'127.0.0.1' IDENTIFIED BY 'CAMBIA_ESTA_CLAVE';
GRANT ALL PRIVILEGES ON crea_diagramas.* TO 'crea_user'@'127.0.0.1';
FLUSH PRIVILEGES;
EXIT;
```

---

## 3. Código y configuración

```bash
sudo mkdir -p /var/www/html/crea-diagramas
sudo chown deploy:www-data /var/www/html/crea-diagramas
sudo -u deploy git clone <URL_DEL_REPO> /var/www/html/crea-diagramas
cd /var/www/html/crea-diagramas

# .env de producción
cp deploy/env.production.example .env
nano .env    # ajustar APP_URL, credenciales de BD, etc.
```

En `.env` verifica: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://editor-diagramas.netjernetworks.net`, datos de `DB_*` y `SESSION_SECURE_COOKIE=true`.

---

## 4. Primer despliegue

El script `deploy.sh` es idempotente (sirve para instalar y para actualizar):

```bash
cd /var/www/html/crea-diagramas
chmod +x deploy.sh deploy/*.sh
SKIP_GIT=1 ./deploy.sh     # primera vez: ya clonamos, evitamos git pull
```

Hace: `composer install --no-dev`, `key:generate` (si falta), `npm ci && npm run build`, `migrate --force`, `storage:link`, cachés de config/rutas/vistas/eventos, permisos y sale de mantenimiento.

### 4.1 Datos iniciales (solo la primera vez)

```bash
cd /var/www/html/crea-diagramas
# Roles y permisos (admin / editor / lector + super-admin). NO crea usuarios de prueba.
sudo -u deploy php artisan db:seed --class=RoleSeeder --force

# Crear el Super Admin (pregunta correo + contraseña, o pásalos por opción):
sudo -u deploy php artisan app:create-super-admin
#   o desatendido:  php artisan app:create-super-admin --name="Admin" --email=admin@tu-dominio --password='...'
```

> **Clientes de ejemplo (opcional, solo para las pruebas):** el `ClientSeeder` crea
> clientes demo con diagramas de ejemplo. Útil para el piloto, **no** para datos reales:
> `sudo -u deploy php artisan db:seed --class=ClientSeeder --force`.
> No uses `php artisan db:seed` a secas en producción: el `DatabaseSeeder` por defecto
> también crea un usuario de prueba (`test@example.com`).

### 4.2 Registro de usuarios (decisión de seguridad)

El registro público (`/register`, Jetstream/Fortify) viene **habilitado** en
`config/fortify.php` (`Features::registration()`). Para un piloto controlado en el que
solo entren usuarios que tú crees, conviene **cerrarlo**: comenta esa línea, y crea los
usuarios desde la administración o con `app:create-super-admin`. Si prefieres que la
gente se registre sola, déjalo como está.

### 4.3 Permisos de carpetas (configuración una sola vez)

```bash
cd /var/www/html/crea-diagramas
sudo chown -R deploy:www-data .
# Directorios 2775 (setgid: los archivos nuevos heredan el grupo www-data)
sudo find . -type d -exec chmod 2775 {} +
sudo find . -type f -exec chmod 664 {} +
sudo usermod -aG www-data deploy
# Que git ignore cambios de bits de permiso (evita 'M storage/.../.gitignore')
git config core.fileMode false
```

**Hacer ejecutables los scripts** — hazlo una vez en tu PC de desarrollo y súbelo (Windows
no guarda el bit de ejecución; sin esto, en el servidor sale `Permission denied` al correr
`./deploy.sh`, sobre todo tras un `git reset --hard`):

```bash
git update-index --chmod=+x deploy.sh deploy/backup.sh deploy/make-selfsigned-cert.sh
git commit -m "Scripts de despliegue ejecutables"
git push
```

> Mientras tanto, en el servidor ejecuta con **`bash deploy.sh`** (no requiere el bit de
> ejecución) o dale permiso con `chmod +x deploy.sh`.

---

## 5. Apache (VirtualHost)

```bash
sudo a2enmod rewrite ssl headers
sudo cp deploy/apache-crea-diagramas.conf     /etc/apache2/sites-available/crea-diagramas.conf
sudo cp deploy/apache-crea-diagramas-ssl.conf /etc/apache2/sites-available/crea-diagramas-ssl.conf
# Ambos ya traen ServerName editor-diagramas.netjernetworks.net y DocumentRoot /var/www/html/crea-diagramas/public.
sudo nano /etc/apache2/sites-available/crea-diagramas-ssl.conf   # revisa las rutas de certificado
```

---

## 6. HTTPS (certificado autofirmado local)

Recomendado en red interna con DNS propio (dominio no validable por una CA pública).

```bash
# Genera el certificado (CN = dominio con que accederás)
sudo ./deploy/make-selfsigned-cert.sh editor-diagramas.netjernetworks.net
#   o por IP:  sudo CN=192.168.1.10 ./deploy/make-selfsigned-cert.sh
```

Esto crea `/etc/ssl/crea-diagramas/crea-diagramas.crt` y `.key`, ya apuntados en
`apache-crea-diagramas-ssl.conf` (Opción A). Al ser autofirmado, el navegador mostrará una
advertencia la primera vez; para quitarla, importa el `.crt` como entidad de confianza en
los equipos cliente (o distribúyelo por GPO en el dominio).

> **Let's Encrypt (si el dominio fuera público):** `sudo apt install -y certbot python3-certbot-apache`
> y `sudo certbot --apache -d editor-diagramas.netjernetworks.net`; luego comenta la Opción A
> del `-ssl.conf` y descomenta la Opción B.

### Activar el sitio

```bash
sudo a2ensite crea-diagramas crea-diagramas-ssl
sudo a2dissite 000-default default-ssl 2>/dev/null || true
sudo apache2ctl configtest      # debe decir "Syntax OK"
sudo systemctl reload apache2
```

Prueba en el navegador: `https://editor-diagramas.netjernetworks.net`.

---

## 7. Respaldos (cron)

```bash
sudo -u deploy crontab -e
# pega el contenido de deploy/crontab.example
```

Contenido (ver `deploy/crontab.example`): respaldo diario de BD + storage a las 02:30
(conserva 14 días). El editor no define tareas programadas hoy, así que la línea de
`schedule:run` va comentada (déjala lista por si se agregan a futuro).

---

## 8. Respaldos y restauración

- **Respaldo manual:** `sudo -u deploy ./deploy/backup.sh` (BD comprimida + `storage/app/public`, conserva 14 días en `/var/backups/crea-diagramas`).
- **Restaurar BD:**
  ```bash
  gunzip < /var/backups/crea-diagramas/db_YYYYMMDD_HHMMSS.sql.gz | \
    mysql -u crea_user -p crea_diagramas
  ```
- **Restaurar storage:**
  ```bash
  tar xzf /var/backups/crea-diagramas/storage_YYYYMMDD_HHMMSS.tar.gz -C /var/www/html/crea-diagramas
  ```

---

## 9. Actualizaciones posteriores

```bash
cd /var/www/html/crea-diagramas
sudo -u deploy ./deploy.sh        # git pull + composer + build + migrate + cachés
```

---

## 10. Checklist de puesta en marcha

- [ ] `APP_ENV=production` y `APP_DEBUG=false` en `.env`.
- [ ] `APP_KEY` generada.
- [ ] BD creada y migrada; `RoleSeeder` corrido; Super Admin creado (`app:create-super-admin`).
- [ ] `npm run build` ejecutado (existe `public/build/`).
- [ ] `storage:link` hecho (los íconos SVG en `storage/app/public/media` se ven).
- [ ] Apache con `rewrite`, `ssl`, `headers`; `configtest` = OK.
- [ ] HTTPS operativo (autofirmado); HTTP redirige a HTTPS.
- [ ] Respaldo diario programado (cron).
- [ ] Decisión de registro tomada (abierto o cerrado, ver 4.2).
- [ ] `/` redirige a `/admin`; login OK; roles muestran solo lo permitido.
- [ ] Editor 2D abre; **Ver en 3D** funciona; exportar PDF/imagen OK.

---

## 11. Rollback

Si un despliegue sale mal:

```bash
cd /var/www/html/crea-diagramas
sudo -u deploy php artisan down
git log --oneline -n 5                      # identifica el commit estable anterior
sudo -u deploy git checkout <commit_estable>
sudo -u deploy composer install --no-dev --optimize-autoloader
sudo -u deploy npm ci && npm run build
# Si el fallo fue por una migración:
sudo -u deploy php artisan migrate:rollback --force     # o restaura el respaldo de BD
sudo -u deploy php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
sudo -u deploy php artisan up
```

Para fallos de datos, restaura el último respaldo (sección 8). Mantén siempre el respaldo previo antes de una actualización con migraciones.
