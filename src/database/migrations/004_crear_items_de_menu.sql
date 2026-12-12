-- Qué vianda se ofrece qué día en cada menú. day: 0 = todos los días, 1 = lunes … 7 = domingo
CREATE TABLE IF NOT EXISTS menu_items (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  menu_id     INT UNSIGNED NOT NULL,
  product_id  INT UNSIGNED NOT NULL,
  day         TINYINT UNSIGNED NOT NULL,
  sort_order  INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_menu_items (menu_id, product_id, day),
  KEY idx_menu_items_product (product_id),
  CONSTRAINT fk_menu_items_menu    FOREIGN KEY (menu_id)    REFERENCES weekly_menus (id) ON DELETE CASCADE,
  CONSTRAINT fk_menu_items_product FOREIGN KEY (product_id) REFERENCES products (id)     ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
