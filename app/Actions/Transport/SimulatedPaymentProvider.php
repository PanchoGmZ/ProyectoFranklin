<?php

namespace App\Actions\Transport;

use Illuminate\Validation\ValidationException;

class SimulatedPaymentProvider implements PaymentProvider
{
    public function name(): string
    {
        return 'simulator';
    }

    public function eventId(string $orderReference, string $outcome): string
    {
        abort_unless(app()->environment(['local', 'testing']), 403);

        if (! in_array($outcome, ['approved', 'rejected', 'expired', 'late'], true)) {
            throw ValidationException::withMessages(['booking' => 'Resultado de prueba inválido.']);
        }

        return $orderReference.':'.$outcome;
    }
}
