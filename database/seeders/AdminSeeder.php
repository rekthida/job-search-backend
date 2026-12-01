<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $adminRole = Role::where('name', 'admin')->firstOrFail();

        User::updateOrCreate(
            ['email' => 'money.sansoem@jobsearch.com'],
            [
                'role_id' => $adminRole->id,
                'name' => 'System Administrator',
                'password' => Hash::make('Admin@123456'),
                'status' => 'active',
            ]
        );
    }
}
