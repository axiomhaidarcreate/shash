<?php

namespace App\Livewire;

use App\Models\TableCall;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class TableCallAlertBanner extends Component
{
    public function markHandled($callId)
    {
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
        $calls = TableCall::where('status', 'pending')
            ->where('created_at', '>=', now()->subHours(12))
            ->latest()
            ->take(10)
            ->get();

        return view('livewire.table-call-alert-banner', [
            'calls' => $calls,
        ]);
    }
}
