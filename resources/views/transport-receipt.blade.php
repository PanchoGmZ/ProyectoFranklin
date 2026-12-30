<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Comprobante interno · Expreso 26 de Marzo</title>
    @vite('resources/css/app.css')
</head>
<body class="mx-auto max-w-lg space-y-4 p-6">
    <h1 class="text-2xl font-semibold">Comprobante interno</h1>
    <p>Expreso 26 de Marzo · Documento no fiscal</p>
    @if ($receipt->payment_method === 'simulator')
        <p class="font-semibold">Simulación de pago</p>
    @endif
    <dl class="space-y-2">
        <div><dt>Número</dt><dd>{{ $receipt->receipt_reference }}</dd></div>
        <div><dt>Referencia del pasaje</dt><dd>{{ $receipt->reservation_reference }}</dd></div>
        <div><dt>Pasajeros</dt><dd>{{ $receipt->seat_count }}</dd></div>
        <div><dt>Total</dt><dd>{{ $receipt->currency }} {{ number_format($receipt->total_minor / 100, 2, ',', '.') }}</dd></div>
    </dl>
</body>
</html>
