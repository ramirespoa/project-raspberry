<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Awards\Services\ProducerIntervalCalculator;
use Illuminate\Http\JsonResponse;

final class ProducerAwardController extends Controller
{
    public function __construct(
        private readonly ProducerIntervalCalculator $calculator,
    ) {}

    public function intervals(): JsonResponse
    {
        // Unknown query parameters are ignored by design (documented in ai-log).
        return response()->json($this->calculator->calculate());
    }
}
