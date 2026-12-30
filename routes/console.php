<?php

use App\Actions\Transport\ManageBookings;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('transport:office-access {email} {--revoke}', function (): int {
    $email = $this->argument('email');
    $user = DB::table('users')->where('email', $email)->first();

    if (! $user || (! $this->option('revoke') && ! $user->email_verified_at)) {
        $this->error('Se requiere una cuenta existente y verificada para conceder acceso.');

        return 1;
    }

    DB::table('users')->where('id', $user->id)->update(['is_transport_admin' => ! $this->option('revoke')]);
    $this->info($this->option('revoke') ? 'Acceso retirado.' : 'Acceso concedido.');

    return 0;
})->purpose('Gestionar el acceso de una cuenta verificada al panel de secretaría');

Artisan::command('transport:expire-holds', function (): void {
    $expired = app(ManageBookings::class)->expireDueHolds();
    $this->info("Retenciones vencidas liberadas: {$expired}");
})->purpose('Liberar asientos de retenciones vencidas');

Schedule::command('transport:expire-holds')->everyMinute()->withoutOverlapping();
