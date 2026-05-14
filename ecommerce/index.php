<?php
session_start();
include "config/db.php";

$isLoggedIn = isset($_SESSION['user']);
if($isLoggedIn){
    $userName = $_SESSION['user']['name'];
    $userId = $_SESSION['user']['id'];
}

// Créer les tables si elles n'existent pas
$conn->query("
    CREATE TABLE IF NOT EXISTS categories (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(100) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )
");

$conn->query("
    CREATE TABLE IF NOT EXISTS products (
        id INT PRIMARY KEY AUTO_INCREMENT,
        name VARCHAR(255) NOT NULL,
        description TEXT,
        price DECIMAL(10,2) NOT NULL,
        image VARCHAR(255),
        category_id INT,
        stock INT DEFAULT 0,
        is_available BOOLEAN DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        sold_count INT DEFAULT 0
    )
");

// Insérer catégories par défaut
$conn->query("INSERT IGNORE INTO categories (id, name) VALUES (1, 'Électronique'), (2, 'Vêtements'), (3, 'Maison'), (4, 'Sports')");

$products_per_page = 8;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $products_per_page;

$total_query = $conn->query("SELECT COUNT(*) as total FROM products WHERE is_available = 1");
$total_products = $total_query->fetch_assoc()['total'];
$total_pages = ceil($total_products / $products_per_page);

$products = $conn->query("SELECT * FROM products WHERE is_available = 1 ORDER BY created_at DESC LIMIT $offset, $products_per_page");
$categories = $conn->query("SELECT * FROM categories ORDER BY name");

if(!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
$cart_count = array_sum($_SESSION['cart']);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ShopEase - Boutique en ligne</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',sans-serif;background:#f5f5f5;}
        .header{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;padding:1rem 0;position:sticky;top:0;z-index:1000;}
        .container{max-width:1200px;margin:0 auto;padding:0 20px;}
        .nav{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;}
        .logo a{color:white;text-decoration:none;font-size:1.8rem;}
        .nav-links{display:flex;gap:20px;align-items:center;flex-wrap:wrap;}
        .nav-links a{color:white;text-decoration:none;}
        .cart-icon{position:relative;}
        .cart-count{position:absolute;top:-8px;right:-12px;background:#ff4757;border-radius:50%;padding:2px 6px;font-size:12px;}
        .user-menu{position:relative;cursor:pointer;}
        .user-dropdown{position:absolute;top:100%;right:0;background:white;color:#333;min-width:150px;border-radius:5px;box-shadow:0 5px 15px rgba(0,0,0,0.2);display:none;}
        .user-menu:hover .user-dropdown{display:block;}
        .user-dropdown a{display:block;padding:10px 15px;color:#333;border-bottom:1px solid #eee;}
        .hero{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;padding:60px 0;text-align:center;}
        .hero h1{font-size:3rem;margin-bottom:20px;}
        .search-bar{max-width:500px;margin:0 auto;display:flex;}
        .search-bar input{flex:1;padding:12px;border:none;border-radius:5px 0 0 5px;}
        .search-bar button{padding:12px 20px;background:#ff4757;border:none;border-radius:0 5px 5px 0;cursor:pointer;color:white;}
        .products-section{padding:50px 0;}
        .section-title{text-align:center;font-size:2.5rem;margin-bottom:40px;}
        .filters{display:flex;justify-content:space-between;margin-bottom:30px;flex-wrap:wrap;gap:15px;}
        .category-filter{display:flex;gap:10px;flex-wrap:wrap;}
        .category-btn{padding:8px 16px;background:white;border:1px solid #ddd;border-radius:5px;cursor:pointer;}
        .category-btn:hover,.category-btn.active{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;}
        .products-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:30px;}
        .product-card{background:white;border-radius:10px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,0.1);transition:transform 0.3s;}
        .product-card:hover{transform:translateY(-5px);}
        .product-image{width:100%;height:250px;object-fit:cover;}
        .product-info{padding:20px;}
        .product-title{font-size:1.2rem;font-weight:bold;margin-bottom:10px;}
        .product-price{font-size:1.5rem;color:#667eea;font-weight:bold;margin-bottom:15px;}
        .product-actions{display:flex;gap:10px;}
        .btn{flex:1;padding:10px;border:none;border-radius:5px;cursor:pointer;text-align:center;text-decoration:none;}
        .btn-primary{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;}
        .btn-secondary{background:#f0f0f0;color:#333;}
        .pagination{display:flex;justify-content:center;gap:10px;margin-top:50px;}
        .pagination a{padding:10px 15px;background:white;border:1px solid #ddd;border-radius:5px;text-decoration:none;color:#333;}
        .pagination a.active,.pagination a:hover{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;}
        .footer{background:#2c3e50;color:white;padding:50px 0 20px;margin-top:50px;}
        .footer-bottom{text-align:center;padding-top:20px;border-top:1px solid #34495e;}
        .toast{position:fixed;bottom:20px;right:20px;background:#4CAF50;color:white;padding:15px 25px;border-radius:5px;z-index:1000;animation:slideIn 0.3s;}
        @keyframes slideIn{from{transform:translateX(100%);opacity:0;}to{transform:translateX(0);opacity:1;}}
        @media(max-width:768px){.nav{flex-direction:column;gap:15px;}.hero h1{font-size:2rem;}}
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
                    <div class="user-menu">
                        <a href="#"><?php echo htmlspecialchars($userName); ?> ▼</a>
                        <div class="user-dropdown">
                            <a href="profile.php">Mon profil</a>
                            <a href="orders.php">Mes commandes</a>
                            <a href="logout.php">Déconnexion</a>
                        </div>
                    </div>
                <?php else: ?>
                    <a href="auth/login.php">Connexion</a>
                    <a href="auth/register.php">Inscription</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</header>

<section class="hero">
    <div class="container">
        <h1>Bienvenue sur ShopEase</h1>
        <p>Découvrez notre collection de qualité</p>
        <form class="search-bar" method="GET" action="products.php">
            <input type="text" name="search" placeholder="Rechercher...">
            <button type="submit"><i class="fas fa-search"></i></button>
        </form>
    </div>
</section>

<section class="products-section">
    <div class="container">
        <h2 class="section-title">Nos Produits</h2>
        <div class="filters">
            <div class="category-filter">
                <button class="category-btn active" data-category="all">Tous</button>
                <?php while($cat = $categories->fetch_assoc()): ?>
                    <button class="category-btn" data-category="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></button>
                <?php endwhile; ?>
            </div>
        </div>
        <div class="products-grid">
            <?php if($products && $products->num_rows > 0): ?>
                <?php while($product = $products->fetch_assoc()): ?>
                    <div class="product-card">
                        <img src="images/<?php echo $product['image'] ?? 'placeholder.jpg'; ?>" class="product-image" onerror="this.src='images/placeholder.jpg'">
                        <div class="product-info">
                            <h3 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                            <div class="product-price"><?php echo number_format($product['price'], 2); ?> €</div>
                            <div class="product-actions">
                                <button class="btn btn-primary add-to-cart" data-id="<?php echo $product['id']; ?>" data-name="<?php echo htmlspecialchars($product['name']); ?>"><i class="fas fa-shopping-cart"></i> Ajouter</button>
                                <a href="product_details.php?id=<?php echo $product['id']; ?>" class="btn btn-secondary"><i class="fas fa-eye"></i> Voir</a>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align:center;padding:50px;grid-column:1/-1;">Aucun produit disponible</div>
            <?php endif; ?>
        </div>
        <?php if($total_pages > 1): ?>
        <div class="pagination">
            <?php for($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?php echo $i; ?>" class="<?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<footer class="footer">
    <div class="container"><div class="footer-bottom"><p>&copy; 2024 ShopEase - Tous droits réservés</p></div></div>
</footer>

<script>
document.querySelectorAll('.add-to-cart').forEach(btn => {
    btn.addEventListener('click', function() {
        fetch('add_to_cart.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'product_id=' + this.dataset.id
        })
        .then(res => res.json())
        .then(data => {
            if(data.success) {
                document.querySelector('.cart-count').textContent = data.cart_count;
                let toast = document.createElement('div');
                toast.className = 'toast';
                toast.innerHTML = '✓ ' + this.dataset.name + ' ajouté au panier !';
                document.body.appendChild(toast);
                setTimeout(() => toast.remove(), 3000);
            }
        });
    });
});
document.querySelectorAll('.category-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        let category = this.dataset.category;
        if(category === 'all') window.location.href = 'index.php';
        else window.location.href = 'products.php?category=' + category;
    });
});
</script>
</body>
</html>