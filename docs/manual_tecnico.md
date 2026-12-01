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
/Applications/XAMPP/xamppfiles/bin/mysql --protocol=tcp -h127.0.0.1 -P3306 -u root < sql/schema.sql
DB_USER=root DB_PASS='' /Applications/XAMPP/xamppfiles/bin/php scripts/seed.php
```

El esquema crea `petricor_restaurante` y sus trece tablas, el trigger de bitácora de reservaciones y el procedimiento `sp_reservaciones_por_fecha`; no elimina ni modifica
`casona_fogon`. El seed agrega categorías y 49 productos, entre ellos diez
bebidas, con los precios
transcritos del menú compartido por el equipo. Se puede ejecutar de nuevo sin
duplicar productos; sincroniza nombre, descripción y precio de las bebidas y
conserva los registros existentes de las demás categorías. No carga recetas,
ingredientes, existencias ni mesas. La información comercial debe cotejarse
con el restaurante antes de habilitar pedidos en producción. No reutilices la
antigua base de Casona para Petricor sin una migración revisada que preserve
pedidos, reservaciones, movimientos y relaciones históricas.

Para preparar la base local de demostración después de cargar el catálogo:

```bash
DB_USER=root DB_PASS='' /Applications/XAMPP/xamppfiles/bin/php scripts/seed_demo.php
```

El seed crea las cuentas de cliente y administrador demo, tres reservaciones,
cuatro pedidos (dos con pagos al cargarse por primera vez), dos mesas, cuatro
insumos con movimientos de entrada y cuatro recetas de muestra. Las cuentas son
`cliente.demo@example.test` /
`PetricorDemo26!` y `administrador.demo@example.test` / `PetricorAdmin26!`.
Los datos están marcados como demo; las recetas e insumos no representan datos
confirmados del restaurante. Es idempotente y no restablece contraseñas de
cuentas existentes. No envía correos ni contacta servicios externos. Solo debe
ejecutarse en una base local de revisión.

Para una instalación productiva, crea un usuario MySQL dedicado con privilegios
mínimos y configura `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASS` en el
entorno del proceso PHP. La configuración de `root` sin contraseña es solamente
una comodidad de XAMPP local. El modelo de permisos se encuentra en
`sql/app_user.sql.example`; cambia la contraseña marcadora antes de usarlo.

## Crear otra cuenta de personal

Para una cuenta distinta a la de demostración, créala desde una terminal
interactiva; el script oculta la contraseña:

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
scripts/seed_demo.php   Cuentas y actividad local de demostración
scripts/simular_pago.php Registro simulado de pago desde CLI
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
- Pago: se bloquea el pedido; una restricción `UNIQUE` evita más de un registro
  por pedido. El pago es una anotación interna; no se llama a un banco o
  procesador.

El seed de catálogo carga platillos y precios. El seed demo agrega recetas e
insumos ficticios con prefijo `[DEMO]`, solo para probar pedidos, consumo y
alertas en local. No habilites pedidos o inventario real hasta cotejar el
catálogo y sus recetas con el negocio. El horario mostrado en la interfaz no
restringe las solicitudes de reservación: el formulario solo valida que la
fecha y hora sean futuras. Guarda en base, pero no notifica al restaurante.
Los registros demo usan emails `example.test` y teléfonos ficticios.

## Pago simulado por CLI

El simulador comparte la función transaccional que usa el formulario interno de
pagos. Se ejecuta solo con PHP CLI; comprueba el pedido, el estado y el total
exacto antes de insertar el pago. El ID de referencia permite reconocer una
repetición idéntica y la restricción única de `pagos.pedido_id` evita duplicados:

```bash
/Applications/XAMPP/xamppfiles/bin/mysql --protocol=tcp -h127.0.0.1 -P3306 -u root petricor_restaurante -e \
"SELECT p.id, p.estado, p.total, pg.referencia
 FROM pedidos p LEFT JOIN pagos pg ON pg.pedido_id = p.id
 JOIN pedido_detalles d ON d.pedido_id = p.id
 WHERE d.observaciones LIKE 'DEMO-LOCAL:%' AND pg.id IS NULL
 GROUP BY p.id, p.estado, p.total, pg.referencia;"

DB_USER=root DB_PASS='' /Applications/XAMPP/xamppfiles/bin/php \
  scripts/simular_pago.php ID_PEDIDO REF-DEMO-001 TOTAL_EXACTO efectivo
```

Sustituye los marcadores por el ID y el total consultados. Repite el comando con
los mismos valores para verificar que no duplique el pago.
El método `tarjeta` solo clasifica el registro; el script no recibe números de
tarjeta, no necesita un token bancario ni simula autorización externa. El token
CSRF se usa únicamente en los formularios web autenticados.

## Comprobaciones locales

```bash
find . -name '*.php' -print0 | xargs -0 -n1 /Applications/XAMPP/xamppfiles/bin/php -l
node --check public/assets/js/app.js
```

Las pruebas visuales y de flujo deben usar únicamente la base local y los
registros con marcador `DEMO-LOCAL`. No enviar correos, mensajes, reservaciones
ni pedidos al restaurante.
La instalación local se verificó con MariaDB activo en XAMPP: se creó la base
`petricor_restaurante`, se importó el esquema y se ejecutó el seed sin modificar
la base `casona_fogon`. El catálogo contiene 14 categorías y 49 platillos
disponibles. `scripts/seed_demo.php` agrega de forma idempotente dos cuentas,
tres reservaciones, cuatro pedidos, dos pagos iniciales, dos mesas, cuatro
insumos y su historial de movimientos. Después de una simulación CLI, el pago
de ese pedido queda registrado y no se revierte al volver a ejecutar el seed.

## Limitaciones de despliegue

El servidor incorporado no es para producción. Antes de publicar: configurar
HTTPS y credenciales de mínimo privilegio, proteger secretos, definir respaldo y
retención, completar y validar menú/horarios, establecer notificaciones si se
requieren, añadir monitoreo y ejecutar pruebas de seguridad autorizadas.
