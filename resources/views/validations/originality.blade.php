<section class="mb-5 rounded-xl border bg-white p-5" aria-label="Originalidad del reactivo">
    <h3 class="font-semibold">Originalidad del reactivo</h3>
    <p>{{ ['bloqueado' => 'Aprobación bloqueada. Puede solicitar ajustes o rechazar el reactivo.',
        'marcado' => 'Coincidencia marcada. Para aprobar, justifique la decisión en Comentarios.',
        'sin_alerta' => 'Sin alertas en las comprobaciones disponibles.'][$result['level']] }}</p>
    <p>Reactivos aprobados comparados en esta carrera: {{ $result['compared'] }}.
       Comparaciones semánticas disponibles: {{ $result['semantic_compared'] }}.
       Coincidencias: {{ $result['hits'] }}.</p>
    <ul>
        @foreach ($result['matches'] as $match)
            <li>{{ $match['code'] ?? $match['id'] }} · Jaccard {{ number_format($match['lexical'], 3) }}
                · Coseno {{ $match['semantic'] === null ? 'sin vector comparable' : number_format($match['semantic'], 3) }}
                @if ($match['both']) · Supera o iguala ambos umbrales @endif
            </li>
        @endforeach
    </ul>
    @if ($result['external'])
        <p>Informe externo: {{ $result['external']['percent'] }} % · {{ $result['external']['reference'] }}</p>
    @else
        <p>Plagio externo: sin informe verificado para esta versión del enunciado.</p>
    @endif
</section>
