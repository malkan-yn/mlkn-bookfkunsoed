<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class StoreRoomBlockRequest extends FormRequest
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
            'block_date' => ['required', 'date_format:Y-m-d', "after_or_equal:{$today}"],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'block_date.after_or_equal' => 'Tanggal blokir tidak boleh di masa lalu.',
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
            'reason.required' => 'Alasan blokir wajib diisi.',
        ];
    }
}
