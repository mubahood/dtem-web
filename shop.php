<?php
$currentPage = 'shop';
$pageTitle = 'Health Products';
include 'config.php';
include 'functions.php';

$pageDescription = 'Shop DTEHM Health Ministries natural Ayurvedic health products — herbal supplements, syrups, teas, and capsules. Delivered across Uganda.';
include 'includes/header.php';

// Inputs
$selectedCategory = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search           = isset($_GET['search']) ? trim($_GET['search']) : '';
$sort             = isset($_GET['sort']) ? $_GET['sort'] : 'name_asc';

// Categories with product count
$categories = $pdo->query("
    SELECT pc.*, COUNT(p.id) as product_count
    FROM product_categories pc
    LEFT JOIN products p ON p.category = pc.id AND p.status = 'Active'
    GROUP BY pc.id
    ORDER BY pc.category
")->fetchAll(PDO::FETCH_ASSOC);

// Total all-active count
$totalCount = $pdo->query("SELECT COUNT(*) FROM products WHERE status = 'Active'")->fetchColumn();

// Sort mapping
$sortOptions = [
    'name_asc'    => ['label' => 'Name A–Z',       'col' => 'p.name',    'dir' => 'ASC'],
    'name_desc'   => ['label' => 'Name Z–A',       'col' => 'p.name',    'dir' => 'DESC'],
    'price_asc'   => ['label' => 'Price: Low–High', 'col' => 'COALESCE(p.price_2, p.price_1)', 'dir' => 'ASC'],
    'price_desc'  => ['label' => 'Price: High–Low', 'col' => 'COALESCE(p.price_2, p.price_1)', 'dir' => 'DESC'],
    'newest'      => ['label' => 'Newest First',   'col' => 'p.id',      'dir' => 'DESC'],
];
if (!array_key_exists($sort, $sortOptions)) $sort = 'name_asc';
$sortCol = $sortOptions[$sort]['col'];
$sortDir = $sortOptions[$sort]['dir'];

// Build query
$params = [];
$where  = ["p.status = 'Active'"];
if ($selectedCategory > 0) { $where[] = 'p.category = ?'; $params[] = $selectedCategory; }
if ($search !== '')         { $where[] = "(p.name LIKE ? OR p.tags LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; }
$whereStr = implode(' AND ', $where);

$sql  = "SELECT p.*, pc.category as category_name FROM products p
         LEFT JOIN product_categories pc ON p.category = pc.id
         WHERE {$whereStr} ORDER BY {$sortCol} {$sortDir}";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Build query-string helper
function shopUrl(array $override = []): string {
    $base = array_filter([
        'category' => $_GET['category'] ?? '',
        'search'   => $_GET['search']   ?? '',
        'sort'     => $_GET['sort']     ?? '',
    ]);
    $merged = array_merge($base, $override);
    $merged = array_filter($merged, fn($v) => $v !== '' && $v !== '0' && $v !== 0);
    return 'shop.php' . ($merged ? '?' . http_build_query($merged) : '');
}
?>

<style>
/* ── Shop page extras ─────────────────────────────────────── */
.shop-hero {
    background: linear-gradient(135deg, #01399a 0%, #012a73 60%, #014a1a 100%);
    padding: 120px 0 60px;
    color: #fff;
    position: relative;
    overflow: hidden;
}
.shop-hero::before {
    content: '';
    position: absolute; inset: 0;
    background: url('assets/images/hero-pattern.svg') repeat;
    opacity: 0.04;
}
.shop-hero h1 { color: #fff; font-size: clamp(2rem,4vw,3rem); margin-bottom: 0.5rem; }
.shop-hero p  { color: rgba(255,255,255,.85); font-size: 1.1rem; margin-bottom: 1.8rem; }

/* Search bar */
.shop-search-wrap { max-width: 560px; position: relative; }
.shop-search-wrap input {
    width: 100%;
    padding: 0.9rem 3.2rem 0.9rem 1.4rem;
    border: none;
    border-radius: 50px;
    font-size: 1rem;
    font-family: 'Inter', sans-serif;
    box-shadow: 0 4px 20px rgba(0,0,0,.15);
    outline: none;
    color: #1a1a1a;
}
.shop-search-wrap button {
    position: absolute; right: 6px; top: 50%; transform: translateY(-50%);
    background: #04a028; border: none; border-radius: 50%;
    width: 38px; height: 38px;
    color: #fff; cursor: pointer; font-size: 0.9rem;
    transition: background .2s;
}
.shop-search-wrap button:hover { background: #037a1e; }

/* Stats strip */
.shop-stats-strip {
    display: flex; gap: 2rem; flex-wrap: wrap;
    margin-top: 1.8rem;
}
.shop-stat { color: rgba(255,255,255,.9); font-size: 0.9rem; }
.shop-stat strong { color: #fff; font-size: 1.1rem; font-family: 'Poppins', sans-serif; }

/* Category pills */
.cat-pills { display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center; }
.cat-pill {
    display: inline-flex; align-items: center; gap: 0.35rem;
    padding: 0.45rem 1rem;
    border-radius: 50px;
    font-size: 0.85rem; font-weight: 600;
    text-decoration: none;
    border: 2px solid var(--gray-border);
    color: var(--gray-text);
    background: var(--white);
    transition: all .25s;
    white-space: nowrap;
}
.cat-pill:hover { border-color: var(--primary-blue); color: var(--primary-blue); }
.cat-pill.active {
    background: var(--primary-blue); border-color: var(--primary-blue);
    color: #fff; box-shadow: 0 4px 12px rgba(1,57,154,.25);
}
.cat-pill .count {
    background: rgba(0,0,0,.12); color: inherit;
    border-radius: 50px; padding: 0.05rem 0.45rem;
    font-size: 0.75rem; font-weight: 700;
}
.cat-pill.active .count { background: rgba(255,255,255,.25); }

/* Toolbar */
.shop-toolbar {
    display: flex; align-items: center; justify-content: space-between;
    flex-wrap: wrap; gap: 0.75rem;
    padding: 1rem 1.25rem;
    background: var(--white);
    border: 1px solid var(--gray-border);
    border-radius: 10px;
    margin-bottom: 1.5rem;
}
.shop-toolbar .result-info { color: var(--gray-text); font-size: 0.9rem; }
.shop-toolbar .result-info strong { color: var(--primary-blue); }
.sort-select {
    border: 1.5px solid var(--gray-border);
    border-radius: 8px;
    padding: 0.4rem 0.75rem;
    font-size: 0.85rem;
    font-family: 'Inter', sans-serif;
    color: var(--primary-blue);
    background: var(--white);
    cursor: pointer;
    outline: none;
}
.sort-select:focus { border-color: var(--primary-blue); }

/* Product cards — enhanced */
.product-card-v2 {
    background: var(--white);
    border: 1.5px solid var(--gray-border);
    border-radius: 14px;
    overflow: hidden;
    height: 100%;
    transition: all .35s cubic-bezier(.4,0,.2,1);
    display: flex; flex-direction: column;
}
.product-card-v2:hover {
    box-shadow: 0 20px 50px rgba(1,57,154,.13);
    transform: translateY(-5px);
    border-color: transparent;
}
.product-card-v2 .pc-img-wrap {
    position: relative;
    height: 220px;
    overflow: hidden;
    background: var(--gray-light);
    flex-shrink: 0;
}
.product-card-v2 .pc-img-wrap img {
    width: 100%; height: 100%; object-fit: cover;
    transition: transform .5s cubic-bezier(.4,0,.2,1);
}
.product-card-v2:hover .pc-img-wrap img { transform: scale(1.07); }

.pc-overlay {
    position: absolute; inset: 0;
    background: rgba(1,42,115,.55);
    display: flex; align-items: center; justify-content: center;
    opacity: 0; transition: opacity .3s;
}
.product-card-v2:hover .pc-overlay { opacity: 1; }
.pc-overlay a {
    background: #fff; color: var(--primary-blue);
    padding: 0.55rem 1.4rem; border-radius: 50px;
    font-weight: 700; font-size: 0.88rem;
    text-decoration: none;
    transform: translateY(10px); transition: transform .3s;
}
.product-card-v2:hover .pc-overlay a { transform: translateY(0); }

.pc-cat-badge {
    position: absolute; top: 0.75rem; left: 0.75rem;
    background: var(--primary-green); color: #fff;
    padding: 0.2rem 0.65rem; font-size: 0.68rem;
    font-weight: 700; letter-spacing: .5px; text-transform: uppercase;
    border-radius: 4px;
}
.pc-new-badge {
    position: absolute; top: 0.75rem; right: 0.75rem;
    background: #e63946; color: #fff;
    padding: 0.2rem 0.5rem; font-size: 0.68rem;
    font-weight: 700; border-radius: 4px; letter-spacing: .5px;
}
.pc-no-img {
    width: 100%; height: 100%;
    display: flex; align-items: center; justify-content: center;
}
.pc-no-img i { font-size: 3rem; color: var(--primary-blue); opacity: 0.15; }

.pc-body { padding: 1.1rem 1.2rem 1.3rem; display: flex; flex-direction: column; flex: 1; }
.pc-metric { font-size: 0.72rem; color: var(--primary-green); font-weight: 700; text-transform: uppercase; letter-spacing: .5px; margin-bottom: 0.3rem; }
.pc-name {
    font-size: 0.98rem; font-weight: 700;
    color: var(--primary-blue); line-height: 1.3;
    margin-bottom: 0.5rem;
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
}
.pc-price {
    font-size: 1.15rem; font-weight: 800;
    color: var(--primary-green); margin-bottom: 0.5rem;
}
.pc-desc {
    color: var(--gray-text); font-size: 0.82rem; line-height: 1.55;
    display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
    margin-bottom: 0.9rem; flex: 1;
}
.pc-btn {
    display: block; text-align: center;
    background: var(--primary-blue); color: #fff;
    padding: 0.6rem 1rem; border-radius: 8px;
    font-size: 0.85rem; font-weight: 700;
    text-decoration: none;
    transition: background .2s, transform .2s;
    margin-top: auto;
}
.pc-btn:hover { background: var(--dark-blue); color: #fff; transform: translateY(-1px); }

/* Search highlight */
.search-active-bar {
    background: #fffbeb; border: 1.5px solid #f0ad4e;
    border-radius: 8px; padding: 0.6rem 1rem;
    font-size: 0.88rem; color: #856404;
    display: flex; align-items: center; gap: 0.5rem;
    margin-bottom: 1rem;
}
.search-active-bar a { color: #856404; font-weight: 700; text-decoration: underline; }

/* Empty state */
.shop-empty {
    text-align: center; padding: 4rem 1rem;
    color: var(--gray-text);
}
.shop-empty i { font-size: 4rem; color: var(--gray-border); margin-bottom: 1rem; display: block; }
.shop-empty h3 { color: var(--primary-blue); margin-bottom: 0.5rem; }

/* Responsive */
@media (max-width: 575px) {
    .product-card-v2 .pc-img-wrap { height: 170px; }
    .pc-name { font-size: 0.88rem; }
    .pc-price { font-size: 1rem; }
    .pc-body { padding: 0.85rem 0.9rem 1rem; }
    .shop-hero { padding: 100px 0 40px; }
}
</style>

<!-- Shop Hero -->
<div class="shop-hero">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-8">
                <p style="color:rgba(255,255,255,.7);font-size:.85rem;text-transform:uppercase;letter-spacing:2px;margin-bottom:.5rem;">
                    <i class="fas fa-leaf me-1" style="color:#04a028;"></i> DTEHM Health Ministries
                </p>
                <h1>Natural Health Products</h1>
                <p>Ayurvedic herbal supplements, syrups, teas &amp; capsules — trusted by thousands of Ugandan families</p>

                <!-- Search bar -->
                <form method="GET" action="shop.php" class="shop-search-wrap">
                    <?php if ($selectedCategory): ?>
                    <input type="hidden" name="category" value="<?php echo $selectedCategory; ?>">
                    <?php endif; ?>
                    <input type="text" name="search" placeholder="Search products e.g. liver, cough, immunity…"
                           value="<?php echo htmlspecialchars($search); ?>" autocomplete="off">
                    <button type="submit"><i class="fas fa-search"></i></button>
                </form>

                <div class="shop-stats-strip">
                    <div class="shop-stat"><strong><?php echo $totalCount; ?></strong><br>Products</div>
                    <div class="shop-stat"><strong><?php echo count($categories); ?></strong><br>Categories</div>
                    <div class="shop-stat"><strong>UGX 35K+</strong><br>Starting from</div>
                    <div class="shop-stat"><strong>100%</strong><br>Natural &amp; Ayurvedic</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Main Shop Section -->
<section style="padding: 2.5rem 0 4rem; background: var(--gray-light);">
    <div class="container">

        <!-- Category pills -->
        <div class="cat-pills mb-4">
            <a href="<?php echo shopUrl(['category' => '', 'search' => $search, 'sort' => $sort]); ?>"
               class="cat-pill <?php echo $selectedCategory == 0 ? 'active' : ''; ?>">
                <i class="fas fa-th-large" style="font-size:.75rem;"></i> All Products
                <span class="count"><?php echo $totalCount; ?></span>
            </a>
            <?php foreach ($categories as $cat): if ($cat['product_count'] < 1) continue; ?>
            <a href="<?php echo shopUrl(['category' => $cat['id'], 'search' => $search, 'sort' => $sort]); ?>"
               class="cat-pill <?php echo $selectedCategory == $cat['id'] ? 'active' : ''; ?>">
                <?php echo htmlspecialchars($cat['category']); ?>
                <span class="count"><?php echo $cat['product_count']; ?></span>
            </a>
            <?php endforeach; ?>
        </div>

        <!-- Search active notice -->
        <?php if ($search !== ''): ?>
        <div class="search-active-bar">
            <i class="fas fa-search"></i>
            Showing results for <strong>"<?php echo htmlspecialchars($search); ?>"</strong>
            &mdash; <a href="<?php echo shopUrl(['search' => '']); ?>">Clear search</a>
        </div>
        <?php endif; ?>

        <!-- Toolbar -->
        <div class="shop-toolbar">
            <span class="result-info">
                <?php if (count($products) > 0): ?>
                Showing <strong><?php echo count($products); ?></strong> product<?php echo count($products) != 1 ? 's' : ''; ?>
                <?php if ($selectedCategory > 0): ?>
                in <strong><?php echo htmlspecialchars($categories[array_search($selectedCategory, array_column($categories, 'id'))]['category'] ?? ''); ?></strong>
                <?php endif; ?>
                <?php else: ?>
                <strong>No products found</strong>
                <?php endif; ?>
            </span>
            <form method="GET" action="shop.php" style="display:inline-flex;align-items:center;gap:.5rem;">
                <?php if ($selectedCategory): ?><input type="hidden" name="category" value="<?php echo $selectedCategory; ?>"><?php endif; ?>
                <?php if ($search !== ''): ?><input type="hidden" name="search" value="<?php echo htmlspecialchars($search); ?>"><?php endif; ?>
                <label for="sort-sel" style="font-size:.85rem;color:var(--gray-text);margin:0;">Sort:</label>
                <select name="sort" id="sort-sel" class="sort-select" onchange="this.form.submit()">
                    <?php foreach ($sortOptions as $key => $opt): ?>
                    <option value="<?php echo $key; ?>" <?php echo $sort === $key ? 'selected' : ''; ?>>
                        <?php echo $opt['label']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </form>
        </div>

        <!-- Products grid -->
        <?php if (empty($products)): ?>
        <div class="shop-empty">
            <i class="fas fa-search"></i>
            <h3>No products found</h3>
            <p>Try adjusting your search or browse all categories.</p>
            <a href="shop.php" class="btn-primary-custom mt-3" style="padding:.7rem 1.8rem;font-size:.9rem;">
                <i class="fas fa-arrow-left me-2"></i>Browse All Products
            </a>
        </div>
        <?php else: ?>
        <div class="row g-3 g-md-4">
            <?php foreach ($products as $i => $product):
                $displayPrice = !empty($product['price_2']) ? $product['price_2'] : $product['price_1'];
                $isNew = strtotime($product['created_at'] ?? '') > strtotime('-30 days');
            ?>
            <div class="col-6 col-md-4 col-lg-3">
                <div class="product-card-v2">
                    <!-- Image -->
                    <div class="pc-img-wrap">
                        <?php if (!empty($product['feature_photo'])): ?>
                        <img src="<?php echo htmlspecialchars(API_STORAGE_URL . $product['feature_photo']); ?>"
                             alt="<?php echo htmlspecialchars($product['name']); ?>"
                             loading="<?php echo $i < 8 ? 'eager' : 'lazy'; ?>">
                        <?php else: ?>
                        <div class="pc-no-img"><i class="fas fa-leaf"></i></div>
                        <?php endif; ?>

                        <!-- Overlay -->
                        <div class="pc-overlay">
                            <a href="product-detail.php?id=<?php echo $product['id']; ?>">
                                <i class="fas fa-eye me-1"></i> View Details
                            </a>
                        </div>

                        <?php if (!empty($product['category_name'])): ?>
                        <span class="pc-cat-badge"><?php echo htmlspecialchars($product['category_name']); ?></span>
                        <?php endif; ?>
                        <?php if ($isNew): ?>
                        <span class="pc-new-badge">New</span>
                        <?php endif; ?>
                    </div>

                    <!-- Body -->
                    <div class="pc-body">
                        <?php if (!empty($product['metric']) && $product['metric'] !== 'piece'): ?>
                        <div class="pc-metric"><?php echo htmlspecialchars($product['metric']); ?></div>
                        <?php endif; ?>
                        <div class="pc-name"><?php echo htmlspecialchars($product['name']); ?></div>
                        <?php if ($displayPrice > 0): ?>
                        <div class="pc-price">UGX <?php echo number_format($displayPrice); ?></div>
                        <?php endif; ?>
                        <?php if (!empty($product['description'])): ?>
                        <p class="pc-desc"><?php echo htmlspecialchars(substr(strip_tags($product['description']), 0, 110)); ?></p>
                        <?php endif; ?>
                        <a href="product-detail.php?id=<?php echo $product['id']; ?>" class="pc-btn">
                            View Details <i class="fas fa-arrow-right ms-1" style="font-size:.75rem;"></i>
                        </a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

    </div>
</section>

<!-- CTA -->
<section style="background: linear-gradient(135deg, #01399a, #012a73); padding: 4rem 0;">
    <div class="container">
        <div class="row align-items-center g-4">
            <div class="col-lg-7">
                <h2 style="color:#fff;margin-bottom:.6rem;">Ready to Order?</h2>
                <p style="color:rgba(255,255,255,.85);margin-bottom:0;font-size:1.05rem;">
                    Download the DTEHM app to order at member prices, earn <strong style="color:#04a028;">8% commission</strong> on every referral sale, and track your health journey — all in one place.
                </p>
            </div>
            <div class="col-lg-5 text-lg-end">
                <div style="display:flex;flex-wrap:wrap;gap:.75rem;justify-content:flex-start;" class="justify-content-lg-end">
                    <a href="https://play.google.com/store/apps/details?id=com.dtehm.insurance"
                       target="_blank" rel="noopener noreferrer"
                       style="display:inline-flex;align-items:center;gap:.6rem;background:#04a028;color:#fff;padding:.85rem 1.8rem;border-radius:8px;font-weight:700;text-decoration:none;font-size:.95rem;">
                        <i class="fab fa-google-play" style="font-size:1.2rem;"></i>
                        <span>Get the App<br><small style="font-weight:400;font-size:.75rem;opacity:.9;">Order at member price</small></span>
                    </a>
                    <a href="contact.php"
                       style="display:inline-flex;align-items:center;gap:.6rem;background:transparent;color:#fff;padding:.85rem 1.8rem;border-radius:8px;font-weight:700;text-decoration:none;border:2px solid rgba(255,255,255,.5);font-size:.95rem;">
                        <i class="fas fa-phone"></i>
                        <span>Call to Order<br><small style="font-weight:400;font-size:.75rem;opacity:.9;">+256 782 284 788</small></span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>
