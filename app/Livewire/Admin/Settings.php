<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use App\Models\Table;
use Illuminate\Support\Str;
use App\Models\WorkShift;
use App\Models\Chair;
use App\Services\ShiftService;
use Carbon\Carbon;
use App\Models\Setting;

class Settings extends Component
{
    public $loungeName = 'لاونج الشيشة';
    public $tableCount = 10;
    public $newTableNumber = '';
    public $newTableCapacity = 4;
    public $newTableSection = '';

    // Edit Table State
    public $editingTableId = null;
    public $editTableNumber = '';
    public $editTableCapacity = 4;
    public $editTableSection = '';

    // Section Management State
    public $newSectionName = '';
    public $editingSectionId = null;
    public $editSectionName = '';

    // General Settings
    public $working_hours_start = '16:00';
    public $working_hours_end = '04:00';
    public $notifications_enabled = true;
    public $lounge_phone = '';
    public $lounge_address = '';
    public $app_theme = 'dark';
    public $manager_pin = '7925';

    // Messaging Settings
    public $messaging_enabled = false;
    public $messaging_type = 'whatsapp';
    public $messaging_api_url = '';
    public $sms_saudi_username = '';
    public $sms_saudi_password = '';
    public $sms_saudi_sender = '';
    public $sms_saudi_endpoint = 'https://sms.sms-saudi.com/api/sendsms.aspx';
    public $rewhats_base_url = 'https://rewhats.reit.sa';
    public $rewhats_device_token = 'YfwmUAoEE7XHQPhPfL2rQ6kpRnYoxZQS';
    public $rewhats_api_key = '';
    public $rewhats_api_url = 'https://rewhats.reit.sa/api/sendMessage';
    public $rewhats_instance_id = '26082';
    public $rewhats_access_token = 'PpOdRlVgPeK9tifP6BQSEofWNbLArCsy2c4N6AHHsmbLG6WsUCyaGvhs8XhxsrD4htcPnK1Bzvk34UPX';
    public $ultramsg_instance_id = '';
    public $ultramsg_token = '';
    public $ultramsg_status = null;
    public $ultramsg_qr_data = null;
    public $sms_test_phone = '';
    public $sms_test_result = null;

    public $whatsapp_welcome_template = '';
    public $whatsapp_points_updated_template = '';
    public $whatsapp_reward_reached_template = '';

    // System Maintenance & Updates
    public $systemActionOutput = null;
    public $systemActionStatus = null; // 'success' or 'error'

    public function mount()
    {
        $settings = \App\Models\Setting::all()->pluck('value', 'key')->toArray();
        $this->loungeName = $settings['lounge_name'] ?? 'لاونج الشيشة';
        $this->working_hours_start = $settings['shift_start_time'] ?? '16:00';
        $this->working_hours_end = $settings['shift_end_time'] ?? '04:00';
        $this->notifications_enabled = ($settings['notifications_enabled'] ?? '1') == '1';
        $this->lounge_phone = $settings['lounge_phone'] ?? '';
        $this->lounge_address = $settings['lounge_address'] ?? '';
        $this->app_theme = $settings['app_theme'] ?? 'dark';
        $this->manager_pin = $settings['manager_pin'] ?? '7925';
        $this->messaging_enabled = ($settings['messaging_enabled'] ?? '0') == '1';
        $this->messaging_type = $settings['messaging_type'] ?? 'whatsapp';
        $this->messaging_api_url = $settings['messaging_api_url'] ?? '';
        $this->sms_saudi_username = $settings['sms_saudi_username'] ?? '';
        $this->sms_saudi_password = $settings['sms_saudi_password'] ?? '';
        $this->sms_saudi_sender = $settings['sms_saudi_sender'] ?? '';
        $this->sms_saudi_endpoint = $settings['sms_saudi_endpoint'] ?? 'https://sms.sms-saudi.com/api/sendsms.aspx';
        $this->rewhats_base_url = $settings['rewhats_base_url'] ?? 'https://rewhats.reit.sa';
        $this->rewhats_device_token = $settings['rewhats_device_token'] ?? 'YfwmUAoEE7XHQPhPfL2rQ6kpRnYoxZQS';
        $this->rewhats_api_key = $settings['rewhats_api_key'] ?? '';
        $this->rewhats_api_url = filter_var($settings['rewhats_api_url'] ?? '', FILTER_VALIDATE_URL)
            ? $settings['rewhats_api_url']
            : 'https://rewhats.reit.sa/api/sendMessage';
        $this->rewhats_instance_id = $settings['rewhats_instance_id'] ?? '26082';
        $this->rewhats_access_token = $settings['rewhats_access_token'] ?? 'PpOdRlVgPeK9tifP6BQSEofWNbLArCsy2c4N6AHHsmbLG6WsUCyaGvhs8XhxsrD4htcPnK1Bzvk34UPX';
        $this->ultramsg_instance_id = $settings['ultramsg_instance_id'] ?? (string) env('WHATSAPP_INSTANCE_ID', '');
        $this->ultramsg_token = $settings['ultramsg_token'] ?? (string) env('WHATSAPP_API_TOKEN', '');

        $this->whatsapp_welcome_template = $settings['whatsapp_welcome_template'] ?? '';
        $this->whatsapp_points_updated_template = $settings['whatsapp_points_updated_template'] ?? '';
        $this->whatsapp_reward_reached_template = $settings['whatsapp_reward_reached_template'] ?? '';

    }

    public function addTable()
    {
        $this->validate([
            'newTableNumber' => 'required|string|max:20',
            'newTableCapacity' => 'required|integer|min:1|max:20',
            'newTableSection' => 'required|string|exists:sections,name',
        ]);

        $table = Table::create([
            'number' => $this->newTableNumber,
            'capacity' => $this->newTableCapacity,
            'section' => $this->newTableSection,
            'sort_order' => Table::where('section', $this->newTableSection)->max('sort_order') + 1,
        ]);

        for ($i = 1; $i <= $this->newTableCapacity; $i++) {
            $table->chairs()->create([
                'number' => (string)$i,
                'status' => 'empty',
                'sort_order' => $i
            ]);
        }

        $this->reset(['newTableNumber', 'newTableSection']);
        $this->newTableCapacity = 4;
        session()->flash('success', 'تم إضافة الطاولة بنجاح!');
    }

    public function editTable($id)
    {
        $table = Table::find($id);
        if ($table) {
            $this->editingTableId = $table->id;
            $this->editTableNumber = $table->number;
            $this->editTableCapacity = $table->capacity;
            $this->editTableSection = $table->section ?? '';
        }
    }

    public function updateTable()
    {
        $this->validate([
            'editTableNumber' => 'required|string|max:20',
            'editTableCapacity' => 'required|integer|min:1|max:20',
            'editTableSection' => 'required|string|exists:sections,name',
        ]);

        $table = Table::find($this->editingTableId);
        if ($table) {
            $table->update([
                'number' => $this->editTableNumber,
                'capacity' => $this->editTableCapacity,
                'section' => $this->editTableSection,
            ]);
            
            // Adjust chairs if capacity changed
            $currentChairsCount = $table->chairs()->count();
            if ($this->editTableCapacity > $currentChairsCount) {
                for ($i = $currentChairsCount + 1; $i <= $this->editTableCapacity; $i++) {
                    $table->chairs()->create([
                        'number' => (string)$i,
                        'status' => 'empty',
                        'sort_order' => $i
                    ]);
                }
            } elseif ($this->editTableCapacity < $currentChairsCount) {
                // Delete extra empty chairs if possible, or just delete the last ones
                $chairsToDelete = $table->chairs()->orderBy('sort_order', 'desc')->take($currentChairsCount - $this->editTableCapacity)->get();
                foreach($chairsToDelete as $chair) {
                    $chair->delete();
                }
            }
            
            session()->flash('success', 'تم تحديث الطاولة بنجاح!');
        }

        $this->cancelEdit();
    }

    public function cancelEdit()
    {
        $this->reset(['editingTableId', 'editTableNumber', 'editTableCapacity', 'editTableSection']);
    }

    public function addSection()
    {
        $this->validate([
            'newSectionName' => 'required|string|max:50|unique:sections,name',
        ]);

        \App\Models\Section::create([
            'name' => $this->newSectionName,
        ]);

        $this->newSectionName = '';
        session()->flash('success', 'تم إضافة القسم/الصالة بنجاح!');
    }

    public function editSection($id)
    {
        $section = \App\Models\Section::find($id);
        if ($section) {
            $this->editingSectionId = $section->id;
            $this->editSectionName = $section->name;
        }
    }

    public function updateSection()
    {
        $this->validate([
            'editSectionName' => 'required|string|max:50|unique:sections,name,' . $this->editingSectionId,
        ]);

        $section = \App\Models\Section::find($this->editingSectionId);
        if ($section) {
            $oldName = $section->name;
            $section->update([
                'name' => $this->editSectionName,
            ]);

            // Update all tables in this section to the new name
            Table::where('section', $oldName)->update([
                'section' => $this->editSectionName,
            ]);

            session()->flash('success', 'تم تحديث القسم/الصالة بنجاح!');
        }

        $this->cancelEditSection();
    }

    public function cancelEditSection()
    {
        $this->reset(['editingSectionId', 'editSectionName']);
    }

    public function deleteSection($id)
    {
        $section = \App\Models\Section::find($id);
        if ($section) {
            Table::where('section', $section->name)->update(['section' => null]);
            $section->delete();
            session()->flash('success', 'تم حذف القسم/الصالة بنجاح.');
        }
    }

    public function deleteTable($id)
    {
        Table::destroy($id);
        session()->flash('success', 'تم حذف الطاولة وكافة كراسيها.');
    }

    public function addChair($tableId)
    {
        $table = Table::find($tableId);
        if ($table) {
            $count = $table->chairs()->count();
            $table->chairs()->create([
                'number' => (string)($count + 1),
                'status' => 'empty',
                'sort_order' => $count + 1
            ]);
            $table->increment('capacity');
            session()->flash('success', 'تم إضافة الكرسي بنجاح.');
        }
    }

    public function removeChair($chairId)
    {
        $chair = Chair::find($chairId);
        if ($chair) {
            $table = $chair->table;
            $chair->delete();
            if ($table) {
                $table->decrement('capacity');
            }
            session()->flash('success', 'تم حذف الكرسي بنجاح.');
        }
    }

    public function resetChair($chairId)
    {
        $chair = Chair::find($chairId);
        if ($chair) {
            $chair->update(['status' => 'empty']);
            
            // Check if all chairs are empty now
            $table = $chair->table;
            if ($table && !$table->chairs()->where('status', '!=', 'empty')->exists()) {
                $table->update(['status' => 'empty']);
            }
            session()->flash('success', 'تم تحرير الكرسي بنجاح.');
        }
    }

    public function renameChair($chairId, $newName)
    {
        $chair = Chair::find($chairId);
        if ($chair && !empty(trim($newName))) {
            $chair->update(['number' => trim($newName)]);
            session()->flash('success', 'تم إعادة تسمية الكرسي بنجاح.');
        }
    }

    public function resetTable($id)
    {
        $table = Table::find($id);
        if ($table) {
            $table->status = 'empty';
            $table->save();
            $table->chairs()->update(['status' => 'empty']);
        }
    }

    public function resetAllTables()
    {
        Table::query()->update(['status' => 'empty']);
        Chair::query()->update(['status' => 'empty']);
        session()->flash('success', 'تم إعادة تعيين جميع الطاولات والكراسي.');
    }

    public function moveTableUp($tableId)
    {
        $table = Table::find($tableId);
        if (!$table) return;

        // Find the previous table in the same section (lower sort_order)
        $prevTable = Table::where('section', $table->section)
            ->where('sort_order', '<', $table->sort_order)
            ->orderBy('sort_order', 'desc')
            ->first();

        if ($prevTable) {
            $tempOrder = $table->sort_order;
            $table->sort_order = $prevTable->sort_order;
            $prevTable->sort_order = $tempOrder;
            $table->save();
            $prevTable->save();
        }
    }

    public function moveTableDown($tableId)
    {
        $table = Table::find($tableId);
        if (!$table) return;

        // Find the next table in the same section (higher sort_order)
        $nextTable = Table::where('section', $table->section)
            ->where('sort_order', '>', $table->sort_order)
            ->orderBy('sort_order', 'asc')
            ->first();

        if ($nextTable) {
            $tempOrder = $table->sort_order;
            $table->sort_order = $nextTable->sort_order;
            $nextTable->sort_order = $tempOrder;
            $table->save();
            $nextTable->save();
        }
    }

    public function useDefaultWelcomeTemplate()
    {
        $this->whatsapp_welcome_template = "مرحباً بك *{name}* في برنامج الولاء! 🎉\n\n🔑 رقم اشتراكك: *{subscription_number}*\n📱 احتفظ بهذا الرقم لتتبع نقاطك.{offer_details}\n\nنسعد بخدمتك دائماً! 💛";
    }

    public function useDefaultPointsTemplate()
    {
        $this->whatsapp_points_updated_template = "مرحباً *{name}* 👋\n\n✅ تم إضافة *{points_added}* نقطة إلى حسابك{reason}\n\n📊 رصيدك الحالي: *{remaining_points}* نقطة\n{next_reward}\nشكراً لزيارتك! 💛";
    }

    public function useDefaultRedemptionTemplate()
    {
        $this->whatsapp_reward_reached_template = "مرحباً *{name}* 🎉\n\n🎁 تم استبدال *{points_used}* نقطة بنجاح!\n📦 المكافأة: *{reward_name}*\n\n📊 رصيدك المتبقي: *{remaining_points}* نقطة\n\nاستمر في جمع النقاط للحصول على مكافآت أكثر! 💛";
    }

    public function saveGeneralSettings()
    {
        $keys = [
            'lounge_name' => $this->loungeName,
            'shift_start_time' => $this->working_hours_start,
            'shift_end_time' => $this->working_hours_end,
            'notifications_enabled' => $this->notifications_enabled ? '1' : '0',
            'lounge_phone' => $this->lounge_phone,
            'lounge_address' => $this->lounge_address,
            'app_theme' => $this->app_theme,
            'manager_pin' => $this->manager_pin,
            'messaging_enabled' => $this->messaging_enabled ? '1' : '0',
            'messaging_type' => $this->messaging_type,
            'messaging_api_url' => $this->messaging_api_url,
            'sms_saudi_username' => $this->sms_saudi_username,
            'sms_saudi_password' => $this->sms_saudi_password,
            'sms_saudi_sender' => $this->sms_saudi_sender,
            'sms_saudi_endpoint' => $this->sms_saudi_endpoint,
            'rewhats_base_url' => $this->rewhats_base_url,
            'rewhats_device_token' => $this->rewhats_device_token,
            'rewhats_api_key' => $this->rewhats_api_key,
            'rewhats_api_url' => filter_var($this->rewhats_api_url, FILTER_VALIDATE_URL)
                ? $this->rewhats_api_url
                : 'https://rewhats.reit.sa/api/sendMessage',
            'rewhats_instance_id' => $this->rewhats_instance_id,
            'rewhats_access_token' => $this->rewhats_access_token,
            'ultramsg_instance_id' => $this->ultramsg_instance_id,
            'ultramsg_token' => $this->ultramsg_token,
            'whatsapp_welcome_template' => $this->whatsapp_welcome_template,
            'whatsapp_points_updated_template' => $this->whatsapp_points_updated_template,
            'whatsapp_reward_reached_template' => $this->whatsapp_reward_reached_template,
        ];

        foreach ($keys as $key => $value) {
            \App\Models\Setting::updateOrCreate(['key' => $key], ['value' => $value]);
        }

        session()->flash('success', 'تم حفظ الإعدادات العامة بنجاح.');
    }

    public function sendTestSms()
    {
        $this->saveGeneralSettings();
        if (empty(trim($this->sms_test_phone))) {
            $this->sms_test_result = ['success' => false, 'message' => 'يرجى كتابة رقم جوال للتجربة (مثال: 05XXXXXXXX).'];
            return;
        }
        $this->sms_test_result = \App\Services\MessagingService::send(
            $this->sms_test_phone,
            'رسالة تجريبية من نظام ' . ($this->loungeName ?: 'مارس لاونج')
        );
    }

    public function fetchUltraMsgStatusAndQr()
    {
        $this->saveGeneralSettings();
        $this->ultramsg_status = null;
        $this->ultramsg_qr_data = null;

        $instanceId = trim($this->ultramsg_instance_id);
        $token = trim($this->ultramsg_token);
        if ($instanceId === '' || $token === '') {
            $this->ultramsg_status = 'يرجى إدخال Instance ID و Token أولاً.';
            return;
        }

        try {
            $statusResp = \Illuminate\Support\Facades\Http::timeout(12)->get("https://api.ultramsg.com/{$instanceId}/instance/status", [
                'token' => $token,
            ]);
            $statusJson = $statusResp->json();
            $accountStatus = $statusJson['status']['accountStatus']['status'] ?? ($statusJson['error'] ?? 'غير معروف');
            $this->ultramsg_status = 'حالة الجلسة: ' . $accountStatus;

            if ($accountStatus !== 'authenticated') {
                $qrResp = \Illuminate\Support\Facades\Http::timeout(12)->get("https://api.ultramsg.com/{$instanceId}/instance/qrCode", [
                    'token' => $token,
                ]);
                $contentType = (string) $qrResp->header('Content-Type');
                if ($qrResp->successful()) {
                    if (str_contains($contentType, 'image')) {
                        $this->ultramsg_qr_data = 'data:' . $contentType . ';base64,' . base64_encode($qrResp->body());
                    } else {
                        $qrJson = $qrResp->json();
                        if (!empty($qrJson['qrCode'])) {
                            $this->ultramsg_qr_data = $qrJson['qrCode'];
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            $this->ultramsg_status = 'خطأ في الاتصال بـ UltraMsg: ' . $e->getMessage();
        }
    }

    public function startShiftManual(ShiftService $shiftService)
    {
        $activeShift = WorkShift::where('status', 'open')->first();
        if ($activeShift) {
            session()->flash('error', 'الفترة المحاسبية مفتوحة بالفعل.');
            return;
        }

        $shiftService->startShift(auth()->id());
        session()->flash('success', 'تم فتح الفترة المحاسبية يدوياً بنجاح.');
    }

    public function closeShiftManual(ShiftService $shiftService)
    {
        $activeShift = WorkShift::where('status', 'open')->first();
        if (!$activeShift) {
            session()->flash('error', 'لا توجد فترة محاسبية نشطة لإغلاقها.');
            return;
        }

        $shiftService->closeShift(auth()->id());
        session()->flash('success', 'تم إغلاق الفترة المحاسبية يدوياً بنجاح.');
    }

    public function runMigration()
    {
        $this->systemActionOutput = null;
        try {
            \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
            $output = \Illuminate\Support\Facades\Artisan::output();
            $this->systemActionStatus = 'success';
            $this->systemActionOutput = "تم تحديث قاعدة البيانات (Migrations) بنجاح:\n\n" . (trim($output) ?: 'لا توجد جداول أو تعديلات جديدة لتطبيقها.');
            session()->flash('success', 'تم تنفيذ تحديث قاعدة البيانات بنجاح.');
        } catch (\Throwable $e) {
            $this->systemActionStatus = 'error';
            $this->systemActionOutput = "فشل تحديث قاعدة البيانات:\n" . $e->getMessage();
            session()->flash('error', 'حدث خطأ أثناء تحديث قاعدة البيانات.');
        }
    }

    public function updateSystem()
    {
        $this->systemActionOutput = null;
        $log = [];
        try {
            // 1. Git pull if shell_exec is enabled on hosting
            if (function_exists('shell_exec')) {
                $baseDir = base_path();
                $gitPull = shell_exec("cd \"{$baseDir}\" && git pull origin main 2>&1");
                if ($gitPull) {
                    $log[] = "=== سحب التحديثات (Git Pull) ===\n" . trim($gitPull);
                }
            }

            // 2. Run migrations
            \Illuminate\Support\Facades\Artisan::call('migrate', ['--force' => true]);
            $migOutput = \Illuminate\Support\Facades\Artisan::output();
            $log[] = "=== تحديث قاعدة البيانات (Migrations) ===\n" . (trim($migOutput) ?: 'قاعدة البيانات محدثة بالكامل.');

            // 3. Clear and optimize caches
            \Illuminate\Support\Facades\Artisan::call('view:clear');
            \Illuminate\Support\Facades\Artisan::call('cache:clear');
            \Illuminate\Support\Facades\Artisan::call('config:clear');
            \Illuminate\Support\Facades\Artisan::call('route:clear');
            $log[] = "=== مسح وتحديث ملفات التخزين المؤقت (Cache) ===\nتم مسح الكاش والمشاهد بنجاح.";

            $this->systemActionStatus = 'success';
            $this->systemActionOutput = implode("\n\n", $log);
            session()->flash('success', 'تم تحديث النظام وقاعدة البيانات ومسح التخزين المؤقت بنجاح!');
        } catch (\Throwable $e) {
            $this->systemActionStatus = 'error';
            $this->systemActionOutput = "حدث خطأ أثناء تحديث النظام:\n" . $e->getMessage();
            session()->flash('error', 'حدث خطأ أثناء تحديث النظام.');
        }
    }

    public function clearSystemCache()
    {
        $this->systemActionOutput = null;
        try {
            \Illuminate\Support\Facades\Artisan::call('view:clear');
            \Illuminate\Support\Facades\Artisan::call('cache:clear');
            \Illuminate\Support\Facades\Artisan::call('config:clear');
            \Illuminate\Support\Facades\Artisan::call('route:clear');
            $this->systemActionStatus = 'success';
            $this->systemActionOutput = "تم مسح كافة ملفات التخزين المؤقت (Views, Config, Cache, Routes) بنجاح.";
            session()->flash('success', 'تم تفريغ الكاش وتحديث النظام بنجاح.');
        } catch (\Throwable $e) {
            $this->systemActionStatus = 'error';
            $this->systemActionOutput = "فشل مسح الكاش:\n" . $e->getMessage();
            session()->flash('error', 'حدث خطأ أثناء مسح الكاش.');
        }
    }

    public function render()
    {
        $tables = Table::with('chairs')->orderBy('sort_order')->orderBy('id')->get();
        $sections = \App\Models\Section::orderBy('name')->get();
        $activeShift = WorkShift::where('status', 'open')->first();

        return view('livewire.admin.settings', [
            'tables' => $tables,
            'sections' => $sections,
            'activeShift' => $activeShift,
        ])->layout('components.layouts.admin');
    }
}
