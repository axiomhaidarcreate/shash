<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Chair;
use App\Models\Customer;
use App\Models\CustomerNotification;
use App\Models\DailyPurchaseRequest;
use App\Models\Event;
use App\Models\EventBooking;
use App\Models\Order;
use App\Models\ScheduledMessage;
use App\Models\SubscriptionPackage;
use App\Models\Table;
use App\Services\FirebasePushService;
use App\Services\MessagingService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class StaffTablesController extends Controller
{
    public function dashboardStats(Request $request)
    {
        $today = now()->toDateString();

        $totalTables = Table::count();
        $totalChairs = Chair::count();
        $todayBookings = EventBooking::where('status', '!=', 'rejected')
            ->where(function ($q) use ($today) {
                $q->whereDate('booking_date', $today)
                  ->orWhereHas('event', fn($eq) => $eq->whereDate('event_date', $today));
            })->count();

        $pendingTransfer = EventBooking::where('transferred_to_reception', true)
            ->where('status', 'pending')
            ->count();

        $totalCustomers = Customer::count();
        $activeSubscriptions = Customer::whereNotNull('subscription_package_id')
            ->where('subscription_end_date', '>=', $today)
            ->count();

        $todayOrders = Order::whereDate('created_at', $today)->count();
        $pendingPurchases = DailyPurchaseRequest::where('status', 'معلق')->count();

        return response()->json([
            'success' => true,
            'stats' => [
                'total_tables' => $totalTables,
                'total_chairs' => $totalChairs,
                'today_bookings' => $todayBookings,
                'pending_reception' => $pendingTransfer,
                'total_customers' => $totalCustomers,
                'active_subscriptions' => $activeSubscriptions,
                'today_orders' => $todayOrders,
                'pending_purchases' => $pendingPurchases,
            ],
        ]);
    }

    public function tables(Request $request)
    {
        $date = $request->query('date');
        $eventId = $request->query('event_id');
        $statusFilter = $request->query('status');
        $search = trim((string)$request->query('search', ''));

        $bookingsQuery = EventBooking::with(['event', 'customer'])
            ->where('status', '!=', 'rejected');

        if ($date) {
            $bookingsQuery->where(function ($q) use ($date) {
                $q->whereDate('booking_date', $date)
                  ->orWhereHas('event', fn($eq) => $eq->whereDate('event_date', $date));
            });
        }

        if ($eventId === 'none') {
            $bookingsQuery->whereNull('event_id');
        } elseif ($eventId) {
            $bookingsQuery->where('event_id', $eventId);
        }

        $bookingsByChair = $bookingsQuery->get()->keyBy('chair_id');

        $tables = Table::with(['chairs' => fn($q) => $q->orderBy('sort_order')->orderBy('number')])
            ->orderBy('sort_order')
            ->orderBy('number')
            ->get();

        $mapped = $tables->map(function ($table) use ($bookingsByChair) {
            $chairs = $table->chairs->map(function ($chair) use ($bookingsByChair) {
                $b = $bookingsByChair->get($chair->id);
                return [
                    'id' => $chair->id,
                    'number' => $chair->number,
                    'is_booked' => $b !== null,
                    'booking' => $b ? [
                        'id' => $b->id,
                        'customer_id' => $b->customer_id,
                        'customer_name' => $b->customer_name,
                        'customer_phone' => $b->customer_phone,
                        'gender' => $b->gender,
                        'event_id' => $b->event_id,
                        'event_title' => $b->event?->title,
                        'booking_date' => $b->booking_date ?? $b->event?->event_date,
                        'status' => $b->status,
                        'transferred_to_reception' => (bool)$b->transferred_to_reception,
                        'admin_notes' => $b->admin_notes,
                    ] : null,
                ];
            })->values();

            $bookedCount = $chairs->where('is_booked', true)->count();
            $totalCount = $chairs->count();

            return [
                'id' => $table->id,
                'number' => $table->number,
                'section' => $table->section,
                'capacity' => $totalCount,
                'booked_count' => $bookedCount,
                'chairs' => $chairs,
            ];
        })->filter(function ($t) use ($statusFilter, $search) {
            $bookedChairs = collect($t['chairs'])->where('is_booked', true);
            if ($statusFilter === 'available' && $t['booked_count'] > 0) return false;
            if ($statusFilter === 'partial' && ($t['booked_count'] === 0 || $t['booked_count'] >= $t['capacity'])) return false;
            if ($statusFilter === 'full' && ($t['capacity'] === 0 || $t['booked_count'] < $t['capacity'])) return false;
            if ($statusFilter === 'not_transferred' && $bookedChairs->filter(fn($c) => !$c['booking']['transferred_to_reception'])->isEmpty()) return false;
            if ($statusFilter === 'transferred' && $bookedChairs->filter(fn($c) => $c['booking']['transferred_to_reception'] && $c['booking']['status'] === 'pending')->isEmpty()) return false;
            if ($statusFilter === 'approved' && $bookedChairs->filter(fn($c) => $c['booking']['status'] === 'approved')->isEmpty()) return false;

            if ($search !== '') {
                $s = mb_strtolower($search);
                $matchTable = str_contains(mb_strtolower((string)$t['number']), $s) || str_contains(mb_strtolower((string)$t['section']), $s);
                $matchChair = $bookedChairs->contains(function ($c) use ($s) {
                    $b = $c['booking'];
                    return str_contains(mb_strtolower((string)$b['customer_name']), $s)
                        || str_contains(mb_strtolower((string)$b['customer_phone']), $s);
                });
                if (!$matchTable && !$matchChair) return false;
            }
            return true;
        })->values();

        return response()->json([
            'success' => true,
            'tables' => $mapped,
            'events' => Event::where('is_active', true)->orderBy('event_date', 'desc')->get(['id', 'title', 'event_date']),
        ]);
    }

    public function searchCustomer(Request $request)
    {
        $q = trim((string)$request->query('q', ''));
        if (strlen($q) < 2) {
            return response()->json(['success' => true, 'customers' => []]);
        }

        $customers = Customer::where('phone', 'like', "%{$q}%")
            ->orWhere('name', 'like', "%{$q}%")
            ->limit(10)
            ->get(['id', 'name', 'phone', 'gender', 'nationality', 'subscription_number', 'total_points']);

        return response()->json([
            'success' => true,
            'customers' => $customers,
        ]);
    }

    public function book(Request $request)
    {
        $request->validate([
            'table_id' => 'required|exists:tables,id',
            'chair_ids' => 'required|array|min:1',
            'chair_ids.*' => 'exists:chairs,id',
            'customer_name' => 'required|string|max:255',
            'customer_phone' => 'required|string|max:50',
            'event_id' => 'nullable|exists:events,id',
            'booking_date' => 'nullable|date',
            'gender' => 'nullable|string',
            'notes' => 'nullable|string',
            'save_as_new_customer' => 'nullable|boolean',
            'transfer_now' => 'nullable|boolean',
        ]);

        $customer = Customer::where('phone', trim($request->customer_phone))->first();
        if (!$customer && $request->boolean('save_as_new_customer', true)) {
            do {
                $subNum = 'CUST-' . mt_rand(10000, 99999);
            } while (Customer::where('subscription_number', $subNum)->exists());

            $customer = Customer::create([
                'name' => trim($request->customer_name),
                'phone' => trim($request->customer_phone),
                'gender' => $request->gender ?: 'ذكر',
                'nationality' => 'سعودي',
                'subscription_number' => $subNum,
                'password' => Hash::make('123456'),
            ]);
        }

        $table = Table::findOrFail($request->table_id);
        $transferNow = $request->boolean('transfer_now', false);
        $effectiveDate = $request->booking_date ?: ($request->event_id ? Event::find($request->event_id)?->event_date : now()->toDateString());

        $created = [];
        foreach ($request->chair_ids as $chairId) {
            $chair = Chair::find($chairId);
            if (!$chair) continue;

            $booking = EventBooking::create([
                'event_id' => $request->event_id ?: null,
                'booking_date' => $effectiveDate,
                'customer_id' => $customer?->id,
                'customer_name' => trim($request->customer_name),
                'customer_phone' => trim($request->customer_phone),
                'gender' => $request->gender ?: 'ذكر',
                'table_id' => $table->id,
                'table_number' => $table->number,
                'chair_id' => $chair->id,
                'chair_number' => $chair->number,
                'status' => 'pending',
                'transferred_to_reception' => $transferNow,
                'transferred_at' => $transferNow ? now() : null,
                'created_by' => $request->user()->id,
                'admin_notes' => $request->notes ?: null,
            ]);
            $created[] = $booking;
        }

        return response()->json([
            'success' => true,
            'message' => $transferNow ? 'تم الحجز وتحويله لموظف الاستقبال!' : 'تم حجز الكراسي بنجاح!',
            'count' => count($created),
        ]);
    }

    public function transferToReception(Request $request, $id)
    {
        $booking = EventBooking::findOrFail($id);
        $booking->update([
            'transferred_to_reception' => true,
            'transferred_at' => now(),
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'تم تحويل الحجز لموظف الاستقبال للموافقة والاعتماد!',
        ]);
    }

    public function cancelBooking($id)
    {
        $booking = EventBooking::findOrFail($id);
        $booking->delete();

        return response()->json([
            'success' => true,
            'message' => 'تم إلغاء الحجز وتحرير الكرسي بنجاح.',
        ]);
    }

    public function customers(Request $request)
    {
        $search = trim((string)$request->query('search', ''));
        $q = Customer::with(['subscriptionPackage'])->orderBy('id', 'desc');
        if ($search !== '') {
            $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('subscription_number', 'like', "%{$search}%");
            });
        }

        return response()->json([
            'success' => true,
            'customers' => $q->limit(50)->get(),
            'packages' => SubscriptionPackage::where('is_active', true)->get(),
        ]);
    }

    public function storeCustomer(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|unique:customers,phone',
            'gender' => 'nullable|string',
            'nationality' => 'nullable|string',
            'subscription_package_id' => 'nullable|exists:subscription_packages,id',
        ]);

        do {
            $subNum = 'CUST-' . mt_rand(10000, 99999);
        } while (Customer::where('subscription_number', $subNum)->exists());

        $data = [
            'name' => $request->name,
            'phone' => $request->phone,
            'gender' => $request->gender ?: 'ذكر',
            'nationality' => $request->nationality ?: 'سعودي',
            'subscription_number' => $subNum,
            'password' => Hash::make($request->password ?: '123456'),
            'subscription_package_id' => $request->subscription_package_id ?: null,
        ];

        if ($request->subscription_package_id) {
            $pkg = SubscriptionPackage::find($request->subscription_package_id);
            if ($pkg) {
                $data['subscription_start_date'] = now()->toDateString();
                $data['subscription_end_date'] = now()->addDays($pkg->duration_days)->toDateString();
            }
        }

        $customer = Customer::create($data);

        return response()->json([
            'success' => true,
            'message' => 'تم إضافة العميل بنجاح!',
            'customer' => $customer,
        ]);
    }

    public function publishAd(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'target' => 'nullable|string',
        ]);

        Announcement::create([
            'title' => $request->title,
            'title_ar' => $request->title,
            'body' => $request->content,
            'body_ar' => $request->content,
            'published_by' => $request->user()->id,
            'published_at' => now(),
        ]);

        $query = Customer::query();
        if ($request->target === 'subscribed') {
            $query->whereNotNull('subscription_package_id')->where('subscription_end_date', '>=', now()->toDateString());
        } elseif ($request->target === 'loyalty') {
            $query->where('total_points', '>', 0);
        }

        $customers = $query->get();
        $tokens = [];
        foreach ($customers as $c) {
            CustomerNotification::create([
                'customer_id' => $c->id,
                'title' => $request->title,
                'message' => $request->content,
                'type' => 'general',
                'is_read' => false,
            ]);
            if ($c->fcm_token) $tokens[] = $c->fcm_token;
        }

        if (count($tokens) > 0) {
            try { FirebasePushService::send($tokens, $request->title, $request->content, ['type' => 'general']); } catch (\Throwable $e) {}
        }

        return response()->json([
            'success' => true,
            'message' => "تم نشر الإعلان إلى {$customers->count()} عميل!",
        ]);
    }

    public function sendReminder(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'customer_id' => 'nullable|exists:customers,id',
        ]);

        if ($request->customer_id) {
            $c = Customer::find($request->customer_id);
            if ($c) {
                CustomerNotification::create([
                    'customer_id' => $c->id,
                    'title' => $request->title,
                    'message' => $request->message,
                    'type' => 'general',
                    'is_read' => false,
                ]);
                if ($c->phone) {
                    try { MessagingService::send($c->phone, $request->message); } catch (\Throwable $e) {}
                }
            }
            return response()->json(['success' => true, 'message' => 'تم إرسال التذكير للعميل!']);
        }

        $customers = Customer::all();
        foreach ($customers as $c) {
            CustomerNotification::create([
                'customer_id' => $c->id,
                'title' => $request->title,
                'message' => $request->message,
                'type' => 'general',
                'is_read' => false,
            ]);
        }

        return response()->json(['success' => true, 'message' => "تم إرسال التذكير إلى {$customers->count()} عميل!"]);
    }

    public function reports(Request $request)
    {
        $customerId = $request->query('customer_id');
        if ($customerId) {
            $customer = Customer::with(['subscriptionPackage', 'eventBookings.event'])->findOrFail($customerId);
            return response()->json([
                'success' => true,
                'mode' => 'individual',
                'customer' => $customer,
            ]);
        }

        $bookings = EventBooking::with(['event'])
            ->orderBy('created_at', 'desc')
            ->limit(100)
            ->get();

        return response()->json([
            'success' => true,
            'mode' => 'summary',
            'bookings' => $bookings,
        ]);
    }
}
