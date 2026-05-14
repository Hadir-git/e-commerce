<?php
session_start();
include "config/db.php";

if(!isset($_SESSION['user'])){
    header("Location: auth/login.php");
    exit();
}

$user_id = $_SESSION['user']['id'];

// Supprimer une commande
if(isset($_GET['delete']) && isset($_GET['confirm'])){
    $order_id = (int)$_GET['delete'];
    
    // Vérifier que la commande appartient à l'utilisateur et est en attente
    $check = $conn->query("SELECT status FROM orders WHERE id = $order_id AND user_id = $user_id");
    $order = $check->fetch_assoc();
    
    if($order && $order['status'] == 'pending'){
        // Supprimer les détails de la commande
        $conn->query("DELETE FROM order_items WHERE order_id = $order_id");
        // Supprimer la commande
        $conn->query("DELETE FROM orders WHERE id = $order_id AND user_id = $user_id");
        
        header("Location: orders.php?msg=deleted");
        exit();
    }
}

// Modifier le statut d'une commande (annuler)
if(isset($_GET['cancel']) && isset($_GET['confirm'])){
    $order_id = (int)$_GET['cancel'];
    
    // Vérifier que la commande appartient à l'utilisateur et est en attente
    $check = $conn->query("SELECT status FROM orders WHERE id = $order_id AND user_id = $user_id");
    $order = $check->fetch_assoc();
    
    if($order && $order['status'] == 'pending'){
        $conn->query("UPDATE orders SET status = 'cancelled' WHERE id = $order_id AND user_id = $user_id");
        
        // Remettre les produits en stock (optionnel)
        $items = $conn->query("SELECT product_id, quantity FROM order_items WHERE order_id = $order_id");
        while($item = $items->fetch_assoc()){
            $conn->query("UPDATE products SET stock = stock + {$item['quantity']} WHERE id = {$item['product_id']}");
        }
        
        header("Location: orders.php?msg=cancelled");
        exit();
    }
}

// Afficher le message de confirmation
$message = "";
if(isset($_GET['msg'])){
    if($_GET['msg'] == 'deleted'){
        $message = "✅ Commande supprimée avec succès !";
    } elseif($_GET['msg'] == 'cancelled'){
        $message = "✅ Commande annulée avec succès !";
    }
}

$orders = $conn->query("SELECT * FROM orders WHERE user_id = $user_id ORDER BY created_at DESC");
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mes commandes - ShopEase</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',sans-serif;background:#f5f5f5;}
        .header{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;padding:1rem 0;position:sticky;top:0;z-index:1000;}
        .container{max-width:1200px;margin:0 auto;padding:0 20px;}
        .nav{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;}
        .logo a{color:white;text-decoration:none;font-size:1.8rem;}
        .nav-links{display:flex;gap:20px;}
        .nav-links a{color:white;text-decoration:none;}
        .page-title{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;padding:40px 0;text-align:center;}
        .orders-container{padding:40px 0;}
        .order-card{background:white;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.1);margin-bottom:20px;overflow:hidden;transition:transform 0.3s;}
        .order-card:hover{transform:translateY(-3px);}
        .order-header{background:#f8f9fa;padding:15px 20px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;border-bottom:1px solid #eee;}
        .order-body{padding:20px;}
        .order-items{margin-top:15px;}
        .order-item{display:flex;justify-content:space-between;padding:10px 0;border-bottom:1px solid #eee;}
        .order-item:last-child{border-bottom:none;}
        .status{padding:5px 10px;border-radius:20px;font-size:12px;font-weight:bold;}
        .status-pending{background:#fff3e0;color:#ff9800;}
        .status-processing{background:#e3f2fd;color:#2196f3;}
        .status-shipped{background:#e8f5e9;color:#4caf50;}
        .status-delivered{background:#e8f5e9;color:#2e7d32;}
        .status-cancelled{background:#ffebee;color:#f44336;}
        
        /* Boutons d'action */
        .order-actions{display:flex;gap:10px;margin-top:15px;padding-top:15px;border-top:1px solid #eee;}
        .btn{display:inline-flex;align-items:center;gap:8px;padding:8px 16px;border:none;border-radius:5px;cursor:pointer;font-size:13px;font-weight:500;text-decoration:none;transition:all 0.3s;}
        .btn-edit{background:#2196F3;color:white;}
        .btn-edit:hover{background:#1976D2;transform:translateY(-2px);}
        .btn-delete{background:#f44336;color:white;}
        .btn-delete:hover{background:#d32f2f;transform:translateY(-2px);}
        .btn-cancel{background:#ff9800;color:white;}
        .btn-cancel:hover{background:#e68900;transform:translateY(-2px);}
        .btn-view{background:#667eea;color:white;}
        .btn-view:hover{background:#5a67d8;transform:translateY(-2px);}
        
        /* Disabled button */
        .btn-disabled{background:#ccc;color:#666;cursor:not-allowed;}
        .btn-disabled:hover{transform:none;}
        
        .empty-orders{text-align:center;padding:60px;background:white;border-radius:10px;}
        .message-success{background:#e8f5e9;color:#2e7d32;padding:15px;border-radius:8px;margin-bottom:20px;text-align:center;border-left:4px solid #2e7d32;}
        .footer{background:#2c3e50;color:white;text-align:center;padding:30px 0;margin-top:50px;}
        
        /* Modal de confirmation */
        .modal{display:none;position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,0.5);z-index:2000;justify-content:center;align-items:center;}
        .modal.active{display:flex;}
        .modal-content{background:white;border-radius:15px;max-width:400px;width:90%;padding:30px;text-align:center;animation:slideDown 0.3s;}
        @keyframes slideDown{from{transform:translateY(-50px);opacity:0;}to{transform:translateY(0);opacity:1;}}
        .modal-icon{font-size:60px;margin-bottom:20px;}
        .modal-buttons{display:flex;gap:15px;justify-content:center;margin-top:20px;}
        .modal-btn{padding:10px 20px;border:none;border-radius:5px;cursor:pointer;font-size:14px;}
        .modal-btn-confirm{background:#f44336;color:white;}
        .modal-btn-cancel{background:#ccc;color:#333;}
        
        @media(max-width:768px){.order-header{flex-direction:column;gap:10px;}.order-actions{flex-wrap:wrap;}}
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
                <a href="profile.php">Profil</a>
                <a href="logout.php">Déconnexion</a>
            </div>
        </div>
    </div>
</header>

<section class="page-title"><div class="container"><h1>Mes commandes</h1><p>Suivez l'état de vos commandes</p></div></section>

<section class="orders-container">
    <div class="container">
        <?php if($message): ?>
            <div class="message-success"><i class="fas fa-check-circle"></i> <?php echo $message; ?></div>
        <?php endif; ?>
        
        <?php if($orders->num_rows > 0): ?>
            <?php while($order = $orders->fetch_assoc()): 
                $items = $conn->query("SELECT oi.*, p.name FROM order_items oi JOIN products p ON oi.product_id = p.id WHERE oi.order_id = {$order['id']}");
                $can_modify = ($order['status'] == 'pending');
            ?>
                <div class="order-card">
                    <div class="order-header">
                        <div><strong>Commande #<?php echo str_pad($order['id'], 6, '0', STR_PAD_LEFT); ?></strong></div>
                        <div><i class="fas fa-calendar"></i> <?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></div>
                        <div><span class="status status-<?php echo $order['status']; ?>"><?php echo ucfirst($order['status']); ?></span></div>
                        <div><strong><?php echo number_format($order['grand_total'], 2); ?> €</strong></div>
                    </div>
                    <div class="order-body">
                        <div><strong><i class="fas fa-map-marker-alt"></i> Livraison:</strong> <?php echo htmlspecialchars($order['shipping_address']); ?>, <?php echo htmlspecialchars($order['shipping_city']); ?> (<?php echo $order['shipping_postal_code']; ?>)</div>
                        <div><strong><i class="fas fa-phone"></i> Téléphone:</strong> <?php echo htmlspecialchars($order['phone']); ?></div>
                        <div><strong><i class="fas fa-credit-card"></i> Paiement:</strong> <?php echo ucfirst($order['payment_method']); ?></div>
                        
                        <div class="order-items">
                            <strong><i class="fas fa-box"></i> Articles commandés:</strong>
                            <?php while($item = $items->fetch_assoc()): ?>
                                <div class="order-item">
                                    <span><?php echo htmlspecialchars($item['name']); ?> x <?php echo $item['quantity']; ?></span>
                                    <span><?php echo number_format($item['subtotal'], 2); ?> €</span>
                                </div>
                            <?php endwhile; ?>
                        </div>
                        
                        <div class="order-actions">
                            <a href="order_details.php?id=<?php echo $order['id']; ?>" class="btn btn-view">
                                <i class="fas fa-eye"></i> Détails
                            </a>
                            
                            <?php if($can_modify): ?>
                                <a href="edit_order.php?id=<?php echo $order['id']; ?>" class="btn btn-edit">
                                    <i class="fas fa-edit"></i> Modifier
                                </a>
                                <button class="btn btn-cancel" onclick="showCancelModal(<?php echo $order['id']; ?>)">
                                    <i class="fas fa-ban"></i> Annuler
                                </button>
                                <button class="btn btn-delete" onclick="showDeleteModal(<?php echo $order['id']; ?>)">
                                    <i class="fas fa-trash"></i> Supprimer
                                </button>
                            <?php else: ?>
                                <button class="btn btn-disabled" disabled>
                                    <i class="fas fa-lock"></i> Non modifiable
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div class="empty-orders">
                <i class="fas fa-shopping-bag" style="font-size:60px;color:#ddd;margin-bottom:20px;"></i>
                <h3>Aucune commande</h3>
                <p>Vous n'avez pas encore passé de commande.</p>
                <a href="products.php" class="btn btn-view" style="display:inline-block;margin-top:20px;padding:12px 24px;">
                    <i class="fas fa-store"></i> Commencer mes achats
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- Modal Annuler -->
<div class="modal" id="cancelModal">
    <div class="modal-content">
        <div class="modal-icon"><i class="fas fa-exclamation-triangle" style="color:#ff9800;"></i></div>
        <h3>Annuler la commande ?</h3>
        <p>Êtes-vous sûr de vouloir annuler cette commande ? Cette action est irréversible.</p>
        <div class="modal-buttons">
            <button class="modal-btn modal-btn-cancel" onclick="closeModal()">Non, fermer</button>
            <a href="#" id="cancelConfirmLink" class="modal-btn modal-btn-confirm" style="text-decoration:none;">Oui, annuler</a>
        </div>
    </div>
</div>

<!-- Modal Supprimer -->
<div class="modal" id="deleteModal">
    <div class="modal-content">
        <div class="modal-icon"><i class="fas fa-trash-alt" style="color:#f44336;"></i></div>
        <h3>Supprimer la commande ?</h3>
        <p>Êtes-vous sûr de vouloir supprimer cette commande ? Cette action est définitive.</p>
        <div class="modal-buttons">
            <button class="modal-btn modal-btn-cancel" onclick="closeModal()">Non, fermer</button>
            <a href="#" id="deleteConfirmLink" class="modal-btn modal-btn-confirm" style="text-decoration:none;">Oui, supprimer</a>
        </div>
    </div>
</div>

<footer class="footer"><div class="container"><p>&copy; 2024 ShopEase - Tous droits réservés</p></div></footer>

<script>
function showCancelModal(orderId) {
    document.getElementById('cancelModal').classList.add('active');
    document.getElementById('cancelConfirmLink').href = '?cancel=' + orderId + '&confirm=1';
}

function showDeleteModal(orderId) {
    document.getElementById('deleteModal').classList.add('active');
    document.getElementById('deleteConfirmLink').href = '?delete=' + orderId + '&confirm=1';
}

function closeModal() {
    document.getElementById('cancelModal').classList.remove('active');
    document.getElementById('deleteModal').classList.remove('active');
}

// Fermer le modal en cliquant en dehors
document.getElementById('cancelModal')?.addEventListener('click', function(e) {
    if(e.target === this) closeModal();
});
document.getElementById('deleteModal')?.addEventListener('click', function(e) {
    if(e.target === this) closeModal();
});
</script>

</body>
</html>