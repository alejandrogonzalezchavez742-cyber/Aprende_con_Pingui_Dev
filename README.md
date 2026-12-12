<p align="center">
  <img src="docs/screenshots/pingui.png" alt="Pingui, la mascota" width="96">
</p>

<h1 align="center">Aprende con Pingui Dev</h1>

<p align="center">
  Plataforma para aprender programación en español, con lecciones organizadas por <b>temas y subtemas</b>,<br>
  buscador y un panel de administración con <b>editor tipo Word</b>.
</p>

<p align="center">
  <img alt="Laravel 13" src="https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white">
  <img alt="PHP 8.3" src="https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white">
  <img alt="PostgreSQL 17" src="https://img.shields.io/badge/PostgreSQL-17-4169E1?logo=postgresql&logoColor=white">
  <img alt="Tailwind CSS 4" src="https://img.shields.io/badge/Tailwind_CSS-4-06B6D4?logo=tailwindcss&logoColor=white">
  <img alt="Tests" src="https://img.shields.io/badge/tests-114%20en%20verde-2ea44f">
</p>

<p align="center">
  <img src="docs/screenshots/home.png" alt="Portada de Aprende con Pingui Dev" width="900">
</p>

---

## Índice

- [Funcionalidades](#funcionalidades)
- [Capturas](#capturas)
- [Tecnologías](#tecnologías)
- [Instalación](#instalación)
- [Uso del panel de administración](#uso-del-panel-de-administración)
- [Seguridad](#seguridad)
- [Tests](#tests)
- [Estructura del proyecto](#estructura-del-proyecto)
- [Trabajar con Git y GitHub](#trabajar-con-git-y-github)

---

## Funcionalidades

**Para quien aprende (sitio público)**
- Temas con **subtemas** (un nivel), cada uno con su emoji o con el logo de su tecnología.
- **Buscador global** y **buscador dentro de cada tema**, con filtro por subtema.
- Lecciones con buena tipografía para leer, código resaltado, tablas e imágenes.
- **Diseño adaptado al móvil**: menú hamburguesa y textos e imágenes ajustados al ancho.
- **Página 404 animada**: un iglú se derrumba bloque a bloque y deja a Pingui confundido.
- Es de **solo lectura**: los visitantes no pueden modificar nada.

**Para el administrador**
- **Editor tipo Word**: cinta de opciones, hoja en blanco, contador de palabras, `Ctrl+S` para guardar y copia local por si se cierra la pestaña.
- Títulos, negrita, cursiva, subrayado, resaltado, listas, citas, alineación, enlaces, tablas y bloques de código.
- **Imágenes con texto alrededor**: a la izquierda, centradas o a la derecha, en 4 tamaños. Se pueden **arrastrar o pegar** en la hoja.
- **Limpieza automática de imágenes**: si se borra una publicación o se quita una imagen del texto, el archivo se elimina del servidor.
- Publicar ya, guardar como **borrador** o **programar** una fecha.
- **Selector de logos** con buscador (657 logos de [Devicon](https://devicon.dev)) para los iconos de temas.

---

## Capturas

### Temas y buscador
<img src="docs/screenshots/tema-buscador.png" alt="Página de un tema con subtemas y buscador" width="900">

### Lección con imagen y texto alrededor
<img src="docs/screenshots/leccion-imagen.png" alt="Lección con imagen flotante" width="900">

### Editor tipo Word
Al seleccionar una imagen aparece el grupo **IMAGEN** en la cinta, con su posición, tamaño, texto alternativo y un botón para quitarla.

<img src="docs/screenshots/editor.png" alt="Editor tipo Word con una imagen seleccionada" width="900">

### Panel de administración
| Resumen | Temas y subtemas |
|---|---|
| <img src="docs/screenshots/admin-resumen.png" alt="Resumen del panel" width="440"> | <img src="docs/screenshots/admin-temas.png" alt="Gestión de temas" width="440"> |

### Selector de logos para los temas
<img src="docs/screenshots/selector-logos.png" alt="Selector de logos de Devicon" width="900">

### En el móvil
<img src="docs/screenshots/movil.png" alt="La web en el móvil: portada, menú, tema, editor y 404" width="900">

### Página 404
<p align="center">
  <img src="docs/screenshots/iglu-404.gif" alt="Animación del iglú derrumbándose" width="440">
</p>

---

## Tecnologías

| Parte | Herramienta |
|---|---|
| Backend | [Laravel 13](https://laravel.com) · PHP 8.3 |
| Base de datos | PostgreSQL 17 |
| Editor | [TipTap 3](https://tiptap.dev) (ProseMirror) |
| Estilos | Tailwind CSS 4 · Vite |
| Limpieza de HTML | [HTMLPurifier](http://htmlpurifier.org) |
| Logos de tecnologías | [Devicon](https://devicon.dev) |
| Tipografías | Bricolage Grotesque, Literata y JetBrains Mono (incluidas en el proyecto, sin CDN) |

---

## Instalación

**Requisitos:** PHP 8.3+ (con `pdo_pgsql`), Composer, Node.js 20+ y PostgreSQL.

```bash
# 1. Descargar el proyecto
git clone https://github.com/alejandrogonzalezchavez742-cyber/Aprende_con_Pingui_Dev.git
cd Aprende_con_Pingui_Dev

# 2. Instalar dependencias
composer install
npm install

# 3. Configuración
cp .env.example .env          # en Windows: copy .env.example .env
php artisan key:generate
```

Crea una base de datos y un usuario en PostgreSQL, por ejemplo desde pgAdmin:

```sql
CREATE ROLE pingui LOGIN PASSWORD 'pon-una-contraseña-segura';
CREATE DATABASE pingui_dev OWNER pingui;
CREATE DATABASE pingui_dev_test OWNER pingui;   -- para los tests
```

Pon esos datos en `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=pingui_dev
DB_USERNAME=pingui
DB_PASSWORD=pon-una-contraseña-segura
```

```bash
# 4. Tablas, contenido de ejemplo y enlace para las imágenes
php artisan migrate --seed
php artisan storage:link

# 5. Compilar estilos, scripts y logos
npm run build

# 6. Crear tu usuario administrador (pide la contraseña sin mostrarla)
php artisan pingui:admin tu-correo@ejemplo.com

# 7. Arrancar
php artisan serve
```

Abre **http://127.0.0.1:8000**. El panel está en **http://127.0.0.1:8000/admin/login**.

> **VS Code:** el proyecto incluye `.vscode/tasks.json`. Al abrir la carpeta, el servidor arranca solo en la terminal; también puedes arrancarlo con `Ctrl+Shift+B`.

---

## Uso del panel de administración

| Quiero… | Dónde |
|---|---|
| Crear un tema | **Temas y subtemas → + Nuevo tema** |
| Añadir un subtema | En el tema, botón **+ Subtema** |
| Poner un logo a un tema | Al editar el tema → **Elegir logo de tecnología** |
| Escribir una lección | **Publicaciones → ✎ Nueva publicación** |
| Colocar una imagen con texto al lado | Clic en la imagen → grupo **IMAGEN** → izquierda/derecha y tamaño |
| Programar una publicación | Panel derecho del editor → **Estado → Programar** |

**Comandos útiles**

```bash
php artisan pingui:admin correo@ejemplo.com     # crear un admin o cambiar su contraseña
php artisan pingui:limpiar-imagenes --simular   # ver qué imágenes sin usar se borrarían
php artisan pingui:limpiar-imagenes             # borrarlas (también se hace cada día a las 3:00)
```

> Para que la limpieza diaria funcione en un servidor, activa el programador de Laravel: `php artisan schedule:work`, o un cron con `schedule:run`.

---

## Seguridad

- **No hay registro público.** Los administradores solo se crean desde la terminal y `is_admin` no se puede asignar desde un formulario.
- **Las rutas públicas son de solo lectura:** crear, editar o borrar exige ser administrador.
- **HTML saneado en el servidor** con una lista cerrada de etiquetas y atributos: se eliminan `<script>`, `on…=`, `javascript:`, `<iframe>` y los estilos en línea.
- **Política CSP estricta:** la web pública no permite scripts ni estilos en línea, ni recursos de otros dominios.
- **Protección CSRF** en todos los formularios y **bloqueo tras 5 intentos fallidos** de inicio de sesión.
- **Subida de imágenes validada por su contenido real:** solo JPG, PNG, WebP o GIF; sin SVG; máximo 4 MB; con nombre aleatorio.
- **Buscador protegido** frente a inyección SQL y comodines.
- **Cabeceras defensivas:** `X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy` y `no-store` en el panel.

> **Nunca subas el archivo `.env` a GitHub.** Ya está en `.gitignore`.

---

## Tests

Hay 114 tests que cubren el acceso, la seguridad (XSS, CSRF, fuerza bruta, subidas, SQL), el buscador, el editor, la limpieza de imágenes y la página 404.

```bash
php artisan test
```

Se ejecutan contra la base `pingui_dev_test`, así que nunca tocan tus datos reales.

---

## Estructura del proyecto

```
app/
├── Console/Commands/     pingui:admin y pingui:limpiar-imagenes
├── Http/
│   ├── Controllers/      sitio público y Admin/ (temas, publicaciones, imágenes)
│   ├── Middleware/       EnsureUserIsAdmin, SecurityHeaders (CSP)
│   └── Requests/         validación de formularios
├── Models/               Topic (temas/subtemas), Post (publicaciones), User
└── Support/              HtmlSanitizer, PostImages, Slug
resources/
├── js/editor.js          editor tipo Word (TipTap)
├── js/app.js             menú móvil, selector de logos, iglú
├── css/app.css           diseño
└── views/                plantillas Blade (público, admin y errores)
storage/app/public/posts/ imágenes subidas (no se guardan en Git)
tests/Feature/            tests
```

---

## Trabajar con Git y GitHub

La guía completa en español está en [`GUIA-GIT-GITHUB.txt`](GUIA-GIT-GITHUB.txt). Lo esencial:

**El ciclo de cada día**

```bash
git pull                              # 1. traer lo último de GitHub
# ... trabajar ...
git status                            # 2. ver qué cambió
git add .                             # 3. preparar los cambios
git commit -m "feat: lo que hiciste"  # 4. guardar
git push                              # 5. subir a GitHub
```

**Probar algo nuevo sin romper `main`**

```bash
git switch -c feat/modo-oscuro        # nueva rama
# ... trabajar, add y commit ...
git push -u origin feat/modo-oscuro
```

Después, en GitHub, pulsa **Compare & pull request** y luego **Merge**.

**Mensajes de commit** ([Conventional Commits](https://www.conventionalcommits.org/es/))

| Tipo | Para qué | Ejemplo |
|---|---|---|
| `feat` | Nueva funcionalidad | `feat: buscador por subtema` |
| `fix` | Corregir un error | `fix: slug duplicado` |
| `style` | Diseño | `style: mejora la vista móvil` |
| `test` | Tests | `test: cubre el login` |
| `docs` | Documentación | `docs: actualiza el README` |

**Nunca subas:** `.env`, contraseñas, ni la base de datos. Las imágenes subidas (`storage/app/public/posts`) tampoco van a Git: haz copia de esa carpeta junto con la base de datos.

---

<p align="center">
  <img src="docs/screenshots/pingui.png" alt="" width="40"><br>
  <sub>Hecho por Alejandro · <b>Aprende con Pingui Dev</b> · sin prisa, pero sin pausa.</sub>
</p>
