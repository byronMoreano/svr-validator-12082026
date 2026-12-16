<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Career;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class CareerController extends Controller
{
    public function index()
    {
        logger('index: ');
        $careers = Career::latest()->paginate(15);
        
        return view('admin.careers.index', compact('careers'));
    }

    public function create()
    {
        logger('create: ');
        return view('admin.careers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:careers,name',
            'description' => 'nullable|string',
            'is_active' => 'sometimes|in:0,1,on,off',
        ]);
        $validated['is_active'] = $request->boolean('is_active');
        Career::create($validated);

        return redirect()->route('admin.careers.index')->with('status', 'Carrera creada exitosamente.');
    }

    public function show(Career $career): View
    {
        return $this->edit($career);
    }

    public function edit(Career $career)
    {
        return view('admin.careers.edit', compact('career'));
    }

    public function update(Request $request, Career $career)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('careers')->ignore($career->id)],
            'description' => 'nullable|string',
            'is_active' => 'sometimes|in:0,1,on,off',
        ]);
        
        $validated['is_active'] = $request->boolean('is_active');
        $career->update($validated);

        return redirect()->route('admin.careers.index')->with('status', 'Carrera actualizada exitosamente.');
    }

    public function destroy(Career $career)
    {
        // Opcional: Añadir lógica para prevenir el borrado si la carrera tiene preguntas asociadas.
        if ($career->questions()->exists()) {
            return back()->with('error', 'No se puede eliminar una carrera con preguntas asociadas.');
        }
        $career->delete();
        return redirect()->route('admin.careers.index')->with('status', 'Carrera eliminada exitosamente.');
    }
}
