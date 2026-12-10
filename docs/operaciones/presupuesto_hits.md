# Presupuesto de hits del hosting gratuito

El panel de la cuenta muestra un límite de 50.000 hits diarios. El cálculo cuenta peticiones al hosting, incluidas las consultas en segundo plano y las revalidaciones HTTP 304. Las tasas de la tabla son estimaciones para intervalos regulares y excluyen cargas de página y acciones manuales.

| Pantalla | Antes, hits/h | Después, hits/h |
| --- | ---: | ---: |
| Cocina con el panel abierto | 720 | 720 |
| Mapa de atención visible | 144 | 144 |
| Mapa de atención oculto | Hasta 144 | 0 consultas nuevas |

Al volver al mapa hay una actualización inmediata. Si queda una consulta en curso, la actualización espera a que termine. El navegador puede limitar los temporizadores en segundo plano. Comprobar el timbre en la tablet habitual durante el ensayo.

## Capacidad y verificación

- Estimar por restaurante `720 × horas-pantalla de cocina + 144 × horas-pantalla visibles de atención`. Sumar las peticiones de navegación, archivos con caché fría, acciones y reanudaciones. Dos dispositivos abiertos durante la misma hora representan dos horas-pantalla.
- Dividir el presupuesto disponible, después del tráfico general y el margen elegido para picos, entre los hits por restaurante de una jornada ocupada. Redondear hacia abajo y contrastar con el contador de la cuenta antes de sumar locales.
- Comparar jornadas equivalentes en el panel y revisar en DevTools, con la caché habilitada, que una segunda navegación reutiliza los CSS, JS, imágenes y el timbre. Verificar el recurso y sus cabeceras en el dominio operativo. Una redirección del hosting o una respuesta 304 no acredita un acceso servido desde la caché local.
- Los cambios a CSS, JS y timbre se publican con una URL nueva al cambiar la fecha de modificación. Si se reemplaza manualmente una imagen estática, cambiar también su nombre o versión. La carga de logos de facturación ya genera un nombre nuevo.
