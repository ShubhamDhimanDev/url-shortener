<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $query = Invoice::with(['subscribable', 'plan', 'subscription'])->adminFilter($request->all());

        $invoices  = $query->latest()->paginate(25)->withQueryString();
        $statuses  = Invoice::STATUSES;
        $gateways  = Invoice::distinct()->pluck('gateway')->filter();

        return view('super-admin.invoices.index', compact('invoices', 'statuses', 'gateways'));
    }

    public function show(Invoice $invoice): View
    {
        $invoice->loadMissing(['subscribable', 'plan', 'subscription']);

        return view('super-admin.invoices.show', compact('invoice'));
    }

    public function download(Invoice $invoice): Response
    {
        $invoice->loadMissing(['subscribable', 'plan', 'subscription']);

        $pdf = Pdf::loadView('super-admin.invoices.pdf', compact('invoice'))
            ->setPaper('a4');

        return $pdf->download("invoice-{$invoice->ulid}.pdf");
    }

    public function void(Invoice $invoice): RedirectResponse
    {
        $invoice->void();

        return back()->with('success', 'Invoice voided successfully.');
    }
}
