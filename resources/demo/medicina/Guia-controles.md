# Recorrido por los controles de svr-validador

Los datos son sintéticos. Instalar en una copia local de pruebas con las migraciones de perfiles y los criterios activos. Los ejemplos cuentan en los indicadores de esa base. Ningún resultado procede de una llamada a los proveedores. Las calificaciones de dificultad y discriminación son valores de demostración.

## Qué abrir

| Código MED-QA- | Entrar como | Qué comprobar |
|---|---|---|
| 01 | Autor propietario | Editar borrador, escoger modelo y prompt, validar o iniciar comparativa. Probar los botones de envío al final del recorrido. |
| 02 y 03 | Administrador, después operadores | Asignar revisión humana. La 02 aparece solo para Gemini y la 03 solo para ChatGPT. Probar la URL de detalle desde el otro operador. |
| 04 | Autor o administrador, después ambos operadores | Comparar resultados por criterio. Ambos catálogos incluyen la pregunta. |
| 05 y 06 | Autor, técnico | Procesamiento simple y comparativo. Son estados de muestra y permanecerán así. |
| 07 | Byron, administrador | Revisión humana, validador asignado, opciones y criterios. Probar reasignación con un segundo validador elegible si lo hay. |
| 08 | Byron, jefe de carrera | Aprobada, historial de revisión y porcentaje de aprobación. Referencia de originalidad para 16 y 17. |
| 09 | Autor, Byron | Devolución, comentario de revisión, edición y reenvío. |
| 10 | Byron, administrador | Rechazo permanente y desacuerdo con ChatGPT. |
| 11 y 12 | Técnico y autor | Fallo simple y comparativo, motivo del fallo y controles de reintento. La 12 tiene Gemini completado y ChatGPT fallido: aparece solo en Gemini. |
| 16 | Byron | Originalidad: mismo enunciado y mismo vector sintético que la 08 aprobada. Con los umbrales habituales, bloquea aprobación. |
| 14 | Byron | Revisión humana con resultado ChatGPT y enunciado distinto. El resultado de originalidad depende del banco de esa carrera. |
| 17 | Byron | Mismo enunciado que la 08, sin vector. Coincidencia léxica: con umbrales habituales, solicita justificar la aprobación. |
| Todas | Lector global | Consultar listados y detalles de todos los autores. No debe disponer de acciones de edición, envío o revisión. |
| 09 y 10 | Administrador → Analíticas | Top 5 de criterios, ranking de validadores y desacuerdos por motor. Se registra un desacuerdo por criterio de muestra y pregunta, para hasta seis criterios activos. |
| Seis prompts MED-QA | Byron y operadores | En Gestión de prompts, Byron figura como proponente. Cada operador consulta los de su motor. Hay dos aprobados, uno en revisión, uno a mejorar, uno rechazado y uno con fallo técnico para probar el reintento. |

**Controles que dependen de otros datos.** Los contadores de trabajos pendientes, reservados y fallidos reflejan las tablas de la cola. Crear preguntas o simular un fallo de validación no crea esos trabajos. Para observar actividad real se puede enviar la 01 por el circuito habitual de pruebas. El resultado y el tiempo dependen del trabajador y del proveedor. Los controles de archivos, permisos administrativos y auditoría de prompts requieren sus propios escenarios.


Los casos clínicos 13 y 15 también permiten probar la revisión humana. Los casos 16 y 17 son copias intencionales del caso clínico 08 para probar originalidad. Ejecutar php artisan demo:medicina para previsualizar; utilizar --aplicar solo en una copia de pruebas. Requiere una carrera activa denominada Medicina y un autor activo de esa carrera compatible con el validador. Los estados de corrección y rechazo son simulaciones de la interfaz; la clave docente está en el cuadernillo.
