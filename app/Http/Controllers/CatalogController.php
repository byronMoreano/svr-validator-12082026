<?php

namespace App\Http\Controllers;

use App\Models\Prompt;
use App\Models\Question;
use App\Services\AiProfiles;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CatalogController extends Controller
{
    public function show(Request $request, ?int $id = null): View
    {
        $role = $request->user()->role;
        abort_unless(AiProfiles::catalogRole($role), 403);
        $engine = AiProfiles::ENGINES[$role] ?? null;
        $questions = $request->routeIs('catalog.questions');
        if ($questions) {
            $query = Question::with(['author', 'career', 'assignedValidator']);
            if ($engine) {
                $query->whereHas('validations', fn (Builder $runs) => $runs
                    ->where('status', 'completado')
                    ->whereRaw('lower(ai_engine) = ?', [$engine])
                    ->where(fn (Builder $ok) => $ok->whereNull('failure_reason')->orWhere('failure_reason', '')));
            }
        } else {
            $query = Prompt::with('owner');
            if ($engine) {
                $query->where('ai_engine', $engine);
            }
        }

        $record = $id === null ? null : $query->findOrFail($id);
        if ($record && $questions) {
            $record->load('options');
        }

        return view('catalog.index', [
            'questions' => $questions, 'engine' => $engine,
            'record' => $record, 'rows' => $record ? null : $query->orderByDesc('id')->paginate(25),
        ]);
    }
}
