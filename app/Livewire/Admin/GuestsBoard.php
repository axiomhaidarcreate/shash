<?php

namespace App\Livewire\Admin;

use App\Models\GuestGreeting;
use App\Models\Kitchen;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class GuestsBoard extends Component
{
    public $search = '';
    public $dateFrom = '';
    public $dateTo = '';
    public $filterKitchen = '';
    public $filterGreetings = ''; // all | has_greetings | open_greetings
    public $orderNotes = []; // [order_id => note]

    public function mount()
    {
        $this->dateFrom = now()->format('Y-m-d');
        $this->dateTo = now()->format('Y-m-d');
    }

    public function setToday()
    {
        $this->dateFrom = now()->format('Y-m-d');
        $this->dateTo = now()->format('Y-m-d');
    }

    public function showAllDates()
    {
        $this->dateFrom = '';
        $this->dateTo = '';
    }

    public function saveOrderNote($orderId)
    {
        $order = Order::find($orderId);
        if (!$order) return;

        $note = trim((string)($this->orderNotes[$orderId] ?? ''));
        $order->update(['guest_reminder_note' => $note ?: null]);
        $this->dispatch('notify', ['message' => 'تم حفظ ملاحظة التذكير للطلب #' . $orderId, 'type' => 'success']);
    }

    public function deleteGuestOrders($guestName)
    {
        if (!Auth::user()->hasRole('admin')) {
            $this->dispatch('notify', ['message' => 'صلاحية الحذف متاحة للمدير فقط.', 'type' => 'error']);
            return;
        }

        $normalized = mb_strtolower(trim((string) $guestName));
        if ($normalized === '') return;

        $query = Order::whereRaw('LOWER(TRIM(guest_name)) = ?', [$normalized])
            ->where('manager_approval_status', 'approved')
            ->where('status', '!=', 'cancelled');

        if ($this->dateFrom) {
            $query->whereDate('created_at', '>=', $this->dateFrom);
        }
        if ($this->dateTo) {
            $query->whereDate('created_at', '<=', $this->dateTo);
        }
        if ($this->filterKitchen) {
            $query->where('target_kitchen', $this->filterKitchen);
        }

        $orders = $query->get();
        foreach ($orders as $order) {
            $order->delete();
        }

        $this->dispatch('notify', ['message' => 'تم حذف طلبات الضيف (' . $guestName . ') بنجاح!', 'type' => 'success']);
    }

    public function render()
    {
        $ordersQuery = Order::with(['table', 'chair'])
            ->whereNotNull('guest_name')
            ->where('guest_name', '!=', '')
            ->where('manager_approval_status', 'approved')
            ->where('status', '!=', 'cancelled')
            ->orderBy('created_at', 'desc');

        if ($this->dateFrom) {
            $ordersQuery->whereDate('created_at', '>=', $this->dateFrom);
        }
        if ($this->dateTo) {
            $ordersQuery->whereDate('created_at', '<=', $this->dateTo);
        }
        if ($this->filterKitchen) {
            $ordersQuery->where('target_kitchen', $this->filterKitchen);
        }
        if ($this->search) {
            $s = trim($this->search);
            $ordersQuery->where(function ($q) use ($s) {
                $q->where('guest_name', 'like', "%{$s}%")
                  ->orWhere('shisha_type', 'like', "%{$s}%")
                  ->orWhereHas('table', fn($tq) => $tq->where('number', 'like', "%{$s}%"));
            });
        }

        $orders = $ordersQuery->get();

        // Populate editable note inputs for orders not yet in $orderNotes
        foreach ($orders as $ord) {
            if (!array_key_exists($ord->id, $this->orderNotes)) {
                $this->orderNotes[$ord->id] = $ord->guest_reminder_note ?? '';
            }
        }

        // Fetch greetings within same date scope
        $greetingsQuery = GuestGreeting::with(['table', 'product'])
            ->whereNotNull('guest_name')
            ->where('guest_name', '!=', '');

        if ($this->dateFrom) {
            $greetingsQuery->whereDate('created_at', '>=', $this->dateFrom);
        }
        if ($this->dateTo) {
            $greetingsQuery->whereDate('created_at', '<=', $this->dateTo);
        }
        $allGreetings = $greetingsQuery->get()->groupBy(function ($g) {
            return mb_strtolower(trim($g->guest_name));
        });

        $productPrices = \App\Models\Product::pluck('price', 'name');

        // Group orders by normalized guest name
        $guestCards = $orders->groupBy(function ($o) {
            return mb_strtolower(trim($o->guest_name));
        })->map(function ($guestOrders, $key) use ($allGreetings, $productPrices) {
            $first = $guestOrders->first();
            $greetings = $allGreetings->get($key, collect());

            $tables = $guestOrders->map(fn($o) => $o->table?->number)->filter()->unique()->values()->toArray();
            $chairs = $guestOrders->map(fn($o) => $o->chair?->number)->filter()->unique()->values()->toArray();

            $ordersTotal = 0;
            foreach ($guestOrders as $go) {
                $unit = (float) ($productPrices[$go->shisha_type] ?? 0);
                $go->computed_unit_price = $unit;
                $go->computed_line_total = $unit * (int) $go->quantity;
                $ordersTotal += $go->computed_line_total;
            }

            $totalGreetings = (int)$greetings->sum('total_greetings');
            $openGreetings = (int)$greetings->where('is_closed', false)->sum('total_greetings');
            $greetingsAmount = (float)$greetings->sum('total_amount');

            return [
                'key' => md5($key),
                'guest_name' => trim($first->guest_name),
                'tables' => $tables,
                'chairs' => $chairs,
                'first_table_id' => $first->table_id,
                'first_chair_id' => $first->chair_id,
                'orders' => $guestOrders,
                'orders_count' => $guestOrders->count(),
                'total_qty' => (int)$guestOrders->sum('quantity'),
                'orders_total' => $ordersTotal,
                'greetings' => $greetings,
                'total_greetings' => $totalGreetings,
                'open_greetings' => $openGreetings,
                'greetings_amount' => $greetingsAmount,
                'latest_at' => $guestOrders->max('created_at'),
            ];
        })->filter(function ($card) {
            if ($this->filterGreetings === 'has_greetings' && $card['total_greetings'] <= 0) return false;
            if ($this->filterGreetings === 'open_greetings' && $card['open_greetings'] <= 0) return false;
            return true;
        })->values();

        $totalGuests = $guestCards->count();
        $totalOrdersCount = $guestCards->sum('orders_count');
        $totalItemsQty = $guestCards->sum('total_qty');
        $totalGreetingsSum = $guestCards->sum('total_greetings');

        $kitchens = Kitchen::where('is_active', true)->get();

        $layout = Auth::user()->hasRole('admin')
            ? 'components.layouts.admin'
            : 'components.layouts.app';

        return view('livewire.admin.guests-board', [
            'guestCards' => $guestCards,
            'totalGuests' => $totalGuests,
            'totalOrdersCount' => $totalOrdersCount,
            'totalItemsQty' => $totalItemsQty,
            'totalGreetingsSum' => $totalGreetingsSum,
            'kitchens' => $kitchens,
        ])->layout($layout, ['title' => 'الضيوف - طلبات بدون تذكرة']);
    }
}
