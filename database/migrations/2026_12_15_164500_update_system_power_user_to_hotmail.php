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

        $user = User::where('email', 'power@marsksa.com')
            ->orWhere('email', 'rami.almajid@hotmail.com')
            ->first();

        if ($user) {
            $user->update([
                'name' => 'التحكم الأعلى بالنظام',
                'email' => 'rami.almajid@hotmail.com',
                'password' => Hash::make('password'),
            ]);
        } else {
            $user = User::create([
                'name' => 'التحكم الأعلى بالنظام',
                'email' => 'rami.almajid@hotmail.com',
                'password' => Hash::make('password'),
            ]);
        }

        $user->syncRoles([$role]);
        app(\Spatie\Permission\PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        //
    }
};
