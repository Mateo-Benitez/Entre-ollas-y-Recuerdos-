-- Menús semanales. La tienda muestra el menú activo cuyas fechas incluyen el día de hoy.
CREATE TABLE IF NOT EXISTS weekly_menus (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  title       VARCHAR(80)  NOT NULL,
  start_date  DATE         NULL,
  end_date    DATE         NULL,
  active      TINYINT(1)   NOT NULL DEFAULT 0,
  notes       VARCHAR(400) NOT NULL DEFAULT '',
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
