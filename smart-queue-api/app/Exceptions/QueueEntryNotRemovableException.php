<?php

    namespace App\Exceptions;

    use Exception;
    use Illuminate\Http\JsonResponse;

    class QueueEntryNotRemovableException extends Exception
    {
        public function render(): JsonResponse
        {
            return response()->json([
                'message' => 'Yalnız gözləyən (Waiting) müştəri növbədən silinə bilər.',
            ], 409);
        }
    }
