<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Admin;
use App\Models\Booking;
use App\Models\Room;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminManagementTest extends TestCase
{
    use RefreshDatabase;

    private string $tomorrow;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->tomorrow = now('Asia/Jakarta')->addDay()->format('Y-m-d');
    }

    public function test_admin_routes_require_authentication(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->getJson('/api/v1/admin/dashboard')->assertStatus(401);
        $this->postJson('/api/v1/admin/bookings/1/reschedule', [])->assertStatus(401);
    }

    public function test_admin_can_login_reschedule_cancel_block_and_export_reports(): void
    {
        $admin = Admin::query()->firstOrFail();
        $roomA = Room::query()->where('room_code', 'KLS-001')->firstOrFail();
        $roomB = Room::query()->where('room_code', 'KLS-002')->firstOrFail();

        // Create two public bookings: slot 09:00-11:00 in roomA, and 13:00-15:00 in roomB
        $b1Res = $this->postJson('/api/v1/public/bookings', [
            'room_id' => $roomA->id,
            'borrower_name' => 'Dr. Andi',
            'borrower_type' => 'lecturer',
            'identity_number' => '19800101',
            'unit_name' => 'Kedokteran Umum',
            'phone' => '08111111111',
            'email' => 'andi@fk.unsoed.ac.id',
            'activity_name' => 'Kuliah Anatomi',
            'participant_count' => 30,
            'responsible_person' => 'Dr. Andi',
            'booking_date' => $this->tomorrow,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'terms_accepted' => true,
            'website' => '',
        ])->assertCreated();

        $this->postJson('/api/v1/public/bookings', [
            'room_id' => $roomB->id,
            'borrower_name' => 'Siti Aminah',
            'borrower_type' => 'employee',
            'identity_number' => '19850505',
            'unit_name' => 'Akademik',
            'phone' => '08222222222',
            'activity_name' => 'Rapat Kurikulum',
            'participant_count' => 15,
            'responsible_person' => 'Siti Aminah',
            'booking_date' => $this->tomorrow,
            'start_time' => '13:00',
            'end_time' => '15:00',
            'terms_accepted' => true,
            'website' => '',
        ])->assertCreated();

        $booking1 = Booking::query()->where('booking_code', $b1Res->json('data.booking_code'))->firstOrFail();

        // Login as admin via web
        $this->post('/admin/login', [
            'login' => $admin->username,
            'password' => env('INITIAL_ADMIN_PASSWORD', 'admin12345'),
        ])->assertRedirect(route('admin.dashboard'));

        $this->get('/admin')
            ->assertOk()
            ->assertSee($admin->username)
            ->assertDontSee('Format 24 Jam · WIB');
        $this->get('/admin/calendar')->assertOk();
        $this->getJson("/admin/calendar/events?start={$this->tomorrow}&end={$this->tomorrow}")
            ->assertOk()
            ->assertSee('Kuliah Anatomi');
        $this->get('/admin/rooms')->assertOk()->assertSee($roomA->room_name);
        $this->get('/admin/rooms/create')->assertOk();
        $this->get("/admin/rooms/{$roomA->id}/edit")->assertOk();
        $this->get('/admin/bookings')->assertOk()->assertSee($booking1->booking_code);
        $this->get('/admin/bookings/create')->assertOk();
        $this->get("/admin/bookings/{$booking1->id}")->assertOk();
        $this->get('/admin/room-blocks')->assertOk();
        $this->get('/admin/holidays')->assertOk();
        $this->get('/admin/reports')->assertOk();
        $this->get('/admin/activity-logs')->assertOk();
        $this->get('/admin/settings')->assertOk();
        $this->get('/')->assertOk()->assertDontSee('/api/v1/admin/rooms');
        $this->get('/rooms')->assertOk()->assertSee($roomA->room_name);

        // Reschedule without reason fails validation
        $this->postJson("/api/v1/admin/bookings/{$booking1->id}/reschedule", [
            'room_id' => $roomB->id,
            'booking_date' => $this->tomorrow,
            'start_time' => '10:00',
            'end_time' => '12:00',
            'reason' => '',
        ])->assertStatus(422);

        // Reschedule into conflicting slot in roomB (13:00-15:00) returns 409 and preserves old slot
        $this->postJson("/api/v1/admin/bookings/{$booking1->id}/reschedule", [
            'room_id' => $roomB->id,
            'booking_date' => $this->tomorrow,
            'start_time' => '14:00',
            'end_time' => '16:00',
            'reason' => 'Bentrok cek',
        ])->assertStatus(409);

        $booking1->refresh();
        $this->assertSame($roomA->id, $booking1->room_id);
        $this->assertSame('09:00', $booking1->startTimeShort());

        // Valid reschedule to roomB 09:00-11:00 succeeds and writes history
        $this->postJson("/api/v1/admin/bookings/{$booking1->id}/reschedule", [
            'room_id' => $roomB->id,
            'booking_date' => $this->tomorrow,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'reason' => 'Pemeliharaan mendadak di Ruang Kelas A',
        ])->assertOk();

        $booking1->refresh();
        $this->assertSame($roomB->id, $booking1->room_id);
        $this->assertDatabaseHas('booking_histories', [
            'booking_id' => $booking1->id,
            'action' => 'rescheduled',
            'reason' => 'Pemeliharaan mendadak di Ruang Kelas A',
        ]);

        // Room block conflicting with booking1 (roomB 09:00-11:00) returns 409
        $this->postJson('/api/v1/admin/room-blocks', [
            'room_id' => $roomB->id,
            'block_date' => $this->tomorrow,
            'start_time' => '09:30',
            'end_time' => '10:30',
            'reason' => 'Cek konflik blokir',
        ])->assertStatus(409);

        // Cancel booking1 frees the slot in roomB
        $this->postJson("/api/v1/admin/bookings/{$booking1->id}/cancel", [
            'reason' => 'Kegiatan ditunda',
        ])->assertOk()->assertJsonPath('data.status', 'cancelled');

        // Slot roomB 09:00-11:00 is now free for public booking again (TC-013)
        $this->postJson('/api/v1/public/bookings', [
            'room_id' => $roomB->id,
            'borrower_name' => 'Mahasiswa Baru',
            'borrower_type' => 'student',
            'identity_number' => 'G1A022001',
            'unit_name' => 'Pendidikan Dokter',
            'phone' => '08333333333',
            'activity_name' => 'Belajar Bersama',
            'participant_count' => 10,
            'responsible_person' => 'Mahasiswa Baru',
            'booking_date' => $this->tomorrow,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'terms_accepted' => true,
            'website' => '',
        ])->assertCreated();

        // Export XLSX and PDF reports (TC-020)
        $xlsxRes = $this->get('/admin/reports/export/xlsx');
        $xlsxRes->assertOk();
        $this->assertStringStartsWith('PK', $xlsxRes->getContent());

        $pdfRes = $this->get('/admin/reports/export/pdf');
        $pdfRes->assertOk();
        $this->assertStringStartsWith('%PDF-1.4', $pdfRes->getContent());

        // Audit log exists
        $this->assertTrue(ActivityLog::query()->where('action', 'booking.rescheduled')->exists());
        $this->assertTrue(ActivityLog::query()->where('action', 'booking.cancelled')->exists());
    }
}
