<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $customers = User::where('role', 'customer')->get();
        $products = Product::active()->get();

        foreach ($customers as $customer) {
            for ($i = 0; $i < rand(1, 3); $i++) {
                $subtotal = 0;
                $items = [];

                // Create 1-3 order items
                for ($j = 0; $j < rand(1, 3); $j++) {
                    $product = $products->random();
                    $quantity = rand(1, 3);
                    $unitPrice = $product->price;
                    $itemTotal = $unitPrice * $quantity;
                    $subtotal += $itemTotal;

                    $items[] = [
                        'product_id' => $product->id,
                        'product_name' => $product->name,
                        'product_sku' => $product->sku,
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'subtotal' => $itemTotal,
                        'tax_amount' => 0,
                        'discount_amount' => 0,
                        'total' => $itemTotal,
                    ];
                }

                $statuses = ['pending', 'processing', 'shipped', 'delivered'];
                $status = $statuses[array_rand($statuses)];

                $order = Order::create([
                    'customer_id' => $customer->id,
                    'status' => $status,
                    'subtotal' => $subtotal,
                    'tax_amount' => 0,
                    'shipping_cost' => 10.00,
                    'discount_amount' => 0,
                    'total_amount' => $subtotal + 10.00,
                    'shipping_name' => $customer->name,
                    'shipping_email' => $customer->email,
                    'shipping_phone' => $customer->phone,
                    'shipping_address' => $customer->address,
                    'shipping_city' => $customer->city,
                    'shipping_country' => $customer->country,
                    'shipping_postal_code' => $customer->postal_code,
                    'billing_name' => $customer->name,
                    'billing_email' => $customer->email,
                    'billing_phone' => $customer->phone,
                    'billing_address' => $customer->address,
                    'billing_city' => $customer->city,
                    'billing_country' => $customer->country,
                    'billing_postal_code' => $customer->postal_code,
                    'payment_method' => 'credit_card',
                    'payment_status' => $status === 'delivered' ? 'paid' : 'pending',
                    'shipped_at' => in_array($status, ['shipped', 'delivered']) ? now()->subDays(rand(1, 5)) : null,
                    'delivered_at' => $status === 'delivered' ? now()->subDays(rand(0, 3)) : null,
                ]);

                foreach ($items as $item) {
                    $order->items()->create($item);
                }
            }
        }

        $this->command->info('Orders created successfully!');
    }
}
