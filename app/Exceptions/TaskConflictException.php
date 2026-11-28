<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class TaskConflictException extends RuntimeException
{
    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson() || $request->is('ajax/*')) {
            return response()->json([
                'message' => $this->getMessage(),
            ], 409);
        }

        return back()->withErrors(['task' => $this->getMessage()]);
    }
}
