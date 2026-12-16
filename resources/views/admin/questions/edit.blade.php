<x-app-layout>

    <x-slot name="header">
        <div style="width:80%;margin-left:auto;margin-right:auto;box-sizing:border-box;">
            <h2 class="text-xl font-bold leading-tight" style="color:#1F4269;">
                Editar pregunta
            </h2>
        </div>
    </x-slot>

    <div class="min-h-screen py-6" style="background:#F7F8FA;">
        <main style="width:80%;margin-left:auto;margin-right:auto;box-sizing:border-box;">

            @if($errors->any())
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-5 py-4">
                    <ul class="list-disc pl-5 text-sm text-red-700">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if($question->stemImages->isNotEmpty())
                <section class="mb-4 overflow-hidden rounded-xl border bg-white" style="border-color:#D8E0E8;">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b px-4 py-2" style="border-color:#E5EAF0;background:#F5F8FB;">
                        <h3 class="text-sm font-bold" style="color:#1F4269;">Medios actuales</h3>
                        <span class="text-[11px] text-gray-500">{{ $question->stemImages->count() }} archivo(s)</span>
                    </div>

                    <div class="grid grid-cols-1 gap-3 p-3 md:grid-cols-2 xl:grid-cols-3">
                        @foreach($question->stemImages as $media)
                            <div class="flex min-w-0 items-center gap-3 rounded-lg border p-2" style="border-color:#E0E6EC;">
                                <div class="min-w-0 flex-1">
                                    <div class="truncate text-xs font-semibold" style="color:#1F4269;">Medio clínico #{{ $media->id }}</div>
                                    <div class="text-[10px] text-gray-500">{{ strtoupper($media->media_type ?: 'image') }}@if($media->modality) · {{ $media->modality }}@endif · {{ $media->is_anonymized === true ? 'Sanitizado' : 'BLOQUEADO' }}</div>
                                </div>

                                <form method="POST" action="{{ route('questions.images.destroy', ['question' => $question, 'image' => $media]) }}" onsubmit="return confirm('¿Eliminar este medio del enunciado?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-md px-2 py-1 text-[11px] font-semibold text-red-700">Eliminar</button>
                                </form>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            <form
                method="POST"
                action="{{ route('questions.update', $question) }}"
                enctype="multipart/form-data"
                class="overflow-hidden rounded-2xl border bg-white shadow-sm"
                style="border-color:#D8E0E8;"
            >
                @csrf
                <input type="hidden" name="edit_version" value="{{ old('edit_version', $question->editVersion()) }}">
                @error('edit_version')
                    <p role="alert" class="p-4 text-red-700">{{ $message }}
                        <a class="underline" href="{{ route('questions.edit', $question) }}" target="_blank" rel="noopener">Abrir versión actual</a>
                    </p>
                @enderror
                @method('PUT')

                <div class="border-b px-6 py-4" style="border-color:#D6E0EA;background:#F5F8FB;">
                    <h3 class="text-lg font-bold" style="color:#1F4269;">Datos del reactivo</h3>
                    @if(isset($aiFailureReason))
                        <div role="status" class="mt-3 rounded-lg border p-4 text-sm" style="background:#fff8e8;border-color:#e8ca86;color:#684207;">
                            <strong>Falló la validación IA · Reactivo #{{ $question->id }}</strong>
                            <p class="mt-1">{{ $aiFailureReason }}</p>
                            <p class="mt-1">Puede editar y guardar como borrador. El envío a IA es un paso separado.</p>
                        </div>
                        <input type="hidden" name="save_failed_as_draft" value="1">
                    @endif
                </div>

                <div class="space-y-5 p-6">

                    @if($question->status === 'necesita_correccion')
                        <section aria-labelledby="human-review-title" class="rounded-xl border p-4"
                                 style="background:#fff9ee;border-color:#dfbf84;color:#563914;">
                            <h3 id="human-review-title" class="text-base font-bold">Correcciones solicitadas en la validación humana</h3>
                            <label for="human-feedback" class="mt-3 block text-sm font-semibold">Observaciones del validador</label>
                            <textarea id="human-feedback" readonly rows="4" class="mt-1 w-full rounded-lg border-gray-300 bg-white text-sm" style="color:#1F4269;">{{ filled($question->revision_feedback) ? $question->revision_feedback : 'No se registraron observaciones para esta revisión.' }}</textarea>
                            @php
                                $issues = data_get($question->validation_report, 'human_correction_criteria', []);
                            @endphp
                            @if(!empty($issues))
                                <h4 class="mt-3 text-sm font-semibold">Criterios por corregir</h4>
                                <ul class="mt-2 space-y-2 text-sm">
                                    @foreach($issues as $issue)
                                        <li><strong>{{ $issue['response'] === 'no' ? 'No cumple' : 'Adecuar' }}</strong> · {{ $issue['text'] }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <p class="mt-2 text-sm">Esta revisión no tiene criterios de corrección registrados.</p>
                            @endif
                        </section>
                    @endif

                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <div>
                            <label for="career_id" class="mb-1 block text-sm font-semibold" style="color:#1F4269;">Carrera</label>
                            <select id="career_id" name="career_id" required class="w-full rounded-lg border-gray-300 text-sm shadow-sm">
                                <option value="">Seleccionar carrera</option>
                                @foreach($careers as $career)
                                    <option value="{{ $career->id }}" @selected(old('career_id', $question->career_id) == $career->id)>
                                        {{ $career->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="tema" class="mb-1 block text-sm font-semibold" style="color:#1F4269;">Tema</label>
                            <input id="tema" name="tema" type="text" value="{{ old('tema', $question->tema) }}" maxlength="255" class="w-full rounded-lg border-gray-300 text-sm shadow-sm">
                        </div>
                    </div>

                    <div>
                        <label for="stem" class="mb-1 block text-sm font-semibold" style="color:#1F4269;">Enunciado</label>
                        <textarea id="stem" minlength="20" name="stem" rows="5" required class="w-full rounded-xl border-gray-300 text-sm shadow-sm" placeholder="Escribe el caso clínico, problema o pregunta...">{{ old('stem', $question->stem) }}</textarea>
                    </div>

                    {{-- ========================================================
                         MEDIOS DE IMAGENOLOGÍA — COMPACTO
                    ========================================================= --}}
                    <section class="rounded-xl border px-4 py-3" style="border-color:#D8E0E8;background:#FBFCFD;">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-bold" style="color:#1F4269;">Medios del enunciado</h3>
                            <span class="text-[11px] text-gray-500">Imagen · DICOM · NIfTI · video</span>
                        </div>

                        <div class="mt-2 grid grid-cols-1 gap-3 xl:grid-cols-2">
                            <div>
                                <label for="media_files" class="mb-1 block text-xs font-semibold text-gray-600">Archivos / estudio</label>
                                <input id="media_files" name="media_files[]" type="file" multiple accept=".jpg,.jpeg,.png,.webp,.gif,.bmp,.tif,.tiff,.dcm,.dicom,.nii,.nii.gz,.mp4,.webm,.mov,.m4v,.avi,.mpeg,.mpg,.mkv,image/*,video/*,application/dicom,application/gzip" class="block w-full rounded-md border border-gray-300 bg-white text-sm">
                                <p class="mt-1 text-[10px] text-gray-400">JPG/PNG/WEBP/GIF/BMP/TIFF · DICOM · NIfTI · MP4/WEBM/MOV/AVI</p>
                                <p class="mt-1 text-[10px] text-gray-500">Se sanitiza automáticamente: metadatos y nombres de archivo se eliminan; video sin audio; DICOM con anotación incrustada declarada se rechaza.</p>
                            </div>

                            <div>
                                <label for="dicom_series_files" class="mb-1 block text-xs font-semibold text-gray-600">Serie DICOM (carpeta)</label>
                                <input id="dicom_series_files" name="dicom_series_files[]" type="file" multiple webkitdirectory directory accept=".dcm,.dicom,application/dicom" class="block w-full rounded-md border border-gray-300 bg-white text-sm">
                                <p class="mt-1 text-[10px] text-gray-400">CT/MR/PET/US/NM/XA/RF: selecciona una carpeta de una serie.</p>
                            </div>
                        </div>

                        <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-2">
                            <select name="media_modality" class="rounded-md border-gray-300 py-1 text-xs">
                                @foreach([
                                    'AUTO' => 'Modalidad automática',
                                    'CT' => 'CT', 'MR' => 'MR', 'US' => 'US', 'CR' => 'CR',
                                    'DX' => 'DX', 'MG' => 'MG', 'NM' => 'NM', 'PT' => 'PET',
                                    'XA' => 'Angiografía', 'RF' => 'Fluoroscopia', 'OCT' => 'OCT',
                                    'OT' => 'Otra',
                                ] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('media_modality', 'AUTO') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>

                            <span
                                class="inline-flex items-center gap-1 rounded-md border px-2 py-1 text-[11px] font-semibold"
                                style="border-color:#BFDCCE;background:#F1F8F4;color:#2E7D5A;"
                                title="El servidor elimina metadatos y nombres de archivo antes de almacenar el medio."
                            >
                                Privacidad automática
                            </span>

                            <details class="text-xs text-gray-600">
                                <summary class="cursor-pointer font-semibold" style="color:#6F4E37;">Descripción opcional</summary>
                                <div class="mt-2 grid grid-cols-1 gap-2 md:grid-cols-2">
                                    <input name="media_alt_text" type="text" maxlength="500" value="{{ old('media_alt_text') }}" class="rounded-md border-gray-300 text-xs" placeholder="Texto alternativo">
                                    <input name="media_caption" type="text" maxlength="2000" value="{{ old('media_caption') }}" class="rounded-md border-gray-300 text-xs" placeholder="Pie / descripción del estudio">
                                </div>
                            </details>
                        </div>
                    </section>

                    <div>
                        <label for="bibliography" class="mb-1 block text-sm font-semibold" style="color:#6F4E37;">Bibliografía</label>
                        <textarea id="bibliography" minlength="10" name="bibliography" rows="3" required class="w-full rounded-xl border-gray-300 text-sm shadow-sm">{{ old('bibliography', $question->bibliography) }}</textarea>
                    </div>

                    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                        <div>
                            <label for="grado_dificultad" class="mb-1 block text-sm font-semibold" style="color:#1F4269;">Grado de dificultad</label>
                            <select id="grado_dificultad" name="grado_dificultad" required class="w-full rounded-lg border-gray-300 text-sm">
                                @foreach([
                                    'muy_facil' => 'Muy fácil',
                                    'facil' => 'Fácil',
                                    'mediana' => 'Mediana',
                                    'dificil' => 'Difícil',
                                    'muy_dificil' => 'Muy difícil',
                                ] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('grado_dificultad', $question->grado_dificultad) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="poder_discriminacion" class="mb-1 block text-sm font-semibold" style="color:#1F4269;">Poder de discriminación</label>
                            <select id="poder_discriminacion" name="poder_discriminacion" required class="w-full rounded-lg border-gray-300 text-sm">
                                @foreach([
                                    'muy_alto' => 'Muy alto', 'alto' => 'Alto', 'moderado' => 'Moderado',
                                    'bajo' => 'Bajo', 'muy_bajo' => 'Muy bajo',
                                ] as $value => $label)
                                    <option value="{{ $value }}" @selected(old('poder_discriminacion', $question->poder_discriminacion) === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <section>
                        <div class="mb-3">
                            <h3 class="text-base font-bold" style="color:#1F4269;">Opciones de respuesta</h3>
                            <p class="text-xs text-gray-500">Debe existir una sola opción correcta.</p>
                        </div>

                        <div class="space-y-3">
                            @foreach($question->options->values() as $index => $option)
                                @php $letter = chr(65 + $index); @endphp
                                <article class="rounded-xl border bg-gray-50 p-4" style="border-color:#E0E6EC;">
                                    <div class="flex gap-4">
                                        <label class="flex w-16 shrink-0 flex-col items-center gap-2 text-xs font-semibold text-gray-500">
                                            Correcta
                                            <input type="radio" name="correct_option" value="{{ $index }}" @checked((string) old('correct_option', $question->options->search(fn ($candidate) => $candidate->is_correct)) === (string) $index) required style="accent-color:#2E7D5A;">
                                            <span class="flex h-7 w-7 items-center justify-center rounded-md font-bold" style="background:#E6EEF6;color:#1F4269;">{{ $letter }}</span>
                                        </label>

                                        <div class="grid min-w-0 flex-1 grid-cols-1 gap-3 lg:grid-cols-2">
                                            <input type="hidden" name="options[{{ $index }}][id]" value="{{ old("options.{$index}.id", $option->id) }}">
                                            <textarea name="options[{{ $index }}][text]" rows="3" required class="w-full rounded-lg border-gray-300 text-sm">{{ old("options.{$index}.text", $option->option_text) }}</textarea>
                                            <textarea name="options[{{ $index }}][argumentation]" rows="3" maxlength="1000" class="w-full rounded-lg border-gray-300 text-sm">{{ old("options.{$index}.argumentation", $option->argumentation) }}</textarea>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                </div>

                <div class="flex flex-col gap-3 border-t px-6 py-4 sm:flex-row sm:justify-between" style="border-color:#E5EAF0;background:#FAFBFC;">
                    <a href="{{ route('questions.show', $question) }}" class="inline-flex items-center justify-center rounded-lg border bg-white px-5 py-2.5 text-sm font-semibold" style="border-color:#CBD7E4;color:#1F4269;">Cancelar</a>
                    <button type="submit" class="inline-flex items-center justify-center rounded-lg px-6 py-2.5 text-sm font-semibold text-white" style="background:#1F4269;">{{ isset($aiFailureReason) ? 'Guardar como borrador' : 'Guardar cambios' }}</button>
                </div>
            </form>
        </main>
    </div>
</x-app-layout>
