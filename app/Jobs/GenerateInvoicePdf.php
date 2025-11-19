<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

class GenerateInvoicePdf implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 120;

    public function __construct(
        public Order $order
    ) {}

    public function handle(): void
    {
        $pdf = Pdf::loadView('invoices.order', [
            'order' => $this->order->load(['customer', 'items.product']),
        ]);

        $filename = "invoice-{$this->order->order_number}.pdf";
        $path = "invoices/{$filename}";

        // Store PDF
        Storage::put($path, $pdf->output());

        // Update order with invoice path
        $this->order->update(['invoice_path' => $path]);

        \Log::info('Invoice PDF generated', [
            'order_id' => $this->order->id,
            'path' => $path,
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        \Log::error('Failed to generate invoice PDF', [
            'order_id' => $this->order->id,
            'error' => $exception->getMessage(),
        ]);
    }
}
