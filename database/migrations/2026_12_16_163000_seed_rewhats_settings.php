<?php

use App\Models\Setting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $pairs = [
            'messaging_enabled' => '1',
            'messaging_type' => 'rewhats',
            'rewhats_base_url' => 'https://rewhats.reit.sa',
            'rewhats_device_token' => 'YfwmUAoEE7XHQPhPfL2rQ6kpRnYoxZQS',
            'rewhats_api_key' => '9aHZPqieJYbkNUOyhuw0VC6Fz8Q9y0WAnS7szOVqiT8rF1wvtCKQHxYSWxEiuZ9ArDKTrq19a8QUuPo0',
            'rewhats_api_url' => 'https://rewhats.reit.sa/api/sendMessage',
            'rewhats_instance_id' => '26082',
            'rewhats_access_token' => 'PpOdRlVgPeK9tifP6BQSEofWNbLArCsy2c4N6AHHsmbLG6WsUCyaGvhs8XhxsrD4htcPnK1Bzvk34UPX',
        ];

        foreach ($pairs as $k => $v) {
            Setting::updateOrCreate(['key' => $k], ['value' => $v]);
        }
    }

    public function down(): void
    {
        //
    }
};
