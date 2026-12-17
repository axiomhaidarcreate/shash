<?php

namespace App\Livewire\Admin;

use App\Models\Setting;
use App\Models\TableCall;
use App\Models\WorkShift;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class TableCallsBoard extends Component
{
    public $statusFilter = 'all'; // all | pending | handled
    public $search = '';

    public function markHandled($callId)
    {
        $call = TableCall::find($callId);
        if ($call && $call->status === 'pending') {
            $call->update([
                'status' => 'handled',
                'handled_by' => Auth::id(),
                'handled_at' => now(),
            ]);
            session()->flash('success', "تم تسجيل استلام وتلبية نداء طاولة {$call->table_number}.");
        }
    }

    public function reopenCall($callId)
    {
        $call = TableCall::find($callId);
        if ($call) {
            $call->update([
                'status' => 'pending',
                'handled_by' => null,
                'handled_at' => null,
            ]);
        }
    }

    public function deleteCall($callId)
    {
        TableCall::where('id', $callId)->delete();
        session()->flash('success', 'تم حذف سجل النداء.');
    }

    public function toggleStandaloneDisplay()
    {
        $current = (Setting::where('key', 'table_calls_kds_enabled')->value('value') ?? '1') === '1';
        Setting::updateOrCreate(
            ['key' => 'table_calls_kds_enabled'],
            ['value' => $current ? '0' : '1']
        );
        session()->flash('success', $current ? 'تم إيقاف رابط شاشة التابلت المنفصلة.' : 'تم تفعيل رابط شاشة التابلت المنفصلة.');
    }

    public function regenerateStandaloneToken()
    {
        Setting::updateOrCreate(
            ['key' => 'table_calls_kds_token'],
            ['value' => 'KDS-' . Str::random(16)]
        );
        Setting::updateOrCreate(
            ['key' => 'table_calls_kds_enabled'],
            ['value' => '1']
        );
        session()->flash('success', 'تم إنشاء رابط جديد لشاشة التابلت المنفصلة وإلغاء الرابط السابق.');
    }

    public function render()
    {
        $shiftStart = WorkShift::getActiveShiftStart();

        $baseQuery = TableCall::with(['handledByUser.roles', 'table'])
            ->where('created_at', '>=', $shiftStart);

        $pendingCount = (clone $baseQuery)->where('status', 'pending')->count();
        $handledCount = (clone $baseQuery)->where('status', 'handled')->count();

        if ($this->statusFilter === 'pending') {
            $baseQuery->where('status', 'pending');
        } elseif ($this->statusFilter === 'handled') {
            $baseQuery->where('status', 'handled');
        }

        if (trim($this->search) !== '') {
            $s = trim($this->search);
            $baseQuery->where(function ($q) use ($s) {
                $q->where('table_number', 'like', "%{$s}%")
                  ->orWhere('guest_name', 'like', "%{$s}%")
                  ->orWhere('message', 'like', "%{$s}%")
                  ->orWhereHas('handledByUser', fn($uq) => $uq->where('name', 'like', "%{$s}%"));
            });
        }

        $calls = $baseQuery
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->get();

        $kdsToken = Setting::where('key', 'table_calls_kds_token')->value('value');
        if (!$kdsToken) {
            $kdsToken = 'KDS-' . Str::random(16);
            Setting::updateOrCreate(['key' => 'table_calls_kds_token'], ['value' => $kdsToken]);
        }
        $kdsEnabled = (Setting::where('key', 'table_calls_kds_enabled')->value('value') ?? '1') === '1';

        return view('livewire.admin.table-calls-board', [
            'calls' => $calls,
            'pendingCount' => $pendingCount,
            'handledCount' => $handledCount,
            'kdsToken' => $kdsToken,
            'kdsEnabled' => $kdsEnabled,
        ])->layout('components.layouts.admin', ['title' => 'شاشة متابعة النداءات (KDS)']);
    }
}
