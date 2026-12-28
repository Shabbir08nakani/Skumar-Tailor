<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\InvoiceService;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class InvoiceController extends Controller
{
    public function __invoke(Order $order, InvoiceService $invoices): Response
    {
        Gate::authorize('view', $order);

        return $invoices->pdf($order)->stream($invoices->number($order).'.pdf');
    }
}
