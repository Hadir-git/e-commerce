<?php
session_start();
include "../config/db.php";

if(!isset($_SESSION['user'])){
    header("Location: ../auth/login.php");
    exit();
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if($id == 0){
    header("Location: products_list.php");
    exit();
}

// Récupérer le produit
$product = $conn->query("SELECT * FROM products WHERE id = $id")->fetch_assoc();
if(!$product){
    header("Location: products_list.php");
    exit();
}

$categories = $conn->query("SELECT * FROM categories ORDER BY name");
$message = "";
$error = "";

if(isset($_POST['update_product'])){
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $category_id = intval($_POST['category_id']);
    $stock = intval($_POST['stock']);
    $is_available = isset($_POST['is_available']) ? 1 : 0;
    
    $image_name = $product['image'];
    
    // Gestion de l'upload d'image
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0){
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if(in_array($ext, $allowed)){
            // Supprimer l'ancienne image
            if($image_name != 'placeholder.jpg'){
                @unlink("../images/" . $image_name);
            }
            
            $image_name = time() . '_' . uniqid() . '.' . $ext;
            move_uploaded_file($_FILES['image']['tmp_name'], "../images/" . $image_name);
        }
    }
    
    $stmt = $conn->prepare("
        UPDATE products 
        SET name=?, description=?, price=?, image=?, category_id=?, stock=?, is_available=?
        WHERE id=?
    ");
    
    $stmt->bind_param("ssdsiiii", $name, $description, $price, $image_name, $category_id, $stock, $is_available, $id);
    
    if($stmt->execute()){
        $message = "✅ Produit modifié avec succès !";
        // Recharger les données
        $product = $conn->query("SELECT * FROM products WHERE id = $id")->fetch_assoc();
    } else {
        $error = "❌ Erreur lors de la modification";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier un produit - Administration</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* Mêmes styles que add_product.php */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
        }
        
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 0;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .nav {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        
        .logo a {
            color: white;
            text-decoration: none;
        }
        
        .nav-links {
            display: flex;
            gap: 20px;
        }
        
        .nav-links a {
            color: white;
            text-decoration: none;
        }
        
        .page-title {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 0;
            text-align: center;
        }
        
        .form-container {
            padding: 40px 0;
        }
        
        .form-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            overflow: hidden;
        }
        
        .form-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 30px;
        }
        
        .form-body {
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .image-preview {
            margin-top: 10px;
            max-width: 150px;
        }
        
        .image-preview img {
            width: 100%;
            border-radius: 5px;
        }
        
        .btn-submit {
            width: 100%;
            padding: 12px;
            background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }
        
        .btn-cancel {
            width: 100%;
            padding: 12px;
            background: #f0f0f0;
            color: #333;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            margin-top: 10px;
            text-align: center;
            display: inline-block;
            text-decoration: none;
        }
        
        .message {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .message-success {
            background: #e8f5e9;
            color: #2e7d32;
        }
        
        .message-error {
            background: #ffebee;
            color: #c62828;
        }
        
        .footer {
            background: #2c3e50;
            color: white;
            text-align: center;
            padding: 30px 0;
            margin-top: 50px;
        }
    </style>
</head>
<body>

<header class="header">
    <div class="nav">
        <div class="logo">
            <a href="../index.php">🛍️ ShopEase Admin</a>
        </div>
        <div class="nav-links">
            <a href="../index.php">Accueil</a>
            <a href="products_list.php">Produits</a>
            <a href="add_product.php">Ajouter</a>
            <a href="../logout.php">Déconnexion</a>
        </div>
    </div>
</header>

<section class="page-title">
    <div class="container">
        <h1>Modifier le produit</h1>
    </div>
</section>

<section class="form-container">
    <div class="container">
        <div class="form-card">
            <div class="form-header">
                <h2>✏️ Modifier : <?php echo htmlspecialchars($product['name']); ?></h2>
            </div>
            <div class="form-body">
                <?php if($message): ?>
                    <div class="message message-success"><?php echo $message; ?></div>
                <?php endif; ?>
                
                <?php if($error): ?>
                    <div class="message message-error"><?php echo $error; ?></div>
                <?php endif; ?>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Nom du produit</label>
                        <input type="text" name="name" value="<?php echo htmlspecialchars($product['name']); ?>" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description"><?php echo htmlspecialchars($product['description']); ?></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Prix (€)</label>
                            <input type="number" name="price" step="0.01" value="<?php echo $product['price']; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Stock</label>
                            <input type="number" name="stock" value="<?php echo $product['stock']; ?>" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Catégorie</label>
                            <select name="category_id">
                                <?php while($cat = $categories->fetch_assoc()): ?>
                                    <option value="<?php echo $cat['id']; ?>" <?php echo $cat['id'] == $product['category_id'] ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Nouvelle image</label>
                            <input type="file" name="image" accept="image/*">
                            <?php if($product['image']): ?>
                                <div class="image-preview">
                                    <img src="../images/<?php echo $product['image']; ?>" alt="Image actuelle">
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" name="is_available" id="is_available" <?php echo $product['is_available'] ? 'checked' : ''; ?>>
                            <label for="is_available">Produit disponible</label>
                        </div>
                    </div>
                    
                    <button type="submit" name="update_product" class="btn-submit">
                        Mettre à jour
                    </button>
                    
                    <a href="products_list.php" class="btn-cancel">Annuler</a>
                </form>
            </div>
        </div>
    </div>
</section>

<footer class="footer">
    <div class="container">
        <p>&copy; 2024 ShopEase - Administration</p>
    </div>
</footer>

</body>
</html>