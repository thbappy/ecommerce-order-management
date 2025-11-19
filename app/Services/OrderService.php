<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Jobs\SendOrderConfirmationEmail;
use App\Jobs\SendOrderStatusUpdateEmail;
use App\Jobs\GenerateInvoicePdf;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;

class OrderService
{
    /**
     * Create a new order
     */
    public function createOrder(array $data, User $customer): Order
    {
        DB::beginTransaction();

        try {
            // Validate stock availability
            $this->validateStock($data['items']);

            // Calculate order totals
            $totals = $this->calculateOrderTotals($data['items']);

            // Set billing info to shipping if not provided
            if (!isset($data['billing_name'])) {
                $data['billing_name'] = $data['shipping_name'];
                $data['billing_email'] = $data['shipping_email'];
                $data['billing_phone'] = $data['shipping_phone'];
                $data['billing_address'] = $data['shipping_address'];
                $data['billing_city'] = $data['shipping_city'];
                $data['billing_state'] = $data['shipping_state'] ?? null;
                $data['billing_country'] = $data['shipping_country'];
                $data['billing_postal_code'] = $data['shipping_postal_code'];
            }

            // Create order
            $order = Order::create([
                'customer_id' => $customer->id,
                'subtotal' => $totals['subtotal'],
                'tax_amount' => $totals['tax_amount'],
                'shipping_cost' => $data['shipping_cost'] ?? 0,
                'discount_amount' => $data['discount_amount'] ?? 0,
                'total_amount' => $totals['total'],
                'shipping_name' => $data['shipping_name'],
                'shipping_email' => $data['shipping_email'],
                'shipping_phone' => $data['shipping_phone'],
                'shipping_address' => $data['shipping_address'],
                'shipping_city' => $data['shipping_city'],
                'shipping_state' => $data['shipping_state'] ?? null,
                'shipping_country' => $data['shipping_country'],
                'shipping_postal_code' => $data['shipping_postal_code'],
                'billing_name' => $data['billing_name'],
                'billing_email' => $data['billing_email'],
                'billing_phone' => $data['billing_phone'],
                'billing_address' => $data['billing_address'],
                'billing_city' => $data['billing_city'],
                'billing_state' => $data['billing_state'] ?? null,
                'billing_country' => $data['billing_country'],
                'billing_postal_code' => $data['billing_postal_code'],
                'payment_method' => $data['payment_method'] ?? 'pending',
                'notes' => $data['notes'] ?? null,
                'coupon_code' => $data['coupon_code'] ?? null,
                'status' => 'pending',
            ]);

            // Create order items and decrease stock
            foreach ($data['items'] as $item) {
                $product = Product::findOrFail($item['product_id']);
                $variant = isset($item['variant_id'])
                    ? ProductVariant::findOrFail($item['variant_id'])
                    : null;

                // Get price
                $unitPrice = $variant ? $variant->price : $product->price;

                // Create order item
                $order->items()->create([
                    'product_id' => $product->id,
                    'variant_id' => $variant?->id,
                    'product_name' => $product->name,
                    'product_sku' => $variant?->sku ?? $product->sku,
                    'variant_name' => $variant?->name,
                    'variant_attributes' => $variant?->attributes,
                    'quantity' => $item['quantity'],
                    'unit_price' => $unitPrice,
                    'subtotal' => $unitPrice * $item['quantity'],
                    'tax_amount' => 0, // Calculate based on tax rules
                    'discount_amount' => 0,
                    'total' => $unitPrice * $item['quantity'],
                ]);

                // Decrease stock
                if ($variant) {
                    $variant->decreaseStock($item['quantity'], $order->id);
                } else {
                    $product->decreaseStock($item['quantity'], $order->id);
                }

                // Increment sales count
                $product->incrementSales($item['quantity']);
            }

            DB::commit();

            // Dispatch jobs
            SendOrderConfirmationEmail::dispatch($order);
            GenerateInvoicePdf::dispatch($order);

            return $order;
        } catch (\Exception $e) {
            DB::rollBack();
            throw new \Exception('Order creation failed: ' . $e->getMessage());
        }
    }

    /**
     * Update order status
     */
    public function updateOrderStatus(Order $order, string $status, array $additionalData = []): Order
    {
        DB::beginTransaction();

        try {
            $oldStatus = $order->status;

            // Update status
            $order->updateStatus($status);

            // Update additional fields
            if (isset($additionalData['tracking_number'])) {
                $order->update(['tracking_number' => $additionalData['tracking_number']]);
            }

            if (isset($additionalData['carrier'])) {
                $order->update(['carrier' => $additionalData['carrier']]);
            }

            if (isset($additionalData['admin_notes'])) {
                $order->update(['admin_notes' => $additionalData['admin_notes']]);
            }

            DB::commit();

            // Send status update email
            SendOrderStatusUpdateEmail::dispatch($order, $oldStatus, $status);

            return $order;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Cancel order and restore inventory
     */
    public function cancelOrder(Order $order, ?string $reason = null): Order
    {
        if (!$order->canBeCancelled()) {
            throw new \Exception('This order cannot be cancelled');
        }

        DB::beginTransaction();

        try {
            // Restore inventory
            foreach ($order->items as $item) {
                if ($item->variant_id) {
                    $item->variant->increaseStock($item->quantity, 'return');
                } else {
                    $item->product->increaseStock($item->quantity, 'return');
                }
            }

            // Update order status
            $order->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'admin_notes' => $reason,
            ]);

            DB::commit();

            // Send cancellation email
            SendOrderStatusUpdateEmail::dispatch($order, $order->status, 'cancelled');

            return $order;
        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Generate invoice PDF
     */
    public function generateInvoicePdf(Order $order)
    {
        $pdf = Pdf::loadView('invoices.order', [
            'order' => $order->load(['customer', 'items.product']),
        ]);

        $filename = "invoice-{$order->order_number}.pdf";
        $path = "invoices/{$filename}";

        // Store PDF
        \Storage::put($path, $pdf->output());

        // Update order with invoice path
        $order->update(['invoice_path' => $path]);

        return $pdf->download($filename);
    }

    /**
     * Validate stock availability
     */
    protected function validateStock(array $items): void
    {
        foreach ($items as $item) {
            if (isset($item['variant_id'])) {
                $variant = ProductVariant::findOrFail($item['variant_id']);

                if (!$variant->inStock() || $variant->stock_quantity < $item['quantity']) {
                    throw new \Exception(
                        "Insufficient stock for {$variant->name}. Available: {$variant->stock_quantity}"
                    );
                }
            } else {
                $product = Product::findOrFail($item['product_id']);

                if (!$product->track_inventory) {
                    continue;
                }

                if (!$product->inStock() || $product->stock_quantity < $item['quantity']) {
                    throw new \Exception(
                        "Insufficient stock for {$product->name}. Available: {$product->stock_quantity}"
                    );
                }
            }
        }
    }

    /**
     * Calculate order totals
     */
    protected function calculateOrderTotals(array $items): array
    {
        $subtotal = 0;
        $taxAmount = 0;

        foreach ($items as $item) {
            $product = Product::findOrFail($item['product_id']);
            $variant = isset($item['variant_id'])
                ? ProductVariant::findOrFail($item['variant_id'])
                : null;

            $price = $variant ? $variant->price : $product->price;
            $itemTotal = $price * $item['quantity'];

            $subtotal += $itemTotal;

            // Calculate tax (implement your tax calculation logic)
            // $taxAmount += $itemTotal * 0.1; // Example: 10% tax
        }

        $total = $subtotal + $taxAmount;

        return [
            'subtotal' => $subtotal,
            'tax_amount' => $taxAmount,
            'total' => $total,
        ];
    }

    /**
     * Get order statistics
     */
    public function getOrderStatistics(array $filters = []): array
    {
        $query = Order::query();

        if (isset($filters['start_date'])) {
            $query->where('created_at', '>=', $filters['start_date']);
        }

        if (isset($filters['end_date'])) {
            $query->where('created_at', '<=', $filters['end_date']);
        }

        return [
            'total_orders' => $query->count(),
            'total_revenue' => $query->sum('total_amount'),
            'average_order_value' => $query->avg('total_amount'),
            'pending_orders' => (clone $query)->where('status', 'pending')->count(),
            'processing_orders' => (clone $query)->where('status', 'processing')->count(),
            'shipped_orders' => (clone $query)->where('status', 'shipped')->count(),
            'delivered_orders' => (clone $query)->where('status', 'delivered')->count(),
            'cancelled_orders' => (clone $query)->where('status', 'cancelled')->count(),
        ];
    }
}
