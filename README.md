# ♻ EcoLoop
**Gestión, clasificación y trazabilidad de residuos sólidos**
Universidad de Investigación y Desarrollo (UDI) — Sede Barrancabermeja
Área de Bienestar Universitario

Prototipo web **responsive** construido con **PHP + SQL (MySQL) + HTML/CSS nativos**,
bajo arquitectura **MVC clásica** (sin frameworks de CSS; iconos **Phosphor Icons** y fuentes
**Sora/Inter** servidos localmente desde `public/vendor/`, sin depender de CDN externo):

```
EcoLoop/
├── index.php               # Front controller (todas las rutas pasan por aquí)
├── .htaccess               # Reescritura a index.php + bloqueo de carpetas internas
├── BD/                     # Base de datos
│   ├── ecoloop.sql         # Esquema (rol, usuario, tipo_material, zona, recoleccion, auditoria)
│   ├── migracion_fotos.sql # Migración: columna `foto` en recoleccion (BD ya existente)
│   ├── seed.php            # Datos iniciales (php BD/seed.php)
│   └── datos_prueba.php    # Datos de prueba en TODAS las tablas (php BD/datos_prueba.php)
├── config/
│   └── configuracion.php   # Constantes, rutas base, BD y autoload de clases
├── core/                   # Núcleo del MVC
│   ├── database.php        # Conexión PDO (instancia única, sentencias preparadas)
│   ├── Controller.php      # Controlador base
│   ├── Model.php           # Modelo base (PDO)
│   ├── Request.php         # Petición HTTP ($_GET/$_POST y datos del servidor)
│   ├── Response.php        # Respuestas: vistas, redirects, mensajes, descargas
│   ├── Session.php         # Sesión propia en archivos del servidor (sin $_SESSION)
│   ├── Autenticacion.php   # Control de acceso por sesión y rol
├── libs/
│   └── tfpdf/              # Librería tFPDF (generación de PDF) + fuentes core
│       ├── tfpdf.php
│       └── font/
├── controller/             # Controladores de la aplicación
│   ├── AuthController.php
│   ├── OperativoController.php
│   ├── PanelController.php
│   └── ReporteController.php
├── entities/               # Entidades: clases con constructor + getters/setters
│   ├── Usuario.php  ├── Rol.php  ├── TipoMaterial.php
│   ├── Zona.php     ├── Recoleccion.php  └── Auditoria.php
├── model/                  # Modelos (TODO el SQL vive aquí, con PDO preparado)
│   ├── UsuarioModel.php  ├── RolModel.php  ├── TipoMaterialModel.php
│   ├── ZonaModel.php  ├── RecoleccionModel.php  ├── AuditoriaModel.php
│   └── ReporteModel.php
├── public/                 # Único directorio accesible desde el navegador
│   ├── css/styles.css      # Diseño "Eco Premium": responsive, glassmorphism, animaciones CSS + @media print (etiquetas QR)
│   ├── js/app.js           # Barra lateral, modales y modal de confirmación
│   ├── js/qr.js            # Códigos QR por zona: render, descarga PNG de alta calidad e impresión de etiqueta
│   ├── js/charts.js        # Gráficas interactivas del resumen (Chart.js): tendencia kg/l, barras por zona, dona por material
│   ├── js/foto.js          # Foto de evidencia: vista previa, quitar/volver a tomar y compresión ligera en cliente
│   ├── favicon.svg         # Ícono de la app
│   ├── uploads/            # Fotos de evidencia subidas (public/uploads/recolecciones, .htaccess bloquea PHP)
│   └── vendor/             # Librerías descargadas LOCALMENTE (funciona offline):
│       ├── fonts/          #   Sora + Inter (Google Fonts, woff2) + fonts.css
│       ├── phosphor/       #   Phosphor Icons (regular + fill, webfont woff2 + style.css)
│       ├── qrcode/         #   qrcode-generator (UMD) — generación de QR en cliente
│       └── chartjs/        #   Chart.js 4 UMD — gráficas interactivas del panel
├── vistas/                 # Vistas (páginas PHP del servidor)
│   ├── auth/login.php
│   ├── layouts/main.php    # Layout con barra lateral izquierda
│   ├── layouts/auth.php
│   ├── panel/dashboard.php
│   ├── operativo/index.php
│   └── partials/           # flash (modal de confirmación), form_usuario, form_material, form_zona
└── view/
    └── error/404.php       # Página de error 404
```

- **Modelo** (`model/`): clases PHP con **PDO y sentencias preparadas**; devuelven/hidratan
  **entidades** (`entities/`) con getters/setters. Base de datos `ecoloop` normalizada.
- **Vista** (`vistas/`, `view/`): páginas PHP renderizadas en el servidor. El **menú es una barra
  lateral izquierda** que se puede contraer/expandir (escritorio) y desplegar con el botón de
  menú (móvil). Todos los iconos son **Phosphor Icons** (`<i class="ph ph-truck"></i>`). Las
  **ventanas modales** se abren con `:target`/`.open` y se cierran solas (clic fuera, Escape o
  al enviar el formulario); tras cada acción aparece un **modal de confirmación** que dura
  ~1 segundo ("se ha creado/editado/eliminado...").
- **Controlador** (`controller/`): enrutamiento en `index.php`, control de acceso por rol en
  `core/Autenticacion.php` + `core/Session.php` (la sesión se maneja solo desde `core/`).

## Flujo
1. `GET /login` → formulario público → `POST /login` valida y crea la sesión → redirect según rol.
   - Incluye el enlace **"¿Olvidaste tu contraseña?"** que abre un modal informativo: la recuperación
     de usuario/contraseña la realiza únicamente el **administrador del sistema**.
   - Si se llega a una página protegida sin sesión (p. ej. escaneando un QR `/operativo?id_zona=N`),
     se conserva el destino y, tras iniciar sesión, se redirige automáticamente a él.
2. **Personal Operativo** → `/operativo` (vista móvil): botón "Registrar recolección" (modal) con material,
   cantidad (> 0, en kg/l), zona, observaciones y **foto de evidencia opcional** (cámara trasera con
   `capture="environment"` o galería; vista previa con opción de quitar/volver a tomar; compresión ligera
   en cliente; se guarda en `recoleccion.foto` + `public/uploads/recolecciones/`).
   **Si la URL trae `?id_zona=N` (QR de zona), el modal se abre solo con la zona preseleccionada.**
   Abajo: su propio historial con filtros (incluye la foto en el detalle).
3. **Coordinador / Administrador** → `/panel` (vista escritorio, menú lateral): Resumen (indicadores + **gráficas
   interactivas Chart.js**: tendencia de kg/litros según el filtro de fechas, barras por zona del campus y dona
   por tipo de material), Recolecciones (historial global con filtros y foto en "Ver"; modales para ver,
   **corregir** y **anular** — borrado lógico, nunca se elimina), Reportes (descarga semanal/mensual en
   **CSV o PDF**), Usuarios, Materiales, Zonas (CRUD con modales, solo Administrador), **Códigos QR**
   (tarjeta por zona con QR que apunta a `/operativo?id_zona=N`, botón **descargar PNG** de alta calidad con
   el nombre de la zona y botón **imprimir** etiqueta limpia vía `@media print`) y Bitácora de auditoría.

## Usuarios de prueba
`admin` / `admin123` (Administrador) · `coordinador` / `coord123` (Coordinador) · `operario` / `oper123` (Operativo)

## Instalación en XAMPP
1. Iniciar **Apache** y **MySQL** desde el panel de XAMPP.
2. Crear la base de datos y tablas:
   ```bat
   C:\xampp\mysql\bin\mysql.exe -u root < C:\xampp\htdocs\EcoLoop\BD\ecoloop.sql
   ```
3. Datos iniciales:
   ```bat
   C:\xampp\php\php.exe C:\xampp\htdocs\EcoLoop\BD\seed.php
   ```
4. (Opcional) Datos de prueba en todas las tablas — 8 usuarios nuevos (`admin2`, `coord2`,
   `oper3`…`oper6`, `baja1`, `baja2`, clave `prueba123`), catálogos extra, ~90 recolecciones de los
   últimos 20 días con estados activo/corregido/anulado y ~50 eventos de auditoría:
   ```bat
   C:\xampp\php\php.exe C:\xampp\htdocs\EcoLoop\BD\datos_prueba.php
   ```
   Es idempotente: las filas de prueba llevan la marca `[DATOS-PRUEBA]` y se regeneran al re-ejecutar.
4. Abrir `http://localhost/EcoLoop/login`

## Rutas
| Método | Ruta | Descripción |
|---|---|---|
| GET/POST | `/login`, `/logout` | Autenticación por sesión (con redirect post-login conservado) |
| GET | `/operativo` | Vista móvil del Operativo (rol 3); admite `?id_zona=N` (QR) para preseleccionar la zona |
| POST | `/recolecciones` | Registrar recolección (multipart: admite `foto` de evidencia) |
| GET | `/panel?tab=resumen\|recolecciones\|reportes\|usuarios\|materiales\|zonas\|qr\|auditoria` | Panel (roles 1-2); `qr` = códigos QR por zona |
| POST | `/panel/recolecciones/{id}/corregir` · `/anular` | Corregir / anular (borrado lógico) |
| POST | `/panel/usuarios...`, `/panel/materiales...`, `/panel/zonas...` | CRUD (solo rol 1) |
| GET | `/reportes/{semanal\|mensual}?formato=csv\|pdf` | Descargar reporte |

## Seguridad y trazabilidad
- Contraseñas almacenadas y validadas en **texto plano** (sin hash): la columna `usuario.password` es legible directamente en phpMyAdmin y el login compara el texto plano con `hash_equals()`.
- Todas las consultas usan sentencias preparadas (PDO). Entradas escapadas con `htmlspecialchars` en las vistas.
- Sesión propia en archivos del servidor (`core/Session.php`, cookie de ID + JSON en el servidor):
  **no se usan las superglobales prohibidas** (`$GLOBALS`, `$_SERVER`, `$_REQUEST`, `$_SESSION`);
  la petición se lee con `getenv()` y `$_GET`/`$_POST` (formularios). Control de acceso por rol en `core/Autenticacion.php`.
- Los reportes PDF se generan con la **librería tFPDF** (`libs/tfpdf/`).
- Las recolecciones nunca se eliminan físicamente: estados `activo → corregido/anulado` con motivo y usuario.
- Toda acción relevante queda en la tabla `auditoria` (usuario, acción, tabla, registro, detalle, IP, fecha/hora).

## 📸 Capturas de pantalla

### Inicio de sesión
![Inicio de sesión](assets/screenshots/login.png)

### Panel principal
![Dashboard](assets/screenshots/panel.png)

### Gestión de usuarios
![Gestión de usuarios](assets/screenshots/panel2.png)

### Reportes
![Reportes](assets/screenshots/reportes.png)
### qr
![CodigosQR](assets/screenshots/qr.png)