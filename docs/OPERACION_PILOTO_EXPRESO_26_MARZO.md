# Operación del piloto Expreso 26 de Marzo

## Aplicar la actualización local

Desde PowerShell en la carpeta del proyecto, con MySQLExpreso26Marzo en ejecución:

```powershell
Set-Location 'D:\Trabajo\expreso-26-marzo'
$expresoPhp = Join-Path $env:USERPROFILE '.config\herd-lite\bin\php.exe'
& $expresoPhp artisan migrate --no-interaction
& $expresoPhp artisan db:seed --class=PilotCatalogSeeder --no-interaction
```

Ejecuta el segundo comando cuando termine bien el primero. El seeder crea Tarija y Cotagaita y ambas rutas dirigidas. Se puede repetir sin duplicar registros ni volver a activar rutas deshabilitadas a propósito. En esta instalación ejecuta el seeder indicado por clase. El seeder general de la plantilla crea una cuenta de prueba.

Usa una cuenta de secretaría verificada y concede el acceso desde la terminal:

```powershell
& $expresoPhp artisan transport:office-access 'secretaria@ejemplo.com' --no-interaction
```

Sustituye el correo por el de la cuenta. Añade `--revoke` para revocar su acceso. El piloto usa un permiso único de secretaría. La empresa aún debe definir restricciones por oficina.

## Operar el piloto

- En `/secretaria`, crea un vehículo con placa o identificador, marca, modelo y cantidad de asientos para pasajeros. El sistema genera los códigos automáticamente con un prefijo corto único derivado de la marca/modelo y una secuencia, por ejemplo `TOHI01-01`. Los asientos no incluyen la plaza del chofer. Marca/modelo e identificador se pueden editar. La capacidad y los asientos quedan fijos después de registrar salidas para proteger el historial. El vehículo se puede desactivar o reactivar. Registra las salidas con hora local de Bolivia. Los horarios informados son 09:00 y 19:30 y la tarifa base es Bs 150.
- Si hay demanda, programa otro vehículo en la misma ruta, fecha y hora. Cada unidad tiene su propio inventario. Secretarías pueden registrar efectivo directamente o apartar asientos durante cinco minutos y cobrar con la referencia de la reserva. Esos cinco minutos para secretaría son una regla provisional del piloto.
- `/salidas` muestra las salidas de rutas activas. La reserva web requiere una cuenta verificada y está habilitada para el simulador en las configuraciones local y de pruebas. Las tarifas provienen del servidor.
- El simulador cubre aprobación, rechazo, vencimiento, pago tardío y repetición de evento. El comprobante indica que es interno y que el pago es simulado cuando aplica. Los reportes del panel agrupan cobros en efectivo por fecha de venta, ruta y salida de origen.
- Una cancelación de la empresa exige motivo. Los pasajes vendidos conservan su comprobante y pasan a espera de reprogramación. La secretaria elige otra salida de la misma ruta y asigna el mismo número de asientos. Para solicitudes del pasajero se requiere que falte más de una hora. La inclusión del minuto exacto sigue por confirmar.
- El comando `php artisan transport:expire-holds` libera retenciones vencidas. En un entorno permanente ejecuta el programador de Laravel cada minuto. El sistema también verifica el vencimiento cuando alguien intenta tomar el mismo asiento.

## Respaldar, restaurar y verificar

Antes de un cambio de esquema, exporta la base desde MySQL con una cuenta autorizada. Usa el puerto 3307, selecciona solo `expreso_26_marzo` y guarda el respaldo fuera de la carpeta pública y del repositorio. Valida la restauración en una base separada con credenciales propias. Comprueba el catálogo, las migraciones registradas, una venta de prueba y su comprobante antes de usar el respaldo para recuperación.

La revisión del piloto debe incluir dos sesiones concurrentes intentando reservar el mismo asiento en MySQL, el cierre por vencimiento, aislamiento de cuentas, reprogramación y conciliación manual de eventos tardíos. Las pruebas automáticas con SQLite cubren el comportamiento funcional, pero los bloqueos de filas se verifican en MySQL.

## Banco Económico

La integración real requiere documentación oficial, autorización y acceso a un entorno de pruebas. Antes de activarla, hay que comprobar autenticidad del evento, importe, moneda, receptor, referencia, estado y protección frente a repeticiones. El simulador disponible es exclusivo de entornos de desarrollo y pruebas.

## Conectar un cliente al motor de reservas

La API devuelve JSON bajo `/api/v1`. Envía `Accept: application/json`. El sitio que usa la sesión web debe compartir el origen de Laravel. Para peticiones POST, envía la cookie de sesión y el token CSRF de Laravel, por ejemplo en `X-CSRF-TOKEN` desde la página que montó el cliente.

| Método y ruta relativa a `/api/v1` | Uso |
| --- | --- |
| GET `/routes` | Rutas activas. |
| GET `/departures?route_id=1&date=2027-01-02&page=1` | Salidas futuras. Los filtros son opcionales y la fecha corresponde a Bolivia. Usa `meta.next_page` para seguir consultando. |
| GET `/departures/{id}/seats` | Identificadores y códigos de los asientos que se pueden solicitar en ese momento. |
| POST `/reservations` | Aparta asientos para la cuenta verificada que hizo la solicitud. |
| GET `/reservations` | Últimas 25 reservas de la cuenta. |
| GET `/reservations/{reference}` | Estado y referencia del comprobante cuando exista. |
| POST `/reservations/{reference}/simulate-payment` | Prueba un resultado con el campo `outcome`. Disponible en local y pruebas. |

Para reservar, envía `departure_id`, `seat_ids` y `request_id`. Genera un UUID por intento y reutilízalo al reintentar el mismo envío. Usa los identificadores numéricos de la respuesta de asientos, no sus códigos visibles. El servidor decide la disponibilidad y el precio. Los campos `fare_minor` y `total_minor` se expresan en centavos. Usa `expires_at` para el temporizador y consulta otra vez la disponibilidad si el servidor rechaza un asiento. Los resultados del simulador son `approved`, `rejected`, `expired` y `late`.

Una aplicación nativa puede consultar el catálogo sin sesión. Para reservar desde una primera versión móvil, se puede abrir el flujo web autenticado. Si la aplicación implementa el flujo completo en pantallas nativas, queda pendiente habilitar un proveedor de autenticación para ese cliente. La disponibilidad de reservas públicas en producción depende de habilitar un medio de pago real.
