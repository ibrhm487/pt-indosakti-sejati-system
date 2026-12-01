<?php

namespace Tests\Feature;

use App\Models\Fjp;
use App\Models\KitchenDocumentation;
use App\Models\KitchenEquipment;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class KitchenOperationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_kitchen_sees_only_confirmed_fjps_scheduled_for_tomorrow(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $this->travelTo(now()->startOfDay());

        $kitchenUser = User::where('email', 'kitchen@indosakti.com')->firstOrFail();
        $tomorrow = today()->addDay()->toDateString();

        Fjp::create([
            'fjp_number' => 'FJP-KITCHEN-REGULAR',
            'event_name' => 'Kegiatan Reguler',
            'school_name' => 'SDN Contoh',
            'event_date' => $tomorrow,
            'start_time' => '08:30:00',
            'jumlah_siswa_sekolah' => 450,
            'sampling_target' => 350,
            'needs' => 'Meja dan gelas sampling',
            'status' => Fjp::STATUS_CONFIRM,
        ]);
        Fjp::create([
            'fjp_number' => 'FJP-KITCHEN-NONREGULAR',
            'event_name' => 'Venue Non Reguler',
            'event_date' => $tomorrow,
            'start_time' => '09:30:00',
            'is_non_regular' => true,
            'status' => Fjp::STATUS_CONFIRM,
        ]);
        Fjp::create([
            'fjp_number' => 'FJP-KITCHEN-LEGACY-APPROVED',
            'event_name' => 'Venue Status Lama',
            'event_date' => $tomorrow,
            'start_time' => '10:30:00',
            'is_non_regular' => true,
            'status' => 'approved',
        ]);
        Fjp::create([
            'fjp_number' => 'FJP-KITCHEN-PLAN',
            'event_name' => 'Belum Confirm',
            'event_date' => $tomorrow,
            'status' => Fjp::STATUS_PLAN,
        ]);
        Fjp::create([
            'fjp_number' => 'FJP-KITCHEN-LATER',
            'event_name' => 'Jadwal Lusa',
            'event_date' => today()->addDays(2)->toDateString(),
            'status' => Fjp::STATUS_CONFIRM,
        ]);

        $this->actingAs($kitchenUser)
            ->get(route('kitchen.schedule'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Kitchen/Schedule')
                ->where('date', $tomorrow)
                ->has('fjps', 3)
                ->where('fjps.0.type', 'Reguler')
                ->where('fjps.0.student_count', 450)
                ->where('fjps.0.cups', 350)
                ->where('fjps.0.needs', 'Meja dan gelas sampling')
                ->where('fjps.1.type', 'Non Reguler')
                ->where('fjps.2.number', 'FJP-KITCHEN-LEGACY-APPROVED'));

        $selectedDate = today()->addDays(2)->toDateString();
        $this->actingAs($kitchenUser)
            ->get(route('kitchen.schedule', ['date' => $selectedDate]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Kitchen/Schedule')
                ->where('date', $selectedDate)
                ->where('tomorrow', $tomorrow)
                ->has('fjps', 1)
                ->where('fjps.0.number', 'FJP-KITCHEN-LATER'));
    }

    public function test_kitchen_can_upload_multiple_documentation_photos_with_individual_captions(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
        $kitchenUser = User::where('email', 'kitchen@indosakti.com')->firstOrFail();

        $this->actingAs($kitchenUser)
            ->from(route('kitchen.documentation.washing'))
            ->post(route('kitchen.documentation.washing.store'), [
                'photos' => [
                    UploadedFile::fake()->image('blender.jpg'),
                    UploadedFile::fake()->image('gelas.jpg'),
                ],
                'captions' => [
                    'Blender sudah dicuci',
                    'Gelas sudah disusun',
                ],
            ])
            ->assertRedirect(route('kitchen.documentation.washing'))
            ->assertSessionHasNoErrors();

        $report = KitchenDocumentation::with('photos')->firstOrFail();
        $this->assertSame('washing', $report->type);
        $this->assertSame(2, $report->photos->count());
        $this->assertSame('Blender sudah dicuci', $report->photos[0]->caption);
        $this->assertSame('Gelas sudah disusun', $report->photos[1]->caption);
        Storage::disk('local')->assertExists($report->photos[0]->path);

        $this->actingAs($kitchenUser)
            ->get(route('kitchen.documentation.photo', $report->photos[0]))
            ->assertOk();
    }

    public function test_kitchen_can_replace_and_delete_a_documentation_photo(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
        $kitchenUser = User::where('email', 'kitchen@indosakti.com')->firstOrFail();
        $this->actingAs($kitchenUser)->post(route('kitchen.documentation.washing.store'), [
            'photos' => [UploadedFile::fake()->image('before.jpg')],
            'captions' => ['Foto lama'],
        ]);
        $photo = KitchenDocumentation::with('photos')->firstOrFail()->photos->firstOrFail();
        $oldPath = $photo->path;

        $this->from(route('kitchen.documentation.washing'))
            ->actingAs($kitchenUser)
            ->put(route('kitchen.documentation.photo.replace', $photo), [
                'file' => UploadedFile::fake()->image('replacement.jpg'),
            ])
            ->assertRedirect(route('kitchen.documentation.washing'))
            ->assertSessionHasNoErrors();

        $photo->refresh();
        $this->assertSame('replacement.jpg', $photo->original_name);
        $this->assertNotSame($oldPath, $photo->path);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($photo->path);

        $this->from(route('kitchen.documentation.washing'))
            ->actingAs($kitchenUser)
            ->delete(route('kitchen.documentation.photo.destroy', $photo))
            ->assertRedirect(route('kitchen.documentation.washing'));

        $this->assertDatabaseMissing('kitchen_documentation_photos', ['id' => $photo->id]);
        $this->assertDatabaseMissing('kitchen_documentations', ['id' => $photo->kitchen_documentation_id]);
        Storage::disk('local')->assertMissing($photo->path);
    }

    public function test_non_image_documentation_upload_is_rejected_without_saving_a_report(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
        $kitchenUser = User::where('email', 'kitchen@indosakti.com')->firstOrFail();

        $this->actingAs($kitchenUser)
            ->from(route('kitchen.documentation.cooking'))
            ->post(route('kitchen.documentation.cooking.store'), [
                'photos' => [UploadedFile::fake()->create('notes.txt', 10, 'text/plain')],
            ])
            ->assertRedirect(route('kitchen.documentation.cooking'))
            ->assertSessionHasErrors('photos.0');

        $this->assertDatabaseCount('kitchen_documentations', 0);
    }

    public function test_users_without_kitchen_manage_cannot_open_kitchen_tools(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $teamUser = User::where('email', 'team@indosakti.com')->firstOrFail();

        $this->actingAs($teamUser)
            ->get(route('kitchen.equipment.index'))
            ->assertForbidden();
    }

    public function test_kitchen_can_create_update_and_delete_equipment_manually(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $kitchenUser = User::where('email', 'kitchen@indosakti.com')->firstOrFail();

        $this->actingAs($kitchenUser)
            ->from(route('kitchen.equipment.index'))
            ->post(route('kitchen.equipment.store'), [
                'name' => 'Blender',
                'quantity' => 2,
                'condition' => 'Baik',
            ])
            ->assertRedirect(route('kitchen.equipment.index'))
            ->assertSessionHasNoErrors();

        $equipment = KitchenEquipment::firstOrFail();
        $this->assertDatabaseHas('kitchen_equipments', [
            'id' => $equipment->id,
            'name' => 'Blender',
            'quantity' => 2,
            'condition' => 'Baik',
        ]);

        $this->actingAs($kitchenUser)
            ->put(route('kitchen.equipment.update', $equipment), [
                'name' => 'Blender',
                'quantity' => 3,
                'condition' => 'Perlu diperiksa',
            ])
            ->assertRedirect(route('kitchen.equipment.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('kitchen_equipments', [
            'id' => $equipment->id,
            'quantity' => 3,
            'condition' => 'Perlu diperiksa',
        ]);

        $this->actingAs($kitchenUser)
            ->delete(route('kitchen.equipment.destroy', $equipment))
            ->assertRedirect(route('kitchen.equipment.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('kitchen_equipments', ['id' => $equipment->id]);
    }

    public function test_equipment_quantity_and_location_changes_are_recorded_in_history(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $kitchenUser = User::where('email', 'kitchen@indosakti.com')->firstOrFail();

        $this->from(route('kitchen.equipment.index'))
            ->actingAs($kitchenUser)
            ->post(route('kitchen.equipment.store'), [
                'name' => 'Blender',
                'quantity' => 2,
                'condition' => 'Baik',
                'location' => 'Gudang Kitchen',
            ])
            ->assertRedirect(route('kitchen.equipment.index'));

        $equipment = KitchenEquipment::firstOrFail();
        $this->from(route('kitchen.equipment.index'))
            ->actingAs($kitchenUser)
            ->put(route('kitchen.equipment.update', $equipment), [
                'name' => 'Blender',
                'quantity' => 3,
                'condition' => 'Baik',
                'location' => 'Venue A',
                'notes' => 'Satu unit dibawa untuk kegiatan.',
            ])
            ->assertRedirect(route('kitchen.equipment.index'));

        $this->assertDatabaseHas('kitchen_equipment_movements', [
            'kitchen_equipment_id' => $equipment->id,
            'type' => 'stock_in',
            'quantity_before' => 0,
            'quantity_after' => 2,
            'to_location' => 'Gudang Kitchen',
        ]);
        $this->assertDatabaseHas('kitchen_equipment_movements', [
            'kitchen_equipment_id' => $equipment->id,
            'type' => 'relocation',
            'quantity_before' => 2,
            'quantity_after' => 3,
            'from_location' => 'Gudang Kitchen',
            'to_location' => 'Venue A',
            'notes' => 'Satu unit dibawa untuk kegiatan.',
        ]);
    }

    public function test_pic_and_admin_event_can_view_and_download_kitchen_reports(): void
    {
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
        $date = '2026-11-24';
        $fileDate = Carbon::parse($date)->format('d-m-Y');
        $kitchenUser = User::where('email', 'kitchen@indosakti.com')->firstOrFail();
        $this->travelTo($date.' 10:00:00');

        $this->actingAs($kitchenUser)->post(route('kitchen.documentation.washing.store'), [
            'photos' => [UploadedFile::fake()->image('blender.jpg')],
            'captions' => ['Blender selesai dicuci'],
        ]);
        $this->actingAs($kitchenUser)->post(route('kitchen.documentation.cooking.store'), [
            'photos' => [UploadedFile::fake()->image('masakan.jpg')],
            'captions' => ['Laporan hasil masak'],
        ]);

        foreach (['pic@indosakti.com', 'admin.event@indosakti.com'] as $email) {
            $user = User::where('email', $email)->firstOrFail();

            $this->actingAs($user)
                ->get(route('kitchen-reports.index', ['date' => $date]))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('Kitchen/Reports')
                    ->where('date', $date)
                    ->has('groups', 2)
                    ->where('groups.0.key', 'washing')
                    ->where('groups.0.title', 'Laporan Cuci Peralatan')
                    ->has('groups.0.photos', 1)
                    ->where('groups.0.photos.0.uploader', $kitchenUser->name)
                    ->where('groups.1.key', 'cooking')
                    ->where('groups.1.title', 'Laporan Masak')
                    ->has('groups.1.photos', 1));

            $washingArchive = $this->actingAs($user)
                ->get(route('kitchen-reports.download', ['date' => $date, 'type' => 'washing']))
                ->assertDownload("Laporan Cuci Peralatan {$fileDate}.zip");
            $washingZip = new \ZipArchive;
            $this->assertTrue($washingZip->open($washingArchive->baseResponse->getFile()->getPathname()));
            $this->assertSame(1, $washingZip->numFiles);
            $washingZip->close();

            $cookingArchive = $this->actingAs($user)
                ->get(route('kitchen-reports.download', ['date' => $date, 'type' => 'cooking']))
                ->assertDownload("Laporan Masak {$fileDate}.zip");
            $cookingZip = new \ZipArchive;
            $this->assertTrue($cookingZip->open($cookingArchive->baseResponse->getFile()->getPathname()));
            $this->assertSame(1, $cookingZip->numFiles);
            $cookingZip->close();
        }

        $teamUser = User::where('email', 'team@indosakti.com')->firstOrFail();
        $this->actingAs($teamUser)
            ->get(route('kitchen-reports.index'))
            ->assertForbidden();
    }
}
