<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Páginas de error que se pintan en la misma URL pedida, sin redirigir, para que el código HTTP
 * llegue al cliente. No termina la ejecución: lo decide quien llama.
 */
final class ErrorPage
{
    /**
     * @param string $message  Texto del aviso emergente; vacío para no mostrarlo.
     * @param string $homePath Ruta de "Volver al inicio", relativa a BASE_URL.
     */
    public static function forbidden(string $message = '', string $homePath = '/'): void
    {
        http_response_code(403);
        $homeUrl = BASE_URL . $homePath;

        require __DIR__ . '/../../views/errors/403.php';
    }
}
