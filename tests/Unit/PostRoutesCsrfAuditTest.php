<?php

namespace Tests\Unit;

use Tests\TestCase;

/**
 * Toda ruta POST valida el token CSRF dentro de su método de controlador; olvidarlo en una ruta nueva
 * la dejaría abierta. Solo se eximen los endpoints de comprobación de solo lectura que consulta jQuery Validate.
 * Se lee routes/web.php y los controladores como texto; no se instancia el Router.
 */
final class PostRoutesCsrfAuditTest extends TestCase
{
    /** Endpoints `check*` que no escriben nada. */
    private const EXEMPT = [
        'UserController::checkEmail',
        'RoleController::checkNombre',
        'PermissionController::checkClave',
        'CategoryController::checkNombre',
        'SupplierController::checkNombre',
        'ClientController::checkNitCi',
        'ClientController::checkEmail',
        'PaymentMethodController::checkNombre',
    ];

    /**
     * @return list<string> `Controlador::metodo` de cada ruta POST
     */
    public static function postHandlers(string $routesSource): array
    {
        preg_match_all(
            "/\\\$router->post\\(\\s*'[^']*'\\s*,\\s*\\[\\s*(\\w+)::class\\s*,\\s*'(\\w+)'/",
            $routesSource,
            $matches,
            PREG_SET_ORDER
        );

        return array_map(static fn (array $m): string => $m[1] . '::' . $m[2], $matches);
    }

    /** Cuerpo aproximado del método: desde su firma hasta la siguiente función de la clase. */
    public static function methodBody(string $classSource, string $method): ?string
    {
        if (preg_match('/function\s+' . preg_quote($method, '/') . '\s*\(/', $classSource, $m, PREG_OFFSET_CAPTURE) !== 1) {
            return null;
        }

        $rest = substr($classSource, $m[0][1] + strlen($m[0][0]));
        $next = preg_match('/\n\s*(?:public|protected|private)\s+(?:static\s+)?function\s/', $rest, $n, PREG_OFFSET_CAPTURE);

        return $next === 1 ? substr($rest, 0, $n[0][1]) : $rest;
    }

    /** Un `// $this->validateCsrfOrFail()` comentado no protege nada. */
    private static function withoutComments(string $code): string
    {
        $out = '';

        foreach (token_get_all('<?php ' . $code) as $token) {
            if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                continue;
            }
            $out .= is_array($token) ? $token[1] : $token;
        }

        return $out;
    }

    /**
     * @return list<string> handlers POST sin validación CSRF y fuera de la lista de exentos
     */
    public static function unprotected(string $routesSource, string $controllersDir): array
    {
        $offenders = [];

        foreach (self::postHandlers($routesSource) as $handler) {
            if (in_array($handler, self::EXEMPT, true)) {
                continue;
            }

            [$class, $method] = explode('::', $handler);
            $file             = $controllersDir . '/' . $class . '.php';
            $body             = is_file($file) ? self::methodBody((string) file_get_contents($file), $method) : null;

            if ($body === null || preg_match('/->validateCsrfOrFail(?:Json)?\(/', self::withoutComments($body)) !== 1) {
                $offenders[] = $handler;
            }
        }

        return $offenders;
    }

    public function test_every_post_route_validates_csrf(): void
    {
        $root   = dirname(__DIR__, 2);
        $source = (string) file_get_contents($root . '/routes/web.php');

        $this->assertSame([], self::unprotected($source, $root . '/app/Controllers'), 'Rutas POST sin validateCsrfOrFail');
    }

    public function test_exempt_endpoints_are_still_post_routes(): void
    {
        $source   = (string) file_get_contents(dirname(__DIR__, 2) . '/routes/web.php');
        $handlers = self::postHandlers($source);

        $this->assertSame([], array_values(array_diff(self::EXEMPT, $handlers)), 'Exentos que ya no son rutas POST');
    }

    public function test_detects_a_post_route_without_csrf(): void
    {
        $routes = "\$router->post('/x', [DemoController::class, 'store'], ['auth']);";
        $dir    = sys_get_temp_dir() . '/csrf_audit_' . uniqid();
        mkdir($dir);
        file_put_contents($dir . '/DemoController.php', "<?php\nclass DemoController {\n    public function store() { \$this->json([]); }\n}\n");

        try {
            $this->assertSame(['DemoController::store'], self::unprotected($routes, $dir));
        } finally {
            unlink($dir . '/DemoController.php');
            rmdir($dir);
        }
    }
}
