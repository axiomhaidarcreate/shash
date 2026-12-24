<?php

namespace App\Livewire\Admin;

use App\Models\Chair;
use App\Models\Customer;
use App\Models\Event;
use App\Models\EventBooking;
use App\Models\Table;
use App\Services\TableMapService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Component;

class TableMapManager extends Component
{
    public array $layout = [];
    public string $selectedDate = '';
    public ?int $selectedEventId = null;

    // Customer Booking Modal (available to admin, reception_staff, order_staff)
    public bool $showBookingModal = false;
    public ?int $editingBookingId = null;
    public ?int $bookingTableId = null;
    public string $bookingTableNumber = '';
    public ?int $bookingChairId = null;
    public string $bookingChairNumber = '';
    public string $bookingChairLabel = '';
    public string $bookingCustomerPhone = '';
    public string $bookingCustomerName = '';
    public string $bookingCustomerGender = 'ذكر';
    public ?int $bookingCustomerId = null;
    public array $foundCustomers = [];
    public string $bookingNotes = '';

    public function mount(): void
    {
        $this->layout = TableMapService::getLayout();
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
    }

    public function saveLayout(array $layout): void
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole('admin')) {
            return;
        }

        TableMapService::saveLayout($layout);
        $this->layout = TableMapService::getLayout();
        $this->dispatch('map-saved');
    }

    public function syncFromDatabase(string $section = 'صالة الحفلات'): void
    {
        if (!Auth::user()?->hasRole('admin')) {
            return;
        }
        $synced = TableMapService::buildLayoutFromDatabase($section);
        TableMapService::saveLayout($synced);
        $this->layout = TableMapService::getLayout();
        $this->dispatch('map-reset', layout: $this->layout);
    }

    public function resetToDefault(): void
    {
        $this->syncFromDatabase('صالة الحفلات');
    }

    public function updatedBookingCustomerPhone($value): void
    {
        $clean = trim((string) $value);
        if (strlen($clean) >= 3) {
            $this->foundCustomers = Customer::where('phone', 'like', "%{$clean}%")
                ->orWhere('name', 'like', "%{$clean}%")
                ->limit(5)
                ->get()
                ->toArray();

            $exact = Customer::where('phone', $clean)->first();
            if ($exact) {
                $this->bookingCustomerId = $exact->id;
                $this->bookingCustomerName = $exact->name;
                $this->bookingCustomerGender = $exact->gender ?: 'ذكر';
            } else {
                $this->bookingCustomerId = null;
            }
        } else {
            $this->foundCustomers = [];
            $this->bookingCustomerId = null;
        }
    }

    public function selectBookingCustomer(int $customerId): void
    {
        $c = Customer::find($customerId);
        if ($c) {
            $this->bookingCustomerId = $c->id;
            $this->bookingCustomerName = $c->name;
            $this->bookingCustomerPhone = $c->phone;
            $this->bookingCustomerGender = $c->gender ?: 'ذكر';
            $this->foundCustomers = [];
        }
    }

    public function openBookingModalForChair(?int $chairId, ?int $tableId, string $label): void
    {
        if (!Auth::user()?->hasAnyRole(['admin', 'reception_staff', 'order_staff'])) {
            return;
        }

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

        $this->editingBookingId = null;
        $this->bookingTableId = $tableId;
        $this->bookingTableNumber = $tableNumber;
        $this->bookingChairId = $chairId;
        $this->bookingChairNumber = $chairNumber;
        $this->bookingChairLabel = $label ?: ($tableNumber . '-' . $chairNumber);
        $this->bookingCustomerPhone = '';
        $this->bookingCustomerName = '';
        $this->bookingCustomerGender = 'ذكر';
        $this->bookingCustomerId = null;
        $this->foundCustomers = [];
        $this->bookingNotes = '';
        $this->showBookingModal = true;
    }

    public function openBookedChairModal(int $bookingId, string $label = ''): void
    {
        if (!Auth::user()?->hasAnyRole(['admin', 'reception_staff'])) {
            return;
        }

        $booking = EventBooking::find($bookingId);
        if (!$booking) {
            return;
        }

        $this->editingBookingId = $booking->id;
        $this->bookingTableId = $booking->table_id;
        $this->bookingTableNumber = (string) ($booking->table_number ?? '');
        $this->bookingChairId = $booking->chair_id;
        $this->bookingChairNumber = (string) ($booking->chair_number ?? '');
        $this->bookingChairLabel = $label ?: ($this->bookingTableNumber . '-' . $this->bookingChairNumber);
        $this->bookingCustomerPhone = (string) ($booking->customer_phone ?? '');
        $this->bookingCustomerName = (string) ($booking->customer_name ?? '');
        $this->bookingCustomerGender = ($booking->gender === 'female') ? 'أنثى' : 'ذكر';
        $this->bookingCustomerId = $booking->customer_id;
        $this->foundCustomers = [];
        $this->bookingNotes = (string) ($booking->admin_notes ?? '');
        $this->showBookingModal = true;
    }

    public function deleteChairBooking(?int $bookingId = null): void
    {
        if (!Auth::user()?->hasAnyRole(['admin', 'reception_staff'])) {
            return;
        }

        $id = $bookingId ?: $this->editingBookingId;
        if (!$id) return;

        $booking = EventBooking::find($id);
        if ($booking) {
            $booking->delete();
        }

        $this->showBookingModal = false;
        $this->editingBookingId = null;
        session()->flash('success', 'تم حذف الحجز وإتاحة الكرسي بنجاح!');
        $this->dispatch('statuses-updated');
    }

    public function confirmChairBooking(): void
    {
        if (!Auth::user()?->hasAnyRole(['admin', 'reception_staff', 'order_staff'])) {
            return;
        }

        $this->bookingCustomerPhone = trim($this->bookingCustomerPhone);
        $this->bookingCustomerName = trim($this->bookingCustomerName);

        $this->validate([
            'bookingCustomerPhone' => 'required|string|min:7|max:30',
            'bookingCustomerName' => 'required|string|min:2|max:150',
        ], [
            'bookingCustomerPhone.required' => 'يرجى إدخال رقم جوال العميل.',
            'bookingCustomerName.required' => 'يرجى إدخال اسم العميل.',
        ]);

        $customer = $this->bookingCustomerId
            ? Customer::find($this->bookingCustomerId)
            : Customer::where('phone', $this->bookingCustomerPhone)->first();

        if (!$customer) {
            do {
                $subNum = (string) rand(100000, 999999);
            } while (Customer::where('subscription_number', $subNum)->exists());

            $customer = Customer::create([
                'name' => $this->bookingCustomerName,
                'phone' => $this->bookingCustomerPhone,
                'gender' => $this->bookingCustomerGender ?: 'ذكر',
                'nationality' => 'سعودي',
                'subscription_number' => $subNum,
                'password' => Hash::make('123456'),
            ]);
        }

        if ($this->editingBookingId) {
            $booking = EventBooking::find($this->editingBookingId);
            if ($booking) {
                $booking->update([
                    'customer_id' => $customer->id,
                    'customer_name' => $this->bookingCustomerName,
                    'customer_phone' => $this->bookingCustomerPhone,
                    'gender' => $this->bookingCustomerGender === 'أنثى' ? 'female' : 'male',
                    'admin_notes' => trim($this->bookingNotes) !== '' ? trim($this->bookingNotes) : null,
                ]);
            }
            $this->showBookingModal = false;
            $this->editingBookingId = null;
            session()->flash('success', "تم تعديل حجز الكرسي ({$this->bookingChairLabel}) بنجاح!");
            $this->dispatch('statuses-updated');
            return;
        }

        EventBooking::create([
            'event_id' => $this->selectedEventId,
            'booking_date' => $this->selectedDate ?: now()->toDateString(),
            'customer_id' => $customer->id,
            'customer_name' => $this->bookingCustomerName,
            'customer_phone' => $this->bookingCustomerPhone,
            'gender' => $this->bookingCustomerGender === 'أنثى' ? 'female' : 'male',
            'table_id' => $this->bookingTableId,
            'table_number' => $this->bookingTableNumber,
            'chair_id' => $this->bookingChairId,
            'chair_number' => $this->bookingChairNumber,
            'status' => 'approved',
            'created_by' => Auth::id(),
            'admin_notes' => trim($this->bookingNotes) !== '' ? trim($this->bookingNotes) : null,
        ]);

        $this->showBookingModal = false;
        session()->flash('success', "تم حجز الكرسي ({$this->bookingChairLabel}) للعميل {$this->bookingCustomerName} بنجاح!");
        $this->dispatch('statuses-updated');
    }

    public function closeBookingModal(): void
    {
        $this->showBookingModal = false;
    }

    public function render()
    {
        $user = Auth::user();
        $isAdmin = $user && $user->hasRole('admin');
        $isReception = $user && $user->hasRole('reception_staff');
        $canAddDelete = $isAdmin; // Only Admin can add/delete tables & chairs on the map
        $canMoveEdit = $isAdmin;
        $canManageBookings = $user && $user->hasAnyRole(['admin', 'reception_staff']); // Add, edit, delete bookings
        $canBook = $user && $user->hasAnyRole(['admin', 'reception_staff', 'order_staff']);

        $statusData = TableMapService::computeStatusesAndCounts(
            $this->layout,
            $this->selectedDate ?: now()->toDateString(),
            $this->selectedEventId
        );

        $events = Event::where('is_ended', false)
            ->whereDate('event_date', '>=', now()->toDateString())
            ->orderBy('event_date')
            ->take(10)
            ->get();

        $layoutName = $isAdmin ? 'components.layouts.admin' : 'components.layouts.app';

        return view('livewire.admin.table-map-manager', [
            'publicUrl' => route('tables.map'),
            'isAdmin' => $isAdmin,
            'isReception' => $isReception,
            'canAddDelete' => $canAddDelete,
            'canMoveEdit' => $canMoveEdit,
            'canManageBookings' => $canManageBookings,
            'canBook' => $canBook,
            'chairStatuses' => $statusData['chairStatuses'],
            'chairBookings' => $statusData['chairBookings'] ?? [],
            'counts' => $statusData['counts'],
            'events' => $events,
        ])->layout($layoutName, ['title' => 'خريطة توزيع الطاولات']);
    }
}
