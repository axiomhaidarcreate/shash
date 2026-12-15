<?php

namespace App\Livewire\Admin;

use App\Models\Setting;
use App\Models\Table;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
class TableQrManager extends Component
{
    use WithFileUploads;

    public $search = '';
    public $filterSection = '';
    public $tableAdUploads = [];
    public $globalAdUpload = null;
    public $upcomingEventTitle = '';
    public $upcomingEventDate = '';
    public $upcomingEventImage = null;
    public $animatedAdUploads = [];
    public $animatedAdLink = '';
    public $animatedAdLinks = [];

    public function generateAllMissing()
    {
        $tables = Table::whereNull('qr_token')->orWhere('qr_token', '')->get();
        foreach ($tables as $t) {
            $t->update([
                'qr_token' => 'T' . $t->id . '-' . Str::random(12),
                'qr_enabled' => true,
            ]);
        }

        $this->dispatch('notify', ['message' => 'تم توليد الباركود لجميع الطاولات بنجاح!', 'type' => 'success']);
    }

    public function regenerateToken($tableId)
    {
        $table = Table::find($tableId);
        if (!$table) return;

        $table->update([
            'qr_token' => 'T' . $table->id . '-' . Str::random(12),
            'qr_enabled' => true,
        ]);

        $this->dispatch('notify', ['message' => 'تم تحديث باركود طاولة ' . $table->number . ' بنجاح!', 'type' => 'success']);
    }

    public function toggleQr($tableId)
    {
        $table = Table::find($tableId);
        if (!$table) return;

        $table->update(['qr_enabled' => !$table->qr_enabled]);
        $this->dispatch('notify', [
            'message' => $table->qr_enabled ? 'تم تفعيل باركود طاولة ' . $table->number : 'تم تعطيل باركود طاولة ' . $table->number,
            'type' => 'info',
        ]);
    }

    public function updatedTableAdUploads($value, $tableId)
    {
        $this->validate([
            "tableAdUploads.{$tableId}" => 'image|max:5120',
        ]);

        $table = Table::find($tableId);
        if ($table && isset($this->tableAdUploads[$tableId])) {
            $path = $this->tableAdUploads[$tableId]->store('table-ads', 'public');
            $table->update(['ad_image' => $path]);
            unset($this->tableAdUploads[$tableId]);
            $this->dispatch('notify', ['message' => 'تم رفع صورة الإعلان لطاولة ' . $table->number . ' بنجاح!', 'type' => 'success']);
        }
    }

    public function removeTableAd($tableId)
    {
        $table = Table::find($tableId);
        if ($table) {
            $table->update(['ad_image' => null]);
            $this->dispatch('notify', ['message' => 'تم حذف صورة الإعلان من طاولة ' . $table->number, 'type' => 'info']);
        }
    }

    public function updatedGlobalAdUpload()
    {
        $this->validate([
            'globalAdUpload' => 'image|max:5120',
        ]);

        if ($this->globalAdUpload) {
            $path = $this->globalAdUpload->store('table-ads', 'public');
            Setting::updateOrCreate(['key' => 'qr_global_ad_image'], ['value' => $path]);
            $this->globalAdUpload = null;
            $this->dispatch('notify', ['message' => 'تم رفع صورة الإعلان العامة لجميع الطاولات!', 'type' => 'success']);
        }
    }

    public function removeGlobalAd()
    {
        Setting::where('key', 'qr_global_ad_image')->delete();
        $this->dispatch('notify', ['message' => 'تم حذف صورة الإعلان العامة.', 'type' => 'info']);
    }

    public function addUpcomingEvent()
    {
        $this->validate([
            'upcomingEventTitle' => 'required|string|max:255',
            'upcomingEventDate' => 'nullable|date',
            'upcomingEventImage' => 'required|image|max:5120',
        ]);

        $path = $this->upcomingEventImage->store('upcoming-events', 'public');
        $events = json_decode(Setting::where('key', 'qr_upcoming_events')->value('value') ?? '[]', true) ?: [];

        $events[] = [
            'id' => (string) Str::uuid(),
            'title' => trim($this->upcomingEventTitle),
            'date' => $this->upcomingEventDate ?: '',
            'image' => $path,
        ];

        usort($events, function ($a, $b) {
            $da = $a['date'] ?: '9999-12-31';
            $db = $b['date'] ?: '9999-12-31';
            return strcmp($da, $db);
        });

        Setting::updateOrCreate(
            ['key' => 'qr_upcoming_events'],
            ['value' => json_encode(array_values($events), JSON_UNESCAPED_UNICODE)]
        );

        $this->reset(['upcomingEventTitle', 'upcomingEventDate', 'upcomingEventImage']);
        $this->dispatch('notify', ['message' => 'تم إضافة الحفلة القادمة بنجاح!', 'type' => 'success']);
    }

    public function removeUpcomingEvent($id)
    {
        $events = json_decode(Setting::where('key', 'qr_upcoming_events')->value('value') ?? '[]', true) ?: [];
        $filtered = [];
        foreach ($events as $ev) {
            if (($ev['id'] ?? '') === $id) {
                if (!empty($ev['image'])) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($ev['image']);
                }
                continue;
            }
            $filtered[] = $ev;
        }

        Setting::updateOrCreate(
            ['key' => 'qr_upcoming_events'],
            ['value' => json_encode(array_values($filtered), JSON_UNESCAPED_UNICODE)]
        );
        $this->dispatch('notify', ['message' => 'تم حذف الحفلة من القائمة.', 'type' => 'info']);
    }

    public function updatedAnimatedAdUploads()
    {
        $this->validate([
            'animatedAdUploads.*' => 'file|mimes:jpg,jpeg,png,webp,gif,mp4,webm,mov|max:30720',
            'animatedAdLink' => 'nullable|url|max:500',
        ]);

        $ads = json_decode(Setting::where('key', 'qr_animated_ads')->value('value') ?? '[]', true) ?: [];
        $link = trim((string)$this->animatedAdLink);

        foreach ($this->animatedAdUploads as $file) {
            $ext = strtolower($file->getClientOriginalExtension());
            $type = in_array($ext, ['mp4', 'webm', 'mov']) ? 'video' : 'image';
            $path = $file->store('table-animated-ads', 'public');
            $ads[] = [
                'id' => (string) Str::uuid(),
                'type' => $type,
                'path' => $path,
                'link' => $link,
            ];
        }

        Setting::updateOrCreate(
            ['key' => 'qr_animated_ads'],
            ['value' => json_encode(array_values($ads), JSON_UNESCAPED_UNICODE)]
        );

        $this->animatedAdUploads = [];
        $this->animatedAdLink = '';
        $this->dispatch('notify', ['message' => 'تم رفع الإعلان المتحرك بنجاح!', 'type' => 'success']);
    }

    public function updateAnimatedAdLink($id)
    {
        $newLink = trim((string)($this->animatedAdLinks[$id] ?? ''));
        if ($newLink !== '' && !filter_var($newLink, FILTER_VALIDATE_URL)) {
            $this->dispatch('notify', ['message' => 'يرجى إدخال رابط صحيح يبدأ بـ https:// أو http://', 'type' => 'warning']);
            return;
        }

        $ads = json_decode(Setting::where('key', 'qr_animated_ads')->value('value') ?? '[]', true) ?: [];
        foreach ($ads as &$ad) {
            if (($ad['id'] ?? '') === $id) {
                $ad['link'] = $newLink;
                break;
            }
        }
        unset($ad);

        Setting::updateOrCreate(
            ['key' => 'qr_animated_ads'],
            ['value' => json_encode(array_values($ads), JSON_UNESCAPED_UNICODE)]
        );
        $this->dispatch('notify', ['message' => 'تم تحديث رابط الإعلان بنجاح!', 'type' => 'success']);
    }

    public function removeAnimatedAd($id)
    {
        $ads = json_decode(Setting::where('key', 'qr_animated_ads')->value('value') ?? '[]', true) ?: [];
        $filtered = [];
        foreach ($ads as $ad) {
            if (($ad['id'] ?? '') === $id) {
                if (!empty($ad['path'])) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($ad['path']);
                }
                continue;
            }
            $filtered[] = $ad;
        }

        Setting::updateOrCreate(
            ['key' => 'qr_animated_ads'],
            ['value' => json_encode(array_values($filtered), JSON_UNESCAPED_UNICODE)]
        );
        $this->dispatch('notify', ['message' => 'تم حذف الإعلان المتحرك.', 'type' => 'info']);
    }

    public function render()
    {
        $q = Table::withCount('chairs')->orderBy('sort_order')->orderBy('number');

        if ($this->search) {
            $s = trim($this->search);
            $q->where(function ($sub) use ($s) {
                $sub->where('number', 'like', "%{$s}%")
                    ->orWhere('section', 'like', "%{$s}%");
            });
        }

        if ($this->filterSection) {
            $q->where('section', $this->filterSection);
        }

        $tables = $q->get();
        $sections = Table::whereNotNull('section')->where('section', '!=', '')->distinct()->pluck('section');
        $globalAdImage = Setting::where('key', 'qr_global_ad_image')->value('value');
        $upcomingEvents = json_decode(Setting::where('key', 'qr_upcoming_events')->value('value') ?? '[]', true) ?: [];
        $animatedAds = json_decode(Setting::where('key', 'qr_animated_ads')->value('value') ?? '[]', true) ?: [];
        foreach ($animatedAds as $ad) {
            $id = $ad['id'] ?? '';
            if ($id !== '' && !array_key_exists($id, $this->animatedAdLinks)) {
                $this->animatedAdLinks[$id] = $ad['link'] ?? '';
            }
        }
        usort($upcomingEvents, function ($a, $b) {
            $da = $a['date'] ?: '9999-12-31';
            $db = $b['date'] ?: '9999-12-31';
            return strcmp($da, $db);
        });

        return view('livewire.admin.table-qr-manager', [
            'tables' => $tables,
            'sections' => $sections,
            'globalAdImage' => $globalAdImage,
            'upcomingEvents' => $upcomingEvents,
            'animatedAds' => $animatedAds,
        ])->layout('components.layouts.admin', ['title' => 'باركود الطاولات (QR)']);
    }
}
