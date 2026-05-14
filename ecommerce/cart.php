<?php
session_start();
include "config/db.php";

if(!isset($_SESSION['user'])){
    header("Location: auth/login.php");
    exit();
}

$user_id = $_SESSION['user']['id'];

// Initialiser le panier en session
if(!isset($_SESSION['cart'])){
    $_SESSION['cart'] = [];
}

// Ajouter au panier (depuis product_details.php)
if(isset($_POST['add_to_cart']) && isset($_POST['product_id'])){
    $product_id = $_POST['product_id'];
    $quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;
    
    if(isset($_SESSION['cart'][$product_id])){
        $_SESSION['cart'][$product_id] += $quantity;
    } else {
        $_SESSION['cart'][$product_id] = $quantity;
    }
    header("Location: cart.php");
    exit();
}

// Supprimer du panier
if(isset($_GET['remove'])){
    $product_id = $_GET['remove'];
    unset($_SESSION['cart'][$product_id]);
    header("Location: cart.php");
    exit();
}

// Mettre à jour les quantités
if(isset($_POST['update_cart'])){
    foreach($_POST['quantity'] as $product_id => $qty){
        if($qty <= 0){
            unset($_SESSION['cart'][$product_id]);
        } else {
            $_SESSION['cart'][$product_id] = $qty;
        }
    }
    header("Location: cart.php");
    exit();
}

// Vider le panier
if(isset($_GET['clear'])){
    $_SESSION['cart'] = [];
    header("Location: cart.php");
    exit();
}

// Récupérer les détails des produits dans le panier
$cart_items = [];
$total = 0;

if(!empty($_SESSION['cart'])){
    $product_ids = implode(',', array_keys($_SESSION['cart']));
    $result = $conn->query("SELECT * FROM products WHERE id IN ($product_ids)");
    
    while($product = $result->fetch_assoc()){
        $product_id = $product['id'];
        $quantity = $_SESSION['cart'][$product_id];
        $subtotal = $product['price'] * $quantity;
        $total += $subtotal;
        
        $cart_items[] = [
            'id' => $product_id,
            'name' => $product['name'],
            'price' => $product['price'],
            'image' => $product['image'],
            'quantity' => $quantity,
            'subtotal' => $subtotal,
            'stock' => $product['stock']
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mon panier - ShopEase</title>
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
        .page-title{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;padding:40px 0;text-align:center;}
        .cart-container{padding:40px 0;}
        
        /* Cart Table Styles */
        .cart-table{background:white;border-radius:15px;overflow:hidden;box-shadow:0 5px 20px rgba(0,0,0,0.1);}
        table{width:100%;border-collapse:collapse;}
        th,td{padding:20px;text-align:left;border-bottom:1px solid #eee;}
        th{background:#f8f9fa;font-weight:600;color:#555;}
        .product-cell{display:flex;align-items:center;gap:15px;}
        .product-image{width:80px;height:80px;object-fit:cover;border-radius:10px;}
        .product-name{font-weight:600;color:#333;}
        .quantity-input{width:70px;padding:8px;border:1px solid #ddd;border-radius:8px;text-align:center;}
        .btn-remove{color:#f44336;text-decoration:none;font-size:0.9rem;}
        .btn-remove:hover{text-decoration:underline;}
        
        /* Cart Summary */
        .cart-summary{background:white;border-radius:15px;padding:25px;margin-top:30px;box-shadow:0 5px 20px rgba(0,0,0,0.1);}
        .summary-row{display:flex;justify-content:space-between;margin-bottom:15px;padding-bottom:15px;border-bottom:1px solid #eee;}
        .summary-row.total{font-size:1.3rem;font-weight:bold;border-bottom:none;margin-top:10px;}
        .btn{display:inline-block;padding:12px 24px;border:none;border-radius:8px;cursor:pointer;text-decoration:none;font-weight:600;transition:all 0.3s;}
        .btn-primary{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;}
        .btn-primary:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(102,126,234,0.4);}
        .btn-secondary{background:#f0f0f0;color:#333;}
        .btn-secondary:hover{background:#e0e0e0;}
        .btn-danger{background:#f44336;color:white;}
        .btn-danger:hover{background:#d32f2f;}
        
        /* Empty Cart */
        .empty-cart{text-align:center;padding:80px;background:white;border-radius:15px;box-shadow:0 5px 20px rgba(0,0,0,0.1);}
        .empty-cart i{font-size:80px;color:#ddd;margin-bottom:20px;}
        .empty-cart h3{font-size:1.5rem;margin-bottom:10px;color:#333;}
        .empty-cart p{color:#666;margin-bottom:30px;}
        
        /* Action Buttons */
        .action-buttons{display:flex;gap:15px;margin-top:20px;justify-content:space-between;flex-wrap:wrap;}
        
        /* Footer */
        .footer{background:#2c3e50;color:white;text-align:center;padding:30px 0;margin-top:50px;}
        
        @media(max-width:768px){
            .cart-table{overflow-x:auto;display:block;}
            .product-cell{flex-direction:column;text-align:center;}
            .action-buttons{flex-direction:column;}
            .btn{text-align:center;}
        }
    </style>
</head>
<body>

<header class="header">
    <div class="container">
        <div class="nav">
            <div class="logo"><a href="index.php">🛍️ ShopEase</a></div>
            <div class="nav-links">
                <a href="index.php"><i class="fas fa-home"></i> Accueil</a>
                <a href="products.php"><i class="fas fa-box"></i> Produits</a>
                <a href="cart.php"><i class="fas fa-shopping-cart"></i> Panier</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </div>
    </div>
</header>

<section class="page-title">
    <div class="container">
        <h1><i class="fas fa-shopping-cart"></i> Mon panier</h1>
        <p>Vérifiez et modifiez votre commande</p>
    </div>
</section>

<section class="cart-container">
    <div class="container">
        <?php if(empty($cart_items)): ?>
            <div class="empty-cart">
                <i class="fas fa-shopping-cart"></i>
                <h3>Votre panier est vide</h3>
                <p>Ajoutez des produits depuis notre boutique</p>
                <a href="products.php" class="btn btn-primary">
                    <i class="fas fa-store"></i> Continuer mes achats
                </a>
            </div>
        <?php else: ?>
            <form method="POST">
                <div class="cart-table">
                    <table>
                        <thead>
                            <tr>
                                <th>Produit</th>
                                <th>Prix unitaire</th>
                                <th>Quantité</th>
                                <th>Sous-total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($cart_items as $item): ?>
                            <tr>
                                <td>
                                    <div class="product-cell">
                                        <img src="images/<?php echo $item['image'] ?? 'placeholder.jpg'; ?>" 
                                             class="product-image" 
                                             onerror="this.src='images/placeholder.jpg'">
                                        <span class="product-name"><?php echo htmlspecialchars($item['name']); ?></span>
                                    </div>
                                </td>
                                <td><?php echo number_format($item['price'], 2); ?> €</td>
                                <td>
                                    <input type="number" 
                                           name="quantity[<?php echo $item['id']; ?>]" 
                                           value="<?php echo $item['quantity']; ?>" 
                                           min="0" 
                                           max="<?php echo $item['stock']; ?>"
                                           class="quantity-input">
                                </td>
                                <td class="product-subtotal"><?php echo number_format($item['subtotal'], 2); ?> €</td>
                                <td>
                                    <a href="?remove=<?php echo $item['id']; ?>" class="btn-remove" onclick="return confirm('Supprimer ce produit ?')">
                                        <i class="fas fa-trash-alt"></i> Supprimer
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div class="cart-summary">
                    <div class="summary-row">
                        <span>Sous-total</span>
                        <span><?php echo number_format($total, 2); ?> €</span>
                    </div>
                    <div class="summary-row">
                        <span>Livraison</span>
                        <span><?php echo $total > 50 ? 'Gratuite' : '5.99 €'; ?></span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span><?php echo number_format($total + ($total > 50 ? 0 : 5.99), 2); ?> €</span>
                    </div>
                </div>
                
                <div class="action-buttons">
                    <div>
                        <button type="submit" name="update_cart" class="btn btn-secondary">
                            <i class="fas fa-sync-alt"></i> Mettre à jour
                        </button>
                        <a href="?clear=1" class="btn btn-danger" onclick="return confirm('Vider tout le panier ?')">
                            <i class="fas fa-trash-alt"></i> Vider le panier
                        </a>
                    </div>
                    <div>
                        <a href="products.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Continuer mes achats
                        </a>
                        <a href="order.php" class="btn btn-primary">
                            <i class="fas fa-check-circle"></i> Valider la commande
                        </a>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>

<footer class="footer">
    <div class="container">
        <div class="footer-bottom">
            <p>&copy; 2024 ShopEase - Tous droits réservés | Créé avec ❤️ pour votre shopping</p>
        </div>
    </div>
</footer>

<script>
// Animation lors de la mise à jour
document.querySelectorAll('.quantity-input').forEach(input => {
    input.addEventListener('change', function() {
        let row = this.closest('tr');
        let price = parseFloat(row.cells[1].textContent);
        let quantity = parseInt(this.value);
        let subtotal = price * quantity;
        row.cells[3].textContent = subtotal.toFixed(2) + ' €';
    });
});
</script>
</body>
</html>