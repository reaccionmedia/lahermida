-- Esquema MySQL / MariaDB para Hostinger - La Hermida PWA (Desde 1968)
-- Usuario Master Admin inicial: User: Reaccion | Password: @Reac4321
-- Usuario Admin La Hermida: User: LaHermida | Password: @LaHermida2026

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(100) NOT NULL UNIQUE,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` VARCHAR(50) NOT NULL DEFAULT 'Admin',
    `first_name` VARCHAR(100) DEFAULT 'La Hermida',
    `last_name` VARCHAR(100) DEFAULT 'Admin',
    `gender` VARCHAR(30) DEFAULT 'Hombre',
    `birth_date` VARCHAR(50) DEFAULT '01 Enero 1968',
    `phone` VARCHAR(60) DEFAULT '+54 9 362 526 1183',
    `company` VARCHAR(120) DEFAULT 'La Hermida',
    `razon_social` VARCHAR(150) DEFAULT 'La Hermida',
    `cuit_cuil` VARCHAR(60) DEFAULT '',
    `address` VARCHAR(200) DEFAULT 'RN 16 - Km. 18.5, Resistencia, Chaco',
    `avatar` VARCHAR(255) DEFAULT 'assets/img/avatars/cameron.webp',
    `notify_all` TINYINT(1) DEFAULT 0,
    `notify_orders` TINYINT(1) DEFAULT 1,
    `notify_messages` TINYINT(1) DEFAULT 1,
    `notify_low_stock` TINYINT(1) DEFAULT 1,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `sku` VARCHAR(60) NOT NULL,
    `name` VARCHAR(150) NOT NULL,
    `price` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `price_b` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `stock` INT NOT NULL DEFAULT 25,
    `category` VARCHAR(120) NOT NULL DEFAULT 'Vaquetas',
    `subcategory` VARCHAR(120) DEFAULT 'Lados Vaqueta',
    `subsubcategory` VARCHAR(120) DEFAULT '',
    `espesor` VARCHAR(120) DEFAULT '1,0mm a 2,0mm',
    `espesor_options` TEXT,
    `categorias_ab` VARCHAR(40) DEFAULT 'A y B',
    `unit_label` VARCHAR(60) DEFAULT 'Cantidad Mts²',
    `unit_short` VARCHAR(25) DEFAULT 'm²',
    `rating` DECIMAL(3,1) DEFAULT 4.9,
    `reviews_count` INT DEFAULT 24,
    `is_favorite` TINYINT(1) DEFAULT 0,
    `description` TEXT,
    `bullet_1` VARCHAR(255),
    `bullet_2` VARCHAR(255),
    `bullet_3` VARCHAR(255),
    `image` VARCHAR(255) NOT NULL,
    `image_2` VARCHAR(255) DEFAULT '',
    `image_3` VARCHAR(255) DEFAULT '',
    `image_4` VARCHAR(255) DEFAULT '',
    `in_catalog` TINYINT(1) DEFAULT 1,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `clients` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(150) NOT NULL,
    `first_name` VARCHAR(100) DEFAULT '',
    `last_name` VARCHAR(100) DEFAULT '',
    `email` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(60) NOT NULL,
    `gender` VARCHAR(40) DEFAULT 'Hombre',
    `birth_date` VARCHAR(60) DEFAULT '01 Enero 1985',
    `company` VARCHAR(120) DEFAULT '',
    `razon_social` VARCHAR(150) DEFAULT '',
    `cuit_cuil` VARCHAR(60) DEFAULT '',
    `address` VARCHAR(200) DEFAULT 'Resistencia, Chaco',
    `password_hash` VARCHAR(255) DEFAULT '',
    `orders_count` INT NOT NULL DEFAULT 0,
    `avatar` VARCHAR(255) DEFAULT 'assets/img/avatars/cameron.webp',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `messages` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `owner_user_id` INT NOT NULL DEFAULT 0,
    `owner_client_id` INT NOT NULL DEFAULT 0,
    `owner_email` VARCHAR(150) DEFAULT '',
    `sender` VARCHAR(150) NOT NULL,
    `email` VARCHAR(150) DEFAULT 'ventas@lahermida.com',
    `label` VARCHAR(60) DEFAULT '',
    `subject` VARCHAR(255) NOT NULL,
    `body` TEXT,
    `folder` VARCHAR(50) NOT NULL DEFAULT 'Principal',
    `is_starred` TINYINT(1) NOT NULL DEFAULT 0,
    `is_checked` TINYINT(1) NOT NULL DEFAULT 0,
    `is_unread` TINYINT(1) NOT NULL DEFAULT 1,
    `time_label` VARCHAR(40) NOT NULL DEFAULT '8:38 AM',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL DEFAULT 0,
    `client_id` INT NOT NULL DEFAULT 0,
    `order_code` VARCHAR(30) NOT NULL,
    `client_name` VARCHAR(150) NOT NULL,
    `client_email` VARCHAR(150) DEFAULT '',
    `client_avatar` VARCHAR(255) DEFAULT 'assets/img/avatars/emanuel.webp',
    `address` VARCHAR(255) NOT NULL,
    `company` VARCHAR(150) DEFAULT '',
    `razon_social` VARCHAR(150) DEFAULT '',
    `cuit_cuil` VARCHAR(60) DEFAULT '',
    `order_date` VARCHAR(60) NOT NULL,
    `date_iso` VARCHAR(20) NOT NULL DEFAULT '2026-11-27',
    `quantity_label` VARCHAR(80) NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `status` VARCHAR(50) NOT NULL DEFAULT 'Completo',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `order_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT NOT NULL,
    `sku` VARCHAR(50) NOT NULL,
    `product_name` VARCHAR(220) NOT NULL,
    `espesor` VARCHAR(100) DEFAULT '',
    `categoria_ab` VARCHAR(40) DEFAULT 'A',
    `unit_label` VARCHAR(40) DEFAULT 'Mts²',
    `quantity` INT NOT NULL DEFAULT 1,
    `unit_price` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `total_price` DECIMAL(12,2) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `cart_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `session_key` VARCHAR(120) NOT NULL DEFAULT '',
    `product_id` INT NOT NULL DEFAULT 0,
    `product_name` VARCHAR(220) NOT NULL,
    `espesor` VARCHAR(100) DEFAULT '',
    `categoria_ab` VARCHAR(40) DEFAULT 'A',
    `unit_label` VARCHAR(40) DEFAULT 'Mts²',
    `unit_price` DECIMAL(12,2) NOT NULL DEFAULT 0,
    `stock_available` INT NOT NULL DEFAULT 25,
    `quantity` INT NOT NULL DEFAULT 1,
    `is_confirmed` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(120) NOT NULL UNIQUE,
    `subcategories` TEXT DEFAULT '',
    `display_order` INT NOT NULL DEFAULT 0,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `categories` (`id`, `name`, `subcategories`, `display_order`) VALUES
(1, 'Cueros Enteros - Tapicería/Marroquinería', '["Cueros Enteros"]', 1),
(2, 'Vaquetas', '["Cabezas Vaqueta","Lados Vaqueta","Grupón Doble"]', 2),
(3, 'Suela Engrasada - Skirting', '["Lados"]', 3),
(4, 'Suela Zapatero', '["Cabezas","Faldas","Grupón Zapatero"]', 4),
(5, 'Descarnes', '["Descarnes Natural","Descarnes Color (Gamuzón)"]', 5),
(6, 'Cueros Crudos', '["Cueros Crudos"]', 6),
(7, 'Alfombras', '["Alfombras"]', 7),
(8, 'Bastos / Lomillos', '["Bastos","Lomillos"]', 8),
(9, 'Tiras de Cuero', '["Lonja","Tiras de Cuero"]', 9);

SET FOREIGN_KEY_CHECKS = 1;

-- Productos Oficiales Catálogo La Hermida (43 productos con espesores y categorías A/B)
INSERT IGNORE INTO `products` (`id`, `sku`, `name`, `price`, `price_b`, `stock`, `category`, `subcategory`, `subsubcategory`, `espesor`, `espesor_options`, `categorias_ab`, `unit_label`, `unit_short`, `rating`, `reviews_count`, `is_favorite`, `description`, `bullet_1`, `bullet_2`, `bullet_3`, `image`, `image_2`, `image_3`, `image_4`, `in_catalog`) VALUES
(1, 'LH-001', 'Lados Bridge', 59290.00, 50397.00, 25, 'Vaquetas', 'Lados Vaqueta', 'Lados Vaqueta Bridge', '1,0mm a 2,0mm', '["1,0mm a 2,0mm", "1,0 a 1,5mm", "1,5 a 2,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 1,0mm a 2,0mm | VENTA: metros cuadrados. | CATEGORÍAS: A y B | MEDIDAS: 1,40 m2 a 1,80 m2 aprox. | USOS: Los lados son comúnmente utilizados para forrar mates, termos, sillones y butacas. Confección de vainas para cuchillo, indumentaria, cintos, canastos, carteras, billeteras y botas de polo. | * Precios IVA incluido.', 'ESPESOR: 1,0mm a 2,0mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: A y B', 'assets/img/products/lados-bridge-1.webp', 'assets/img/products/lados-bridge-2.webp', '', '', 1),
(2, 'LH-002', 'Grupón Doble Natural', 114345.00, 97193.00, 25, 'Vaquetas', 'Grupón Doble', 'Grupón Doble Natural', '3,0mm a 5,0mm', '["3,0mm a 5,0mm", "3,0 a 3,5mm", "3,5 a 4,0mm", "4,0 a 4,5mm", "4,5 a 5,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 3,0mm a 4,0mm | VENTA: metros cuadrados. | CATEGORÍAS: B | MEDIDAS: 1,50 m2 a 1,90 m2 aprox. | USOS: Confección de cintos, porta termos, canastos, bastos montura, porta objetos, caronas o vainas de primera calidad. También se utiliza para sillones BKF, sillas, tiras para bombos, monturas de polo y monturas en general. | * Precios IVA incluido.', 'ESPESOR: 3,0mm a 4,0mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: B', 'assets/img/products/grupon-doble-natural-1.webp', 'assets/img/products/grupon-doble-natural-2.webp', 'assets/img/products/grupon-doble-natural-3.jpeg', '', 1),
(3, 'LH-003', 'Lados Vaqueta Marrón Chocolate', 45738.00, 38877.00, 25, 'Vaquetas', 'Lados Vaqueta', 'Lados Vaqueta Color', '1,0mm a 4,0mm', '["1,0 a 1,5mm", "1,5 a 2,0mm", "2,0 a 2,5mm", "2,5 a 3,0mm", "3,0 a 3,5mm", "3,5 a 4,0mm", "4,0 a 4,5mm", "4,5 a 5,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 1,0mm a 4,0mm | VENTA: metros cuadrados. | CATEGORÍAS: B | MEDIDAS: 1,40 m2 a 1,80 m2 aprox. | USOS: Los lados son comúnmente utilizados para forrar mates, termos, sillones y butacas. Confección de vainas para cuchillo, indumentaria, cintos, canastos, carteras, billeteras y botas de polo. | * Precios IVA incluido.', 'ESPESOR: 1,0mm a 4,0mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: B', 'assets/img/products/lados-vaqueta-marron-chocolate-1.jpg', 'assets/img/products/lados-vaqueta-marron-chocolate-2.jpg', 'assets/img/products/lados-vaqueta-marron-chocolate-3.jpeg', '', 1),
(4, 'LH-004', 'Grupón Doble Marrón Vino', 114345.00, 97193.00, 25, 'Vaquetas', 'Grupón Doble', 'Grupón Doble Color', '3,0mm a 4,0mm', '["3,0 a 3,5mm", "3,5 a 4,0mm", "4,0 a 4,5mm", "4,5 a 5,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 3,0mm a 4,0mm | VENTA: metros cuadrados. | CATEGORÍAS: B | MEDIDAS: 1,50 m2 a 1,90 m2 aprox. | USOS: Confección de cintos, porta termos, canastos, bastos montura, porta objetos, caronas o vainas de primera calidad. También se utiliza para sillones BKF, sillas, tiras para bombos, monturas de polo y monturas en general. | * Precios IVA incluido.', 'ESPESOR: 3,0mm a 4,0mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: B', 'assets/img/products/grupon-doble-marron-vino-1.jpg', 'assets/img/products/grupon-doble-marron-vino-2.jpg', 'assets/img/products/grupon-doble-natural-3.jpeg', '', 1),
(5, 'LH-005', 'Cabeza Vaqueta Natural', 30492.00, 25918.00, 25, 'Vaquetas', 'Cabezas Vaqueta', 'Cabezas Natural', '2,0mm a 4,0mm', '["2,0 a 2,5mm", "2,5 a 3,0mm", "3,0 a 3,5mm", "3,5 a 4,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 2,0mm a 4,0mm | VENTA: metros cuadrados. | CATEGORÍAS: A y B | MEDIDAS: 0,70 m2 a 1,10 m2 aprox. | USOS: Confección de cintos, canastos, porta termos, porta objetos, vainas para cuchillo, llaveros. También se utiliza para forrar objetos. | * Precios IVA incluido.', 'ESPESOR: 2,0mm a 4,0mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: A y B', 'assets/img/products/cabeza-vaqueta-natural-1.webp', 'assets/img/products/cabeza-vaqueta-natural-2.webp', 'assets/img/products/cabeza-vaqueta-natural-3.jpeg', '', 1),
(6, 'LH-006', 'Lados Vaqueta Marrón Ambar', 45738.00, 38877.00, 25, 'Vaquetas', 'Lados Vaqueta', 'Lados Vaqueta Color', '1,0mm a 4,0mm', '["1,0 a 1,5mm", "1,5 a 2,0mm", "2,0 a 2,5mm", "2,5 a 3,0mm", "3,0 a 3,5mm", "3,5 a 4,0mm", "4,0 a 4,5mm", "4,5 a 5,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 1,0mm a 4,0mm | VENTA: metros cuadrados. | CATEGORÍAS: B | MEDIDAS: 1,40 m2 a 1,80 m2 aprox. | USOS: Los lados son comúnmente utilizados para forrar mates, termos, sillones y butacas. Confección de vainas para cuchillo, indumentaria, cintos, canastos, carteras, billeteras y botas de polo. | * Precios IVA incluido.', 'ESPESOR: 1,0mm a 4,0mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: B', 'assets/img/products/lados-vaqueta-marron-ambar-1.webp', 'assets/img/products/lados-vaqueta-marron-ambar-2.webp', 'assets/img/products/lados-vaqueta-marron-chocolate-3.jpeg', '', 1),
(7, 'LH-007', 'Lados Vaqueta Suela', 45738.00, 38877.00, 25, 'Vaquetas', 'Lados Vaqueta', 'Lados Vaqueta Color', '1,0mm a 4,0mm', '["1,0 a 1,5mm", "1,5 a 2,0mm", "2,0 a 2,5mm", "2,5 a 3,0mm", "3,0 a 3,5mm", "3,5 a 4,0mm", "4,0 a 4,5mm", "4,5 a 5,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 1,0mm a 4,0mm | VENTA: metros cuadrados. | CATEGORÍAS: B | MEDIDAS: 1,40 m2 a 1,80 m2 aprox. | USOS: Los lados son comúnmente utilizados para forrar mates, termos, sillones y butacas. Confección de vainas para cuchillo, indumentaria, cintos, canastos, carteras, billeteras y botas de polo. | * Precios IVA incluido.', 'ESPESOR: 1,0mm a 4,0mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: B', 'assets/img/products/lados-vaqueta-suela-1.webp', 'assets/img/products/lados-vaqueta-suela-2.webp', 'assets/img/products/lados-vaqueta-marron-chocolate-3.jpeg', '', 1),
(8, 'LH-008', 'Lados Vaqueta Natural Engrasado', 45738.00, 38877.00, 25, 'Vaquetas', 'Lados Vaqueta', 'Lados Vaqueta Engrasado Natural', '1,0mm a 4,0mm', '["1,0 a 1,5mm", "1,5 a 2,0mm", "2,0 a 2,5mm", "2,5 a 3,0mm", "3,0 a 3,5mm", "3,5 a 4,0mm", "4,0 a 4,5mm", "4,5 a 5,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 1,0mm a 4,0mm | VENTA: metros cuadrados. | CATEGORÍAS: B | MEDIDAS: 1,40 m2 a 1,80 m2 aprox. | USOS: Los lados son comúnmente utilizados para forrar mates, termos, sillones y butacas. Confección de vainas para cuchillo, indumentaria, cintos, canastos, carteras, billeteras y botas de polo. | * Precios IVA incluido.', 'ESPESOR: 1,0mm a 4,0mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: B', 'assets/img/products/lados-vaqueta-natural-engrasado-1.webp', 'assets/img/products/lados-vaqueta-natural-engrasado-2.webp', 'assets/img/products/lados-vaqueta-marron-chocolate-3.jpeg', '', 1),
(9, 'LH-009', 'Lados Vaqueta Natural', 45738.00, 38877.00, 25, 'Vaquetas', 'Lados Vaqueta', 'Lados Vaqueta Natural', '1,0mm a 4,0mm', '["1,0 a 1,5mm", "1,5 a 2,0mm", "2,0 a 2,5mm", "2,5 a 3,0mm", "3,0 a 3,5mm", "3,5 a 4,0mm", "4,0 a 4,5mm", "4,5 a 5,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 1,0mm a 4,0mm | VENTA: metros cuadrados. | CATEGORÍAS: A y B | MEDIDAS: 1,40 m2 a 1,80 m2 aprox. | USOS: Los lados son comúnmente utilizados para forrar mates, termos, sillones y butacas. Confección de vainas para cuchillo, indumentaria, cintos, canastos, carteras, billeteras y botas de polo. | * Precios IVA incluido.', 'ESPESOR: 1,0mm a 4,0mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: A y B', 'assets/img/products/lados-vaqueta-natural-1.webp', 'assets/img/products/lados-vaqueta-natural-2.webp', 'assets/img/products/lados-vaqueta-marron-chocolate-3.jpeg', '', 1),
(10, 'LH-010', 'Lados Vaqueta Negro', 45738.00, 38877.00, 25, 'Vaquetas', 'Lados Vaqueta', 'Lados Vaqueta Color', '1,0mm a 4,0mm', '["1,0 a 1,5mm", "1,5 a 2,0mm", "2,0 a 2,5mm", "2,5 a 3,0mm", "3,0 a 3,5mm", "3,5 a 4,0mm", "4,0 a 4,5mm", "4,5 a 5,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 1,0mm a 4,0mm | VENTA: metros cuadrados. | CATEGORÍAS: A y B | MEDIDAS: 1,40 m2 a 1,80 m2 aprox. | USOS: Los lados son comúnmente utilizados para forrar mates, termos, sillones y butacas. Confección de vainas para cuchillo, indumentaria, cintos, canastos, carteras, billeteras y botas de polo. | * Precios IVA incluido.', 'ESPESOR: 1,0mm a 4,0mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: A y B', 'assets/img/products/lados-vaqueta-negro-1.webp', 'assets/img/products/lados-vaqueta-negro-2.webp', 'assets/img/products/lados-vaqueta-marron-chocolate-3.jpeg', '', 1),
(11, 'LH-011', 'Grupón Doble Suela', 114345.00, 97193.00, 25, 'Vaquetas', 'Grupón Doble', 'Grupón Doble Color', '3,0mm a 4,0mm', '["3,0 a 3,5mm", "3,5 a 4,0mm", "4,0 a 4,5mm", "4,5 a 5,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 3,0mm a 4,0mm | VENTA: metros cuadrados. | CATEGORÍAS: B | MEDIDAS: 1,50 m2 a 1,90 m2 aprox. | USOS: Confección de cintos, porta termos, canastos, bastos montura, porta objetos, caronas o vainas de primera calidad. También se utiliza para sillones BKF, sillas, tiras para bombos, monturas de polo y monturas en general. | * Precios IVA incluido.', 'ESPESOR: 3,0mm a 4,0mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: B', 'assets/img/products/grupon-doble-suela-1.webp', 'assets/img/products/grupon-doble-suela-2.webp', 'assets/img/products/grupon-doble-natural-3.jpeg', '', 1),
(12, 'LH-012', 'Grupón Doble Marrón Ambar', 114345.00, 97193.00, 25, 'Vaquetas', 'Grupón Doble', 'Grupón Doble Color', '3,0mm a 4,0mm', '["3,0 a 3,5mm", "3,5 a 4,0mm", "4,0 a 4,5mm", "4,5 a 5,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 3,0mm a 4,0mm | VENTA: metros cuadrados. | CATEGORÍAS: B | MEDIDAS: 1,50 m2 a 1,90 m2 aprox. | USOS: Confección de cintos, porta termos, canastos, bastos montura, porta objetos, caronas o vainas de primera calidad. También se utiliza para sillones BKF, sillas, tiras para bombos, monturas de polo y monturas en general. | * Precios IVA incluido.', 'ESPESOR: 3,0mm a 4,0mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: B', 'assets/img/products/grupon-doble-marron-ambar-1.webp', 'assets/img/products/grupon-doble-marron-ambar-2.webp', 'assets/img/products/grupon-doble-natural-3.jpeg', '', 1),
(13, 'LH-013', 'Grupón Doble Marrón Tabaco', 114345.00, 97193.00, 25, 'Vaquetas', 'Grupón Doble', 'Grupón Doble Color', '3,0mm a 4,0mm', '["3,0 a 3,5mm", "3,5 a 4,0mm", "4,0 a 4,5mm", "4,5 a 5,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 3,0mm a 4,0mm | VENTA: metros cuadrados. | CATEGORÍAS: B | MEDIDAS: 1,50 m2 a 1,90 m2 aprox. | USOS: Confección de cintos, porta termos, canastos, bastos montura, porta objetos, caronas o vainas de primera calidad. También se utiliza para sillones BKF, sillas, tiras para bombos, monturas de polo y monturas en general. | * Precios IVA incluido.', 'ESPESOR: 3,0mm a 4,0mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: B', 'assets/img/products/grupon-doble-marron-tabaco-1.webp', 'assets/img/products/grupon-doble-marron-tabaco-2.webp', 'assets/img/products/grupon-doble-natural-3.jpeg', '', 1),
(14, 'LH-014', 'Grupón Doble Marrón Chocolate', 114345.00, 97193.00, 25, 'Vaquetas', 'Grupón Doble', 'Grupón Doble Color', '3,0mm a 4,0mm', '["3,0 a 3,5mm", "3,5 a 4,0mm", "4,0 a 4,5mm", "4,5 a 5,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 3,0mm a 4,0mm | VENTA: metros cuadrados. | CATEGORÍAS: A y B | MEDIDAS: 1,50 m2 a 1,90 m2 aprox. | USOS: Confección de cintos, porta termos, canastos, bastos montura, porta objetos, caronas o vainas de primera calidad. También se utiliza para sillones BKF, sillas, tiras para bombos, monturas de polo y monturas en general. | * Precios IVA incluido.', 'ESPESOR: 3,0mm a 4,0mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: A y B', 'assets/img/products/grupon-doble-marron-chocolate-1.webp', 'assets/img/products/grupon-doble-marron-chocolate-2.webp', 'assets/img/products/grupon-doble-natural-3.jpeg', '', 1),
(15, 'LH-015', 'Grupón Doble Negro', 114345.00, 97193.00, 25, 'Vaquetas', 'Grupón Doble', 'Grupón Doble Color', '3,0mm a 4,0mm', '["3,0 a 3,5mm", "3,5 a 4,0mm", "4,0 a 4,5mm", "4,5 a 5,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 3,0mm a 4,0mm | VENTA: metros cuadrados. | CATEGORÍAS: A y B | MEDIDAS: 1,50 m2 a 1,90 m2 aprox. | USOS: Confección de cintos, porta termos, canastos, bastos montura, porta objetos, caronas o vainas de primera calidad. También se utiliza para sillones BKF, sillas, tiras para bombos, monturas de polo y monturas en general. | * Precios IVA incluido.', 'ESPESOR: 3,0mm a 4,0mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: A y B', 'assets/img/products/grupon-doble-negro-1.webp', 'assets/img/products/grupon-doble-negro-2.webp', 'assets/img/products/grupon-doble-natural-3.jpeg', '', 1),
(16, 'LH-016', 'Cabeza Vaqueta Color', 43000.00, 36000.00, 25, 'Vaquetas', 'Cabezas Vaqueta', 'Cabezas Color', '3,0mm a 5,0mm', '["3,0mm a 5,0mm", "3,0 a 3,5mm", "3,5 a 4,0mm", "4,0 a 5,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 3,0mm a 5,0mm | VENTA: metros cuadrados | CATEGORÍAS: A y B | MEDIDAS: 0,70 m2 a 1,10 m2 aprox.', 'ESPESOR: 3,0mm a 5,0mm', 'VENTA: metros cuadrados', 'CATEGORÍAS: A y B', 'assets/img/products/cabeza-vaqueta-natural-1.webp', 'assets/img/products/cabeza-vaqueta-natural-2.webp', 'assets/img/products/cabeza-vaqueta-natural-3.jpeg', '', 1),
(17, 'LH-017', 'Lados Vaqueta Engrasado Color', 49000.00, 41000.00, 25, 'Vaquetas', 'Lados Vaqueta', 'Lados Vaqueta Engrasado Color', '1,0mm a 5,0mm', '["1,0mm - 2,4mm", "2,5mm - 3,0mm", "3,0mm - 5,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 1,0mm a 5,0mm | VENTA: metros cuadrados | CATEGORÍAS: A y B | MEDIDAS: 1,40 m2 a 1,80 m2 aprox.', 'ESPESOR: 1,0mm - 2,4mm / 2,5mm - 3,0mm / 3,0mm - 5,0mm', 'VENTA: metros cuadrados', 'CATEGORÍAS: A y B', 'assets/img/products/lados-vaqueta-marron-chocolate-1.jpg', 'assets/img/products/lados-vaqueta-marron-chocolate-2.jpg', 'assets/img/products/lados-vaqueta-marron-chocolate-3.jpeg', '', 1),
(18, 'LH-018', 'Grupón Doble Engrasado', 50000.00, 42000.00, 25, 'Vaquetas', 'Grupón Doble', 'Grupón Doble Engrasado Natural', '3,0mm a 5,0mm', '["3,0mm a 5,0mm", "3,0 a 3,5mm", "3,5 a 4,0mm", "4,0 a 4,5mm", "4,5 a 5,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 3,0mm a 5,0mm | VENTA: metros cuadrados | CATEGORÍAS: A y B | MEDIDAS: 1,50 m2 a 1,90 m2 aprox.', 'ESPESOR: 3,0mm a 5,0mm', 'VENTA: metros cuadrados', 'CATEGORÍAS: A y B', 'assets/img/products/grupon-doble-natural-1.webp', 'assets/img/products/grupon-doble-natural-2.webp', 'assets/img/products/grupon-doble-natural-3.jpeg', '', 1),
(19, 'LH-019', 'Grupón Doble Color Engrasado', 56000.00, 47000.00, 25, 'Vaquetas', 'Grupón Doble', 'Grupón Doble Engrasado Color', '3,0mm a 5,0mm', '["3,0mm a 5,0mm", "3,0 a 3,5mm", "3,5 a 4,0mm", "4,0 a 4,5mm", "4,5 a 5,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 3,0mm a 5,0mm | VENTA: metros cuadrados | CATEGORÍAS: A y B | MEDIDAS: 1,50 m2 a 1,90 m2 aprox.', 'ESPESOR: 3,0mm a 5,0mm', 'VENTA: metros cuadrados', 'CATEGORÍAS: A y B', 'assets/img/products/grupon-doble-marron-vino-1.jpg', 'assets/img/products/grupon-doble-marron-vino-2.jpg', 'assets/img/products/grupon-doble-natural-3.jpeg', '', 1),
(20, 'LH-020', 'Cuero Entero Verde', 107448.00, 91331.00, 25, 'Cueros Enteros - Tapicería/Marroquinería', 'Cueros Enteros', 'Cuero Entero Verde', '1,0mm a 2,0mm', '["1,0 a 1,5mm", "1,5 a 2,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 1,0mm a 2,0mm | VENTA: metros cuadrados. | CATEGORÍAS: B | MEDIDAS: 2,40 m2 a 2,80 m2 aprox. | USOS: Tapicería de muebles y de vehículos, forro para termos, estuches para tablets y notebooks, chalecos, indumentaria, billeteras, morrales, bolsos, carteras, calzados y yerberos. | * Precios IVA incluido.', 'ESPESOR: 1,0mm a 2,0mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: B', 'assets/img/products/cuero-entero-verde-1.webp', 'assets/img/products/cuero-entero-verde-2.webp', '', '', 1),
(21, 'LH-021', 'Cuero Entero Blanco', 107448.00, 91331.00, 25, 'Cueros Enteros - Tapicería/Marroquinería', 'Cueros Enteros', 'Cuero Entero Blanco', '1,0mm a 2,0mm', '["1,0 a 1,5mm", "1,5 a 2,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 1,0mm a 2,0mm | VENTA: metros cuadrados. | CATEGORÍAS: B | MEDIDAS: 2,40 m2 a 2,80 m2 aprox. | USOS: Tapicería de muebles y de vehículos, forro para termos, estuches para tablets y notebooks, chalecos, indumentaria, billeteras, morrales, bolsos, carteras, calzados y yerberos. | * Precios IVA incluido.', 'ESPESOR: 1,0mm a 2,0mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: B', 'assets/img/products/cuero-entero-blanco-1.webp', 'assets/img/products/cuero-entero-blanco-2.webp', 'assets/img/products/cuero-entero-blanco-3.webp', '', 1),
(22, 'LH-022', 'Cuero Entero Rojo', 107448.00, 91331.00, 25, 'Cueros Enteros - Tapicería/Marroquinería', 'Cueros Enteros', 'Cuero Entero Rojo', '1,0mm a 2,0mm', '["1,0 a 1,5mm", "1,5 a 2,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 1,0mm a 2,0mm | VENTA: metros cuadrados. | CATEGORÍAS: B | MEDIDAS: 2,40 m2 a 2,80 m2 aprox. | USOS: Tapicería de muebles y de vehículos, forro para termos, estuches para tablets y notebooks, chalecos, indumentaria, billeteras, morrales, bolsos, carteras, calzados y yerberos. | * Precios IVA incluido.', 'ESPESOR: 1,0mm a 2,0mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: B', 'assets/img/products/cuero-entero-rojo-1.webp', 'assets/img/products/cuero-entero-rojo-2.webp', '', '', 1),
(23, 'LH-023', 'Cuero Entero Suela', 107448.00, 91331.00, 25, 'Cueros Enteros - Tapicería/Marroquinería', 'Cueros Enteros', 'Cuero Entero Suela', '1,0mm a 2,0mm', '["1,0 a 1,5mm", "1,5 a 2,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 1,0mm a 2,0mm | VENTA: metros cuadrados. | CATEGORÍAS: B | MEDIDAS: 2,40 m2 a 2,80 m2 aprox. | USOS: Tapicería de muebles y de vehículos, forro para termos, estuches para tablets y notebooks, chalecos, indumentaria, billeteras, morrales, bolsos, carteras, calzados y yerberos. | * Precios IVA incluido.', 'ESPESOR: 1,0mm a 2,0mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: B', 'assets/img/products/cuero-entero-suela-1.webp', 'assets/img/products/cuero-entero-suela-2.webp', '', '', 1),
(24, 'LH-024', 'Cuero Entero Gris Plata', 107448.00, 91331.00, 25, 'Cueros Enteros - Tapicería/Marroquinería', 'Cueros Enteros', 'Cuero Entero Gris Plata', '1,0mm a 2,0mm', '["1,0 a 1,5mm", "1,5 a 2,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 1,0mm a 2,0mm | VENTA: metros cuadrados. | CATEGORÍAS: A y B | MEDIDAS: 2,40 m2 a 2,80 m2 aprox. | USOS: Tapicería de muebles y de vehículos, forro para termos, estuches para tablets y notebooks, chalecos, indumentaria, billeteras, morrales, bolsos, carteras, calzados y yerberos. | * Precios IVA incluido.', 'ESPESOR: 1,0mm a 2,0mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: A y B', 'assets/img/products/cuero-entero-gris-plata-1.webp', 'assets/img/products/cuero-entero-gris-plata-2.webp', '', '', 1),
(25, 'LH-025', 'Cuero Entero Negro', 107448.00, 91331.00, 25, 'Cueros Enteros - Tapicería/Marroquinería', 'Cueros Enteros', 'Cuero Entero Negro', '1,0mm a 2,0mm', '["1,0 a 1,5mm", "1,5 a 2,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 1,0mm a 2,0mm | VENTA: metros cuadrados. | CATEGORÍAS: A y B | MEDIDAS: 2,40 m2 a 2,80 m2 aprox. | USOS: Tapicería de muebles y de vehículos, forro para termos, estuches para tablets y notebooks, chalecos, indumentaria, billeteras, morrales, bolsos, carteras, calzados y yerberos. | * Precios IVA incluido.', 'ESPESOR: 1,0mm a 2,0mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: A y B', 'assets/img/products/cuero-entero-negro-1.webp', 'assets/img/products/cuero-entero-negro-2.webp', '', '', 1),
(26, 'LH-026', 'Suela Engrasada Rojo', 82280.00, 69938.00, 25, 'Suela Engrasada - Skirting', 'Lados', 'Lados Color', '3,0 mm a 5,0 mm', '["3,0 a 3,5mm", "3,5 a 4,0mm", "4,0 a 4,5mm", "4,5 a 5,0mm"]', 'A y B', 'Cantidad Kg', 'kg', 4.9, 24, 0, 'ESPESOR: 3,0 mm a 5,0 mm | VENTA: Kilogramos | CATEGORÍAS: B | USOS: Confección de riendas, bastos, monturas, cabezadas, collares, caronas, intos, canastos, vainas para cuchillo, porta termos, collares para animales, striberas y monturas en general. | * Precios IVA incluido.', 'ESPESOR: 3,0 mm a 5,0 mm', 'VENTA: Kilogramos', 'CATEGORÍAS: B', 'assets/img/products/suela-engrasada-rojo-1.webp', 'assets/img/products/suela-engrasada-rojo-2.webp', 'assets/img/products/lados-vaqueta-marron-chocolate-3.jpeg', '', 1),
(27, 'LH-027', 'Suela Engrasada Marrón Vino', 82280.00, 69938.00, 25, 'Suela Engrasada - Skirting', 'Lados', 'Lados Color', '3,0 mm a 5,0 mm', '["3,0 a 3,5mm", "3,5 a 4,0mm", "4,0 a 4,5mm", "4,5 a 5,0mm"]', 'A y B', 'Cantidad Kg', 'kg', 4.9, 24, 0, 'ESPESOR: 3,0 mm a 5,0 mm | VENTA: Kilogramos | CATEGORÍAS: B | USOS: Confección de riendas, bastos, monturas, cabezadas, collares, caronas, intos, canastos, vainas para cuchillo, porta termos, collares para animales, striberas y monturas en general. | * Precios IVA incluido.', 'ESPESOR: 3,0 mm a 5,0 mm', 'VENTA: Kilogramos', 'CATEGORÍAS: B', 'assets/img/products/suela-engrasada-marron-vino-1.webp', 'assets/img/products/suela-engrasada-marron-vino-2.webp', 'assets/img/products/lados-vaqueta-marron-chocolate-3.jpeg', '', 1),
(28, 'LH-028', 'Suela Engrasada Marrón Chocolate', 82280.00, 69938.00, 25, 'Suela Engrasada - Skirting', 'Lados', 'Lados Color', '3,0 mm a 5,0 mm', '["3,0 a 3,5mm", "3,5 a 4,0mm", "4,0 a 4,5mm", "4,5 a 5,0mm"]', 'A y B', 'Cantidad Kg', 'kg', 4.9, 24, 0, 'ESPESOR: 3,0 mm a 5,0 mm | VENTA: Kilogramos | CATEGORÍAS: B | USOS: Confección de riendas, bastos, monturas, cabezadas, collares, caronas, intos, canastos, vainas para cuchillo, porta termos, collares para animales, striberas y monturas en general. | * Precios IVA incluido.', 'ESPESOR: 3,0 mm a 5,0 mm', 'VENTA: Kilogramos', 'CATEGORÍAS: B', 'assets/img/products/suela-engrasada-marron-chocolate-1.webp', 'assets/img/products/suela-engrasada-marron-chocolate-2.webp', 'assets/img/products/lados-vaqueta-marron-chocolate-3.jpeg', '', 1),
(29, 'LH-029', 'Suela Engrasada Negro', 82280.00, 69938.00, 25, 'Suela Engrasada - Skirting', 'Lados', 'Lados Color', '3,0 mm a 5,0 mm', '["3,0 a 3,5mm", "3,5 a 4,0mm", "4,0 a 4,5mm", "4,5 a 5,0mm"]', 'A y B', 'Cantidad Kg', 'kg', 4.9, 24, 0, 'ESPESOR: 3,0 mm a 5,0 mm | VENTA: Kilogramos | CATEGORÍAS: B | USOS: Confección de riendas, bastos, monturas, cabezadas, collares, caronas, intos, canastos, vainas para cuchillo, porta termos, collares para animales, striberas y monturas en general. | * Precios IVA incluido.', 'ESPESOR: 3,0 mm a 5,0 mm', 'VENTA: Kilogramos', 'CATEGORÍAS: B', 'assets/img/products/suela-engrasada-negro-1.webp', 'assets/img/products/suela-engrasada-negro-2.webp', 'assets/img/products/lados-vaqueta-marron-chocolate-3.jpeg', '', 1),
(30, 'LH-030', 'Suela Engrasada Natural', 82280.00, 69938.00, 25, 'Suela Engrasada - Skirting', 'Lados', 'Lados Natural', '3,0 mm a 5,0 mm', '["3,0 a 3,5mm", "3,5 a 4,0mm", "4,0 a 4,5mm", "4,5 a 5,0mm"]', 'A y B', 'Cantidad Kg', 'kg', 4.9, 24, 0, 'ESPESOR: 3,0 mm a 5,0 mm | VENTA: Kilogramos | CATEGORÍAS: B | USOS: Confección de riendas, bastos, monturas, cabezadas, collares, caronas, intos, canastos, vainas para cuchillo, porta termos, collares para animales, striberas y monturas en general. | * Precios IVA incluido.', 'ESPESOR: 3,0 mm a 5,0 mm', 'VENTA: Kilogramos', 'CATEGORÍAS: B', 'assets/img/products/suela-engrasada-natural-1.webp', 'assets/img/products/suela-engrasada-natural-2.webp', 'assets/img/products/lados-vaqueta-marron-chocolate-3.jpeg', '', 1),
(31, 'LH-031', 'Falda Natural', 9075.00, 7714.00, 25, 'Suela Zapatero', 'Faldas', 'Faldas', '2,0mm a 3,5mm', '["2,0 a 2,5mm", "2,5 a 3,0mm", "3,0 a 3,5mm"]', 'A y B', 'Cantidad Kg', 'kg', 4.9, 24, 0, 'ESPESOR: 2,0mm a 3,5mm | VENTA: Kilogramos. | CATEGORÍAS: B | PESOS: 1,0 kg a 2,0 kg aprox. | USOS: Utilizada habitualmente para pequeños objetos como llaveros, tiras, patas para mates, tacos de zapatos, estriberas y vainas para cuchillos. | * Precios IVA incluido.', 'ESPESOR: 2,0mm a 3,5mm', 'VENTA: Kilogramos.', 'CATEGORÍAS: B', 'assets/img/products/falda-natural-1.webp', 'assets/img/products/falda-natural-2.webp', 'assets/img/products/falda-natural-3.jpeg', '', 1),
(32, 'LH-032', 'Grupón Zapatero Natural', 67760.00, 57596.00, 25, 'Suela Zapatero', 'Grupón Zapatero', 'Grupón Zapatero', '3,5mm a 5,0mm', '["3,5 a 4,0mm", "4,0 a 4,5mm", "4,5 a 5,0 mm"]', 'A y B', 'Cantidad Kg', 'kg', 4.9, 24, 0, 'ESPESOR: 3,5mm a 5,0mm | VENTA: Kilogramos. | CATEGORÍAS: A y B | PESOS: 3,5 kg a 5,5 kg aprox. | USOS: Porta termos, canastos, cinturones, suelas para calzados, monturas, porta objetos, tacos para zapatos. | * Precios IVA incluido.', 'ESPESOR: 3,5mm a 5,0mm', 'VENTA: Kilogramos.', 'CATEGORÍAS: A y B', 'assets/img/products/grupon-zapatero-natural-1.webp', 'assets/img/products/grupon-zapatero-natural-2.webp', 'assets/img/products/grupon-zapatero-natural-3.webp', 'assets/img/products/grupon-zapatero-natural-4.webp', 1),
(33, 'LH-033', 'Cabeza Zapatero Natural', 46585.00, 39597.00, 25, 'Suela Zapatero', 'Cabezas', 'Cabezas', '3,5mm a 4,5mm', '["3,5 a 4,0mm", "4,0 a 4,5mm"]', 'A y B', 'Cantidad Kg', 'kg', 4.9, 24, 0, 'ESPESOR: 3,5mm a 4,5mm | VENTA: Kilogramos. | CATEGORÍAS: A y B | PESOS: 3,5 kg a 5,5 kg aprox. | USOS: Porta termos, canastos, cinturones, suelas para calzados, monturas, porta objetos, tacos para zapatos. | * Precios IVA incluido.', 'ESPESOR: 3,5mm a 4,5mm', 'VENTA: Kilogramos.', 'CATEGORÍAS: A y B', 'assets/img/products/cabeza-zapatero-natural-1.webp', 'assets/img/products/cabeza-zapatero-natural-2.webp', 'assets/img/products/cabeza-vaqueta-natural-3.jpeg', '', 1),
(34, 'LH-034', 'Descarne Gamuzón Negro', 26620.00, 22627.00, 25, 'Descarnes', 'Descarnes Color (Gamuzón)', 'Descarnes Color (Gamuzón)', '1,5mm a 2,5mm', '["1,5 a 2,0mm", "2,0 a 2,5mm", "2,5 a 3,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 1,5mm a 2,5mm | VENTA: metros cuadrados. | CATEGORÍAS: A y B | USOS: Confección de riendas, bastos, monturas, cabezadas, collares, caronas, cintos, canastos, vainas para cuchillo, porta termos, collares para animales, estriberas y monturas en general. | * Precios IVA incluido.', 'ESPESOR: 1,5mm a 2,5mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: A y B', 'assets/img/products/descarne-gamuzon-negro-1.webp', 'assets/img/products/descarne-gamuzon-negro-2.webp', '', '', 1),
(35, 'LH-035', 'Descarne Gamuzón Marrón Chocolate', 26620.00, 22627.00, 25, 'Descarnes', 'Descarnes Color (Gamuzón)', 'Descarnes Color (Gamuzón)', '1,5mm a 2,5mm', '["1,5 a 2,0mm", "2,0 a 2,5mm", "2,5 a 3,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 1,5mm a 2,5mm | VENTA: metros cuadrados. | CATEGORÍAS: A y B | USOS: Confección de riendas, bastos, monturas, cabezadas, collares, caronas, cintos, canastos, vainas para cuchillo, porta termos, collares para animales, estriberas y monturas en general. | * Precios IVA incluido.', 'ESPESOR: 1,5mm a 2,5mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: A y B', 'assets/img/products/descarne-gamuzon-marron-chocolate-1.webp', 'assets/img/products/descarne-gamuzon-marron-chocolate-2.webp', '', '', 1),
(36, 'LH-036', 'Descarne Gamuzón Suela', 26620.00, 22627.00, 25, 'Descarnes', 'Descarnes Color (Gamuzón)', 'Descarnes Color (Gamuzón)', '1,5mm a 2,5mm', '["1,5 a 2,0mm", "2,0 a 2,5mm", "2,5 a 3,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 1,5mm a 2,5mm | VENTA: metros cuadrados. | CATEGORÍAS: A y B | USOS: Confección de riendas, bastos, monturas, cabezadas, collares, caronas, cintos, canastos, vainas para cuchillo, porta termos, collares para animales, estriberas y monturas en general. | * Precios IVA incluido.', 'ESPESOR: 1,5mm a 2,5mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: A y B', 'assets/img/products/descarne-gamuzon-suela-1.webp', 'assets/img/products/descarne-gamuzon-suela-2.webp', '', '', 1),
(37, 'LH-037', 'Descarne Gamuzón Natural', 26620.00, 22627.00, 25, 'Descarnes', 'Descarnes Natural', 'Descarnes Natural', '1,5mm a 2,5mm', '["1,5 a 2,0mm", "2,0 a 2,5mm", "2,5 a 3,0mm"]', 'A y B', 'Cantidad Mts²', 'm²', 4.9, 24, 0, 'ESPESOR: 1,5mm a 2,5mm | VENTA: metros cuadrados. | CATEGORÍAS: A y B | USOS: Confección de riendas, bastos, monturas, cabezadas, collares, caronas, cintos, canastos, vainas para cuchillo, porta termos, collares para animales, estriberas y monturas en general. | * Precios IVA incluido.', 'ESPESOR: 1,5mm a 2,5mm', 'VENTA: metros cuadrados.', 'CATEGORÍAS: A y B', 'assets/img/products/descarne-gamuzon-natural-1.webp', 'assets/img/products/descarne-gamuzon-natural-2.webp', '', '', 1),
(38, 'LH-038', 'Cuero Crudo Natural', 54450.00, 46283.00, 25, 'Cueros Crudos', 'Cueros Crudos', 'Cueros Crudos', '1,5mm a 3,0mm', '["1,5 a 2,0mm", "2,0 a 2,5mm", "2,5 a 3,0mm"]', 'A y B', 'Cantidad Unid.', 'unid.', 4.9, 24, 0, 'ESPESOR: 1,5mm a 3,0mm | VENTA: Unidad. | CATEGORÍAS: B | USOS: Utilizado tradicionalmente para tientos. También como sistema de sujeción o elementos decorativos en marroquinería. | * Precios IVA incluido.', 'ESPESOR: 1,5mm a 3,0mm', 'VENTA: Unidad.', 'CATEGORÍAS: B', 'assets/img/products/cuero-crudo-natural-1.png', 'assets/img/products/cuero-crudo-natural-2.png', 'assets/img/products/cuero-crudo-natural-3.png', 'assets/img/products/cuero-crudo-natural-4.png', 1),
(39, 'LH-039', 'Lomillo Natural', 157300.00, 133705.00, 25, 'Bastos / Lomillos', 'Lomillos', 'Lomillos', '55cm - 60cm - 65cm', '["55cm", "60cm", "65cm"]', 'A y B', 'Cantidad Unid.', 'unid.', 4.9, 24, 0, 'Bastos De Descarne Natural. | Diferentes largos: 55cm, 60cm y 65cm | Calidad Premium. | * Precios IVA incluido.', 'Bastos De Descarne Natural.', 'Diferentes largos: 55cm, 60cm y 65cm', 'Calidad Premium.', 'assets/img/products/lomillo-natural-1.png', 'assets/img/products/lomillo-natural-2.png', '', '', 1),
(40, 'LH-040', 'Basto Natural', 157300.00, 133705.00, 25, 'Bastos / Lomillos', 'Bastos', 'Bastos', '55cm - 60cm - 65cm', '["55cm", "60cm", "65cm"]', 'A y B', 'Cantidad Unid.', 'unid.', 4.9, 24, 0, 'Basto de suela Natural. | Diferentes largos: 55cm, 60cm y 65cm | Calidad Premium. | * Precios IVA incluido.', 'Basto de suela Natural.', 'Diferentes largos: 55cm, 60cm y 65cm', 'Calidad Premium.', 'assets/img/products/basto-natural-1.jpg', 'assets/img/products/lomillo-natural-2.png', '', '', 1),
(41, 'LH-041', 'Alfombra', 175450.00, 149133.00, 25, 'Alfombras', 'Alfombras', 'Alfombras', '1,5 a 2 mm', '["1,5 a 2,0mm"]', 'A y B', 'Cantidad Unid.', 'unid.', 4.9, 24, 0, 'Tamaño Aproximado 3m2 (precio unico por unidad). | Espesor: 1,5 a 2 mm | * Precios IVA incluido.', 'Tamaño Aproximado 3m2 (precio unico por unidad).', 'Espesor: 1,5 a 2 mm', 'Categoría: Alfombras - Alfombras', 'assets/img/products/alfombra-1.webp', 'assets/img/products/alfombra-2.webp', '', '', 1),
(42, 'LH-042', 'Lonja de Cuero Crudo', 50000.00, 42500.00, 25, 'Tiras de Cuero', 'Lonja', 'Lonja', '1.5 mm a 2mm', '["1.5 mm a 2mm"]', 'A y B', 'Cantidad Unid.', 'unid.', 4.9, 24, 0, 'ESPESOR: 1.5 mm a 2mm | VENTA: Paquete de 50 tiras | ANCHOS: de 3 cm y 5 mm | LARGOS: de  1.00 m a 1.10 m | USOS: Tiento | *Contamos con  diferentes medidas de ancho. | Consultanos por la opción que necesitás | * Precios IVA incluido.', 'ESPESOR: 1.5 mm a 2mm', 'VENTA: Paquete de 50 tiras', 'ANCHOS: de 3 cm y 5 mm', 'assets/img/products/lonja-de-cuero-crudo-1.webp', 'assets/img/products/lonja-de-cuero-crudo-2.jpg', 'assets/img/products/lonja-de-cuero-crudo-1.webp', '', 1),
(43, 'LH-043', 'Tiras de cuero', 60000.00, 51000.00, 25, 'Tiras de Cuero', 'Tiras de Cuero', 'Tiras de Cuero', '1,5mm a 2,5mm', '["1,5mm a 2,5mm"]', 'A y B', 'Cantidad Unid.', 'unid.', 4.9, 24, 0, 'ESPESOR: 1,5mm a 2,5mm | VENTA: bolsa de una docena de tiras (del mismo color). | ANCHOS: de 3 a 4 cm | LARGOS: de  1.05 m a 1.30 m | USOS: Confección de cintos. | * Precios IVA incluido.', 'ESPESOR: 1,5mm a 2,5mm', 'VENTA: bolsa de una docena de tiras (del mismo color).', 'ANCHOS: de 3 a 4 cm', 'assets/img/products/tiras-de-cuero-1.webp', '', '', '', 1);
