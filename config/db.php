<?php
// ============================================
// Conexión a la Base de Datos — PDO
// MESORA | Sistema SaaS para restaurantes
// ============================================

/**
 * Función nativa para cargar variables de entorno desde un archivo .env
 * Compatible con hostings compartidos (no requiere Composer).
 */
function loadEnv($path) {
    if (!file_exists($path)) return;
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        if (strpos($line, '=') !== false) {
            list($name, $value) = explode('=', $line, 2);
            $name = trim($name);
            $value = trim($value);
            // Quitar comillas si las tiene
            $value = trim($value, '"\'');
            if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)
                && getenv($name) === false) {
                putenv(sprintf('%s=%s', $name, $value));
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}

/** Lee configuración de $_ENV, $_SERVER o el entorno del proceso. */
function envValue(string $name, ?string $default = null): ?string {
    if (array_key_exists($name, $_ENV)) return (string)$_ENV[$name];
    if (array_key_exists($name, $_SERVER)) return (string)$_SERVER[$name];
    $value = getenv($name);
    return $value === false ? $default : $value;
}

// Cargar variables de entorno
loadEnv(__DIR__ . '/../.env');

// Detectar automáticamente la URL base (configurable vía .env, o auto-detectar localhost vs producción)
if (!empty(envValue('BASE_URL'))) {
    define('BASE_URL', rtrim(envValue('BASE_URL'), '/'));
} else {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if (strpos($host, 'localhost') !== false || strpos($host, '127.0.0.1') !== false) {
        define('BASE_URL', '/MESORA');
    } else {
        define('BASE_URL', '');
    }
}

define('DB_HOST', envValue('DB_HOST', 'localhost'));
define('DB_NAME', envValue('DB_NAME', 'mesora'));
define('DB_USER', envValue('DB_USER', 'root'));
define('DB_PASS', envValue('DB_PASS', ''));
define('DB_CHARSET', envValue('DB_CHARSET', 'utf8mb4'));
define('PUBLIC_URL', rtrim((string)envValue('PUBLIC_URL', 'https://mesora.iceiy.com'), '/'));

// ── Facturación — API de consulta DNI/RUC ─────────────────────
// Obtén tu token en: https://api.apis.net.pe
define('APIS_NET_TOKEN', envValue('APIS_NET_TOKEN', ''));

date_default_timezone_set('America/Lima');
require_once __DIR__ . '/session.php';

/**
 * Retorna una instancia singleton de PDO.
 */
function getDB(bool $tolerar_fallo = false): ?PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $opciones = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET time_zone = '-05:00'",
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $opciones);
        } catch (PDOException $e) {
            error_log('Falló la conexión a la base de datos.');
            if ($tolerar_fallo) return null;
            http_response_code(503);
            jsonResponse(false, null, 'Error de conexión a la base de datos.');
        }
    }

    return $pdo;
}

/**
 * Respuesta estándar JSON para endpoints AJAX.
 */
function jsonResponse(bool $success, $data = null, string $message = ''): void {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'success' => $success,
        'data'    => $data,
        'message' => $message,
    ]);
    exit;
}

/**
 * Los eventos críticos se escriben en la misma transacción que el movimiento.
 */
function registrarAuditoria(PDO $db, string $accion, string $detalle = '', bool $obligatoria = false): void {
    if (empty($_SESSION['usuario_id']) || empty($_SESSION['restaurante_id'])) {
        if ($obligatoria) throw new LogicException('Falta el actor o restaurante para la auditoría.');
        return;
    }
    if ($obligatoria && !$db->inTransaction()) {
        throw new LogicException('La auditoría obligatoria requiere una transacción.');
    }

    try {
        $stmt = $db->prepare(
            "INSERT INTO auditoria (restaurante_id, usuario_id, usuario_nombre, accion, detalle, ip)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $_SESSION['restaurante_id'],
            $_SESSION['usuario_id'],
            $_SESSION['nombre'] ?? 'Desconocido',
            $accion,
            $detalle !== '' ? $detalle : null,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable $e) {
        if ($obligatoria) throw $e;
        error_log('No se pudo registrar un evento de auditoría.');
    }
}

function es_peticion_api(): bool {
    return preg_match('~/api/[^/]+\.php$~D', $_SERVER['SCRIPT_NAME'] ?? '') === 1;
}

function es_peticion_ajax(): bool {
    return es_peticion_api() || !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
        || isset($_SERVER['HTTP_X_CSRF_TOKEN'])
        || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
}

function campos_contexto_restaurante(): string {
    if (($_SESSION['rol'] ?? '') !== 'superadmin' || empty($_SESSION['_contexto_restaurante'])) return '';
    $id = (int)($_SESSION['restaurante_id'] ?? 0);
    $token = htmlspecialchars($_SESSION['_contexto_restaurante'], ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="restaurante_esperado" value="' . $id . '">'
        . '<input type="hidden" name="contexto_restaurante" value="' . $token . '">';
}

function terminar_sesion_con_aviso(string $motivo): never {
    destruir_sesion();
    if (es_peticion_ajax()) {
        http_response_code(401);
        jsonResponse(false, null, $motivo);
    }
    header('Location: ' . BASE_URL . '/index.php?sesion=vencida', true, 303);
    exit;
}

/**
 * Conserva la revocación de la Ola 0 y comprueba el contexto antes de operar.
 */
function requireRole(array $roles_permitidos): void {
    $es_ajax = es_peticion_ajax();
    if (!isset($_SESSION['usuario_id']) || sesion_expirada($_SESSION, time())) {
        terminar_sesion_con_aviso(SESION_MENSAJE_VENCIDA);
    }
    $rol = $_SESSION['rol'] ?? '';
    if (!in_array($rol, $roles_permitidos, true)) {
        if ($es_ajax) {
            http_response_code(403);
            jsonResponse(false, null, 'No autorizado');
        }
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }

    $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $ahora = time();
    // Revalidar cada petición protegida para que una revocación afecte al siguiente GET.
    try {
        $st = getDB()->prepare("SELECT u.activo AS usuario_activo, u.rol, u.session_version,
                                         u.restaurante_id, r.activo AS restaurante_activo
                                  FROM usuarios u LEFT JOIN restaurantes r ON r.id = u.restaurante_id
                                  WHERE u.id = ?");
        $st->execute([$_SESSION['usuario_id']]);
        $fila = $st->fetch();

        if (!$fila || !$fila['usuario_activo'] || $fila['rol'] !== $rol
            || (int)$fila['session_version'] !== (int)($_SESSION['session_version'] ?? 0)
            || ($rol !== 'superadmin' && (!$fila['restaurante_activo']
                || (int)$fila['restaurante_id'] !== (int)($_SESSION['restaurante_id'] ?? 0)))) {
            terminar_sesion_con_aviso('La sesión ya no es válida. Vuelve a iniciar sesión.');
        }
    } catch (Throwable $e) {
        error_log('No se pudo revalidar la sesión.');
        http_response_code(503);
        if ($es_ajax) jsonResponse(false, null, 'No se pudo verificar la sesión. Intenta nuevamente.');
        exit('No se pudo verificar la sesión. Intenta nuevamente.');
    }

    if ($rol === 'superadmin' && $roles_permitidos !== ['superadmin']) {
        $rechazar_contexto = static function (string $motivo, bool $redirigir = false) use ($es_ajax): never {
            if ($es_ajax) {
                http_response_code(409);
                jsonResponse(false, null, $motivo);
            }
            if ($redirigir) {
                header('Location: ' . BASE_URL . '/roles/superadmin/dashboard.php');
                exit;
            }
            http_response_code(409);
            exit($motivo);
        };

        $restaurante_id = (int)($_SESSION['restaurante_id'] ?? 0);
        if (!$restaurante_id || empty($_SESSION['_contexto_restaurante'])) {
            $rechazar_contexto('Selecciona un restaurante para continuar.', $metodo === 'GET');
        }
        if ($metodo === 'POST' || $es_ajax) {
            $esperado = $_SERVER['HTTP_X_RESTAURANTE_ESPERADO'] ?? $_POST['restaurante_esperado'] ?? null;
            $token = $_SERVER['HTTP_X_CONTEXTO_RESTAURANTE'] ?? $_POST['contexto_restaurante'] ?? null;
            if (!contexto_restaurante_valido($_SESSION, $esperado, $token)) {
                $rechazar_contexto('El restaurante de esta pestaña cambió. Recarga la página antes de continuar.');
            }
        }

        try {
            $st = getDB()->prepare("SELECT nombre FROM restaurantes WHERE id = ? AND activo = 1");
            $st->execute([$restaurante_id]);
            $nombre = $st->fetchColumn();
            if ($nombre === false) {
                unset($_SESSION['restaurante_id'], $_SESSION['_contexto_restaurante'], $_SESSION['_nombre_contexto_restaurante']);
                $rechazar_contexto('El restaurante seleccionado ya no está disponible.', $metodo === 'GET');
            }
            $_SESSION['_nombre_contexto_restaurante'] = $nombre;
        } catch (Throwable $e) {
            error_log('No se pudo verificar el restaurante seleccionado.');
            http_response_code(503);
            if ($es_ajax) jsonResponse(false, null, 'No se pudo verificar el restaurante. Intenta nuevamente.');
            exit('No se pudo verificar el restaurante. Intenta nuevamente.');
        }
    }

    // La sesión de cocina queda vinculada al turno que atiende. Al cerrar caja,
    // también cuando se reabre inmediatamente, el siguiente sondeo obliga a ingresar otra vez.
    if ($rol === 'cocina' && in_array('cocina', $roles_permitidos, true)) {
        try {
            $stTurno = getDB()->prepare('SELECT id FROM turnos WHERE restaurante_id = ? AND fin IS NULL LIMIT 1');
            $stTurno->execute([(int)$_SESSION['restaurante_id']]);
            $turnoActual = $stTurno->fetchColumn();
            if ($turnoActual !== false) {
                $turnoActual = (int)$turnoActual;
                if (isset($_SESSION['_turno_cocina']) && (int)$_SESSION['_turno_cocina'] !== $turnoActual) {
                    terminar_sesion_con_aviso('El turno de caja terminó. Inicia sesión para continuar en cocina.');
                }
                $_SESSION['_turno_cocina'] = $turnoActual;
                renovar_cookie_cocina($ahora);
            } elseif (isset($_SESSION['_turno_cocina'])) {
                terminar_sesion_con_aviso('El turno de caja terminó. Inicia sesión cuando se abra el siguiente turno.');
            }
        } catch (Throwable $e) {
            error_log('No se pudo verificar el turno de cocina.');
            http_response_code(503);
            if ($es_ajax) jsonResponse(false, null, 'No se pudo verificar el turno. Intenta nuevamente.');
            exit('No se pudo verificar el turno. Intenta nuevamente.');
        }
    }

    $_SESSION['_actividad_sesion'] = $ahora;
}

function getCsrfToken(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCsrfToken($token): bool {
    return is_string($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function verifyCsrfProtection(): void {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') return;

    $GLOBALS['_RAW_INPUT'] ??= file_get_contents('php://input');
    $json_payload = json_decode($GLOBALS['_RAW_INPUT'], true);
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? ($json_payload['csrf_token'] ?? '');
    if (!validateCsrfToken($token)) {
        http_response_code(403);
        if (es_peticion_ajax()) jsonResponse(false, null, 'La sesión del formulario expiró. Recarga la página.');
        exit('La sesión del formulario expiró. Recarga la página.');
    }
}

iniciar_sesion();
if (sesion_expirada($_SESSION, time()) || (es_peticion_api() && !isset($_SESSION['usuario_id']))) {
    terminar_sesion_con_aviso(SESION_MENSAJE_VENCIDA);
}
getCsrfToken();
verifyCsrfProtection();
