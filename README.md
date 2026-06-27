# 💰 FinControl — Para Hostinger con Base de Datos

## 📁 Estructura del proyecto

```
fincontrol-hostinger/
├── index.html          ← Aplicación completa
├── api/
│   ├── config.php      ← ⚠️ EDITA ESTO primero
│   ├── login.php       ← API de autenticación
│   ├── datos.php       ← API de datos (cargar/guardar)
│   ├── logout.php      ← API de cierre de sesión
│   ├── database.sql    ← Script para crear la BD
│   └── .htaccess       ← Seguridad del API
└── README.md
```

---

## 🚀 Pasos para publicar en Hostinger

### PASO 1 — Comprar hosting y dominio
- Ve a **hostinger.com** → Plan Business o Premium (incluye MySQL)
- Compra también tu dominio (ej: `misprestamos.com`)

### PASO 2 — Crear la base de datos MySQL

1. Panel Hostinger → **Hosting** → **Administrar**
2. Menú izquierdo → **Bases de datos** → **MySQL**
3. Crea una base de datos:
   - Nombre: `fincontrol`
   - Usuario: (copia el usuario que genera)
   - Contraseña: (pon una segura y guárdala)
4. Click en **phpMyAdmin** → selecciona tu BD → pestaña **SQL**
5. Pega todo el contenido de `api/database.sql` → Ejecutar

### PASO 3 — Editar config.php

Abre `api/config.php` y edita estas 4 líneas:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'u123456_fincontrol');  // ← tu usuario + _fincontrol
define('DB_USER', 'u123456_fincontrol');  // ← mismo
define('DB_PASS', 'TU_CLAVE_AQUI');       // ← la clave que pusiste
define('API_SECRET', 'pon_una_clave_larga_aqui_2024'); // ← cualquier texto largo
define('ALLOWED_ORIGIN', 'https://tudominio.com');     // ← tu dominio
```

### PASO 4 — Subir los archivos

**Opción A — File Manager de Hostinger:**
1. Panel → **Archivos** → **Administrador de archivos**
2. Entra a la carpeta `public_html`
3. Sube `index.html` directamente ahí
4. Crea carpeta `api` dentro de `public_html`
5. Sube todos los archivos de `api/` dentro de esa carpeta

**Opción B — FTP (FileZilla):**
```
Host:     ftp.tudominio.com
Usuario:  tu usuario FTP de Hostinger
Clave:    tu clave FTP
Puerto:   21
```
Sube todo a `/public_html/`

### PASO 5 — Conectar tu dominio

En Hostinger → **Dominios** → apunta tu dominio a los nameservers de Hostinger (ns1.dns-parking.com, ns2.dns-parking.com) o configura los DNS si ya lo tienes.

### PASO 5 — Verificar que todo funciona

Abre en tu navegador:
```
https://tudominio.com/api/health.php
```
Debes ver algo así:
```json
{
  "api": "ok",
  "db": "ok",
  "php": "8.x.x",
  "time": "2024-...",
  "registros": {
    "sesiones_activas": 0,
    "tiene_datos": false
  }
}
```
Si `"db": "ok"` → todo está bien, ya puedes entrar a la app.
Si `"db": "error"` → revisa los datos en `api/config.php`.

### PASO 6 — Entrar y cambiar la contraseña

1. Ve a `https://tudominio.com`
2. Usuario: `admin` · Contraseña: `admin123`
3. **Configuración → Seguridad → cambia la contraseña YA**

---

- Usuario: `admin`
- Contraseña: `admin123`
- **Inmediatamente** ve a Configuración → Seguridad y cambia la contraseña

---

## 🔒 Seguridad importante

- ❌ NO dejes `admin123` como contraseña en producción
- ✅ El archivo `config.php` está bloqueado por `.htaccess`
- ✅ El archivo `database.sql` está bloqueado por `.htaccess`
- ✅ Las sesiones expiran en 24 horas
- ✅ Los sub-usuarios solo ven datos de su grupo

---

## 💾 ¿Cómo se guardan los datos ahora?

Con Hostinger los datos se guardan en **MySQL en el servidor**:
- Funcionan en **cualquier dispositivo** con tu dominio
- No se pierden si limpias el navegador
- Puedes entrar desde el teléfono, tablet y computadora simultáneamente
- Backup automático de Hostinger (según tu plan)

---

## 🆘 Solución de problemas

**Error "Error de conexión"**
→ Verifica los datos en `config.php`

**Pantalla en blanco**
→ Panel Hostinger → Logs de errores PHP

**API no responde**
→ Verifica que PHP 8.0+ esté activo en tu hosting

**No puedo subir archivos**
→ Usa el File Manager del panel de Hostinger
