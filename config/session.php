<?php

const SESION_DURACION = 12 * 60 * 60;
const SESION_POLITICAS = [
    'atencion' => ['cookie' => SESION_DURACION, 'inactividad' => 6 * 60 * 60],
    'cocina' => ['cookie' => SESION_DURACION, 'inactividad' => 30 * 60, 'salvo_turno' => true, 'renovacion' => 60 * 60],
    'admin' => ['cookie' => 0, 'inactividad' => 30 * 60],
    'encargado' => ['cookie' => 0, 'inactividad' => 30 * 60],
    'superadmin' => ['cookie' => 0, 'inactividad' => 30 * 60],
    'predeterminada' => ['cookie' => 0, 'inactividad' => 30 * 60],
];
const SESION_MENSAJE_VENCIDA = 'Tu sesión venció. Vuelve a iniciar sesión para continuar.';

function parametros_cookie_sesion(string $base_url, array $servidor, string $rol = ''): array {
    $ruta = rtrim((string)parse_url($base_url, PHP_URL_PATH), '/') . '/';
    $https = strtolower((string)($servidor['HTTPS'] ?? ''));
    return [
        'lifetime' => (SESION_POLITICAS[$rol] ?? SESION_POLITICAS['predeterminada'])['cookie'],
        'path' => $ruta,
        'domain' => '',
        'secure' => in_array($https, ['on', '1'], true) || (string)($servidor['SERVER_PORT'] ?? '') === '443',
        'httponly' => true,
        'samesite' => 'Lax',
    ];
}

function sesion_expirada(array $sesion, int $ahora): bool {
    if (!isset($sesion['usuario_id'])) return false;
    $inicio = (int)($sesion['_inicio_sesion'] ?? 0);
    $actividad = (int)($sesion['_actividad_sesion'] ?? 0);
    if ($inicio <= 0 || $actividad < $inicio || $inicio > $ahora || $actividad > $ahora) return true;

    $politica = SESION_POLITICAS[$sesion['rol'] ?? ''] ?? SESION_POLITICAS['predeterminada'];
    // requireRole comprueba en cada petición que este turno siga abierto y pertenezca al restaurante.
    if (!empty($politica['salvo_turno']) && !empty($sesion['_turno_cocina'])) return false;

    return $ahora - $inicio >= SESION_DURACION || $ahora - $actividad >= $politica['inactividad'];
}

function iniciar_sesion(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.use_trans_sid', '0');
    // La expiración de negocio se controla con marcas propias, no con el recolector de PHP.
    ini_set('session.gc_maxlifetime', (string)SESION_DURACION);
    session_set_cookie_params(parametros_cookie_sesion(BASE_URL, $_SERVER));
    if (!session_start()) {
        http_response_code(503);
        jsonResponse(false, null, 'No se pudo iniciar la sesión. Intenta nuevamente.');
    }
}

function regenerar_sesion_autenticada(string $rol): bool {
    $opciones = parametros_cookie_sesion(BASE_URL, $_SERVER, $rol);
    if ($opciones['lifetime'] > 0) {
        // PHP requiere aplicar la política antes de abrir la sesión que emitirá la nueva cookie.
        if (!session_write_close() || !session_set_cookie_params($opciones) || !session_start()) return false;
    }
    return session_regenerate_id(true);
}

// Invocar después de validar el turno de cocina contra la base de datos.
function renovar_cookie_cocina(int $ahora): void {
    $ultima_emision = (int)($_SESSION['_cookie_cocina_emitida'] ?? $_SESSION['_inicio_sesion']);
    if ($ahora - $ultima_emision < SESION_POLITICAS['cocina']['renovacion']) return;

    $opciones = parametros_cookie_sesion(BASE_URL, $_SERVER, 'cocina');
    $opciones['expires'] = $ahora + $opciones['lifetime'];
    unset($opciones['lifetime']);
    if (headers_sent() || !setcookie(session_name(), session_id(), $opciones)) {
        error_log('No se pudo renovar la cookie de sesión de cocina.');
        return;
    }
    $_SESSION['_cookie_cocina_emitida'] = $ahora;
}

function destruir_sesion(): void {
    $_SESSION = [];
    if (session_status() !== PHP_SESSION_ACTIVE) return;

    if (ini_get('session.use_cookies')) {
        $opciones = session_get_cookie_params();
        unset($opciones['lifetime']);
        $opciones['expires'] = time() - 3600;
        setcookie(session_name(), '', $opciones);
        // El código anterior emitía la cookie con ruta raíz.
        if ($opciones['path'] !== '/') {
            $opciones['path'] = '/';
            setcookie(session_name(), '', $opciones);
        }
        unset($_COOKIE[session_name()]);
    }
    session_destroy();
    session_id('');
}

function contexto_restaurante_valido(array $sesion, mixed $restaurante_id, mixed $contexto): bool {
    $activo_id = (int)($sesion['restaurante_id'] ?? 0);
    $activo_token = $sesion['_contexto_restaurante'] ?? '';
    return $activo_id > 0 && (is_int($restaurante_id) || is_string($restaurante_id))
        && (string)$restaurante_id === (string)$activo_id
        && is_string($contexto) && is_string($activo_token) && $activo_token !== ''
        && hash_equals($activo_token, $contexto);
}
