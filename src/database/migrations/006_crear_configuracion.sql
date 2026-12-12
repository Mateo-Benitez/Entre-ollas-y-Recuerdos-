-- Configuración del negocio (clave → valor en JSON)
CREATE TABLE IF NOT EXISTS settings (
  `key`   VARCHAR(60) NOT NULL,
  `value` TEXT        NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
