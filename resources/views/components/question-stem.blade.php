@props([
    'question',
])

@php
    $mediaGroups = $question->stemImages
        ->groupBy(
            fn ($media) => $media->group_key ?: 'media-' . $media->id
        );
@endphp

<div class="question-stem-with-media">

    <div
        class="text-[15px] font-semibold leading-7 text-gray-900"
    >
        {!! nl2br(e($question->stem)) !!}
    </div>

    @if($mediaGroups->isNotEmpty())

        <div class="question-medical-media-list">

            @foreach($mediaGroups as $groupKey => $group)

                @php
                    $first = $group->first();
                    $mediaType = $first->media_type ?: 'image';
                    $urls = $group->map(fn ($item) => $item->url)->values();
                @endphp

                @if($mediaType === 'image')

                    @foreach($group as $media)
                        <figure class="question-media-card">
                            <img
                                src="{{ $media->preview_url ?: $media->url }}"
                                alt="{{ $media->alt_text ?: 'Imagen clínica asociada al enunciado' }}"
                                loading="lazy"
                            >

                            @if(filled($media->caption))
                                <figcaption>
                                    {{ $media->caption }}
                                </figcaption>
                            @endif
                        </figure>
                    @endforeach

                @elseif($mediaType === 'video')

                    <figure class="question-media-card">
                        <video
                            controls
                            playsinline
                            preload="metadata"
                            src="{{ $first->preview_url ?: $first->url }}"
                            aria-label="{{ $first->alt_text ?: 'Video clínico del enunciado' }}"
                        ></video>

                        @if(filled($first->caption))
                            <figcaption>
                                {{ $first->caption }}
                            </figcaption>
                        @endif
                    </figure>

                @elseif(in_array($mediaType, ['dicom', 'nifti'], true))

                    <figure class="question-media-card question-medical-viewer-card">
                        <div
                            class="medical-imaging-viewer"
                            data-medical-viewer="{{ $mediaType }}"
                            data-viewer-id="viewer-{{ $question->id }}-{{ $loop->index }}"
                            data-urls='@json($urls)'
                            data-modality="{{ $first->modality ?: 'AUTO' }}"
                        >
                            <div class="medical-viewer-toolbar" data-viewer-toolbar>
                                <span class="medical-viewer-badge">
                                    {{ strtoupper($mediaType) }}
                                    @if($first->modality)
                                        · {{ $first->modality }}
                                    @endif
                                    @if($mediaType === 'dicom' && $group->count() > 1)
                                        · {{ $group->count() }} cortes
                                    @endif
                                </span>

                                <button type="button" data-viewer-tool="WindowLevel">
                                    Ventana/Nivel
                                </button>

                                <button type="button" data-viewer-tool="Pan">
                                    Mover
                                </button>

                                <button type="button" data-viewer-tool="Zoom">
                                    Zoom
                                </button>

                                <button type="button" data-viewer-tool="Length">
                                    Medir
                                </button>

                                <button type="button" data-viewer-reset>
                                    Reiniciar
                                </button>
                            </div>

                            <div class="medical-viewer-stage" data-viewer-stage>
                                <div class="medical-viewer-loading">
                                    Cargando visor médico…
                                </div>
                            </div>

                            <div class="medical-viewer-status" data-viewer-status></div>
                        </div>

                        @if(filled($first->caption))
                            <figcaption>
                                {{ $first->caption }}
                            </figcaption>
                        @endif
                    </figure>

                @else

                    <div class="question-media-card p-4 text-sm text-gray-600">
                        Medio no reconocido.
                        <a
                            href="{{ $first->url }}"
                            target="_blank"
                            rel="noopener"
                            class="font-semibold underline"
                            style="color:#1F4269;"
                        >
                            Abrir archivo
                        </a>
                    </div>

                @endif

            @endforeach

        </div>

    @endif

</div>

<style>
    .question-stem-with-media {
        min-width: 0;
    }

    .question-medical-media-list {
        display: grid;
        grid-template-columns: 1fr;
        gap: 14px;
        margin-top: 14px;
    }

    .question-media-card {
        overflow: hidden;
        margin: 0;
        border: 1px solid #D8E0E8;
        border-radius: 12px;
        background: #FFFFFF;
    }

    .question-media-card > img,
    .question-media-card > video {
        display: block;
        width: 100%;
        max-height: 600px;
        object-fit: contain;
        background: #0F1720;
    }

    .question-media-card figcaption {
        padding: 8px 10px;
        border-top: 1px solid #E5EAF0;
        color: #66717E;
        font-size: 11px;
        line-height: 1.45;
    }

    .medical-imaging-viewer {
        min-width: 0;
        background: #111820;
    }

    .medical-viewer-toolbar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
        padding: 8px;
        border-bottom: 1px solid #283643;
        background: #17212B;
    }

    .medical-viewer-toolbar button,
    .medical-viewer-badge {
        min-height: 30px;
        border: 1px solid #34495A;
        border-radius: 7px;
        padding: 5px 9px;
        color: #E7EDF3;
        background: #202E3A;
        font-size: 11px;
        font-weight: 600;
        line-height: 1.2;
    }

    .medical-viewer-toolbar button {
        cursor: pointer;
    }

    .medical-viewer-toolbar button:hover,
    .medical-viewer-toolbar button[aria-pressed="true"] {
        background: #2C4358;
    }

    .medical-viewer-stage {
        display: grid;
        min-height: 380px;
        grid-template-columns: 1fr;
        background: #000000;
    }

    .medical-viewer-stage.mpr {
        grid-template-columns: repeat(3, minmax(0, 1fr));
    }

    .medical-viewer-viewport {
        position: relative;
        min-width: 0;
        min-height: 380px;
        border-right: 1px solid #283643;
    }

    .medical-viewer-viewport:last-child {
        border-right: 0;
    }

    .medical-viewer-loading,
    .medical-viewer-error {
        display: flex;
        min-height: 380px;
        align-items: center;
        justify-content: center;
        padding: 18px;
        color: #D7E0E8;
        font-size: 13px;
        text-align: center;
    }

    .medical-viewer-error {
        color: #F6B7B1;
    }

    .medical-viewer-status {
        min-height: 24px;
        padding: 5px 9px;
        color: #AEBCC8;
        background: #17212B;
        font-size: 10px;
    }

    @media (max-width: 900px) {
        .medical-viewer-stage.mpr {
            grid-template-columns: 1fr;
        }

        .medical-viewer-viewport {
            min-height: 320px;
            border-right: 0;
            border-bottom: 1px solid #283643;
        }
    }
</style>

@once
    <script
        type="module"
        src="{{ asset('js/medical-imaging-viewer.js') }}"
        defer
    ></script>
@endonce
