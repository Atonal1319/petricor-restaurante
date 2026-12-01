# Contrato académico de prestación de servicios

**Borrador para revisión académica.** Este documento no está firmado ni acredita
por sí solo un acuerdo comercial. Las obligaciones y fechas definitivas deben
ser revisadas y aceptadas por las partes antes de considerarlo vigente.

## Partes

- **Cliente / negocio:** Petricor Restaurante.
- **Representante indicado por el equipo:** Miguel Perez Mora, propietario.
- **Prestador:** equipo estudiantil responsable del proyecto; nombres y firmas
  se completarán en la versión de entrega.
- **Domicilio del negocio:** C. 5 Pte. 105, Centro de Serdán, 75520 Cdad.
  Serdán, Puebla.
- **Contacto del negocio:** 245 452 2325;
  `restaurantepetricor55@gmail.com`.
- **Fecha de firma:** pendiente de revisión y aceptación de las partes.

## Objeto

Diseñar y desarrollar una aplicación web académica responsive para presentar
Petricor Restaurante y modelar funciones de consulta de menú, reservaciones,
usuarios, pedidos e inventario mediante HTML, CSS, JavaScript, PHP y
MariaDB/MySQL.

## Alcance incluido

1. Sitio público con información del negocio, propuesta, contacto y ubicación.
2. Uso de la marca y de los recursos gráficos identificados como publicados por
   Petricor Restaurante.
3. Catálogo con platillos y precios transcritos del menú compartido por el
   equipo; la validación final de vigencia corresponde al negocio.
4. Registro de clientes e inicio/cierre de sesión.
5. Captura local de solicitudes de reservación; la solicitud queda pendiente y
   no se envía por email desde la aplicación.
6. Modelo de datos y vistas de personal para menú, reservaciones, pedidos,
   inventario y reportes.
7. Código fuente, esquema SQL y documentación académica.

## Exclusiones y limitaciones

- No incluye hosting, dominio, certificados, soporte de producción o
  disponibilidad garantizada.
- No procesa tarjetas ni conecta con bancos, pasarelas de pago o facturación.
- No envía correos, SMS ni notificaciones automáticas.
- El formulario de reservación no confirma disponibilidad; el cliente debe
  contactar directamente al restaurante.
- El horario semanal y los precios se muestran conforme a la información
  compartida por el equipo; el negocio debe confirmar su vigencia antes de una
  publicación comercial.
- El catálogo incluye diez bebidas transcritas de la información compartida;
  desayunos y paquetes no tienen productos ni precios detallados.
- El uso real de pedidos e inventario requiere validar la carta y cargar
  recetas y existencias.
- No incluye aplicación móvil nativa, reparto geolocalizado, contabilidad,
  sucursales múltiples ni sincronización en tiempo real.
- El servidor PHP incorporado de XAMPP se usa únicamente para desarrollo.

## Responsabilidades del cliente

- Revisar marca, datos públicos, menú, precios, ingredientes, alérgenos, horarios
  y condiciones de reservación antes de la publicación definitiva.
- Confirmar qué fotografías y materiales del negocio pueden publicarse.
- Custodiar credenciales y datos operativos de su instalación.

## Responsabilidades del prestador

- Implementar el alcance académico descrito y documentar sus limitaciones.
- No publicar datos comerciales no confirmados ni reutilizar fotos de terceros
  sin permiso verificable.
- No realizar pruebas que envíen mensajes, correos, llamadas o solicitudes al
  restaurante.
- No incluir secretos ni contraseñas en código o repositorios.

## Entregables y aceptación

| Entregable | Criterio de aceptación |
|---|---|
| Aplicación PHP | Rutas públicas y privadas responden en local; la web muestra la identidad y los datos aprobados. |
| Base de datos | El esquema crea tablas relacionadas en una base nueva sin modificar bases existentes. |
| Usuarios y roles | Cliente se registra; personal requiere alta CLI; acciones validan rol. |
| Menú | La versión académica muestra la transcripción compartida; la versión comercial requiere validación del negocio. |
| Documentación | Modelado, manuales, borrador de contrato y memoria describen el sistema y sus límites. |
| Entrega académica | Código fuente en ZIP y documentación en PDF elaborada en LaTeX, según las instrucciones del curso. |

## Cambios de alcance y vigencia

Una función no listada requiere revisión de impacto y aprobación académica antes
de incorporarse. La entrega académica se plantea para la semana del 30 de
noviembre al 4 de diciembre de 2026. La firma, aceptación comercial y soporte
posterior quedan pendientes de acuerdo expreso.

## Aprobación

```text
Cliente / representante: __________________________  Fecha: __________
Prestador / equipo:      __________________________  Fecha: __________
```
