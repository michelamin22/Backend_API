-- Esquema de la demo (SQLite). Se crea automáticamente en el primer arranque.
-- El esquema equivalente para MySQL / MariaDB está en schema.mysql.sql.

CREATE TABLE clients (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    external_id TEXT,                                  -- id en el sistema externo
    name        TEXT NOT NULL,
    email       TEXT,
    phone       TEXT,
    document    TEXT,                                  -- CUIT / DNI / RUT
    address     TEXT,
    source      TEXT DEFAULT 'local',                  -- local | erp | webhook
    created_at  TEXT DEFAULT (datetime('now')),
    updated_at  TEXT DEFAULT (datetime('now'))
);

CREATE TABLE products (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    external_id TEXT,
    sku         TEXT UNIQUE NOT NULL,
    name        TEXT NOT NULL,
    price       REAL DEFAULT 0,
    stock_qty   INTEGER DEFAULT 0,
    warehouse   TEXT DEFAULT 'CENTRAL',
    source      TEXT DEFAULT 'local',
    updated_at  TEXT DEFAULT (datetime('now'))
);

CREATE TABLE sales (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    external_id TEXT,
    client_id   INTEGER REFERENCES clients(id),
    budget_id   INTEGER REFERENCES budgets(id),        -- venta originada en un presupuesto
    total       REAL DEFAULT 0,
    status      TEXT DEFAULT 'confirmada',
    channel     TEXT DEFAULT 'local',
    items_json  TEXT,                                  -- líneas de la venta en JSON
    source      TEXT DEFAULT 'local',
    sold_at     TEXT DEFAULT (datetime('now')),
    created_at  TEXT DEFAULT (datetime('now'))
);

CREATE TABLE budgets (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    external_id TEXT,
    code        TEXT UNIQUE NOT NULL,
    client_id   INTEGER REFERENCES clients(id),
    total       REAL DEFAULT 0,
    status      TEXT DEFAULT 'borrador',               -- borrador|enviado|aprobado|rechazado|vencido
    valid_until TEXT,
    notes       TEXT,
    items_json  TEXT,
    source      TEXT DEFAULT 'local',
    created_at  TEXT DEFAULT (datetime('now')),
    updated_at  TEXT DEFAULT (datetime('now'))
);

CREATE TABLE budget_status_history (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    budget_id   INTEGER REFERENCES budgets(id),
    from_status TEXT,
    to_status   TEXT,
    note        TEXT,
    changed_at  TEXT DEFAULT (datetime('now'))
);

CREATE TABLE webhook_subscriptions (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    event       TEXT NOT NULL,                         -- ej. budget.approved  (* = todos)
    target_url  TEXT NOT NULL,
    description TEXT,
    active      INTEGER DEFAULT 1,
    created_at  TEXT DEFAULT (datetime('now'))
);

CREATE TABLE webhook_deliveries (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    subscription_id INTEGER REFERENCES webhook_subscriptions(id),
    event           TEXT,
    target_url      TEXT,
    payload         TEXT,
    signature       TEXT,                              -- HMAC-SHA256 del payload
    response_code   INTEGER,
    response_body   TEXT,
    status          TEXT,                              -- success | failed
    attempts        INTEGER DEFAULT 1,
    created_at      TEXT DEFAULT (datetime('now'))
);

CREATE TABLE integration_logs (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    direction   TEXT,                                  -- inbound | outbound | internal
    system      TEXT,                                  -- ERP | Botmaker | Webhook | API
    entity      TEXT,                                  -- clients | sales | stock | budgets ...
    action      TEXT,
    status      TEXT,                                  -- success | error | info
    message     TEXT,
    payload     TEXT,
    created_at  TEXT DEFAULT (datetime('now'))
);

CREATE TABLE messages (
    id                  INTEGER PRIMARY KEY AUTOINCREMENT,
    channel             TEXT DEFAULT 'whatsapp',
    recipient           TEXT,
    recipient_name      TEXT,
    template            TEXT,
    body                TEXT,
    campaign            TEXT,
    status              TEXT,                          -- sent | failed | queued
    provider            TEXT DEFAULT 'botmaker',
    provider_message_id TEXT,
    context             TEXT,
    created_at          TEXT DEFAULT (datetime('now'))
);

CREATE INDEX idx_clients_external ON clients(external_id);
CREATE INDEX idx_budgets_status   ON budgets(status);
CREATE INDEX idx_logs_created     ON integration_logs(created_at);
