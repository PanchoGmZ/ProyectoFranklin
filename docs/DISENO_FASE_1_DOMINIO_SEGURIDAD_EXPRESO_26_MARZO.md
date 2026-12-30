# Fase 1 — Diseño de dominio y seguridad

**Fecha:** 21 de diciembre de 2026  
**Estado:** propuesta de diseño; no implementada  
**Base técnica:** Laravel 13, Livewire 4, Eloquent y MySQL 8.4  
**Línea base:** `SEGUIMIENTO_BACKEND_EXPRESO_26_MARZO.md`

## 1. Objetivo y límites

Definir el dominio, los estados, las fronteras de autorización y los invariantes que deben respetar los recorridos web y administrativos. Ambos canales consultarán y modificarán el mismo inventario mediante acciones de aplicación comunes. La interfaz Livewire recogerá datos y presentará resultados; no decidirá disponibilidad, precio final ni confirmación de pagos.

La bitácora recoge los horarios, tarifa, capacidad y permisos informados para el piloto. Estos valores se gestionarán como configuración operativa.

## 2. Módulos propuestos

Organizar el monolito por responsabilidades de dominio, respetando la estructura actual y sin añadir dependencias:

| Módulo | Responsabilidad |
|---|---|
| Routes | Localidades, rutas dirigidas, vigencia y configuración comercial aplicable |
| Departures | Salidas programadas, vehículo asignado, asientos vendibles y disponibilidad |
| Reservations | Retenciones temporales, reservas, vencimientos, cambios y cancelaciones |
| Payments | Órdenes de cobro, proveedor, eventos recibidos, conciliación e idempotencia |
| Sales | Venta final, canal, operador, importe cobrado y comprobante interno |
| Access | Roles, permisos, Policies y auditoría de acciones sensibles |

La organización física puede resolverse con namespaces y carpetas dentro de `app/` cuando comience la implementación. Esa estructura se confirmará contra las convenciones reales del repositorio antes de crear archivos.

## 3. Entidades conceptuales

- **Locality:** nombre y estado operativo de una localidad.
- **Route:** origen, destino, estado y configuración aplicable. La pareja origen/destino es dirigida; ida y retorno son rutas distintas.
- **Vehicle:** identificador operativo, capacidad configurada y estado.
- **Seat:** asiento perteneciente a un vehículo, con código único dentro del vehículo y condición vendible.
- **Departure:** ruta, fecha/hora, vehículo, estado y tarifa efectiva configurada para esa salida. Una venta guarda una copia inmutable del precio cobrado.
- Cada vehículo adicional por demanda se representa como una salida distinta con inventario propio, aunque coincidan ruta, fecha y hora. Cada rapidita ofrece siete plazas de pasajeros y excluye la plaza del chofer.
- **DepartureSeat:** inventario materializado de un asiento para una salida. Restricción indispensable `UNIQUE (departure_id, seat_id)` y relación verificable entre el asiento y el vehículo asignado a la salida.
- **Reservation:** referencia pública no secuencial, propietario/cliente, canal, estado y vencimiento de retención cuando corresponda.
- **ReservationSeat:** asientos solicitados dentro de una reserva, importe calculado por el servidor y vínculo con la fila de inventario.
- **PaymentOrder:** referencia única, reserva vinculada, importe, moneda, proveedor, estado, vencimiento y datos mínimos de conciliación.
- **PaymentEvent:** evento recibido o generado por el proveedor. Su clave externa debe ser única por proveedor; conservar resultado de validación y procesamiento sin almacenar secretos.
- **Sale:** transacción comercial confirmada, origen administrativo o web, referencia única, responsable cuando exista, importe final y vínculo con reserva/pago si corresponde.
- **AuditEntry:** actor, acción, entidad afectada, motivo cuando sea obligatorio, marca temporal y cambios mínimos necesarios para revisión.

Las entidades son un modelo de diseño, no una decisión final de nombres de tablas. Evitar duplicar información personal entre reserva, pago y venta; definir los campos del pasajero después de acordar requisitos de acceso y privacidad.

## 4. Estados separados

### Retención y reserva

| Estado | Significado |
|---|---|
| `held` | Asientos apartados temporalmente; requiere `expires_at` |
| `confirmed` | Reserva validada después de una venta confirmada o el flujo autorizado |
| `expired` | La retención terminó sin confirmación válida |
| `cancelled` | Cancelación aceptada según política y actor autorizado |
| `pending_reschedule` | Pasaje de una salida cancelada por la empresa que espera asignación a una fecha posterior |

La retención web inicial dura cinco minutos, según alcance acordado. El vencimiento se aplica de manera transaccional al intentar tomar o confirmar inventario; un Job programado puede limpiar filas después, pero no es el único mecanismo que libera disponibilidad.

### Orden y evento de pago

Estados internos propuestos para la orden: `pending`, `approved`, `rejected`, `expired`, `late` y `cancelled`. El evento conserva además su resultado de verificación/procesamiento. Una orden aprobada no implica por sí sola que pueda ocupar un asiento si la retención expiró o el inventario ya fue vendido.

### Venta

Estados propuestos: `completed`, `cancelled` y `refunded` (solo si se aprueba una política de devolución). La venta es el hecho comercial y no debe inferirse simplemente por el estado de una reserva o pago.

La reprogramación solicitada por el pasajero se permite antes del límite de una hora previa a la salida. Queda por acordar el caso del minuto exacto. Si la empresa cancela una salida, los pasajes emitidos conservan su venta y pasan a `pending_reschedule`. La secretaria asignará una nueva salida con cupo, registrando el cambio. La regla vigente informada indica que no hay devoluciones de pasajes. El sistema emitirá un **comprobante interno**.

## 5. Reglas de integridad obligatorias

1. **Disponibilidad compartida:** web y secretaría usan la misma operación de asignación; no hay una ruta paralela que omita el inventario.
2. **Un asiento por salida:** como máximo una fila de inventario por combinación salida/asiento, reforzada por índice único en base de datos.
3. **Transacción y bloqueo:** para retener, vender, cambiar o cancelar, abrir transacción, bloquear las filas de inventario afectadas (`FOR UPDATE` en MySQL), ordenar los bloqueos de forma estable, volver a validar estado/expiración y confirmar todo junto.
4. **Precio de servidor:** derivar la tarifa de la configuración vigente de la salida/ruta y persistir el importe aplicado. Ignorar cualquier total enviado por el navegador.
5. **Retención vencida:** liberar solo si la fila sigue perteneciendo a esa retención y el estado/tiempo permiten expirar. Evitar que una limpieza atrasada libere una venta nueva.
6. **Pago tardío:** registrar el evento y marcarlo para resolución/conciliación. Nunca desplazar una venta existente; no emitir comprobante de venta por el pago tardío. Resolver devolución o revisión manual según política aprobada.
7. **Evento repetido:** una clave única por proveedor/evento y una transición idempotente impiden duplicar venta, asiento asignado o comprobante.
8. **Atomicidad de confirmación:** al aprobar un pago válido, confirmar reserva y venta en una transacción única con revalidación de asientos y referencias.
9. **Referencia e idempotencia:** usar referencias aleatorias no enumerables para operaciones externas. Para solicitudes mutables, guardar clave idempotente con alcance, huella de solicitud y resultado; una repetición igual devuelve el resultado previo y una clave reutilizada con datos distintos se rechaza.
10. **Auditoría:** toda asignación manual, reasignación, cancelación administrativa, ajuste de pago y reembolso lleva actor autenticado y motivo requerido; guardar cambios de forma acotada y no incluir credenciales ni datos de pago sensibles.

## 6. Flujos de aplicación comunes

### Consulta de disponibilidad

1. Resolver salida activa, horario, ruta y configuración comercial vigente.
2. Consultar asientos vendibles y filas ocupadas/retenciones vigentes.
3. Mostrar la tarifa de referencia obtenida del servidor.
4. No exponer información de otros pasajeros o propietarios de reservas.

### Retención web

1. Validar solicitud y autorización del usuario/cliente según decisión pendiente de acceso.
2. Iniciar transacción; bloquear los asientos elegidos en orden estable.
3. Revalidar salida activa y disponibilidad actual, expirar retenciones vencidas afectadas y calcular el total en servidor.
4. Crear referencia e idempotencia; asignar el inventario a una retención con expiración de cinco minutos.
5. Crear orden de pago pendiente vinculada a la retención y devolver solo referencia, importe y vencimiento.

### Venta administrativa o en efectivo

1. Autorizar mediante Policy la acción de vender y la oficina/salida aplicable.
2. Usar la misma acción transaccional de asignación, con actor y canal administrativo.
3. Registrar forma de pago y venta en la misma operación; el pago en efectivo solo puede registrarse por personal autorizado.
4. Emitir comprobante interno después de completar la transacción.

### Confirmación de pago

1. Validar autenticidad del adaptador, referencia, importe, moneda, receptor y estado reportado.
2. Insertar/deduplicar evento de proveedor de forma idempotente.
3. Bloquear orden, reserva e inventario; confirmar que la retención sigue vigente y que sus asientos continúan asignados a ella.
4. En una sola transacción, marcar pago aprobado, confirmar reserva y crear venta/comprobante una vez.
5. Si la retención venció o el asiento ya se vendió, marcar pago tardío o para conciliación sin capturar inventario ajeno.

El proveedor inicial de Fase 4 será un simulador explícito de pruebas. No se declara ni implementa integración con Banco Económico dentro de este diseño.

## 7. Autorización y privacidad

- Mantener autenticación Laravel/Fortify existente; autenticación y autorización son controles distintos.
- Definir Policies para consultar/ver una reserva propia, administrar catálogos y salidas, retener, vender, cancelar, registrar efectivo, ajustar pagos y consultar reportes.
- El pasajero solo accede a sus operaciones, si la empresa decide exigir cuenta. Acceso de invitados y recuperación de una reserva por referencia quedan pendientes de decisión.
- Secretaría administradora es el rol operativo informado para el piloto. Autoriza ventas, cancelaciones, reprogramaciones, registro de efectivo, consulta de reportes y gestión de rutas, vehículos, horarios y tarifas. El alcance por oficina queda pendiente.
- La cancelación de una salida requiere motivo y registra la secretaria responsable en auditoría.
- Validar autorización en acciones/servicios del servidor aunque la interfaz o ruta Livewire oculte botones.
- Aplicar minimización de datos; no registrar contraseñas, tokens, códigos QR, secretos ni payloads completos de proveedor en logs.
- Usar rate limits, expiración de sesión, verificación de correo y segundo factor para cuentas administrativas de acuerdo con política aprobada. Fortify ya ofrece capacidades de passkey y dos factores; su activación operativa requiere definir la política.

## 8. Decisiones que requieren confirmación antes de Fase 2/3

- Días de operación además del sábado, excepciones por feriados o temporada, fecha de vigencia de la tarifa y mapa/numeración de los siete asientos vendibles.
- Alcance de la secretaria administradora por oficina.
- Compra pública con cuenta o como invitado, datos del pasajero y método de recuperación de reserva.
- Duración y renovación permitida de la retención; si una orden pendiente bloquea siempre cinco minutos.
- Reprogramaciones en el minuto exacto del límite, posibles cargos e inasistencias.
- Formas de pago administrativo adicionales al efectivo, si las hubiera.
- Flujo oficial del proveedor QR, moneda/receptor, callbacks y documentación/sandbox del banco.
- Requisitos de comprobante y retención de datos; confirmar que el comprobante interno no se presenta como factura fiscal.
- Roles y acciones que necesitan aprobación adicional.

## 9. Criterio de salida de Fase 1

Este diseño deja una propuesta revisable para entidades, estados y límites de seguridad. Para considerar Fase 1 cerrada para implementación, revisar con la empresa las políticas comerciales/administrativas y validar los nombres/transiciones de estado. La falta de esas respuestas no cambia los invariantes de no doble venta, tarifa calculada en servidor, idempotencia y aislamiento de datos personales.

Las siguientes fases deben traducir este contrato a migraciones y pruebas de concurrencia, luego a acciones Laravel compartidas por Livewire y administración. Fase 1 no ejecuta ese trabajo.
