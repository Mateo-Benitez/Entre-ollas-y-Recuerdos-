-- Pedidos enviados desde la tienda
CREATE TABLE IF NOT EXISTS orders (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  code             CHAR(6)       NOT NULL,
  customer_name    VARCHAR(80)   NOT NULL,
  address          VARCHAR(200)  NOT NULL DEFAULT '',
  delivery_method  VARCHAR(10)   NOT NULL,              -- envio | retiro
  zone_name        VARCHAR(80)   NOT NULL DEFAULT '',
  payment_method   VARCHAR(60)   NOT NULL DEFAULT '',
  notes            VARCHAR(500)  NOT NULL DEFAULT '',
  items_json       TEXT          NOT NULL,
  subtotal         INT UNSIGNED  NOT NULL,
  delivery_cost    INT UNSIGNED  NOT NULL DEFAULT 0,
  total            INT UNSIGNED  NOT NULL,
  message          TEXT          NOT NULL,
  status           VARCHAR(12)   NOT NULL DEFAULT 'generado', -- generado | enviado | confirmado | entregado | cancelado
  created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_orders_code (code),
  KEY idx_orders_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
