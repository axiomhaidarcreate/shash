<?php

namespace App\Livewire;

use App\Models\Setting;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.event')]
class SystemPowerBoard extends Component
{
    public $systemShutdown = false;

    public function mount()
    {
        $this->systemShutdown = Setting::where('key', 'system_shutdown')->value('value') === '1';
    }

    public function toggleSystemShutdown()
    {
        $this->systemShutdown = !$this->systemShutdown;

        Setting::updateOrCreate(
            ['key' => 'system_shutdown'],
            ['value' => $this->systemShutdown ? '1' : '0']
        );

        session()->flash('success', $this->systemShutdown
            ? 'تم إيقاف النظام بالكامل على جميع الحسابات بما فيها حساب المدير.'
            : 'تم تشغيل النظام بالكامل — عادت جميع الحسابات والبيانات للعمل.'
        );
    }

    public function render()
    {
        return view('livewire.system-power-board')
            ->layout('components.layouts.event', ['title' => 'التحكم بتشغيل وإيقاف النظام']);
    }
}
