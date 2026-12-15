# Recorrido por los controles de svr-validador

Los datos son sintéticos. Instalar en una copia local de pruebas con las migraciones de perfiles y los criterios activos. Los ejemplos cuentan en los indicadores de esa base. Ningún resultado procede de una llamada a los proveedores. Las calificaciones de dificultad y discriminación son valores de demostración.

## Qué abrir

| Código DEMO-QA- | Entrar como | Qué comprobar |
|---|---|---|
| 01 | Autor propietario | Editar borrador, escoger modelo y prompt, validar o iniciar comparativa. Probar los botones de envío al final del recorrido. |
| 02 y 03 | Administrador, después operadores | Asignar revisión humana. La 02 aparece solo para Gemini y la 03 solo para ChatGPT. Probar la URL de detalle desde el otro operador. |
| 04 | Autor o administrador, después ambos operadores | Comparar resultados por criterio. Ambos catálogos incluyen la pregunta. |
| 05 y 06 | Autor, técnico | Procesamiento simple y comparativo. Son estados de muestra y permanecerán así. |
| 07 | Byron, administrador | Revisión humana, validador asignado, opciones y criterios. Probar reasignación con un segundo validador elegible si lo hay. |
| 08 | Byron, jefe de carrera | Aprobada, historial de revisión y porcentaje de aprobación. Referencia de originalidad para 13 y 15. |
| 09 | Autor, Byron | Devolución, comentario de revisión, edición y reenvío. |
| 10 | Byron, administrador | Rechazo permanente y desacuerdo con ChatGPT. |
| 11 y 12 | Técnico y autor | Fallo simple y comparativo, motivo del fallo y controles de reintento. La 12 tiene Gemini completado y ChatGPT fallido: aparece solo en Gemini. |
| 13 | Byron | Originalidad: mismo enunciado y mismo vector sintético que la 08 aprobada. Con los umbrales habituales, bloquea aprobación. |
| 14 | Byron | Revisión humana con resultado ChatGPT y enunciado distinto. El resultado de originalidad depende del banco de esa carrera. |
| 15 | Byron | Mismo enunciado que la 08, sin vector. Coincidencia léxica: con umbrales habituales, solicita justificar la aprobación. |
| Todas | Lector global | Consultar listados y detalles de todos los autores. No debe disponer de acciones de edición, envío o revisión. |
| 09 y 10 | Administrador → Analíticas | Top 5 de criterios, ranking de validadores y desacuerdos por motor. Se registra un desacuerdo por criterio de muestra y pregunta, para hasta seis criterios activos. |
| Seis prompts DEMO-QA | Byron y operadores | En Gestión de prompts, Byron figura como proponente. Cada operador consulta los de su motor. Hay dos aprobados, uno en revisión, uno a mejorar, uno rechazado y uno con fallo técnico para probar el reintento. |

**Controles que dependen de otros datos.** Los contadores de trabajos pendientes, reservados y fallidos reflejan las tablas de la cola. Crear preguntas o simular un fallo de validación no crea esos trabajos. Para observar actividad real se puede enviar la 01 por el circuito habitual de pruebas. El resultado y el tiempo dependen del trabajador y del proveedor. Los controles de archivos, permisos administrativos y auditoría de prompts requieren sus propios escenarios.

## Preguntas y clave

**DEMO-QA-01** · De 40 fichas revisadas, 10 carecen de firma. ¿Qué porcentaje carece de firma?

A) 75 % · B) 12 % · C) 30 % · D) 25 %

Clave: 10 ÷ 40 × 100 = 25 %. Esta opción coincide con el cálculo.

**DEMO-QA-02** · Un simulacro incluye 80 estudiantes. Si 48 aprobaron, ¿qué porcentaje aprobó?

A) 30 % · B) 65 % · C) 60 % · D) 40 %

Clave: 48 ÷ 80 × 100 = 60 %. Esta opción coincide con el cálculo.

**DEMO-QA-03** · De 50 muestras recibidas, 4 se descartaron por rotulado incompleto. ¿Qué porcentaje se descartó?

A) 13 % · B) 8 % · C) 92 % · D) 4 %

Clave: 4 ÷ 50 × 100 = 8 %. Esta opción coincide con el cálculo.

**DEMO-QA-04** · Una unidad programó 120 citas y completó 90. ¿Qué porcentaje de citas se completó?

A) 75 % · B) 25 % · C) 37 % · D) 80 %

Clave: 90 ÷ 120 × 100 = 75 %. Esta opción coincide con el cálculo.

**DEMO-QA-05** · Un formulario tiene 25 campos. Si 20 están completos, ¿qué porcentaje está completo?

A) 20 % · B) 40 % · C) 85 % · D) 80 %

Clave: 20 ÷ 25 × 100 = 80 %. Esta opción coincide con el cálculo.

**DEMO-QA-06** · De 60 informes, 9 se devolvieron para aclaración. ¿Qué porcentaje se devolvió?

A) 7 % · B) 20 % · C) 15 % · D) 85 %

Clave: 9 ÷ 60 × 100 = 15 %. Esta opción coincide con el cálculo.

**DEMO-QA-07** · Entre 200 evaluaciones, 30 recibieron una segunda lectura. ¿Qué porcentaje recibió una segunda lectura?

A) 20 % · B) 15 % · C) 85 % · D) 7 %

Clave: 30 ÷ 200 × 100 = 15 %. Esta opción coincide con el cálculo.

**DEMO-QA-08** · En un grupo de 32 participantes, 24 entregaron el consentimiento. ¿Qué porcentaje lo entregó?

A) 75 % · B) 25 % · C) 37 % · D) 80 %

Clave: 24 ÷ 32 × 100 = 75 %. Esta opción coincide con el cálculo.

**DEMO-QA-09** · Un equipo auditó 45 historias de una meta de 60. ¿Qué porcentaje de la meta alcanzó?

A) 25 % · B) 37 % · C) 80 % · D) 75 %

Clave: 45 ÷ 60 × 100 = 75 %. Esta opción coincide con el cálculo.

**DEMO-QA-10** · En 80 observaciones se detectaron 12 errores. ¿Qué porcentaje tuvo error si cada error corresponde a una observación distinta?

A) 7 % · B) 20 % · C) 15 % · D) 85 %

Clave: 12 ÷ 80 × 100 = 15 %. Esta opción coincide con el cálculo.

**DEMO-QA-11** · De 100 registros enviados, 7 llegaron sin fecha. ¿Qué porcentaje llegó sin fecha?

A) 12 % · B) 7 % · C) 93 % · D) 3 %

Clave: 7 ÷ 100 × 100 = 7 %. Esta opción coincide con el cálculo.

**DEMO-QA-12** · De 40 pares de evaluaciones, en 28 hubo coincidencia. ¿Qué porcentaje de pares coincidió?

A) 70 % · B) 30 % · C) 35 % · D) 75 %

Clave: 28 ÷ 40 × 100 = 70 %. Esta opción coincide con el cálculo.

**DEMO-QA-13** · En un grupo de 32 participantes, 24 entregaron el consentimiento. ¿Qué porcentaje lo entregó?

A) 75 % · B) 25 % · C) 37 % · D) 80 %

Clave: 24 ÷ 32 × 100 = 75 %. Esta opción coincide con el cálculo.

**DEMO-QA-14** · En un lote de 150 expedientes, 12 estaban incompletos. ¿Qué porcentaje estaba incompleto?

A) 4 % · B) 13 % · C) 8 % · D) 92 %

Clave: 12 ÷ 150 × 100 = 8 %. Esta opción coincide con el cálculo.

**DEMO-QA-15** · En un grupo de 32 participantes, 24 entregaron el consentimiento. ¿Qué porcentaje lo entregó?

A) 75 % · B) 25 % · C) 37 % · D) 80 %

Clave: 24 ÷ 32 × 100 = 75 %. Esta opción coincide con el cálculo.
