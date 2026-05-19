# Integration Hub — Demo

**Backend de integraciones, APIs REST y automatizaciones** desarrollado en PHP.

Esta demo es una implementación funcional y ejecutable de los puntos descritos en
el proyecto: integración con un sistema de gestión (ERP) externo, importación y
exportación de **Clientes / Ventas / Stock / Presupuestos**, sincronización de
estados, webhooks y mensajería con **Botmaker**.

Incluye un **panel web** para presentar cada funcionalidad de forma visual.

---

## ▶️ Cómo ejecutarla

Requisito único: **PHP 8.1 o superior** (incluido en XAMPP, Laragon o
[windows.php.net](https://windows.php.net)). No requiere Composer ni instalar
una base de datos: la demo usa SQLite y se autoconfigura en el primer arranque.

```powershell
# Desde la carpeta del proyecto:
.\start.ps1
```

o, alternativamente, hacer doble clic en **`start.bat`**.

El script carga los datos de ejemplo, levanta el servidor y abre el navegador en
**http://localhost:8000**.

> Arranque manual equivalente:
> ```
> php database/seed.php
> php -S localhost:8000 -t public public/index.php
> ```

Para verificar la API por consola (con el servidor levantado):

```powershell
powershell -ExecutionPolicy Bypass -File tests\smoke-test.ps1
```

---

## 🧭 Qué muestra la demo

| Punto del proyecto | Dónde se ve en la demo |
|---|---|
| Integraciones con APIs de terceros | Pestaña **Integración ERP** — conector `ErpConnector` |
| Importar Clientes / Ventas / Stock / Presupuestos | Botones de importación → mapeo y deduplicación de datos |
| Enviar información hacia sistemas externos | Botones de exportación al ERP |
| Sincronización de presupuestos y estados | Pestaña **Presupuestos** — cambiar estado dispara la cadena automática |
| Endpoints REST | API completa bajo `/api` (ver tabla abajo) |
| Webhooks (entrada y salida) | Pestaña **Webhooks** — suscripciones firmadas con HMAC + receptor |
| Integración con Botmaker | Pestaña **Botmaker** — mensajes transaccionales y campañas |
| Debugging / análisis de integraciones | Pestaña **Logs** — traza auditable de cada operación |

### El caso estrella: aprobar un presupuesto

En la pestaña **Presupuestos**, al pasar un presupuesto a `aprobado` el sistema
ejecuta automáticamente, en cadena:

1. Registra el cambio en el historial de estados.
2. Genera la **venta** correspondiente.
3. **Descuenta el stock** de los productos del presupuesto.
4. Envía un **WhatsApp al cliente** vía Botmaker.
5. Despacha los **webhooks** `budget.approved` y `budget.status_changed`
   (con firma HMAC-SHA256) a los sistemas suscriptos.

La respuesta de la API devuelve la lista de acciones encadenadas.

---

## 🗂️ Arquitectura

```
config/         Configuración (base de datos, ERP, Botmaker, webhooks)
database/       Esquema SQLite + MySQL y carga de datos de ejemplo
public/         Front controller (index.php) + panel web (dashboard.html)
src/
  Core/         Router, PDO, modelo base, request/response
  Models/       Modelos de datos (clients, products, sales, budgets, ...)
  Services/     ErpConnector, BotmakerService, WebhookDispatcher, SyncService
  Controllers/  Controladores REST por recurso
  Support/      Log de integraciones
tests/          Prueba de humo de la API
```

Capa de datos basada en **PDO** → el mismo código funciona en SQLite (demo) y en
**MySQL / MariaDB** (producción).

---

## 🔌 Endpoints de la API REST

| Método | Ruta | Descripción |
|---|---|---|
| GET | `/api/health` | Estado del servicio |
| GET | `/api/stats` | Métricas agregadas |
| GET/POST | `/api/clients` | Listar / crear clientes |
| GET | `/api/clients/{id}` | Detalle de cliente |
| GET/POST | `/api/products` | Listar / crear productos |
| POST | `/api/products/{id}/stock` | Ajustar stock |
| GET/POST | `/api/sales` | Listar / registrar ventas |
| GET/POST | `/api/budgets` | Listar / crear presupuestos |
| GET | `/api/budgets/{id}` | Detalle + historial de estados |
| PATCH | `/api/budgets/{id}/status` | Cambiar estado (dispara la sincronización) |
| POST | `/api/integrations/erp/import/{entity}` | Importar desde el ERP |
| POST | `/api/integrations/erp/export/{entity}` | Exportar hacia el ERP |
| GET | `/api/integrations/logs` | Log de integraciones |
| GET/POST | `/api/webhooks/subscriptions` | Suscripciones de webhooks |
| GET | `/api/webhooks/deliveries` | Entregas de webhooks salientes |
| POST | `/api/webhooks/incoming` | Receptor de webhooks externos |
| GET/POST | `/api/messages` `/api/messages/send` | Mensajería Botmaker |
| POST | `/api/messages/campaign` | Envío de campañas |

`entity` admite: `clients`, `stock`, `sales`, `budgets`.

---

## ⚙️ De la demo a producción

La demo funciona en **modo simulación** para poder ejecutarse sin servicios
externos. El paso a producción no requiere reescribir lógica:

- **Base de datos**: ejecutar `database/schema.mysql.sql` y definir las variables
  de entorno `DB_DRIVER=mysql`, `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS`.
- **ERP**: en `config/config.php` poner `erp.simulate = false` y cargar la URL y
  la API key reales. El método `ErpConnector::request()` ya realiza la llamada
  HTTP con cURL.
- **Botmaker**: poner `botmaker.simulate = false` y cargar el `access_token`.
  `BotmakerService` ya implementa la llamada al endpoint real de Botmaker.
- **Webhooks**: poner `webhooks.simulate = false` para realizar las entregas
  HTTP reales (firmadas con HMAC-SHA256).

Toda la configuración admite **variables de entorno**, lista para distintos
ambientes (desarrollo / staging / producción).
