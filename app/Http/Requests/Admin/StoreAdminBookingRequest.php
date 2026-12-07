<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreAdminBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $today = now('Asia/Jakarta')->format('Y-m-d');

        return [
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'borrower_name' => ['required', 'string', 'max:150'],
            'borrower_type' => ['required', 'in:lecturer,employee,student'],
            'identity_number' => ['required', 'string', 'max:50'],
            'unit_name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'min:8', 'max:25'],
            'email' => ['nullable', 'email', 'max:150'],
            'activity_name' => ['required', 'string', 'max:200'],
            'activity_description' => ['nullable', 'string', 'max:5000'],
            'participant_count' => ['required', 'integer', 'min:1'],
            'responsible_person' => ['required', 'string', 'max:150'],
            'booking_date' => ['required', 'date_format:Y-m-d', "after_or_equal:{$today}"],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
            'override_capacity' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'booking_date.after_or_equal' => 'Tanggal peminjaman tidak boleh di masa lalu.',
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
        ];
    }
}
