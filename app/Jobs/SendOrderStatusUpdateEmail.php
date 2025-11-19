<?php

namespace App\Jobs;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use App\Mail\OrderStatusUpdate;

class SendOrderStatusUpdateEmail implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 60;

    public function __construct(
        public Order $order,
        public string $oldStatus,
        public string $newStatus
    ) {}

    public function handle(): void
    {
        Mail::to($this->order->customer->email)
            ->send(new OrderStatusUpdate($this->order, $this->oldStatus, $this->newStatus));
    }

    public function failed(\Throwable $exception): void
    {
        \Log::error('Failed to send order status update email', [
            'order_id' => $this->order->id,
            'error' => $exception->getMessage(),
        ]);
    }
}
