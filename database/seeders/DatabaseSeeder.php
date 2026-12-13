<?php

namespace Database\Seeders;

use App\Models\Node;
use App\Models\ShopAdmin;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Admin Master WIDS (OVERSEE :8000)
        User::updateOrCreate(
            ['email' => 'admin@oversee.local'],
            [
                'name'     => 'Admin Master WIDS',
                'password' => Hash::make('password123'),
                'role'     => 'admin',
            ]
        );

        // 2. Akun Viewer WIDS (OVERSEE :8000)
        User::updateOrCreate(
            ['email' => 'viewer@oversee.local'],
            [
                'name'     => 'Viewer WIDS',
                'password' => Hash::make('password123'),
                'role'     => 'viewer',
            ]
        );

        // 3. Akun Admin Pengelola WIDS Shop (untuk login di :8080/admin/login)
        ShopAdmin::updateOrCreate(
            ['email' => 'pengelola@shop.local'],
            [
                'name'      => 'Admin Pengelola Toko',
                'phone'     => '081234567890',
                'password'  => Hash::make('password123'),
                'is_active' => true,
            ]
        );

        // 4. Contoh Node ESP32 Dummy (agar langsung muncul di WIDS & WIDS Shop)
        $dummyNodes = [
            [
                'name'     => 'Node Lab Jaringan',
                'location' => 'Gedung Lab Komputer Lt. 2',
            ],
            [
                'name'     => 'Node Kantin Utama',
                'location' => 'Area Kantin Kampus',
            ],
        ];

        foreach ($dummyNodes as $item) {
            if (!Node::where('name', $item['name'])->exists()) {
                $plainToken = 'wids_' . Str::random(40);

                Node::create([
                    'name'        => $item['name'],
                    'location'    => $item['location'],
                    'token_hash'  => hash('sha256', $plainToken),
                    'is_active'   => true,
                    'access_mode' => 'allowlist',
                    'max_clients' => 8,
                ]);
            }
        }
    }
}
