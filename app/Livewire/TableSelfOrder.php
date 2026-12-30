<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Chair;
use App\Models\Order;
use App\Models\Product;
use App\Models\Table;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.event')]
class TableSelfOrder extends Component
{
    public $token;
    public $tableId;
    public $isStandalone = false;
    public $selectedChairId = '';
    public $guestName = '';
    public $selectedCategory = '';
    public $search = '';
    public $cart = []; // [product_id => ['id', 'name', 'price', 'quantity', 'notes', 'target_kitchen']]
    public $orderSubmitted = false;
    public $submittedCount = 0;
    public $submittedMessage = '';

    // Modifiers State (sugar, extras, etc.)
    public $showModifierModal = false;
    public $activeProductForModifiers = null;
    public $productModifiersData = [];
    public $selectedModifiers = [];

    // Ticket Confirmation Popup
    public $showTicketPrompt = false;
    public $hasTicketChoice = null; // null | 'yes' | 'no' | 'subscriber' | 'guest'
    public $ticketBarcode = '';
    public $subscriptionPhoneInput = '';
    public $guestApprovalName = '';
    public $ticketError = '';

    // Waiter / Service Call Modal
    public $showCallModal = false;
    public $callMessage = '';
    public $callSuccessMsg = '';

    // Upcoming Events Carousel & Booking Modal
    public $viewingUpcoming = false;
    public $upcomingIndex = 0;
    public $showEventBookingModal = false;
    public $bookEventTitle = '';
    public $bookEventDate = '';
    public $bookCustomerId = null;
    public $bookCustomerName = '';
    public $bookCustomerPhone = '';
    public $bookGuestsCount = 2;
    public $bookNotes = '';
    public $bookingSuccessMsg = '';
    public $foundBookingCustomers = [];
    public $bookingStep = 1; // 1: info, 2: map, 3: order & arrival time
    public $bookMapSection = '';
    public $bookSelectedTableId = null;
    public $bookSelectedTableNumber = '';
    public $bookSelectedChairId = null;
    public $bookSelectedChairNumber = '';
    public $bookSelectedLabel = '';
    public $bookOrderText = '';
    public $bookArrivalTime = '';
    public $bookChoice = 'booking_only'; // 'booking_only' | 'with_order'
    public $bookMenuCart = []; // [product_id => ['id', 'name', 'price', 'quantity']]
    public $bookMenuCategory = '';

    public function mount($token = null)
    {
        $this->token = $token;
        if ($token) {
            $table = Table::where('qr_token', $token)->firstOrFail();
            $this->tableId = $table->id;
            $this->isStandalone = false;
        } else {
            $this->tableId = null;
            $this->isStandalone = true;
        }
    }

    public function addToCart($productId)
    {
        $product = Product::with('modifierGroups.modifiers')->find($productId);
        if (!$product || !$product->is_active) return;

        if ($product->modifierGroups->count() > 0) {
            $this->activeProductForModifiers = [
                'id' => $product->id,
                'name' => $product->name,
                'price' => (float)$product->price,
                'target_kitchen' => $product->target_kitchen ?: 'shisha',
            ];
            $this->productModifiersData = $product->modifierGroups->toArray();
            $this->selectedModifiers = [];
            foreach ($this->productModifiersData as $group) {
                $this->selectedModifiers[$group['id']] = $group['is_multiple'] ? [] : null;
            }
            $this->resetErrorBag();
            $this->showModifierModal = true;
            return;
        }

        $this->addItemToCart(
            $product->id,
            $product->name,
            (float)$product->price,
            '',
            $product->target_kitchen ?: 'shisha'
        );
    }

    public function confirmModifiers()
    {
        foreach ($this->productModifiersData as $group) {
            if (!empty($group['is_required'])) {
                $selection = $this->selectedModifiers[$group['id']] ?? null;
                if ($group['is_multiple']) {
                    $selectedCount = is_array($selection) ? count(array_filter($selection)) : 0;
                    if ($selectedCount === 0) {
                        $this->addError('modifier_' . $group['id'], 'يرجى اختيار خيار واحد على الأقل من: ' . $group['name']);
                        return;
                    }
                } else {
                    if (empty($selection)) {
                        $this->addError('modifier_' . $group['id'], 'يرجى اختيار: ' . $group['name']);
                        return;
                    }
                }
            }
        }

        $notesStr = '';
        $extraPrice = 0;

        foreach ($this->productModifiersData as $group) {
            $selection = $this->selectedModifiers[$group['id']] ?? null;
            $selectedNames = [];

            if ($group['is_multiple'] && is_array($selection)) {
                foreach ($selection as $modId => $isChecked) {
                    if ($isChecked) {
                        $mod = collect($group['modifiers'])->firstWhere('id', $modId);
                        if ($mod) {
                            $selectedNames[] = $mod['name'];
                            $extraPrice += (float)$mod['price'];
                        }
                    }
                }
            } elseif (!$group['is_multiple'] && !empty($selection)) {
                $mod = collect($group['modifiers'])->firstWhere('id', $selection);
                if ($mod) {
                    $selectedNames[] = $mod['name'];
                    $extraPrice += (float)$mod['price'];
                }
            }

            if (!empty($selectedNames)) {
                if (!empty($notesStr)) $notesStr .= ' | ';
                $notesStr .= $group['name'] . ': ' . implode('، ', $selectedNames);
            }
        }

        $this->addItemToCart(
            $this->activeProductForModifiers['id'],
            $this->activeProductForModifiers['name'],
            $this->activeProductForModifiers['price'] + $extraPrice,
            $notesStr,
            $this->activeProductForModifiers['target_kitchen']
        );

        $this->cancelModifiers();
    }

    public function cancelModifiers()
    {
        $this->showModifierModal = false;
        $this->activeProductForModifiers = null;
        $this->productModifiersData = [];
        $this->selectedModifiers = [];
    }

    private function addItemToCart($productId, $name, $price, $notes, $targetKitchen)
    {
        $key = $productId . '_' . substr(md5($notes), 0, 8);
        if (isset($this->cart[$key])) {
            $this->cart[$key]['quantity']++;
        } else {
            $this->cart[$key] = [
                'id' => $productId,
                'name' => $name,
                'price' => (float)$price,
                'quantity' => 1,
                'notes' => $notes,
                'target_kitchen' => $targetKitchen ?: 'shisha',
            ];
        }
    }

    public function decrementCart($productId)
    {
        foreach (array_reverse(array_keys($this->cart)) as $key) {
            if ((int)$this->cart[$key]['id'] === (int)$productId) {
                if ($this->cart[$key]['quantity'] <= 1) {
                    unset($this->cart[$key]);
                } else {
                    $this->cart[$key]['quantity']--;
                }
                return;
            }
        }
    }

    public function openTicketPrompt()
    {
        if (empty($this->cart)) {
            session()->flash('error', 'يرجى اختيار صنف واحد على الأقل.');
            return;
        }
        $this->hasTicketChoice = null;
        $this->ticketBarcode = '';
        $this->subscriptionPhoneInput = '';
        $this->guestApprovalName = trim($this->guestName);
        $this->ticketError = '';
        $this->showTicketPrompt = true;
    }

    public function submitWithTicket()
    {
        $this->ticketError = '';
        $barcode = strtoupper(trim($this->ticketBarcode));
        if ($barcode === '') {
            $this->ticketError = 'يرجى إدخال رمز التذكرة.';
            return;
        }

        $ticket = \App\Models\Ticket::where('barcode', $barcode)->latest()->first();
        if (!$ticket) {
            $this->ticketError = 'لم يتم العثور على تذكرة بهذا الرمز.';
            return;
        }
        if ($ticket->status === 'cancelled') {
            $this->ticketError = 'هذه التذكرة ملغاة ولا يمكن استخدامها.';
            return;
        }
        if ($ticket->isExpired()) {
            $this->ticketError = "انتهت صلاحية هذه التذكرة (صالحة لمدة {$ticket->validity_hours} ساعة من وقت الإصدار).";
            return;
        }
        if (!$ticket->hasRemainingUses()) {
            $this->ticketError = 'هذه التذكرة مستخدمة بالكامل (' . $ticket->times_used . '/' . $ticket->max_uses . ').';
            return;
        }

        $remaining = max(0, (int)$ticket->max_uses - (int)$ticket->times_used);
        $totalCartQty = (int) collect($this->cart)->sum('quantity');
        if ($totalCartQty > $remaining) {
            $this->ticketError = "عدد الطلبات المختارة ({$totalCartQty}) يتجاوز الرصيد المتبقي في التذكرة ({$remaining} من أصل {$ticket->max_uses}). يرجى تقليل الكمية.";
            return;
        }

        $allowedProducts = is_array($ticket->selected_products) ? array_values(array_filter($ticket->selected_products)) : [];
        if (!empty($allowedProducts)) {
            foreach ($this->cart as $item) {
                if (!in_array($item['name'], $allowedProducts, true)) {
                    $allowedList = implode('، ', $allowedProducts);
                    $this->ticketError = "الصنف «{$item['name']}» غير مشمول في هذه التذكرة. الأصناف المتاحة بالتذكرة: {$allowedList}.";
                    return;
                }
            }
        }
        $table = $this->tableId ? Table::findOrFail($this->tableId) : null;
        $batchId = (string) Str::uuid();
        $guestLabel = trim($this->guestName) ?: ($ticket->guest_name ?: ($table ? ('ضيف طاولة ' . $table->number) : 'طلب مباشر'));
        $chairId = ($table && $this->selectedChairId) ? (int)$this->selectedChairId : null;

        $sentQty = 0;
        $skippedQty = 0;

        foreach ($this->cart as $item) {
            $qty = (int)$item['quantity'];
            for ($i = 0; $i < $qty; $i++) {
                if ($sentQty >= $remaining) {
                    $skippedQty++;
                    continue;
                }
                $order = Order::create([
                    'ticket_id' => $ticket->id,
                    'table_id' => $table?->id,
                    'chair_id' => $chairId,
                    'guest_name' => $guestLabel,
                    'shisha_type' => $item['name'],
                    'quantity' => 1,
                    'notes' => trim((string)($item['notes'] ?? '')) ?: null,
                    'status' => 'pending',
                    'manager_approval_status' => 'approved',
                    'batch_id' => $batchId,
                    'target_kitchen' => $item['target_kitchen'] ?: 'shisha',
                    'source' => $table ? 'qr_table' : 'qr_standalone',
                ]);
                $ticket->useOnce($order->id);
                $sentQty++;
            }
        }

        if ($chairId) {
            Chair::where('id', $chairId)->update(['status' => 'occupied']);
        }
        if ($table && $table->status === 'empty') {
            $table->update(['status' => 'customer_seated']);
        }

        $this->submittedCount = $sentQty;
        $this->submittedMessage = $skippedQty > 0
            ? "تم إرسال ({$sentQty}) طلب حسب رصيد التذكرة المتاح فقط، وتجاهل ({$skippedQty}) لتجاوز حد التذكرة."
            : "تم إرسال ({$sentQty}) طلب للمطبخ بنجاح باستخدام التذكرة ({$barcode}).";

        $this->cart = [];
        $this->showTicketPrompt = false;
        $this->orderSubmitted = true;
    }

    public function submitWithSubscription()
    {
        $this->ticketError = '';
        $rawPhone = preg_replace('/[^0-9]/', '', trim((string)$this->subscriptionPhoneInput));
        if ($rawPhone === '') {
            $this->ticketError = 'يرجى إدخال رقم الجوال المسجل في الاشتراك.';
            return;
        }

        // Build candidate phone formats (05..., 9665..., 5..., 7..., 9677...)
        $candidates = [$rawPhone, trim((string)$this->subscriptionPhoneInput)];
        if (strlen($rawPhone) === 10 && str_starts_with($rawPhone, '05')) {
            $candidates[] = '966' . substr($rawPhone, 1);
            $candidates[] = substr($rawPhone, 1);
        } elseif (strlen($rawPhone) === 12 && str_starts_with($rawPhone, '9665')) {
            $candidates[] = '0' . substr($rawPhone, 3);
            $candidates[] = substr($rawPhone, 3);
        } elseif (strlen($rawPhone) === 9 && str_starts_with($rawPhone, '5')) {
            $candidates[] = '0' . $rawPhone;
            $candidates[] = '966' . $rawPhone;
        } elseif (strlen($rawPhone) === 9 && str_starts_with($rawPhone, '7')) {
            $candidates[] = '967' . $rawPhone;
        } elseif (strlen($rawPhone) === 12 && str_starts_with($rawPhone, '9677')) {
            $candidates[] = substr($rawPhone, 3);
        }
        $candidates = array_values(array_unique(array_filter($candidates)));

        $customer = \App\Models\Customer::with('subscriptionPackage')
            ->whereIn('phone', $candidates)
            ->first();

        if (!$customer) {
            $this->ticketError = 'لم يتم العثور على مشترك مسجل بهذا الرقم.';
            return;
        }

        if (!$customer->subscription_package_id || !$customer->subscription_end_date || $customer->subscription_end_date < now()->format('Y-m-d')) {
            $this->ticketError = 'عذراً، اشتراكك منتهي أو غير مفعل حالياً.';
            return;
        }

        $pkg = $customer->subscriptionPackage;
        $today = now()->format('Y-m-d');
        $usedToday = ($customer->last_subscription_usage_date === $today) ? (int)$customer->daily_subscription_usage_count : 0;
        $dailyLimit = $pkg ? (int)($pkg->daily_order_limit ?? 1) : 1;
        $totalCartQty = (int) collect($this->cart)->sum('quantity');

        if ($dailyLimit > 0) {
            $remainingToday = max(0, $dailyLimit - $usedToday);
            if ($remainingToday <= 0) {
                $this->ticketError = "تم استهلاك كامل رصيدك اليومي ({$usedToday}/{$dailyLimit} طلبات اليوم).";
                return;
            }
            if ($totalCartQty > $remainingToday) {
                $this->ticketError = "عدد الطلبات المختارة ({$totalCartQty}) يتجاوز المتبقي من رصيدك اليوم ({$remainingToday} من أصل {$dailyLimit}). يرجى تقليل الكمية.";
                return;
            }
        }

        $table = $this->tableId ? Table::findOrFail($this->tableId) : null;
        $batchId = (string) Str::uuid();
        $chairId = ($table && $this->selectedChairId) ? (int)$this->selectedChairId : null;
        $count = 0;

        foreach ($this->cart as $item) {
            $baseNote = trim((string)($item['notes'] ?? ''));
            $subLabel = $customer->subscription_number ?: $customer->phone;
            $fullNote = $baseNote ? ($baseNote . " | مشترك: {$subLabel}") : "مشترك: {$subLabel}";

            Order::create([
                'ticket_id' => null,
                'customer_id' => $customer->id,
                'table_id' => $table?->id,
                'chair_id' => $chairId,
                'guest_name' => $customer->name,
                'shisha_type' => $item['name'],
                'quantity' => $item['quantity'],
                'notes' => $fullNote,
                'status' => 'pending',
                'manager_approval_status' => 'approved',
                'batch_id' => $batchId,
                'target_kitchen' => $item['target_kitchen'] ?: 'shisha',
                'source' => $table ? 'qr_table' : 'qr_standalone',
            ]);
            $count++;
        }

        $customer->update([
            'last_subscription_usage_date' => $today,
            'daily_subscription_usage_count' => $usedToday + $totalCartQty,
        ]);

        if ($chairId) {
            Chair::where('id', $chairId)->update(['status' => 'occupied']);
        }
        if ($table && $table->status === 'empty') {
            $table->update(['status' => 'customer_seated']);
        }

        $newRemaining = $dailyLimit > 0 ? max(0, $dailyLimit - ($usedToday + $totalCartQty)) : 'غير محدود';
        $this->submittedCount = $totalCartQty;
        $this->submittedMessage = "أهلاً بك {$customer->name}! تم إرسال ({$totalCartQty}) طلب للمطبخ بنجاح عبر اشتراكك (المتبقي لك اليوم: {$newRemaining}).";
        $this->cart = [];
        $this->showTicketPrompt = false;
        $this->orderSubmitted = true;
    }

    public function submitAsGuestForApproval()
    {
        $this->ticketError = '';
        $name = trim($this->guestApprovalName ?: $this->guestName);
        if ($name === '') {
            $this->ticketError = 'يرجى كتابة اسمك لإرسال الطلب للموافقة.';
            return;
        }

        $table = $this->tableId ? Table::findOrFail($this->tableId) : null;
        $batchId = (string) Str::uuid();
        $chairId = ($table && $this->selectedChairId) ? (int)$this->selectedChairId : null;
        $count = 0;

        foreach ($this->cart as $item) {
            $baseNote = trim((string)($item['notes'] ?? ''));
            $fullNote = $baseNote ? ($baseNote . ' | ضيف - بانتظار الموافقة') : 'ضيف - بانتظار الموافقة';

            Order::create([
                'ticket_id' => null,
                'table_id' => $table?->id,
                'chair_id' => $chairId,
                'guest_name' => $name,
                'shisha_type' => $item['name'],
                'quantity' => $item['quantity'],
                'notes' => $fullNote,
                'status' => 'pending',
                'manager_approval_status' => 'pending',
                'batch_id' => $batchId,
                'target_kitchen' => $item['target_kitchen'] ?: 'shisha',
                'source' => $table ? 'qr_table' : 'qr_standalone',
            ]);
            $count++;
        }

        if ($chairId) {
            Chair::where('id', $chairId)->update(['status' => 'occupied']);
        }
        if ($table->status === 'empty') {
            $table->update(['status' => 'customer_seated']);
        }

        $this->submittedCount = $count;
        $this->submittedMessage = "تم إرسال طلبك ({$count} صنف) باسم «{$name}» إلى المدير والاستقبال للموافقة، وسيُجهز فور الاعتماد.";
        $this->cart = [];
        $this->showTicketPrompt = false;
        $this->orderSubmitted = true;
    }

    public function openCallModal()
    {
        $this->showTicketPrompt = false;
        $this->callMessage = '';
        $this->callSuccessMsg = '';
        $this->resetErrorBag('callMessage');
        $this->showCallModal = true;
    }

    public function submitTableCall()
    {
        $this->validate([
            'callMessage' => 'required|string|max:500',
        ], [
            'callMessage.required' => 'يرجى كتابة طلب النداء أو اختيار أحد الخيارات السريعة.',
        ]);

        $table = $this->tableId ? Table::findOrFail($this->tableId) : null;
        $chair = ($table && $this->selectedChairId) ? Chair::find($this->selectedChairId) : null;

        \App\Models\TableCall::create([
            'table_id' => $table?->id,
            'chair_id' => $chair?->id,
            'table_number' => $table?->number ?? 'طلب عام',
            'chair_number' => $chair?->number,
            'guest_name' => trim($this->guestName) ?: null,
            'message' => trim($this->callMessage),
            'status' => 'pending',
        ]);

        $this->callMessage = '';
        $this->callSuccessMsg = $table
            ? "تم إرسال ندائكم لطاولة ({$table->number}) إلى الويتر والاستقبال والإدارة بنجاح!"
            : "تم إرسال ندائكم إلى الويتر والاستقبال والإدارة بنجاح!";
    }

    public function submitWithoutTicket()
    {
        $this->hasTicketChoice = 'no';
        $this->showTicketPrompt = true;
        $this->ticketError = '';
        return;
    }

    public function submitOrder()
    {
        $this->openTicketPrompt();
    }

    public function selectCategory($category)
    {
        $this->selectedCategory = $category;
    }

    public function backToCategories()
    {
        $this->selectedCategory = '';
    }

    public function newOrder()
    {
        $this->orderSubmitted = false;
        $this->submittedCount = 0;
    }

    private function getSortedUpcomingEvents(): array
    {
        $events = json_decode(\App\Models\Setting::where('key', 'qr_upcoming_events')->value('value') ?? '[]', true) ?: [];
        usort($events, function ($a, $b) {
            $da = $a['date'] ?: '9999-12-31';
            $db = $b['date'] ?: '9999-12-31';
            return strcmp($da, $db);
        });
        return array_values($events);
    }

    public function nextUpcomingEvent()
    {
        $events = $this->getSortedUpcomingEvents();
        if (empty($events)) return;

        if (!$this->viewingUpcoming) {
            $this->viewingUpcoming = true;
            $this->upcomingIndex = 0;
        } else {
            $this->upcomingIndex = ($this->upcomingIndex + 1) % count($events);
        }
    }

    public function showDefaultAd()
    {
        $this->viewingUpcoming = false;
    }

    public function openEventBookingModal($title = null, $date = null)
    {
        $events = $this->getSortedUpcomingEvents();
        $current = $events[$this->upcomingIndex] ?? ($events[0] ?? null);

        $this->bookEventTitle = $title ?: ($current['title'] ?? 'حفلة قادمة');
        $this->bookEventDate = $date !== null ? $date : ($current['date'] ?? '');
        $this->bookCustomerId = null;
        $this->bookCustomerName = trim($this->guestName);
        $this->bookCustomerPhone = '';
        $this->bookGuestsCount = 2;
        $this->bookNotes = '';
        $this->bookingSuccessMsg = '';
        $this->foundBookingCustomers = [];
        $this->bookingStep = 1;
        $sections = \App\Services\TableMapService::getSections();
        $this->bookMapSection = in_array('صالة الحفلات', $sections, true) ? 'صالة الحفلات' : ($sections[0] ?? 'صالة الحفلات');
        $this->bookSelectedTableId = null;
        $this->bookSelectedTableNumber = '';
        $this->bookSelectedChairId = null;
        $this->bookSelectedChairNumber = '';
        $this->bookSelectedLabel = '';
        $this->bookOrderText = '';
        $this->bookArrivalTime = '';
        $this->bookChoice = 'booking_only';
        $this->bookMenuCart = [];
        $this->bookMenuCategory = '';
        $this->showEventBookingModal = true;
    }

    public function setBookChoice(string $choice)
    {
        $this->bookChoice = $choice;
    }

    public function selectBookMenuCategory(string $cat)
    {
        $this->bookMenuCategory = ($this->bookMenuCategory === $cat) ? '' : $cat;
    }

    public function proceedToBookingMap()
    {
        $this->validate([
            'bookCustomerName' => 'required|string|max:120',
            'bookCustomerPhone' => 'required|string|max:30',
            'bookGuestsCount' => 'required|integer|min:1|max:50',
        ]);
        $sections = \App\Services\TableMapService::getSections();
        if (in_array('صالة الحفلات', $sections, true)) {
            $this->bookMapSection = 'صالة الحفلات';
        }
        $this->bookingStep = 2;
    }

    public function switchBookingMapSection(string $section)
    {
        $this->bookMapSection = $section;
    }

    public function selectBookingMapChair($chairId = null, $tableId = null, string $label = '')
    {
        $tNum = '';
        $cNum = '';
        if ($label !== '' && str_contains($label, '-')) {
            [$tNum, $cNum] = explode('-', $label, 2);
            $tNum = trim($tNum);
            $cNum = trim($cNum);
        }
        if (!$tableId && $tNum !== '') {
            $tbl = Table::where('section', $this->bookMapSection)->where('number', $tNum)->first()
                ?? Table::where('number', $tNum)->first();
            if ($tbl) $tableId = $tbl->id;
        }
        if (!$chairId && $tableId && $cNum !== '') {
            $ch = Chair::where('table_id', $tableId)->where('number', $cNum)->first();
            if ($ch) $chairId = $ch->id;
        }

        $tblObj = $tableId ? Table::find($tableId) : null;
        $chObj = $chairId ? Chair::find($chairId) : null;

        $this->bookSelectedTableId = $tblObj?->id;
        $this->bookSelectedTableNumber = $tblObj ? (string)$tblObj->number : $tNum;
        $this->bookSelectedChairId = $chObj?->id;
        $this->bookSelectedChairNumber = $chObj ? (string)$chObj->number : $cNum;
        $this->bookSelectedLabel = $label ?: ('طاولة ' . $this->bookSelectedTableNumber . ($this->bookSelectedChairNumber ? ' - كرسي ' . $this->bookSelectedChairNumber : ''));
        $this->bookingStep = 3;
    }

    public function selectBookingMapTable($tableId = null, string $label = '')
    {
        $tNum = trim($label);
        if (!$tableId && $tNum !== '') {
            $tbl = Table::where('section', $this->bookMapSection)->where('number', $tNum)->first()
                ?? Table::where('number', $tNum)->first();
            if ($tbl) $tableId = $tbl->id;
        }
        $tblObj = $tableId ? Table::find($tableId) : null;

        $this->bookSelectedTableId = $tblObj?->id;
        $this->bookSelectedTableNumber = $tblObj ? (string)$tblObj->number : $tNum;
        $this->bookSelectedChairId = null;
        $this->bookSelectedChairNumber = '';
        $this->bookSelectedLabel = 'طاولة ' . ($this->bookSelectedTableNumber ?: $label);
        $this->bookingStep = 3;
    }

    public function addToBookMenuCart($productId)
    {
        $prod = Product::find($productId);
        if (!$prod || !$prod->is_active) return;

        if (isset($this->bookMenuCart[$productId])) {
            $this->bookMenuCart[$productId]['quantity']++;
        } else {
            $this->bookMenuCart[$productId] = [
                'id' => $prod->id,
                'name' => $prod->name,
                'price' => (float)$prod->price,
                'quantity' => 1,
            ];
        }
    }

    public function decrementBookMenuCart($productId)
    {
        if (!isset($this->bookMenuCart[$productId])) return;
        if ($this->bookMenuCart[$productId]['quantity'] > 1) {
            $this->bookMenuCart[$productId]['quantity']--;
        } else {
            unset($this->bookMenuCart[$productId]);
        }
    }

    public function updatedBookCustomerName($value)
    {
        $this->bookCustomerId = null;
        $term = trim((string)$value);
        if (mb_strlen($term) < 1) {
            $this->foundBookingCustomers = [];
            return;
        }

        $this->foundBookingCustomers = \App\Models\Customer::where('name', 'like', "%{$term}%")
            ->orWhere('phone', 'like', "%{$term}%")
            ->orderBy('name')
            ->limit(6)
            ->get(['id', 'name', 'phone'])
            ->toArray();
    }

    public function selectBookingCustomer($customerId)
    {
        $cust = \App\Models\Customer::find($customerId);
        if ($cust) {
            $this->bookCustomerId = $cust->id;
            $this->bookCustomerName = $cust->name;
            $this->bookCustomerPhone = $cust->phone ?? '';
            $this->foundBookingCustomers = [];
        }
    }

    public function submitEventBooking()
    {
        $this->validate([
            'bookCustomerName' => 'required|string|max:120',
            'bookCustomerPhone' => 'required|string|max:30',
            'bookGuestsCount' => 'required|integer|min:1|max:50',
        ]);

        $table = $this->bookSelectedTableId
            ? Table::find($this->bookSelectedTableId)
            : ($this->tableId ? Table::find($this->tableId) : null);
        $phone = trim($this->bookCustomerPhone);
        $customer = $this->bookCustomerId
            ? \App\Models\Customer::find($this->bookCustomerId)
            : \App\Models\Customer::where('phone', $phone)->first();

        $matchedEvent = null;
        if (!empty($this->bookEventDate)) {
            $matchedEvent = \App\Models\Event::whereDate('event_date', $this->bookEventDate)->first();
        }

        $orderItemsText = collect($this->bookMenuCart)
            ->map(fn ($i) => $i['quantity'] . ' × ' . $i['name'])
            ->implode('، ');
        $combinedOrderText = $this->bookChoice === 'with_order'
            ? collect([$orderItemsText, trim($this->bookOrderText)])->filter()->implode(' | ')
            : '';
        $arrivalTimeClean = trim($this->bookArrivalTime);

        $notesParts = [
            $table ? "حجز حفلة - طاولة {$table->number}" : "حجز حفلة من رابط الطلبات المستقل",
            "الحفلة: {$this->bookEventTitle}",
            "عدد الأشخاص: {$this->bookGuestsCount}",
        ];
        if ($combinedOrderText !== '') {
            $notesParts[] = "الطلب: " . $combinedOrderText;
        }
        if ($arrivalTimeClean !== '') {
            $notesParts[] = "الوقت المتوقع للوصول: " . $arrivalTimeClean;
        }
        if (trim($this->bookNotes)) {
            $notesParts[] = trim($this->bookNotes);
        }

        \App\Models\EventBooking::create([
            'event_id' => $matchedEvent?->id,
            'booking_date' => $this->bookEventDate ?: null,
            'customer_id' => $customer?->id,
            'customer_name' => trim($this->bookCustomerName),
            'customer_phone' => $phone,
            'table_id' => $table?->id,
            'table_number' => $table?->number ?: ($this->bookSelectedTableNumber ?: null),
            'chair_id' => $this->bookSelectedChairId ?: null,
            'chair_number' => $this->bookSelectedChairNumber ?: null,
            'status' => 'pending',
            'transferred_to_reception' => true,
            'transferred_at' => now(),
            'admin_notes' => implode(' | ', $notesParts),
            'order_text' => $combinedOrderText !== '' ? $combinedOrderText : null,
            'arrival_time' => $arrivalTimeClean !== '' ? $arrivalTimeClean : null,
            'order_status' => $combinedOrderText !== '' ? 'pending' : 'none',
        ]);

        $this->bookingSuccessMsg = 'تم إرسال طلب حجز الحفلة بنجاح إلى موظف الاستقبال! سيتم التواصل معك قريباً.';
    }

    public function render()
    {
        $table = $this->tableId
            ? Table::with(['chairs' => fn($q) => $q->orderBy('sort_order')->orderBy('number')])->findOrFail($this->tableId)
            : null;

        $visibleCategories = Category::where('is_visible', true)->orderBy('name')->pluck('name')->toArray();

        $allActiveProducts = Product::where('is_active', true)->where('hide_in_qr', false);
        if (!empty($visibleCategories)) {
            $allActiveProducts->whereIn('category', $visibleCategories);
        }
        $grouped = $allActiveProducts->orderBy('category')->orderBy('sort_order')->orderBy('name')->get()->groupBy('category');

        $productsQuery = Product::where('is_active', true)->where('hide_in_qr', false);
        if (!empty($visibleCategories)) {
            $productsQuery->whereIn('category', $visibleCategories);
        }
        if ($this->selectedCategory) {
            $productsQuery->where('category', $this->selectedCategory);
        }
        if ($this->search) {
            $s = trim($this->search);
            $productsQuery->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('name_en', 'like', "%{$s}%");
            });
        }

        $products = $productsQuery->orderBy('category')->orderBy('sort_order')->orderBy('name')->get();

        $cartTotalQty = collect($this->cart)->sum('quantity');
        $cartTotalPrice = collect($this->cart)->sum(fn($i) => $i['price'] * $i['quantity']);
        $adImage = $table?->ad_image ?: \App\Models\Setting::where('key', 'qr_global_ad_image')->value('value');
        $categoryImages = Category::whereNotNull('image')->pluck('image', 'name')->toArray();
        $upcomingEvents = $this->getSortedUpcomingEvents();
        $animatedAds = json_decode(\App\Models\Setting::where('key', 'qr_animated_ads')->value('value') ?? '[]', true) ?: [];

        if ($this->upcomingIndex >= count($upcomingEvents)) {
            $this->upcomingIndex = 0;
        }
        $currentUpcomingEvent = $upcomingEvents[$this->upcomingIndex] ?? null;

        $bookMapSections = [];
        $bookMapLayout = null;
        $bookMapChairStatuses = [];
        $bookMapTableStatuses = [];
        if ($this->showEventBookingModal && $this->bookingStep === 2) {
            $bookMapSections = \App\Services\TableMapService::getSections();
            if (!in_array($this->bookMapSection, $bookMapSections, true) && !empty($bookMapSections)) {
                $this->bookMapSection = $bookMapSections[0];
            }
            $bookMapLayout = \App\Services\TableMapService::getLayout($this->bookMapSection);
            $stData = \App\Services\TableMapService::computeStatusesAndCounts(
                $bookMapLayout,
                $this->bookEventDate ?: now()->toDateString()
            );
            $bookMapChairStatuses = $stData['chairStatuses'] ?? [];
            $bookMapTableStatuses = $stData['tableStatuses'] ?? [];
        }

        return view('livewire.table-self-order', [
            'table' => $table,
            'categories' => $visibleCategories,
            'grouped' => $grouped,
            'products' => $products,
            'cartTotalQty' => $cartTotalQty,
            'cartTotalPrice' => $cartTotalPrice,
            'adImage' => $adImage,
            'categoryImages' => $categoryImages,
            'upcomingEvents' => $upcomingEvents,
            'currentUpcomingEvent' => $currentUpcomingEvent,
            'animatedAds' => $animatedAds,
            'bookMapSections' => $bookMapSections,
            'bookMapLayout' => $bookMapLayout,
            'bookMapChairStatuses' => $bookMapChairStatuses,
            'bookMapTableStatuses' => $bookMapTableStatuses,
        ])->layout('components.layouts.event', ['title' => $table ? ('طلب ذاتي - طاولة ' . $table->number) : 'طلب ذاتي للعملاء']);
    }
}
