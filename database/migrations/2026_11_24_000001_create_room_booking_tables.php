<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migration tabel inti Sistem Peminjaman Ruangan FK Unsoed.
 * Mengikuti docs/ERD.md dan database/schema.sql dari paket teknis.
 * Index konflik: (room_id, booking_date, status, start_time, end_time).
 * Pencegahan overlap dilakukan di service dalam transaksi dengan lock row rooms.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('admins', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('username', 50)->unique();
            $table->string('email', 150)->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('buildings', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150)->unique();
            $table->string('address', 255)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('room_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('slug', 120)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('building_id')->constrained()->restrictOnDelete();
            $table->foreignId('category_id')->constrained('room_categories')->restrictOnDelete();
            $table->string('room_code', 30)->unique();
            $table->string('room_name', 150);
            $table->string('floor', 30)->nullable();
            $table->unsignedInteger('capacity');
            $table->text('description')->nullable();
            $table->string('image_path', 255)->nullable();
            $table->time('operational_start')->default('07:00:00');
            $table->time('operational_end')->default('21:00:00');
            $table->unsignedSmallInteger('buffer_before_minutes')->default(0);
            $table->unsignedSmallInteger('buffer_after_minutes')->default(0);
            $table->enum('status', ['active', 'inactive', 'maintenance'])->default('active');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['category_id', 'building_id', 'status']);
        });

        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('room_facilities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('facility_id')->constrained()->restrictOnDelete();
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            $table->unique(['room_id', 'facility_id']);
        });

        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('booking_code', 30)->unique();
            $table->char('lookup_token_hash', 64);
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('borrower_name', 150);
            $table->enum('borrower_type', ['lecturer', 'employee', 'student']);
            $table->string('identity_number', 50);
            $table->string('unit_name', 150);
            $table->string('phone', 25);
            $table->string('email', 150)->nullable();
            $table->string('activity_name', 200);
            $table->text('activity_description')->nullable();
            $table->unsignedInteger('participant_count');
            $table->string('responsible_person', 150);
            $table->date('booking_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->enum('status', ['confirmed', 'cancelled', 'completed'])->default('confirmed');
            $table->enum('source', ['public', 'admin'])->default('public');
            $table->text('admin_notes')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->foreignId('cancelled_by_admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['room_id', 'booking_date', 'status', 'start_time', 'end_time'], 'idx_booking_conflict');
            $table->index(['booking_date', 'status', 'room_id'], 'idx_booking_report');
            $table->index(['identity_number', 'booking_date']);
        });

        Schema::create('booking_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('action', 40);
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['booking_id', 'created_at']);
        });

        Schema::create('room_blocks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->restrictOnDelete();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->date('block_date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('reason', 255);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['room_id', 'block_date', 'is_active', 'start_time', 'end_time'], 'idx_blocks_conflict');
        });

        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->date('holiday_date')->unique();
            $table->string('name', 150);
            $table->boolean('closes_all_rooms')->default(true);
            $table->timestamps();
        });

        Schema::create('notification_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained()->restrictOnDelete();
            $table->enum('channel', ['email', 'whatsapp', 'system']);
            $table->string('recipient_masked', 150)->nullable();
            $table->string('event', 40);
            $table->enum('status', ['queued', 'sent', 'failed'])->default('queued');
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['status', 'created_at']);
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $table->string('action', 100);
            $table->string('subject_type', 100)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('properties')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['subject_type', 'subject_id']);
            $table->index('created_at');
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('setting_key', 100)->unique();
            $table->text('setting_value')->nullable();
            $table->string('value_type', 20)->default('string');
            $table->timestamp('updated_at')->nullable();
        });
    }

    public function down(): void
    {
        foreach ([
            'system_settings', 'activity_logs', 'notification_logs', 'holidays', 'room_blocks',
            'booking_histories', 'bookings', 'room_facilities', 'facilities', 'rooms',
            'room_categories', 'buildings', 'admins',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
