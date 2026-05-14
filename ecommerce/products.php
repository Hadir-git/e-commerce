<?php
session_start();
include "config/db.php";

$isLoggedIn = isset($_SESSION['user']);
if($isLoggedIn){
    $userName = $_SESSION['user']['name'];
    $userId = $_SESSION['user']['id'];
}

if(!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
$cart_count = array_sum($_SESSION['cart']);

// Récupérer la catégorie sélectionnée
$selected_category = isset($_GET['category']) ? (int)$_GET['category'] : 0;

// Paramètres de pagination
$products_per_page = 12;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $products_per_page;

// Construction de la requête avec filtre par catégorie
$where_conditions = ["p.is_available = 1"];

if($selected_category > 0){
    $where_conditions[] = "p.category_id = $selected_category";
}

// Filtre par recherche
$search_term = isset($_GET['search']) ? trim($_GET['search']) : '';
if($search_term !== ''){
    $where_conditions[] = "(p.name LIKE '%$search_term%' OR p.description LIKE '%$search_term%')";
}

// Filtre par prix
$price_min = isset($_GET['price_min']) ? (float)$_GET['price_min'] : 0;
if($price_min > 0){
    $where_conditions[] = "p.price >= $price_min";
}

$price_max = isset($_GET['price_max']) ? (float)$_GET['price_max'] : 0;
if($price_max > 0){
    $where_conditions[] = "p.price <= $price_max";
}

// Tri
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
switch($sort) {
    case 'price_asc': $order_by = "p.price ASC"; break;
    case 'price_desc': $order_by = "p.price DESC"; break;
    case 'name_asc': $order_by = "p.name ASC"; break;
    case 'name_desc': $order_by = "p.name DESC"; break;
    default: $order_by = "p.created_at DESC";
}

// Compter le nombre total de produits
$count_sql = "SELECT COUNT(*) as total FROM products p WHERE " . implode(" AND ", $where_conditions);
$count_result = $conn->query($count_sql);
$total_products = $count_result->fetch_assoc()['total'];
$total_pages = ceil($total_products / $products_per_page);

// Récupérer les produits
$sql = "SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE " . implode(" AND ", $where_conditions) . " 
        ORDER BY $order_by 
        LIMIT $offset, $products_per_page";

$products = $conn->query($sql);

// Récupérer toutes les catégories pour le filtre
$categories = $conn->query("SELECT * FROM categories ORDER BY name");
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Nos Produits - ShopEase</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',sans-serif;background:#f5f5f5;}
        .header{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;padding:1rem 0;position:sticky;top:0;}
        .container{max-width:1400px;margin:0 auto;padding:0 20px;}
        .nav{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;}
        .logo a{color:white;text-decoration:none;font-size:1.8rem;}
        .nav-links{display:flex;gap:20px;align-items:center;}
        .nav-links a{color:white;text-decoration:none;}
        .cart-icon{position:relative;}
        .cart-count{position:absolute;top:-8px;right:-12px;background:#ff4757;border-radius:50%;padding:2px 6px;font-size:12px;}
        .user-menu{position:relative;cursor:pointer;}
        .user-dropdown{position:absolute;top:100%;right:0;background:white;color:#333;min-width:180px;border-radius:5px;box-shadow:0 5px 15px rgba(0,0,0,0.2);display:none;}
        .user-menu:hover .user-dropdown{display:block;}
        .user-dropdown a{display:block;padding:10px 15px;color:#333;border-bottom:1px solid #eee;}
        .page-title{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;padding:40px 0;text-align:center;}
        .main-content{padding:40px 0;}
        .content-wrapper{display:flex;gap:30px;}
        .sidebar{width:280px;flex-shrink:0;}
        .filter-card{background:white;border-radius:10px;padding:20px;margin-bottom:20px;box-shadow:0 2px 10px rgba(0,0,0,0.1);}
        .filter-card h3{margin-bottom:15px;}
        .category-list{list-style:none;}
        .category-list li{margin-bottom:10px;}
        .category-list a{color:#666;text-decoration:none;display:block;padding:5px 10px;border-radius:5px;}
        .category-list a:hover,.category-list a.active{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;}
        .price-range{display:flex;gap:10px;}
        .price-range input{width:50%;padding:10px;border:1px solid #ddd;border-radius:5px;}
        .filter-actions{display:flex;gap:10px;margin-top:15px;}
        .btn-filter{flex:1;padding:10px;background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;border:none;border-radius:5px;cursor:pointer;}
        .btn-reset{flex:1;padding:10px;background:#f0f0f0;color:#333;border:none;border-radius:5px;cursor:pointer;text-align:center;text-decoration:none;display:inline-block;}
        .products-area{flex:1;}
        .products-header{background:white;padding:15px 20px;border-radius:10px;margin-bottom:20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;}
        .products-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:25px;}
        .product-card{background:white;border-radius:10px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,0.1);transition:transform 0.3s;}
        .product-card:hover{transform:translateY(-5px);}
        .product-image{width:100%;height:250px;object-fit:cover;}
        .product-badge{position:absolute;top:10px;left:10px;background:#ff4757;color:white;padding:5px 10px;border-radius:5px;font-size:12px;}
        .product-info{padding:20px;}
        .product-category{color:#667eea;font-size:12px;text-transform:uppercase;margin-bottom:5px;}
        .product-title{font-size:1.1rem;font-weight:bold;margin-bottom:10px;}
        .product-title a{color:#333;text-decoration:none;}
        .product-price{font-size:1.3rem;color:#667eea;font-weight:bold;margin-bottom:10px;}
        .product-actions{display:flex;gap:10px;}
        .btn{flex:1;padding:10px;border:none;border-radius:5px;cursor:pointer;text-align:center;text-decoration:none;}
        .btn-primary{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;}
        .btn-secondary{background:#f0f0f0;color:#333;}
        .pagination{display:flex;justify-content:center;gap:10px;margin-top:40px;flex-wrap:wrap;}
        .pagination a{padding:10px 15px;background:white;border:1px solid #ddd;border-radius:5px;text-decoration:none;color:#333;}
        .pagination a.active,.pagination a:hover{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;}
        .footer{background:#2c3e50;color:white;padding:40px 0 20px;margin-top:50px;}
        .footer-bottom{text-align:center;padding-top:20px;border-top:1px solid #34495e;}
        .toast{position:fixed;bottom:20px;right:20px;background:#4CAF50;color:white;padding:15px 25px;border-radius:5px;z-index:1000;animation:slideIn 0.3s;}
        @keyframes slideIn{from{transform:translateX(100%);opacity:0;}to{transform:translateX(0);opacity:1;}}
        .empty-products{text-align:center;padding:60px;background:white;border-radius:10px;}
        @media(max-width:992px){.content-wrapper{flex-direction:column;}.sidebar{width:100%;}}
        @media(max-width:768px){.products-grid{grid-template-columns:repeat(auto-fill,minmax(250px,1fr));}}
    </style>
</head>
<body>

<header class="header">
    <div class="container">
        <div class="nav">
            <div class="logo"><a href="index.php">🛍️ ShopEase</a></div>
            <div class="nav-links">
                <a href="index.php">Accueil</a>
                <a href="products.php">Produits</a>
                <a href="cart.php" class="cart-icon">Panier <span class="cart-count"><?php echo $cart_count; ?></span></a>
                <?php if($isLoggedIn): ?>
                    <div class="user-menu"><a href="#"><?php echo htmlspecialchars($userName); ?> ▼</a>
                        <div class="user-dropdown"><a href="profile.php">Mon profil</a><a href="orders.php">Mes commandes</a><a href="logout.php">Déconnexion</a></div>
                    </div>
                <?php else: ?>
                    <a href="auth/login.php">Connexion</a><a href="auth/register.php">Inscription</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>

<section class="page-title">
    <div class="container">
        <h1><?php 
            if($selected_category > 0){
                $cat_name = $conn->query("SELECT name FROM categories WHERE id = $selected_category")->fetch_assoc();
                echo htmlspecialchars($cat_name['name']);
            } else {
                echo "Tous nos produits";
            }
        ?></h1>
        <p>Découvrez notre collection exceptionnelle</p>
    </div>
</section>

<section class="main-content">
    <div class="container">
        <div class="content-wrapper">
            <aside class="sidebar">
                <div class="filter-card">
                    <h3>Catégories</h3>
                    <ul class="category-list">
                        <li><a href="products.php" class="<?php echo $selected_category == 0 ? 'active' : ''; ?>">Tous les produits</a></li>
                        <?php while($cat = $categories->fetch_assoc()): ?>
                            <li><a href="?category=<?php echo $cat['id']; ?>" class="<?php echo $selected_category == $cat['id'] ? 'active' : ''; ?>"><?php echo htmlspecialchars($cat['name']); ?></a></li>
                        <?php endwhile; ?>
                    </ul>
                </div>
                <div class="filter-card">
                    <h3>Filtrer par prix</h3>
                    <form method="GET">
                        <?php if($selected_category > 0): ?><input type="hidden" name="category" value="<?php echo $selected_category; ?>"><?php endif; ?>
                        <div class="price-range">
                            <input type="number" name="price_min" placeholder="Min" value="<?php echo $price_min ?: ''; ?>">
                            <input type="number" name="price_max" placeholder="Max" value="<?php echo $price_max ?: ''; ?>">
                        </div>
                        <div class="filter-actions">
                            <button type="submit" class="btn-filter">Filtrer</button>
                            <a href="products.php<?php echo $selected_category > 0 ? '?category='.$selected_category : ''; ?>" class="btn-reset">Réinitialiser</a>
                        </div>
                    </form>
                </div>
            </aside>
            <div class="products-area">
                <div class="products-header">
                    <div class="products-count"><i class="fas fa-box"></i> <?php echo $total_products; ?> produit(s) trouvé(s)</div>
                    <div><label>Trier par :</label>
                        <select id="sort">
                            <option value="newest" <?php echo $sort == 'newest' ? 'selected' : ''; ?>>Plus récents</option>
                            <option value="price_asc" <?php echo $sort == 'price_asc' ? 'selected' : ''; ?>>Prix croissant</option>
                            <option value="price_desc" <?php echo $sort == 'price_desc' ? 'selected' : ''; ?>>Prix décroissant</option>
                            <option value="name_asc" <?php echo $sort == 'name_asc' ? 'selected' : ''; ?>>Nom A-Z</option>
                            <option value="name_desc" <?php echo $sort == 'name_desc' ? 'selected' : ''; ?>>Nom Z-A</option>
                        </select>
                    </div>
                </div>
                <div class="products-grid">
                    <?php if($products && $products->num_rows > 0): ?>
                        <?php while($product = $products->fetch_assoc()): ?>
                            <div class="product-card">
                                <div style="position:relative;">
                                    <img src="images/<?php echo $product['image'] ?? 'placeholder.jpg'; ?>" class="product-image" onerror="this.src='images/placeholder.jpg'">
                                    <?php if($product['stock'] <= 0): ?>
                                        <div class="product-badge">Rupture</div>
                                    <?php elseif($product['stock'] < 5): ?>
                                        <div class="product-badge" style="background:#ff9800;">Plus que <?php echo $product['stock']; ?></div>
                                    <?php endif; ?>
                                </div>
                                <div class="product-info">
                                    <div class="product-category"><?php echo htmlspecialchars($product['category_name'] ?? 'Non catégorisé'); ?></div>
                                    <h3 class="product-title"><a href="product_details.php?id=<?php echo $product['id']; ?>"><?php echo htmlspecialchars($product['name']); ?></a></h3>
                                    <div class="product-price"><?php echo number_format($product['price'], 2); ?> €</div>
                                    <div class="product-actions">
                                        <button class="btn btn-primary add-to-cart" data-id="<?php echo $product['id']; ?>" data-name="<?php echo htmlspecialchars($product['name']); ?>" <?php echo $product['stock'] <= 0 ? 'disabled' : ''; ?>><i class="fas fa-shopping-cart"></i> Ajouter</button>
                                        <a href="product_details.php?id=<?php echo $product['id']; ?>" class="btn btn-secondary"><i class="fas fa-eye"></i> Voir</a>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="empty-products" style="grid-column:1/-1;">
                            <i class="fas fa-box-open" style="font-size:60px;color:#ddd;margin-bottom:20px;"></i>
                            <h3>Aucun produit trouvé</h3>
                            <p>Essayez de modifier vos filtres ou revenez plus tard.</p>
                            <a href="products.php" class="btn btn-primary" style="display:inline-block;margin-top:20px;">Voir tous les produits</a>
                        </div>
                    <?php endif; ?>
                </div>
                <?php if($total_pages > 1): ?>
                    <div class="pagination">
                        <?php for($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="?category=<?php echo $selected_category; ?>&page=<?php echo $i; ?>&sort=<?php echo $sort; ?>" class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                        <?php endfor; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<footer class="footer">
    <div class="container"><div class="footer-bottom"><p>&copy; 2024 ShopEase - Tous droits réservés</p></div></div>
</footer>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
// Tri des produits
$('#sort').on('change', function() {
    let url = new URL(window.location.href);
    url.searchParams.set('sort', $(this).val());
    url.searchParams.set('page', 1);
    window.location.href = url.toString();
});

// Ajouter au panier avec AJAX
$('.add-to-cart').on('click', function() {
    const button = $(this);
    if(button.prop('disabled')) return;
    
    $.ajax({
        url: 'add_to_cart.php',
        type: 'POST',
        data: { product_id: button.data('id') },
        dataType: 'json',
        success: function(data) {
            if(data.success) {
                $('.cart-count').text(data.cart_count);
                let toast = $('<div>').addClass('toast').html('✓ ' + button.data('name') + ' ajouté au panier !');
                $('body').append(toast);
                setTimeout(() => toast.fadeOut(300, function(){$(this).remove();}), 3000);
                button.html('<i class="fas fa-check"></i> Ajouté !');
                setTimeout(() => button.html('<i class="fas fa-shopping-cart"></i> Ajouter'), 2000);
            }
        }
    });
});
</script>
</body>
</html>