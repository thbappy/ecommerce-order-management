<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\OrderController;

/*
|--------------------------------------------------------------------------
| API Routes - Version 1
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // Public routes
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);

    // Health check
    Route::get('health', function () {
        return response()->json([
            'status' => 'ok',
            'timestamp' => now()->toISOString(),
            'version' => config('app.version', '1.0.0'),
        ]);
    });

    // Protected routes (require authentication)
    Route::middleware('auth:api')->group(function () {

        // Authentication
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('refresh', [AuthController::class, 'refresh']);
        Route::get('me', [AuthController::class, 'me']);

        // Products
        Route::apiResource('products', ProductController::class);
        Route::post('products/{id}/stock', [ProductController::class, 'updateStock']);
        Route::post('products/import', [ProductController::class, 'import'])
            ->middleware('role:admin,vendor');

        // Orders
        Route::get('orders', [OrderController::class, 'index']);
        Route::post('orders', [OrderController::class, 'store'])
            ->middleware('role:customer');
        Route::get('orders/{id}', [OrderController::class, 'show']);
        Route::patch('orders/{id}/status', [OrderController::class, 'updateStatus'])
            ->middleware('role:admin');
        Route::post('orders/{id}/cancel', [OrderController::class, 'cancel']);
        Route::get('orders/{id}/invoice', [OrderController::class, 'downloadInvoice']);

        // Admin only routes
        Route::middleware('role:admin')->prefix('admin')->group(function () {

            // User management
            Route::get('users', function (Request $request) {
                $users = \App\Models\User::query()
                    ->when($request->role, fn($q) => $q->where('role', $request->role))
                    ->paginate(15);

                return response()->json(['success' => true, 'data' => $users]);
            });

            Route::get('users/{id}', function ($id) {
                $user = \App\Models\User::with(['products', 'orders'])->findOrFail($id);
                return response()->json(['success' => true, 'data' => $user]);
            });

            Route::patch('users/{id}/status', function (Request $request, $id) {
                $user = \App\Models\User::findOrFail($id);
                $user->update(['is_active' => $request->boolean('is_active')]);

                return response()->json([
                    'success' => true,
                    'message' => 'User status updated',
                    'data' => $user,
                ]);
            });

            // Statistics
            Route::get('statistics/dashboard', function () {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'total_users' => \App\Models\User::count(),
                        'total_customers' => \App\Models\User::role('customer')->count(),
                        'total_vendors' => \App\Models\User::role('vendor')->count(),
                        'total_products' => \App\Models\Product::count(),
                        'active_products' => \App\Models\Product::active()->count(),
                        'low_stock_products' => \App\Models\Product::lowStock()->count(),
                        'total_orders' => \App\Models\Order::count(),
                        'pending_orders' => \App\Models\Order::pending()->count(),
                        'processing_orders' => \App\Models\Order::processing()->count(),
                        'total_revenue' => \App\Models\Order::delivered()->sum('total_amount'),
                        'today_orders' => \App\Models\Order::whereDate('created_at', today())->count(),
                        'today_revenue' => \App\Models\Order::whereDate('created_at', today())->sum('total_amount'),
                    ],
                ]);
            });

            Route::get('statistics/orders', function (Request $request) {
                $service = app(\App\Services\OrderService::class);

                $stats = $service->getOrderStatistics([
                    'start_date' => $request->start_date,
                    'end_date' => $request->end_date,
                ]);

                return response()->json(['success' => true, 'data' => $stats]);
            });

            Route::get('statistics/products/{id}', function ($id) {
                $product = \App\Models\Product::findOrFail($id);
                $service = app(\App\Services\ProductService::class);

                $analytics = $service->getProductAnalytics($product);

                return response()->json(['success' => true, 'data' => $analytics]);
            });
        });

        // Vendor routes
        Route::middleware('role:vendor')->prefix('vendor')->group(function () {

            Route::get('dashboard', function () {
                $vendor = auth()->user();

                return response()->json([
                    'success' => true,
                    'data' => [
                        'total_products' => $vendor->products()->count(),
                        'active_products' => $vendor->products()->active()->count(),
                        'low_stock_products' => $vendor->products()->lowStock()->count(),
                        'total_sales' => $vendor->products()->sum('sales_count'),
                        'total_revenue' => \App\Models\OrderItem::whereHas('product', function ($q) use ($vendor) {
                            $q->where('vendor_id', $vendor->id);
                        })->sum('total'),
                    ],
                ]);
            });

            Route::get('products', function () {
                $products = auth()->user()->products()
                    ->withCount('orderItems')
                    ->latest()
                    ->paginate(15);

                return response()->json(['success' => true, 'data' => $products]);
            });

            Route::get('orders', function () {
                $orders = \App\Models\Order::whereHas('items.product', function ($q) {
                    $q->where('vendor_id', auth()->id());
                })
                ->with(['customer', 'items.product'])
                ->latest()
                ->paginate(15);

                return response()->json(['success' => true, 'data' => $orders]);
            });
        });

        // Customer routes
        Route::middleware('role:customer')->prefix('customer')->group(function () {

            Route::get('orders', function () {
                $orders = auth()->user()->orders()
                    ->with(['items.product'])
                    ->latest()
                    ->paginate(15);

                return response()->json(['success' => true, 'data' => $orders]);
            });

            Route::get('dashboard', function () {
                $customer = auth()->user();

                return response()->json([
                    'success' => true,
                    'data' => [
                        'total_orders' => $customer->orders()->count(),
                        'pending_orders' => $customer->orders()->pending()->count(),
                        'delivered_orders' => $customer->orders()->delivered()->count(),
                        'total_spent' => $customer->orders()->delivered()->sum('total_amount'),
                        'recent_orders' => $customer->orders()->latest()->limit(5)->get(),
                    ],
                ]);
            });
        });
    });
});

/*
|--------------------------------------------------------------------------
| Fallback Route
|--------------------------------------------------------------------------
*/
Route::fallback(function () {
    return response()->json([
        'success' => false,
        'message' => 'Endpoint not found',
    ], 404);
});
