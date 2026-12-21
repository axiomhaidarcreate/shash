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

    public function syncFromDatabase(string $section = 'صالة الحفلات'): void
    {
        $synced = TableMapService::buildLayoutFromDatabase($section);
        TableMapService::saveLayout($synced);
        $this->layout = TableMapService::getLayout();
        $this->dispatch('map-reset', layout: $this->layout);
    }

    public function resetToDefault(): void
    {
        $this->syncFromDatabase('صالة الحفلات');
    }

    public function render()
    {
        return view('livewire.admin.table-map-manager', [
            'publicUrl' => route('tables.map'),
        ]);
    }
}
