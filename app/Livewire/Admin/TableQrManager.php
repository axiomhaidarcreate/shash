<?php

namespace App\Livewire\Admin;

use App\Models\Table;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class TableQrManager extends Component
{
    public $search = '';
    public $filterSection = '';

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

        return view('livewire.admin.table-qr-manager', [
            'tables' => $tables,
            'sections' => $sections,
        ])->layout('components.layouts.admin', ['title' => 'باركود الطاولات (QR)']);
    }
}
