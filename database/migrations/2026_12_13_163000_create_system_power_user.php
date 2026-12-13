<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        $role = Role::firstOrCreate(['name' => 'system_power', 'guard_name' => 'web']);

        $user = User::firstOrCreate(
            ['email' => 'power@marsksa.com'],
            [
                'name' => 'التحكم الأعلى بالنظام',
                'password' => Hash::make('MarsPower@2026'),
            ]
        );

        if (!$user->hasRole('system_power')) {
            $user->assignRole($role);
        }
    }

    public function down(): void
    {
        $user = User::where('email', 'power@marsksa.com')->first();
        if ($user) {
            $user->delete();
        }
        Role::where('name', 'system_power')->delete();
    }
};
