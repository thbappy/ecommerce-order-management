<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $vendors = User::where('role', 'vendor')->get();

        $categories = ['Electronics', 'Clothing', 'Books', 'Home & Garden', 'Sports'];

        foreach ($vendors as $vendor) {
            for ($i = 1; $i <= 10; $i++) {
                $product = Product::create([
                    'vendor_id' => $vendor->id,
                    'name' => "Product {$i} by {$vendor->name}",
                    'sku' => strtoupper(uniqid('SKU-')),
                    'description' => "This is a detailed description for product {$i}. It includes all the features and benefits.",
                    'short_description' => "Short description for product {$i}",
                    'price' => rand(1000, 50000) / 100,
                    'cost_price' => rand(500, 25000) / 100,
                    'compare_price' => rand(2000, 60000) / 100,
                    'stock_quantity' => rand(0, 100),
                    'low_stock_threshold' => 10,
                    'track_inventory' => true,
                    'barcode' => rand(1000000000000, 9999999999999),
                    'weight' => rand(100, 5000) / 100,
                    'weight_unit' => 'kg',
                    'category' => $categories[array_rand($categories)],
                    'tags' => ['new', 'featured', 'bestseller'],
                    'is_active' => true,
                    'is_featured' => rand(0, 1) == 1,
                    'published_at' => now(),
                ]);

                // Create variants for some products
                if ($i % 3 == 0) {
                    $colors = ['Red', 'Blue', 'Green', 'Black', 'White'];
                    $sizes = ['S', 'M', 'L', 'XL'];

                    foreach (['Red', 'Blue'] as $color) {
                        foreach (['M', 'L'] as $size) {
                            ProductVariant::create([
                                'product_id' => $product->id,
                                'sku' => $product->sku . "-{$color}-{$size}",
                                'name' => "{$color} - {$size}",
                                'attributes' => ['color' => $color, 'size' => $size],
                                'price' => $product->price + rand(0, 1000) / 100,
                                'stock_quantity' => rand(0, 50),
                                'is_active' => true,
                            ]);
                        }
                    }
                }
            }
        }

        $this->command->info('Products and variants created successfully!');
    }
}
