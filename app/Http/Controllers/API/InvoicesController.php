<?php

namespace App\Http\Controllers\API;

use App\Models\Invoice;

class InvoicesController extends BaseResourceController
{
    protected string $modelClass = Invoice::class;
    protected array $rulesStore = [
        'waste_delivery_id' => 'required|exists:waste_deliveries,id|unique:invoices,waste_delivery_id',
        'service_account_id' => 'required|exists:service_accounts,id',
        'invoice_number' => 'required|string|unique:invoices,invoice_number',
        'va_number' => 'nullable|string|unique:invoices,va_number',
        'va_expiry_at' => 'nullable|date',
        'total_amount' => 'required|numeric',
        'status' => 'required|in:not_paid,paid,cancelled',
        'issued_at' => 'required|date',
        'paid_at' => 'nullable|date',
    ];
    protected array $rulesUpdate = [
        'waste_delivery_id' => 'sometimes|exists:waste_deliveries,id|unique:invoices,waste_delivery_id',
        'service_account_id' => 'sometimes|exists:service_accounts,id',
        'invoice_number' => 'sometimes|string|unique:invoices,invoice_number',
        'va_number' => 'nullable|string|unique:invoices,va_number',
        'va_expiry_at' => 'nullable|date',
        'total_amount' => 'sometimes|numeric',
        'status' => 'sometimes|in:not_paid,paid,cancelled',
        'issued_at' => 'sometimes|date',
        'paid_at' => 'nullable|date',
    ];
    protected array $filterable = ['status','invoice_number'];
    protected array $sortable = ['id','issued_at'];
    protected ?string $permissionPrefix = 'invoice';
}
