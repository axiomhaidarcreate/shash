<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DailyPurchaseRequest;
use App\Models\Event;
use App\Models\PhysicalInventory;
use App\Models\Product;
use Illuminate\Http\Request;

class StaffPhase3Controller extends Controller
{
    // ==================== DAILY PURCHASES ====================

    public function dailyPurchases(Request $request)
    {
        $status = $request->query('status');
        $q = DailyPurchaseRequest::orderBy('sort_order')->orderBy('id', 'desc');
        if ($status) {
            $q->where('status', $status);
        }

        return response()->json([
            'success' => true,
            'requests' => $q->limit(80)->get(),
        ]);
    }

    public function storeDailyPurchase(Request $request)
    {
        $request->validate([
            'item_name' => 'required|string|max:255',
            'quantity' => 'required|integer|min:1',
            'kitchen_source' => 'required|string',
            'importance' => 'nullable|string',
            'needed_date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $maxSort = DailyPurchaseRequest::max('sort_order') ?? 0;

        $req = DailyPurchaseRequest::create([
            'sort_order' => $maxSort + 1,
            'item_name' => $request->item_name,
            'quantity' => $request->quantity,
            'weight_or_ml' => $request->weight_or_ml ?: null,
            'kitchen_source' => $request->kitchen_source,
            'importance' => $request->importance ?: 'عادي',
            'needed_date' => $request->needed_date ?: now()->toDateString(),
            'status' => 'معلق',
            'notes' => $request->notes ?: null,
            'requested_by' => $request->user()->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم إضافة طلب الشراء بنجاح!',
            'request' => $req,
        ]);
    }

    public function completeDailyPurchase(Request $request, $id)
    {
        $req = DailyPurchaseRequest::findOrFail($id);
        $req->update([
            'status' => 'تم الشراء',
            'price' => is_numeric($request->price) ? (float)$request->price : $req->price,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم تأكيد شراء الصنف بنجاح!',
        ]);
    }

    // ==================== INVENTORY ====================

    public function inventoryData()
    {
        $inventories = PhysicalInventory::with('user')
            ->orderBy('id', 'desc')
            ->limit(30)
            ->get();

        $products = Product::where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'unit', 'price', 'target_kitchen', 'category']);

        return response()->json([
            'success' => true,
            'inventories' => $inventories,
            'products' => $products,
        ]);
    }

    public function storeInventory(Request $request)
    {
        $request->validate([
            'date' => 'nullable|date',
            'notes' => 'nullable|string',
        ]);

        $inv = PhysicalInventory::create([
            'user_id' => $request->user()->id,
            'date' => $request->date ?: now()->toDateString(),
            'notes' => $request->notes ?: 'جرد من تطبيق الموظفين',
            'status' => 'completed',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم تسجيل الجرد بنجاح!',
            'inventory' => $inv,
        ]);
    }

    // ==================== EVENTS ====================

    public function eventsData()
    {
        $events = Event::withCount('bookings')
            ->with(['artistBookings.artist', 'artistBookings.musician'])
            ->orderBy('event_date', 'desc')
            ->limit(40)
            ->get();

        return response()->json([
            'success' => true,
            'events' => $events,
        ]);
    }

    public function toggleEventEnd($id)
    {
        $event = Event::findOrFail($id);
        $event->update(['is_ended' => !$event->is_ended]);

        return response()->json([
            'success' => true,
            'message' => $event->is_ended ? 'تم إنهاء الحفلة.' : 'تم إعادة فتح الحفلة.',
        ]);
    }
}
