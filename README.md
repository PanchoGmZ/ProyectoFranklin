# Expreso 26 de Marzo

Plataforma web responsive para consultar salidas, administrar la operación y preparar reservas de pasajes. El piloto contempla Tarija–Cotagaita y Cotagaita–Tarija.

## Tecnologías

- PHP 8.5 y Laravel 13
- Livewire 4, Flux y Tailwind CSS
- MySQL 8.4
- Pest para pruebas

## Requisitos

- PHP 8.5 (Composer requiere PHP 8.3 o superior)
- Composer
- Node.js y npm
- MySQL 8.4

## Instalación local

Desde PowerShell, dentro de la carpeta del proyecto:

```powershell
if (-not (Test-Path .env)) { Copy-Item .env.example .env }
composer install
```

Revisa la conexión MySQL en `.env` y establece la contraseña local allí. El archivo `.env` está excluido de Git.

```powershell
php artisan key:generate
npm install
php artisan migrate
php artisan db:seed --class=PilotCatalogSeeder
npm run build
```

Para trabajar con recarga de frontend, usa `npm run dev` en una terminal y `php artisan serve` en otra. La página pública está en `/` y `/salidas`; la operación de secretaría está en `/secretaria` para cuentas autorizadas.

Si Windows tiene varias versiones de PHP, confirma que los comandos de Laravel usen PHP 8.5.

## Acceso de secretaría

La cuenta debe existir y tener el correo verificado. Una persona con acceso al servidor puede habilitarla con:

```powershell
php artisan transport:office-access correo-de-la-secretaria@empresa.com
```

## Estado de reservas y pagos

La página web consulta salidas y asientos del mismo motor que usa la operación de secretaría. Los apartados web y el simulador de pagos están limitados a los entornos `local` y `testing`. En producción falta habilitar un proveedor oficial; no hay una integración real con Banco Económico ni confirmación QR.

La API bajo `/api/v1` ofrece consultas públicas de rutas, salidas y asientos. Sus operaciones de reserva actuales requieren una sesión web autenticada y correo verificado; la autenticación para una app móvil todavía debe definirse.

## Documentación del proyecto

- [Diseño de dominio y seguridad](docs/DISENO_FASE_1_DOMINIO_SEGURIDAD_EXPRESO_26_MARZO.md)
- [Operación del piloto](docs/OPERACION_PILOTO_EXPRESO_26_MARZO.md)
- [Seguimiento del backend](docs/SEGUIMIENTO_BACKEND_EXPRESO_26_MARZO.md)

## Pruebas

```powershell
php artisan test
```
