<?php
session_start();
include "config/db.php";

// Vérifier si l'utilisateur est connecté
$isLoggedIn = isset($_SESSION['user']);
if($isLoggedIn){
    $userName = $_SESSION['user']['name'];
    $userId = $_SESSION['user']['id'];
}

// Initialiser le panier
if(!isset($_SESSION['cart'])){
    $_SESSION['cart'] = [];
}
$cart_count = array_sum($_SESSION['cart']);

// Récupérer l'ID du produit
$product_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($product_id == 0){
    header("Location: index.php");
    exit();
}

// Récupérer les détails du produit
$stmt = $conn->prepare("
    SELECT p.*, c.name as category_name, c.id as category_id 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    WHERE p.id = ? AND p.is_available = 1
");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$result = $stmt->get_result();

if($result->num_rows == 0){
    header("Location: index.php");
    exit();
}

$product = $result->fetch_assoc();

// Récupérer les produits similaires
$similar_products = $conn->query("
    SELECT * FROM products 
    WHERE category_id = {$product['category_id']} 
    AND id != {$product_id} 
    AND is_available = 1 
    LIMIT 4
");
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($product['name']); ?> - ShopEase</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',sans-serif;background:#f5f5f5;}
        
        /* Header */
        .header{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;padding:1rem 0;position:sticky;top:0;z-index:1000;}
        .container{max-width:1200px;margin:0 auto;padding:0 20px;}
        .nav{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;}
        .logo a{color:white;text-decoration:none;font-size:1.8rem;}
        .nav-links{display:flex;gap:20px;align-items:center;flex-wrap:wrap;}
        .nav-links a{color:white;text-decoration:none;}
        .cart-icon{position:relative;}
        .cart-count{position:absolute;top:-8px;right:-12px;background:#ff4757;border-radius:50%;padding:2px 6px;font-size:12px;}
        .user-menu{position:relative;cursor:pointer;}
        .user-dropdown{position:absolute;top:100%;right:0;background:white;color:#333;min-width:150px;border-radius:5px;box-shadow:0 5px 15px rgba(0,0,0,0.2);display:none;z-index:100;}
        .user-menu:hover .user-dropdown{display:block;}
        .user-dropdown a{display:block;padding:10px 15px;color:#333;text-decoration:none;border-bottom:1px solid #eee;}
        
        /* Breadcrumb */
        .breadcrumb{background:#f8f9fa;padding:15px 0;border-bottom:1px solid #eee;}
        .breadcrumb a{color:#667eea;text-decoration:none;}
        
        /* Product Detail */
        .product-detail{padding:50px 0;}
        .detail-wrapper{display:grid;grid-template-columns:1fr 1fr;gap:50px;}
        .product-images{background:white;border-radius:10px;padding:20px;box-shadow:0 2px 10px rgba(0,0,0,0.1);}
        .main-image{width:100%;height:400px;object-fit:contain;border-radius:10px;}
        .product-info{background:white;border-radius:10px;padding:30px;box-shadow:0 2px 10px rgba(0,0,0,0.1);}
        
        /* Rating */
        .product-rating{margin-bottom:15px;color:#ffc107;}
        .product-rating span{color:#666;font-size:14px;margin-left:10px;}
        
        /* Price */
        .product-price{margin-bottom:20px;display:flex;align-items:center;gap:15px;flex-wrap:wrap;}
        .current-price{font-size:2rem;color:#667eea;font-weight:bold;}
        .old-price{font-size:1.2rem;color:#999;text-decoration:line-through;}
        .discount-badge{background:#ff4757;color:white;padding:5px 10px;border-radius:20px;font-size:0.8rem;font-weight:bold;}
        
        /* Stock */
        .product-stock{margin-bottom:20px;}
        .stock-in{background:#e8f5e9;color:#2e7d32;padding:10px;border-radius:8px;}
        .stock-low{background:#fff3e0;color:#ff9800;padding:10px;border-radius:8px;}
        .stock-out{background:#ffebee;color:#c62828;padding:10px;border-radius:8px;}
        .stock-bar{height:4px;background:#e0e0e0;border-radius:2px;margin-top:8px;overflow:hidden;}
        .stock-bar-fill{height:100%;background:#4CAF50;border-radius:2px;transition:width 0.3s;}
        .stock-low .stock-bar-fill{background:#ff9800;}
        
        /* Quantity */
        .quantity-section{background:#f8f9fa;padding:20px;border-radius:10px;margin-bottom:25px;}
        .quantity-title{font-weight:bold;margin-bottom:15px;color:#333;}
        .quantity-selector{display:flex;align-items:center;gap:10px;margin-bottom:15px;}
        .qty-btn{width:45px;height:45px;background:white;border:1px solid #ddd;border-radius:8px;cursor:pointer;transition:all 0.3s;font-size:1.2rem;}
        .qty-btn:hover{background:#667eea;color:white;border-color:#667eea;}
        .qty-value{width:70px;height:45px;text-align:center;border:1px solid #ddd;border-radius:8px;font-size:1.1rem;font-weight:bold;}
        .quantity-info{font-size:1.1rem;color:#333;}
        .quantity-info strong{color:#667eea;font-size:1.3rem;}
        
        /* Actions */
        .product-actions{display:flex;gap:15px;margin-bottom:25px;flex-wrap:wrap;}
        .btn{flex:1;padding:15px 20px;border:none;border-radius:10px;cursor:pointer;font-size:1rem;font-weight:bold;transition:all 0.3s;text-align:center;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:10px;}
        .btn-primary{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;}
        .btn-primary:hover{transform:translateY(-3px);box-shadow:0 10px 25px rgba(102,126,234,0.3);}
        .btn-buy{background:#ff4757;color:white;}
        .btn-buy:hover{transform:translateY(-3px);box-shadow:0 10px 25px rgba(255,71,87,0.3);}
        .btn-wishlist{background:white;border:2px solid #ddd;color:#333;flex:0.2;}
        .btn-wishlist:hover{border-color:#ff4757;color:#ff4757;}
        
        /* Delivery Info */
        .delivery-info{display:grid;grid-template-columns:repeat(3,1fr);gap:15px;margin-bottom:25px;padding:15px 0;border-top:1px solid #eee;border-bottom:1px solid #eee;}
        .delivery-item{display:flex;align-items:center;gap:10px;font-size:0.8rem;}
        .delivery-item i{font-size:1.5rem;color:#667eea;}
        .delivery-item small{color:#999;display:block;}
        
        /* Meta */
        .meta-grid{display:grid;grid-template-columns:repeat(2,1fr);gap:15px;}
        .meta-item{display:flex;align-items:center;gap:12px;padding:10px;background:#f8f9fa;border-radius:8px;}
        .meta-item i{font-size:1.2rem;color:#667eea;width:30px;}
        .meta-item div{display:flex;flex-direction:column;}
        .meta-item strong{font-size:0.7rem;color:#999;text-transform:uppercase;}
        .meta-item span{font-size:0.9rem;color:#333;font-weight:500;}
        
        /* Out of Stock */
        .out-of-stock{text-align:center;padding:40px;background:#f8f9fa;border-radius:10px;margin:20px 0;}
        .out-of-stock i{font-size:3rem;color:#999;margin-bottom:15px;}
        
        /* Similar Products */
        .similar-products{padding:50px 0;background:#f8f9fa;}
        .section-title{text-align:center;font-size:2rem;margin-bottom:40px;}
        .similar-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:30px;}
        .similar-card{background:white;border-radius:10px;overflow:hidden;box-shadow:0 2px 10px rgba(0,0,0,0.1);transition:transform 0.3s;}
        .similar-card:hover{transform:translateY(-5px);}
        .similar-image{width:100%;height:200px;object-fit:cover;}
        .similar-info{padding:15px;}
        .similar-title{font-size:1rem;font-weight:bold;margin-bottom:5px;}
        .similar-price{color:#667eea;font-weight:bold;}
        .similar-link{text-decoration:none;color:inherit;}
        
        /* Footer */
        .footer{background:#2c3e50;color:white;padding:30px 0;margin-top:50px;text-align:center;}
        .toast{position:fixed;bottom:20px;right:20px;background:#4CAF50;color:white;padding:15px 25px;border-radius:5px;z-index:1000;animation:slideIn 0.3s;}
        @keyframes slideIn{from{transform:translateX(100%);opacity:0;}to{transform:translateX(0);opacity:1;}}
        
        @media(max-width:992px){.detail-wrapper{grid-template-columns:1fr;}}
        @media(max-width:768px){.delivery-info{grid-template-columns:1fr;}.meta-grid{grid-template-columns:1fr;}.product-actions{flex-direction:column;}.btn-wishlist{flex:1;}}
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

<!-- Breadcrumb -->
<section class="breadcrumb">
    <div class="container">
        <a href="index.php">Accueil</a> / 
        <a href="products.php?category=<?php echo $product['category_id']; ?>"><?php echo htmlspecialchars($product['category_name']); ?></a> / 
        <span><?php echo htmlspecialchars($product['name']); ?></span>
    </div>
</section>

<!-- Product Detail -->
<section class="product-detail">
    <div class="container">
        <div class="detail-wrapper">
            <!-- Product Images -->
            <div class="product-images">
                <img src="images/<?php echo $product['image'] ?? 'placeholder.jpg'; ?>" 
                     alt="<?php echo htmlspecialchars($product['name']); ?>" 
                     class="main-image"
                     onerror="this.src='images/placeholder.jpg'">
            </div>
            
            <!-- Product Info -->
            <div class="product-info">
                <div class="product-category">
                    <i class="fas fa-tag"></i> <?php echo htmlspecialchars($product['category_name'] ?? 'Non catégorisé'); ?>
                </div>
                <h1 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h1>
                
                <div class="product-rating">
                    <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star-half-alt"></i>
                    <span>(4.5/5 - 128 avis)</span>
                </div>
                
                <div class="product-price">
                    <span class="current-price"><?php echo number_format($product['price'], 2); ?> €</span>
                    <?php if($product['price'] > 100): ?>
                        <span class="old-price"><?php echo number_format($product['price'] * 1.2, 2); ?> €</span>
                        <span class="discount-badge">-20%</span>
                    <?php endif; ?>
                </div>
                
                <!-- Stock Status -->
                <div class="product-stock">
                    <?php if($product['stock'] > 0): ?>
                        <?php if($product['stock'] < 5): ?>
                            <div class="stock-low">
                                <i class="fas fa-exclamation-triangle"></i> Stock limité : <?php echo $product['stock']; ?> exemplaire(s) restant(s)
                                <div class="stock-bar"><div class="stock-bar-fill" style="width: <?php echo ($product['stock'] / 10) * 100; ?>%"></div></div>
                            </div>
                        <?php else: ?>
                            <div class="stock-in">
                                <i class="fas fa-check-circle"></i> En stock (<?php echo $product['stock']; ?> disponibles)
                                <div class="stock-bar"><div class="stock-bar-fill" style="width: 100%"></div></div>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div class="stock-out">
                            <i class="fas fa-times-circle"></i> Rupture de stock
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Description -->
                <div class="product-description">
                    <h3><i class="fas fa-align-left"></i> Description du produit</h3>
                    <p><?php echo nl2br(htmlspecialchars($product['description'] ?? 'Aucune description disponible pour ce produit.')); ?></p>
                </div>
                
                <!-- Add to Cart Form -->
                <?php if($product['stock'] > 0): ?>
                <form method="POST" action="cart.php" class="add-to-cart-form" id="addToCartForm">
                    <input type="hidden" name="product_id" value="<?php echo $product['id']; ?>">
                    
                    <div class="quantity-section">
                        <div class="quantity-title">
                            <i class="fas fa-boxes"></i> Quantité
                        </div>
                        <div class="quantity-selector">
                            <button type="button" class="qty-btn minus" onclick="changeQuantity(-1)">
                                <i class="fas fa-minus"></i>
                            </button>
                            <input type="number" name="quantity" id="quantity" class="qty-value" value="1" min="1" max="<?php echo $product['stock']; ?>" readonly>
                            <button type="button" class="qty-btn plus" onclick="changeQuantity(1)">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                        <div class="quantity-info">
                            <span id="quantity-display">1</span> article(s) = 
                            <strong id="total-price"><?php echo number_format($product['price'], 2); ?> €</strong>
                        </div>
                    </div>
                    
                    <div class="product-actions">
                        <button type="submit" name="add_to_cart" class="btn btn-primary" id="addToCartBtn">
                            <i class="fas fa-shopping-cart"></i> Ajouter au panier
                            <span class="btn-badge">+</span>
                        </button>
                        <button type="button" class="btn btn-buy" onclick="buyNow()">
                            <i class="fas fa-bolt"></i> Acheter maintenant
                        </button>
                        <button type="button" class="btn btn-wishlist" onclick="addToWishlist(<?php echo $product['id']; ?>)">
                            <i class="far fa-heart"></i>
                        </button>
                    </div>
                    
                    <!-- Delivery Info -->
                    <div class="delivery-info">
                        <div class="delivery-item">
                            <i class="fas fa-truck"></i>
                            <div>
                                <strong>Livraison gratuite</strong>
                                <small>Dès 50€ d'achat</small>
                            </div>
                        </div>
                        <div class="delivery-item">
                            <i class="fas fa-undo-alt"></i>
                            <div>
                                <strong>Retour gratuit</strong>
                                <small>Sous 14 jours</small>
                            </div>
                        </div>
                        <div class="delivery-item">
                            <i class="fas fa-shield-alt"></i>
                            <div>
                                <strong>Paiement sécurisé</strong>
                                <small>CB, PayPal, Livraison</small>
                            </div>
                        </div>
                    </div>
                </form>
                <?php else: ?>
                    <div class="out-of-stock">
                        <i class="fas fa-ban"></i>
                        <h3>Produit indisponible</h3>
                        <p>Ce produit est actuellement en rupture de stock.</p>
                        <button class="btn btn-secondary" onclick="notifyMe()">
                            <i class="fas fa-bell"></i> M'avertir quand disponible
                        </button>
                    </div>
                <?php endif; ?>
                
                <!-- Product Meta -->
                <div class="product-meta">
                    <div class="meta-grid">
                        <div class="meta-item">
                            <i class="fas fa-tag"></i>
                            <div>
                                <strong>Catégorie</strong>
                                <span><?php echo htmlspecialchars($product['category_name'] ?? 'Non catégorisé'); ?></span>
                            </div>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-barcode"></i>
                            <div>
                                <strong>Référence</strong>
                                <span>#REF-<?php echo str_pad($product['id'], 6, '0', STR_PAD_LEFT); ?></span>
                            </div>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-chart-line"></i>
                            <div>
                                <strong>Vendu</strong>
                                <span><?php echo $product['sold_count'] ?? 0; ?> fois</span>
                            </div>
                        </div>
                        <div class="meta-item">
                            <i class="fas fa-calendar"></i>
                            <div>
                                <strong>Ajouté le</strong>
                                <span><?php echo date('d/m/Y', strtotime($product['created_at'])); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Similar Products -->
<?php if($similar_products && $similar_products->num_rows > 0): ?>
<section class="similar-products">
    <div class="container">
        <h2 class="section-title">Produits similaires</h2>
        <div class="similar-grid">
            <?php while($similar = $similar_products->fetch_assoc()): ?>
                <div class="similar-card">
                    <a href="product_details.php?id=<?php echo $similar['id']; ?>" class="similar-link">
                        <img src="images/<?php echo $similar['image'] ?? 'placeholder.jpg'; ?>" class="similar-image" onerror="this.src='images/placeholder.jpg'">
                        <div class="similar-info">
                            <h3 class="similar-title"><?php echo htmlspecialchars($similar['name']); ?></h3>
                            <div class="similar-price"><?php echo number_format($similar['price'], 2); ?> €</div>
                        </div>
                    </a>
                </div>
            <?php endwhile; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<footer class="footer">
    <div class="container">
        <p>&copy; 2024 ShopEase - Tous droits réservés | Créé avec ❤️ pour votre shopping</p>
    </div>
</footer>

<script>
// Fonction pour changer la quantité
function changeQuantity(delta) {
    let input = document.getElementById('quantity');
    let newVal = parseInt(input.value) + delta;
    let max = parseInt(input.max);
    let min = parseInt(input.min);
    
    if(newVal >= min && newVal <= max) {
        input.value = newVal;
        let btn = delta > 0 ? document.querySelector('.plus') : document.querySelector('.minus');
        btn.style.transform = 'scale(0.9)';
        setTimeout(() => btn.style.transform = 'scale(1)', 200);
        updateQuantityDisplay();
    }
}

// Mettre à jour l'affichage
function updateQuantityDisplay() {
    let quantity = parseInt(document.getElementById('quantity').value);
    let price = <?php echo $product['price']; ?>;
    let total = quantity * price;
    document.getElementById('quantity-display').textContent = quantity;
    document.getElementById('total-price').textContent = total.toFixed(2) + ' €';
}

// Animation ajout panier
document.getElementById('addToCartForm')?.addEventListener('submit', function(e) {
    let btn = document.getElementById('addToCartBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Ajout en cours...';
    btn.disabled = true;
    setTimeout(() => {
        btn.innerHTML = '<i class="fas fa-check"></i> Ajouté !';
        setTimeout(() => {
            btn.innerHTML = '<i class="fas fa-shopping-cart"></i> Ajouter au panier<span class="btn-badge">+</span>';
            btn.disabled = false;
        }, 1500);
    }, 500);
});

// Notification
function notifyMe() { alert('📧 Vous serez averti quand le produit sera de retour en stock !'); }

// Wishlist
function addToWishlist(productId) {
    let btn = event.currentTarget;
    let icon = btn.querySelector('i');
    if(icon.classList.contains('far')) {
        icon.classList.remove('far'); icon.classList.add('fas');
        btn.style.borderColor = '#ff4757'; btn.style.color = '#ff4757';
        showToast('✓ Ajouté à vos favoris');
    } else {
        icon.classList.remove('fas'); icon.classList.add('far');
        btn.style.borderColor = '#ddd'; btn.style.color = '#333';
        showToast('♡ Retiré des favoris');
    }
}

function showToast(message) {
    let toast = document.createElement('div');
    toast.className = 'toast';
    toast.innerHTML = message;
    document.body.appendChild(toast);
    setTimeout(() => toast.remove(), 3000);
}

// Acheter maintenant
function buyNow() {
    let quantity = document.getElementById('quantity').value;
    let form = document.createElement('form');
    form.method = 'POST'; form.action = 'cart.php';
    let input1 = document.createElement('input');
    input1.type = 'hidden'; input1.name = 'product_id'; input1.value = '<?php echo $product['id']; ?>';
    let input2 = document.createElement('input');
    input2.type = 'hidden'; input2.name = 'quantity'; input2.value = quantity;
    let input3 = document.createElement('input');
    input3.type = 'hidden'; input3.name = 'add_to_cart'; input3.value = '1';
    form.appendChild(input1); form.appendChild(input2); form.appendChild(input3);
    document.body.appendChild(form); form.submit();
}

// Initialiser
document.addEventListener('DOMContentLoaded', function() { updateQuantityDisplay(); });
</script>

</body>
</html>