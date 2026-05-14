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

// Vérifier que la commande appartient à l'utilisateur
$order_query = $conn->prepare("
    SELECT * FROM orders 
    WHERE id = ? AND user_id = ?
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
    SELECT oi.*, p.name, p.image, p.description 
    FROM order_items oi 
    JOIN products p ON oi.product_id = p.id 
    WHERE oi.order_id = $order_id
");

// Calculer les totaux
$subtotal = $order['total'];
$shipping_cost = $order['shipping_cost'];
$tax = $order['tax'];
$grand_total = $order['grand_total'];

// Statut de la commande avec badge
$status_badge = [
    'pending' => '<span class="status status-pending"><i class="fas fa-clock"></i> En attente</span>',
    'processing' => '<span class="status status-processing"><i class="fas fa-cog fa-spin"></i> En traitement</span>',
    'shipped' => '<span class="status status-shipped"><i class="fas fa-truck"></i> Expédiée</span>',
    'delivered' => '<span class="status status-delivered"><i class="fas fa-check-circle"></i> Livrée</span>',
    'cancelled' => '<span class="status status-cancelled"><i class="fas fa-times-circle"></i> Annulée</span>'
];

$status_display = $status_badge[$order['status']] ?? '<span class="status status-pending">En attente</span>';

// Tracker de livraison (simulation)
$tracking_steps = [
    ['status' => 'pending', 'icon' => 'fa-check-circle', 'title' => 'Commande confirmée', 'date' => $order['created_at']],
    ['status' => 'processing', 'icon' => 'fa-cog', 'title' => 'Préparation en cours', 'date' => null],
    ['status' => 'shipped', 'icon' => 'fa-truck', 'title' => 'Expédiée', 'date' => null],
    ['status' => 'delivered', 'icon' => 'fa-home', 'title' => 'Livrée', 'date' => null]
];

// Trouver l'étape actuelle
$current_step = 0;
$status_order = ['pending' => 0, 'processing' => 1, 'shipped' => 2, 'delivered' => 3];
if(isset($status_order[$order['status']])){
    $current_step = $status_order[$order['status']];
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détails commande #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?> - ShopEase</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',sans-serif;background:#f5f5f5;}
        
        /* Header */
        .header{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;padding:1rem 0;position:sticky;top:0;z-index:1000;}
        .container{max-width:1200px;margin:0 auto;padding:0 20px;}
        .nav{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;}
        .logo a{color:white;text-decoration:none;font-size:1.8rem;}
        .nav-links{display:flex;gap:20px;align-items:center;}
        .nav-links a{color:white;text-decoration:none;}
        
        /* Page Title */
        .page-title{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;padding:40px 0;text-align:center;}
        .page-title h1{font-size:2rem;margin-bottom:10px;}
        .page-title p{opacity:0.9;}
        
        /* Main Content */
        .main-content{padding:40px 0;}
        
        /* Status Badges */
        .status{padding:8px 16px;border-radius:30px;font-size:14px;font-weight:bold;display:inline-flex;align-items:center;gap:8px;}
        .status-pending{background:#fff3e0;color:#ff9800;}
        .status-processing{background:#e3f2fd;color:#2196f3;}
        .status-shipped{background:#e8f5e9;color:#4caf50;}
        .status-delivered{background:#e8f5e9;color:#2e7d32;}
        .status-cancelled{background:#ffebee;color:#f44336;}
        
        /* Order Header Card */
        .order-header-card{background:white;border-radius:15px;padding:25px;margin-bottom:30px;box-shadow:0 5px 20px rgba(0,0,0,0.1);}
        .order-header-info{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;margin-bottom:20px;padding-bottom:20px;border-bottom:1px solid #eee;}
        .order-number{font-size:1.5rem;font-weight:bold;}
        .order-date{color:#666;}
        
        /* Info Grid */
        .info-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:20px;margin-bottom:30px;}
        .info-card{background:#f8f9fa;border-radius:10px;padding:20px;}
        .info-card h3{font-size:1rem;color:#666;margin-bottom:10px;}
        .info-card p{font-size:1.1rem;font-weight:500;color:#333;}
        .info-card i{color:#667eea;margin-right:10px;}
        
        /* Tracking */
        .tracking-container{background:white;border-radius:15px;padding:30px;margin-bottom:30px;box-shadow:0 5px 20px rgba(0,0,0,0.1);}
        .tracking-title{font-size:1.2rem;margin-bottom:25px;color:#333;}
        .tracking-steps{display:flex;justify-content:space-between;position:relative;flex-wrap:wrap;}
        .tracking-step{flex:1;text-align:center;position:relative;z-index:2;}
        .step-icon{width:50px;height:50px;background:#e0e0e0;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 10px;color:#999;transition:all 0.3s;}
        .step-icon.active{background:#4CAF50;color:white;box-shadow:0 0 0 5px rgba(76,175,80,0.2);}
        .step-icon.completed{background:#667eea;color:white;}
        .step-title{font-size:0.9rem;font-weight:500;margin-bottom:5px;}
        .step-date{font-size:0.7rem;color:#999;}
        .tracking-line{position:absolute;top:25px;left:0;right:0;height:2px;background:#e0e0e0;z-index:1;}
        
        /* Products Table */
        .products-table{background:white;border-radius:15px;overflow:hidden;box-shadow:0 5px 20px rgba(0,0,0,0.1);margin-bottom:30px;}
        .table-title{padding:20px 25px;background:#f8f9fa;border-bottom:1px solid #eee;font-size:1.2rem;font-weight:bold;}
        table{width:100%;border-collapse:collapse;}
        th,td{padding:15px 20px;text-align:left;border-bottom:1px solid #eee;}
        th{background:#f8f9fa;font-weight:600;color:#555;}
        .product-image{width:60px;height:60px;object-fit:cover;border-radius:8px;}
        .product-name{font-weight:500;}
        
        /* Summary */
        .summary-card{background:white;border-radius:15px;padding:25px;box-shadow:0 5px 20px rgba(0,0,0,0.1);}
        .summary-row{display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid #eee;}
        .summary-row.total{font-size:1.3rem;font-weight:bold;border-bottom:none;padding-top:15px;margin-top:10px;}
        .summary-label{color:#666;}
        .summary-value{font-weight:500;color:#333;}
        
        /* Action Buttons */
        .action-buttons{display:flex;gap:15px;margin-top:30px;justify-content:center;}
        .btn{padding:12px 25px;border:none;border-radius:8px;cursor:pointer;font-size:14px;font-weight:bold;text-decoration:none;display:inline-flex;align-items:center;gap:8px;transition:all 0.3s;}
        .btn-primary{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;}
        .btn-primary:hover{transform:translateY(-2px);box-shadow:0 5px 15px rgba(102,126,234,0.4);}
        .btn-secondary{background:#f0f0f0;color:#333;}
        .btn-secondary:hover{background:#e0e0e0;}
        .btn-print{background:#607d8b;color:white;}
        .btn-print:hover{background:#455a64;}
        
        /* Footer */
        .footer{background:#2c3e50;color:white;text-align:center;padding:30px 0;margin-top:50px;}
        
        /* Print Styles */
        @media print {
            .header, .footer, .action-buttons, .nav-links, .tracking-container{display:none;}
            body{background:white;}
            .container{padding:0;}
            .order-header-card, .products-table, .summary-card{box-shadow:none;border:1px solid #ddd;}
        }
        
        @media(max-width:768px){
            .info-grid{grid-template-columns:1fr;}
            .tracking-steps{flex-direction:column;gap:20px;}
            .tracking-line{display:none;}
            .products-table{overflow-x:auto;display:block;}
            .action-buttons{flex-wrap:wrap;}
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
                <a href="orders.php"><i class="fas fa-truck"></i> Mes commandes</a>
                <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </div>
    </div>
</header>

<section class="page-title">
    <div class="container">
        <h1><i class="fas fa-file-invoice"></i> Détails de la commande</h1>
        <p>#<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></p>
    </div>
</section>

<section class="main-content">
    <div class="container">
        <!-- Order Header -->
        <div class="order-header-card">
            <div class="order-header-info">
                <div>
                    <span class="order-number">Commande #<?php echo str_pad($order_id, 6, '0', STR_PAD_LEFT); ?></span>
                    <div class="order-date"><i class="fas fa-calendar"></i> Passée le <?php echo date('d/m/Y à H:i', strtotime($order['created_at'])); ?></div>
                </div>
                <div><?php echo $status_display; ?></div>
            </div>
            
            <!-- Info Grid -->
            <div class="info-grid">
                <div class="info-card">
                    <h3><i class="fas fa-user"></i> Client</h3>
                    <p><?php echo htmlspecialchars($user_name); ?></p>
                </div>
                <div class="info-card">
                    <h3><i class="fas fa-phone"></i> Téléphone</h3>
                    <p><?php echo htmlspecialchars($order['phone']); ?></p>
                </div>
                <div class="info-card">
                    <h3><i class="fas fa-map-marker-alt"></i> Adresse de livraison</h3>
                    <p><?php echo htmlspecialchars($order['shipping_address']); ?>, <?php echo htmlspecialchars($order['shipping_city']); ?> (<?php echo $order['shipping_postal_code']; ?>)</p>
                </div>
                <div class="info-card">
                    <h3><i class="fas fa-credit-card"></i> Mode de paiement</h3>
                    <p><?php echo ucfirst($order['payment_method']); ?></p>
                </div>
            </div>
            
            <?php if($order['delivery_notes']): ?>
            <div class="info-card" style="margin-top:0;">
                <h3><i class="fas fa-pen"></i> Notes de livraison</h3>
                <p><?php echo nl2br(htmlspecialchars($order['delivery_notes'])); ?></p>
            </div>
            <?php endif; ?>
        </div>
        
        <!-- Tracking -->
        <?php if($order['status'] != 'cancelled'): ?>
        <div class="tracking-container">
            <h3 class="tracking-title"><i class="fas fa-chart-line"></i> Suivi de commande</h3>
            <div class="tracking-steps">
                <div class="tracking-line"></div>
                <?php foreach($tracking_steps as $index => $step): ?>
                    <?php
                    $step_class = '';
                    if($index < $current_step){
                        $step_class = 'completed';
                    } elseif($index == $current_step){
                        $step_class = 'active';
                    }
                    ?>
                    <div class="tracking-step">
                        <div class="step-icon <?php echo $step_class; ?>">
                            <i class="fas <?php echo $step['icon']; ?>"></i>
                        </div>
                        <div class="step-title"><?php echo $step['title']; ?></div>
                        <?php if($index == 0 && $order['created_at']): ?>
                            <div class="step-date"><?php echo date('d/m/Y', strtotime($order['created_at'])); ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Products Table -->
        <div class="products-table">
            <div class="table-title">
                <i class="fas fa-box-open"></i> Articles commandés
            </div>
            <table>
                <thead>
                    <tr>
                        <th>Produit</th>
                        <th>Prix unitaire</th>
                        <th>Quantité</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($item = $items->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <div style="display:flex;align-items:center;gap:15px;">
                                    <img src="images/<?php echo $item['image'] ?? 'placeholder.jpg'; ?>" class="product-image" onerror="this.src='images/placeholder.jpg'">
                                    <div>
                                        <div class="product-name"><?php echo htmlspecialchars($item['name']); ?></div>
                                        <?php if($item['description']): ?>
                                            <div style="font-size:12px;color:#999;"><?php echo substr(htmlspecialchars($item['description']), 0, 60); ?></div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </td>
                            <td><?php echo number_format($item['price'], 2); ?> €</td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td><strong><?php echo number_format($item['subtotal'], 2); ?> €</strong></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        
        <!-- Summary -->
        <div class="summary-card">
            <div class="summary-row">
                <span class="summary-label">Sous-total</span>
                <span class="summary-value"><?php echo number_format($subtotal, 2); ?> €</span>
            </div>
            <div class="summary-row">
                <span class="summary-label">Livraison</span>
                <span class="summary-value"><?php echo $shipping_cost == 0 ? 'Gratuite' : number_format($shipping_cost, 2) . ' €'; ?></span>
            </div>
            <div class="summary-row">
                <span class="summary-label">TVA (20%)</span>
                <span class="summary-value"><?php echo number_format($tax, 2); ?> €</span>
            </div>
            <div class="summary-row total">
                <span class="summary-label">Total</span>
                <span class="summary-value"><?php echo number_format($grand_total, 2); ?> €</span>
            </div>
        </div>
        
        <!-- Action Buttons -->
        <div class="action-buttons">
            <button onclick="window.print()" class="btn btn-print">
                <i class="fas fa-print"></i> Imprimer
            </button>
            <a href="orders.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Retour
            </a>
            <?php if($order['status'] == 'pending'): ?>
                <a href="edit_order.php?id=<?php echo $order_id; ?>" class="btn btn-primary">
                    <i class="fas fa-edit"></i> Modifier la commande
                </a>
            <?php endif; ?>
        </div>
    </div>
</section>

<footer class="footer">
    <div class="container">
        <p>&copy; 2024 ShopEase - Tous droits réservés | Créé avec ❤️ pour votre shopping</p>
    </div>
</footer>

</body>
</html>