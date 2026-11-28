# SaitBarber

Estructura base del proyecto.

## Migraciones

Después de crear las tablas base —incluidas `usuarios`, `barberos`, `clientes`, `citas`, `ventas` y `venta_detalle`— ejecuta en orden los archivos SQL de `database/migrations/`.

- `20261127_create_comentarios.sql` crea la tabla de reseñas con sus relaciones a citas, clientes, barberos y usuarios; es idempotente si ya existe.
- `20261127_add_payment_method_to_sales.sql` agrega el método de pago y asigna `efectivo` a las ventas existentes.
- `20261127_create_barber_schedule_exceptions.sql` crea la tabla para cierres y horarios especiales por fecha. Los barberos configuran además su horario semanal desde **Mi horario**; los clientes ven y reservan solo los espacios libres del calendario.
- `20261127_update_existing_service_durations.sql` ajusta los servicios existentes de corte clásico a 45 minutos y corte más barba a 60 minutos, sin cambiar duraciones que ya hayan sido personalizadas.
- `20261128_create_cita_cancelaciones.sql` guarda quién y cuándo canceló una cita. Ejecútala para habilitar las consultas de cancelaciones del asistente; no es posible reconstruir las cancelaciones anteriores.
- `20261128_create_archivos.sql` crea el registro de archivos privados asociados al usuario que los subió.

## Búsqueda, archivos y reportes

- **Buscar citas** (`/buscar`) permite texto libre, fechas, estado y ordenamiento; administradores también pueden filtrar por barbero. Clientes y barberos solo consultan sus propias citas.
- **Archivos** (`/archivos`) acepta PDF, JPG y PNG hasta 5 MB. Se valida extensión y MIME, los archivos se almacenan fuera del directorio público y solo el propietario o un administrador puede verlos o descargarlos.
- **Reporte de ganancias** (`/reportes/ganancias`) filtra por período y abre el diálogo de impresión del navegador; selecciona **Guardar como PDF** para generar el documento. Los importes reflejan ventas registradas, no utilidad neta.
- La eliminación permanente de una cita solo está disponible para el cliente propietario mientras la cita siga pendiente o confirmada; el sistema pide confirmación y valida CSRF.
- El verificador de disponibilidad de citas responde únicamente `disponible: true/false`; las entradas de búsqueda se muestran escapadas y las consultas usan parámetros PDO. No se incluyen rutas intencionalmente vulnerables a XSS o SQL injection.

## Asistente del barbero

El asistente flotante aparece en las pantallas del barbero y responde localmente, sin enviar preguntas ni datos a servicios externos. En **Asistente** se abre centrado y ampliado, con un saludo personalizado; en las demás pantallas conserva el formato compacto. Consulta citas, ventas, productos vendidos y cancelaciones por hoy, ayer, anteayer, mañana o una fecha `DD/MM/AAAA`. Las cancelaciones solo se pueden consultar desde que se instaló su migración. El inventario se comparte entre barberos; el total vendido no representa ganancia neta.

## Paquetes

Los barberos administran un catálogo compartido desde **Paquetes**. Los paquetes activos aparecen en las opciones de reserva para todos los clientes y barberos.