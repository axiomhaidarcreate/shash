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
    public $selectedChairId = '';
    public $guestName = '';
    public $selectedCategory = '';
    public $search = '';
    public $cart = []; // [product_id => ['id', 'name', 'price', 'quantity', 'notes', 'target_kitchen']]
    public $orderSubmitted = false;
    public $submittedCount = 0;
    public $submittedMessage = '';

    // Ticket Confirmation Popup
    public $showTicketPrompt = false;
    public $hasTicketChoice = null; // null | 'yes' | 'no'
    public $ticketBarcode = '';
    public $ticketError = '';

    public function mount($token)
    {
        $this->token = $token;
        $table = Table::where('qr_token', $token)->firstOrFail();
        $this->tableId = $table->id;
    }

    public function addToCart($productId)
    {
        $product = Product::find($productId);
        if (!$product || !$product->is_active) return;

        $key = (string)$product->id;
        if (isset($this->cart[$key])) {
            $this->cart[$key]['quantity']++;
        } else {
            $this->cart[$key] = [
                'id' => $product->id,
                'name' => $product->name,
                'price' => (float)$product->price,
                'quantity' => 1,
                'notes' => '',
                'target_kitchen' => $product->target_kitchen ?: 'shisha',
            ];
        }
    }

    public function decrementCart($productId)
    {
        $key = (string)$productId;
        if (!isset($this->cart[$key])) return;

        if ($this->cart[$key]['quantity'] <= 1) {
            unset($this->cart[$key]);
        } else {
            $this->cart[$key]['quantity']--;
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
        if (!$ticket->hasRemainingUses()) {
            $this->ticketError = 'هذه التذكرة مستخدمة بالكامل (' . $ticket->times_used . '/' . $ticket->max_uses . ').';
            return;
        }

        $remaining = max(0, (int)$ticket->max_uses - (int)$ticket->times_used);
        $table = Table::findOrFail($this->tableId);
        $batchId = (string) Str::uuid();
        $guestLabel = trim($this->guestName) ?: ($ticket->guest_name ?: ('ضيف طاولة ' . $table->number));
        $chairId = $this->selectedChairId ? (int)$this->selectedChairId : null;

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
                    'table_id' => $table->id,
                    'chair_id' => $chairId,
                    'guest_name' => $guestLabel,
                    'shisha_type' => $item['name'],
                    'quantity' => 1,
                    'notes' => trim((string)($item['notes'] ?? '')) ?: null,
                    'status' => 'pending',
                    'manager_approval_status' => 'approved',
                    'batch_id' => $batchId,
                    'target_kitchen' => $item['target_kitchen'] ?: 'shisha',
                    'source' => 'qr_table',
                ]);
                $ticket->useOnce($order->id);
                $sentQty++;
            }
        }

        if ($chairId) {
            Chair::where('id', $chairId)->update(['status' => 'occupied']);
        }
        if ($table->status === 'empty') {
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

    public function submitWithoutTicket()
    {
        $table = Table::findOrFail($this->tableId);
        if (!$table->qr_enabled) {
            session()->flash('error', 'الطلب الذاتي معطل حالياً لهذه الطاولة.');
            return;
        }

        $batchId = (string) Str::uuid();
        $guestLabel = trim($this->guestName) ?: ('ضيف طاولة ' . $table->number);
        $chairId = $this->selectedChairId ? (int)$this->selectedChairId : null;
        $count = 0;

        foreach ($this->cart as $item) {
            $baseNote = trim((string)($item['notes'] ?? ''));
            $fullNote = $baseNote ? ($baseNote . ' | بلا تذكرة') : 'بلا تذكرة';

            Order::create([
                'ticket_id' => null,
                'table_id' => $table->id,
                'chair_id' => $chairId,
                'guest_name' => $guestLabel,
                'shisha_type' => $item['name'],
                'quantity' => $item['quantity'],
                'notes' => $fullNote,
                'status' => 'pending',
                'manager_approval_status' => 'approved',
                'batch_id' => $batchId,
                'target_kitchen' => $item['target_kitchen'] ?: 'shisha',
                'source' => 'qr_table',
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
        $this->submittedMessage = "تم إرسال ({$count} صنف) للمطبخ بنجاح (بلا تذكرة) لطاولة رقم {$table->number}.";
        $this->cart = [];
        $this->showTicketPrompt = false;
        $this->orderSubmitted = true;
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

    public function render()
    {
        $table = Table::with(['chairs' => fn($q) => $q->orderBy('sort_order')->orderBy('number')])
            ->findOrFail($this->tableId);

        $visibleCategories = Category::where('is_visible', true)->orderBy('name')->pluck('name')->toArray();

        $allActiveProducts = Product::where('is_active', true);
        if (!empty($visibleCategories)) {
            $allActiveProducts->whereIn('category', $visibleCategories);
        }
        $grouped = $allActiveProducts->orderBy('category')->orderBy('sort_order')->orderBy('name')->get()->groupBy('category');

        $productsQuery = Product::where('is_active', true);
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
        $adImage = $table->ad_image ?: \App\Models\Setting::where('key', 'qr_global_ad_image')->value('value');

        return view('livewire.table-self-order', [
            'table' => $table,
            'categories' => $visibleCategories,
            'grouped' => $grouped,
            'products' => $products,
            'cartTotalQty' => $cartTotalQty,
            'cartTotalPrice' => $cartTotalPrice,
            'adImage' => $adImage,
        ])->layout('components.layouts.event', ['title' => 'طلب ذاتي - طاولة ' . $table->number]);
    }
}
