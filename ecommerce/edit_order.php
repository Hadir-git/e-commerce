<?php
session_start();
include "config/db.php";

if(!isset($_SESSION['user'])){
    header("Location: auth/login.php");
    exit();
}

$user_id = $_SESSION['user']['id'];
$user_name = $_SESSION['user']['name'];

// Récupérer l'ID de la commande
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($order_id == 0){
    header("Location: orders.php");
    exit();
}

// Vérifier que la commande appartient à l'utilisateur et est en attente
$order_query = $conn->prepare("
    SELECT * FROM orders 
    WHERE id = ? AND user_id = ? AND status = 'pending'
");
$order_query->bind_param("ii", $order_id, $user_id);
$order_query->execute();
$order = $order_query->get_result()->fetch_assoc();

if(!$order){
    header("Location: orders.php");
    exit();
}

// Récupérer les articles de la commande
$items = $conn->query("
    SELECT oi.*, p.name, p.price as current_price, p.image, p.stock 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = $order_id
");

$cart_items = [];
$total = 0;
while($item = $items->fetch_assoc()){
    $item['subtotal'] = $item['price'] * $item['quantity'];
    $total += $item['subtotal'];
    $cart_items[] = $item;
}

// Traitement de la modification
$message = "";
$error_message = "";

if(isset($_POST['update_order'])){
    
    $fullname = trim($_POST['fullname']);
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    $postal_code = trim($_POST['postal_code']);
    $phone = trim($_POST['phone']);
    $payment_method = $_POST['payment_method'];
    $delivery_notes = trim($_POST['delivery_notes']);
    
    // Validation
    $errors = [];
    if(empty($fullname)) $errors[] = "Le nom est requis";
    if(empty($address)) $errors[] = "L'adresse est requise";
    if(empty($city)) $errors[] = "La ville est requise";
    if(empty($postal_code)) $errors[] = "Le code postal est requis";
    if(empty($phone)) $errors[] = "Le téléphone est requis";
    
    if(empty($errors)){
        // Mettre à jour la commande
        $stmt = $conn->prepare("
            UPDATE orders 
            SET shipping_address = ?, shipping_city = ?, shipping_postal_code = ?, 
                phone = ?, payment_method = ?, delivery_notes = ?
            WHERE id = ? AND user_id = ? AND status = 'pending'
        ");
        
        $stmt->bind_param("ssssssii", 
            $address, $city, $postal_code, $phone, $payment_method, $delivery_notes,
            $order_id, $user_id
        );
        
        if($stmt->execute()){
            $message = "✅ Commande modifiée avec succès !";
            // Recharger les données
            $order_query = $conn->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
            $order_query->bind_param("ii", $order_id, $user_id);
            $order_query->execute();
            $order = $order_query->get_result()->fetch_assoc();
        } else {
            $error_message = "❌ Erreur lors de la modification";
        }
    } else {
        $error_message = implode("<br>", $errors);
    }
}

// Modifier les quantités des articles
if(isset($_POST['update_items'])){
    foreach($_POST['quantities'] as $item_id => $quantity){
        $quantity = max(1, intval($quantity));
        
        // Vérifier le stock disponible
        $item_query = $conn->query("SELECT product_id, price FROM order_items WHERE id = $item_id AND order_id = $order_id");
        $item = $item_query->fetch_assoc();
        
        if($item){
            $stock_check = $conn->query("SELECT stock FROM products WHERE id = {$item['product_id']}");
            $product = $stock_check->fetch_assoc();
            
            if($quantity <= $product['stock']){
                $new_subtotal = $item['price'] * $quantity;
                $conn->query("UPDATE order_items SET quantity = $quantity, subtotal = $new_subtotal WHERE id = $item_id");
            }
        }
    }
    
    // Recalculer le total de la commande
    $new_total = 0;
    $items_total = $conn->query("SELECT SUM(subtotal) as total FROM order_items WHERE order_id = $order_id");
    $new_total = $items_total->fetch_assoc()['total'];
    
    $shipping_cost = ($new_total > 50) ? 0 : 5.99;
    $tax = $new_total * 0.20;
    $grand_total = $new_total + $shipping_cost + $tax;
    
    $conn->query("
        UPDATE orders 
        SET total = $new_total, shipping_cost = $shipping_cost, 
            tax = $tax, grand_total = $grand_total 
        WHERE id = $order_id
    ");
    
    header("Location: edit_order.php?id=$order_id&updated=1");
    exit();
}

// Supprimer un article
if(isset($_GET['remove_item'])){
    $item_id = (int)$_GET['remove_item'];
    $conn->query("DELETE FROM order_items WHERE id = $item_id AND order_id = $order_id");
    header("Location: edit_order.php?id=$order_id");
    exit();
}

if(isset($_GET['updated'])){
    $message = "✅ Panier mis à jour avec succès !";
}

// Frais de livraison
$shipping_cost = ($order['total'] > 50) ? 0 : 5.99;
$tax = $order['total'] * 0.20;
$grand_total = $order['total'] + $shipping_cost + $tax;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier commande #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?> - ShopEase</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',sans-serif;background:#f5f5f5;}
        .header{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;padding:1rem 0;position:sticky;top:0;z-index:1000;}
        .container{max-width:1200px;margin:0 auto;padding:0 20px;}
        .nav{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;}
        .logo a{color:white;text-decoration:none;font-size:1.8rem;}
        .nav-links{display:flex;gap:20px;align-items:center;}
        .nav-links a{color:white;text-decoration:none;}
        .page-title{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;padding:40px 0;text-align:center;}
        .main-content{padding:40px 0;}
        .edit-layout{display:grid;grid-template-columns:1fr 1.5fr;gap:30px;}
        
        /* Order Summary */
        .order-summary{background:white;border-radius:15px;padding:25px;box-shadow:0 5px 20px rgba(0,0,0,0.1);position:sticky;top:100px;}
        .order-summary h2{border-bottom:2px solid #667eea;padding-bottom:10px;margin-bottom:20px;}
        .cart-items{max-height:400px;overflow-y:auto;}
        .cart-item{display:flex;gap:15px;padding:15px 0;border-bottom:1px solid #eee;}
        .cart-item-image{width:70px;height:70px;object-fit:cover;border-radius:10px;}
        .cart-item-details{flex:1;}
        .cart-item-actions{display:flex;gap:10px;align-items:center;}
        .quantity-input{width:60px;padding:5px;border:1px solid #ddd;border-radius:5px;text-align:center;}
        .btn-remove{background:#ffebee;color:#f44336;padding:5px 10px;border-radius:5px;text-decoration:none;font-size:12px;}
        .btn-remove:hover{background:#f44336;color:white;}
        .summary-details{border-top:2px solid #eee;padding-top:20px;margin-top:20px;}
        .summary-row{display:flex;justify-content:space-between;margin-bottom:10px;color:#666;}
        .summary-row.total{font-size:1.3rem;font-weight:bold;color:#333;border-top:2px solid #eee;padding-top:15px;margin-top:10px;}
        
        /* Order Form */
        .order-form{background:white;border-radius:15px;padding:25px;box-shadow:0 5px 20px rgba(0,0,0,0.1);}
        .order-form h2{border-bottom:2px solid #667eea;padding-bottom:10px;margin-bottom:20px;}
        .form-group{margin-bottom:20px;}
        .form-group label{display:block;margin-bottom:8px;font-weight:500;color:#555;}
        .form-group input,.form-group select,.form-group textarea{width:100%;padding:12px;border:1px solid #ddd;border-radius:8px;font-size:14px;}
        .form-group input:focus,.form-group select:focus,.form-group textarea:focus{outline:none;border-color:#667eea;}
        .form-row{display:grid;grid-template-columns:1fr 1fr;gap:15px;}
        .payment-methods{display:flex;gap:15px;flex-wrap:wrap;}
        .payment-method{flex:1;}
        .payment-method input{display:none;}
        .payment-method label{display:flex;align-items:center;justify-content:center;gap:10px;padding:15px;border:2px solid #ddd;border-radius:8px;cursor:pointer;transition:all 0.3s;}
        .payment-method input:checked+label{border-color:#667eea;background:#f0f0ff;color:#667eea;}
        .btn-update{width:100%;padding:15px;background:linear-gradient(135deg,#4CAF50 0%,#45a049 100%);color:white;border:none;border-radius:8px;font-size:18px;font-weight:bold;cursor:pointer;transition:transform 0.3s;margin-bottom:10px;}
        .btn-update:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(76,175,80,0.3);}
        .btn-cancel{width:100%;padding:12px;background:#f0f0f0;color:#333;border:none;border-radius:8px;font-size:16px;cursor:pointer;text-decoration:none;display:inline-block;text-align:center;}
        .btn-cancel:hover{background:#e0e0e0;}
        .message-success{background:#e8f5e9;color:#2e7d32;padding:15px;border-radius:8px;margin-bottom:20px;border-left:4px solid #2e7d32;}
        .message-error{background:#ffebee;color:#c62828;padding:15px;border-radius:8px;margin-bottom:20px;border-left:4px solid #c62828;}
        .footer{background:#2c3e50;color:white;text-align:center;padding:30px 0;margin-top:50px;}
        
        @media(max-width:992px){.edit-layout{grid-template-columns:1fr;}.order-summary{position:static;}}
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
                <a href="cart.php">Panier</a>
                <a href="orders.php">Mes commandes</a>
                <a href="logout.php">Déconnexion</a>
            </div>
        </div>
    </div>
</header>

<section class="page-title">
    <div class="container">
        <h1><i class="fas fa-edit"></i> Modifier commande #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></h1>
        <p>Modifiez vos informations de livraison ou les quantités</p>
    </div>
</section>

<section class="main-content">
    <div class="container">
        <?php if($message): ?>
            <div class="message-success"><?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if($error_message): ?>
            <div class="message-error"><?php echo $error_message; ?></div>
        <?php endif; ?>
        
        <div class="edit-layout">
            <!-- Order Summary -->
            <div class="order-summary">
                <h2><i class="fas fa-shopping-bag"></i> Articles commandés</h2>
                <form method="POST">
                    <div class="cart-items">
                        <?php foreach($cart_items as $item): ?>
                            <div class="cart-item">
                                <img src="images/<?php echo $item['image'] ?? 'placeholder.jpg'; ?>" class="cart-item-image" onerror="this.src='images/placeholder.jpg'">
                                <div class="cart-item-details">
                                    <div><strong><?php echo htmlspecialchars($item['name']); ?></strong></div>
                                    <div><?php echo number_format($item['price'], 2); ?> € l'unité</div>
                                    <div class="cart-item-actions" style="margin-top:10px;">
                                        <input type="number" name="quantities[<?php echo $item['id']; ?>]" 
                                               value="<?php echo $item['quantity']; ?>" 
                                               min="1" 
                                               max="<?php echo $item['stock']; ?>"
                                               class="quantity-input">
                                        <a href="?remove_item=<?php echo $item['id']; ?>" class="btn-remove" onclick="return confirm('Supprimer cet article ?')">
                                            <i class="fas fa-trash"></i> Supprimer
                                        </a>
                                    </div>
                                </div>
                                <div><strong><?php echo number_format($item['subtotal'], 2); ?> €</strong></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="submit" name="update_items" class="btn-update" style="margin-top:15px;">
                        <i class="fas fa-sync-alt"></i> Mettre à jour le panier
                    </button>
                </form>
                
                <div class="summary-details">
                    <div class="summary-row"><span>Sous-total</span><span><?php echo number_format($order['total'], 2); ?> €</span></div>
                    <div class="summary-row"><span>Livraison</span><span><?php echo $shipping_cost == 0 ? 'Gratuite' : number_format($shipping_cost, 2) . ' €'; ?></span></div>
                    <div class="summary-row"><span>TVA (20%)</span><span><?php echo number_format($tax, 2); ?> €</span></div>
                    <div class="summary-row total"><span>Total</span><span><?php echo number_format($grand_total, 2); ?> €</span></div>
                </div>
            </div>
            
            <!-- Order Form -->
            <div class="order-form">
                <h2><i class="fas fa-truck"></i> Informations de livraison</h2>
                <form method="POST">
                    <div class="form-group">
                        <label>Nom complet <span style="color:#f44336;">*</span></label>
                        <input type="text" name="fullname" value="<?php echo htmlspecialchars($user_name); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Adresse <span style="color:#f44336;">*</span></label>
                        <input type="text" name="address" value="<?php echo htmlspecialchars($order['shipping_address']); ?>" placeholder="Numéro et rue" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Ville <span style="color:#f44336;">*</span></label>
                            <input type="text" name="city" value="<?php echo htmlspecialchars($order['shipping_city']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Code postal <span style="color:#f44336;">*</span></label>
                            <input type="text" name="postal_code" value="<?php echo htmlspecialchars($order['shipping_postal_code']); ?>" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Téléphone <span style="color:#f44336;">*</span></label>
                        <input type="tel" name="phone" value="<?php echo htmlspecialchars($order['phone']); ?>" placeholder="55 09 81 60" required>
                    </div>
                    <div class="form-group">
                        <label>Mode de paiement</label>
                        <div class="payment-methods">
                            <div class="payment-method">
                                <input type="radio" name="payment_method" value="carte" id="carte" <?php echo $order['payment_method'] == 'carte' ? 'checked' : ''; ?>>
                                <label for="carte"><i class="fas fa-credit-card"></i> Carte bancaire</label>
                            </div>
                            <div class="payment-method">
                                <input type="radio" name="payment_method" value="paypal" id="paypal" <?php echo $order['payment_method'] == 'paypal' ? 'checked' : ''; ?>>
                                <label for="paypal"><i class="fab fa-paypal"></i> PayPal</label>
                            </div>
                            <div class="payment-method">
                                <input type="radio" name="payment_method" value="livraison" id="livraison" <?php echo $order['payment_method'] == 'livraison' ? 'checked' : ''; ?>>
                                <label for="livraison"><i class="fas fa-money-bill"></i> Paiement à la livraison</label>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Notes de livraison (optionnel)</label>
                        <textarea name="delivery_notes" rows="3" placeholder="Instructions spéciales..."><?php echo htmlspecialchars($order['delivery_notes']); ?></textarea>
                    </div>
                    <button type="submit" name="update_order" class="btn-update">
                        <i class="fas fa-save"></i> Enregistrer les modifications
                    </button>
                    <a href="orders.php" class="btn-cancel">
                        <i class="fas fa-times"></i> Annuler
                    </a>
                </form>
            </div>
        </div>
    </div>
</section>

<footer class="footer">
    <div class="container">
        <p>&copy; 2024 ShopEase - Tous droits réservés</p>
    </div>
</footer>

<script>
// Empêcher les valeurs invalides dans les inputs de quantité
document.querySelectorAll('.quantity-input').forEach(input => {
    input.addEventListener('change', function() {
        let val = parseInt(this.value);
        let max = parseInt(this.max);
        if(isNaN(val) || val < 1) this.value = 1;
        if(val > max) this.value = max;
    });
});
</script>

</body>
</html>