<?php

namespace App\Livewire;

use App\Models\Setting;
use App\Models\TableCall;
use App\Models\WorkShift;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.event')]
class TableCallsDisplay extends Component
{
    public $token;
    public $statusFilter = 'all'; // all | pending | handled

    public function mount($token)
    {
        $this->token = $token;
        $savedToken = Setting::where('key', 'table_calls_kds_token')->value('value');
        abort_if(!$savedToken || !hash_equals($savedToken, (string)$token), 404);
    }

    public function markHandled($callId)
    {
        $enabled = (Setting::where('key', 'table_calls_kds_enabled')->value('value') ?? '1') === '1';
        if (!$enabled) return;

        $call = TableCall::find($callId);
        if ($call && $call->status === 'pending') {
            $call->update([
                'status' => 'handled',
                'handled_by' => Auth::id(),
                'handled_at' => now(),
            ]);
        }
    }

    public function render()
    {
        $savedToken = Setting::where('key', 'table_calls_kds_token')->value('value');
        $isValidToken = $savedToken && hash_equals($savedToken, (string)$this->token);
        $isEnabled = (Setting::where('key', 'table_calls_kds_enabled')->value('value') ?? '1') === '1';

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

        $calls = $baseQuery
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->get();

        return view('livewire.table-calls-display', [
            'isValidToken' => $isValidToken,
            'isEnabled' => $isEnabled,
            'calls' => $calls,
            'pendingCount' => $pendingCount,
            'handledCount' => $handledCount,
        ])->layout('components.layouts.event', ['title' => 'شاشة النداءات المباشرة (KDS)']);
    }
}
