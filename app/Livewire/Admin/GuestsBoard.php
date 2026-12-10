<?php

namespace App\Livewire\Admin;

use App\Models\Chair;
use App\Models\GuestGreeting;
use App\Models\GuestInvoice;
use App\Models\Kitchen;
use App\Models\Order;
use App\Models\Product;
use App\Models\Table;
use App\Models\WorkShift;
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

    // Add Guest Invoice Modal
    public $isAddInvoiceModalOpen = false;
    public $newGuestName = '';
    public $newTableId = '';
    public $newChairId = '';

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

    public function openAddInvoiceModal()
    {
        $this->newGuestName = '';
        $this->newTableId = '';
        $this->newChairId = '';
        $this->isAddInvoiceModalOpen = true;
    }

    public function updatedNewTableId()
    {
        $this->newChairId = '';
    }

    public function saveGuestInvoice()
    {
        $this->validate([
            'newGuestName' => 'required|string|max:255',
            'newTableId' => 'nullable|exists:tables,id',
            'newChairId' => 'nullable|exists:chairs,id',
        ], [
            'newGuestName.required' => 'يرجى إدخال اسم الضيف / العميل',
        ]);

        $activeShift = WorkShift::where('status', 'open')->first();

        GuestInvoice::create([
            'guest_name' => trim($this->newGuestName),
            'table_id' => $this->newTableId ?: null,
            'chair_id' => $this->newChairId ?: null,
            'work_shift_id' => $activeShift?->id,
            'created_by' => Auth::id(),
        ]);

        $this->isAddInvoiceModalOpen = false;
        $this->reset(['newGuestName', 'newTableId', 'newChairId']);
        $this->dispatch('notify', ['message' => 'تم إنشاء بطاقة فاتورة الضيف بنجاح!', 'type' => 'success']);
    }

    public function saveOrderNote($orderId)
    {
        $order = Order::find($orderId);
        if (!$order) return;

        $note = trim((string)($this->orderNotes[$orderId] ?? ''));
        $order->update(['guest_reminder_note' => $note ?: null]);
        $this->dispatch('notify', ['message' => 'تم حفظ ملاحظة التذكير للطلب #' . $orderId, 'type' => 'success']);
    }

    public function settleGuestInvoice($guestName)
    {
        if (!Auth::user()->hasAnyRole(['admin', 'reception_staff'])) {
            $this->dispatch('notify', ['message' => 'صلاحية الإغلاق متاحة للاستقبال والمدير فقط.', 'type' => 'error']);
            return;
        }

        $normalized = mb_strtolower(trim((string) $guestName));
        if ($normalized === '') return;

        $activeShift = WorkShift::where('status', 'open')->first();
        $now = now();

        $ordersQ = Order::whereRaw('LOWER(TRIM(guest_name)) = ?', [$normalized])
            ->where('manager_approval_status', 'approved')
            ->where('status', '!=', 'cancelled');
        if ($activeShift) {
            $ordersQ->where('created_at', '>=', $activeShift->opened_at);
        }
        $ordersQ->update(['guest_settled_at' => $now]);

        $invQ = GuestInvoice::whereRaw('LOWER(TRIM(guest_name)) = ?', [$normalized]);
        if ($activeShift) {
            $invQ->where('created_at', '>=', $activeShift->opened_at);
        }
        $invQ->update(['guest_settled_at' => $now]);

        // Also close open greeting accounts for this guest
        $greetQ = GuestGreeting::whereRaw('LOWER(TRIM(guest_name)) = ?', [$normalized])
            ->where('is_closed', false);
        if ($activeShift) {
            $greetQ->where('created_at', '>=', $activeShift->opened_at);
        }
        $greetQ->update([
            'is_closed' => true,
            'closed_at' => $now,
        ]);

        $this->dispatch('notify', ['message' => 'تم تسديد الفاتورة وإغلاق حساب الضيف والتحايا (' . $guestName . ') بنجاح!', 'type' => 'success']);
    }

    public function deleteSingleOrder($orderId)
    {
        if (!Auth::user()->hasRole('admin')) {
            $this->dispatch('notify', ['message' => 'صلاحية الحذف متاحة للمدير فقط.', 'type' => 'error']);
            return;
        }

        $order = Order::find($orderId);
        if ($order) {
            $order->delete();
            $this->dispatch('notify', ['message' => 'تم حذف الطلب #' . $orderId . ' بنجاح!', 'type' => 'success']);
        }
    }

    public function deleteGuestOrders($guestName)
    {
        if (!Auth::user()->hasRole('admin')) {
            $this->dispatch('notify', ['message' => 'صلاحية الحذف متاحة للمدير فقط.', 'type' => 'error']);
            return;
        }

        $normalized = mb_strtolower(trim((string) $guestName));
        if ($normalized === '') return;

        $activeShift = WorkShift::where('status', 'open')->first();

        $query = Order::whereRaw('LOWER(TRIM(guest_name)) = ?', [$normalized])
            ->where('manager_approval_status', 'approved')
            ->where('status', '!=', 'cancelled');

        if ($activeShift) {
            $query->where('created_at', '>=', $activeShift->opened_at);
        }
        if ($this->dateFrom) {
            $query->whereDate('created_at', '>=', $this->dateFrom);
        }
        if ($this->dateTo) {
            $query->whereDate('created_at', '<=', $this->dateTo);
        }
        if ($this->filterKitchen) {
            $query->where('target_kitchen', $this->filterKitchen);
        }

        foreach ($query->get() as $order) {
            $order->delete();
        }

        GuestInvoice::whereRaw('LOWER(TRIM(guest_name)) = ?', [$normalized])->delete();

        $this->dispatch('notify', ['message' => 'تم حذف بطاقة الضيف (' . $guestName . ') بنجاح!', 'type' => 'success']);
    }

    public function render()
    {
        $activeShift = WorkShift::where('status', 'open')->first();
        $isShiftOpen = $activeShift !== null;

        $tablesList = Table::orderBy('sort_order')->orderBy('number')->get();
        $availableChairs = $this->newTableId
            ? Chair::where('table_id', $this->newTableId)->orderBy('sort_order')->orderBy('number')->get()
            : collect();

        $kitchens = Kitchen::where('is_active', true)->get();

        if (!$isShiftOpen) {
            $guestCards = collect();
        } else {
            $ordersQuery = Order::with(['table', 'chair'])
                ->whereNotNull('guest_name')
                ->where('guest_name', '!=', '')
                ->where('manager_approval_status', 'approved')
                ->where('status', '!=', 'cancelled')
                ->where('created_at', '>=', $activeShift->opened_at)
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

            // Fetch GuestInvoices opened in this active shift
            $invoicesQuery = GuestInvoice::with(['table', 'chair'])
                ->where('created_at', '>=', $activeShift->opened_at)
                ->orderBy('created_at', 'desc');

            if ($this->search) {
                $s = trim($this->search);
                $invoicesQuery->where(function ($q) use ($s) {
                    $q->where('guest_name', 'like', "%{$s}%")
                      ->orWhereHas('table', fn($tq) => $tq->where('number', 'like', "%{$s}%"));
                });
            }
            $guestInvoices = $invoicesQuery->get();

            foreach ($orders as $ord) {
                if (!array_key_exists($ord->id, $this->orderNotes)) {
                    $this->orderNotes[$ord->id] = $ord->guest_reminder_note ?? '';
                }
            }

            // Fetch greetings within active shift & date scope
            $greetingsQuery = GuestGreeting::with(['table', 'product'])
                ->whereNotNull('guest_name')
                ->where('guest_name', '!=', '')
                ->where('created_at', '>=', $activeShift->opened_at);

            if ($this->dateFrom) {
                $greetingsQuery->whereDate('created_at', '>=', $this->dateFrom);
            }
            if ($this->dateTo) {
                $greetingsQuery->whereDate('created_at', '<=', $this->dateTo);
            }
            $allGreetings = $greetingsQuery->get()->groupBy(function ($g) {
                return mb_strtolower(trim($g->guest_name));
            });

            $productPrices = Product::pluck('price', 'name');

            $groupedOrders = $orders->groupBy(fn($o) => mb_strtolower(trim($o->guest_name)));
            $groupedInvoices = $guestInvoices->groupBy(fn($inv) => mb_strtolower(trim($inv->guest_name)));

            $allGuestKeys = $groupedOrders->keys()->merge($groupedInvoices->keys())->unique()->values();

            $guestCards = $allGuestKeys->map(function ($key) use ($groupedOrders, $groupedInvoices, $allGreetings, $productPrices) {
                $guestOrders = $groupedOrders->get($key, collect());
                $guestInvs = $groupedInvoices->get($key, collect());
                $greetings = $allGreetings->get($key, collect());

                $firstOrder = $guestOrders->first();
                $firstInv = $guestInvs->first();
                $displayName = trim($firstOrder?->guest_name ?? $firstInv?->guest_name ?? '');

                $tables = $guestOrders->map(fn($o) => $o->table?->number)
                    ->merge($guestInvs->map(fn($inv) => $inv->table?->number))
                    ->filter()->unique()->values()->toArray();

                $chairs = $guestOrders->map(fn($o) => $o->chair?->number)
                    ->merge($guestInvs->map(fn($inv) => $inv->chair?->number))
                    ->filter()->unique()->values()->toArray();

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

                $hasOrders = $guestOrders->isNotEmpty();
                $hasInvs = $guestInvs->isNotEmpty();
                $isSettled = ($hasOrders || $hasInvs)
                    && (!$hasOrders || $guestOrders->every(fn($o) => $o->guest_settled_at !== null))
                    && (!$hasInvs || $guestInvs->every(fn($inv) => $inv->guest_settled_at !== null));

                return [
                    'key' => md5($key),
                    'guest_name' => $displayName,
                    'tables' => $tables,
                    'chairs' => $chairs,
                    'first_table_id' => $firstOrder?->table_id ?? $firstInv?->table_id,
                    'first_chair_id' => $firstOrder?->chair_id ?? $firstInv?->chair_id,
                    'orders' => $guestOrders,
                    'orders_count' => $guestOrders->count(),
                    'total_qty' => (int)$guestOrders->sum('quantity'),
                    'orders_total' => $ordersTotal,
                    'greetings' => $greetings,
                    'total_greetings' => $totalGreetings,
                    'open_greetings' => $openGreetings,
                    'greetings_amount' => $greetingsAmount,
                    'is_settled' => $isSettled,
                    'latest_at' => $guestOrders->max('created_at') ?? $guestInvs->max('created_at'),
                ];
            })->filter(function ($card) {
                if ($this->filterGreetings === 'has_greetings' && $card['total_greetings'] <= 0) return false;
                if ($this->filterGreetings === 'open_greetings' && $card['open_greetings'] <= 0) return false;
                return true;
            })->values();
        }

        $totalGuests = $guestCards->count();
        $totalOrdersCount = $guestCards->sum('orders_count');
        $totalItemsQty = $guestCards->sum('total_qty');
        $totalGreetingsSum = $guestCards->sum('total_greetings');

        $layout = Auth::user()->hasRole('admin')
            ? 'components.layouts.admin'
            : 'components.layouts.app';

        return view('livewire.admin.guests-board', [
            'isShiftOpen' => $isShiftOpen,
            'guestCards' => $guestCards,
            'totalGuests' => $totalGuests,
            'totalOrdersCount' => $totalOrdersCount,
            'totalItemsQty' => $totalItemsQty,
            'totalGreetingsSum' => $totalGreetingsSum,
            'kitchens' => $kitchens,
            'tablesList' => $tablesList,
            'availableChairs' => $availableChairs,
        ])->layout($layout, ['title' => 'الضيوف - طلبات بدون تذكرة']);
    }
}
