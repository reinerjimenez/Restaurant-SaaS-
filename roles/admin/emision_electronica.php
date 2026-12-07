<?php
require_once '../../config/db.php';
requireRole(['admin', 'encargado', 'superadmin']);

$puede_configurar = in_array($_SESSION['rol'], ['admin', 'superadmin'], true);
$es_post = $_SERVER['REQUEST_METHOD'] === 'POST';
$accion = $es_post ? ($_POST['accion'] ?? '') : '';
if ($accion === 'configurar' && !$puede_configurar) {
    http_response_code(403);
    if (es_peticion_ajax()) jsonResponse(false, null, 'Acceso denegado');
    exit('Acceso denegado');
}

require_once '../../includes/emision_fiscal.php';
$db = getDB();
$restaurante_id = (int)$_SESSION['restaurante_id'];
$disponible = emision_esquema_disponible($db);
$error = '';
$mensaje = '';
if ($es_post) {
    try {
        if (!$disponible) throw new DomainException('Falta ejecutar manualmente Database/011_emision_electronica.sql.');
        if ($accion === 'configurar') {
            emision_guardar_config($db, $restaurante_id, $_POST);
            $mensaje = 'Configuración de emisión guardada.';
        } elseif ($accion === 'solicitar') {
            $id = emision_solicitar($db, $restaurante_id, (int)$_SESSION['usuario_id'], $_POST);
            $mensaje = "Documento #$id preparado. No se volvió a cobrar la venta. Revisa su ambiente y estado en el historial.";
        } else throw new DomainException('Acción no válida.');
    } catch (DomainException $e) {
        $error = $e->getMessage();
    } catch (Throwable $e) {
        error_log('Falló la preparación de emisión fiscal.');
        $error = 'No se pudo guardar la preparación fiscal. Intenta nuevamente.';
    }
}
$cfg = [];
$documentos = [];
if ($disponible) {
    $st = $db->prepare('SELECT * FROM emision_config WHERE restaurante_id = ?');
    $st->execute([$restaurante_id]);
    $cfg = $st->fetch() ?: [];
    $st = $db->prepare('SELECT id,pedido_id,ambiente,tipo,serie,correlativo,estado,respuesta_mensaje,created_at
        FROM emision_documentos WHERE restaurante_id = ? ORDER BY id DESC LIMIT 50');
    $st->execute([$restaurante_id]);
    $documentos = $st->fetchAll();
}
$modos = [
    'desactivado' => 'Desactivado',
    'pruebas' => 'Pruebas sin validez tributaria',
    'produccion' => 'Producción (requiere autorización)',
];
function fiscal_html(mixed $valor): string { return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8'); }
$pageTitle = 'Emisión electrónica';
$activeMenu = 'facturacion';
require_once '../../includes/header.php';
?>
<div class="page-content">
    <h1>Emisión electrónica — preparación</h1>
    <?php if ($puede_configurar): ?>
    <p>Configura los documentos de este restaurante. Los ensayos no tienen validez tributaria; producción requiere habilitación individual en el servidor.</p>
    <p><a href="nubefact_config.php" class="btn btn-ghost" style="min-height:44px">Configurar NubeFacT</a></p>
    <p><a href="config_facturacion.php" class="btn btn-ghost" style="min-height:44px">Volver a datos del restaurante</a></p>
    <?php elseif ($cfg): ?>
    <div class="card mb-20">
        <p><strong>Modo configurado:</strong> <?= fiscal_html($modos[$cfg['modo']] ?? 'No disponible') ?></p>
        <p><strong>RUC configurado:</strong> <?= fiscal_html($cfg['ruc'] !== '' ? $cfg['ruc'] : 'No configurado') ?></p>
    </div>
    <?php else: ?>
        <div class="card mb-20" role="status">El administrador aún no configuró la emisión electrónica.</div>
    <?php endif; ?>
    <?php if (!$disponible && $puede_configurar): ?>
        <div class="card" role="alert">Creé el script Database/011_emision_electronica.sql. Ejecútalo manualmente en phpMyAdmin antes de probar este módulo.</div>
    <?php elseif ($disponible): ?>
    <?php if ($error): ?><div class="card" role="alert"><?= fiscal_html($error) ?></div><?php endif; ?>
    <?php if ($mensaje): ?><div class="card" role="status"><?= fiscal_html($mensaje) ?></div><?php endif; ?>
    <?php if ($puede_configurar): ?>
    <form method="post" class="card mb-20">
        <h2>Datos fiscales</h2>
        <input type="hidden" name="csrf_token" value="<?= fiscal_html(getCsrfToken()) ?>">
        <?= campos_contexto_restaurante() ?>
        <input type="hidden" name="accion" value="configurar">
        <label class="form-label" for="modo">Modo</label>
        <select id="modo" name="modo" class="form-control">
            <?php foreach ($modos as $valor => $etiqueta): ?>
            <option value="<?= $valor ?>" <?= ($cfg['modo'] ?? '') === $valor ? 'selected' : '' ?>><?= $etiqueta ?></option>
            <?php endforeach; ?>
        </select>
        <?php foreach (['ruc' => ['RUC',11], 'razon_social' => ['Razón social',200], 'direccion' => ['Dirección fiscal',300],
            'ubigeo' => ['Ubigeo',6], 'serie_boleta' => ['Serie de boleta (flujo directo)',4], 'serie_factura' => ['Serie de factura (flujo directo)',4],
            'tasa_igv' => ['Tasa IGV validada por contador (%)',5]] as $campo => [$etiqueta,$largo]): ?>
            <label class="form-label" for="<?= $campo ?>"><?= $etiqueta ?></label>
            <input class="form-control" id="<?= $campo ?>" name="<?= $campo ?>" maxlength="<?= $largo ?>" value="<?= fiscal_html($cfg[$campo] ?? ['serie_boleta'=>'B001','serie_factura'=>'F001'][$campo] ?? '') ?>" required>
        <?php endforeach; ?>
        <label class="form-label" for="regimen">Régimen de este restaurante</label>
        <select id="regimen" name="regimen" class="form-control" required>
            <option value="">Selecciona el régimen de este restaurante</option>
            <?php foreach (['RER','RMT','GENERAL'] as $regimen): ?><option <?= ($cfg['regimen'] ?? '') === $regimen ? 'selected' : '' ?>><?= $regimen ?></option><?php endforeach; ?>
        </select>
        <p>NubeFacT utiliza sus propias series y requiere una conexión habilitada para este RUC. El flujo directo a SUNAT requiere su configuración de servidor. No cargues Clave SOL ni certificados en este formulario.</p>
        <button class="btn btn-primary" style="min-height:44px" type="submit">Guardar datos fiscales</button>
    </form>
    <?php endif; ?>
    <form method="post" class="card mb-20">
        <h2>Preparar boleta o factura</h2>
        <p>Indica el ID de un pedido ya cobrado de este restaurante. No genera un segundo cobro. Revisa el comprobante en el historial para confirmar su estado.</p>
        <input type="hidden" name="csrf_token" value="<?= fiscal_html(getCsrfToken()) ?>">
        <?= campos_contexto_restaurante() ?>
        <input type="hidden" name="accion" value="solicitar">
        <label class="form-label" for="pedido_id">ID del pedido cobrado</label><input class="form-control" id="pedido_id" name="pedido_id" type="number" min="1" required>
        <label class="form-label" for="tipo">Tipo</label><select class="form-control" id="tipo" name="tipo"><option value="boleta">Boleta</option><option value="factura">Factura</option></select>
        <label class="form-label" for="tipo_documento">Documento del cliente</label><select class="form-control" id="tipo_documento" name="tipo_documento"><option value="dni">DNI</option><option value="ruc">RUC</option></select>
        <?php foreach (['numero_documento'=>['Número de documento',11], 'nombre'=>['Nombre o razón social del cliente',200], 'direccion'=>['Dirección del cliente (obligatoria para factura)',300]] as $campo=>[$etiqueta,$largo]): ?>
        <label class="form-label" for="cli_<?= $campo ?>"><?= $etiqueta ?></label><input class="form-control" id="cli_<?= $campo ?>" name="<?= $campo ?>" maxlength="<?= $largo ?>" <?= $campo !== 'direccion' ? 'required' : '' ?> <?= $campo === 'numero_documento' ? 'inputmode="numeric" autocomplete="off"' : '' ?>>
        <?php if ($campo === 'numero_documento'): ?><p id="cli_doc_status" role="status" aria-live="polite" style="min-height:1.4em;margin:4px 0 8px"></p><?php endif; ?>
        <?php endforeach; ?>
        <label class="form-label"><input type="checkbox" name="reemision" value="1"> Flujo directo: reemitir tras rechazo confirmado (nuevo número fiscal)</label>
        <button type="submit" class="btn btn-primary" style="min-height:44px">Preparar comprobante</button>
    </form>
    <div class="card"><h2>Últimos 50 documentos</h2><div style="overflow-x:auto"><table class="table"><thead><tr><th>ID</th><th>Pedido</th><th>Ambiente</th><th>Número</th><th>Estado</th><th>Resultado</th><th>Detalle y archivos</th></tr></thead><tbody>
    <?php foreach ($documentos as $d): ?><tr><td><?= (int)$d['id'] ?></td><td><?= (int)$d['pedido_id'] ?></td><td><?= fiscal_html($d['ambiente']) ?></td><td><?= fiscal_html($d['serie'] . '-' . $d['correlativo']) ?></td><td><?= fiscal_html($d['estado']) ?></td><td><?= fiscal_html($d['respuesta_mensaje']) ?></td><td>
        <a href="<?= fiscal_html(BASE_URL) ?>/roles/atencion/emision_view.php?id=<?= (int)$d['id'] ?>"
            class="btn btn-ghost" style="min-height:44px">Ver comprobante</a>
    </td></tr><?php endforeach; ?>
    <?php if (!$documentos): ?><tr><td colspan="7">Aún no hay documentos.</td></tr><?php endif; ?>
    </tbody></table></div></div>
    <?php endif; ?>
</div>
<script>
// ── Autoconsulta de DNI/RUC (misma API del servidor que usa Cobrar; el token nunca llega al navegador) ──
(function () {
    const selTipoDoc = document.getElementById('tipo_documento');
    const selTipoComp = document.getElementById('tipo');
    const inpNumero = document.getElementById('cli_numero_documento');
    const inpNombre = document.getElementById('cli_nombre');
    const inpDireccion = document.getElementById('cli_direccion');
    const estado = document.getElementById('cli_doc_status');
    if (!selTipoDoc || !inpNumero || !inpNombre || !inpDireccion || !estado) return;

    let temporizador = null;
    let consultaActual = 0;

    function mostrar(texto, color) {
        estado.textContent = texto;
        estado.style.color = color || '';
    }
    function largoEsperado() { return selTipoDoc.value === 'ruc' ? 11 : 8; }

    // Una factura exige RUC: se sincroniza el selector para evitar combinaciones inválidas.
    selTipoComp.addEventListener('change', () => {
        if (selTipoComp.value === 'factura' && selTipoDoc.value !== 'ruc') {
            selTipoDoc.value = 'ruc';
            alAlterarNumero();
        }
    });

    async function consultar() {
        const tipo = selTipoDoc.value === 'ruc' ? 'ruc' : 'dni';
        const numero = inpNumero.value.replace(/\D/g, '');
        if (numero.length !== largoEsperado()) return;
        const turno = ++consultaActual;
        mostrar('Consultando…');
        try {
            const res = await fetch(`${window.BASE_URL}/api/consultar_documento.php?tipo=${tipo}&numero=${numero}`, {
                headers: {'X-Requested-With': 'XMLHttpRequest'}
            });
            const json = await res.json();
            if (turno !== consultaActual) return; // llegó una respuesta vieja: se descarta
            if (json.success && json.data) {
                inpNombre.value = json.data.nombre || '';
                if (tipo === 'ruc') {
                    const partes = [json.data.direccion, json.data.distrito, json.data.provincia, json.data.departamento]
                        .map(v => String(v || '').trim()).filter(Boolean);
                    inpDireccion.value = partes.join(' - ').slice(0, 300);
                    mostrar(inpDireccion.value
                        ? 'Datos encontrados. Verifícalos antes de continuar.'
                        : 'Se encontró el nombre, pero no la dirección. Complétala antes de continuar.',
                        inpDireccion.value ? 'var(--success)' : 'var(--warning)');
                } else {
                    mostrar('Datos encontrados. Verifícalos antes de continuar.', 'var(--success)');
                }
            } else {
                mostrar((json.message || 'No encontrado.') + ' Ingresa los datos manualmente.', 'var(--warning)');
            }
        } catch (e) {
            if (turno !== consultaActual) return;
            mostrar('Sin conexión con la consulta. Ingresa los datos manualmente.', 'var(--danger)');
        }
    }

    function alAlterarNumero() {
        clearTimeout(temporizador);
        consultaActual++; // invalida cualquier consulta en curso
        const solo = inpNumero.value.replace(/\D/g, '');
        if (solo !== inpNumero.value) inpNumero.value = solo;
        mostrar('');
        if (solo.length === largoEsperado()) temporizador = setTimeout(consultar, 300);
    }

    inpNumero.addEventListener('input', alAlterarNumero);
    selTipoDoc.addEventListener('change', () => { inpNumero.maxLength = largoEsperado(); alAlterarNumero(); });
    inpNumero.maxLength = largoEsperado();
})();

document.querySelectorAll('form:not([action])').forEach(form => form.addEventListener('submit', () => {
    form.querySelectorAll('button[type="submit"]').forEach(button => { button.disabled = true; button.textContent = 'Guardando…'; });
}));
</script>
<?php require_once '../../includes/footer.php'; ?>
