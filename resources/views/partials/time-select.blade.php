@php
    $selectedTime = isset($value) && $value !== null && $value !== '' ? substr((string) $value, 0, 5) : '';
    $timeOptions = [];
    for ($hour = 0; $hour <= 23; $hour++) {
        $timeOptions[] = sprintf('%02d:00', $hour);
        if ($hour < 23) {
            $timeOptions[] = sprintf('%02d:30', $hour);
        }
    }
    if ($selectedTime !== '' && ! in_array($selectedTime, $timeOptions, true)) {
        $timeOptions[] = $selectedTime;
        sort($timeOptions);
    }
@endphp
<select
    @if(!empty($id)) id="{{ $id }}" @endif
    name="{{ $name }}"
    class="{{ $class ?? 'form-select' }}"
    @if(!empty($required)) required @endif
>
    @if(!empty($placeholder))
        <option value="">{{ $placeholder }}</option>
    @endif
    @foreach($timeOptions as $opt)
        <option value="{{ $opt }}" @selected($selectedTime === $opt)>{{ $opt }}</option>
    @endforeach
</select>
