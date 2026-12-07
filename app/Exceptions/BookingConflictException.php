<?php

namespace App\Exceptions;

use Illuminate\Http\Request;
use RuntimeException;

class BookingConflictException extends RuntimeException
{
    public function __construct(
        string $message = 'Ruangan sudah digunakan pada waktu tersebut. Silakan pilih waktu/ruangan lain.',
        public string $errorCode = 'ROOM_TIME_CONFLICT',
        public array $conflicts = []
    ) {
        parent::__construct($message, 409);
    }

    public function render(Request $request)
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            $payload = [
                'message' => $this->getMessage(),
                'code' => $this->errorCode,
            ];
            if (! empty($this->conflicts)) {
                $payload['conflicts'] = $this->conflicts;
            }

            return response()->json($payload, 409);
        }

        return back()
            ->withInput()
            ->withErrors(['conflict' => $this->getMessage()]);
    }
}
