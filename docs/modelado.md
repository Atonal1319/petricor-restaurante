# Modelado del proyecto

## Contexto y alcance

Petricor Restaurante es un negocio ubicado en C. 5 Pte. 105, Centro de Serdán,
75520 Cdad. Serdán, Puebla. El propietario identificado por el equipo es Miguel
Perez Mora. El teléfono compartido para contacto es 245 452 2325 y el correo
para reservaciones es `restaurantepetricor55@gmail.com`.

El proyecto académico organiza la presencia web y modela funciones de
reservaciones, cuentas, pedidos, menú e inventario. La descripción de marca se
limita a la propuesta compartida: desayunos, comidas, paquetes y opciones para
visitar en pareja, con familia o amistades. No se inventan una biografía,
antigüedad, horarios, métricas ni políticas del negocio.

La carta compartida por el equipo incluye 49 productos: 39 platillos y diez
bebidas con nombres, descripciones y precios para entradas, tostas, yakimeshi,
teppanyaki, ensaladas, guarniciones, pastas, platos fuertes, rollos salados y
dulces, snacks, conos y bebidas. El seed carga esa transcripción sin recetas ni
existencias; debe cotejarse con el restaurante antes de habilitar pedidos en
producción. Desayunos y paquetes no tienen productos ni precios en el catálogo.
El horario
compartido es lunes de 11:00 a. m. a 6:00 p. m. y martes a domingo de 9:00 a. m.
a 9:00 p. m.; las solicitudes de reservación no se limitan automáticamente por
ese horario.

## Requisitos funcionales

| ID | Requisito | Prioridad |
|---|---|---|
| RF-01 | Presentar la información de Petricor, contacto y ubicación, y navegar desde la portada al menú y las páginas informativas. | Alta |
| RF-02 | Mostrar el catálogo transcrito con categorías, ingredientes y precios, incluidas diez bebidas; indicar que desayunos y paquetes se consultan directamente. | Alta |
| RF-03 | Registrar una solicitud de reservación con datos de contacto, fecha futura, hora y personas; guardar en la base sin enviar correo ni confirmar disponibilidad. | Alta |
| RF-04 | Crear cuenta de cliente e iniciar/cerrar sesión. | Alta |
| RF-05 | Permitir que clientes autenticados creen y consulten pedidos cuando haya platillos verificados disponibles en el catálogo. | Alta |
| RF-06 | Permitir al personal autorizado consultar pedidos y actualizar estados permitidos. | Alta |
| RF-07 | Cambiar estado de reservaciones mediante transiciones válidas. | Alta |
| RF-08 | Crear/editar platillos y pausar o publicar su disponibilidad desde el panel de personal. | Alta |
| RF-09 | Consultar existencias y registrar movimientos auditables cuando se hayan cargado ingredientes y recetas reales. | Media |
| RF-10 | Registrar manualmente un pago por pedido, sin procesar transacciones bancarias. | Media |
| RF-11 | Consultar ventas registradas, platillos populares e insumos bajo mínimo. | Media |
| RF-12 | Adaptar navegación y formularios a dispositivos móviles y escritorio. | Alta |

## Requisitos no funcionales

- HTML semántico, contraste legible, formularios etiquetados y diseño mobile-first.
- Contraseñas con `password_hash`; consultas preparadas PDO.
- Sesión con cookie `HttpOnly`/`SameSite=Lax` y `Secure` cuando HTTPS esté activo.
- Token CSRF en toda acción que modifica datos.
- Validación del lado del servidor y autorización por rol.
- Transacciones para pedido, cancelación, inventario y pago.
- Zona horaria de la aplicación: `America/Mexico_City`.
- No se incluye correo automático ni se envían notificaciones durante las pruebas.

## Perfiles

| Perfil | Permisos previstos |
|---|---|
| Visitante | Ver páginas públicas, menú informativo y registrar solicitud de reservación. |
| Cliente | Crear cuenta, iniciar sesión y gestionar sus propios pedidos. |
| Mesero | Consultar y gestionar reservaciones y pedidos; registrar pagos manuales. |
| Cocinero | Consultar pedidos, actualizar preparación y gestionar inventario. |
| Gerente | Administrar menú, operaciones, reservaciones, inventario e informes. |
| Administrador | Perfil gerente; las altas de personal se hacen desde CLI. |

La autorización se valida del lado del servidor; ocultar un enlace no sustituye
el control de acceso.

## Mapa del sitio

```text
Inicio /
├── Menú /?page=menu
│   ├── Entradas, tostas, yakimeshi y teppanyaki
│   ├── Ensaladas, guarniciones, pastas y platos fuertes
│   ├── Rollos, snacks y conos
│   ├── Bebidas
│   └── Paquetes
├── Sobre Petricor /?page=story
├── Desayunos y reuniones /?page=experiences
├── Contacto y ubicación /?page=contact
├── Solicitud de reservación /?page=reservation
├── Crear cuenta /?page=register
├── Iniciar sesión /?page=login
└── Área autenticada
    ├── Mi cuenta /?page=account
    ├── Pedidos /?page=orders
    ├── Reservaciones de operación /?page=reservations
    ├── Administración de menú /?page=menu_admin
    ├── Inventario /?page=inventory
    └── Reportes /?page=reports
```

### Diagrama de navegación

```mermaid
flowchart TD
    Home[Inicio] --> Menu[Menú y categorías]
    Home --> Story[Sobre Petricor]
    Home --> Experiences[Desayunos y reuniones]
    Home --> Contact[Contacto y ubicación]
    Home --> Reserve[Solicitud de reservación]
    Menu --> Call[Consultar desayunos y paquetes]
    Menu --> Register[Crear cuenta]
    Register --> Account[Mi cuenta]
    Account --> Order[Pedidos si el catálogo está habilitado]
    Login[Inicio de sesión] --> Staff{Rol del personal}
    Staff --> Reservations[Reservaciones]
    Staff --> Kitchen[Pedidos y cocina]
    Staff --> Stock[Inventario]
    Staff --> MenuAdmin[Administrar menú]
    Staff --> Reports[Reportes]
```

## Estructura de interfaz

```text
Portada: header adaptativo, foto oficial, propuesta, categorías y conversión
Sobre Petricor: narrativa de marca sin biografía no confirmada
Menú: catálogo transcrito de platillos, bebidas y precios; contacto para oferta no detallada
Desayunos y reuniones: información confirmada sin prometer paquetes específicos
Contacto: dirección, teléfono, email, Maps y Facebook
Reservación: formulario local con aviso de confirmación manual
Pie: marca, navegación, consulta de horario y contacto/ubicación
```

La portada conserva los colores y tipografías establecidos. Se retiraron las
revelaciones al desplazarse, el parallax y la cinta animada. Se mantienen
interacciones funcionales como navegación, filtros, búsqueda y transiciones
breves de interfaz.

## Guiones de interacción

### Guion A — consulta de la carta

1. La persona abre el menú desde la portada.
2. Revisa los platillos, ingredientes y precios transcritos del menú compartido
   por el equipo.
3. Para desayunos y paquetes, consulta las opciones directamente con el
   restaurante.
4. Antes de habilitar pedidos en producción, el equipo debe cotejar la carta y
   disponibilidad con el negocio.

### Guion B — solicitud de reservación

1. La persona abre **Solicitar reservación** y captura nombre, correo, teléfono,
   fecha futura, hora y número de personas.
2. El servidor valida los datos y registra la solicitud con estado `solicitada`.
3. La aplicación informa que la solicitud quedó guardada, pero no envía un correo
   ni una notificación al restaurante.
4. La persona contacta directamente al restaurante para validar disponibilidad
   y obtener confirmación.
5. El personal puede revisar la solicitud en el panel y confirmarla o cancelarla.

### Guion C — pedido e inventario

La aplicación conserva la lógica de cuentas, pedidos y estados. El catálogo
cargado contiene la transcripción del menú compartido, pero no se incluyen
recetas, existencias ni mesas operativas. Antes de habilitar pedidos reales, el
equipo debe cotejar platillos, precios y disponibilidad con el negocio y
completar la información operativa. El pedido para recoger no debe presentarse
como servicio comercial disponible hasta completar esa revisión.

### Guion D — trabajo del personal

1. El empleado inicia sesión con una cuenta creada por administración.
2. El rol habilita las vistas y acciones correspondientes.
3. El personal revisa reservaciones, pedidos y catálogo conforme a los datos que
   se hayan cargado.
4. El registro de pagos es una anotación manual, no un cobro bancario.

## Estructura lógica de datos

```text
roles 1 ── * usuarios
categorias_menu 1 ── * platillos
platillos * ── * ingredientes       (recetas)
mesas 1 ── * reservaciones          (mesa opcional)
usuarios 1 ── * reservaciones       (cuenta opcional)
usuarios 1 ── * pedidos             (cuenta opcional)
pedidos 1 ── * pedido_detalles * ── 1 platillos
pedidos 1 ── 0..1 pagos
reservaciones 1 ── * bitacora_reservaciones (trigger)
ingredientes 1 ── * movimientos_inventario
usuarios 1 ── * movimientos_inventario (usuario opcional)
```

El esquema contiene trece tablas InnoDB, el trigger `trg_reservaciones_bitacora` y el procedimiento `sp_reservaciones_por_fecha`. Los detalles de pedido conservan el
`precio_unitario` histórico; cambios posteriores del menú no alteran pedidos
anteriores. El esquema se crea en la base nueva `petricor_restaurante`; no se
ejecutó una migración sobre `casona_fogon`.

## Reglas del negocio y límites actuales

1. La reservación debe indicar una fecha/hora futura y queda `solicitada` hasta
   que el personal responda. No se restringe a días u horas inventados.
2. El formulario público solo guarda en la base; no manda email ni confirma una
   reservación.
3. El pedido usa precio de servidor y requiere autenticación. La carta cargada
   debe cotejarse antes de habilitar la función en producción.
4. El seed agrega productos y precios transcritos, pero no recetas ni existencias.
5. El inventario depende de recetas e ingredientes; no se siembran existencias
   de ejemplo ni recetas supuestas.
6. El esquema contempla pagos, pero la aplicación no procesa tarjetas ni conecta
   una pasarela bancaria.
7. El catálogo anterior `casona_fogon` se conserva separado; no debe conectarse a
   esta marca sin una migración revisada que preserve historial y datos de
   operación.

## Fuera del alcance actual

Notificaciones por email/SMS, confirmación automática, horarios semanales sin
validar, menú con datos no cotejados, pasarela de pago, facturación fiscal,
reparto geolocalizado, operación multi-sucursal y sincronización contable.
