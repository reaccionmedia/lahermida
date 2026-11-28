<?php
/**
 * Configuración de Base de Datos La Hermida (PDO + Prepared Statements)
 * Incluye jerarquía multinivel de Categorías -> Subcategorías -> Variantes,
 * Espesores, Calidades A y B, y Unidades (Mts², Kg, Unidad).
 */

if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(403);
    exit('Acceso denegado.');
}

require_once __DIR__ . '/../app/bootstrap.php';

$localEnvFile = __DIR__ . '/../data/.env.php';
if (is_file($localEnvFile)) {
    $envCfg = @include $localEnvFile;
    if (is_array($envCfg)) {
        foreach ($envCfg as $ek => $ev) {
            if (is_string($ek) && $ek !== '' && is_scalar($ev) && getenv($ek) === false) {
                @putenv($ek . '=' . (string)$ev);
            }
        }
    }
}

$reqHostDb = strtolower((string)preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? '')));
$defaultDbDriver = ($reqHostDb === '' || preg_match('/(\.alwaysdata\.net|\.freedev\.app|^localhost$|^127\.0\.0\.1$)/i', $reqHostDb))
    ? 'sqlite'
    : 'mysql';

if (!defined('DB_DRIVER')) define('DB_DRIVER', getenv('HERMIDA_DB_DRIVER') ?: (getenv('HARMONY_DB_DRIVER') ?: $defaultDbDriver));
if (!defined('DB_HOST'))   define('DB_HOST', getenv('HERMIDA_DB_HOST') ?: (getenv('HARMONY_DB_HOST') ?: 'localhost'));
if (!defined('DB_NAME'))   define('DB_NAME', getenv('HERMIDA_DB_NAME') ?: (getenv('HARMONY_DB_NAME') ?: 'u560916548_lahermida_app'));
if (!defined('DB_USER'))   define('DB_USER', getenv('HERMIDA_DB_USER') ?: (getenv('HARMONY_DB_USER') ?: 'u560916548_ReaCion4321'));
if (!defined('DB_PASS'))   define('DB_PASS', getenv('HERMIDA_DB_PASS') ?: (getenv('HARMONY_DB_PASS') ?: '@Reaccion4321'));

if (!function_exists('get_db')) {
    function get_db(): PDO {
        static $pdo = null;
        if ($pdo !== null) {
            return $pdo;
        }

        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            if (DB_DRIVER === 'mysql') {
                $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', DB_HOST, DB_NAME);
                $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            } else {
                throw new Exception('Usar SQLite local');
            }
        } catch (Throwable $e) {
            $isVercel = (bool)getenv('VERCEL');
            $repoDataDir = __DIR__ . '/../data';
            $dataDir = $isVercel ? (rtrim(sys_get_temp_dir(), '/\\') . '/lahermida_data') : $repoDataDir;
            if (!is_dir($dataDir)) {
                @mkdir($dataDir, 0755, true);
            }
            if (!$isVercel) {
                $htaccess = $dataDir . '/.htaccess';
                if (!file_exists($htaccess)) {
                    @file_put_contents($htaccess, "Deny from all\n");
                }
            }
            $dbFile = $dataDir . '/lahermida.sqlite';
            if ($isVercel && !file_exists($dbFile) && file_exists($repoDataDir . '/lahermida.sqlite')) {
                @copy($repoDataDir . '/lahermida.sqlite', $dbFile);
            }
            $pdo = new PDO('sqlite:' . $dbFile, null, null, $options);
            $pdo->exec('PRAGMA foreign_keys = ON;');
        }

        init_schema_and_seed($pdo);
        return $pdo;
    }
}

function ensure_password_resets_table(PDO $pdo): void {
    if (!empty($_SESSION['hermida_pw_resets_v1'])) {
        return;
    }

    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'mysql') {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `password_resets` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `account_type` VARCHAR(20) NOT NULL,
                `account_id` INT NOT NULL,
                `email` VARCHAR(150) DEFAULT '',
                `phone` VARCHAR(60) DEFAULT '',
                `channel` VARCHAR(20) NOT NULL,
                `token_hash` VARCHAR(64) NOT NULL,
                `request_code` VARCHAR(20) DEFAULT '',
                `expires_at` DATETIME NOT NULL,
                `used_at` DATETIME DEFAULT NULL,
                `ip_address` VARCHAR(60) DEFAULT '',
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX `idx_pw_resets_token` (`token_hash`),
                INDEX `idx_pw_resets_account` (`account_type`, `account_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    } else {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS password_resets (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                account_type TEXT NOT NULL,
                account_id INTEGER NOT NULL,
                email TEXT DEFAULT '',
                phone TEXT DEFAULT '',
                channel TEXT NOT NULL,
                token_hash TEXT NOT NULL,
                request_code TEXT DEFAULT '',
                expires_at TEXT NOT NULL,
                used_at TEXT DEFAULT NULL,
                ip_address TEXT DEFAULT '',
                created_at TEXT DEFAULT CURRENT_TIMESTAMP
            )
        ");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_pw_resets_token ON password_resets(token_hash)");
        $pdo->exec("CREATE INDEX IF NOT EXISTS idx_pw_resets_account ON password_resets(account_type, account_id)");
    }

    $_SESSION['hermida_pw_resets_v1'] = 1;
}

function init_schema_and_seed(PDO $pdo): void {
    ensure_password_resets_table($pdo);

    $driver = $pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
    $isVercel = (bool)getenv('VERCEL');
    $lockDir = $isVercel ? (rtrim(sys_get_temp_dir(), '/\\') . '/lahermida_data') : (__DIR__ . '/../data');
    $lockFile = $lockDir . '/.schema_hermida_v1_' . $driver . '.lock';
    if (!empty($_SESSION['hermida_schema_v1']) && file_exists($lockFile)) {
        return;
    }
    if (file_exists($lockFile)) {
        $_SESSION['hermida_schema_v1'] = 1;
        return;
    }

    $isMysql = ($driver === 'mysql');

    if ($isMysql) {
        $pdo->exec("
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
        ");

        $pdo->exec("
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
        ");

        $pdo->exec("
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
        ");

        $pdo->exec("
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
        ");

        $pdo->exec("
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
        ");

        $pdo->exec("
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
        ");

        $pdo->exec("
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
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `categories` (
                `id` INT AUTO_INCREMENT PRIMARY KEY,
                `name` VARCHAR(120) NOT NULL UNIQUE,
                `subcategories` TEXT DEFAULT '',
                `display_order` INT NOT NULL DEFAULT 0,
                `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");
    } else {
        // SQLite local
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                username VARCHAR(100) NOT NULL UNIQUE,
                email VARCHAR(150) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                role VARCHAR(50) NOT NULL DEFAULT 'Admin',
                first_name VARCHAR(100) DEFAULT 'La Hermida',
                last_name VARCHAR(100) DEFAULT 'Admin',
                gender VARCHAR(30) DEFAULT 'Hombre',
                birth_date VARCHAR(50) DEFAULT '01 Enero 1968',
                phone VARCHAR(60) DEFAULT '+54 9 362 526 1183',
                company VARCHAR(120) DEFAULT 'La Hermida',
                razon_social VARCHAR(150) DEFAULT 'La Hermida',
                cuit_cuil VARCHAR(60) DEFAULT '',
                address VARCHAR(200) DEFAULT 'RN 16 - Km. 18.5, Resistencia, Chaco',
                avatar VARCHAR(255) DEFAULT 'assets/img/avatars/cameron.webp',
                notify_all INTEGER DEFAULT 0,
                notify_orders INTEGER DEFAULT 1,
                notify_messages INTEGER DEFAULT 1,
                notify_low_stock INTEGER DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS products (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                sku VARCHAR(60) NOT NULL,
                name VARCHAR(150) NOT NULL,
                price DECIMAL(12,2) NOT NULL DEFAULT 0,
                price_b DECIMAL(12,2) NOT NULL DEFAULT 0,
                stock INTEGER NOT NULL DEFAULT 25,
                category VARCHAR(120) NOT NULL DEFAULT 'Vaquetas',
                subcategory VARCHAR(120) DEFAULT 'Lados Vaqueta',
                subsubcategory VARCHAR(120) DEFAULT '',
                espesor VARCHAR(120) DEFAULT '1,0mm a 2,0mm',
                espesor_options TEXT DEFAULT '',
                categorias_ab VARCHAR(40) DEFAULT 'A y B',
                unit_label VARCHAR(60) DEFAULT 'Cantidad Mts²',
                unit_short VARCHAR(25) DEFAULT 'm²',
                rating DECIMAL(3,1) DEFAULT 4.9,
                reviews_count INTEGER DEFAULT 24,
                is_favorite INTEGER DEFAULT 0,
                description TEXT,
                bullet_1 VARCHAR(255),
                bullet_2 VARCHAR(255),
                bullet_3 VARCHAR(255),
                image VARCHAR(255) NOT NULL,
                image_2 VARCHAR(255) DEFAULT '',
                image_3 VARCHAR(255) DEFAULT '',
                image_4 VARCHAR(255) DEFAULT '',
                in_catalog INTEGER DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS clients (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name VARCHAR(150) NOT NULL,
                first_name VARCHAR(100) DEFAULT '',
                last_name VARCHAR(100) DEFAULT '',
                email VARCHAR(150) NOT NULL,
                phone VARCHAR(60) NOT NULL,
                gender VARCHAR(40) DEFAULT 'Hombre',
                birth_date VARCHAR(60) DEFAULT '01 Enero 1985',
                company VARCHAR(120) DEFAULT '',
                razon_social VARCHAR(150) DEFAULT '',
                cuit_cuil VARCHAR(60) DEFAULT '',
                address VARCHAR(200) DEFAULT 'Resistencia, Chaco',
                password_hash VARCHAR(255) DEFAULT '',
                orders_count INTEGER NOT NULL DEFAULT 0,
                avatar VARCHAR(255) DEFAULT 'assets/img/avatars/cameron.webp',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS messages (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                owner_user_id INTEGER NOT NULL DEFAULT 0,
                owner_client_id INTEGER NOT NULL DEFAULT 0,
                owner_email VARCHAR(150) DEFAULT '',
                sender VARCHAR(150) NOT NULL,
                email VARCHAR(150) DEFAULT 'ventas@lahermida.com',
                label VARCHAR(60) DEFAULT '',
                subject VARCHAR(255) NOT NULL,
                body TEXT,
                folder VARCHAR(50) NOT NULL DEFAULT 'Principal',
                is_starred INTEGER NOT NULL DEFAULT 0,
                is_checked INTEGER NOT NULL DEFAULT 0,
                is_unread INTEGER NOT NULL DEFAULT 1,
                time_label VARCHAR(40) NOT NULL DEFAULT '8:38 AM',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS orders (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_id INTEGER NOT NULL DEFAULT 0,
                client_id INTEGER NOT NULL DEFAULT 0,
                order_code VARCHAR(30) NOT NULL,
                client_name VARCHAR(150) NOT NULL,
                client_email VARCHAR(150) DEFAULT '',
                client_avatar VARCHAR(255) DEFAULT 'assets/img/avatars/emanuel.webp',
                address VARCHAR(255) NOT NULL,
                company VARCHAR(150) DEFAULT '',
                razon_social VARCHAR(150) DEFAULT '',
                cuit_cuil VARCHAR(60) DEFAULT '',
                order_date VARCHAR(60) NOT NULL,
                date_iso VARCHAR(20) NOT NULL DEFAULT '2026-11-27',
                quantity_label VARCHAR(80) NOT NULL,
                amount DECIMAL(12,2) NOT NULL DEFAULT 0,
                status VARCHAR(50) NOT NULL DEFAULT 'Completo',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS order_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                order_id INTEGER NOT NULL,
                sku VARCHAR(50) NOT NULL,
                product_name VARCHAR(220) NOT NULL,
                espesor VARCHAR(100) DEFAULT '',
                categoria_ab VARCHAR(40) DEFAULT 'A',
                unit_label VARCHAR(40) DEFAULT 'Mts²',
                quantity INTEGER NOT NULL DEFAULT 1,
                unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
                total_price DECIMAL(12,2) NOT NULL DEFAULT 0
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS cart_items (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                session_key VARCHAR(120) NOT NULL DEFAULT '',
                product_id INTEGER NOT NULL DEFAULT 0,
                product_name VARCHAR(220) NOT NULL,
                espesor VARCHAR(100) DEFAULT '',
                categoria_ab VARCHAR(40) DEFAULT 'A',
                unit_label VARCHAR(40) DEFAULT 'Mts²',
                unit_price DECIMAL(12,2) NOT NULL DEFAULT 0,
                stock_available INTEGER NOT NULL DEFAULT 25,
                quantity INTEGER NOT NULL DEFAULT 1,
                is_confirmed INTEGER NOT NULL DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");

        $pdo->exec("
            CREATE TABLE IF NOT EXISTS categories (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                name VARCHAR(120) NOT NULL UNIQUE,
                subcategories TEXT DEFAULT '',
                display_order INTEGER NOT NULL DEFAULT 0,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
    }

    // Sembrar Categorías y Subcategorías Oficiales de La Hermida
    try {
        $cntCats = (int)$pdo->query("SELECT COUNT(*) FROM categories")->fetchColumn();
        if ($cntCats === 0) {
            $initialCategories = [
                'Cueros Enteros - Tapicería/Marroquinería' => ['Cueros Enteros'],
                'Vaquetas' => ['Cabezas Vaqueta', 'Lados Vaqueta', 'Grupón Doble'],
                'Suela Engrasada - Skirting' => ['Lados'],
                'Suela Zapatero' => ['Cabezas', 'Faldas', 'Grupón Zapatero'],
                'Descarnes' => ['Descarnes Natural', 'Descarnes Color (Gamuzón)'],
                'Cueros Crudos' => ['Cueros Crudos'],
                'Alfombras' => ['Alfombras'],
                'Bastos / Lomillos' => ['Bastos', 'Lomillos'],
                'Tiras de Cuero' => ['Lonja', 'Tiras de Cuero'],
            ];
            $insCat = $pdo->prepare("INSERT INTO categories (name, subcategories, display_order) VALUES (:n, :s, :o)");
            $order = 1;
            foreach ($initialCategories as $cName => $subList) {
                $insCat->execute([
                    ':n' => $cName,
                    ':s' => json_encode($subList, JSON_UNESCAPED_UNICODE),
                    ':o' => $order++
                ]);
            }
        }
    } catch (Throwable $e) {}

    // Sembrar los 43 productos reales de La Hermida desde includes/catalog_products.json
    try {
        $totalProducts = (int)$pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
        if ($totalProducts === 0) {
            $jsonPath = __DIR__ . '/catalog_products.json';
            if (file_exists($jsonPath)) {
                $catalogItems = json_decode((string)file_get_contents($jsonPath), true);
                if (is_array($catalogItems) && count($catalogItems) > 0) {
                    $insProd = $pdo->prepare("
                        INSERT INTO products (
                            sku, name, price, price_b, stock,
                            category, subcategory, subsubcategory,
                            espesor, espesor_options, categorias_ab,
                            unit_label, unit_short,
                            rating, reviews_count, is_favorite, description,
                            bullet_1, bullet_2, bullet_3,
                            image, image_2, image_3, image_4, in_catalog
                        ) VALUES (
                            :sku, :name, :price, :price_b, :stock,
                            :category, :subcategory, :subsubcategory,
                            :espesor, :espesor_options, :categorias_ab,
                            :unit_label, :unit_short,
                            :rating, :reviews_count, :is_favorite, :description,
                            :bullet_1, :bullet_2, :bullet_3,
                            :image, :image_2, :image_3, :image_4, 1
                        )
                    ");
                    foreach ($catalogItems as $item) {
                        $sku = trim((string)($item['sku'] ?? ''));
                        if ($sku === '') continue;
                        $espOpts = isset($item['espesor_options']) && is_array($item['espesor_options'])
                            ? json_encode($item['espesor_options'], JSON_UNESCAPED_UNICODE)
                            : json_encode([(string)($item['espesor'] ?? '1,0mm a 2,0mm')], JSON_UNESCAPED_UNICODE);
                        $insProd->execute([
                            ':sku'             => $sku,
                            ':name'            => (string)($item['name'] ?? ''),
                            ':price'           => (float)($item['price'] ?? 41000),
                            ':price_b'         => (float)($item['price_b'] ?? 36000),
                            ':stock'           => (int)($item['stock'] ?? 25),
                            ':category'        => (string)($item['category'] ?? 'Vaquetas'),
                            ':subcategory'     => (string)($item['subcategory'] ?? 'Lados Vaqueta'),
                            ':subsubcategory'  => (string)($item['subsubcategory'] ?? ''),
                            ':espesor'         => (string)($item['espesor'] ?? '1,0mm a 2,0mm'),
                            ':espesor_options' => $espOpts,
                            ':categorias_ab'   => (string)($item['categorias_ab'] ?? 'A y B'),
                            ':unit_label'      => (string)($item['unit_label'] ?? 'Cantidad Mts²'),
                            ':unit_short'      => (string)($item['unit_short'] ?? 'm²'),
                            ':rating'          => (float)($item['rating'] ?? 4.9),
                            ':reviews_count'   => (int)($item['reviews_count'] ?? 24),
                            ':is_favorite'     => (int)($item['is_favorite'] ?? 0),
                            ':description'     => (string)($item['description'] ?? ''),
                            ':bullet_1'        => (string)($item['bullet_1'] ?? ''),
                            ':bullet_2'        => (string)($item['bullet_2'] ?? ''),
                            ':bullet_3'        => (string)($item['bullet_3'] ?? ''),
                            ':image'           => (string)($item['image'] ?? 'assets/img/logo-hermida.png'),
                            ':image_2'         => (string)($item['image_2'] ?? ''),
                            ':image_3'         => (string)($item['image_3'] ?? ''),
                            ':image_4'         => (string)($item['image_4'] ?? ''),
                        ]);
                    }
                }
            }
        }
    } catch (Throwable $e) {}

    // Usuarios Administradores: 'Reaccion' / '@Reac4321' y 'LaHermida' / '@LaHermida2026'
    try {
        $stmtUser = $pdo->prepare("SELECT id FROM users WHERE LOWER(username) = LOWER(:u) LIMIT 1");
        $stmtUser->execute([':u' => 'Reaccion']);
        if (!$stmtUser->fetch()) {
            $hash = password_hash('@Reac4321', PASSWORD_DEFAULT);
            $insertAdmin = $pdo->prepare("
                INSERT INTO users (username, email, password_hash, role, first_name, last_name, gender, birth_date, phone, company, razon_social, address, avatar, notify_all, notify_orders, notify_messages, notify_low_stock)
                VALUES (:u, :e, :p, 'Master Admin', 'La Hermida', 'Admin', 'Hombre', '01 Enero 1968', '+54 9 362 526 1183', 'La Hermida', 'La Hermida', 'RN 16 - Km. 18.5, Resistencia, Chaco', 'assets/img/avatars/cameron.webp', 0, 1, 1, 1)
            ");
            $insertAdmin->execute([
                ':u' => 'Reaccion',
                ':e' => 'ventas@lahermida.com',
                ':p' => $hash
            ]);
        }

        $stmtLH = $pdo->prepare("SELECT id FROM users WHERE LOWER(username) = LOWER(:u) LIMIT 1");
        $stmtLH->execute([':u' => 'LaHermida']);
        if (!$stmtLH->fetch()) {
            $hashLH = password_hash('@LaHermida2026', PASSWORD_DEFAULT);
            $insLH = $pdo->prepare("
                INSERT INTO users (username, email, password_hash, role, first_name, last_name, gender, birth_date, phone, company, razon_social, address, avatar, notify_all, notify_orders, notify_messages, notify_low_stock)
                VALUES (:u, :e, :p, 'Admin', 'La Hermida', '', 'Hombre', '01 Enero 1968', '+54 9 362 526 1183', 'La Hermida', 'La Hermida', 'RN 16 - Km. 18.5, Resistencia, Chaco', 'assets/img/avatars/cameron.webp', 0, 1, 1, 1)
            ");
            $insLH->execute([
                ':u' => 'LaHermida',
                ':e' => 'admin@lahermida.com',
                ':p' => $hashLH
            ]);
        }
    } catch (Throwable $e) {}

    $_SESSION['hermida_schema_v1'] = 1;
    if (!is_dir($lockDir)) {
        @mkdir($lockDir, 0755, true);
    }
    @file_put_contents($lockFile, (string)time());
}

/**
 * Obtiene la estructura de Categorías y Subcategorías desde la tabla categories
 */
function get_categories_structure(PDO $pdo): array {
    try {
        $stmt = $pdo->query("SELECT name, subcategories FROM categories ORDER BY display_order ASC, id ASC");
        $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        if (count($rows) > 0) {
            $result = [];
            foreach ($rows as $r) {
                $cName = trim($r['name'] ?? '');
                if ($cName === '') continue;
                $subs = [];
                if (!empty($r['subcategories'])) {
                    $decoded = json_decode($r['subcategories'], true);
                    if (is_array($decoded)) {
                        $subs = $decoded;
                    } else {
                        $subs = array_filter(array_map('trim', explode(',', $r['subcategories'])));
                    }
                }
                $result[$cName] = array_values(array_unique($subs));
            }
            if (count($result) > 0) {
                return $result;
            }
        }
    } catch (Throwable $e) {}

    $cats = [];
    $rows = $pdo->query("SELECT DISTINCT category, subcategory FROM products WHERE TRIM(category) != '' ORDER BY category ASC, subcategory ASC")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rows as $r) {
        $c = trim($r['category'] ?? '');
        $s = trim($r['subcategory'] ?? '');
        if ($c === '') continue;
        if (!isset($cats[$c])) $cats[$c] = [];
        if ($s !== '' && !in_array($s, $cats[$c], true)) {
            $cats[$c][] = $s;
        }
    }
    return $cats;
}

/**
 * Guarda o actualiza la lista completa de categorías y subcategorías
 */
function save_categories_structure(PDO $pdo, array $categoriesData): bool {
    try {
        $pdo->beginTransaction();
        $pdo->exec("DELETE FROM categories");
        $ins = $pdo->prepare("INSERT INTO categories (name, subcategories, display_order) VALUES (:n, :s, :o)");
        $order = 1;
        foreach ($categoriesData as $cName => $subs) {
            $cClean = trim($cName);
            if ($cClean === '') continue;
            $subsClean = is_array($subs) ? array_values(array_filter(array_map('trim', $subs))) : [];
            $ins->execute([
                ':n' => $cClean,
                ':s' => json_encode($subsClean, JSON_UNESCAPED_UNICODE),
                ':o' => $order++
            ]);
        }
        $pdo->commit();
        return true;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        return false;
    }
}

/**
 * Retorna el árbol jerárquico completo de filtros de La Hermida (Réplica fiel de mock hermida filtro.png + web lahermida.com)
 * Soporta 3 niveles: Categoría -> Subcategoría -> Sub-subcategoría/Variante.
 */
function hermida_get_filter_tree(PDO $pdo): array {
    $defaultTree = [
        [
            'cat'      => 'Cueros Enteros - Tapicería/Marroquinería',
            'label'    => 'Cueros Enteros - Tapicería/Marroquinería',
            'children' => [
                ['sub' => 'Cuero Entero Negro', 'label' => 'Cuero Entero Negro', 'items' => []],
                ['sub' => 'Cuero Entero Suela', 'label' => 'Cuero Entero Suela', 'items' => []],
                ['sub' => 'Cuero Entero Blanco', 'label' => 'Cuero Entero Blanco', 'items' => []],
                ['sub' => 'Cuero Entero Rojo', 'label' => 'Cuero Entero Rojo', 'items' => []],
                ['sub' => 'Cuero Entero Verde', 'label' => 'Cuero Entero Verde', 'items' => []],
                ['sub' => 'Cuero Entero Gris Plata', 'label' => 'Cuero Entero Gris Plata', 'items' => []],
            ],
        ],
        [
            'cat'      => 'Vaquetas',
            'label'    => 'Vaquetas',
            'children' => [
                [
                    'sub'   => 'Cabezas Vaqueta',
                    'label' => 'Cabezas Vaqueta',
                    'items' => ['Cabezas Color', 'Cabezas Natural'],
                ],
                [
                    'sub'   => 'Lados Vaqueta',
                    'label' => 'Lados Vaqueta',
                    'items' => [
                        'Lados Vaqueta Bridge',
                        'Lados Vaqueta Natural',
                        'Lados Vaqueta Color',
                        'Lados Vaqueta Engrasado Natural',
                        'Lados Vaqueta Engrasado Color',
                    ],
                ],
                [
                    'sub'   => 'Grupón Doble',
                    'label' => 'Grupón Doble',
                    'items' => [
                        'Grupón Doble Natural',
                        'Grupón Doble Color',
                        'Grupón Doble Engrasado Natural',
                        'Grupón Doble Engrasado Color',
                    ],
                ],
            ],
        ],
        [
            'cat'      => 'Suela Engrasada - Skirting',
            'label'    => 'Suela Engrasada - Skirting',
            'children' => [
                [
                    'sub'   => 'Lados',
                    'label' => 'Lados',
                    'items' => ['Lados Natural', 'Lados Color'],
                ],
            ],
        ],
        [
            'cat'      => 'Suela Zapatero',
            'label'    => 'Suela Zapatero',
            'children' => [
                ['sub' => 'Cabezas', 'label' => 'Cabezas', 'items' => []],
                ['sub' => 'Faldas', 'label' => 'Faldas', 'items' => []],
                ['sub' => 'Grupón Zapatero', 'label' => 'Grupón Zapatero', 'items' => []],
            ],
        ],
        [
            'cat'      => 'Descarnes',
            'label'    => 'Descarnes',
            'children' => [
                ['sub' => 'Descarnes Natural', 'label' => 'Descarnes Natural', 'items' => []],
                ['sub' => 'Descarnes Color (Gamuzón)', 'label' => 'Descarnes Color (Gamuzón)', 'items' => []],
            ],
        ],
        [
            'cat'      => 'Cueros Crudos',
            'label'    => 'Cueros Crudos',
            'children' => [],
        ],
        [
            'cat'      => 'Alfombras',
            'label'    => 'Alfombras',
            'children' => [],
        ],
        [
            'cat'      => 'Bastos / Lomillos',
            'label'    => 'Bastos / Lomillos',
            'children' => [
                ['sub' => 'Bastos', 'label' => 'Bastos', 'items' => []],
                ['sub' => 'Lomillos', 'label' => 'Lomillos', 'items' => []],
            ],
        ],
        [
            'cat'      => 'Tiras de Cuero',
            'label'    => 'Tiras de Cuero',
            'children' => [
                ['sub' => 'Lonja', 'label' => 'Lonja de Cuero Crudo', 'items' => []],
                ['sub' => 'Tiras de Cuero', 'label' => 'Tiras de Cuero', 'items' => []],
            ],
        ],
    ];

    // Incorporar dinámicamente cualquier categoría nueva creada desde categorias.php
    try {
        $dbCats = get_categories_structure($pdo);
        $knownCats = array_map(fn($c) => mb_strtolower($c['cat'], 'UTF-8'), $defaultTree);
        foreach ($dbCats as $cName => $subs) {
            if (!in_array(mb_strtolower($cName, 'UTF-8'), $knownCats, true)) {
                $ch = [];
                foreach ($subs as $s) {
                    $ch[] = ['sub' => $s, 'label' => $s, 'items' => []];
                }
                $defaultTree[] = [
                    'cat'      => $cName,
                    'label'    => $cName,
                    'children' => $ch,
                ];
            }
        }
    } catch (Throwable $e) {}

    return $defaultTree;
}

/**
 * Extrae metadatos de filtro para un producto de La Hermida
 */
function harmony_get_product_filter_meta(array $prod): array {
    $cat = trim((string)($prod['category'] ?? 'Vaquetas'));
    $sub = trim((string)($prod['subcategory'] ?? ''));
    $subsub = trim((string)($prod['subsubcategory'] ?? ''));
    $espesor = trim((string)($prod['espesor'] ?? '1,0mm a 2,0mm'));
    $catAB = trim((string)($prod['categorias_ab'] ?? 'A y B'));

    $espOptions = [];
    if (!empty($prod['espesor_options'])) {
        $dec = is_array($prod['espesor_options'])
            ? $prod['espesor_options']
            : json_decode((string)$prod['espesor_options'], true);
        if (is_array($dec)) {
            $espOptions = array_values(array_filter(array_map('trim', $dec)));
        }
    }
    if (count($espOptions) === 0) {
        $espOptions = [$espesor];
    }

    return [
        'line'            => $cat,
        'subline'         => $sub,
        'subsubline'      => $subsub,
        'espesor'         => $espesor,
        'espesor_options' => $espOptions,
        'categorias_ab'   => $catAB,
        'muscles'         => array_values(array_filter([$subsub, $espesor, $catAB])),
    ];
}

/**
 * Renderiza el botón "Filtrar Catálogo" y el Popover/Modal multinivel (Réplica exacta de mock 1 hermida.png y mock hermida filtro.png)
 */
function render_hermida_catalog_filter_dropdown(PDO $pdo, string $btnLabel = 'Filtrar Catálogo'): void {
    $tree = hermida_get_filter_tree($pdo);
    ?>
    <div class="hermida-filter-bar-wrap position-relative mb-3">
        <button type="button" class="hermida-filter-trigger-btn" id="btnHermidaFilterTrigger" onclick="toggleHermidaFilterMenu(event)">
            <svg width="18" height="14" viewBox="0 0 18 14" fill="none" aria-hidden="true">
                <circle cx="2" cy="2" r="1.3" fill="currentColor"/>
                <line x1="5.5" y1="2" x2="16.5" y2="2" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                <circle cx="2" cy="7" r="1.3" fill="currentColor"/>
                <line x1="5.5" y1="7" x2="16.5" y2="7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                <circle cx="2" cy="12" r="1.3" fill="currentColor"/>
                <line x1="5.5" y1="12" x2="16.5" y2="12" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            </svg>
            <span id="hermidaFilterBtnText"><?php echo e($btnLabel); ?></span>
            <span class="hermida-filter-badge d-none" id="hermidaFilterActiveBadge">1</span>
        </button>

        <!-- Chips de filtro activo con opción de limpiar -->
        <div class="hermida-active-filter-chips d-none mt-2" id="hermidaActiveFilterChips"></div>

        <!-- Backdrop oscuro al abrir el filtro (mock hermida filtro.png) -->
        <div class="hermida-filter-backdrop d-none" id="hermidaFilterBackdrop" onclick="closeHermidaFilterMenu()"></div>

        <!-- Menú Acordeón Flotante Blanco (Réplica exacta de mock hermida filtro.png) -->
        <div class="hermida-filter-dropdown d-none" id="hermidaFilterDropdown" onclick="event.stopPropagation();">
            <div class="hermida-filter-tree-scroll">
                <!-- Opción Ver Todo -->
                <div class="hermida-tree-cat-block">
                    <button type="button" class="hermida-tree-cat-row is-all-row active" data-filter-cat="All" onclick="applyHermidaTreeFilter('All', 'All', 'All', 'Todos los Productos', this)">
                        <span>Todos los Productos</span>
                    </button>
                </div>

                <?php foreach ($tree as $cIdx => $catNode):
                    $catName = $catNode['cat'];
                    $catLabel = $catNode['label'];
                    $children = $catNode['children'] ?? [];
                    $hasChildren = count($children) > 0;
                    // En mock hermida filtro.png, Vaquetas aparece expandido por defecto
                    $isDefaultOpen = ($catName === 'Vaquetas');
                ?>
                <div class="hermida-tree-cat-block <?php echo $isDefaultOpen ? 'is-open' : ''; ?>" data-tree-cat="<?php echo e($catName); ?>">
                    <div class="hermida-tree-cat-header">
                        <button
                            type="button"
                            class="hermida-tree-cat-row"
                            data-filter-cat="<?php echo e($catName); ?>"
                            onclick="<?php echo $hasChildren ? "toggleHermidaTreeCat(this, '" . e(addslashes($catName)) . "')" : "applyHermidaTreeFilter('" . e(addslashes($catName)) . "', 'All', 'All', '" . e(addslashes($catLabel)) . "', this)"; ?>"
                        >
                            <span class="hermida-tree-cat-label"><?php echo e($catLabel); ?></span>
                            <span class="hermida-tree-chevron">
                                <svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M4.5 2.5L8 6L4.5 9.5"/>
                                </svg>
                            </span>
                        </button>
                    </div>

                    <?php if ($hasChildren): ?>
                    <div class="hermida-tree-sub-list <?php echo $isDefaultOpen ? '' : 'd-none'; ?>">
                        <!-- Ver todos los productos de esta categoría -->
                        <button
                            type="button"
                            class="hermida-tree-leaf-row hermida-tree-view-all-cat"
                            data-filter-cat="<?php echo e($catName); ?>"
                            data-filter-sub="All"
                            data-filter-subsub="All"
                            onclick="applyHermidaTreeFilter('<?php echo e(addslashes($catName)); ?>', 'All', 'All', '<?php echo e(addslashes($catLabel)); ?>', this)"
                        >
                            Ver todo en <?php echo e($catLabel); ?>
                        </button>

                        <?php foreach ($children as $subNode):
                            $subName = $subNode['sub'];
                            $subLabel = $subNode['label'];
                            $leafItems = $subNode['items'] ?? [];
                            $hasLeafs = count($leafItems) > 0;
                            // En mock hermida filtro.png, Cabezas Vaqueta aparece expandido mostrando Cabezas Color y Cabezas Natural
                            $isSubDefaultOpen = ($subName === 'Cabezas Vaqueta');
                        ?>
                        <div class="hermida-tree-sub-block <?php echo $isSubDefaultOpen ? 'is-open' : ''; ?>" data-tree-sub="<?php echo e($subName); ?>">
                            <button
                                type="button"
                                class="hermida-tree-sub-row"
                                data-filter-cat="<?php echo e($catName); ?>"
                                data-filter-sub="<?php echo e($subName); ?>"
                                onclick="<?php echo $hasLeafs ? "toggleHermidaTreeSub(this, '" . e(addslashes($catName)) . "', '" . e(addslashes($subName)) . "')" : "applyHermidaTreeFilter('" . e(addslashes($catName)) . "', '" . e(addslashes($subName)) . "', 'All', '" . e(addslashes($catLabel . ' - ' . $subLabel)) . "', this)"; ?>"
                            >
                                <span><?php echo e($subLabel); ?></span>
                                <span class="hermida-tree-chevron">
                                    <svg width="11" height="11" viewBox="0 0 12 12" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M4.5 2.5L8 6L4.5 9.5"/>
                                    </svg>
                                </span>
                            </button>

                            <?php if ($hasLeafs): ?>
                            <div class="hermida-tree-leaf-list <?php echo $isSubDefaultOpen ? '' : 'd-none'; ?>">
                                <?php foreach ($leafItems as $leafName): ?>
                                <button
                                    type="button"
                                    class="hermida-tree-leaf-row"
                                    data-filter-cat="<?php echo e($catName); ?>"
                                    data-filter-sub="<?php echo e($subName); ?>"
                                    data-filter-subsub="<?php echo e($leafName); ?>"
                                    onclick="applyHermidaTreeFilter('<?php echo e(addslashes($catName)); ?>', '<?php echo e(addslashes($subName)); ?>', '<?php echo e(addslashes($leafName)); ?>', '<?php echo e(addslashes($subLabel . ' - ' . $leafName)); ?>', this)"
                                >
                                    <?php echo e($leafName); ?>
                                </button>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php
}

// Funciones puente de compatibilidad para vistas que llaman a los helpers heredados
function render_catalog_mobile_filter_trigger(string $btnLabel = 'Filtrar Catálogo'): void {
    $pdo = get_db();
    render_hermida_catalog_filter_dropdown($pdo, $btnLabel);
}

function render_catalog_filter_sidebar_html(PDO $pdo): void {
    // En La Hermida el filtro es el botón + menú desplegable acordeón del mockup 2 (mock hermida filtro.png)
}

function render_catalog_mobile_drawer_html(PDO $pdo): void {
    // Integrado en render_hermida_catalog_filter_dropdown()
}
