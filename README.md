# Petricor Restaurante

Aplicación web académica para presentar Petricor Restaurante, negocio ubicado
en Ciudad Serdán, Puebla, y modelar tareas de reservaciones, usuarios, pedidos,
menú e inventario. La identidad pública se actualizó con los datos compartidos
por el propietario y con recursos gráficos publicados por el propio restaurante.

## Requisitos

- HTML5, CSS3 y JavaScript.
- PHP 8.1+ con `PDO` y `pdo_mysql`.
- MariaDB/MySQL con InnoDB.
- XAMPP 8.2 o compatible para ejecución local.

## Preparar el esquema y catálogo inicial

```bash
/Applications/XAMPP/xamppfiles/bin/mysql --protocol=tcp -h127.0.0.1 -P3306 -u root < sql/schema.sql
DB_USER=root DB_PASS='' /Applications/XAMPP/xamppfiles/bin/php scripts/seed.php
```

El esquema crea la base `petricor_restaurante`; no modifica ni elimina la base
anterior `casona_fogon`. El seed agrega categorías y 49 productos (39 platillos
y 10 bebidas) con sus precios
transcritos del menú compartido por el equipo. Se puede ejecutar otra vez sin
duplicar productos; sincroniza nombre, descripción y precio de las bebidas y
conserva los registros existentes de las demás categorías. La transcripción
debe cotejarse con el restaurante antes de habilitar pedidos en producción. No
carga recetas, existencias ni mesas. No apuntes esta versión a una base antigua sin
preparar y revisar una migración que preserve pedidos, reservas y movimientos
históricos.

### Cuentas y datos de demostración local

Después del esquema y del catálogo, carga cuentas y registros locales:

```bash
DB_USER=root DB_PASS='' /Applications/XAMPP/xamppfiles/bin/php scripts/seed_demo.php
```

| Rol | Correo | Contraseña |
|---|---|---|
| Cliente | `cliente.demo@example.test` | `PetricorDemo26!` |
| Administrador | `administrador.demo@example.test` | `PetricorAdmin26!` |

El seed es idempotente: agrega tres reservaciones, cuatro pedidos (dos con pago
y dos pendientes en una base recién preparada), dos mesas y
existencias/movimientos/recetas marcados `[DEMO]`.
Los platillos y precios se toman del catálogo actual. Las recetas y cantidades
son datos ficticios para probar el flujo de inventario, no recetas reales del
restaurante. Si una cuenta ya existe, el seed no cambia su contraseña. No envía
correos ni contacta servicios externos. Úsalo solo en una base local de revisión;
no ejecutes estos datos en producción ni publiques las contraseñas demo.

En instalaciones distintas a XAMPP ajusta `DB_HOST`, `DB_PORT`, `DB_NAME`,
`DB_USER` y `DB_PASS`. La cuenta `root` sin contraseña se usa únicamente como
comodidad local; nunca en producción. Como alternativa, prepara un usuario
limitado desde [`sql/app_user.sql.example`](sql/app_user.sql.example) y usa
credenciales configuradas en variables de entorno.

## Crear otra cuenta de personal

Para cuentas distintas a la cuenta administrativa demo, usa el alta interactiva
desde CLI; la contraseña no se muestra al escribir:

```bash
/Applications/XAMPP/xamppfiles/bin/php scripts/create_staff.php
```

Roles: `administrador`, `gerente`, `mesero`, `cocinero`. Para automatización se
aceptan `STAFF_NAME`, `STAFF_EMAIL`, `STAFF_ROLE` y `STAFF_PASSWORD` en el entorno.
No guardes contraseñas reales en código o Git.

## Ejecutar localmente

El proyecto está fuera del `DocumentRoot` de Apache. Para no cambiar
configuración global de XAMPP:

```bash
DB_USER=root DB_PASS='' \
/Applications/XAMPP/xamppfiles/bin/php -S 127.0.0.1:8080 -t public
```

Abre <http://127.0.0.1:8080>. El servidor incorporado es solo para desarrollo.

## Módulos

| Página | Función |
|---|---|
| `/` | Portada editorial de Petricor, su propuesta, categorías y datos de contacto. |
| `/?page=menu` | Catálogo de platillos y precios transcritos, incluida una categoría con 10 bebidas; desayunos y paquetes se consultan directamente. |
| `/?page=story` | Presentación de la propuesta del restaurante, sin inventar biografía o fecha de fundación. |
| `/?page=experiences` | Información sobre desayunos, comidas, paquetes y reuniones; los detalles se consultan directamente. |
| `/?page=contact` | Dirección, teléfono, correo de reservaciones, Facebook y Google Maps. |
| `/?page=reservation` | Guarda solicitudes en la base local; no envía correos automáticos ni confirma la reserva. |
| `/?page=register` / `/?page=login` | Cuenta de cliente y acceso. |
| `/?page=orders` | Consulta de pedidos del cliente o cola operativa del personal. |
| `/?page=reservations` | Confirmar, completar o cancelar solicitudes; agenda por día (procedimiento `sp_reservaciones_por_fecha`) e historial de cambios (trigger `trg_reservaciones_bitacora`). |
| `/?page=menu_admin` | Crear y editar platillos y disponibilidad. |
| `/?page=inventory` | Entradas, ajustes, alertas y auditoría de insumos. |
| `/?page=reports` | Pagos registrados, ventas por producto y alertas. |

El horario mostrado corresponde a la información semanal compartida: lunes de
11:00 a. m. a 6:00 p. m. y martes a domingo de 9:00 a. m. a 9:00 p. m. Los
precios e ingredientes se transcribieron del menú compartido por el equipo;
la categoría de bebidas contiene diez productos. Desayunos y paquetes no tienen
detalle de productos en el catálogo.
Antes de publicar o habilitar pedidos en producción, el negocio debe confirmar
la vigencia del menú, los precios, los horarios y el permiso para usar las
fotografías. El formulario de reservación registra información en la base de la
aplicación, pero no notifica al restaurante.

### Ver registros y simular un pago desde la terminal

Las siguientes consultas son de solo lectura y muestran los datos de
demostración de MariaDB:

```bash
/Applications/XAMPP/xamppfiles/bin/mysql --protocol=tcp -h127.0.0.1 -P3306 -u root petricor_restaurante -e \
"SELECT p.id, p.estado, p.total, pg.metodo, pg.importe, pg.referencia
 FROM pedidos p
 LEFT JOIN pagos pg ON pg.pedido_id = p.id
 JOIN pedido_detalles d ON d.pedido_id = p.id
 WHERE d.observaciones LIKE 'DEMO-LOCAL:%'
 GROUP BY p.id, p.estado, p.total, pg.metodo, pg.importe, pg.referencia
 ORDER BY p.id;"
```

Los pedidos pendientes aparecen sin método de pago. Usa el `id` y `total` exactos
para simular un registro local:

```bash
DB_USER=root DB_PASS='' /Applications/XAMPP/xamppfiles/bin/php \
  scripts/simular_pago.php ID_PEDIDO REF-DEMO-001 TOTAL_EXACTO efectivo
```

Métodos admitidos: `efectivo`, `tarjeta` y `transferencia`. Repetir el mismo
pedido, referencia e importe no duplica el registro; cambiar el importe o usar
un pedido ya pagado se rechaza. La referencia es un identificador local, no un
token bancario. Este simulador solo escribe en MariaDB: no usa tarjetas, no
autoriza transferencias y no se conecta a una pasarela.
Reemplaza `ID_PEDIDO` y `TOTAL_EXACTO` con los valores que devuelve la consulta;
el seed no revierte un pago ni un cambio de estado si ejecutas el seed de nuevo.

## Seguridad y alcance

Se usan consultas preparadas PDO, hash de contraseñas, sesión regenerada, cookie
`HttpOnly`/`SameSite`, token CSRF, autorización por rol, validación del servidor
y transacciones. El pedido usa el precio guardado en la base; el consumo y reintegro de
inventario depende de las recetas cargadas. El seed demo incluye recetas
ficticias claramente marcadas para ensayar el flujo local. No se procesan pagos
bancarios ni se envían notificaciones por correo desde la app.

## Documentación y estructura

- [Modelado, requisitos, mapa de sitio, guiones y estructura](docs/modelado.md)
- [Manual de usuario](docs/manual_usuario.md)
- [Manual técnico e instalación](docs/manual_tecnico.md)
- [Borrador académico de contrato de servicios](docs/contrato_servicios.md)
- [Créditos y autorización de imágenes](docs/creditos_imagenes.md)
- [Documentación final en LaTeX](docs/latex/documentacion_petricor.tex) y [PDF compilado](docs/latex/documentacion_petricor.pdf)
- [Diagramas fuente en HTML](docs/diagramas/)

Para regenerar el PDF (requiere XeLaTeX y la fuente Arial):

```bash
cd docs/latex
xelatex documentacion_petricor.tex
xelatex documentacion_petricor.tex
```

## XML y esquema

`public/data/menu.xml` contiene la carta y se valida contra `public/data/menu.xsd`:

```bash
python3 -m pip install lxml
python3 scripts/validar_xml.py
```

```text
public/       Páginas, robots.txt, sitemap.xml y recursos públicos
src/          Sesión, PDO, acciones y vistas PHP
sql/          Esquema InnoDB, trigger y procedimiento almacenado
scripts/      Catálogo, seed demo, simulador de pago local y alta de personal
docs/         Modelado, manuales, contrato y memoria
```

La web utiliza el logotipo y fotografías publicadas por Petricor Restaurante en
Facebook y Google Maps; consulta `docs/creditos_imagenes.md`.

## Validar sintaxis

```bash
find . -name '*.php' -print0 | xargs -0 -n1 /Applications/XAMPP/xamppfiles/bin/php -l
node --check public/assets/js/app.js
```

Para publicación real faltan HTTPS, usuario de base con privilegio mínimo,
validación del menú y horarios, configuración de copias de seguridad y
retención, monitoreo y pruebas de seguridad. Las pruebas locales no deben enviar
correos, mensajes, reservaciones ni pedidos al restaurante.
