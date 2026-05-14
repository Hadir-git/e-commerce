<?php
session_start();
include "config/db.php";

// Vérifier si l'utilisateur est connecté
if(!isset($_SESSION['user'])){
    header("Location: auth/login.php");
    exit();
}

$user_id = $_SESSION['user']['id'];
$user_name = $_SESSION['user']['name'];

// Initialiser le panier en session
if(!isset($_SESSION['cart'])){
    $_SESSION['cart'] = [];
}

// Récupérer les articles du panier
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

// Rediriger si le panier est vide
if(empty($cart_items)){
    header("Location: cart.php");
    exit();
}

// Frais de livraison
$shipping_cost = ($total > 50) ? 0 : 5.99;
$tax = $total * 0.20;
$grand_total = $total + $shipping_cost + $tax;

$order_success = false;
$order_id = null;
$error_message = "";

if(isset($_POST['place_order'])){
    
    $fullname = trim($_POST['fullname']);
    $address = trim($_POST['address']);
    $city = trim($_POST['city']);
    $postal_code = trim($_POST['postal_code']);
    $phone = trim($_POST['phone']);
    $payment_method = $_POST['payment_method'];
    $delivery_notes = trim($_POST['delivery_notes']);
    
    // Validation simple
    $errors = [];
    if(empty($fullname)) $errors[] = "Le nom est requis";
    if(empty($address)) $errors[] = "L'adresse est requise";
    if(empty($city)) $errors[] = "La ville est requise";
    if(empty($postal_code)) $errors[] = "Le code postal est requis";
    if(empty($phone)) $errors[] = "Le téléphone est requis";
    
    if(empty($errors)){
        // Créer les tables si besoin
        $conn->query("
            CREATE TABLE IF NOT EXISTS orders (
                id INT PRIMARY KEY AUTO_INCREMENT,
                user_id INT NOT NULL,
                total DECIMAL(10,2) NOT NULL,
                shipping_cost DECIMAL(10,2) DEFAULT 0,
                tax DECIMAL(10,2) DEFAULT 0,
                grand_total DECIMAL(10,2) NOT NULL,
                status VARCHAR(50) DEFAULT 'pending',
                shipping_address TEXT,
                shipping_city VARCHAR(100),
                shipping_postal_code VARCHAR(20),
                phone VARCHAR(20),
                payment_method VARCHAR(50),
                delivery_notes TEXT,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )
        ");
        
        $conn->query("
            CREATE TABLE IF NOT EXISTS order_items (
                id INT PRIMARY KEY AUTO_INCREMENT,
                order_id INT NOT NULL,
                product_id INT NOT NULL,
                quantity INT NOT NULL,
                price DECIMAL(10,2) NOT NULL,
                subtotal DECIMAL(10,2) NOT NULL
            )
        ");
        
        // Insérer la commande
        $stmt = $conn->prepare("
            INSERT INTO orders (user_id, total, shipping_cost, tax, grand_total, status, 
                              shipping_address, shipping_city, shipping_postal_code, phone, 
                              payment_method, delivery_notes, created_at) 
            VALUES (?, ?, ?, ?, ?, 'pending', ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->bind_param("idddsssssss", 
            $user_id, $total, $shipping_cost, $tax, $grand_total,
            $address, $city, $postal_code, $phone, $payment_method, $delivery_notes
        );
        
        if($stmt->execute()){
            $order_id = $conn->insert_id;
            $order_number = str_pad($order_id, 6, '0', STR_PAD_LEFT);
            
            // Insérer les détails
            foreach($cart_items as $item){
                $stmt2 = $conn->prepare("
                    INSERT INTO order_items (order_id, product_id, quantity, price, subtotal)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt2->bind_param("iiidd", $order_id, $item['id'], $item['quantity'], $item['price'], $item['subtotal']);
                $stmt2->execute();
                
                // Mettre à jour le stock
                $new_stock = $item['stock'] - $item['quantity'];
                $conn->query("UPDATE products SET stock = $new_stock WHERE id = {$item['id']}");
            }
            
            // Vider le panier
            $_SESSION['cart'] = [];
            $order_success = true;
            
        } else {
            $error_message = "Erreur lors de la commande: " . $conn->error;
        }
    } else {
        $error_message = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Validation commande - ShopEase</title>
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
        .main-content{padding:40px 0;}
        .order-layout{display:grid;grid-template-columns:1fr 1.5fr;gap:30px;}
        .order-summary{background:white;border-radius:15px;padding:25px;box-shadow:0 5px 20px rgba(0,0,0,0.1);position:sticky;top:100px;}
        .order-summary h2{border-bottom:2px solid #667eea;padding-bottom:10px;margin-bottom:20px;}
        .cart-items{max-height:400px;overflow-y:auto;}
        .cart-item{display:flex;gap:15px;padding:15px 0;border-bottom:1px solid #eee;}
        .cart-item-image{width:70px;height:70px;object-fit:cover;border-radius:10px;}
        .cart-item-details{flex:1;}
        .summary-details{border-top:2px solid #eee;padding-top:20px;margin-top:20px;}
        .summary-row{display:flex;justify-content:space-between;margin-bottom:10px;color:#666;}
        .summary-row.total{font-size:1.3rem;font-weight:bold;color:#333;border-top:2px solid #eee;padding-top:15px;margin-top:10px;}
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
        .btn-place-order{width:100%;padding:15px;background:linear-gradient(135deg,#4CAF50 0%,#45a049 100%);color:white;border:none;border-radius:8px;font-size:18px;font-weight:bold;cursor:pointer;transition:transform 0.3s;}
        .btn-place-order:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(76,175,80,0.3);}
        .modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:2000;justify-content:center;align-items:center;}
        .modal.active{display:flex;}
        .modal-content{background:white;border-radius:15px;max-width:500px;width:90%;padding:40px;text-align:center;animation:slideDown 0.3s;}
        @keyframes slideDown{from{transform:translateY(-50px);opacity:0;}to{transform:translateY(0);opacity:1;}}
        .modal-icon{font-size:80px;color:#4CAF50;margin-bottom:20px;}
        .error-message{background:#ffebee;color:#c62828;padding:15px;border-radius:8px;margin-bottom:20px;border-left:4px solid #c62828;}
        .footer{background:#2c3e50;color:white;text-align:center;padding:30px 0;margin-top:50px;}
        @media(max-width:992px){.order-layout{grid-template-columns:1fr;}.order-summary{position:static;}}
        
        /* Notification sonore */
        .audio-notification {
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: #4CAF50;
            color: white;
            padding: 15px 25px;
            border-radius: 10px;
            z-index: 9999;
            animation: slideIn 0.5s ease;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
        }
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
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
        <h1><i class="fas fa-check-circle"></i> Validation de commande</h1>
        <p>Vérifiez vos informations et confirmez votre commande</p>
    </div>
</section>

<section class="main-content">
    <div class="container">
        <?php if($error_message): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-triangle"></i> <?php echo $error_message; ?>
            </div>
        <?php endif; ?>
        
        <div class="order-layout">
            <div class="order-summary">
                <h2><i class="fas fa-shopping-bag"></i> Récapitulatif</h2>
                <div class="cart-items">
                    <?php foreach($cart_items as $item): ?>
                        <div class="cart-item">
                            <img src="images/<?php echo $item['image'] ?? 'placeholder.jpg'; ?>" class="cart-item-image" onerror="this.src='images/placeholder.jpg'">
                            <div class="cart-item-details">
                                <div><strong><?php echo htmlspecialchars($item['name']); ?></strong></div>
                                <div><?php echo number_format($item['price'], 2); ?> € x <?php echo $item['quantity']; ?></div>
                            </div>
                            <div><strong><?php echo number_format($item['subtotal'], 2); ?> €</strong></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="summary-details">
                    <div class="summary-row"><span>Sous-total</span><span><?php echo number_format($total, 2); ?> €</span></div>
                    <div class="summary-row"><span>Livraison</span><span><?php echo $shipping_cost == 0 ? 'Gratuite' : number_format($shipping_cost, 2) . ' €'; ?></span></div>
                    <div class="summary-row"><span>TVA (20%)</span><span><?php echo number_format($tax, 2); ?> €</span></div>
                    <div class="summary-row total"><span>Total</span><span><?php echo number_format($grand_total, 2); ?> €</span></div>
                </div>
            </div>
            
            <div class="order-form">
                <h2><i class="fas fa-truck"></i> Informations de livraison</h2>
                <form method="POST" id="orderForm">
                    <div class="form-group">
                        <label>Nom complet <span style="color:#f44336;">*</span></label>
                        <input type="text" name="fullname" value="<?php echo htmlspecialchars($user_name); ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Adresse <span style="color:#f44336;">*</span></label>
                        <input type="text" name="address" placeholder="Numéro et rue" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Ville <span style="color:#f44336;">*</span></label>
                            <input type="text" name="city" required>
                        </div>
                        <div class="form-group">
                            <label>Code postal <span style="color:#f44336;">*</span></label>
                            <input type="text" name="postal_code" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Téléphone <span style="color:#f44336;">*</span></label>
                        <input type="tel" name="phone" placeholder="55 09 81 60" required>
                        <small style="color:#999;">📱 Pour la livraison</small>
                    </div>
                    <div class="form-group">
                        <label>Mode de paiement</label>
                        <div class="payment-methods">
                            <div class="payment-method">
                                <input type="radio" name="payment_method" value="carte" id="carte" checked>
                                <label for="carte"><i class="fas fa-credit-card"></i> Carte bancaire</label>
                            </div>
                            <div class="payment-method">
                                <input type="radio" name="payment_method" value="paypal" id="paypal">
                                <label for="paypal"><i class="fab fa-paypal"></i> PayPal</label>
                            </div>
                            <div class="payment-method">
                                <input type="radio" name="payment_method" value="livraison" id="livraison">
                                <label for="livraison"><i class="fas fa-money-bill"></i> Paiement à la livraison</label>
                            </div>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Notes de livraison (optionnel)</label>
                        <textarea name="delivery_notes" rows="3" placeholder="Instructions spéciales pour la livraison..."></textarea>
                    </div>
                    <button type="submit" name="place_order" class="btn-place-order">
                        <i class="fas fa-check-circle"></i> Confirmer ma commande
                    </button>
                </form>
            </div>
        </div>
    </div>
</section>

<div class="modal" id="successModal">
    <div class="modal-content">
        <div class="modal-icon"><i class="fas fa-check-circle"></i></div>
        <h2>Commande confirmée !</h2>
        <p>avec succées, <?php echo htmlspecialchars($user_name); ?> !</p>
        <p><strong>Numéro de commande : #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></strong></p>
        <div style="margin-top:20px; display:flex; gap:15px; justify-content:center;">
            <a href="index.php" style="padding:12px 25px; background:#f0f0f0; color:#333; text-decoration:none; border-radius:8px;">🏠 Accueil</a>
            <a href="orders.php" style="padding:12px 25px; background:linear-gradient(135deg,#667eea 0%,#764ba2 100%); color:white; text-decoration:none; border-radius:8px;">📦 Mes commandes</a>
        </div>
    </div>
</div>

<footer class="footer">
    <div class="container">
        <p>&copy; 2024 ShopEase - Tous droits réservés | Créé avec ❤️ pour votre shopping</p>
    </div>
</footer>

<!-- Audio pour notification -->
<audio id="notificationSound" preload="auto">
    <source src="https://www.soundjay.com/misc/sounds/bell-ringing-05.mp3" type="audio/mpeg">
</audio>

<script>
<?php if($order_success): ?>
    // Afficher le modal
    document.getElementById('successModal').classList.add('active');
    
    // === NOTIFICATION VOCALE (synthèse vocale) ===
    var msg = new SpeechSynthesisUtterance();
    msg.text = "Commande confirmée ! Merci pour votre achat.";
    msg.lang = "fr-FR";
    msg.rate = 0.9;
    msg.pitch = 1;
    window.speechSynthesis.speak(msg);
    
    // === ALERTE SONORE ===
    var audio = document.getElementById('notificationSound');
    audio.play().catch(function(e) {
        console.log("Audio non joué automatiquement");
    });
    
    // === NOTIFICATION VISUELLE ===
    if (Notification.permission === "granted") {
        new Notification("ShopEase - Commande confirmée !", {
            body: "Votre commande #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?> a été validée avec succès.",
            icon: "images/logo.png"
        });
    } else if (Notification.permission !== "denied") {
        Notification.requestPermission();
    }
    
    // === ALERTE POPUP ===
    setTimeout(function() {
        alert("🔔 Commande #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?> confirmée !\nMerci pour votre achat.");
    }, 500);
    
    // Redirection
    setTimeout(function() { window.location.href = 'orders.php'; }, 5000);
<?php endif; ?>

// Demander la permission pour les notifications
if (Notification && Notification.permission !== "granted" && Notification.permission !== "denied") {
    Notification.requestPermission();
}
</script>

</body>
</html>