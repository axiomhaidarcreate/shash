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

    // Add Table Booking Modal (same as TablesAndCustomersManager)
    public $isTableBookingModalOpen = false;
    public $tbPhone = '';
    public $tbName = '';
    public $tbGender = 'ذكر';
    public $tbCustomerId = null;
    public $tbSaveNewCustomer = true;
    public $tbFoundCustomers = [];
    public $tbEventId = '';
    public $tbDate = '';
    public $tbTableId = '';
    public $tbChairIds = [];
    public $tbNotes = '';

    public function mount()
    {
        $this->dateFrom = '';
        $this->dateTo = '';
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

    public function openTableBookingModal()
    {
        $this->tbPhone = '';
        $this->tbName = '';
        $this->tbGender = 'ذكر';
        $this->tbCustomerId = null;
        $this->tbSaveNewCustomer = true;
        $this->tbFoundCustomers = [];
        $this->tbEventId = '';
        $this->tbDate = now()->format('Y-m-d');
        $this->tbTableId = '';
        $this->tbChairIds = [];
        $this->tbNotes = '';
        $this->isTableBookingModalOpen = true;
    }

    public function updatedTbPhone($value)
    {
        $clean = trim($value);
        if (strlen($clean) >= 3) {
            $this->tbFoundCustomers = \App\Models\Customer::where('phone', 'like', "%{$clean}%")
                ->orWhere('name', 'like', "%{$clean}%")
                ->limit(5)->get()->toArray();
            $exact = \App\Models\Customer::where('phone', $clean)->first();
            if ($exact) {
                $this->selectTbCustomer($exact->id);
            } else {
                $this->tbCustomerId = null;
            }
        } else {
            $this->tbFoundCustomers = [];
            $this->tbCustomerId = null;
        }
    }

    public function selectTbCustomer($customerId)
    {
        $c = \App\Models\Customer::find($customerId);
        if ($c) {
            $this->tbCustomerId = $c->id;
            $this->tbName = $c->name;
            $this->tbPhone = $c->phone;
            $this->tbGender = $c->gender ?? 'ذكر';
            $this->tbSaveNewCustomer = false;
            $this->tbFoundCustomers = [];
        }
    }

    public function updatedTbTableId()
    {
        $this->tbChairIds = [];
    }

    public function saveTableBooking($transferNow = false)
    {
        $this->validate([
            'tbTableId' => 'required|exists:tables,id',
            'tbChairIds' => 'required|array|min:1',
            'tbName' => 'required|string|max:255',
            'tbPhone' => 'required|string|max:50',
        ], [
            'tbTableId.required' => 'يرجى اختيار الطاولة',
            'tbChairIds.required' => 'يرجى اختيار كرسي واحد على الأقل',
            'tbName.required' => 'اسم العميل مطلوب',
            'tbPhone.required' => 'رقم جوال العميل مطلوب',
        ]);

        $customer = $this->tbCustomerId
            ? \App\Models\Customer::find($this->tbCustomerId)
            : \App\Models\Customer::where('phone', trim($this->tbPhone))->first();

        if (!$customer && $this->tbSaveNewCustomer) {
            do {
                $subNum = 'CUST-' . mt_rand(10000, 99999);
            } while (\App\Models\Customer::where('subscription_number', $subNum)->exists());

            $customer = \App\Models\Customer::create([
                'name' => trim($this->tbName),
                'phone' => trim($this->tbPhone),
                'gender' => $this->tbGender ?: 'ذكر',
                'nationality' => 'سعودي',
                'subscription_number' => $subNum,
                'password' => \Illuminate\Support\Facades\Hash::make('123456'),
            ]);
        }

        $table = Table::find($this->tbTableId);
        $eventId = $this->tbEventId ?: null;
        $effectiveDate = $this->tbDate ?: ($eventId ? \App\Models\Event::find($eventId)?->event_date : now()->format('Y-m-d'));

        $createdCount = 0;
        foreach ($this->tbChairIds as $chairId) {
            $chair = Chair::find($chairId);
            if (!$chair) continue;

            \App\Models\EventBooking::create([
                'event_id' => $eventId,
                'booking_date' => $effectiveDate,
                'customer_id' => $customer?->id,
                'customer_name' => trim($this->tbName),
                'customer_phone' => trim($this->tbPhone),
                'gender' => $this->tbGender ?: 'ذكر',
                'table_id' => $table->id,
                'table_number' => $table->number,
                'chair_id' => $chair->id,
                'chair_number' => $chair->number,
                'status' => 'pending',
                'transferred_to_reception' => (bool)$transferNow,
                'transferred_at' => $transferNow ? now() : null,
                'created_by' => Auth::id(),
                'admin_notes' => $this->tbNotes ?: null,
            ]);
            $createdCount++;
        }

        $this->isTableBookingModalOpen = false;
        $this->dispatch('notify', [
            'message' => $transferNow
                ? "تم حجز {$createdCount} كرسي وتحويل الطلب لموظف الاستقبال!"
                : "تم حجز {$createdCount} كرسي بنجاح!",
            'type' => 'success',
        ]);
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
            $ordersQuery = Order::with(['table', 'chair', 'user'])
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

            $allGuestCards = $allGuestKeys->map(function ($key) use ($groupedOrders, $groupedInvoices, $allGreetings, $productPrices) {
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

                $staffNames = $guestOrders->map(fn($o) => $o->user?->name)
                    ->filter()->unique()->values()->toArray();

                return [
                    'key' => md5($key),
                    'guest_name' => $displayName,
                    'tables' => $tables,
                    'chairs' => $chairs,
                    'staff_names' => $staffNames,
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
            });

            // Shift-wide totals stay preserved (including settled guests) until the accounting period is closed
            $shiftOrdersAmount = (float) $allGuestCards->sum('orders_total');
            $shiftGreetingsAmount = (float) $allGreetings->flatten(1)->sum('total_amount');
            $shiftGreetingsCount = (int) $allGreetings->flatten(1)->sum('total_greetings');

            $guestCards = $allGuestCards->filter(function ($card) {
                if (!empty($card['is_settled'])) return false;
                if ($this->filterGreetings === 'has_greetings' && $card['total_greetings'] <= 0) return false;
                if ($this->filterGreetings === 'open_greetings' && $card['open_greetings'] <= 0) return false;
                return true;
            })->values();
        }

        $eventsList = \App\Models\Event::where('is_active', true)->orderBy('event_date', 'desc')->get();
        $tbModalChairs = $this->tbTableId
            ? Chair::where('table_id', $this->tbTableId)->orderBy('sort_order')->orderBy('number')->get()
            : collect();

        $totalGuests = $guestCards->count();
        $totalOrdersCount = $guestCards->sum('orders_count');
        $totalItemsQty = $guestCards->sum('total_qty');
        $totalGreetingsSum = $isShiftOpen ? ($shiftGreetingsCount ?? 0) : 0;
        $totalOrdersAmount = $isShiftOpen ? ($shiftOrdersAmount ?? 0.0) : 0.0;
        $totalGreetingsAmount = $isShiftOpen ? ($shiftGreetingsAmount ?? 0.0) : 0.0;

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
            'totalOrdersAmount' => $totalOrdersAmount,
            'totalGreetingsAmount' => $totalGreetingsAmount,
            'kitchens' => $kitchens,
            'tablesList' => $tablesList,
            'availableChairs' => $availableChairs,
            'eventsList' => $eventsList,
            'tbModalChairs' => $tbModalChairs,
        ])->layout($layout, ['title' => 'الضيوف - طلبات بدون تذكرة']);
    }
}
