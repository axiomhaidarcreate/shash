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

        return view('livewire.admin.table-qr-manager', [
            'tables' => $tables,
            'sections' => $sections,
            'globalAdImage' => $globalAdImage,
        ])->layout('components.layouts.admin', ['title' => 'باركود الطاولات (QR)']);
    }
}
