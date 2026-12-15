<?php

namespace App\Http\Controllers;

use App\Services\QueueActivity;
use Illuminate\Http\JsonResponse;
use Throwable;

class QueueStatusController extends Controller
{
    public function __invoke(QueueActivity $activity): JsonResponse
    {
        try {
            $data = $activity->status();
            if (!in_array(request()->user()->role, ['administrador', 'tecnico'], true)) {
                unset($data['total']);
            }
        } catch (Throwable $error) {
            report($error);
            $data = ['state' => 'unknown'];
        }
        return response()->json($data)->header('Cache-Control', 'private, no-store');
    }
}
