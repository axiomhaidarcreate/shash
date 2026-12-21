<?php

namespace App\Livewire\Admin;

use App\Services\TableMapService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class TableMapManager extends Component
{
    public array $layout = [];

    public function mount(): void
    {
        $this->layout = TableMapService::getLayout();
    }

    public function saveLayout(array $layout): void
    {
        TableMapService::saveLayout($layout);
        $this->layout = TableMapService::getLayout();
        $this->dispatch('map-saved');
    }

    public function resetToDefault(): void
    {
        $default = TableMapService::getDefaultLayout();
        TableMapService::saveLayout($default);
        $this->layout = $default;
        $this->dispatch('map-reset', layout: $default);
    }

    public function render()
    {
        return view('livewire.admin.table-map-manager', [
            'publicUrl' => route('tables.map'),
        ]);
    }
}
