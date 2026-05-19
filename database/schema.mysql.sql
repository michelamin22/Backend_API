-- Esquema equivalente para MySQL / MariaDB (producción).
-- Uso:  mysql -u root -p integration_hub < database/schema.mysql.sql
-- Luego, en config/config.php (o vía variables de entorno): DB_DRIVER=mysql.

CREATE DATABASE IF NOT EXISTS integration_hub
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE integration_hub;

CREATE TABLE clients (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    external_id VARCHAR(64),
    name        VARCHAR(180) NOT NULL,
    email       VARCHAR(180),
    phone       VARCHAR(40),
    document    VARCHAR(40),
    address     VARCHAR(255),
    source      VARCHAR(20) DEFAULT 'local',
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_clients_external (external_id)
) ENGINE=InnoDB;

CREATE TABLE products (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    external_id VARCHAR(64),
    sku         VARCHAR(64) UNIQUE NOT NULL,
    name        VARCHAR(180) NOT NULL,
    price       DECIMAL(12,2) DEFAULT 0,
    stock_qty   INT DEFAULT 0,
    warehouse   VARCHAR(40) DEFAULT 'CENTRAL',
    source      VARCHAR(20) DEFAULT 'local',
    updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE budgets (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    external_id VARCHAR(64),
    code        VARCHAR(40) UNIQUE NOT NULL,
    client_id   INT,
    total       DECIMAL(12,2) DEFAULT 0,
    status      VARCHAR(20) DEFAULT 'borrador',
    valid_until DATE,
    notes       TEXT,
    items_json  JSON,
    source      VARCHAR(20) DEFAULT 'local',
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_budgets_status (status),
    FOREIGN KEY (client_id) REFERENCES clients(id)
) ENGINE=InnoDB;

CREATE TABLE sales (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    external_id VARCHAR(64),
    client_id   INT,
    budget_id   INT,
    total       DECIMAL(12,2) DEFAULT 0,
    status      VARCHAR(20) DEFAULT 'confirmada',
    channel     VARCHAR(40) DEFAULT 'local',
    items_json  JSON,
    source      VARCHAR(20) DEFAULT 'local',
    sold_at     DATETIME DEFAULT CURRENT_TIMESTAMP,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES clients(id),
    FOREIGN KEY (budget_id) REFERENCES budgets(id)
) ENGINE=InnoDB;

CREATE TABLE budget_status_history (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    budget_id   INT,
    from_status VARCHAR(20),
    to_status   VARCHAR(20),
    note        VARCHAR(255),
    changed_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (budget_id) REFERENCES budgets(id)
) ENGINE=InnoDB;

CREATE TABLE webhook_subscriptions (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    event       VARCHAR(60) NOT NULL,
    target_url  VARCHAR(255) NOT NULL,
    description VARCHAR(255),
    active      TINYINT DEFAULT 1,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE webhook_deliveries (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    subscription_id INT,
    event           VARCHAR(60),
    target_url      VARCHAR(255),
    payload         TEXT,
    signature       VARCHAR(120),
    response_code   INT,
    response_body   TEXT,
    status          VARCHAR(20),
    attempts        INT DEFAULT 1,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE integration_logs (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    direction   VARCHAR(20),
    system      VARCHAR(40),
    entity      VARCHAR(40),
    action      VARCHAR(60),
    status      VARCHAR(20),
    message     VARCHAR(255),
    payload     TEXT,
    created_at  DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_logs_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE messages (
    id                  INT AUTO_INCREMENT PRIMARY KEY,
    channel             VARCHAR(20) DEFAULT 'whatsapp',
    recipient           VARCHAR(40),
    recipient_name      VARCHAR(180),
    template            VARCHAR(60),
    body                TEXT,
    campaign            VARCHAR(120),
    status              VARCHAR(20),
    provider            VARCHAR(40) DEFAULT 'botmaker',
    provider_message_id VARCHAR(80),
    context             TEXT,
    created_at          DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
