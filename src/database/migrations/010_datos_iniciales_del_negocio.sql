-- Configuración inicial del negocio (después se cambia desde el panel → Configuración).
-- INSERT IGNORE: no pisa valores que ya existan.
INSERT IGNORE INTO settings (`key`, `value`) VALUES
('business_name', '"Entre ollas y recuerdos"'),
('slogan', '"Comida casera, rica y lista para disfrutar"'),
('about', '"Somos un emprendimiento familiar que cocina todos los días con ingredientes frescos y recetas de siempre. Elegí tus viandas de la semana y te las llevamos a tu casa o pasás a retirarlas."'),
('logo', 'null'),
('hero_image', 'null'),
('whatsapp', '"5491165716312"'),
('phone', '""'),
('email', '""'),
('instagram', '""'),
('address', '"Berazategui, Buenos Aires"'),
('business_hours', '[{"day":1,"enabled":true,"open":"09:00","close":"18:00"},{"day":2,"enabled":true,"open":"09:00","close":"18:00"},{"day":3,"enabled":true,"open":"09:00","close":"18:00"},{"day":4,"enabled":true,"open":"09:00","close":"18:00"},{"day":5,"enabled":true,"open":"09:00","close":"18:00"},{"day":6,"enabled":false,"open":"09:00","close":"13:00"},{"day":7,"enabled":false,"open":"09:00","close":"13:00"}]'),
('hours_note', '""'),
('service_days', '[1,2,3,4,5]'),
('orders_enabled', 'true'),
('accept_orders_when_closed', 'true'),
('delivery_enabled', 'true'),
('pickup_enabled', 'true'),
('pickup_address', '"Berazategui (coordinamos el punto de retiro por WhatsApp)"'),
('delivery_info', '"Hacemos envíos en Berazategui. El costo de envío es de $2.000."'),
('pickup_info', '"Podés retirar tu pedido en Berazategui en el horario de atención."'),
('min_order', '0'),
('payment_methods', '["Efectivo","Mercado Pago (alias: mateo.3007)"]');

INSERT INTO delivery_zones (name, cost, sort_order)
SELECT 'Berazategui', 2000, 1 FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM delivery_zones);
