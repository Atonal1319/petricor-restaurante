# Manual técnico

## Requisitos

- macOS con XAMPP 8.2 o compatible.
- PHP 8.1+ con `pdo_mysql`.
- MariaDB/MySQL con InnoDB.
- Navegador moderno.
- Zona horaria PHP configurada por la aplicación como `America/Mexico_City`.

## Preparación inicial de la base

Desde la raíz del proyecto:

```bash
/usr/local/mysql/bin/mysql -h 127.0.0.1 -u root < sql/schema.sql
DB_USER=root DB_PASS='' /Applications/XAMPP/xamppfiles/bin/php scripts/seed.php
```

El esquema crea `petricor_restaurante` y sus doce tablas; no elimina ni modifica
`casona_fogon`. El seed agrega categorías y 49 productos, entre ellos diez
bebidas, con los precios
transcritos del menú compartido por el equipo. Se puede ejecutar de nuevo sin
duplicar productos; sincroniza nombre, descripción y precio de las bebidas y
conserva los registros existentes de las demás categorías. No carga recetas,
ingredientes, existencias ni mesas. La información comercial debe cotejarse
con el restaurante antes de habilitar pedidos en producción. No reutilices la
antigua base de Casona para Petricor sin una migración revisada que preserve
pedidos, reservaciones, movimientos y relaciones históricas.

Para revisión académica local, crea una cuenta de cliente de demostración:

```bash
DB_USER=root DB_PASS='' /Applications/XAMPP/xamppfiles/bin/php scripts/seed_demo.php
```

Credenciales: `cliente.demo@example.test` / `PetricorDemo26!`. El seed agrega
solo esa cuenta con rol `cliente`; no genera actividad operativa ni envía
correos. Si ya existe, no modifica la cuenta ni restablece su contraseña. No lo
ejecutes en producción.

Para una instalación productiva, crea un usuario MySQL dedicado con privilegios
mínimos y configura `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS` en el
entorno del proceso PHP. La configuración de `root` sin contraseña es solamente
una comodidad de XAMPP local. El modelo de permisos se encuentra en
`sql/app_user.sql.example`; cambia la contraseña marcadora antes de usarlo.

## Crear una cuenta administrativa

No se incluye una cuenta de personal ni contraseña por defecto. Crea la cuenta
desde una terminal interactiva; el script oculta la contraseña:

```bash
/Applications/XAMPP/xamppfiles/bin/php scripts/create_staff.php
```

Roles válidos: `administrador`, `gerente`, `mesero`, `cocinero`. Para
automatización se aceptan `STAFF_NAME`, `STAFF_EMAIL`, `STAFF_ROLE` y
`STAFF_PASSWORD` en el entorno. No guardes contraseñas en código o Git.

## Iniciar la aplicación

El proyecto está fuera del `DocumentRoot` predeterminado de XAMPP. Para no
cambiar la configuración global de Apache:

```bash
DB_USER=root DB_PASS='' \
/Applications/XAMPP/xamppfiles/bin/php -S 127.0.0.1:8080 -t public
```

Visita `http://127.0.0.1:8080`. El servidor integrado atiende desarrollo local,
no producción.

## Organización de código

```text
public/                 Front controller y recursos públicos
public/index.php        Rutas por query string, controladores GET y vistas
public/assets/          CSS, JavaScript e imágenes
src/bootstrap.php       Sesión, CSRF, escapes, autorización y validadores
src/actions.php         Acciones POST, validación y transacciones PDO
src/database.php        Conexión PDO mediante configuración de entorno
src/config.php          Conexión por defecto a petricor_restaurante
src/views/              Plantillas PHP por página
sql/schema.sql          Esquema InnoDB
scripts/seed.php        Categorías y catálogo transcrito de Petricor
scripts/seed_demo.php   Cuenta local de demostración (opcional)
scripts/create_staff.php Alta controlada de personal desde CLI
docs/                   Modelado, manuales, contrato y memoria LaTeX
```

Las reglas de CSS se plantean mobile-first. `site.css` se carga después de
`styles.css` y aplica los tokens de identidad ya existentes. Se eliminaron la
revelación de elementos al desplazarse, el parallax y el marquee; se conservan
filtros, búsqueda, drawer y sus transiciones.

## Roles de acceso y persistencia

La aplicación regenera el identificador de sesión al autenticar. Las rutas
administrativas y acciones POST vuelven a verificar permisos por rol.

- Registro: la contraseña se almacena como hash.
- Reservación: se valida fecha/hora futura y se guarda como `solicitada`; no se
  envía email.
- Pedido: fija el precio del catálogo en el detalle y requiere sesión.
- Cancelación previa a la entrega: transición, reintegro de ingredientes y
  movimientos se escriben en una transacción cuando existen recetas asociadas.
- Ajuste de existencias: bloqueo `FOR UPDATE`, actualización y auditoría.
- Pago: se bloquea el pedido; una restricción `UNIQUE` evita duplicarlo.

El seed carga platillos y precios, pero no recetas ni existencias. No habilites
pedidos o inventario real hasta cotejar el catálogo y su operación con el
negocio. El horario mostrado en la interfaz no restringe las solicitudes de
reservación: el formulario solo valida que la fecha y hora sean futuras. Guarda
en base, pero no notifica al restaurante. No se deben enviar solicitudes de
prueba al negocio.

## Comprobaciones locales

```bash
find . -name '*.php' -print0 | xargs -0 -n1 /Applications/XAMPP/xamppfiles/bin/php -l
node --check public/assets/js/app.js
```

Las pruebas visuales y de flujo deben usar únicamente una base local y datos
locales. No enviar correos, mensajes, reservaciones ni pedidos al restaurante.
La instalación local se verificó con MariaDB activo en XAMPP: se creó la base
`petricor_restaurante`, se importó el esquema y se ejecutó el seed sin modificar
la base `casona_fogon`. El resultado local contiene 14 categorías y 49 platillos
disponibles y una cuenta cliente de demostración; no se registraron
reservaciones ni pedidos de prueba.

## Limitaciones de despliegue

El servidor incorporado no es para producción. Antes de publicar: configurar
HTTPS y credenciales de mínimo privilegio, proteger secretos, definir respaldo y
retención, completar y validar menú/horarios, establecer notificaciones si se
requieren, añadir monitoreo y ejecutar pruebas de seguridad autorizadas.
