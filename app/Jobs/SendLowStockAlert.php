<?php

namespace App\Jobs;

use App\Models\Product;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use App\Mail\LowStockAlert;
use Illuminate\Support\Facades\Notification;
use App\Notifications\LowStockNotification;

class SendLowStockAlert implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 60;

    public function __construct(
        public Product $product
    ) {}

    public function handle(): void
    {
        // Send email to vendor
        if ($this->product->vendor) {
            Mail::to($this->product->vendor->email)
                ->send(new LowStockAlert($this->product));
        }

        // Send notification to admins
        $admins = \App\Models\User::where('role', 'admin')->get();

        Notification::send($admins, new LowStockNotification($this->product));

        \Log::info('Low stock alert sent', [
            'product_id' => $this->product->id,
            'product_name' => $this->product->name,
            'stock_quantity' => $this->product->stock_quantity,
        ]);
    }

    public function failed(\Throwable $exception): void
    {
        \Log::error('Failed to send low stock alert', [
            'product_id' => $this->product->id,
            'error' => $exception->getMessage(),
        ]);
    }
}
