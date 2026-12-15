<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\User;
use App\Notifications\ReviewRequestForValidators;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

class QuestionStateController extends Controller
{
    public function sendToReview(Question $question): RedirectResponse
    {
        abort_unless(auth()->user()?->role === 'administrador', 403);
        $changed = Question::whereKey($question->id)
            ->whereIn('status', ['revisado_por_ai', 'revisado_comparativo'])
            ->whereHas('career', fn ($q) => $q->where('is_active', true))
            ->update(['status' => 'pendiente_de_revision']);
        if (!$changed) {
            return back()->with('error', 'Se requiere una revisión de IA completa y una carrera activa.');
        }
        $question->refresh();
        $validators = User::where('role', 'validador')->where('activo', true)
            ->whereIn('career_id', [$question->career_id, 999999])
            ->when($question->assigned_validator_id, fn ($q, $id) => $q->whereKey($id))
            ->get();
        Notification::send($validators, new ReviewRequestForValidators($question, 'Revisión pendiente'));
        return back()->with('status', 'Reactivo pendiente de revisión humana.');
    }

    public function activate(Request $request, Question $question): RedirectResponse
    {
        return $this->decide($request, $question, 'aprobado', 'activo');
    }

    public function rejectPermanently(Request $request, Question $question): RedirectResponse
    {
        return $this->decide($request, $question, 'rechazado', 'rechazado_permanentemente');
    }

    private function decide(Request $request, Question $question, string $from, string $to): RedirectResponse
    {
        abort_unless($request->user()?->role === 'administrador', 403);
        $activate = $to === 'activo';
        $reason = null;
        if (!$activate) {
            $data = $request->validate([
                'confirmar' => ['accepted'],
                'motivo' => ['required','string','max:2000','regex:/\S/u'],
            ]);
            $reason = trim($data['motivo']);
        }
        DB::transaction(function () use ($request, $question, $from, $to, $reason, $activate) {
            $row = Question::lockForUpdate()->findOrFail($question->id);
            abort_unless($row->status === $from, 409, 'El estado cambió. Actualice el listado.');
            if ($activate) {
                abort_unless($row->career()->where('is_active', true)->exists(), 409, 'La carrera está inactiva.');
            }
            $report = $row->validation_report ?? [];
            $report['administrative_decisions'][] = [
                'from' => $from, 'to' => $to, 'user_id' => $request->user()->id,
                'at' => now()->toIso8601String(), 'reason' => $reason,
            ];
            $row->update(['status' => $to, 'validation_report' => $report]);
        });
        return back()->with('status', $activate ? 'Reactivo activado.' : 'Rechazo permanente registrado.');
    }
}
