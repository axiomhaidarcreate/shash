<?php

namespace App\Livewire;

use App\Services\TableMapService;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.standalone-map')]
class TableMapPublic extends Component
{
    public function render()
    {
        return view('livewire.table-map-public', [
            'layout' => TableMapService::getLayout(),
        ]);
    }
}
