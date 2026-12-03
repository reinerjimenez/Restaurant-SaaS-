<div align="center">
  <img src="docs/mesora_portada.webp" alt="MESORA · Nueva edición" width="960">
  <h1>MESORA · Sistema de gestión para restaurantes</h1>
  <p>Gestiona las mesas de tu restaurante, toma pedidos, coordina con cocina y cobra desde el mismo sistema. Tu equipo de atención, cocina y caja trabaja en un solo lugar.</p>
  <p><code>PHP 8.2+</code> · <code>MariaDB / InnoDB</code> · <code>Apache</code></p>
  <p>
    <a href="#operación-diaria">Operación diaria</a> ·
    <a href="#arquitectura">Arquitectura</a> ·
    <a href="#instalación-local-con-xampp">Instalación local</a> ·
    <a href="#operación-y-verificación">Puesta en línea</a>
  </p>
</div>

---

## Visión general

Una misma instalación de MESORA puede atender a varios restaurantes. Cada equipo accede a los datos de su restaurante según su rol.

> **Nueva edición.** Incorpora [emisión electrónica por restaurante con NubeFacT](docs/operaciones/nubefact.md) e [impresión térmica de tickets internos desde Android con RawBT](#tickets-y-emisión-electrónica).

## Operación diaria

1. **Configurar el restaurante.** El superadministrador crea el restaurante. El administrador configura sus datos, usuarios, mesas, categorías, productos y opciones de la carta.
2. **Abrir caja y tomar pedidos.** Abre un turno, selecciona una mesa o inicia un pedido para llevar y envía la comanda a cocina.
3. **Preparar y entregar.** Cocina consulta las comandas, marca los platos listos y puede actualizar la disponibilidad de productos.
4. **Cobrar.** Atención registra un pago o combina varios métodos. Desde el historial puede consultar el cobro y volver a imprimir su ticket interno. La boleta o factura electrónica se emite desde el flujo fiscal si el restaurante lo tiene habilitado.
5. **Conciliar el turno.** Registra los gastos con su método de pago. Revisa los movimientos, el desglose por método y los reportes antes de cerrar caja.

### Roles y permisos

| Rol | Acceso habitual |
| --- | --- |
| Superadministrador | Gestiona restaurantes y revisa la habilitación de emisión en producción. |
| Administrador | Gestiona su restaurante, usuarios, carta, mesas, caja, gastos, reportes y configuración fiscal. |
| Encargado | Usa el panel operativo del restaurante con los permisos de su rol. |
| Atención | Gestiona mesas, comandas, cobros, gastos del día y registro de ventas. |
| Cocina | Consulta comandas, marca ítems listos y actualiza la disponibilidad de platos. |

### Tickets y emisión electrónica

- **Ticket interno.** Registra el detalle de la venta para uso operativo y lleva una leyenda de documento sin validez tributaria. La vista de caja y la reimpresión permiten imprimir desde el navegador. En Android, **Imprimir en RawBT** envía ESC/POS a la app puente con un perfil para impresoras de 80 mm y 576 puntos. Verifica la compatibilidad con tu Android, la impresora y su configuración.
- **Boleta o factura electrónica.** Cada restaurante configura su RUC, credenciales y series. Los ambientes de prueba y producción se configuran por separado. La aceptación se comprueba en el estado fiscal. PDF, XML y CDR se consultan desde el detalle según el proveedor y la disponibilidad. El sistema también conserva el flujo directo a SUNAT. [NubeFacT](docs/operaciones/nubefact.md) · [Emisión directa](docs/operaciones/emision_electronica.md) · [Ajustes fiscales](docs/operaciones/ajustes_fiscales.md)

## Arquitectura

Aplicación monolítica en PHP, sin framework, con HTML, CSS y JavaScript. Apache sirve las páginas. Las vistas por rol y los endpoints JSON usan la sesión y los permisos del servidor. PDO accede a MariaDB con InnoDB mediante consultas preparadas. El servidor comprueba el alcance de `restaurante_id` en los accesos a datos de cada restaurante.

```mermaid
flowchart LR
    B["Navegador"] --> P["Apache y PHP"]
    P --> V["Vistas por rol y endpoints JSON"]
    V --> R["Sesión, roles y contexto del restaurante"]
    R --> D[("PDO · MariaDB / InnoDB")]
    R --> F["Emisión electrónica"]
    F --> N["NubeFacT o SUNAT directo"]
    B -. "Ticket interno en Android" .-> T["RawBT · Impresora térmica"]
```

### Estructura del proyecto

| Ruta | Responsabilidad |
| --- | --- |
| `index.php` y `auth/` | Acceso y autenticación. |
| `roles/` | Paneles de superadministración, administración, atención y cocina. |
| `api/` | Operaciones JSON del navegador con permisos del servidor. |
| `config/` e `includes/` | Configuración, sesión, conexión PDO y lógica compartida de pedidos, caja y emisión. |
| `assets/` | Estilos, scripts y elementos visuales. |
| `Database/`, `docs/` y `tests/` | Instalación y migraciones, guías de operación y pruebas. |

## Instalación local con XAMPP

**Requisitos.** Apache, MariaDB con InnoDB y PHP 8.2 o superior compatible con `composer.lock`. La aplicación utiliza PDO MySQL, mbstring y las extensiones de Composer, entre ellas DOM e iconv. Verifica el PHP que carga Apache y las extensiones requeridas por los módulos que vayas a habilitar. Composer permite recuperar las dependencias a partir del archivo de bloqueo.

1. Coloca el proyecto en `C:\xampp\htdocs\MESORA` y arranca Apache y MariaDB desde XAMPP.
2. Copia [`.env.example`](.env.example) como `.env`. Completa `DB_HOST`, `DB_NAME`, `DB_USER` y `DB_PASS` con los datos del entorno. Usa `utf8mb4` y conserva `.env` fuera del repositorio. En la ruta local estándar, MESORA detecta `/MESORA` cuando `BASE_URL` está vacío. Para otro dominio, revisa también `PUBLIC_URL`, que se usa en las vistas previas al compartir enlaces.
3. En phpMyAdmin, selecciona una base MariaDB **nueva y vacía** que coincida con `DB_NAME` e importa [`008_mesora_instalacion_oficial.sql`](Database/008_mesora_instalacion_oficial.sql). Para una instalación existente, revisa primero el esquema y las [migraciones aplicables](Database/README.md).
4. Si la copia carece de `vendor/autoload.php`, provisiona las dependencias desde `composer.lock` con `composer install`.
5. Abre `http://localhost/MESORA/`. Usa el acceso inicial indicado en la [guía SQL](Database/README.md), cambia la contraseña tras entrar y crea el primer restaurante.

## Operación y verificación

- **Puesta en línea.** Revisa el [paquete de publicación](docs/operaciones/paquete_produccion_mesora.md) y sus comprobaciones de servidor. Configura secretos, credenciales y claves por entorno. Antes de migrar una base existente, prepara y verifica un [respaldo restaurable](docs/operaciones/backup_restore.md).
- **Pruebas.** Los scripts de PHP se ejecutan desde la raíz. Por ejemplo, `php tests/ola_1_cobros.php` verifica la lógica de cobro y `php tests/comprobante_termico.php` verifica el formato del ticket. Las pruebas HTTP y de aislamiento requieren una [instalación de ensayo](tests/integration/README.md).
- **Seguridad.** Las vistas protegidas comprueban sesión y rol. Las operaciones sensibles incorporan controles de autorización y CSRF. El acceso aplica límites por cuenta e IP. El alcance de las comprobaciones y sus resultados se documentan en el [checklist multitenant](docs/auditoria/06_checklist_go_no_go_multitenant.md).

---

## Créditos

Proyecto privado desarrollado por [Reiner Jimenez · R.DEV](https://www.linkedin.com/in/reiner-jairo-jim%C3%A9nez-huaman-9234a9388/). Fotografía de la portada y del acceso de [Noah Barblan](https://www.pexels.com/photo/chef-preparing-plated-meals-in-restaurant-kitchen-38127716/) bajo la [licencia de Pexels](https://www.pexels.com/license/).
