<?php

namespace App\Livewire;

use App\Models\Chair;
use App\Models\Customer;
use App\Models\Event;
use App\Models\EventBooking;
use App\Models\Table;
use App\Services\TableMapService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.standalone-map')]
class TableMapPublic extends Component
{
    public bool $isRegistered = false;
    public ?int $customerId = null;
    public string $customerPhone = '';
    public string $customerName = '';
    public string $customerGender = 'male';
    public array $foundCustomers = [];

    public string $selectedDate = '';
    public ?int $selectedEventId = null;

    // Booking modal state
    public bool $showBookingModal = false;
    public ?int $bookingTableId = null;
    public string $bookingTableNumber = '';
    public ?int $bookingChairId = null;
    public string $bookingChairNumber = '';
    public string $bookingChairLabel = '';
    public ?string $wantsPreOrder = null; // null | 'yes' | 'no'
    public string $arrivalTime = '';
    public string $preOrderText = '';
    public string $bookingNotes = '';
    public string $feedbackMessage = '';
    public string $feedbackType = 'success';

    public function mount(): void
    {
        $this->selectedDate = now()->format('Y-m-d');

        $upcomingEvent = Event::where('is_ended', false)
            ->whereDate('event_date', '>=', now()->toDateString())
            ->orderBy('event_date')
            ->first();
        if ($upcomingEvent) {
            $this->selectedEventId = $upcomingEvent->id;
            if ($upcomingEvent->event_date) {
                $this->selectedDate = \Carbon\Carbon::parse($upcomingEvent->event_date)->format('Y-m-d');
            }
        }

        if (session()->has('map_customer_phone')) {
            $this->customerPhone = (string) session('map_customer_phone');
            $this->customerName = (string) session('map_customer_name', '');
            $this->customerGender = (string) session('map_customer_gender', 'male');
            $this->customerId = session('map_customer_id');
            $this->isRegistered = $this->customerPhone !== '';
        }
    }

    public function updatedCustomerName($value): void
    {
        $clean = trim((string) $value);
        if (mb_strlen($clean) >= 2) {
            $this->foundCustomers = Customer::where('name', 'like', "%{$clean}%")
                ->orWhere('phone', 'like', "%{$clean}%")
                ->limit(6)
                ->get(['id', 'name', 'phone', 'gender'])
                ->toArray();
        } else {
            $this->foundCustomers = [];
        }
    }

    public function updatedCustomerPhone($value): void
    {
        $clean = trim((string) $value);
        if (strlen($clean) >= 3) {
            $this->foundCustomers = Customer::where('phone', 'like', "%{$clean}%")
                ->orWhere('name', 'like', "%{$clean}%")
                ->limit(6)
                ->get(['id', 'name', 'phone', 'gender'])
                ->toArray();

            $existing = Customer::where('phone', $clean)->first();
            if ($existing) {
                $this->customerId = $existing->id;
                if (trim($this->customerName) === '') {
                    $this->customerName = $existing->name;
                }
                if (!empty($existing->gender)) {
                    $this->customerGender = $existing->gender === 'أنثى' ? 'female' : ($existing->gender === 'female' ? 'female' : 'male');
                }
            }
        } else {
            $this->foundCustomers = [];
        }
    }

    public function selectExistingCustomer(int $id): void
    {
        $c = Customer::find($id);
        if ($c) {
            $this->customerId = $c->id;
            $this->customerName = (string) $c->name;
            $this->customerPhone = (string) $c->phone;
            if (!empty($c->gender)) {
                $this->customerGender = ($c->gender === 'أنثى' || $c->gender === 'female') ? 'female' : 'male';
            }
            $this->foundCustomers = [];
        }
    }

    public function registerCustomer(): void
    {
        $this->customerPhone = trim($this->customerPhone);
        $this->customerName = trim($this->customerName);

        $existing = Customer::where('phone', $this->customerPhone)->first();
        if ($existing && $this->customerName === '') {
            $this->customerName = $existing->name;
        }

        $this->validate([
            'customerPhone' => 'required|string|min:7|max:20',
            'customerName' => 'required|string|min:2|max:100',
            'customerGender' => 'required|in:male,female',
        ], [
            'customerPhone.required' => 'يرجى إدخال رقم الجوال.',
            'customerPhone.min' => 'رقم الجوال غير مكتمل.',
            'customerName.required' => 'يرجى إدخال الاسم.',
        ]);

        if (!$existing) {
            do {
                $subNum = (string) rand(100000, 999999);
            } while (Customer::where('subscription_number', $subNum)->exists());

            $existing = Customer::create([
                'name' => $this->customerName,
                'phone' => $this->customerPhone,
                'gender' => $this->customerGender,
                'subscription_number' => $subNum,
            ]);
        }

        $this->customerId = $existing->id;
        $this->isRegistered = true;

        session([
            'map_customer_id' => $this->customerId,
            'map_customer_phone' => $this->customerPhone,
            'map_customer_name' => $this->customerName,
            'map_customer_gender' => $this->customerGender,
        ]);
    }

    public function logoutCustomer(): void
    {
        session()->forget([
            'map_customer_id',
            'map_customer_phone',
            'map_customer_name',
            'map_customer_gender',
        ]);
        $this->isRegistered = false;
        $this->customerId = null;
        $this->customerPhone = '';
        $this->customerName = '';
        $this->feedbackMessage = '';
    }

    public function selectChairForBooking(?int $chairId, ?int $tableId, string $label): void
    {
        if (!$this->isRegistered) {
            return;
        }

        $this->feedbackMessage = '';

        // Parse table & chair numbers from label like "1-2"
        $tableNumber = '';
        $chairNumber = '';
        if (str_contains($label, '-')) {
            [$tableNumber, $chairNumber] = explode('-', $label, 2);
        } elseif ($chairId) {
            $ch = Chair::with('table')->find($chairId);
            if ($ch) {
                $chairNumber = (string) $ch->number;
                $tableNumber = (string) ($ch->table?->number ?? '');
                $tableId = $ch->table_id;
            }
        }

        if (!$tableId && $tableNumber !== '') {
            $tbl = Table::where('section', 'صالة الحفلات')->where('number', $tableNumber)->first()
                ?? Table::where('number', $tableNumber)->first();
            if ($tbl) {
                $tableId = $tbl->id;
            }
        }

        if (!$chairId && $tableId && $chairNumber !== '') {
            $ch = Chair::where('table_id', $tableId)->where('number', $chairNumber)->first();
            if ($ch) {
                $chairId = $ch->id;
            }
        }

        // Check if already occupied/booked
        $status = $this->resolveChairStatus($chairId, $tableId, $tableNumber, $chairNumber);
        if ($status === 'mine') {
            $this->feedbackType = 'info';
            $this->feedbackMessage = "الكرسي ({$label}) محجوز باسمك حالياً.";
            return;
        }
        if ($status === 'booked') {
            $this->feedbackType = 'error';
            $this->feedbackMessage = "عذراً، الكرسي ({$label}) محجوز حالياً. يرجى اختيار كرسي متاح باللون الأبيض.";
            return;
        }

        $this->bookingTableId = $tableId;
        $this->bookingTableNumber = $tableNumber;
        $this->bookingChairId = $chairId;
        $this->bookingChairNumber = $chairNumber;
        $this->bookingChairLabel = $label;
        $this->wantsPreOrder = null;
        $this->arrivalTime = '';
        $this->preOrderText = '';
        $this->bookingNotes = '';
        $this->showBookingModal = true;
    }

    public function confirmBooking(): void
    {
        if (!$this->isRegistered) {
            return;
        }

        if ($this->wantsPreOrder === 'yes') {
            $this->validate([
                'arrivalTime' => 'required|string|max:100',
                'preOrderText' => 'required|string|max:500',
            ], [
                'arrivalTime.required' => 'يرجى تحديد الوقت المتوقع للوصول.',
                'preOrderText.required' => 'يرجى كتابة طلباتك.',
            ]);
        }

        $status = $this->resolveChairStatus(
            $this->bookingChairId,
            $this->bookingTableId,
            $this->bookingTableNumber,
            $this->bookingChairNumber
        );

        if ($status !== 'available') {
            $this->showBookingModal = false;
            $this->feedbackType = 'error';
            $this->feedbackMessage = 'عذراً، تم حجز هذا الكرسي للتو. يرجى اختيار كرسي آخر.';
            return;
        }

        $notesParts = [];
        if ($this->wantsPreOrder === 'yes') {
            $notesParts[] = 'وقت الوصول: ' . trim($this->arrivalTime);
            $notesParts[] = 'الطلبات المسبقة: ' . trim($this->preOrderText);
        }
        if (trim($this->bookingNotes) !== '') {
            $notesParts[] = trim($this->bookingNotes);
        }
        $combinedNotes = !empty($notesParts) ? implode(' | ', $notesParts) : null;

        $booking = EventBooking::create([
            'event_id' => $this->selectedEventId,
            'booking_date' => $this->selectedDate ?: now()->toDateString(),
            'customer_id' => $this->customerId,
            'customer_name' => $this->customerName,
            'customer_phone' => $this->customerPhone,
            'gender' => $this->customerGender,
            'table_id' => $this->bookingTableId,
            'table_number' => $this->bookingTableNumber,
            'chair_id' => $this->bookingChairId,
            'chair_number' => $this->bookingChairNumber,
            'status' => 'approved',
            'transferred_to_reception' => true,
            'transferred_at' => now(),
            'admin_notes' => $combinedNotes,
        ]);

        $this->showBookingModal = false;
        $this->feedbackType = 'success';
        $this->feedbackMessage = $this->wantsPreOrder === 'yes'
            ? "تم إرسال حجز الكرسي ({$this->bookingChairLabel}) مع طلباتك للاستقبال بنجاح! (رقم الحجز #{$booking->id})"
            : "تم إرسال حجز الكرسي ({$this->bookingChairLabel}) للاستقبال بنجاح باسم {$this->customerName}! (رقم الحجز #{$booking->id})";
    }

    public function closeBookingModal(): void
    {
        $this->showBookingModal = false;
    }

    private function resolveChairStatus(?int $chairId, ?int $tableId, string $tableNumber, string $chairNumber): string
    {
        // 1. Check live chair status in hall (only for today's date)
        if ($chairId && $this->selectedDate === now()->toDateString()) {
            $chair = Chair::find($chairId);
            if ($chair && $chair->status !== 'empty') {
                return 'booked';
            }
        }

        // 2. Check EventBooking for selected date/event
        $bookingQuery = EventBooking::where('status', '!=', 'rejected')
            ->where(function ($q) {
                $q->whereDate('booking_date', $this->selectedDate);
                if ($this->selectedEventId) {
                    $q->orWhere('event_id', $this->selectedEventId);
                }
            })
            ->where(function ($q) use ($chairId, $tableId, $tableNumber, $chairNumber) {
                if ($chairId) {
                    $q->where('chair_id', $chairId);
                }
                if ($tableId && $chairNumber !== '') {
                    $q->orWhere(function ($sub) use ($tableId, $chairNumber) {
                        $sub->where('table_id', $tableId)->where('chair_number', $chairNumber);
                    });
                }
                if ($tableNumber !== '' && $chairNumber !== '') {
                    $q->orWhere(function ($sub) use ($tableNumber, $chairNumber) {
                        $sub->where('table_number', $tableNumber)->where('chair_number', $chairNumber);
                    });
                }
            });

        $existing = $bookingQuery->first();
        if ($existing) {
            if ($this->customerPhone !== '' && $existing->customer_phone === $this->customerPhone) {
                return 'mine';
            }
            return 'booked';
        }

        return 'available';
    }

    public function render()
    {
        $layout = TableMapService::getLayout();
        $isToday = $this->selectedDate === now()->toDateString();

        // Preload occupied chairs and bookings in bulk for fast rendering
        $occupiedChairIds = $isToday
            ? Chair::where('status', '!=', 'empty')->pluck('id')->flip()->toArray()
            : [];

        $bookings = EventBooking::where('status', '!=', 'rejected')
            ->where(function ($q) {
                $q->whereDate('booking_date', $this->selectedDate);
                if ($this->selectedEventId) {
                    $q->orWhere('event_id', $this->selectedEventId);
                }
            })
            ->get();

        $bookedByChairId = [];
        $bookedByTableChair = [];
        $bookedWholeTableIds = [];

        foreach ($bookings as $b) {
            $isMine = $this->customerPhone !== '' && $b->customer_phone === $this->customerPhone;
            $tag = $isMine ? 'mine' : 'booked';
            if ($b->chair_id) {
                $bookedByChairId[(int) $b->chair_id] = $tag;
            } elseif ($b->table_id && !$b->chair_number) {
                $bookedWholeTableIds[(int) $b->table_id] = $tag;
            }
            if ($b->table_number && $b->chair_number) {
                $bookedByTableChair[$b->table_number . '-' . $b->chair_number] = $tag;
            }
        }

        $chairStatuses = [];
        foreach ($layout['chairs'] ?? [] as $c) {
            $cid = isset($c['chair_id']) ? (int) $c['chair_id'] : null;
            $tid = isset($c['table_id']) ? (int) $c['table_id'] : null;
            $lbl = (string) ($c['label'] ?? '');

            if ($cid && isset($bookedByChairId[$cid])) {
                $chairStatuses[$c['id']] = $bookedByChairId[$cid];
            } elseif ($lbl !== '' && isset($bookedByTableChair[$lbl])) {
                $chairStatuses[$c['id']] = $bookedByTableChair[$lbl];
            } elseif ($tid && isset($bookedWholeTableIds[$tid])) {
                $chairStatuses[$c['id']] = $bookedWholeTableIds[$tid];
            } elseif ($cid && isset($occupiedChairIds[$cid])) {
                $chairStatuses[$c['id']] = 'booked';
            } else {
                $chairStatuses[$c['id']] = 'available';
            }
        }

        $events = Event::where('is_ended', false)
            ->whereDate('event_date', '>=', now()->toDateString())
            ->orderBy('event_date')
            ->take(10)
            ->get();

        return view('livewire.table-map-public', [
            'layout' => $layout,
            'chairStatuses' => $chairStatuses,
            'events' => $events,
        ]);
    }
}
