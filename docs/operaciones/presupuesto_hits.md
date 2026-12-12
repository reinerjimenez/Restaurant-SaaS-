# Presupuesto de hits del hosting gratuito

El panel de la cuenta muestra un límite de 50.000 hits diarios. El cálculo cuenta peticiones al hosting, incluidas las consultas en segundo plano y las revalidaciones HTTP 304. Las tasas de la tabla son estimaciones para intervalos regulares y excluyen cargas de página y acciones manuales.

| Pantalla | Antes, hits/h | Después, hits/h |
| --- | ---: | ---: |
| Cocina con pedidos, actividad en los últimos 5 min o turno sin confirmar | 720 | 720 (cada 5 s) |
| Cocina vacía tras 5 min de calma con turno abierto | 720 | 360 (cada 10 s) |
| Cocina vacía sin turno abierto | 720 | 720 (cada 5 s) |
| Mapa de atención visible | 144 | 144 |
| Mapa de atención oculto | Hasta 144 | 0 consultas nuevas |

Al volver al mapa hay una actualización inmediata. Si queda una consulta en curso, la actualización espera a que termine. Cocina sigue consultando en segundo plano. El intervalo sin turno sigue en 5 segundos porque se pueden añadir platos a una comanda activa aunque la caja esté cerrada.

El primer pedido detectado en reposo puede tardar hasta 10 segundos en iniciar su consulta. En modo activo, el máximo nominal es de 5 segundos. A ambos tiempos se suman la red, el procesamiento y el retraso que imponga el navegador. La interacción recupera el intervalo de 5 segundos. Volver a la pestaña, reconectar o marcar un ítem pide una actualización inmediata, que se encola si hay una consulta pendiente.

## Capacidad y verificación

- Estimar por restaurante `720 × horas-pantalla de cocina a 5 s + 360 × horas-pantalla de cocina a 10 s + 144 × horas-pantalla visibles de atención`. Sumar las peticiones de navegación, archivos con caché fría, acciones y reanudaciones. Dos dispositivos abiertos durante la misma hora representan dos horas-pantalla.
- Dividir el presupuesto disponible, después del tráfico general y el margen elegido para picos, entre los hits por restaurante de una jornada ocupada. Redondear hacia abajo y contrastar con el contador de la cuenta antes de sumar locales.
- Ejemplo con una pantalla por rol, 10 horas de cocina y 10 horas visibles de atención. Con 5 horas en reposo se estiman 6.840 hits de sondeo por local. Una jornada completa a 5 segundos suma 8.640. Si se reservan 10.000 hits para otras peticiones y picos, quedan 40.000 para sondeos, equivalentes a 5 locales con ese reposo o 4 con actividad continua.
- Comparar jornadas equivalentes en el panel y revisar en DevTools, con la caché habilitada, que una segunda navegación reutiliza los CSS, JS, imágenes y el timbre. Verificar el recurso y sus cabeceras en el dominio operativo. Una redirección del hosting o una respuesta 304 no acredita un acceso servido desde la caché local.
- Medir el timbre en la tablet habitual con otra sesión enviando la comanda justo después de un sondeo. Repetir con cocina activa, en reposo con turno abierto y con una comanda activa sin turno, en una base de ensayo autorizada.
- Los cambios a CSS, JS y timbre se publican con una URL nueva al cambiar la fecha de modificación. Si se reemplaza manualmente una imagen estática, cambiar también su nombre o versión. La carga de logos de facturación ya genera un nombre nuevo.

## Verificar y restaurar `.htaccess`

- Después de subir la corrección, revisar con `curl -I` el login, un CSS o JS con `?v=` numérico y el mismo recurso sin versión. Esperar `200` para el login y los recursos, `public, max-age=31536000, immutable` para CSS y JS versionados y un máximo de `2592000` segundos para los demás archivos estáticos. Si el hosting no carga `mod_rewrite`, también se aplicarán 30 días al recurso versionado siempre que `mod_headers` esté activo. Confirmar que el login y `api/get_pedidos_activos.php` no tengan caché pública.
- Si el sitio devuelve `500` tras el cambio, restaurar primero el `.htaccess` de `61fd8bd`. Desde el repositorio, ejecutar `git archive --format=zip --output=mesora-htaccess-61fd8bd.zip 61fd8bd .htaccess`, extraer el archivo y reemplazar únicamente `.htaccess` en el directorio público. Habilitar la visualización de archivos ocultos si el gestor FTP no muestra el archivo. Confirmar después que el login vuelve a responder.
