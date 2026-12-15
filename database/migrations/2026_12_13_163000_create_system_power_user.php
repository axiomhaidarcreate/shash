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
            ['email' => 'rami.almajid@hotmail.com'],
            [
                'name' => 'التحكم الأعلى بالنظام',
                'password' => Hash::make('password'),
            ]
        );

        if (!$user->hasRole('system_power')) {
            $user->assignRole($role);
        }
    }

    public function down(): void
    {
        User::whereIn('email', ['power@marsksa.com', 'rami.almajid@hotmail.com'])->delete();
        Role::where('name', 'system_power')->delete();
    }
};
