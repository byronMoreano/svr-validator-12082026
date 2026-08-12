<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Class QuestionAlreadyProcessingException
 *
 * Excepción de dominio utilizada cuando se intenta iniciar una nueva
 * validación de IA sobre una pregunta que ya se encuentra en proceso.
 *
 * Esta excepción permite distinguir un intento de envío duplicado de un
 * error técnico real, facilitando que el controlador pueda responder con
 * un mensaje amigable al usuario sin registrar falsos errores críticos.
 *
 * Ejemplo de uso:
 *
 * throw new QuestionAlreadyProcessingException(
 *     'La pregunta ya está siendo procesada por un motor de IA.'
 * );
 */
class QuestionAlreadyProcessingException extends RuntimeException
{
    /**
     * Crea una nueva instancia de la excepción.
     *
     * @param string         $message  Mensaje descriptivo.
     * @param int            $code     Código de error.
     * @param \Throwable|null $previous Excepción previa.
     */
    public function __construct(
        string $message = 'La pregunta ya está siendo procesada por un motor de IA.',
        int $code = 0,
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}