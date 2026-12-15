# Originalidad de reactivos en svr-validator

## Instalación en Herd

Este parche contiene archivos completos para el commit 2e8164a. Guarda tus cambios locales en la vista de revisión, el controlador y EmbeddingService antes de extraer. Se utilizan las columnas existentes questions.validation_report y questions.embedding_vector. El parche funciona con el archivo config/validation.php existente. No requiere migraciones nuevas ni compilación de Vite.

Desde CMD, después de guardar el ZIP en Descargas:

~~~bat
cd /d "C:\Users\byron.moreano\Herd\svr-validator"
tar -xf "%USERPROFILE%\Downloads\svr-validator-reglas-originalidad.zip"
php artisan config:clear
php artisan view:clear
php artisan help originalidad:evidencia
vendor\bin\phpunit.bat tests\Feature\QuestionOriginalityTest.php
~~~

Las pruebas crean tablas temporales en SQLite en memoria y requieren el controlador pdo_sqlite para el PHP de consola. La conexión de la aplicación puede seguir en PostgreSQL. Usa una cuenta de validador asignado o de administrador para abrir Validaciones y revisar un reactivo.

## Reglas de decisión

Los tres valores se leen en tiempo de ejecución desde config/validation.php. Los valores admitidos están entre 0 y 1, inclusive. La comparación incluye el valor exacto del umbral y usa la puntuación completa antes de redondear para mostrarla.

| Señal disponible | Resultado en la revisión |
|---|---|
| Jaccard alcanza 0.70 o el coseno alcanza 0.98 | Marcar y exigir justificación para aprobar. |
| Las dos señales alcanzan los umbrales frente al mismo reactivo aprobado | Bloquear la aprobación. Permitir solicitar ajustes o rechazar con motivo. |
| Informe externo verificado alcanza 15 sobre 100 | Bloquear la aprobación, incluso sin coincidencia interna. |
| Señales por debajo de los umbrales | Continuar la revisión. El validador decide. |
| Faltan vectores comparables o informe externo | Mostrar cobertura disponible. Un resultado sin alertas puede corresponder a cobertura parcial. |

Se compara el enunciado con los enunciados aprobados de su carrera. La evaluación muestra hasta diez ejemplos y el total de coincidencias. Los resultados y umbrales de la última decisión finalizada se guardan bajo originality_review en validation_report, con ID del revisor y fecha. Los intentos bloqueados mantienen el reactivo en revisión. Un rechazo humano con motivo usa el estado existente rechazado. Rechazar compara el contenido y requiere la decisión del revisor; la herramienta no dictamina autoría.

El guardado por POST recalcula las reglas dentro de la transacción. Un bloqueo de fila por carrera serializa las decisiones concurrentes de revisión en PostgreSQL. Para bancos grandes, mide el tiempo de revisión con un volumen representativo: se leen los aprobados por lotes de cien y se descifran los enunciados para calcular Jaccard. Estas reglas cubren la revisión humana. Las importaciones históricas con estado preasignado y las escrituras administrativas directas a la base quedan fuera de ese flujo.

## Carga de evidencia real

Jaccard funciona desde la instalación. Para la similitud semántica registra los vectores reales del modelo usado, tanto para el reactivo en revisión como para los comparables aprobados. El identificador de modelo debe incluir la versión. El importador acepta vectores numéricos normalizados (componentes entre -1 y 1), no nulos. Compara únicamente vectores de igual dimensión, modelo y versión del texto. La aplicación no envía enunciados a servicios externos con este parche.

Para plagio registra el porcentaje de un informe que ya hayas verificado y una referencia rastreable. El comando se ejecuta con acceso administrativo a la consola del proyecto. El operador responde por la procedencia del archivo. Los resultados aleatorios de los simuladores del proyecto se ignoran.

1. Identifica el ID del reactivo. Para obtener la huella del enunciado actual en CMD (ejemplo con el ID 123):
   
   ~~~bat
   php artisan tinker --execute="dump(hash('sha256', App\Models\Question::findOrFail(123)->stem));"
   ~~~
2. Comprueba que el informe se elaboró sobre ese mismo enunciado. Copia el ejemplo JSON del anexo, sustituye la huella y los datos de ejemplo por los reales y guárdalo en tu equipo. Puedes incluir únicamente plagiarism, únicamente embedding o ambos.
3. Ejecuta:
   
   ~~~bat
   php artisan originalidad:evidencia 123 "C:\ruta\informe-real.json"
   ~~~
4. Abre la revisión y verifica cobertura y resultado. Si se modifica el enunciado, la huella cambia y la evidencia anterior deja de ser aplicable. Registrar un informe actualizado para un reactivo aprobado no reabre una decisión histórica.

## Comprobación manual

En una base de desarrollo, prepara un reactivo aprobado y otro en revisión de la misma carrera con el mismo enunciado. Al abrir la revisión debe aparecer una marca léxica. Sin vectores ni informe externo, intentar aprobar sin comentarios debe devolver una advertencia; con una justificación puede aprobarse. Para probar el bloqueo, registra sobre un reactivo en revisión un informe de prueba controlado con exactamente 15 %. La aprobación debe quedar impedida aun con comentarios. Corregir o rechazar con motivo sí debe registrar la decisión. Usa datos ficticios exclusivamente en la base de desarrollo.

Ejemplo de estructura para un vector (los números son ilustrativos):

~~~json
{
  "sha256": "HUELLA_DEL_ENUNCIADO",
  "embedding": {
    "model": "identificador-y-version-del-modelo",
    "values": [0.6, 0.8]
  }
}
~~~
