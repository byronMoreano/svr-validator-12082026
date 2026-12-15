<div class="mx-auto" style="width:80%; margin-top:16px">
    <div id="svr-worker" role="status" aria-live="polite" data-url="{{ route('svr.worker.status') }}"
         style="display:inline-flex;align-items:center;gap:9px;border:1px solid #d7e1ea;border-radius:12px;padding:9px 14px;background:#fff;color:#1f4269;font-size:14px;flex-wrap:wrap">
        <span aria-hidden="true" style="width:10px;height:10px;border-radius:50%;background:#64748b"></span>
        <strong>Trabajador de colas</strong>
        <span>Consultando…</span>
    </div>
</div>
<script>
(() => {
    const badge = document.getElementById('svr-worker');
    const states = {
        idle: ['#64748b', 'En reposo · Sin trabajos pendientes'],
        active: ['#168052', 'Activo'],
        busy: ['#b36a06', 'Procesando'],
        reserved: ['#b36a06', 'Trabajo reservado · Ejecución sin confirmar'],
        pending: ['#b36a06', 'En espera de inicio'],
        delayed: ['#2563a8', 'En espera de la hora programada'],
        expired: ['#b42318', 'Reserva vencida · Revisar la cola'],
        stalled: ['#b42318', 'Sin trabajador detectado · Hay trabajos pendientes'],
        unknown: ['#64748b', 'Estado no disponible']
    };
    async function refresh() {
        if (!badge.isConnected) return;
        if (!document.hidden) {
            let data = {};
            const controller = new AbortController();
            const timer = setTimeout(() => controller.abort(), 8000);
            try {
                const response = await fetch(badge.dataset.url, {
                    headers: {Accept: 'application/json'}, cache: 'no-store', signal: controller.signal
                });
                if (response.ok) data = await response.json();
            } catch {} finally { clearTimeout(timer); }
            const [color, label] = states[data.state] || states.unknown;
            badge.firstElementChild.style.background = color;
            const text = label + (data.total > 0 ? ' · En cola: ' + data.total : '');
            if (badge.lastElementChild.textContent !== text) badge.lastElementChild.textContent = text;
        }
        setTimeout(refresh, 10000);
    }
    refresh();
})();
</script>
