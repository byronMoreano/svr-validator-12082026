# Cola de SVR en Windows

El panel y el listado de preguntas consultan el estado cada 10 segundos mientras la pestaña está visible. Solo el administrador y el técnico ven el total de trabajos en cola. El indicador describe la cola de la aplicación. No confirma el resultado de un reactivo concreto.

## Activación en Herd

Trabaje en la raíz del proyecto con la misma cuenta de Windows que utiliza Herd. Si existe un trabajador manual, espere a que termine el trabajo actual y deténgalo con Ctrl+C cuando esté libre. No mantenga otro trabajador manual sobre estas mismas colas.

En Windows local se activa de forma predeterminada. En otros entornos Windows se requiere SVR_WINDOWS_WORKER=true. Conserve QUEUE_CONNECTION=database y DB_QUEUE_RETRY_AFTER=660. Si Herd utiliza otra ruta para el ejecutable, consulte (Get-Command php.exe).Source en PowerShell y establezca SVR_WORKER_PHP en .env con la ruta absoluta de php.exe. La instalación no modifica .env.

El primer trabajo o lote registra la tarea si falta y pide su ejecución. Para comprobar la configuración desde la consola o atender trabajos que ya estaban pendientes, ejecute lo siguiente en PowerShell.

```powershell
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan svr:cola --instalar
php artisan svr:cola --estado
Get-ScheduledTask -TaskName 'SVR-Cola-*' | Select-Object TaskName, State
```

La instalación solicita el procesamiento de la cola real. No vuelve a enviar validaciones ni recupera trabajos de failed_jobs. El nombre de la tarea incorpora una huella del directorio del proyecto. Se registra para el usuario actual sin elevación ni contraseña y requiere sesión iniciada. En equipos administrados pueden existir restricciones sobre el Programador de tareas o proc_open. En ese caso revise el resultado de --instalar y storage/logs. La solicitud fallida de arranque deja el trabajo en la cola.

## Funcionamiento

El evento JobQueued o BatchDispatched solicita el arranque después de confirmar la transacción. La tarea ejecuta php.exe artisan svr:cola --no-interaction en la carpeta del proyecto. El comando usa queue:work database --stop-when-empty con prioridad high,default,low y añade la cola configurada en ai.queue y DB_QUEUE. SVR_WORKER_QUEUES permite añadir colas separadas por comas.

IgnoreNew y un bloqueo de archivo evitan dos instancias administradas simultáneas en el mismo equipo. Al agotarse los trabajos disponibles se cierra el proceso. La definición permanece registrada. Cada minuto Windows ejecuta una comprobación breve para recoger trabajos diferidos, reintentos y envíos que coincidieron con el cierre. Si la cola está vacía se sale sin arrancar queue:work. En batería también funciona. El límite configurado es 600 segundos. En Windows nativo PCNTL normalmente no está disponible, por lo que los límites de las llamadas externas deben configurarse también en los clientes HTTP.

En reposo indica que no hay tareas. Una reserva sin bloqueo puede corresponder a un trabajador manual. Una reserva vencida exige verificar los registros antes de reintentar. Tras 75 segundos con trabajos disponibles y sin actividad detectada, el panel muestra una alerta. Compruebe php artisan queue:failed y el historial de la tarea. No borre la cola.

Para desactivar la automatización defina SVR_WINDOWS_WORKER=false, ejecute php artisan config:clear y deshabilite la tarea correspondiente en el Programador de tareas. La opción --instalar reutiliza la tarea existente y no sustituye su configuración. Si cambia de PHP, ajuste la acción de la tarea existente.

## Pruebas

Ejecute php tests/Integration/queue-worker.php en un entorno de prueba con PDO SQLite, DOM y dependencias instaladas. Usa SQLite en memoria y simula la llamada al Programador de tareas. Para comprobar Windows, observe la tarea y el estado del panel al enviar un reactivo de prueba. Al terminar, la tarea debe volver a estar lista y el indicador debe mostrar reposo si no queda trabajo.
