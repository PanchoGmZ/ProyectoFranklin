<?php

namespace App\Http\Controllers\Transport;

use App\Http\Controllers\Controller;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ReceiptController extends Controller
{
    public function __invoke(Request $request, string $reference): View
    {
        $receipt = DB::table('sales')->join('reservations', 'reservations.id', '=', 'sales.reservation_id')
            ->where('sales.receipt_reference', $reference)
            ->select('sales.*', 'reservations.reference as reservation_reference', 'reservations.user_id', 'reservations.seat_count')
            ->first();

        abort_unless($receipt && (Gate::allows('manage-transport') || (int) $receipt->user_id === (int) $request->user()->id), 404);

        return view('transport-receipt', ['receipt' => $receipt]);
    }
}
