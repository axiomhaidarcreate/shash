<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use App\Models\Table;
use App\Models\Chair;
use App\Models\Event;
use App\Models\EventBooking;
use App\Models\Customer;
use App\Models\SubscriptionPackage;
use App\Models\LoyaltyOffer;
use App\Models\MessageTemplate;
use App\Models\CustomerNotification;
use App\Models\ScheduledMessage;
use App\Models\Announcement;
use App\Services\MessagingService;
use App\Services\FirebasePushService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Carbon\Carbon;

#[Layout('components.layouts.admin')]
class TablesAndCustomersManager extends Component
{
    use WithPagination;

    // Active Tab: tables | customers | reports
    public $activeTab = 'tables';
    public string $mapSection = 'صالة الحفلات';

    // ==================== TAB 1: TABLES & BOOKINGS ====================
    public $filterDate = '';
    public $filterEventId = '';
    public $filterStatus = ''; // all, available, partial, full, not_transferred, transferred, approved
    public $searchBooking = '';

    // Smart Booking Modal
    public $isBookingModalOpen = false;
    public $editingBookingId = null;
    public $bookingTableId = '';
    public $bookingChairIds = []; // Support single or multiple chairs
    public $bookingEventId = '';
    public $bookingDate = '';
    public $bookingCustomerPhone = '';
    public $bookingCustomerName = '';
    public $bookingCustomerGender = 'ذكر';
    public $bookingCustomerNationality = 'سعودي';
    public $bookingCustomerId = null;
    public $saveAsNewCustomer = true;
    public $bookingNotes = '';
    public $foundCustomers = [];

    // Booking Detail Modal
    public $isDetailModalOpen = false;
    public $detailBooking = null;

    // ==================== TAB 2: CUSTOMERS, PACKAGES, ADS, REMINDERS ====================
    public $customerSearch = '';
    public $customerSubFilter = '';

    // Customer Add/Edit Modal
    public $isCustomerModalOpen = false;
    public $cust_id = null;
    public $cust_name = '';
    public $cust_phone = '';
    public $cust_password = '';
    public $cust_gender = 'ذكر';
    public $cust_nationality = 'سعودي';
    public $cust_subscription_number = '';
    public $cust_package_id = '';
    public $cust_start_date = '';
    public $cust_loyalty_offer_id = '';

    // Package Creation Modal
    public $isPackageModalOpen = false;
    public $pkg_name = '';
    public $pkg_price = '';
    public $pkg_duration_days = 30;
    public $pkg_daily_limit = 1;
    public $pkg_description = '';

    // Extend / Assign Package Modal
    public $isAssignPkgModalOpen = false;
    public $assignCustId = null;
    public $assignPkgId = '';
    public $assignDays = 30;

    // Broadcast / Ad Modal
    public $isAdModalOpen = false;
    public $ad_title = '';
    public $ad_content = '';
    public $ad_target = 'all'; // all, subscribed, event, loyalty
    public $ad_event_id = '';
    public $ad_publish_to_app = true;
    public $ad_pin = false;

    // Reminder Modal
    public $isReminderModalOpen = false;
    public $rem_customer_id = null;
    public $rem_target = 'single'; // single, all, subscribed
    public $rem_title = 'تذكير من مارس لاونج';
    public $rem_message = '';
    public $rem_schedule_at = ''; // empty = send now, else schedule

    // ==================== TAB 3: REPORTS ====================
    public $reportMode = 'summary'; // summary | individual
    public $reportDateFrom = '';
    public $reportDateTo = '';
    public $reportEventId = '';
    public $reportStatus = '';
    public $individualCustomerId = '';
    public $individualSearch = '';

    public function mount()
    {
        $this->filterDate = now()->format('Y-m-d');
        $this->bookingDate = now()->format('Y-m-d');
        $this->reportDateFrom = now()->startOfMonth()->format('Y-m-d');
        $this->reportDateTo = now()->endOfMonth()->format('Y-m-d');
    }

    public function switchMapSection(string $section): void
    {
        $this->mapSection = $section;
    }

    public function setTab($tab)
    {
        $this->activeTab = $tab;
        $this->resetPage();
    }

    // ==================== BOOKING LOGIC ====================

    public function updatedBookingCustomerPhone($value)
    {
        $clean = trim($value);
        if (strlen($clean) >= 3) {
            $this->foundCustomers = Customer::where('phone', 'like', "%{$clean}%")
                ->orWhere('name', 'like', "%{$clean}%")
                ->limit(5)
                ->get()
                ->toArray();

            $exact = Customer::where('phone', $clean)->first();
            if ($exact) {
                $this->selectExistingCustomer($exact->id);
            } else {
                $this->bookingCustomerId = null;
            }
        } else {
            $this->foundCustomers = [];
            $this->bookingCustomerId = null;
        }
    }

    public function selectExistingCustomer($customerId)
    {
        $customer = Customer::find($customerId);
        if ($customer) {
            $this->bookingCustomerId = $customer->id;
            $this->bookingCustomerName = $customer->name;
            $this->bookingCustomerPhone = $customer->phone;
            $this->bookingCustomerGender = $customer->gender ?? 'ذكر';
            $this->bookingCustomerNationality = $customer->nationality ?? 'سعودي';
            $this->saveAsNewCustomer = false;
            $this->foundCustomers = [];
        }
    }

    public function openBookModal($tableId = '', $chairId = '', $label = '')
    {
        if (!Auth::user()?->hasAnyRole(['admin', 'reception_staff', 'tables_customers_staff', 'order_staff'])) {
            return;
        }

        $this->resetBookingForm();

        $tNumFromLabel = $label !== ''
            ? (str_contains($label, '-') ? trim(explode('-', $label, 2)[0]) : trim($label))
            : '';
        $cNumFromLabel = ($label !== '' && str_contains($label, '-'))
            ? trim(explode('-', $label, 2)[1])
            : '';

        // If the clicked map label does not match the linked table's DB number (e.g. table was renamed to an existing number like 50),
        // prefer the table in this section whose DB number matches the clicked map label.
        if ($tableId && $tNumFromLabel !== '') {
            $tblCheck = Table::find((int) $tableId);
            if ($tblCheck && (string) $tblCheck->number !== $tNumFromLabel) {
                $matchingTbl = Table::where('section', $this->mapSection ?: $tblCheck->section)
                    ->where('number', $tNumFromLabel)
                    ->first();
                if ($matchingTbl) {
                    $tableId = $matchingTbl->id;
                    if ($cNumFromLabel !== '') {
                        $matchingCh = Chair::where('table_id', $tableId)->where('number', $cNumFromLabel)->first();
                        $chairId = $matchingCh ? $matchingCh->id : '';
                    }
                } else {
                    $tblCheck->update(['number' => $tNumFromLabel]);
                }
            }
        }

        if ((!$tableId || !$chairId) && $label !== '') {
            if (str_contains($label, '-')) {
                if (!$tableId) {
                    $tbl = Table::where('section', $this->mapSection)->where('number', $tNumFromLabel)->first()
                        ?? Table::where('number', $tNumFromLabel)->first();
                    if ($tbl) $tableId = $tbl->id;
                }
                if (!$chairId && $tableId && $cNumFromLabel !== '') {
                    $ch = Chair::where('table_id', $tableId)->where('number', $cNumFromLabel)->first();
                    if ($ch) $chairId = $ch->id;
                }
            } elseif (!$tableId && $tNumFromLabel !== '') {
                $tbl = Table::where('section', $this->mapSection)->where('number', $tNumFromLabel)->first()
                    ?? Table::where('number', $tNumFromLabel)->first();
                if (!$tbl) {
                    $tbl = Table::create([
                        'section' => $this->mapSection ?: 'صالة الحفلات',
                        'number' => $tNumFromLabel,
                        'status' => 'empty',
                        'sort_order' => is_numeric($tNumFromLabel) ? (int) $tNumFromLabel : 999,
                    ]);
                }
                if ($tbl) $tableId = $tbl->id;
            }
        }

        $this->bookingTableId = $tableId ? (string)$tableId : '';
        if ($chairId) {
            $this->bookingChairIds = [(string)$chairId];
        }
        $this->bookingDate = $this->filterDate ?: now()->format('Y-m-d');
        $this->bookingEventId = ($this->filterEventId && $this->filterEventId !== 'none') ? $this->filterEventId : '';
        $this->isBookingModalOpen = true;
    }

    public function openEditBooking($bookingId)
    {
        if (!Auth::user()?->hasAnyRole(['admin', 'reception_staff', 'tables_customers_staff'])) {
            $this->dispatch('notify', ['message' => 'صلاحية التعديل متاحة للإدارة والاستقبال فقط.', 'type' => 'error']);
            return;
        }
        $booking = EventBooking::find($bookingId);
        if (!$booking) return;

        $this->resetBookingForm();
        $this->editingBookingId = $booking->id;
        $this->bookingTableId = (string)($booking->table_id ?? '');
        $this->bookingChairIds = $booking->chair_id ? [(string)$booking->chair_id] : [];
        $this->bookingEventId = (string)($booking->event_id ?? '');
        $this->bookingDate = $booking->booking_date ?: ($booking->event?->event_date ?? now()->format('Y-m-d'));
        $this->bookingCustomerPhone = $booking->customer_phone;
        $this->bookingCustomerName = $booking->customer_name;
        $this->bookingCustomerGender = $booking->gender ?? 'ذكر';
        $this->bookingCustomerId = $booking->customer_id;
        $this->bookingNotes = $booking->admin_notes ?? '';
        $this->saveAsNewCustomer = false;

        $this->isDetailModalOpen = false;
        $this->isBookingModalOpen = true;
    }

    public function updatedBookingTableId()
    {
        $this->bookingChairIds = [];
    }

    private function resetBookingForm()
    {
        $this->editingBookingId = null;
        $this->bookingTableId = '';
        $this->bookingChairIds = [];
        $this->bookingEventId = '';
        $this->bookingDate = now()->format('Y-m-d');
        $this->bookingCustomerPhone = '';
        $this->bookingCustomerName = '';
        $this->bookingCustomerGender = 'ذكر';
        $this->bookingCustomerNationality = 'سعودي';
        $this->bookingCustomerId = null;
        $this->saveAsNewCustomer = true;
        $this->bookingNotes = '';
        $this->foundCustomers = [];
    }

    public function saveBooking($transferNow = false)
    {
        $this->validate([
            'bookingTableId' => 'required|exists:tables,id',
            'bookingChairIds' => 'required|array|min:1',
            'bookingCustomerName' => 'required|string|max:255',
            'bookingCustomerPhone' => 'required|string|max:50',
            'bookingDate' => 'nullable|date',
        ], [
            'bookingTableId.required' => 'يرجى اختيار الطاولة',
            'bookingChairIds.required' => 'يرجى اختيار كرسي واحد على الأقل',
            'bookingChairIds.min' => 'يرجى اختيار كرسي واحد على الأقل',
            'bookingCustomerName.required' => 'اسم العميل مطلوب',
            'bookingCustomerPhone.required' => 'رقم جوال العميل مطلوب',
        ]);

        // 1. Resolve or create customer in unified `customers` table
        $customer = null;
        if ($this->bookingCustomerId) {
            $customer = Customer::find($this->bookingCustomerId);
        } elseif ($this->bookingCustomerPhone) {
            $customer = Customer::where('phone', trim($this->bookingCustomerPhone))->first();
        }

        if (!$customer && $this->saveAsNewCustomer) {
            do {
                $subNum = 'CUST-' . mt_rand(10000, 99999);
            } while (Customer::where('subscription_number', $subNum)->exists());

            $customer = Customer::create([
                'name' => trim($this->bookingCustomerName),
                'phone' => trim($this->bookingCustomerPhone),
                'gender' => $this->bookingCustomerGender ?: 'ذكر',
                'nationality' => $this->bookingCustomerNationality ?: 'سعودي',
                'subscription_number' => $subNum,
                'password' => Hash::make('123456'),
            ]);
        }

        $table = Table::find($this->bookingTableId);
        $eventId = $this->bookingEventId ?: null;
        $effectiveDate = $this->bookingDate ?: ($eventId ? Event::find($eventId)?->event_date : now()->format('Y-m-d'));

        if ($this->editingBookingId) {
            $booking = EventBooking::find($this->editingBookingId);
            $chair = Chair::find($this->bookingChairIds[0]);
            if ($booking && $chair) {
                $updateData = [
                    'event_id' => $eventId,
                    'booking_date' => $effectiveDate,
                    'customer_id' => $customer?->id,
                    'customer_name' => trim($this->bookingCustomerName),
                    'customer_phone' => trim($this->bookingCustomerPhone),
                    'gender' => $this->bookingCustomerGender,
                    'table_id' => $table->id,
                    'table_number' => $table->number,
                    'chair_id' => $chair->id,
                    'chair_number' => $chair->number,
                    'admin_notes' => $this->bookingNotes ?: null,
                ];
                if ($transferNow) {
                    $updateData['transferred_to_reception'] = true;
                    $updateData['transferred_at'] = now();
                    $updateData['status'] = 'pending';
                }
                $booking->update($updateData);
            }
            $this->isBookingModalOpen = false;
            $this->dispatch('notify', ['message' => $transferNow ? 'تم تحديث الحجز وتحويله لموظف الاستقبال!' : 'تم تحديث الحجز بنجاح!', 'type' => 'success']);
            return;
        }

        // Create booking(s) for each selected chair
        $createdCount = 0;
        $bookedChairNumbers = [];
        foreach ($this->bookingChairIds as $chairId) {
            $chair = Chair::find($chairId);
            if (!$chair) continue;

            EventBooking::create([
                'event_id' => $eventId,
                'booking_date' => $effectiveDate,
                'customer_id' => $customer?->id,
                'customer_name' => trim($this->bookingCustomerName),
                'customer_phone' => trim($this->bookingCustomerPhone),
                'gender' => $this->bookingCustomerGender,
                'table_id' => $table->id,
                'table_number' => $table->number,
                'chair_id' => $chair->id,
                'chair_number' => $chair->number,
                'status' => 'pending',
                'transferred_to_reception' => (bool)$transferNow,
                'transferred_at' => $transferNow ? now() : null,
                'created_by' => Auth::id(),
                'admin_notes' => $this->bookingNotes ?: null,
            ]);
            $bookedChairNumbers[] = $chair->number;
            $createdCount++;
        }

        // Send classy WhatsApp confirmation message automatically to customer
        if ($createdCount > 0 && !empty(trim($this->bookingCustomerPhone))) {
            try {
                $custName = trim($this->bookingCustomerName);
                $chairsText = implode('، ', $bookedChairNumbers);
                $eventObj = $eventId ? Event::find($eventId) : null;
                $eventTitle = $eventObj?->title;
                $targetDate = $effectiveDate ?: ($eventObj?->event_date ? $eventObj->event_date->format('Y-m-d') : null);

                $artistNames = \App\Models\ArtistBooking::with('artist')
                    ->whereNotNull('artist_id')
                    ->where('status', '!=', 'cancelled')
                    ->where(function ($q) use ($eventId, $targetDate) {
                        if ($eventId && $targetDate) {
                            $q->where('event_id', $eventId)
                              ->orWhereDate('booking_date', $targetDate);
                        } elseif ($eventId) {
                            $q->where('event_id', $eventId);
                        } elseif ($targetDate) {
                            $q->whereDate('booking_date', $targetDate);
                        }
                    })
                    ->get()
                    ->map(fn ($ab) => trim((string) ($ab->artist?->stage_name ?: $ab->artist?->real_name ?: '')))
                    ->filter()
                    ->unique()
                    ->values()
                    ->toArray();

                $waMsg = "أهلاً بك ضيفنا الكريم *{$custName}* ✨\n\n"
                    . "يسعدنا تأكيد حجزك لدينا بكل سرور:\n"
                    . "🪑 *رقم الطاولة:* {$table->number}\n"
                    . "💺 *رقم الكرسي:* {$chairsText}\n"
                    . ($targetDate ? "📅 *التاريخ:* {$targetDate}\n" : '')
                    . ($eventTitle ? "🎶 *الحفلة:* {$eventTitle}\n" : '')
                    . (!empty($artistNames) ? "🎤 *نجوم الحفلة:* " . implode('، ', $artistNames) . "\n" : '')
                    . "\nنتشرف بحضورك ونتمنى لك أمسية رائعة وممتعة معنا 💛";

                MessagingService::send(trim($this->bookingCustomerPhone), $waMsg);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Auto WhatsApp booking confirmation failed: ' . $e->getMessage());
            }
        }

        $this->isBookingModalOpen = false;
        $msg = $transferNow
            ? "تم حجز {$createdCount} كرسي وتحويل الطلب لموظف الاستقبال بنجاح!"
            : "تم حجز {$createdCount} كرسي بنجاح (يمكنك تحويلها للاستقبال لاحقاً).";
        $this->dispatch('notify', ['message' => $msg, 'type' => 'success']);
    }

    public $occupiedPopupLabel = '';
    public $occupiedPopupGuestName = '';
    public $isOccupiedPopupOpen = false;

    public function openOccupiedPopup(string $label, string $guestName): void
    {
        $this->occupiedPopupLabel = $label;
        $this->occupiedPopupGuestName = $guestName ?: 'كرسي مشغول';
        $this->isOccupiedPopupOpen = true;
    }

    public function openDetailModal($bookingId)
    {
        $this->detailBooking = EventBooking::with(['event', 'customer', 'table'])->find($bookingId);
        if ($this->detailBooking) {
            $this->isDetailModalOpen = true;
        }
    }

    public function transferToReception($bookingId)
    {
        $booking = EventBooking::find($bookingId);
        if ($booking) {
            $booking->update([
                'transferred_to_reception' => true,
                'transferred_at' => now(),
                'status' => 'pending',
            ]);
            if ($this->detailBooking && $this->detailBooking->id == $bookingId) {
                $this->detailBooking = $booking->fresh(['event', 'customer', 'table']);
            }
            $this->dispatch('notify', ['message' => 'تم تحويل الحجز إلى موظف الاستقبال للموافقة والاعتماد!', 'type' => 'success']);
        }
    }

    public function transferTableToReception($tableId)
    {
        $query = $this->scopedBookingsQuery()
            ->where('table_id', $tableId)
            ->where('transferred_to_reception', false);

        $count = $query->count();
        if ($count === 0) {
            $this->dispatch('notify', ['message' => 'لا توجد حجوزات غير محولة على هذه الطاولة.', 'type' => 'info']);
            return;
        }

        $query->update([
            'transferred_to_reception' => true,
            'transferred_at' => now(),
            'status' => 'pending',
        ]);

        $this->dispatch('notify', ['message' => "تم تحويل {$count} حجز من الطاولة إلى موظف الاستقبال!", 'type' => 'success']);
    }

    public $isRejectModalOpen = false;
    public $rejectTargetBookingId = null;
    public $rejectTargetType = 'booking'; // 'booking' | 'order'
    public $rejectionReasonInput = '';

    public function approveBooking($bookingId)
    {
        if (!Auth::user()?->hasAnyRole(['admin', 'reception_staff', 'tables_customers_staff'])) {
            $this->dispatch('notify', ['message' => 'لا تملك صلاحية الموافقة على الحجوزات.', 'type' => 'error']);
            return;
        }
        $booking = EventBooking::with('event')->find($bookingId);
        if ($booking) {
            $booking->update([
                'status' => 'approved',
                'transferred_to_reception' => true,
            ]);

            if (!empty($booking->customer_phone)) {
                try {
                    $arrivalTime = trim((string) ($booking->arrival_time ?? ''));
                    if ($arrivalTime === '' && preg_match('/الوقت المتوقع للوصول:\s*([^|]+)/u', (string)($booking->admin_notes ?? ''), $m2)) {
                        $arrivalTime = trim($m2[1]);
                    }

                    $targetDate = $booking->booking_date ?: ($booking->event?->event_date ? $booking->event->event_date->format('Y-m-d') : null);
                    $eventId = $booking->event_id;
                    $eventTime = $booking->event?->event_time ? trim((string)$booking->event->event_time) : '';

                    $artistNames = \App\Models\ArtistBooking::with('artist')
                        ->whereNotNull('artist_id')
                        ->where('status', '!=', 'cancelled')
                        ->where(function ($q) use ($eventId, $targetDate) {
                            if ($eventId && $targetDate) {
                                $q->where('event_id', $eventId)
                                  ->orWhereDate('booking_date', $targetDate);
                            } elseif ($eventId) {
                                $q->where('event_id', $eventId);
                            } elseif ($targetDate) {
                                $q->whereDate('booking_date', $targetDate);
                            }
                        })
                        ->get()
                        ->map(fn ($ab) => trim((string) ($ab->artist?->stage_name ?: $ab->artist?->real_name ?: '')))
                        ->filter()
                        ->unique()
                        ->values()
                        ->toArray();

                    $waMsg = "أهلاً وسهلاً ضيفنا العزيز *{$booking->customer_name}* 🌟\n\n"
                        . "يسعدنا إبلاغك بأنه تم *تأكيد والموافقة على حجز الطاولة* بنجاح 🎉\n\n"
                        . ($booking->table_number ? "🪑 *رقم الطاولة:* {$booking->table_number}\n" : '')
                        . ($booking->chair_number ? "💺 *رقم الكرسي:* {$booking->chair_number}\n" : '')
                        . ($targetDate ? "📅 *التاريخ:* {$targetDate}\n" : '')
                        . ($booking->event?->title ? "🎶 *الحفلة:* {$booking->event->title}\n" : '')
                        . ($eventTime !== '' ? "🕒 *موعد الحفلة:* {$eventTime}\n" : '')
                        . (!empty($artistNames) ? "🎤 *نجوم الحفلة:* " . implode('، ', $artistNames) . "\n" : '')
                        . ($arrivalTime !== '' ? "⏰ *الوقت المتوقع للوصول:* {$arrivalTime}\n" : '')
                        . "\nنحن بانتظارك ونتشرف بخدمتك لقضاء أجمل الأوقات معنا 💛✨";

                    MessagingService::send(trim($booking->customer_phone), $waMsg);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::warning('WhatsApp approval message failed: ' . $e->getMessage());
                }
            }

            if ($this->detailBooking && $this->detailBooking->id == $bookingId) {
                $this->detailBooking = $booking->fresh(['event', 'customer', 'table']);
            }
            $this->dispatch('notify', ['message' => 'تمت الموافقة على الحجز وإرسال رسالة التأكيد للعميل بنجاح!', 'type' => 'success']);
        }
    }

    public function approveBookingOrder($bookingId)
    {
        if (!Auth::user()?->hasAnyRole(['admin', 'reception_staff', 'tables_customers_staff'])) {
            $this->dispatch('notify', ['message' => 'لا تملك صلاحية الموافقة على الطلبات.', 'type' => 'error']);
            return;
        }
        $booking = EventBooking::with('event')->find($bookingId);
        if (!$booking) return;

        $booking->update(['order_status' => 'approved']);

        if (!empty($booking->customer_phone)) {
            try {
                $orderText = trim((string)($booking->order_text ?? ''));
                $arrivalTime = trim((string)($booking->arrival_time ?? ''));

                $waMsg = "أهلاً بك ضيفنا الكريم *{$booking->customer_name}* ✨\n\n"
                    . "✅ تم *تأكيد والموافقة على طلبك المسبق* بنجاح وسنجهزه لك قبل وصولك:\n"
                    . ($orderText !== '' ? "📝 *الطلب:* {$orderText}\n" : '')
                    . ($booking->table_number ? "🪑 *الطاولة:* {$booking->table_number}" . ($booking->chair_number ? " / كرسي {$booking->chair_number}" : '') . "\n" : '')
                    . ($arrivalTime !== '' ? "⏰ *الوقت المتوقع للوصول:* {$arrivalTime}\n" : '')
                    . "\nيسعدنا تجهيز طلبك بأفضل جودة 💛";

                MessagingService::send(trim($booking->customer_phone), $waMsg);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('WhatsApp order approval message failed: ' . $e->getMessage());
            }
        }

        if ($this->detailBooking && $this->detailBooking->id == $bookingId) {
            $this->detailBooking = $booking->fresh(['event', 'customer', 'table']);
        }
        $this->dispatch('notify', ['message' => 'تمت الموافقة على الطلب وإرسال رسالة واتساب للعميل!', 'type' => 'success']);
    }

    public function openRejectModal($bookingId, string $type = 'booking')
    {
        if (!Auth::user()?->hasAnyRole(['admin', 'reception_staff', 'tables_customers_staff'])) {
            $this->dispatch('notify', ['message' => 'لا تملك صلاحية الرفض.', 'type' => 'error']);
            return;
        }
        $this->rejectTargetBookingId = $bookingId;
        $this->rejectTargetType = $type;
        $this->rejectionReasonInput = '';
        $this->isRejectModalOpen = true;
    }

    public function confirmRejectWithReason()
    {
        $this->validate([
            'rejectionReasonInput' => 'required|string|min:2|max:500',
        ], [
            'rejectionReasonInput.required' => 'يرجى كتابة سبب الرفض لإرساله للعميل.',
        ]);

        $booking = EventBooking::find($this->rejectTargetBookingId);
        if (!$booking) {
            $this->isRejectModalOpen = false;
            return;
        }

        $reason = trim($this->rejectionReasonInput);

        if ($this->rejectTargetType === 'order') {
            $booking->update([
                'order_status' => 'rejected',
                'rejection_reason' => $reason,
            ]);
            if (!empty($booking->customer_phone)) {
                try {
                    $waMsg = "أهلاً بك ضيفنا الكريم *{$booking->customer_name}*\n\n"
                        . "نعتذر منك، لم يتم قبول طلبك المسبق وذلك للسبب التالي:\n"
                        . "📌 *سبب الرفض:* {$reason}\n\n"
                        . "نسعد بخدمتك دائماً ونتشرف بتواصلك معنا 💛";
                    MessagingService::send(trim($booking->customer_phone), $waMsg);
                } catch (\Throwable $e) {}
            }
            $this->dispatch('notify', ['message' => 'تم رفض الطلب وإرسال سبب الرفض للعميل.', 'type' => 'info']);
        } else {
            $booking->update([
                'status' => 'rejected',
                'rejection_reason' => $reason,
            ]);
            if ($booking->chair_id) {
                Chair::where('id', $booking->chair_id)->update(['status' => 'empty']);
            }
            if (!empty($booking->customer_phone)) {
                try {
                    $waMsg = "أهلاً بك ضيفنا الكريم *{$booking->customer_name}*\n\n"
                        . "نعتذر منك، لم يتم تأكيد حجزك وذلك للسبب التالي:\n"
                        . "📌 *سبب الرفض:* {$reason}\n\n"
                        . "نسعد بخدمتك في مناسبات قادمة بإذن الله 💛";
                    MessagingService::send(trim($booking->customer_phone), $waMsg);
                } catch (\Throwable $e) {}
            }
            if ($this->detailBooking && $this->detailBooking->id == $booking->id) {
                $this->isDetailModalOpen = false;
                $this->detailBooking = null;
            }
            $this->dispatch('notify', ['message' => 'تم رفض الحجز وإرسال سبب الرفض للعميل.', 'type' => 'info']);
        }

        $this->isRejectModalOpen = false;
        $this->rejectTargetBookingId = null;
        $this->rejectionReasonInput = '';
    }

    public function rejectBooking($bookingId)
    {
        $this->openRejectModal($bookingId, 'booking');
    }

    public function cancelBooking($bookingId)
    {
        if (!Auth::user()?->hasAnyRole(['admin', 'reception_staff', 'tables_customers_staff'])) {
            $this->dispatch('notify', ['message' => 'لا تملك صلاحية حذف الحجوزات.', 'type' => 'error']);
            return;
        }
        $booking = EventBooking::find($bookingId);
        if ($booking) {
            if ($booking->chair_id) {
                Chair::where('id', $booking->chair_id)->update(['status' => 'empty']);
            }
            if ($booking->table_id && !Chair::where('table_id', $booking->table_id)->where('status', '!=', 'empty')->exists()) {
                Table::where('id', $booking->table_id)->update(['status' => 'empty']);
            }
            $booking->delete();
            $this->isDetailModalOpen = false;
            $this->detailBooking = null;
            $this->dispatch('notify', ['message' => 'تم إلغاء الحجز وتحرير الكرسي بنجاح.', 'type' => 'success']);
        }
    }

    // ==================== TAB 2: CUSTOMERS, PACKAGES, ADS, REMINDERS ====================

    public function openCustomerModal($id = null)
    {
        if ($id) {
            $c = Customer::findOrFail($id);
            $this->cust_id = $c->id;
            $this->cust_name = $c->name;
            $this->cust_phone = $c->phone;
            $this->cust_gender = $c->gender ?? 'ذكر';
            $this->cust_nationality = $c->nationality ?? 'سعودي';
            $this->cust_subscription_number = $c->subscription_number;
            $this->cust_package_id = $c->subscription_package_id ?? '';
            $this->cust_start_date = $c->subscription_start_date ?? '';
            $this->cust_loyalty_offer_id = $c->loyalty_offer_id ?? '';
            $this->cust_password = '';
        } else {
            $this->cust_id = null;
            $this->cust_name = '';
            $this->cust_phone = '';
            $this->cust_password = '';
            $this->cust_gender = 'ذكر';
            $this->cust_nationality = 'سعودي';
            do {
                $num = 'CUST-' . mt_rand(10000, 99999);
            } while (Customer::where('subscription_number', $num)->exists());
            $this->cust_subscription_number = $num;
            $this->cust_package_id = '';
            $this->cust_start_date = now()->format('Y-m-d');
            $this->cust_loyalty_offer_id = '';
        }
        $this->isCustomerModalOpen = true;
    }

    public function saveCustomer()
    {
        $this->validate([
            'cust_name' => 'required|string|max:255',
            'cust_phone' => 'required|string|unique:customers,phone,' . $this->cust_id,
            'cust_subscription_number' => 'required|string|unique:customers,subscription_number,' . $this->cust_id,
            'cust_password' => $this->cust_id ? 'nullable|min:6' : 'nullable|min:6',
        ]);

        $data = [
            'name' => $this->cust_name,
            'phone' => $this->cust_phone,
            'gender' => $this->cust_gender ?: 'ذكر',
            'nationality' => $this->cust_nationality ?: 'سعودي',
            'subscription_number' => $this->cust_subscription_number,
            'loyalty_offer_id' => $this->cust_loyalty_offer_id ?: null,
            'subscription_package_id' => $this->cust_package_id ?: null,
        ];

        if ($this->cust_password) {
            $data['password'] = Hash::make($this->cust_password);
        } elseif (!$this->cust_id) {
            $data['password'] = Hash::make('123456');
        }

        if ($this->cust_package_id) {
            $pkg = SubscriptionPackage::find($this->cust_package_id);
            if ($pkg) {
                $start = $this->cust_start_date ? Carbon::parse($this->cust_start_date) : now();
                $data['subscription_start_date'] = $start->format('Y-m-d');
                $data['subscription_end_date'] = $start->copy()->addDays($pkg->duration_days)->format('Y-m-d');
            }
        }

        Customer::updateOrCreate(['id' => $this->cust_id], $data);
        $this->isCustomerModalOpen = false;
        $this->dispatch('notify', ['message' => 'تم حفظ بيانات العميل في قاعدة البيانات بنجاح!', 'type' => 'success']);
    }

    public function deleteCustomer($id)
    {
        Customer::find($id)?->delete();
        $this->dispatch('notify', ['message' => 'تم حذف العميل بنجاح.', 'type' => 'success']);
    }

    public function openPackageModal()
    {
        $this->pkg_name = '';
        $this->pkg_price = '';
        $this->pkg_duration_days = 30;
        $this->pkg_daily_limit = 1;
        $this->pkg_description = '';
        $this->isPackageModalOpen = true;
    }

    public function savePackage()
    {
        $this->validate([
            'pkg_name' => 'required|string|max:255',
            'pkg_price' => 'required|numeric|min:0',
            'pkg_duration_days' => 'required|integer|min:1',
            'pkg_daily_limit' => 'required|integer|min:1',
        ]);

        SubscriptionPackage::create([
            'name' => $this->pkg_name,
            'price' => $this->pkg_price,
            'duration_days' => $this->pkg_duration_days,
            'daily_limit' => $this->pkg_daily_limit,
            'description' => $this->pkg_description ?: null,
            'is_active' => true,
        ]);

        $this->isPackageModalOpen = false;
        $this->dispatch('notify', ['message' => 'تم إضافة باقة الاشتراك بنجاح!', 'type' => 'success']);
    }

    public function openAssignPackageModal($customerId)
    {
        $c = Customer::find($customerId);
        if (!$c) return;
        $this->assignCustId = $c->id;
        $this->assignPkgId = $c->subscription_package_id ?? '';
        $this->assignDays = 30;
        $this->isAssignPkgModalOpen = true;
    }

    public function saveAssignPackage()
    {
        $this->validate([
            'assignPkgId' => 'required|exists:subscription_packages,id',
        ]);

        $customer = Customer::find($this->assignCustId);
        $pkg = SubscriptionPackage::find($this->assignPkgId);
        if ($customer && $pkg) {
            $start = now();
            $days = $this->assignDays > 0 ? (int)$this->assignDays : (int)$pkg->duration_days;
            $customer->update([
                'subscription_package_id' => $pkg->id,
                'subscription_start_date' => $start->toDateString(),
                'subscription_end_date' => $start->copy()->addDays($days)->toDateString(),
                'daily_subscription_usage_count' => 0,
            ]);
            $this->isAssignPkgModalOpen = false;
            $this->dispatch('notify', ['message' => 'تم تفعيل/تمديد باقة العميل بنجاح!', 'type' => 'success']);
        }
    }

    public function openAdModal()
    {
        $this->ad_title = '';
        $this->ad_content = '';
        $this->ad_target = 'all';
        $this->ad_event_id = '';
        $this->ad_publish_to_app = true;
        $this->ad_pin = false;
        $this->isAdModalOpen = true;
    }

    public function publishAd()
    {
        $this->validate([
            'ad_title' => 'required|string|max:255',
            'ad_content' => 'required|string',
        ], [
            'ad_title.required' => 'عنوان الإعلان مطلوب',
            'ad_content.required' => 'محتوى الإعلان مطلوب',
        ]);

        if ($this->ad_publish_to_app) {
            Announcement::create([
                'title' => $this->ad_title,
                'title_ar' => $this->ad_title,
                'body' => $this->ad_content,
                'body_ar' => $this->ad_content,
                'is_pinned' => (bool)$this->ad_pin,
                'published_by' => Auth::id(),
                'published_at' => now(),
            ]);
        }

        $query = Customer::query();
        if ($this->ad_target === 'subscribed') {
            $query->whereNotNull('subscription_package_id')->where('subscription_end_date', '>=', now()->toDateString());
        } elseif ($this->ad_target === 'event' && $this->ad_event_id) {
            $query->whereHas('eventBookings', fn($q) => $q->where('event_id', $this->ad_event_id));
        } elseif ($this->ad_target === 'loyalty') {
            $query->where('total_points', '>', 0);
        }

        $customers = $query->get();
        $fcmTokens = [];
        foreach ($customers as $c) {
            CustomerNotification::create([
                'customer_id' => $c->id,
                'title' => $this->ad_title,
                'message' => $this->ad_content,
                'type' => 'general',
                'is_read' => false,
            ]);
            if (!empty($c->fcm_token)) {
                $fcmTokens[] = $c->fcm_token;
            }
        }

        if (count($fcmTokens) > 0) {
            try {
                FirebasePushService::send($fcmTokens, $this->ad_title, $this->ad_content, ['type' => 'general']);
            } catch (\Throwable $e) {}
        }

        $this->isAdModalOpen = false;
        $this->dispatch('notify', ['message' => "تم نشر الإعلان وإرساله إلى {$customers->count()} عميل بنجاح!", 'type' => 'success']);
    }

    public function openReminderModal($customerId = null)
    {
        $this->rem_customer_id = $customerId;
        $this->rem_target = $customerId ? 'single' : 'subscribed';
        $this->rem_title = 'تذكير من مارس لاونج';
        $this->rem_schedule_at = '';

        if ($customerId) {
            $c = Customer::find($customerId);
            $this->rem_message = $c ? "مرحباً {$c->name}، نود تذكيرك بموعدك/باقتك في مارس لاونج. أهلاً وسهلاً بك!" : '';
        } else {
            $this->rem_message = 'مرحباً عميلنا العزيز، نود تذكيرك بعروض وحجوزات مارس لاونج المميزة!';
        }

        $this->isReminderModalOpen = true;
    }

    public function sendReminder()
    {
        $this->validate([
            'rem_title' => 'required|string|max:255',
            'rem_message' => 'required|string|min:3',
        ]);

        if ($this->rem_schedule_at) {
            ScheduledMessage::create([
                'title' => $this->rem_title,
                'content' => $this->rem_message,
                'target_type' => $this->rem_target === 'subscribed' ? 'subscribed' : 'all',
                'target_value' => $this->rem_customer_id ? (string)$this->rem_customer_id : '',
                'scheduled_at' => Carbon::parse($this->rem_schedule_at),
                'status' => 'pending',
            ]);
            $this->isReminderModalOpen = false;
            $this->dispatch('notify', ['message' => 'تم جدولة التذكير بنجاح!', 'type' => 'success']);
            return;
        }

        if ($this->rem_target === 'single' && $this->rem_customer_id) {
            $c = Customer::find($this->rem_customer_id);
            if ($c) {
                CustomerNotification::create([
                    'customer_id' => $c->id,
                    'title' => $this->rem_title,
                    'message' => $this->rem_message,
                    'type' => 'general',
                    'is_read' => false,
                ]);
                if ($c->fcm_token) {
                    try { FirebasePushService::send([$c->fcm_token], $this->rem_title, $this->rem_message, ['type' => 'general']); } catch (\Throwable $e) {}
                }
                if ($c->phone) {
                    try { MessagingService::send($c->phone, $this->rem_message); } catch (\Throwable $e) {}
                }
            }
            $this->isReminderModalOpen = false;
            $this->dispatch('notify', ['message' => 'تم إرسال التذكير للعميل بنجاح!', 'type' => 'success']);
            return;
        }

        $query = Customer::query();
        if ($this->rem_target === 'subscribed') {
            $query->whereNotNull('subscription_package_id');
        }
        $customers = $query->get();
        foreach ($customers as $c) {
            CustomerNotification::create([
                'customer_id' => $c->id,
                'title' => $this->rem_title,
                'message' => $this->rem_message,
                'type' => 'general',
                'is_read' => false,
            ]);
        }
        $this->isReminderModalOpen = false;
        $this->dispatch('notify', ['message' => "تم إرسال التذكير إلى {$customers->count()} عميل!", 'type' => 'success']);
    }

    // ==================== HELPER QUERIES ====================

    public function updatedFilterEventId($value)
    {
        if ($value && $value !== 'none') {
            $ev = Event::find($value);
            if ($ev && $ev->event_date) {
                $this->filterDate = Carbon::parse($ev->event_date)->format('Y-m-d');
            }
        }
    }

    private function scopedBookingsQuery()
    {
        $q = EventBooking::with(['event', 'customer', 'table'])->where('status', '!=', 'rejected');

        if ($this->filterDate) {
            $d = $this->filterDate;
            $q->where(function ($sub) use ($d) {
                $sub->whereDate('booking_date', $d)
                    ->orWhere(function ($sub2) use ($d) {
                        $sub2->whereNull('booking_date')
                             ->whereHas('event', fn($eq) => $eq->whereDate('event_date', $d));
                    })
                    ->orWhere(function ($sub3) use ($d) {
                        $sub3->whereNull('booking_date')
                             ->whereNull('event_id')
                             ->whereDate('created_at', $d);
                    });
            });
        }

        if ($this->filterEventId === 'none') {
            $q->whereNull('event_id');
        } elseif ($this->filterEventId) {
            $q->where('event_id', $this->filterEventId);
        }

        return $q;
    }

    public function render()
    {
        $events = Event::where('is_active', true)
            ->whereDate('event_date', '>=', now()->toDateString())
            ->orderBy('event_date', 'asc')
            ->get();
        $packages = SubscriptionPackage::where('is_active', true)->get();
        $loyaltyOffers = LoyaltyOffer::all();

        // Tab 1 Data
        $tables = Table::with(['chairs' => fn($q) => $q->orderBy('sort_order')->orderBy('number')])
            ->orderBy('sort_order')
            ->orderBy('number')
            ->get();

        $bookings = $this->scopedBookingsQuery()->get();
        $bookingsByChair = $bookings->keyBy('chair_id');

        // Available chairs for selected table in booking modal
        $modalChairs = collect();
        if ($this->bookingTableId) {
            $selTable = $tables->firstWhere('id', (int)$this->bookingTableId);
            if ($selTable) {
                $modalChairs = $selTable->chairs->map(function ($ch) use ($bookingsByChair) {
                    $existing = $bookingsByChair->get($ch->id);
                    $isCurrentEdit = $this->editingBookingId && $existing && $existing->id == $this->editingBookingId;
                    return [
                        'id' => $ch->id,
                        'number' => $ch->number,
                        'is_booked' => $existing && !$isCurrentEdit,
                        'booked_by' => $existing?->customer_name,
                    ];
                });
            }
        }

        // Stats
        $totalTablesCount = $tables->count();
        $totalChairsCount = $tables->sum(fn($t) => $t->chairs->count());
        $bookedChairsCount = $bookings->count();
        $availableChairsCount = max(0, $totalChairsCount - $bookedChairsCount);
        $transferredPendingCount = $bookings->where('transferred_to_reception', true)->where('status', 'pending')->count();
        $approvedCount = $bookings->where('status', 'approved')->count();

        // Filter tables for display
        $filteredTables = $tables->filter(function ($table) use ($bookingsByChair) {
            $tableChairs = $table->chairs;
            $tableBookings = $tableChairs->map(fn($c) => $bookingsByChair->get($c->id))->filter();
            $totalC = $tableChairs->count();
            $bookedC = $tableBookings->count();

            if ($this->filterStatus === 'available' && $bookedC > 0) return false;
            if ($this->filterStatus === 'partial' && ($bookedC === 0 || $bookedC >= $totalC)) return false;
            if ($this->filterStatus === 'full' && ($totalC === 0 || $bookedC < $totalC)) return false;
            if ($this->filterStatus === 'not_transferred' && $tableBookings->where('transferred_to_reception', false)->isEmpty()) return false;
            if ($this->filterStatus === 'transferred' && $tableBookings->where('transferred_to_reception', true)->where('status', 'pending')->isEmpty()) return false;
            if ($this->filterStatus === 'approved' && $tableBookings->where('status', 'approved')->isEmpty()) return false;

            if ($this->searchBooking) {
                $s = mb_strtolower(trim($this->searchBooking));
                $matchTable = str_contains(mb_strtolower((string)$table->number), $s) || str_contains(mb_strtolower((string)$table->section), $s);
                $matchBooking = $tableBookings->contains(function ($b) use ($s) {
                    return str_contains(mb_strtolower((string)$b->customer_name), $s)
                        || str_contains(mb_strtolower((string)$b->customer_phone), $s)
                        || str_contains(mb_strtolower((string)$b->chair_number), $s);
                });
                if (!$matchTable && !$matchBooking) return false;
            }

            return true;
        });

        // Tab 2 Data: Customers
        $customersQuery = Customer::with(['subscriptionPackage', 'loyaltyOffer', 'eventBookings']);
        if ($this->customerSearch) {
            $s = $this->customerSearch;
            $customersQuery->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('phone', 'like', "%{$s}%")
                  ->orWhere('subscription_number', 'like', "%{$s}%");
            });
        }
        if ($this->customerSubFilter === 'active') {
            $customersQuery->whereNotNull('subscription_package_id')->where('subscription_end_date', '>=', now()->toDateString());
        } elseif ($this->customerSubFilter === 'expired') {
            $customersQuery->whereNotNull('subscription_package_id')->where('subscription_end_date', '<', now()->toDateString());
        }
        $customers = $customersQuery->orderBy('id', 'desc')->paginate(12);

        // Tab 3 Data: Reports
        $reportSummaryBookings = collect();
        $individualCustomer = null;
        $individualResults = collect();

        if ($this->activeTab === 'reports') {
            $rq = EventBooking::with(['event', 'customer', 'table'])->orderBy('created_at', 'desc');
            if ($this->reportDateFrom) {
                $rq->whereDate('created_at', '>=', $this->reportDateFrom);
            }
            if ($this->reportDateTo) {
                $rq->whereDate('created_at', '<=', $this->reportDateTo);
            }
            if ($this->reportEventId) {
                $rq->where('event_id', $this->reportEventId);
            }
            if ($this->reportStatus === 'transferred') {
                $rq->where('transferred_to_reception', true)->where('status', 'pending');
            } elseif ($this->reportStatus) {
                $rq->where('status', $this->reportStatus);
            }
            $reportSummaryBookings = $rq->get();

            if ($this->individualSearch) {
                $is = $this->individualSearch;
                $individualResults = Customer::where('name', 'like', "%{$is}%")
                    ->orWhere('phone', 'like', "%{$is}%")
                    ->limit(8)
                    ->get();
            }
            if ($this->individualCustomerId) {
                $individualCustomer = Customer::with(['subscriptionPackage', 'loyaltyOffer', 'eventBookings.event', 'eventBookings.table'])
                    ->find($this->individualCustomerId);
            }
        }

        $mapSections = \App\Services\TableMapService::getSections();
        if (!in_array($this->mapSection, $mapSections, true) && !empty($mapSections)) {
            $this->mapSection = $mapSections[0];
        }
        $mapLayout = \App\Services\TableMapService::getLayout($this->mapSection);

        $isToday = ($this->filterDate === now()->toDateString());
        $occupiedChairIds = $isToday
            ? Chair::where('status', '!=', 'empty')->pluck('id')->flip()->toArray()
            : [];
        $activeOrdersByChair = $isToday
            ? \App\Models\Order::whereIn('status', ['pending', 'prep', 'ready'])
                ->whereNotNull('chair_id')
                ->orderByDesc('id')
                ->get()
                ->keyBy('chair_id')
            : collect();

        $mapResetAt = $isToday
            ? \App\Models\Setting::where('key', 'table_map_reset_at_' . md5($this->mapSection))->value('value')
            : null;

        $dateOrdersByChair = $this->filterDate
            ? \App\Models\Order::whereDate('created_at', $this->filterDate)
                ->where('status', '!=', 'cancelled')
                ->whereNotNull('chair_id')
                ->when($isToday && $mapResetAt, fn ($q) => $q->where('created_at', '>=', $mapResetAt))
                ->orderByDesc('id')
                ->get()
                ->keyBy('chair_id')
            : collect();

        $bookingsByTableChairKey = [];
        $wholeTableBookingsById = [];
        $wholeTableBookingsByNum = [];
        foreach ($bookings as $b) {
            if ($b->table_number && $b->chair_number) {
                $bookingsByTableChairKey[$b->table_number . '-' . $b->chair_number] = $b;
            } elseif (!$b->chair_id && !$b->chair_number) {
                if ($b->table_id) {
                    $wholeTableBookingsById[(int) $b->table_id] = $b;
                }
                if ($b->table_number) {
                    $wholeTableBookingsByNum[(string) $b->table_number] = $b;
                }
            }
        }

        $mapChairStatuses = [];
        $mapChairBookingIds = [];
        $mapChairGuestNames = [];
        foreach ($mapLayout['chairs'] ?? [] as $mc) {
            $cid = isset($mc['chair_id']) ? (int) $mc['chair_id'] : null;
            $tid = isset($mc['table_id']) ? (int) $mc['table_id'] : null;
            $lbl = (string) ($mc['label'] ?? '');
            $tNumFromLbl = str_contains($lbl, '-') ? explode('-', $lbl, 2)[0] : '';

            $b = ($cid ? $bookingsByChair->get($cid) : null)
                ?? ($lbl !== '' ? ($bookingsByTableChairKey[$lbl] ?? null) : null)
                ?? ($tid ? ($wholeTableBookingsById[$tid] ?? null) : null)
                ?? ($tNumFromLbl !== '' ? ($wholeTableBookingsByNum[$tNumFromLbl] ?? null) : null);

            if ($b) {
                $mapChairBookingIds[$mc['id']] = $b->id;
                $mapChairGuestNames[$mc['id']] = $b->customer_name;
            }

            if ($cid && isset($occupiedChairIds[$cid])) {
                $ord = $activeOrdersByChair->get($cid);
                $mapChairStatuses[$mc['id']] = 'ordered';
                if (!$b) {
                    $mapChairGuestNames[$mc['id']] = $ord?->guest_name ?: 'كرسي مشغول بالصالة';
                }
            } elseif ($cid && $dateOrdersByChair->has($cid) && (!$isToday || isset($occupiedChairIds[$cid]))) {
                $ord = $dateOrdersByChair->get($cid);
                $mapChairStatuses[$mc['id']] = 'ordered';
                if (!$b) {
                    $mapChairGuestNames[$mc['id']] = ($ord?->guest_name ?: 'طلب مسجل') . ' (' . ($ord?->shisha_type ?? '') . ')';
                }
            } elseif ($b) {
                if ($b->status === 'approved') {
                    $mapChairStatuses[$mc['id']] = 'approved';
                } elseif ($b->transferred_to_reception) {
                    $mapChairStatuses[$mc['id']] = 'transferred';
                } else {
                    $mapChairStatuses[$mc['id']] = 'local';
                }
            } else {
                $mapChairStatuses[$mc['id']] = 'available';
            }
        }

        $mapWholeTableBookingIds = [];
        foreach ($mapLayout['tables'] ?? [] as $mt) {
            $tid = isset($mt['table_id']) ? (int) $mt['table_id'] : null;
            $tLbl = (string) ($mt['label'] ?? '');
            $wb = ($tid ? ($wholeTableBookingsById[$tid] ?? null) : null)
                ?? ($tLbl !== '' ? ($wholeTableBookingsByNum[$tLbl] ?? null) : null);
            if ($wb) {
                $mapWholeTableBookingIds[$mt['id']] = $wb->id;
            }
        }

        $pendingCustomerBookings = EventBooking::with(['event', 'table'])
            ->where(function ($q) {
                $q->where('status', 'pending')
                  ->orWhere('order_status', 'pending');
            })
            ->orderByDesc('created_at')
            ->limit(25)
            ->get();

        $user = Auth::user();
        $isAdminOrReception = $user && $user->hasAnyRole(['admin', 'reception_staff']);
        $isReceptionOnly = $user && $user->hasRole('reception_staff') && !$user->hasRole('admin');
        $canManageBookings = $user && $user->hasAnyRole(['admin', 'reception_staff', 'tables_customers_staff']);

        return view('livewire.admin.tables-and-customers-manager', [
            'events' => $events,
            'packages' => $packages,
            'loyaltyOffers' => $loyaltyOffers,
            'tables' => $tables,
            'filteredTables' => $filteredTables,
            'bookings' => $bookings,
            'bookingsByChair' => $bookingsByChair,
            'pendingCustomerBookings' => $pendingCustomerBookings,
            'isAdminOrReception' => $isAdminOrReception,
            'isReceptionOnly' => $isReceptionOnly,
            'canManageBookings' => $canManageBookings,
            'mapSections' => $mapSections,
            'mapSection' => $this->mapSection,
            'mapLayout' => $mapLayout,
            'mapChairStatuses' => $mapChairStatuses,
            'mapChairBookingIds' => $mapChairBookingIds,
            'mapChairGuestNames' => $mapChairGuestNames,
            'mapWholeTableBookingIds' => $mapWholeTableBookingIds,
            'modalChairs' => $modalChairs,
            'totalTablesCount' => $totalTablesCount,
            'totalChairsCount' => $totalChairsCount,
            'bookedChairsCount' => $bookedChairsCount,
            'availableChairsCount' => $availableChairsCount,
            'transferredPendingCount' => $transferredPendingCount,
            'approvedCount' => $approvedCount,
            'customers' => $customers,
            'reportSummaryBookings' => $reportSummaryBookings,
            'individualCustomer' => $individualCustomer,
            'individualResults' => $individualResults,
        ]);
    }
}
