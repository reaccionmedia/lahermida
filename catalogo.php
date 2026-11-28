<?php
/**
 * Catálogo La Hermida PWA - Réplica fiel de:
 * 1) Datos/mock 1 hermida.png (Visual principal con logo La Hermida, título "Catálogo" en Merchant-ExtraBold,
 *    campana de notificaciones, buscador "Buscar Producto...", botón "Filtrar Catálogo" y grilla de cueros con
 *    Nombre, Categoría - Subcategoría en bordó, Espesor y Categorías: A y B)
 * 2) Datos/mock hermida filtro.png (Menú desplegable multinivel de categorías y subcategorías)
 * 3) Datos/detalle.png (Modal Detalles con Precio, Seleccionar Espesor, Seleccionar Categoría A ó B, Cantidad Mts² y botón Cotizar)
 */
require_once __DIR__ . '/includes/auth.php';
$currentUser = get_logged_user();
$isGuest = ($currentUser === null);
if (!$isGuest && (strtolower((string)($currentUser['role'] ?? '')) === 'cliente' || !empty($_SESSION['client_id']))) {
    $_SESSION['view_mode'] = 'cliente';
}
$pdo = get_db();

$q = isset($_GET['q']) ? sanitize_text($_GET['q']) : '';
$selectedCat = isset($_GET['cat']) ? sanitize_text($_GET['cat']) : 'All';

// Procesar favoritos y "Cotizar" desde el Modal Detalles (Datos/detalle.png)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (verify_csrf($csrf)) {
        $postAction = sanitize_text($_POST['post_action'] ?? '');

        if ($postAction === 'toggle_fav') {
            $productId = sanitize_int($_POST['product_id'] ?? 0);
            $newFav = 0;
            if ($productId > 0) {
                if (!isset($_SESSION['fav_products']) || !is_array($_SESSION['fav_products'])) {
                    $_SESSION['fav_products'] = [];
                }
                if (!empty($_SESSION['fav_products'][$productId])) {
                    unset($_SESSION['fav_products'][$productId]);
                    $newFav = 0;
                } else {
                    $_SESSION['fav_products'][$productId] = true;
                    $newFav = 1;
                }
            }
            if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode(['ok' => true, 'is_favorite' => $newFav]);
                exit;
            }
            header('Location: catalogo.php');
            exit;
        }

        if ($postAction === 'add_to_cart') {
            $prodId      = sanitize_int($_POST['product_id'] ?? 0);
            $rawQty      = sanitize_float($_POST['quantity'] ?? 1, 1.0);
            $qty         = max(1, (int)round($rawQty));
            $selEspesor  = sanitize_text($_POST['selected_espesor'] ?? '');
            $selCatAB    = sanitize_text($_POST['selected_categoria_ab'] ?? 'Categoría A');
            $cartSessionKey = get_cart_owner_key();

            $stmtP = $pdo->prepare("SELECT * FROM products WHERE id = :id LIMIT 1");
            $stmtP->execute([':id' => $prodId]);
            $prod = $stmtP->fetch();
            $stmtP->closeCursor();

            if ($prod) {
                if ($selEspesor === '') {
                    $selEspesor = trim((string)($prod['espesor'] ?? '1,0mm a 2,0mm'));
                }
                if ($selCatAB === '') {
                    $selCatAB = 'Categoría A';
                }
                $isCatB = (stripos($selCatAB, 'B') !== false && stripos($selCatAB, 'A y B') === false);
                $chosenPrice = ($isCatB && (float)($prod['price_b'] ?? 0) > 0)
                    ? (float)$prod['price_b']
                    : (float)$prod['price'];
                $unitShort = trim((string)($prod['unit_short'] ?? 'm²')) ?: 'm²';

                // Buscar si ya existe en el carrito la misma combinación de producto + espesor + categoría A/B
                $stmtExist = $pdo->prepare("
                    SELECT id, quantity FROM cart_items
                    WHERE product_id = :pid AND session_key = :sk AND espesor = :esp AND categoria_ab = :cab
                    LIMIT 1
                ");
                $stmtExist->execute([
                    ':pid' => (int)$prod['id'],
                    ':sk'  => $cartSessionKey,
                    ':esp' => $selEspesor,
                    ':cab' => $selCatAB,
                ]);
                $existingCartRow = $stmtExist->fetch();
                $stmtExist->closeCursor();

                if ($existingCartRow) {
                    $newCartQty = (int)$existingCartRow['quantity'] + $qty;
                    $stmtUpdCart = $pdo->prepare("
                        UPDATE cart_items
                        SET quantity = :qty, unit_price = :uprice
                        WHERE id = :id AND session_key = :sk
                    ");
                    $stmtUpdCart->execute([
                        ':qty'    => $newCartQty,
                        ':uprice' => $chosenPrice,
                        ':id'     => (int)$existingCartRow['id'],
                        ':sk'     => $cartSessionKey,
                    ]);
                } else {
                    $stmtInsCart = $pdo->prepare("
                        INSERT INTO cart_items (
                            session_key, product_id, product_name,
                            espesor, categoria_ab, unit_label,
                            unit_price, stock_available, quantity, is_confirmed
                        ) VALUES (
                            :sk, :pid, :pname,
                            :esp, :cab, :ulbl,
                            :uprice, :stk, :qty, 1
                        )
                    ");
                    $stmtInsCart->execute([
                        ':sk'     => $cartSessionKey,
                        ':pid'    => (int)$prod['id'],
                        ':pname'  => $prod['name'],
                        ':esp'    => $selEspesor,
                        ':cab'    => $selCatAB,
                        ':ulbl'   => $unitShort,
                        ':uprice' => $chosenPrice,
                        ':stk'    => max(1, (int)$prod['stock']),
                        ':qty'    => $qty,
                    ]);
                }

                if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
                    $stmtCartCnt = $pdo->prepare("SELECT COUNT(*) FROM cart_items WHERE session_key = :sk");
                    $stmtCartCnt->execute([':sk' => $cartSessionKey]);
                    $cartCount = (int)$stmtCartCnt->fetchColumn();
                    $stmtCartCnt->closeCursor();
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['ok' => true, 'cart_count' => $cartCount]);
                    exit;
                }

                header('Location: carrito.php');
                exit;
            }
        }
    }
}

// Consultar productos reales de La Hermida
$sql = "SELECT * FROM products WHERE 1=1";
$params = [];
if ($q !== '') {
    $qClean = trim($q);
    $variants = function_exists('get_search_variants') ? get_search_variants($qClean) : [$qClean];
    $conds = [];
    foreach ($variants as $idx => $v) {
        $key = ':q' . $idx;
        $conds[] = "(
            LOWER(name) LIKE $key
            OR LOWER(category) LIKE $key
            OR LOWER(subcategory) LIKE $key
            OR LOWER(subsubcategory) LIKE $key
            OR LOWER(espesor) LIKE $key
            OR LOWER(categorias_ab) LIKE $key
            OR LOWER(description) LIKE $key
            OR LOWER(sku) LIKE $key
        )";
        $params[$key] = '%' . mb_strtolower($v, 'UTF-8') . '%';
    }
    if (count($conds) > 0) {
        $sql .= " AND (" . implode(" OR ", $conds) . ")";
    }
}
$sql .= " ORDER BY id ASC";
$stmtProds = $pdo->prepare($sql);
$stmtProds->execute($params);
$catalogProducts = $stmtProds->fetchAll();

// Sincronizar favoritos de la sesión
$favSession = (isset($_SESSION['fav_products']) && is_array($_SESSION['fav_products'])) ? $_SESSION['fav_products'] : [];
foreach ($catalogProducts as &$pItem) {
    $pidItem = (int)($pItem['id'] ?? 0);
    $pItem['is_favorite'] = !empty($favSession[$pidItem]) ? 1 : 0;
}
unset($pItem);

// Endpoint AJAX para búsqueda instantánea
if (isset($_GET['ajax_search']) || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && isset($_GET['q']))) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'ok'       => true,
        'count'    => count($catalogProducts),
        'products' => array_map(function ($p) {
            return [
                'id'              => (int)$p['id'],
                'sku'             => $p['sku'],
                'name'            => $p['name'],
                'category'        => $p['category'],
                'subcategory'     => $p['subcategory'] ?? '',
                'subsubcategory'  => $p['subsubcategory'] ?? '',
                'espesor'         => $p['espesor'] ?? '1,0mm a 2,0mm',
                'categorias_ab'   => $p['categorias_ab'] ?? 'A y B',
                'price'           => (float)$p['price'],
                'price_b'         => (float)($p['price_b'] ?? 0),
                'price_formatted' => '$' . number_format((float)$p['price'], 0, ',', '.'),
                'image'           => $p['image'],
                'images'          => array_values(array_filter([$p['image'], $p['image_2'] ?? '', $p['image_3'] ?? '', $p['image_4'] ?? ''])),
                'is_favorite'     => (int)$p['is_favorite'],
            ];
        }, $catalogProducts),
    ]);
    exit;
}

$pageTitle = 'Catálogo - La Hermida';
$activePage = 'catalogo';

require_once __DIR__ . '/includes/header.php';
?>

<div class="harmony-layout <?php echo $isGuest ? 'harmony-layout-guest' : ''; ?>">
    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <div class="harmony-main <?php echo $isGuest ? 'harmony-main-guest' : ''; ?>">
        <?php require_once __DIR__ . '/includes/topbar.php'; ?>

        <main class="harmony-content hermida-catalog-main container-fluid">
            <!-- Cabecera Catálogo con Tipografía Merchant-ExtraBold y Campana (Réplica fiel de mock 1 hermida.png) -->
            <div class="hermida-catalog-header-row d-flex justify-content-between align-items-center mb-3">
                <h1 class="hermida-catalogo-title mb-0">Catálogo</h1>
                <a href="carrito.php" class="hermida-catalog-bell-btn" title="Ver mi cotización / notificaciones" aria-label="Notificaciones y Cotización">
                    <svg width="24" height="25" viewBox="0 0 24 24" fill="none" stroke="#61140C" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
                        <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
                    </svg>
                </a>
            </div>

            <!-- Barra de Búsqueda "Buscar Producto..." (mock 1 hermida.png) -->
            <div class="hermida-search-wrap mb-3">
                <div class="hermida-search-box">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#9E9E9E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input
                        type="search"
                        id="clientCatalogSearch"
                        placeholder="Buscar Producto..."
                        value="<?php echo e($q); ?>"
                        oninput="filterClientCatalog(this.value)"
                        onkeyup="filterClientCatalog(this.value)"
                    >
                </div>
            </div>

            <!-- Botón Bordó "Filtrar Catálogo" + Menú Desplegable Acordeón (mock 1 hermida.png & mock hermida filtro.png) -->
            <?php render_hermida_catalog_filter_dropdown($pdo, 'Filtrar Catálogo'); ?>

            <!-- Grilla de Productos del Catálogo (mock 1 hermida.png) -->
            <section class="hermida-catalog-grid-section">
                <?php if (count($catalogProducts) === 0): ?>
                    <div class="text-center py-5 px-3">
                        <h2 class="h6 fw-bold text-dark mb-1">No hay productos disponibles en el catálogo</h2>
                        <p class="text-secondary small mb-0">Próximamente encontrarás nuevos cueros y productos disponibles aquí.</p>
                    </div>
                <?php else: ?>
                    <div class="hermida-products-grid" id="clientCatalogGrid">
                        <?php foreach ($catalogProducts as $idx => $prod):
                            $isFav = ((int)$prod['is_favorite'] === 1);
                            $priceA = (float)($prod['price'] ?? 0);
                            $priceB = (float)($prod['price_b'] ?? 0);
                            if ($priceB <= 0) {
                                $priceB = round($priceA * 0.85);
                            }
                            $formattedPriceA = '$' . number_format($priceA, 0, ',', '.');
                            $formattedPriceB = '$' . number_format($priceB, 0, ',', '.');

                            $imgsArr = array_values(array_filter([
                                $prod['image'] ?? '',
                                $prod['image_2'] ?? '',
                                $prod['image_3'] ?? '',
                                $prod['image_4'] ?? '',
                            ]));
                            if (count($imgsArr) === 0) {
                                $imgsArr = ['assets/img/products/hermida-logo-placeholder.png'];
                            }
                            $imgsJsonAttr = htmlspecialchars(json_encode($imgsArr), ENT_QUOTES, 'UTF-8');

                            $filterMeta = harmony_get_product_filter_meta($prod);
                            $catName = trim((string)($prod['category'] ?? 'Vaquetas'));
                            $subName = trim((string)($prod['subcategory'] ?? ''));
                            $subsubName = trim((string)($prod['subsubcategory'] ?? ''));

                            // Subtítulo en bordó como en mock 1 hermida.png: "Vaquetas - Lados Vaqueta", "Vaquetas - Grupón Doble"
                            $catDisplayLine = $catName;
                            if ($subName !== '' && mb_strtolower($subName, 'UTF-8') !== mb_strtolower($catName, 'UTF-8')) {
                                $catDisplayLine = $catName . ' - ' . $subName;
                            }

                            $espesorText = trim((string)($prod['espesor'] ?? '1,0mm a 2,0mm'));
                            $catABText   = trim((string)($prod['categorias_ab'] ?? 'A y B'));
                            $unitLabel   = trim((string)($prod['unit_label'] ?? 'Cantidad Mts²')) ?: 'Cantidad Mts²';
                            $unitShort   = trim((string)($prod['unit_short'] ?? 'm²')) ?: 'm²';

                            $espOptions = $filterMeta['espesor_options'];
                            $catABOptions = ['Categoría A', 'Categoría B'];
                            if ($catABText === 'A') {
                                $catABOptions = ['Categoría A'];
                            } elseif ($catABText === 'B') {
                                $catABOptions = ['Categoría B'];
                            }

                            $prodJson = htmlspecialchars(json_encode([
                                'id'                    => (int)$prod['id'],
                                'sku'                   => $prod['sku'],
                                'name'                  => $prod['name'],
                                'category'              => $catName,
                                'subcategory'           => $subName,
                                'subsubcategory'        => $subsubName,
                                'cat_display'           => $catDisplayLine,
                                'espesor'               => $espesorText,
                                'espesor_options'       => $espOptions,
                                'categorias_ab'         => $catABText,
                                'categorias_ab_options' => $catABOptions,
                                'unit_label'            => $unitLabel,
                                'unit_short'            => $unitShort,
                                'price'                 => $formattedPriceA,
                                'price_b'               => $formattedPriceB,
                                'price_num'             => $priceA,
                                'price_b_num'           => $priceB,
                                'description'           => $prod['description'] ?? '',
                                'image'                 => $imgsArr[0],
                                'images'                => $imgsArr,
                                'is_favorite'           => $isFav ? 1 : 0,
                            ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

                            $searchHaystack = implode(' ', [
                                $prod['name'] ?? '',
                                $catName,
                                $subName,
                                $subsubName,
                                $espesorText,
                                $catABText,
                                $prod['description'] ?? '',
                                $prod['sku'] ?? '',
                            ]);
                        ?>
                        <article
                            class="hermida-product-card client-catalog-card"
                            data-name="<?php echo e($prod['name'] ?? ''); ?>"
                            data-category="<?php echo e($catName); ?>"
                            data-subcategory="<?php echo e($subName); ?>"
                            data-subsubcategory="<?php echo e($subsubName); ?>"
                            data-line="<?php echo e($catName); ?>"
                            data-subline="<?php echo e($subName); ?>"
                            data-muscles="<?php echo e($subsubName); ?>"
                            data-espesor="<?php echo e($espesorText); ?>"
                            data-categorias-ab="<?php echo e($catABText); ?>"
                            data-description="<?php echo e($prod['description'] ?? ''); ?>"
                            data-search="<?php echo e($searchHaystack); ?>"
                        >
                            <div class="hermida-card-img-box client-card-img-box" data-images='<?php echo $imgsJsonAttr; ?>' data-idx="0" onclick='openProductDetailModal(<?php echo $prodJson; ?>, this)' role="button">
                                <img src="<?php echo e($imgsArr[0]); ?>" alt="<?php echo e($prod['name']); ?>" class="hermida-card-img client-card-img" loading="<?php echo $idx < 10 ? 'eager' : 'lazy'; ?>" decoding="async">

                                <!-- Botón Favorito Cuadrado Redondeado Blanco Superior Derecho (mock 1 hermida.png) -->
                                <button
                                    type="button"
                                    class="hermida-fav-btn client-card-fav-btn <?php echo $isFav ? 'active' : ''; ?>"
                                    data-product-id="<?php echo (int)$prod['id']; ?>"
                                    onclick="event.stopPropagation(); toggleFavoriteProduct(<?php echo (int)$prod['id']; ?>, this)"
                                    aria-label="Favorito"
                                >
                                    <svg class="hermida-heart-svg" width="20" height="20" viewBox="0 0 24 24" fill="<?php echo $isFav ? '#61140C' : 'none'; ?>" stroke="<?php echo $isFav ? '#61140C' : '#1A1A1A'; ?>" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                                    </svg>
                                </button>

                                <?php if (count($imgsArr) > 1): ?>
                                <span class="client-card-arrow client-card-img-arrow arrow-left" onclick="event.stopPropagation(); cycleProductCardImage(this, -1)" role="button" aria-label="Imagen anterior">
                                    <img src="icons/Left.svg" alt="Anterior" width="24" height="24">
                                </span>
                                <span class="client-card-arrow client-card-img-arrow arrow-right" onclick="event.stopPropagation(); cycleProductCardImage(this, 1)" role="button" aria-label="Siguiente imagen">
                                    <img src="icons/Right arrow.svg" alt="Siguiente" width="24" height="24">
                                </span>
                                <?php endif; ?>
                            </div>

                            <div class="hermida-card-meta" onclick='openProductDetailModal(<?php echo $prodJson; ?>, this)' role="button">
                                <h2 class="hermida-card-title"><?php echo e($prod['name']); ?></h2>
                                <div class="hermida-card-subcat"><?php echo e($catDisplayLine); ?></div>
                                <div class="hermida-card-spec">Espesor: <?php echo e($espesorText); ?></div>
                                <div class="hermida-card-spec">Categorías: <?php echo e($catABText); ?></div>
                            </div>
                        </article>
                        <?php endforeach; ?>
                    </div>

                    <!-- Mensaje de Búsqueda Sin Resultados -->
                    <div id="catalogNoResults" class="text-center py-5 px-3 d-none">
                        <h3 class="h6 fw-bold text-dark mb-1">No se encontraron productos</h3>
                        <p class="text-secondary small mb-3">No hay coincidencias para el término o categoría seleccionada.</p>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="clearCatalogSearch()">Ver todo el catálogo</button>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>
</div>

<!-- MODAL DETALLES DEL PRODUCTO (Réplica 100% fiel de Datos/detalle.png) -->
<div class="modal fade" id="productDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered hermida-detail-dialog">
        <div class="modal-content hermida-detail-modal-content">
            <!-- Header: Flecha Atrás | Detalles | X Cerrar -->
            <div class="hermida-detail-header">
                <button type="button" class="hermida-detail-nav-btn" data-bs-dismiss="modal" aria-label="Volver">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#1A1A1A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="19" y1="12" x2="5" y2="12"></line>
                        <polyline points="12 19 5 12 12 5"></polyline>
                    </svg>
                </button>
                <h3 class="hermida-detail-header-title mb-0">Detalles</h3>
                <button type="button" class="hermida-detail-nav-btn" data-bs-dismiss="modal" aria-label="Cerrar">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#1A1A1A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            </div>

            <!-- Cuerpo del Modal -->
            <div class="hermida-detail-body" id="detailModalBody">
                <!-- Imagen Vertical Grande con Botón Favorito Cuadrado Blanco -->
                <div class="hermida-detail-img-box position-relative mb-3" id="detailModalImageBox" data-images="[]" data-idx="0">
                    <img id="detailModalImg" src="assets/img/products/hermida-logo-placeholder.png" alt="Producto" class="hermida-detail-main-img">
                    <span class="client-card-arrow arrow-left detail-modal-arrow" id="detailModalPrevBtn" onclick="cycleDetailModalImage(-1)" role="button" aria-label="Imagen anterior">‹</span>
                    <span class="client-card-arrow arrow-right detail-modal-arrow" id="detailModalNextBtn" onclick="cycleDetailModalImage(1)" role="button" aria-label="Siguiente imagen">›</span>

                    <button type="button" class="hermida-fav-btn hermida-detail-fav-btn" id="detailModalFavBtn" aria-label="Favorito">
                        <svg class="hermida-heart-svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#1A1A1A" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                        </svg>
                    </button>
                </div>

                <!-- Título, Categoría - Subcategoría en Bordó y Precio a la Derecha (Datos/detalle.png) -->
                <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                    <div>
                        <h4 id="detailModalName" class="hermida-detail-prod-name mb-1">Lados Bridge</h4>
                        <div id="detailModalCatSub" class="hermida-detail-prod-catsub">Vaquetas - Lados Vaqueta</div>
                    </div>
                    <div class="text-end flex-shrink-0">
                        <div class="hermida-detail-price-label">PRECIO</div>
                        <div id="detailModalPrice" class="hermida-detail-price-val">$41.000</div>
                    </div>
                </div>

                <!-- Formulario de Configuración y Cotización (3 Barras Bordó Redondeadas + Botón Cotizar) -->
                <form method="POST" action="catalogo.php" class="detail-add-order-bar hermida-quote-form mb-0" id="hermidaQuoteForm">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="post_action" value="add_to_cart">
                    <input type="hidden" name="product_id" id="detailModalProductId" value="0">
                    <input type="hidden" name="selected_espesor" id="detailInputEspesor" value="">
                    <input type="hidden" name="selected_categoria_ab" id="detailInputCatAB" value="Categoría A">

                    <!-- Barra 1: Seleccionar Espesor (Desplegable Personalizado Blanco Redondeado con Roboto Regular) -->
                    <div class="hermida-custom-dropdown-wrap mb-2" id="detailDropdownEspesorWrap">
                        <button
                            type="button"
                            class="hermida-pill-trigger"
                            id="detailTriggerEspesor"
                            onclick="toggleHermidaCustomDropdown('espesor', event)"
                            aria-expanded="false"
                        >
                            <span class="hermida-pill-trigger-text" id="detailLabelEspesor">Seleccionar Espesor</span>
                            <span class="hermida-pill-chevron" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="9 18 15 12 9 6"></polyline>
                                </svg>
                            </span>
                        </button>
                        <div class="hermida-custom-dropdown-menu d-none" id="detailMenuEspesor" role="listbox"></div>
                    </div>

                    <!-- Barra 2: Seleccionar Categoría A ó B (Desplegable Personalizado Blanco Redondeado con Roboto Regular) -->
                    <div class="hermida-custom-dropdown-wrap mb-2" id="detailDropdownCatABWrap">
                        <button
                            type="button"
                            class="hermida-pill-trigger"
                            id="detailTriggerCatAB"
                            onclick="toggleHermidaCustomDropdown('catab', event)"
                            aria-expanded="false"
                        >
                            <span class="hermida-pill-trigger-text" id="detailLabelCatAB">Seleccionar Categoría A ó B</span>
                            <span class="hermida-pill-chevron" aria-hidden="true">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#FFFFFF" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="9 18 15 12 9 6"></polyline>
                                </svg>
                            </span>
                        </button>
                        <div class="hermida-custom-dropdown-menu d-none" id="detailMenuCatAB" role="listbox"></div>
                    </div>

                    <!-- Barra 3: Cantidad Mts² | Value con Flechas Personalizadas Arriba / Abajo -->
                    <div class="hermida-pill-qty-wrap mb-3">
                        <label class="hermida-pill-qty-label mb-0" id="detailModalUnitLabel" for="detailModalQtyInput">Cantidad Mts²</label>
                        <div class="hermida-pill-qty-right">
                            <input
                                type="number"
                                step="1"
                                min="1"
                                name="quantity"
                                id="detailModalQtyInput"
                                class="hermida-pill-qty-input"
                                placeholder="Value"
                                value="1"
                                required
                            >
                            <div class="hermida-qty-arrows-stack">
                                <button type="button" class="hermida-qty-arrow-btn" onclick="stepHermidaDetailQty(1)" aria-label="Aumentar cantidad" title="Aumentar">
                                    <svg width="12" height="8" viewBox="0 0 12 8" fill="none" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="1.5 6.5 6 2 10.5 6.5"></polyline>
                                    </svg>
                                </button>
                                <button type="button" class="hermida-qty-arrow-btn" onclick="stepHermidaDetailQty(-1)" aria-label="Disminuir cantidad" title="Disminuir">
                                    <svg width="12" height="8" viewBox="0 0 12 8" fill="none" stroke="#FFFFFF" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                        <polyline points="1.5 1.5 6 6 10.5 1.5"></polyline>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Botón Inferior Centrado: Cotizar -->
                    <div class="text-center pt-1 pb-1">
                        <button type="submit" class="hermida-btn-cotizar btn-detail-add-order">
                            Cotizar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
