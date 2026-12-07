<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Booking;
use App\Models\Holiday;
use App\Models\Room;
use App\Models\RoomBlock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicBookingTest extends TestCase
{
    use RefreshDatabase;

    private string $tomorrow;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->tomorrow = now('Asia/Jakarta')->addDay()->format('Y-m-d');
    }

    private function validPayload(int $roomId, array $overrides = []): array
    {
        return array_merge([
            'room_id' => $roomId,
            'borrower_name' => 'Ahmad Pratama',
            'borrower_type' => 'student',
            'identity_number' => 'G1A021099',
            'unit_name' => 'Pendidikan Dokter',
            'phone' => '081234567890',
            'email' => 'ahmad@unsoed.ac.id',
            'activity_name' => 'Diskusi Tutorial Blok 5',
            'activity_description' => 'Kegiatan akademik mahasiswa',
            'participant_count' => 20,
            'responsible_person' => 'dr. Budi Santoso',
            'booking_date' => $this->tomorrow,
            'start_time' => '09:00',
            'end_time' => '11:00',
            'terms_accepted' => true,
            'website' => '',
        ], $overrides);
    }

    public function test_public_pages_load_without_login(): void
    {
        $room = Room::query()->firstOrFail();

        $this->assertSame(url('/rooms'), route('rooms.index'));
        $this->assertSame(url("/rooms/{$room->id}"), route('rooms.show', $room));

        $this->get('/')->assertOk()
            ->assertDontSee('/api/v1/admin/rooms')
            ->assertSee('Ruangan & Jadwal', false)
            ->assertSee('Pinjam Ruangan');
        $this->get('/rooms')->assertOk()->assertSee($room->room_name);
        $this->get("/rooms/{$room->id}")->assertOk()
            ->assertSee($room->room_code)
            ->assertSee('Ringkasan Slot Tanggal');
        $this->get('/calendar')->assertOk();
        $this->get('/bookings/create')->assertOk();
        $this->get('/bookings/check')->assertOk();
        $this->get('/panduan')->assertOk();
    }

    public function test_public_room_filters_by_category_and_capacity(): void
    {
        $lab = Room::query()->where('room_code', 'LAB-001')->firstOrFail();

        $res = $this->getJson("/api/v1/public/rooms?category_id={$lab->category_id}&capacity_min=20");
        $res->assertOk();
        $codes = collect($res->json('data'))->pluck('room_code')->all();
        $this->assertContains('LAB-001', $codes);
        $this->assertNotContains('KLS-001', $codes);

        // Live room slots endpoint returns structured 24-hour slot statuses without PII
        $slotsRes = $this->getJson("/api/v1/public/rooms/{$lab->id}/slots?date={$this->tomorrow}");
        $slotsRes->assertOk()
            ->assertJsonPath('data.room_id', $lab->id)
            ->assertJsonStructure(['data' => ['room_id', 'date', 'slots' => [['start', 'end', 'status']]]]);
    }

    public function test_public_booking_creates_confirmed_booking_and_blocks_overlap(): void
    {
        $room = Room::query()->where('room_code', 'KLS-001')->firstOrFail();

        $res = $this->postJson('/api/v1/public/bookings', $this->validPayload($room->id));
        $res->assertCreated()
            ->assertJsonPath('data.status', 'confirmed');

        $token = $res->json('data.verification_token');
        $code = $res->json('data.booking_code');
        $this->assertNotEmpty($token);
        $this->assertMatchesRegularExpression('/^FKU-\d{2}-[A-Z0-9]{12}$/', $code);

        // Plain token must NOT be saved in database
        $booking = Booking::query()->where('booking_code', $code)->firstOrFail();
        $this->assertSame(hash('sha256', $token), $booking->lookup_token_hash);

        // Overlapping booking rejected with 409
        $overlap = $this->postJson('/api/v1/public/bookings', $this->validPayload($room->id, [
            'start_time' => '10:00',
            'end_time' => '12:00',
            'borrower_name' => 'Orang Lain',
        ]));
        $overlap->assertStatus(409);
    }

    public function test_adjacent_booking_behavior_and_buffer_enforcement(): void
    {
        $noBufferRoom = Room::query()->where('room_code', 'KLS-001')->firstOrFail();

        $this->postJson('/api/v1/public/bookings', $this->validPayload($noBufferRoom->id, [
            'start_time' => '08:00',
            'end_time' => '10:00',
        ]))->assertCreated();

        // Adjacent 10:00-12:00 allowed when buffer = 0
        $this->postJson('/api/v1/public/bookings', $this->validPayload($noBufferRoom->id, [
            'start_time' => '10:00',
            'end_time' => '12:00',
        ]))->assertCreated();

        // Room with 15m buffer (LAB-001)
        $lab = Room::query()->where('room_code', 'LAB-001')->firstOrFail();
        $this->postJson('/api/v1/public/bookings', $this->validPayload($lab->id, [
            'start_time' => '08:00',
            'end_time' => '10:00',
            'participant_count' => 10,
        ]))->assertCreated();

        // 10:00-11:00 conflicts with 15m buffer_after
        $this->postJson('/api/v1/public/bookings', $this->validPayload($lab->id, [
            'start_time' => '10:00',
            'end_time' => '11:00',
            'participant_count' => 10,
        ]))->assertStatus(409);

        // 10:30-12:00 respects 15m buffer_after + 15m buffer_before
        $this->postJson('/api/v1/public/bookings', $this->validPayload($lab->id, [
            'start_time' => '10:30',
            'end_time' => '12:00',
            'participant_count' => 10,
        ]))->assertCreated();
    }

    public function test_validation_rejects_invalid_inputs_maintenance_and_holidays(): void
    {
        $room = Room::query()->where('room_code', 'KLS-001')->firstOrFail();

        // Reversed time
        $this->postJson('/api/v1/public/bookings', $this->validPayload($room->id, [
            'start_time' => '12:00',
            'end_time' => '10:00',
        ]))->assertStatus(422);

        // Past date
        $this->postJson('/api/v1/public/bookings', $this->validPayload($room->id, [
            'booking_date' => now('Asia/Jakarta')->subDay()->format('Y-m-d'),
        ]))->assertStatus(422);

        // Capacity exceeded
        $this->postJson('/api/v1/public/bookings', $this->validPayload($room->id, [
            'participant_count' => 500,
        ]))->assertStatus(422);

        // Outside operational hours
        $this->postJson('/api/v1/public/bookings', $this->validPayload($room->id, [
            'start_time' => '05:00',
            'end_time' => '07:00',
        ]))->assertStatus(422);

        // Exact opening hour 07:00 works
        $this->postJson('/api/v1/public/bookings', $this->validPayload($room->id, [
            'start_time' => '07:00',
            'end_time' => '08:00',
        ]))->assertCreated();

        // Honeypot filled
        $this->postJson('/api/v1/public/bookings', $this->validPayload($room->id, [
            'start_time' => '13:00',
            'end_time' => '14:00',
            'website' => 'http://spam.example',
        ]))->assertStatus(422);

        // Maintenance room rejected
        $room->update(['status' => 'maintenance']);
        $this->postJson('/api/v1/public/bookings', $this->validPayload($room->id, [
            'start_time' => '13:00',
            'end_time' => '14:00',
        ]))->assertStatus(422);

        // Holiday closed rejected
        $room->update(['status' => 'active']);
        Holiday::create([
            'holiday_date' => $this->tomorrow,
            'name' => 'Libur Fakultas',
            'closes_all_rooms' => true,
        ]);
        $this->postJson('/api/v1/public/bookings', $this->validPayload($room->id, [
            'start_time' => '13:00',
            'end_time' => '14:00',
        ]))->assertStatus(422);
    }

    public function test_room_block_prevents_booking(): void
    {
        $room = Room::query()->where('room_code', 'RPT-001')->firstOrFail();
        $admin = Admin::query()->firstOrFail();

        RoomBlock::create([
            'room_id' => $room->id,
            'admin_id' => $admin->id,
            'block_date' => $this->tomorrow,
            'start_time' => '09:00:00',
            'end_time' => '12:00:00',
            'reason' => 'Perbaikan Proyektor',
            'is_active' => true,
        ]);

        $this->postJson('/api/v1/public/bookings', $this->validPayload($room->id, [
            'participant_count' => 10,
            'start_time' => '10:00',
            'end_time' => '11:30',
        ]))->assertStatus(409);
    }

    public function test_lookup_receipt_and_public_calendar_hide_pii(): void
    {
        $room = Room::query()->where('room_code', 'KLS-001')->firstOrFail();

        $res = $this->postJson('/api/v1/public/bookings', $this->validPayload($room->id));
        $res->assertCreated();
        $code = $res->json('data.booking_code');
        $token = $res->json('data.verification_token');
        $publicId = $res->json('data.public_id');

        // Valid lookup masks identity & phone, omits email
        $lookup = $this->postJson('/api/v1/public/bookings/lookup', [
            'booking_code' => $code,
            'verification_token' => $token,
        ]);
        $lookup->assertOk()
            ->assertJsonPath('data.booking_code', $code)
            ->assertJsonMissing(['identity_number' => 'G1A021099', 'email' => 'ahmad@unsoed.ac.id', 'phone' => '081234567890']);

        // Wrong token returns generic 404
        $this->postJson('/api/v1/public/bookings/lookup', [
            'booking_code' => $code,
            'verification_token' => 'wrong-token',
        ])->assertStatus(404);

        // Receipt PDF
        $pdfRes = $this->get("/api/v1/public/bookings/{$publicId}/receipt?token={$token}&format=pdf");
        $pdfRes->assertOk();
        $this->assertStringStartsWith('%PDF-1.4', $pdfRes->getContent());

        // Public calendar has NO PII
        $calRes = $this->getJson("/api/v1/public/calendar?start={$this->tomorrow}&end={$this->tomorrow}");
        $calRes->assertOk();
        $jsonBody = $calRes->getContent();
        $this->assertStringNotContainsString('Ahmad Pratama', $jsonBody);
        $this->assertStringNotContainsString('G1A021099', $jsonBody);
        $this->assertStringNotContainsString('081234567890', $jsonBody);
        $this->assertStringNotContainsString('ahmad@unsoed.ac.id', $jsonBody);
    }

    public function test_twenty_requests_for_same_slot_produce_only_one_booking(): void
    {
        $room = Room::query()->where('room_code', 'AUL-001')->firstOrFail();
        $successCount = 0;
        $conflictCount = 0;

        for ($i = 1; $i <= 20; $i++) {
            $res = $this->postJson('/api/v1/public/bookings', $this->validPayload($room->id, [
                'borrower_name' => "Pemesan {$i}",
                'identity_number' => "G1A021{$i}",
                'start_time' => '14:00',
                'end_time' => '16:00',
            ]));

            if ($res->status() === 201) {
                $successCount++;
            } elseif ($res->status() === 409) {
                $conflictCount++;
            }
        }

        $this->assertSame(1, $successCount);
        $this->assertSame(19, $conflictCount);
        $this->assertSame(
            1,
            Booking::query()->where('room_id', $room->id)->where('status', 'confirmed')->count()
        );
    }

    public function test_web_booking_form_redirects_to_confirmed_receipt(): void
    {
        $room = Room::query()->where('room_code', 'KLS-002')->firstOrFail();

        $res = $this->post('/bookings', $this->validPayload($room->id, [
            'start_time' => '09:00',
            'end_time' => '11:00',
        ]));

        $booking = Booking::query()->where('room_id', $room->id)->firstOrFail();
        $res->assertRedirect(route('bookings.confirmed', ['publicId' => $booking->public_id]));

        $this->followRedirects($res)->assertOk()->assertSee($booking->booking_code);
    }
}
