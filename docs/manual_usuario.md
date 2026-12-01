# Manual de usuario

## Información de Petricor

- **Dirección:** C. 5 Pte. 105, Centro de Serdán, 75520 Cdad. Serdán, Pue.
- **Teléfono:** 245 452 2325.
- **Correo para reservaciones:** restaurantepetricor55@gmail.com.
- **Propietario:** Miguel Perez Mora.
- **Horario:** lunes, 11:00 a. m.–6:00 p. m.; martes a domingo, 9:00 a. m.–9:00 p. m.

## Visitantes

1. Explora **Menú**, **Sobre Petricor**, **Desayunos y reuniones** y **Contacto**
   desde la navegación principal.
2. El menú muestra platillos, ingredientes y precios transcritos de la carta
   compartida por el equipo, incluidas diez bebidas. Desayunos y paquetes se
   consultan directamente; confirma la vigencia antes de ordenar.
3. En **Solicitar reservación**, indica nombre, correo, teléfono, fecha futura,
   hora y número de personas.
4. El sitio registra la solicitud en su base de datos. No envía un correo ni
   notifica automáticamente al restaurante; llama o escribe para confirmar
   disponibilidad.
5. Usa los enlaces de Google Maps o Facebook para abrir los perfiles oficiales
   compartidos por el equipo.

## Clientes

1. Selecciona **Crear cuenta**, registra nombre, correo y contraseña de entre
   12 y 72 caracteres.
2. Inicia sesión con el correo y la contraseña.
3. Las funciones de pedido requieren que el menú, precios y disponibilidad hayan
   sido verificados y cargados por el equipo. No realices pedidos de prueba.
4. Usa **Salir** al terminar, especialmente en un equipo compartido.

### Acceso de demostración local

Después de ejecutar `scripts/seed_demo.php`, puedes usar estas cuentas solo en
la base local:

- Cliente: `cliente.demo@example.test` / `PetricorDemo26!`
- Administrador: `administrador.demo@example.test` / `PetricorAdmin26!`

El seed carga pedidos, pagos, reservaciones e inventario ficticios con marcas
`DEMO-LOCAL` o `[DEMO]` para que las pantallas tengan datos. Los emails usan el
dominio reservado `example.test`; no representan personas reales y no generan
correos. No reutilices estas credenciales en producción.

## Personal

Las cuentas de personal las crea el administrador desde la terminal; no existe
un registro público que permita elevar privilegios.

- **Reservaciones:** revisa las solicitudes guardadas; confirma o cancela cuando
  hayas contactado al cliente y comprobado disponibilidad.
- **Pedidos:** el flujo técnico requiere catálogo y operación autorizados antes
  de habilitar pedidos reales.
- **Menú:** agrega o edita productos y disponibilidad. Verifica nombres, precios
  e ingredientes contra la carta vigente antes de publicarlos.
- **Inventario:** carga existencias, unidades, mínimos, costos y recetas reales
  antes de registrar consumo.
- **Reportes:** reflejan pagos y movimientos ingresados al sistema. **Registrar
  pago** es una anotación manual, no un cobro bancario.

## Si ocurre un error

- Revisa los campos marcados y el formato de correo/fecha.
- Si una sesión venció, vuelve a iniciar sesión.
- Si la base de datos no está preparada, informa al administrador técnico.
- No repitas un registro de pago manual hasta verificar si ya quedó guardado.
- Para dudas de menú, horario o reservación, contacta directamente al restaurante.

## Nota sobre el uso real

La aplicación conserva funciones académicas de usuarios, reservaciones, pedidos,
inventario y reportes. Los insumos y recetas con prefijo `[DEMO]` son ejemplos
técnicos, no representan existencias ni recetas reales del restaurante. El
equipo debe validar la carta y revisar el flujo de operación antes de usar
pedidos o inventario en un servicio real.
