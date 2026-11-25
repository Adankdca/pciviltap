# PCIVILTAP — Sistema Integral de Protección Civil
Secretaría de Protección Civil Tapachula · PHP plano (MVC) + Metronic 5 (demo5)

## Cómo abrirlo
1. Copia la carpeta `sistema` a `C:\xampp\htdocs\pciviltap\` (o crea ahí un acceso).
2. Abre: http://localhost:8080/pciviltap/sistema/public/
   (el portal público no usa base de datos todavía)

## Estructura
```
sistema/
├── public/                         ← lo único visible desde el navegador
│   ├── index.php                   ← punto de entrada + rutas
│   ├── docs/                       ← aquí van los PDF de normatividad
│   └── assets/
│       ├── metronic/               ← style.bundle.css + scripts.bundle.js (demo5)
│       ├── vendors/                ← SOLO las librerías que se usan (ver abajo)
│       ├── css/pciviltap.css       ← colores y estilos institucionales
│       ├── js/portal.js            ← scripts propios del portal
│       └── img/                    ← logos, favicon, marca de agua del banner
├── app/
│   ├── config/config.php           ← constantes, BD, URL base
│   ├── config/portal.php           ← MENÚ y TEXTOS del portal (editar aquí)
│   ├── core/                       ← Database, Controller, helpers
│   ├── controllers/PortalController.php
│   └── views/
│       ├── layouts/portal_header.php / portal_footer.php
│       └── portal/                 ← inicio, conocenos, normatividad, spcm, pagina, acceso
└── sql/
```

## Librerías incluidas (tomadas de metronic-555/theme/classic/vendors)
| Archivo | Para qué |
|---|---|
| jquery, popper, bootstrap | Base (Bootstrap 4) |
| js-cookie, moment, tooltip, perfect-scrollbar, wnumb | Requeridas por scripts.bundle.js de Metronic |
| owl-carousel | Carrusel del banner |
| animate | Animaciones CSS |
| line-awesome, flaticon, fontawesome5, metronic | Fuentes de iconos |

### Para agregar una librería después (ej. SweetAlert2, DataTables)
1. Copiar su carpeta desde `metronic-555/theme/classic/vendors/<libreria>` (o `demos/demo5/assets/vendors/custom/...`)
   a `public/assets/vendors/<libreria>/`.
2. Agregar su `<link>` en el header y su `<script>` en el footer **después de jQuery**.

## Tareas pendientes de contenido
- Subir los 5 PDF de normatividad a `public/docs/` con los nombres de `app/config/portal.php`.
- Dirección y correo de contacto (pie de página).
- Logo correcto de DAT (el actual dice “Desarrollo Sostenible y Resiliencia”).
