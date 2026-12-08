<div align="center">
  <img src="docs/mesora_portada.webp" alt="MESORA · Nueva edición" width="960">
  <h1>MESORA · Sistema de gestión para restaurantes</h1>
  <p>Gestiona las mesas de tu restaurante, toma pedidos, coordina con cocina y cobra desde el mismo sistema. Tu equipo de atención, cocina y caja trabaja en un solo lugar.</p>
  <p><code>PHP 8.2+</code> · <code>MariaDB / InnoDB</code> · <code>Apache</code></p>
  <p>
    <a href="#operación-diaria">Operación diaria</a> ·
    <a href="#arquitectura">Arquitectura</a> ·
    <a href="#instalación-local-con-xampp">Instalación local</a> ·
    <a href="#operación-y-verificación">Verificación y puesta en línea</a>
  </p>
</div>

---

## Visión general

Una misma instalación de MESORA puede atender a varios restaurantes. Cada equipo accede a los datos de su restaurante según su rol.

> [!NOTE]
> **Nueva edición.** Incorpora [emisión electrónica por restaurante con NubeFacT](docs/operaciones/nubefact.md) e [impresión térmica de tickets internos desde Android con RawBT](#tickets-y-emisión-electrónica).

---

## Operación diaria

![Flujo de servicio de MESORA: mesas, pedidos, cocina y caja.](docs/readme/flujo_operativo.webp)

**Antes del primer turno.** El superadministrador crea el restaurante. El administrador configura los datos, usuarios, mesas, categorías, productos y opciones de la carta.

| Etapa | Qué hace el equipo |
| --- | --- |
| **Mesas** | Abre un turno de caja y selecciona una mesa o inicia un pedido para llevar. |
| **Pedidos** | Toma el pedido desde la carta y envía la comanda a cocina. |
| **Cocina** | Consulta las comandas, marca los platos listos y actualiza su disponibilidad cuando corresponde. |
| **Caja** | Registra el cobro con uno o varios métodos, reimprime el ticket desde el historial y emite la boleta o factura si el restaurante tiene habilitado el flujo fiscal. Registra los gastos por método y revisa los movimientos, el desglose y los reportes antes del cierre. |

### Roles y permisos

| Rol | Acceso habitual |
| --- | --- |
| Superadministrador | Gestiona restaurantes y revisa la habilitación de emisión en producción. |
| Administrador | Gestiona su restaurante, usuarios, carta, mesas, caja, gastos, reportes y configuración fiscal. |
| Encargado | Usa el panel operativo del restaurante con los permisos de su rol. |
| Atención | Gestiona mesas, comandas, cobros, gastos del día y registro de ventas. |
| Cocina | Consulta comandas, marca ítems listos y actualiza la disponibilidad de platos. |

### Tickets y emisión electrónica

![Dos rutas desde caja: ticket interno por navegador o RawBT y emisión fiscal por NubeFacT o SUNAT directo.](docs/readme/rutas_comprobantes.webp)

#### Ticket interno

Registra el detalle de la venta para uso operativo y lleva la leyenda **DOCUMENTO INTERNO — SIN VALIDEZ TRIBUTARIA**. Puedes imprimir desde el navegador en caja o desde la reimpresión del historial. En Android, **Imprimir en RawBT** envía ESC/POS a la aplicación puente con un perfil para impresoras de **80 mm y 576 puntos**. Verifica la compatibilidad con tu equipo y su configuración.

#### Boleta o factura electrónica

Cada restaurante configura su RUC, credenciales y series por separado en pruebas y producción. La aceptación se comprueba en el estado fiscal. PDF, XML y CDR se consultan desde el detalle según el proveedor y la disponibilidad.

[Guía de NubeFacT](docs/operaciones/nubefact.md) · [Emisión directa a SUNAT](docs/operaciones/emision_electronica.md) · [Ajustes fiscales](docs/operaciones/ajustes_fiscales.md)

---

## Arquitectura

![El navegador se conecta a Apache y PHP. El servidor accede a MariaDB y gestiona la emisión fiscal. En Android, el navegador abre RawBT para imprimir el ticket interno.](docs/readme/arquitectura.webp)

- **Presentación.** Apache sirve las vistas HTML, CSS y JavaScript. Las vistas por rol y los endpoints JSON consultan la sesión y los permisos en el servidor.
- **Datos.** La aplicación monolítica en PHP puro usa consultas preparadas PDO con MariaDB e InnoDB. El servidor comprueba el alcance de `restaurante_id` en los accesos a datos de cada restaurante.
- **Integraciones.** PHP gestiona la emisión con NubeFacT o SUNAT directo. En Android, el navegador abre RawBT para enviar el ticket interno a la impresora.

### Estructura del proyecto

| Ruta | Responsabilidad |
| --- | --- |
| `index.php` y `auth/` | Acceso y autenticación. |
| `roles/` | Paneles de superadministración, administración, atención y cocina. |
| `api/` | Operaciones JSON del navegador con permisos del servidor. |
| `config/` e `includes/` | Configuración, sesión, conexión PDO y lógica compartida de pedidos, caja y emisión. |
| `assets/` | Estilos, scripts y elementos visuales. |
| `Database/`, `docs/` y `tests/` | Instalación y migraciones, guías de operación y pruebas. |

---

## Instalación local con XAMPP

| Componente | Requisito |
| --- | --- |
| Servidor web | Apache desde XAMPP |
| Base de datos | MariaDB con InnoDB y `utf8mb4` |
| PHP | 8.2 o superior compatible con [`composer.lock`](composer.lock) |
| Extensiones | PDO MySQL, mbstring y las requeridas por las dependencias, entre ellas DOM e iconv |

Verifica la versión de PHP que carga Apache y las extensiones requeridas por los módulos que vayas a habilitar.

1. **Arranca el entorno.** Coloca el proyecto en `C:\xampp\htdocs\MESORA` y arranca Apache y MariaDB desde XAMPP.
2. **Configura la conexión.** Copia [`.env.example`](.env.example) como `.env`. Completa `DB_HOST`, `DB_NAME`, `DB_USER` y `DB_PASS`. Conserva `.env` fuera del repositorio. En la ruta local estándar, MESORA detecta `/MESORA` cuando `BASE_URL` está vacío. Para otro dominio, revisa también `PUBLIC_URL`, que se usa en las vistas previas al compartir enlaces.
3. **Importa el esquema inicial.** En phpMyAdmin, selecciona una base MariaDB **nueva y vacía** que coincida con `DB_NAME` e importa [`008_mesora_instalacion_oficial.sql`](Database/008_mesora_instalacion_oficial.sql).
4. **Comprueba las dependencias.** Si la copia carece de `vendor/autoload.php`, ejecuta `composer install` para recuperarlas desde `composer.lock`.
5. **Entra al sistema.** Abre `http://localhost/MESORA/`. Usa el acceso inicial indicado en la [guía SQL](Database/README.md), cambia la contraseña tras entrar y crea el primer restaurante.

> [!IMPORTANT]
> Para una instalación existente, revisa primero el esquema y las [migraciones aplicables](Database/README.md). Verifica que el [respaldo se pueda restaurar](docs/operaciones/backup_restore.md) antes de migrar.

---

## Operación y verificación

| Tarea | Guía |
| --- | --- |
| Preparar el servidor y configurar secretos, credenciales y claves por entorno | [Paquete de publicación](docs/operaciones/paquete_produccion_mesora.md) |
| Ejecutar pruebas HTTP y de aislamiento | [Instalación de ensayo](tests/integration/README.md) |
| Revisar sesión, roles, CSRF, límites de acceso por cuenta e IP y separación de datos | [Checklist multitenant](docs/auditoria/06_checklist_go_no_go_multitenant.md) |

**Pruebas locales de cobro y formato del ticket.** Ejecuta desde la raíz del proyecto.

```powershell
php tests/ola_1_cobros.php
php tests/comprobante_termico.php
```

---

## Créditos

Proyecto privado desarrollado por [Reiner Jimenez · R.DEV](https://www.linkedin.com/in/reiner-jairo-jim%C3%A9nez-huaman-9234a9388/). Fotografía de la portada de [Noah Barblan](https://www.pexels.com/photo/chef-preparing-plated-meals-in-restaurant-kitchen-38127716/) bajo la [licencia de Pexels](https://www.pexels.com/license/). Imagen del acceso generada con OpenAI.

Tipografía de los títulos gráficos: [Oxanium, de Severin Meyer](https://github.com/sevmeyer/oxanium).
