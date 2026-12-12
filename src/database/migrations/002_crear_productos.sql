-- Viandas / productos
CREATE TABLE IF NOT EXISTS products (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name         VARCHAR(100) NOT NULL,
  description  VARCHAR(600) NOT NULL DEFAULT '',
  ingredients  VARCHAR(600) NOT NULL DEFAULT '',
  price        INT UNSIGNED NOT NULL DEFAULT 0,          -- en pesos, sin decimales
  image        VARCHAR(120) NULL,                        -- nombre del archivo en /uploads
  category_id  INT UNSIGNED NULL,
  available    TINYINT(1)   NOT NULL DEFAULT 1,          -- 0 = agotado
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_products_category (category_id),
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
