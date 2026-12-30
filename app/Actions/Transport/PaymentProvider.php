<?php

namespace App\Actions\Transport;

interface PaymentProvider
{
    public function name(): string;

    public function eventId(string $orderReference, string $outcome): string;
}
