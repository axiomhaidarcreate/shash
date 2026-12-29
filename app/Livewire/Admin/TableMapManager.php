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
    public string $activeSection = 'صالة الحفلات';
    public bool $showAddSectionModal = false;
    public string $newSectionName = '';
    public string $selectedDate = '';
    public ?int $selectedEventId = null;

    // Customer Booking Modal (available to admin, reception_staff, order_staff)
    public bool $showBookingModal = false;
    public ?int $editingBookingId = null;
    public bool $isLiveOccupiedMode = false;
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

    // Table Bookings Picker Modal (when clicking a booked table with multiple bookings)
    public bool $showTableBookingsModal = false;
    public string $selectedTableModalLabel = '';
    public array $selectedTableBookingsList = [];

    public function mount(): void
    {
        $sections = TableMapService::getSections();
        $requested = trim((string) request()->query('section', ''));
        if ($requested !== '' && in_array($requested, $sections, true)) {
            $this->activeSection = $requested;
        } elseif (!in_array($this->activeSection, $sections, true) && !empty($sections)) {
            $this->activeSection = $sections[0];
        }

        $this->layout = TableMapService::getLayout($this->activeSection);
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

    public function switchSection(string $section): void
    {
        $this->activeSection = $section;
        $this->layout = TableMapService::getLayout($this->activeSection);
        $this->showBookingModal = false;
        $this->showTableBookingsModal = false;

        $statusData = TableMapService::computeStatusesAndCounts(
            $this->layout,
            $this->selectedDate ?: now()->toDateString(),
            $this->selectedEventId
        );

        $this->dispatch(
            'map-reset',
            layout: $this->layout,
            chairStatuses: $statusData['chairStatuses'],
            chairBookings: $statusData['chairBookings'] ?? [],
            tableStatuses: $statusData['tableStatuses'] ?? [],
            tableBookings: $statusData['tableBookings'] ?? []
        );
    }

    public function openAddSectionModal(): void
    {
        if (!Auth::user()?->hasRole('admin')) {
            return;
        }
        $this->newSectionName = '';
        $this->showAddSectionModal = true;
    }

    public function addNewSection(): void
    {
        if (!Auth::user()?->hasRole('admin')) {
            return;
        }

        $this->newSectionName = trim($this->newSectionName);
        $this->validate([
            'newSectionName' => 'required|string|min:2|max:100',
        ], [
            'newSectionName.required' => 'يرجى إدخال اسم الصالة.',
        ]);

        \App\Models\Section::firstOrCreate(['name' => $this->newSectionName]);
        $this->showAddSectionModal = false;
        $this->switchSection($this->newSectionName);
        session()->flash('success', "تمت إضافة الصالة «{$this->newSectionName}» بنجاح!");
    }

    public function createDbTableForMap(string $label): ?int
    {
        if (!Auth::user()?->hasRole('admin')) {
            return null;
        }
        $label = trim($label);
        if ($label === '') return null;

        $table = Table::firstOrCreate(
            ['section' => $this->activeSection, 'number' => $label],
            ['status' => 'empty', 'sort_order' => 999]
        );
        return $table->id;
    }

    public function createDbChairForMap(?int $tableId, string $tableLabel, string $chairNumber): array
    {
        if (!Auth::user()?->hasRole('admin')) {
            return ['table_id' => $tableId, 'chair_id' => null];
        }

        if (!$tableId && trim($tableLabel) !== '') {
            $tbl = Table::firstOrCreate(
                ['section' => $this->activeSection, 'number' => trim($tableLabel)],
                ['status' => 'empty', 'sort_order' => 999]
            );
            $tableId = $tbl->id;
        }

        $chairId = null;
        if ($tableId && trim($chairNumber) !== '') {
            $chair = Chair::firstOrCreate(
                ['table_id' => $tableId, 'number' => trim($chairNumber)],
                ['status' => 'empty', 'sort_order' => (int) $chairNumber]
            );
            $chairId = $chair->id;
        }

        return ['table_id' => $tableId, 'chair_id' => $chairId];
    }

    public function deleteDbTableForMap(?int $tableId, string $tableLabel = ''): void
    {
        if (!Auth::user()?->hasRole('admin')) {
            return;
        }
        $table = $tableId
            ? Table::find($tableId)
            : (trim($tableLabel) !== '' ? Table::where('section', $this->activeSection)->where('number', trim($tableLabel))->first() : null);

        if (!$table) {
            return;
        }

        try {
            Chair::where('table_id', $table->id)->delete();
            $table->delete();
        } catch (\Throwable $e) {
            // If referenced by historical orders/bookings, detach it from this section so it won't re-sync
            $table->update(['section' => '__archived_map__']);
        }
    }

    public function deleteDbChairForMap(?int $chairId): void
    {
        if (!Auth::user()?->hasRole('admin') || !$chairId) {
            return;
        }
        try {
            Chair::where('id', $chairId)->delete();
        } catch (\Throwable $e) {
            // Keep safe if referenced by historical orders
        }
    }

    public function updateMapChairDetails(?int $chairId, ?int $oldTableId, ?int $newTableId, string $newTableLabel, string $newChairNumber): array
    {
        if (!Auth::user()?->hasRole('admin')) {
            return ['chair_id' => $chairId, 'table_id' => $newTableId, 'label' => ''];
        }

        $newTableLabel = trim($newTableLabel);
        $newChairNumber = trim($newChairNumber);

        $targetTable = null;
        if ($newTableId) {
            $targetTable = Table::find($newTableId);
        }
        if (!$targetTable && $newTableLabel !== '') {
            $targetTable = Table::firstOrCreate(
                ['section' => $this->activeSection, 'number' => $newTableLabel],
                ['status' => 'empty', 'sort_order' => (int) $newTableLabel]
            );
        }

        $resolvedTableId = $targetTable ? $targetTable->id : $oldTableId;
        $resolvedTableLabel = $targetTable ? (string) $targetTable->number : $newTableLabel;
        $resolvedChairId = $chairId;

        if ($resolvedTableId && $newChairNumber !== '') {
            if ($chairId && ($chair = Chair::find($chairId))) {
                $chair->update([
                    'table_id' => $resolvedTableId,
                    'number' => $newChairNumber,
                    'sort_order' => is_numeric($newChairNumber) ? (int) $newChairNumber : $chair->sort_order,
                ]);
                $resolvedChairId = $chair->id;
            } else {
                $chair = Chair::firstOrCreate(
                    ['table_id' => $resolvedTableId, 'number' => $newChairNumber],
                    ['status' => 'empty', 'sort_order' => is_numeric($newChairNumber) ? (int) $newChairNumber : 999]
                );
                $resolvedChairId = $chair->id;
            }
        }

        $fullLabel = ($resolvedTableLabel !== '' && $newChairNumber !== '')
            ? ($resolvedTableLabel . '-' . $newChairNumber)
            : $newChairNumber;

        return [
            'chair_id' => $resolvedChairId,
            'table_id' => $resolvedTableId,
            'label' => $fullLabel,
        ];
    }

    public function updateMapTableDetails(?int $tableId, string $oldTableLabel, string $newTableLabel): array
    {
        if (!Auth::user()?->hasRole('admin')) {
            return ['table_id' => $tableId, 'label' => $newTableLabel];
        }

        $newTableLabel = trim($newTableLabel);
        $oldTableLabel = trim($oldTableLabel);
        if ($newTableLabel === '') {
            return ['table_id' => $tableId, 'label' => $oldTableLabel];
        }

        $table = $tableId
            ? Table::find($tableId)
            : ($oldTableLabel !== '' ? Table::where('section', $this->activeSection)->where('number', $oldTableLabel)->first() : null);

        if ($table) {
            $exists = Table::where('section', $table->section)
                ->where('number', $newTableLabel)
                ->where('id', '!=', $table->id)
                ->exists();
            if (!$exists) {
                $table->update([
                    'number' => $newTableLabel,
                    'sort_order' => is_numeric($newTableLabel) ? (int) $newTableLabel : $table->sort_order,
                ]);
            }
            $tableId = $table->id;
        } else {
            $table = Table::firstOrCreate(
                ['section' => $this->activeSection, 'number' => $newTableLabel],
                ['status' => 'empty', 'sort_order' => is_numeric($newTableLabel) ? (int) $newTableLabel : 999]
            );
            $tableId = $table->id;
        }

        return [
            'table_id' => $tableId,
            'label' => $newTableLabel,
        ];
    }

    public function saveLayout(array $layout): void
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole('admin')) {
            return;
        }

        TableMapService::saveLayout($layout, $this->activeSection);
        $this->layout = TableMapService::getLayout($this->activeSection);
        $this->dispatch('map-saved');
    }

    public function syncFromDatabase(?string $section = null): void
    {
        if (!Auth::user()?->hasRole('admin')) {
            return;
        }
        $target = $section ?: $this->activeSection;
        $synced = TableMapService::buildLayoutFromDatabase($target);
        TableMapService::saveLayout($synced, $target);
        $this->activeSection = $target;
        $this->layout = TableMapService::getLayout($target);

        $statusData = TableMapService::computeStatusesAndCounts(
            $this->layout,
            $this->selectedDate ?: now()->toDateString(),
            $this->selectedEventId
        );

        $this->dispatch(
            'map-reset',
            layout: $this->layout,
            chairStatuses: $statusData['chairStatuses'],
            chairBookings: $statusData['chairBookings'] ?? [],
            tableStatuses: $statusData['tableStatuses'] ?? [],
            tableBookings: $statusData['tableBookings'] ?? []
        );
    }

    public function resetToDefault(): array
    {
        $this->syncFromDatabase($this->activeSection);
        return $this->layout;
    }

    public function resetSectionStatuses(): void
    {
        if (!Auth::user()?->hasRole('admin')) {
            return;
        }

        $sectionTables = Table::where('section', $this->activeSection)->get();
        $tableIds = $sectionTables->pluck('id')->toArray();
        $tableNumbers = $sectionTables->pluck('number')->map(fn ($n) => (string) $n)->toArray();

        if (!empty($tableIds)) {
            Table::whereIn('id', $tableIds)->update(['status' => 'empty']);
            Chair::whereIn('table_id', $tableIds)->update(['status' => 'empty']);
        }

        $date = $this->selectedDate ?: now()->toDateString();
        $eventId = $this->selectedEventId;

        \App\Models\Setting::updateOrCreate(
            ['key' => 'table_map_reset_at_' . md5($this->activeSection)],
            ['value' => now()->toDateTimeString()]
        );

        $this->layout = TableMapService::getLayout($this->activeSection);
        $statusData = TableMapService::computeStatusesAndCounts(
            $this->layout,
            $date,
            $eventId
        );

        $this->dispatch(
            'map-reset',
            layout: $this->layout,
            chairStatuses: $statusData['chairStatuses'],
            chairBookings: $statusData['chairBookings'] ?? [],
            tableStatuses: $statusData['tableStatuses'] ?? [],
            tableBookings: $statusData['tableBookings'] ?? []
        );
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
            $tbl = Table::where('section', $this->activeSection)->where('number', $tableNumber)->first()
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
        $this->isLiveOccupiedMode = false;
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

    public function openBookingModalForTable(?int $tableId, string $label): void
    {
        if (!Auth::user()?->hasAnyRole(['admin', 'reception_staff', 'order_staff'])) {
            return;
        }

        $tableNumber = trim($label);
        if (!$tableId && $tableNumber !== '') {
            $tbl = Table::where('section', $this->activeSection)->where('number', $tableNumber)->first()
                ?? Table::where('number', $tableNumber)->first();
            if ($tbl) {
                $tableId = $tbl->id;
            }
        } elseif ($tableId && $tableNumber === '') {
            $tbl = Table::find($tableId);
            if ($tbl) {
                $tableNumber = (string) $tbl->number;
            }
        }

        $this->editingBookingId = null;
        $this->isLiveOccupiedMode = false;
        $this->bookingTableId = $tableId;
        $this->bookingTableNumber = $tableNumber;
        $this->bookingChairId = null;
        $this->bookingChairNumber = '';
        $this->bookingChairLabel = 'طاولة ' . ($tableNumber ?: $label);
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
        $this->isLiveOccupiedMode = false;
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

    public function openOccupiedChairModal(?int $chairId, ?int $tableId, string $label = '', string $guestName = '', string $notes = ''): void
    {
        if (!Auth::user()?->hasAnyRole(['admin', 'reception_staff'])) {
            return;
        }

        $tableNumber = '';
        $chairNumber = '';
        if (str_contains($label, '-')) {
            [$tableNumber, $chairNumber] = explode('-', $label, 2);
        }

        $this->editingBookingId = null;
        $this->isLiveOccupiedMode = true;
        $this->bookingTableId = $tableId;
        $this->bookingTableNumber = $tableNumber;
        $this->bookingChairId = $chairId;
        $this->bookingChairNumber = $chairNumber;
        $this->bookingChairLabel = $label ?: ($tableNumber . '-' . $chairNumber);
        $this->bookingCustomerPhone = '';
        $this->bookingCustomerName = $guestName;
        $this->bookingCustomerGender = 'ذكر';
        $this->bookingCustomerId = null;
        $this->foundCustomers = [];
        $this->bookingNotes = $notes;
        $this->showBookingModal = true;
    }

    public function deleteChairBooking(?int $bookingId = null): void
    {
        if (!Auth::user()?->hasAnyRole(['admin', 'reception_staff'])) {
            return;
        }

        $id = $bookingId ?: $this->editingBookingId;
        if ($id) {
            $booking = EventBooking::find($id);
            if ($booking) {
                $this->releaseBookingResources($booking);
                $booking->delete();
            }
        } elseif ($this->isLiveOccupiedMode && $this->bookingChairId) {
            $this->releaseOccupiedChair($this->bookingChairId, $this->bookingChairLabel);
            $this->showBookingModal = false;
            $this->isLiveOccupiedMode = false;
            return;
        }

        $this->showBookingModal = false;
        $this->editingBookingId = null;
        $this->isLiveOccupiedMode = false;
        session()->flash('success', 'تم حذف الحجز وتحرير الطاولة والكرسي بنجاح!');
        $this->dispatch('statuses-updated');
    }

    public function releaseOccupiedChair(?int $chairId, string $label = ''): void
    {
        if (!Auth::user()?->hasAnyRole(['admin', 'reception_staff'])) {
            return;
        }
        if ($chairId) {
            $chair = Chair::find($chairId);
            if ($chair) {
                $chair->update(['status' => 'empty']);
                if ($chair->table_id && !Chair::where('table_id', $chair->table_id)->where('status', '!=', 'empty')->exists()) {
                    Table::where('id', $chair->table_id)->update(['status' => 'empty']);
                }
            }
        }
        session()->flash('success', "تم تحرير الكرسي ({$label}) بنجاح!");
        $this->dispatch('statuses-updated');
    }

    private function releaseBookingResources(EventBooking $booking): void
    {
        if ($booking->chair_id) {
            Chair::where('id', $booking->chair_id)->update(['status' => 'empty']);
        } elseif ($booking->table_id && !$booking->chair_number) {
            Chair::where('table_id', $booking->table_id)->update(['status' => 'empty']);
        }
        if ($booking->table_id) {
            $hasOccupied = Chair::where('table_id', $booking->table_id)->where('status', '!=', 'empty')->exists();
            if (!$hasOccupied) {
                Table::where('id', $booking->table_id)->update(['status' => 'empty']);
            }
        }
    }

    public function openBookedTableModal(string $tableLabel, array $bookingsList): void
    {
        if (!Auth::user()?->hasAnyRole(['admin', 'reception_staff'])) {
            return;
        }
        if (count($bookingsList) === 1) {
            $b = $bookingsList[0];
            if (!empty($b['id'])) {
                $this->openBookedChairModal((int) $b['id'], (string) ($b['chair_label'] ?? $tableLabel));
            } else {
                $this->openOccupiedChairModal(
                    isset($b['chair_id']) ? (int) $b['chair_id'] : null,
                    isset($b['table_id']) ? (int) $b['table_id'] : null,
                    (string) ($b['chair_label'] ?? $tableLabel),
                    (string) ($b['customer_name'] ?? ''),
                    (string) ($b['admin_notes'] ?? '')
                );
            }
            return;
        }
        $this->selectedTableModalLabel = $tableLabel;
        $this->selectedTableBookingsList = $bookingsList;
        $this->showTableBookingsModal = true;
    }

    public function closeTableBookingsModal(): void
    {
        $this->showTableBookingsModal = false;
        $this->selectedTableBookingsList = [];
    }

    public function editBookingFromTableModal(?int $bookingId, string $chairLabel, ?int $chairId = null, ?int $tableId = null, string $guestName = '', string $notes = ''): void
    {
        $this->showTableBookingsModal = false;
        if ($bookingId) {
            $this->openBookedChairModal($bookingId, $chairLabel);
        } else {
            $this->openOccupiedChairModal($chairId, $tableId, $chairLabel, $guestName, $notes);
        }
    }

    public function deleteBookingFromTableModal(?int $bookingId, ?int $chairId = null): void
    {
        if (!Auth::user()?->hasAnyRole(['admin', 'reception_staff'])) {
            return;
        }
        if ($bookingId) {
            $b = EventBooking::find($bookingId);
            if ($b) {
                $this->releaseBookingResources($b);
                $b->delete();
            }
            $this->selectedTableBookingsList = array_values(array_filter(
                $this->selectedTableBookingsList,
                fn ($b) => (int) ($b['id'] ?? 0) !== $bookingId
            ));
        } elseif ($chairId) {
            $chair = Chair::find($chairId);
            if ($chair) {
                $chair->update(['status' => 'empty']);
                if ($chair->table_id && !Chair::where('table_id', $chair->table_id)->where('status', '!=', 'empty')->exists()) {
                    Table::where('id', $chair->table_id)->update(['status' => 'empty']);
                }
            }
            $this->selectedTableBookingsList = array_values(array_filter(
                $this->selectedTableBookingsList,
                fn ($b) => (int) ($b['chair_id'] ?? 0) !== $chairId
            ));
        }
        if (empty($this->selectedTableBookingsList)) {
            $this->showTableBookingsModal = false;
        }
        session()->flash('success', 'تم حذف الحجز وتحرير الكرسي بنجاح!');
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
            'sections' => TableMapService::getSections(),
            'activeSection' => $this->activeSection,
            'isAdmin' => $isAdmin,
            'isReception' => $isReception,
            'canAddDelete' => $canAddDelete,
            'canMoveEdit' => $canMoveEdit,
            'canManageBookings' => $canManageBookings,
            'canBook' => $canBook,
            'chairStatuses' => $statusData['chairStatuses'],
            'chairBookings' => $statusData['chairBookings'] ?? [],
            'tableStatuses' => $statusData['tableStatuses'] ?? [],
            'tableBookings' => $statusData['tableBookings'] ?? [],
            'counts' => $statusData['counts'],
            'events' => $events,
        ])->layout($layoutName, ['title' => 'خريطة توزيع الطاولات']);
    }
}
