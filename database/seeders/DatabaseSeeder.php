<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Building;
use App\Models\Facility;
use App\Models\Room;
use App\Models\RoomCategory;
use App\Services\SettingsService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Admin::query()->updateOrCreate(
            ['username' => env('INITIAL_ADMIN_USERNAME', 'admin')],
            [
                'name' => env('INITIAL_ADMIN_NAME', 'Administrator FK Unsoed'),
                'email' => env('INITIAL_ADMIN_EMAIL', 'admin@fk.unsoed.ac.id'),
                'password' => Hash::make(env('INITIAL_ADMIN_PASSWORD', 'admin12345')),
                'is_active' => true,
            ]
        );

        $categories = [
            ['name' => 'Ruang Kelas', 'slug' => 'ruang-kelas', 'description' => 'Perkuliahan, diskusi tutorial, dan kegiatan akademik'],
            ['name' => 'Ruang Laboratorium', 'slug' => 'ruang-laboratorium', 'description' => 'Praktikum dan kegiatan laboratorium biomedik/klinik'],
            ['name' => 'Ruang Rapat', 'slug' => 'ruang-rapat', 'description' => 'Rapat jurusan, koordinasi pimpinan, dan komite'],
            ['name' => 'Ruang Aula', 'slug' => 'ruang-aula', 'description' => 'Seminar, kuliah tamu, dan kegiatan berskala besar'],
        ];

        $categoryModels = [];
        foreach ($categories as $cat) {
            $categoryModels[$cat['slug']] = RoomCategory::query()->updateOrCreate(
                ['slug' => $cat['slug']],
                $cat + ['is_active' => true]
            );
        }

        $mainBuilding = Building::query()->updateOrCreate(
            ['name' => 'Gedung Fakultas Kedokteran'],
            ['address' => 'Kampus Universitas Jenderal Soedirman, Purwokerto', 'is_active' => true]
        );

        $labBuilding = Building::query()->updateOrCreate(
            ['name' => 'Gedung Laboratorium Terpadu FK'],
            ['address' => 'Kompleks FK Unsoed, Purwokerto', 'is_active' => true]
        );

        $facilityModels = [];
        foreach (['AC', 'LCD/Proyektor', 'Papan Tulis', 'Sound System', 'Komputer', 'Wi-Fi', 'Mikroskop'] as $name) {
            $facilityModels[$name] = Facility::query()->updateOrCreate(
                ['name' => $name],
                ['is_active' => true]
            );
        }

        $rooms = [
            [
                'building_id' => $mainBuilding->id,
                'category_id' => $categoryModels['ruang-kelas']->id,
                'room_code' => 'KLS-001',
                'room_name' => 'Ruang Kelas A',
                'floor' => '1',
                'capacity' => 40,
                'operational_start' => '07:00:00',
                'operational_end' => '21:00:00',
                'buffer_before_minutes' => 0,
                'buffer_after_minutes' => 0,
                'status' => 'active',
                'facilities' => ['AC', 'LCD/Proyektor', 'Papan Tulis', 'Wi-Fi'],
            ],
            [
                'building_id' => $mainBuilding->id,
                'category_id' => $categoryModels['ruang-kelas']->id,
                'room_code' => 'KLS-002',
                'room_name' => 'Ruang Kelas B',
                'floor' => '2',
                'capacity' => 60,
                'operational_start' => '07:00:00',
                'operational_end' => '21:00:00',
                'buffer_before_minutes' => 0,
                'buffer_after_minutes' => 0,
                'status' => 'active',
                'facilities' => ['AC', 'LCD/Proyektor', 'Papan Tulis', 'Sound System'],
            ],
            [
                'building_id' => $labBuilding->id,
                'category_id' => $categoryModels['ruang-laboratorium']->id,
                'room_code' => 'LAB-001',
                'room_name' => 'Laboratorium Anatomi & Histologi',
                'floor' => '1',
                'capacity' => 25,
                'operational_start' => '07:00:00',
                'operational_end' => '17:00:00',
                'buffer_before_minutes' => 15,
                'buffer_after_minutes' => 15,
                'status' => 'active',
                'facilities' => ['AC', 'Mikroskop', 'Papan Tulis'],
            ],
            [
                'building_id' => $mainBuilding->id,
                'category_id' => $categoryModels['ruang-rapat']->id,
                'room_code' => 'RPT-001',
                'room_name' => 'Ruang Rapat Dekanat',
                'floor' => '2',
                'capacity' => 20,
                'operational_start' => '07:00:00',
                'operational_end' => '21:00:00',
                'buffer_before_minutes' => 0,
                'buffer_after_minutes' => 0,
                'status' => 'active',
                'facilities' => ['AC', 'LCD/Proyektor', 'Sound System', 'Wi-Fi'],
            ],
            [
                'building_id' => $mainBuilding->id,
                'category_id' => $categoryModels['ruang-aula']->id,
                'room_code' => 'AUL-001',
                'room_name' => 'Aula Dekanat FK Unsoed',
                'floor' => '1',
                'capacity' => 150,
                'operational_start' => '07:00:00',
                'operational_end' => '21:00:00',
                'buffer_before_minutes' => 0,
                'buffer_after_minutes' => 0,
                'status' => 'active',
                'facilities' => ['AC', 'LCD/Proyektor', 'Sound System', 'Wi-Fi'],
            ],
        ];

        foreach ($rooms as $roomData) {
            $facNames = $roomData['facilities'];
            unset($roomData['facilities']);

            $room = Room::query()->updateOrCreate(
                ['room_code' => $roomData['room_code']],
                $roomData
            );

            $facIds = collect($facNames)->map(fn ($n) => $facilityModels[$n]->id)->all();
            $room->facilities()->sync($facIds);
        }

        app(SettingsService::class)->updateMany(
            collect(SettingsService::DEFAULTS)->mapWithKeys(fn ($v, $k) => [$k => $v[0]])->all()
        );
    }
}
