<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\SubscriptionController;
use App\Http\Controllers\Api\LoyaltyController;
use App\Http\Controllers\Api\MessageController;
use App\Http\Controllers\Api\NotificationController;

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/firebase-login', [AuthController::class, 'firebaseLogin']);
Route::post('/firebase-register', [AuthController::class, 'firebaseRegister']);

Route::get('/image/{path}', function ($path) {
    $filePath = storage_path('app/public/' . $path);
    if (!file_exists($filePath)) {
        abort(404);
    }
    return response()->file($filePath, [
        'Access-Control-Allow-Origin' => '*'
    ]);
})->where('path', '.*');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/profile', [AuthController::class, 'profile']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/update-fcm-token', [AuthController::class, 'updateFcmToken']);

    // Events
    Route::get('/events', [EventController::class, 'index']);
    Route::get('/events/{id}/tables', [EventController::class, 'tables']);
    Route::post('/events/{id}/book', [EventController::class, 'book']);

    // Orders
    Route::get('/categories', [OrderController::class, 'categories']);
    Route::get('/products', [OrderController::class, 'products']);
    Route::post('/orders', [OrderController::class, 'store']);
    Route::get('/orders', [OrderController::class, 'myOrders']);

    // Tickets
    Route::get('/tickets/check', [OrderController::class, 'checkTicket']);

    // Subscriptions
    Route::get('/subscriptions', [SubscriptionController::class, 'index']);
    Route::post('/subscriptions/{id}/subscribe', [SubscriptionController::class, 'subscribe']);

    // Loyalty & Messages & Notifications
    Route::get('/loyalty', [LoyaltyController::class, 'index']);
    Route::get('/loyalty/details', [LoyaltyController::class, 'details']);
    Route::get('/loyalty/offers', [LoyaltyController::class, 'offers']);
    Route::post('/loyalty/offers/{id}/subscribe', [LoyaltyController::class, 'subscribe']);
    Route::get('/messages', [MessageController::class, 'index']);
    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
});

// ==================== STAFF & ADMIN MOBILE APP API ====================
Route::prefix('staff')->group(function () {
    Route::post('/login', [\App\Http\Controllers\Api\StaffAuthController::class, 'login']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/profile', [\App\Http\Controllers\Api\StaffAuthController::class, 'profile']);
        Route::post('/logout', [\App\Http\Controllers\Api\StaffAuthController::class, 'logout']);

        Route::middleware('role:admin|tables_customers_staff|reception_staff')->group(function () {
            Route::get('/dashboard/stats', [\App\Http\Controllers\Api\StaffTablesController::class, 'dashboardStats']);
            Route::get('/tables', [\App\Http\Controllers\Api\StaffTablesController::class, 'tables']);
            Route::get('/customers/search', [\App\Http\Controllers\Api\StaffTablesController::class, 'searchCustomer']);
            Route::post('/bookings', [\App\Http\Controllers\Api\StaffTablesController::class, 'book']);
            Route::post('/bookings/{id}/transfer', [\App\Http\Controllers\Api\StaffTablesController::class, 'transferToReception']);
            Route::delete('/bookings/{id}', [\App\Http\Controllers\Api\StaffTablesController::class, 'cancelBooking']);

            Route::get('/customers', [\App\Http\Controllers\Api\StaffTablesController::class, 'customers']);
            Route::post('/customers', [\App\Http\Controllers\Api\StaffTablesController::class, 'storeCustomer']);
            Route::post('/ads/publish', [\App\Http\Controllers\Api\StaffTablesController::class, 'publishAd']);
            Route::post('/reminders/send', [\App\Http\Controllers\Api\StaffTablesController::class, 'sendReminder']);
            Route::get('/reports', [\App\Http\Controllers\Api\StaffTablesController::class, 'reports']);
        });

        // Phase 2: Orders, Kitchens, Delivery, Reception, Greetings
        Route::middleware('role:admin|order_staff')->group(function () {
            Route::get('/orders/init', [\App\Http\Controllers\Api\StaffOperationsController::class, 'ordersInit']);
            Route::post('/orders', [\App\Http\Controllers\Api\StaffOperationsController::class, 'storeOrder']);
        });

        Route::middleware('role:admin|kitchen_staff|barista_staff|restaurant_staff|dynamic_kitchen_staff')->group(function () {
            Route::get('/kitchen/orders', [\App\Http\Controllers\Api\StaffOperationsController::class, 'kitchenOrders']);
            Route::post('/kitchen/orders/{id}/status', [\App\Http\Controllers\Api\StaffOperationsController::class, 'updateKitchenOrderStatus']);
        });

        Route::middleware('role:admin|delivery_staff')->group(function () {
            Route::get('/delivery/orders', [\App\Http\Controllers\Api\StaffOperationsController::class, 'deliveryOrders']);
            Route::post('/delivery/orders/{id}/deliver', [\App\Http\Controllers\Api\StaffOperationsController::class, 'deliverOrder']);
        });

        Route::middleware('role:admin|reception_staff')->group(function () {
            Route::get('/reception/data', [\App\Http\Controllers\Api\StaffOperationsController::class, 'receptionData']);
            Route::post('/reception/tickets', [\App\Http\Controllers\Api\StaffOperationsController::class, 'issueTicket']);
            Route::post('/reception/bookings/{id}/decision', [\App\Http\Controllers\Api\StaffOperationsController::class, 'bookingDecision']);
        });

        Route::middleware('role:admin|greeting_staff')->group(function () {
            Route::get('/greetings', [\App\Http\Controllers\Api\StaffOperationsController::class, 'greetingsData']);
            Route::post('/greetings', [\App\Http\Controllers\Api\StaffOperationsController::class, 'storeGreeting']);
            Route::post('/greetings/{id}/close', [\App\Http\Controllers\Api\StaffOperationsController::class, 'closeGreeting']);
        });

        // Phase 3: Daily Purchases, Inventory, Events
        Route::middleware('role:admin|daily_purchases_staff')->group(function () {
            Route::get('/purchases/daily', [\App\Http\Controllers\Api\StaffPhase3Controller::class, 'dailyPurchases']);
            Route::post('/purchases/daily', [\App\Http\Controllers\Api\StaffPhase3Controller::class, 'storeDailyPurchase']);
            Route::post('/purchases/daily/{id}/complete', [\App\Http\Controllers\Api\StaffPhase3Controller::class, 'completeDailyPurchase']);
        });

        Route::middleware('role:admin|inventory_staff')->group(function () {
            Route::get('/inventory', [\App\Http\Controllers\Api\StaffPhase3Controller::class, 'inventoryData']);
            Route::post('/inventory', [\App\Http\Controllers\Api\StaffPhase3Controller::class, 'storeInventory']);
        });

        Route::middleware('role:admin')->group(function () {
            Route::get('/events', [\App\Http\Controllers\Api\StaffPhase3Controller::class, 'eventsData']);
            Route::post('/events/{id}/toggle-end', [\App\Http\Controllers\Api\StaffPhase3Controller::class, 'toggleEventEnd']);
        });
    });
});

