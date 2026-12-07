<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRoomRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    public function rules(): array
    {
        $roomId = $this->route('room')?->id;

        return [
            'building_id' => ['required', 'integer', 'exists:buildings,id'],
            'category_id' => ['required', 'integer', 'exists:room_categories,id'],
            'room_code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('rooms', 'room_code')->ignore($roomId),
            ],
            'room_name' => ['required', 'string', 'max:150'],
            'floor' => ['nullable', 'string', 'max:30'],
            'capacity' => ['required', 'integer', 'min:1', 'max:5000'],
            'description' => ['nullable', 'string', 'max:5000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'operational_start' => ['required', 'date_format:H:i'],
            'operational_end' => ['required', 'date_format:H:i', 'after:operational_start'],
            'buffer_before_minutes' => ['nullable', 'integer', 'min:0', 'max:180'],
            'buffer_after_minutes' => ['nullable', 'integer', 'min:0', 'max:180'],
            'status' => ['required', 'in:active,inactive,maintenance'],
            'facility_ids' => ['nullable', 'array'],
            'facility_ids.*' => ['integer', 'exists:facilities,id'],
        ];
    }
}
