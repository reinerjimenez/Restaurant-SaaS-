<?php
/**
 * api/get_pedidos_activos.php — Pedidos activos con items y opciones
 * Usado por: cocina (polling) y atención
 * MESORA | Sistema SaaS para restaurantes
 */
require_once '../config/db.php';
requireRole(['cocina', 'atencion', 'admin', 'encargado', 'superadmin']);

$restauranteId = $_SESSION['restaurante_id'];
$db = getDB();

// Pedidos activos con items — Solo si tienen al menos un ítem no entregado
// (evita mostrar pedidos vacíos en cocina antes de que atención los envíe)
$stPedidos = $db->prepare("
    SELECT pe.id, pe.tipo, pe.total, pe.created_at,
           m.numero AS mesa_numero,
           TIMESTAMPDIFF(SECOND, pe.created_at, NOW()) AS segundos_transcurridos,
           (
               SELECT COALESCE(MAX(pi.created_at), pe.created_at)
               FROM pedido_items pi
               WHERE pi.pedido_id = pe.id
           ) AS ultima_actividad
    FROM pedidos pe
    LEFT JOIN mesas m ON m.id = pe.mesa_id
    WHERE pe.restaurante_id = ? AND pe.estado = 'activo'
      AND EXISTS (
          SELECT 1 FROM pedido_items pi
          WHERE pi.pedido_id = pe.id
            AND pi.estado != 'entregado'
      )
    ORDER BY ultima_actividad ASC
");
$stPedidos->execute([$restauranteId]);
$pedidos = $stPedidos->fetchAll();

if ($pedidos) {
    $pedidoIds = array_column($pedidos, 'id');
    $placeholders = implode(',', array_fill(0, count($pedidoIds), '?'));
    
    $stItems = $db->prepare("
        SELECT pi.pedido_id, pi.id, pi.cantidad, pi.precio_unitario, pi.subtotal, pi.notas, pi.estado,
               COALESCE(pr.nombre, pi.nombre_producto, 'Plato') AS nombre,
               GROUP_CONCAT(ov.valor SEPARATOR ' · ') AS opciones
        FROM pedido_items pi
        LEFT JOIN productos pr ON pr.id = pi.producto_id
        LEFT JOIN pedido_item_opciones pio ON pio.item_id = pi.id
        LEFT JOIN opciones_valor ov ON ov.id = pio.valor_id
        WHERE pi.pedido_id IN ($placeholders) AND pi.estado != 'entregado'
        GROUP BY pi.id
        ORDER BY pi.pedido_id ASC, pi.created_at ASC
    ");
    $stItems->execute($pedidoIds);
    $todosItems = $stItems->fetchAll();

    $mapaItems = [];
    foreach ($todosItems as $item) {
        $pId = $item['pedido_id'];
        unset($item['pedido_id']); 
        $mapaItems[$pId][] = $item;
    }

    foreach ($pedidos as &$pedido) {
        $pedido['items'] = $mapaItems[$pedido['id']] ?? [];
    }
}

// Solo el panel que lo solicita recibe el estado de caja. El formato original sigue siendo una lista.
if (($_GET['incluir_turno'] ?? '') === '1') {
    if ($_SESSION['rol'] === 'cocina') {
        // requireRole ya consultó el turno del restaurante en esta petición.
        $turno_abierto = isset($_SESSION['_turno_cocina']);
    } else {
        $turno_abierto = null;
        try {
            $st_turno = $db->prepare('SELECT 1 FROM turnos WHERE restaurante_id = ? AND fin IS NULL LIMIT 1');
            $st_turno->execute([$restauranteId]);
            $turno_abierto = $st_turno->fetchColumn() !== false;
        } catch (PDOException $error) {
            // El panel puede seguir mostrando pedidos con el intervalo rápido.
            error_log('No se pudo consultar el turno para el panel de cocina.');
        }
    }
    jsonResponse(true, ['pedidos' => $pedidos, 'turno_abierto' => $turno_abierto], 'OK');
}

jsonResponse(true, $pedidos, 'OK');
