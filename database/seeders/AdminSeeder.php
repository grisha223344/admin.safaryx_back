<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Local admin. Created once; later boots do not reset the password.
     */
    public function run(): void
    {
        Admin::query()->firstOrCreate(
            ['email' => 'admin@safaryx.test'],
            [
                'name' => 'Администратор',
                'password' => 'safaryx-admin',
                'is_active' => true,
            ],
        );
    }
}
