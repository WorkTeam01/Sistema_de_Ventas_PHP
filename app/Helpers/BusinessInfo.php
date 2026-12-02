<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Core\Config;

/**
 * Dirección, teléfonos y ciudad del negocio para el encabezado de la factura y del
 * comprobante de compra, leídos del .env (BUSINESS_ADDRESS, BUSINESS_PHONES, BUSINESS_CITY).
 *
 * Una clave ausente conserva el valor histórico, para que una instalación existente no cambie
 * al actualizar; una clave presente y vacía omite esa línea.
 */
final class BusinessInfo
{
    private const DEFAULTS = [
        'BUSINESS_ADDRESS' => 'Tercer anillo interno, Av. Bush',
        'BUSINESS_PHONES' => '3113646 - 78569885',
        'BUSINESS_CITY' => 'SANTA CRUZ - BOLIVIA',
    ];

    /**
     * Líneas de contacto escapadas, cada una precedida por `<br>`, listas para ir tras el nombre.
     */
    public static function contactHtml(): string
    {
        $html = '';
        foreach (self::DEFAULTS as $key => $default) {
            $value = Config::get($key, $default);
            $value = is_string($value) ? trim($value) : '';
            if ($value !== '') {
                $html .= '<br>' . htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
            }
        }

        return $html;
    }
}
