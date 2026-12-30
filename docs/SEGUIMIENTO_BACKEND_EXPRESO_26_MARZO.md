# Bitácora de línea base — Expreso 26 de Marzo

**Fecha de revisión:** 21 de diciembre de 2026  
**Fase:** 0 — Línea base y reglas ratificadas (revisión completada con pendientes externos)  
**Proyecto:** `D:\Trabajo\expreso-26-marzo`

## Alcance de esta revisión

La revisión inicial inventarió la plantilla y su configuración. La bitácora también registra los avances posteriores del esquema y las verificaciones de la conexión.

## Documentos fuente

Los tres documentos señalados para definir el alcance no se encontraron dentro de esta carpeta del proyecto durante la búsqueda inicial:

- `PERFIL_COMPLETO_EXPRESO_26_MARZO_AUTOMATIZADO_BANCO_ECONOMICO_2026.docx`
- `PERFIL_FRANKLIN_RUBEN_SOCOMPI_FLORES (1).docx`
- `PLAN_BACKEND_26_DE_MARZO_LARAVEL_2026-12-21.md`

El alcance funcional resumido en esta bitácora procede de las instrucciones de trabajo compartidas en esta sesión. Hace falta incorporar o ubicar los documentos fuente en el repositorio para contrastar detalles y trazabilidad.

## Inventario técnico observado

| Área | Observación |
|---|---|
| Framework | Laravel Framework 13.48.0 (`composer.json` requiere `^13.17`) |
| PHP | PHP CLI 8.5.14 disponible mediante Herd Lite |
| Interfaz | Starter kit oficial Livewire; Livewire 4.4.13, componentes de clase bajo `app/Livewire`; Flux 2.22.0 |
| Autenticación | Laravel Fortify 1.45.0; guard web de sesión, proveedor Eloquent y modelo `App\Models\User`; el modelo implementa verificación de correo, passkeys y segundo factor |
| Rutas | `routes/web.php` contiene inicio, dashboard protegido por `auth` y `verified`, y carga de `routes/settings.php`; `routes/console.php` contiene el comando de ejemplo |
| Middleware y excepciones | Configuración en `bootstrap/app.php` conforme a la estructura Laravel 11+; no se encontró registro de módulos funcionales del negocio |
| Modelos | Solo se observó `app/Models/User.php` |
| Migraciones | Cinco migraciones de la plantilla, cuatro del dominio y una de permisos de secretaría aplicadas a MySQL |
| Dependencias de desarrollo | Pest 5.4.0, Pest Laravel 5.0.1, Laravel Pint 1.33.0 y Larastan 3.16.0, entre otras |
| Base de datos configurada en código | `config/database.php` admite SQLite, MySQL, MariaDB, PostgreSQL y SQL Server; el valor de conexión predeterminado proviene de variables de entorno |
| Archivos locales | `.env` existe. `.gitignore` contiene una regla para excluir `.env`, pero no se pudo verificar su estado efectivo porque esta carpeta no tiene metadatos Git disponibles |
| Estado Git | `git status` y `git check-ignore` no pudieron ejecutarse correctamente: la carpeta actual no es reconocida como repositorio Git y no se encontró un `.git` anidado en la búsqueda inicial |
| Reglas internas | No existe `.ai/rules/index.md`; se aplicó `AGENTS.md` compartido para esta tarea |

### Conexión y migraciones aplicadas

Laravel usaba inicialmente el puerto 3306 y la base predeterminada `laravel` porque las variables de conexión estaban comentadas. Se activó la configuración de la instancia dedicada `MySQLExpreso26Marzo` en el puerto 3307, con la base `expreso_26_marzo` y el usuario `expreso_app`. Activar la entrada de contraseña resolvió el intento de conexión sin contraseña.

El usuario ejecutó el siguiente comando en PowerShell y compartió la salida. Laravel creó la tabla de seguimiento y las nueve migraciones terminaron con `DONE`. Las cuatro del dominio cubren catálogo, salidas e inventario, reservas, pagos y ventas.

```powershell
Set-Location 'D:\Trabajo\expreso-26-marzo'
& "$env:USERPROFILE\.config\herd-lite\bin\php.exe" artisan migrate --no-interaction
```

## Decisión de interfaz y arquitectura

**Decisión del usuario: mantener Livewire.** La recomendación de Blade en el plan no obliga a retirar Livewire: Livewire genera vistas Blade y permite una interfaz responsive con estado y validación del lado servidor. Se conserva el monolito Laravel modular y se aplicarán Eloquent, Form Requests, Policies y acciones/servicios transaccionales en el backend; Jobs y Events se incorporarán donde los flujos los necesiten. No se cambia de stack ni se reemplaza la plantilla.

## Reglas operativas informadas por el usuario

| Tema | Regla vigente informada |
|---|---|
| Horarios del piloto | Tarija–Cotagaita y Cotagaita–Tarija salen a las 09:00 y 19:30 en hora local. |
| Demanda adicional | Las rapiditas pueden incorporar otro vehículo cuando hay demanda. |
| Tarifa | Bs 150 actualmente, sin descuentos. El precio puede cambiar según el costo de la gasolina. |
| Capacidad | Cada rapidita tiene ocho plazas, siete para pasajeros y una para el chofer. Solo se ofrecen las siete plazas de pasajeros. |
| Sábados | Se mantienen los horarios y la tarifa vigentes. |
| Cambios de pasaje | Solo se permite reprogramar antes del límite de una hora previa a la salida. La regla informada indica que no hay devoluciones. |
| Administración | Las secretarias administradoras venden, cancelan, reprograman, registran efectivo, consultan reportes y gestionan rutas, vehículos, horarios y tarifas. |
| Cancelaciones de viaje | La secretaria administradora debe registrar un motivo. |
| Pasajes de una salida cancelada por la empresa | Los pasajeros quedan pendientes de reprogramación para una fecha posterior. |

Quedan por precisar los demás días de operación, feriados, temporada, la fecha de vigencia de la tarifa, el mapa y numeración de asientos, el alcance por oficina, el acceso de pasajeros, el tratamiento ante inasistencias y el minuto exacto del límite para cambios solicitados por el pasajero.

## Cierre de Fase 0

La línea base técnica queda documentada con la información disponible. El usuario autorizó continuar con Livewire y comenzar el diseño de Fase 1. Permanecen pendientes verificaciones de entorno y decisiones de negocio que no bloquean el diseño, pero sí deben resolverse antes de sembrar catálogos o implementar reglas que dependan de ellas.

## Decisiones y verificaciones pendientes antes de implementar

1. Ubicar o agregar al repositorio los tres documentos fuente para revisar perfil, alcance y plan.
2. Confirmar el repositorio Git correcto y verificar que `.env` esté efectivamente ignorado, sin publicar su contenido.
3. Aclarar las excepciones operativas y el alcance de permisos que siguen pendientes en la sección anterior.

## Implementación del piloto

El diseño de Fase 1 está en `DISENO_FASE_1_DOMINIO_SEGURIDAD_EXPRESO_26_MARZO.md`. La implementación incorpora catálogo de rutas del piloto, salidas, panel de secretaría, retenciones, ventas en efectivo, reprogramaciones, simulador de pagos, reportes y generación automática de asientos con prefijo corto único por marca/modelo. Las instrucciones operativas están en `OPERACION_PILOTO_EXPRESO_26_MARZO.md`.

El usuario confirmó desde PowerShell que las migraciones `add_transport_admin_to_users_table` y `add_vehicle_identity_and_passenger_capacity_to_vehicles_table` terminaron con `DONE` en MySQL. También confirmó que `PilotCatalogSeeder` terminó correctamente. El catálogo incluye Tarija, Cotagaita y las rutas en ambos sentidos.

El siguiente paso es verificar en el panel el alta/edición de un vehículo y programar una salida. Quedan pendientes la validación de concurrencia en MySQL y la verificación de un respaldo restaurado. El adaptador bancario real depende de acceso y documentación oficiales.
