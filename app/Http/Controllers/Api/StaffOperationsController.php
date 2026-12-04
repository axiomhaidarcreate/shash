<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EventBooking;
use App\Models\GuestGreeting;
use App\Models\Kitchen;
use App\Models\Order;
use App\Models\Product;
use App\Models\Table;
use App\Models\Ticket;
use App\Models\TicketTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class StaffOperationsController extends Controller
{
    // ==================== ORDERS (ORDER STAFF & ADMIN) ====================

    public function ordersInit(Request $request)
    {
        $products = Product::with('category')
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'price' => $p->price,
                'category_name' => $p->category?->name ?? 'عام',
                'target_kitchen' => $p->category?->target_kitchen ?? 'shisha',
            ]);

        $tables = Table::with(['chairs' => fn($q) => $q->orderBy('sort_order')->orderBy('number')])
            ->orderBy('sort_order')
            ->orderBy('number')
            ->get();

        $recentOrders = Order::with(['table', 'chair'])
            ->whereDate('created_at', now()->toDateString())
            ->orderBy('id', 'desc')
            ->limit(30)
            ->get();

        return response()->json([
            'success' => true,
            'products' => $products,
            'tables' => $tables,
            'recent_orders' => $recentOrders,
        ]);
    }

    public function storeOrder(Request $request)
    {
        $request->validate([
            'table_id' => 'nullable|exists:tables,id',
            'chair_id' => 'nullable|exists:chairs,id',
            'guest_name' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.notes' => 'nullable|string',
        ]);

        $batchId = (string) Str::uuid();
        $created = [];

        foreach ($request->items as $item) {
            $product = Product::with('category')->find($item['product_id']);
            if (!$product) continue;

            $order = Order::create([
                'table_id' => $request->table_id ?: null,
                'chair_id' => $request->chair_id ?: null,
                'user_id' => $request->user()->id,
                'guest_name' => $request->guest_name ?: null,
                'shisha_type' => $product->name,
                'quantity' => $item['quantity'],
                'notes' => $item['notes'] ?? null,
                'status' => 'pending',
                'manager_approval_status' => 'approved',
                'batch_id' => $batchId,
                'target_kitchen' => $product->category?->target_kitchen ?? 'shisha',
                'source' => 'staff_app',
            ]);
            $created[] = $order;
        }

        return response()->json([
            'success' => true,
            'message' => 'تم إرسال الطلب بنجاح (' . count($created) . ' صنف)!',
            'count' => count($created),
        ]);
    }

    // ==================== KITCHENS ====================

    public function kitchenOrders(Request $request)
    {
        $user = $request->user();
        $kitchen = $request->query('kitchen');

        if (!$kitchen) {
            if ($user->hasRole('kitchen_staff')) $kitchen = 'shisha';
            elseif ($user->hasRole('barista_staff')) $kitchen = 'barista';
            elseif ($user->hasRole('restaurant_staff')) $kitchen = 'restaurant';
            elseif ($user->hasRole('dynamic_kitchen_staff') && $user->kitchen_slug) $kitchen = $user->kitchen_slug;
        }

        $q = Order::with(['table', 'chair', 'user'])
            ->whereIn('status', ['pending', 'prep', 'ready'])
            ->where(fn($sub) => $sub->whereNull('manager_approval_status')->orWhere('manager_approval_status', 'approved'))
            ->orderBy('is_rushed', 'desc')
            ->orderBy('created_at', 'asc');

        if ($kitchen && $kitchen !== 'all') {
            $q->where('target_kitchen', $kitchen);
        }

        return response()->json([
            'success' => true,
            'kitchen' => $kitchen ?: 'all',
            'kitchens_list' => Kitchen::where('is_active', true)->get(['id', 'name', 'slug']),
            'orders' => $q->get(),
        ]);
    }

    public function updateKitchenOrderStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:pending,prep,ready,delivered,cancelled',
        ]);

        $order = Order::findOrFail($id);
        $order->update(['status' => $request->status]);

        if (in_array($request->status, ['delivered', 'cancelled'])) {
            $order->releaseTableAndChairIfEmpty();
        }

        return response()->json([
            'success' => true,
            'message' => 'تم تحديث حالة الطلب بنجاح!',
            'order' => $order->fresh(),
        ]);
    }

    // ==================== DELIVERY ====================

    public function deliveryOrders(Request $request)
    {
        $user = $request->user();
        $q = Order::with(['table', 'chair', 'user'])
            ->where('status', 'ready')
            ->orderBy('updated_at', 'asc');

        if ($user->hasRole('delivery_staff') && is_array($user->assigned_kitchens) && count($user->assigned_kitchens) > 0) {
            $q->whereIn('target_kitchen', $user->assigned_kitchens);
        }

        return response()->json([
            'success' => true,
            'orders' => $q->get(),
        ]);
    }

    public function deliverOrder($id)
    {
        $order = Order::findOrFail($id);
        $order->update(['status' => 'delivered']);
        $order->releaseTableAndChairIfEmpty();

        return response()->json([
            'success' => true,
            'message' => 'تم تأكيد توصيل الطلب!',
        ]);
    }

    // ==================== RECEPTION ====================

    public function receptionData()
    {
        $templates = TicketTemplate::where('is_active', true)->get();
        $todayTickets = Ticket::whereDate('created_at', now()->toDateString())
            ->orderBy('id', 'desc')
            ->limit(30)
            ->get();

        $pendingBookings = EventBooking::with(['event'])
            ->where('status', 'pending')
            ->where(fn($q) => $q->whereNull('created_by')->orWhere('transferred_to_reception', true))
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'success' => true,
            'templates' => $templates,
            'tickets' => $todayTickets,
            'pending_bookings' => $pendingBookings,
        ]);
    }

    public function issueTicket(Request $request)
    {
        $request->validate([
            'guest_name' => 'nullable|string|max:255',
            'num_people' => 'required|integer|min:1',
            'validity_hours' => 'nullable|integer|min:1',
            'ticket_template_id' => 'nullable|exists:ticket_templates,id',
        ]);

        $ticket = Ticket::create([
            'user_id' => $request->user()->id,
            'guest_name' => $request->guest_name ?: 'ضيف',
            'num_people' => $request->num_people,
            'validity_hours' => $request->validity_hours ?? 12,
            'barcode' => 'TK-' . strtoupper(Str::random(8)),
            'status' => 'active',
            'ticket_template_id' => $request->ticket_template_id ?: null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم إصدار التذكرة بنجاح!',
            'ticket' => $ticket,
        ]);
    }

    public function bookingDecision(Request $request, $id)
    {
        $request->validate([
            'decision' => 'required|in:approved,rejected',
        ]);

        $booking = EventBooking::findOrFail($id);
        $booking->update(['status' => $request->decision]);

        return response()->json([
            'success' => true,
            'message' => $request->decision === 'approved' ? 'تمت الموافقة على الحجز!' : 'تم رفض الحجز.',
        ]);
    }

    // ==================== GREETINGS ====================

    public function greetingsData()
    {
        $greetings = GuestGreeting::with(['table', 'product', 'staff'])
            ->where('is_daily_closed', false)
            ->orderBy('id', 'desc')
            ->limit(50)
            ->get();

        $tables = Table::orderBy('sort_order')->orderBy('number')->get(['id', 'number', 'section']);
        $products = Product::where('is_active', true)->orderBy('name')->get(['id', 'name', 'price']);

        return response()->json([
            'success' => true,
            'greetings' => $greetings,
            'tables' => $tables,
            'products' => $products,
        ]);
    }

    public function storeGreeting(Request $request)
    {
        $request->validate([
            'guest_name' => 'required|string|max:255',
            'table_id' => 'nullable|exists:tables,id',
            'product_id' => 'nullable|exists:products,id',
            'total_greetings' => 'required|integer|min:1',
            'price' => 'nullable|numeric|min:0',
        ]);

        $qty = (int) $request->total_greetings;
        $price = (float) ($request->price ?? 0);

        $greeting = GuestGreeting::create([
            'staff_id' => $request->user()->id,
            'guest_name' => $request->guest_name,
            'table_id' => $request->table_id ?: null,
            'product_id' => $request->product_id ?: null,
            'total_greetings' => $qty,
            'price' => $price,
            'total_amount' => $qty * $price,
            'is_closed' => false,
            'is_daily_closed' => false,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل التحية بنجاح!',
            'greeting' => $greeting,
        ]);
    }

    public function closeGreeting($id)
    {
        $greeting = GuestGreeting::findOrFail($id);
        $greeting->update([
            'is_closed' => true,
            'closed_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم إغلاق التحية بنجاح!',
        ]);
    }
}
