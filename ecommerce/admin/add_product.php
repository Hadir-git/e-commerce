<?php
session_start();
include "../config/db.php";

// Vérifier si l'utilisateur est connecté et est admin
if(!isset($_SESSION['user'])){
    header("Location: ../auth/login.php");
    exit();
}

// Pour l'instant, on considère que tous les utilisateurs connectés peuvent ajouter des produits
// Vous pouvez ajouter une vérification admin plus tard avec un champ is_admin dans users

$message = "";
$error = "";

// Récupérer les catégories pour le select
$categories = $conn->query("SELECT * FROM categories ORDER BY name");

// Traitement du formulaire
if(isset($_POST['add_product'])){
    
    $name = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price = floatval($_POST['price']);
    $category_id = intval($_POST['category_id']);
    $stock = intval($_POST['stock']);
    $is_available = isset($_POST['is_available']) ? 1 : 0;
    
    // Validation
    $errors = [];
    
    if(empty($name)){
        $errors[] = "Le nom du produit est requis";
    }
    if($price <= 0){
        $errors[] = "Le prix doit être supérieur à 0";
    }
    if($category_id <= 0){
        $errors[] = "Veuillez sélectionner une catégorie";
    }
    
    // Gestion de l'upload d'image
    $image_name = '';
    if(isset($_FILES['image']) && $_FILES['image']['error'] == 0){
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if(in_array($ext, $allowed)){
            $image_name = time() . '_' . uniqid() . '.' . $ext;
            $upload_path = "../images/" . $image_name;
            
            if(move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)){
                // Image uploadée avec succès
            } else {
                $errors[] = "Erreur lors de l'upload de l'image";
            }
        } else {
            $errors[] = "Format d'image non autorisé (JPG, PNG, GIF, WEBP)";
        }
    } else {
        // Image par défaut
        $image_name = 'placeholder.jpg';
    }
    
    if(empty($errors)){
        // Insérer le produit
        $stmt = $conn->prepare("
            INSERT INTO products (name, description, price, image, category_id, stock, is_available, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->bind_param("ssdsiii", $name, $description, $price, $image_name, $category_id, $stock, $is_available);
        
        if($stmt->execute()){
            $message = "✅ Produit ajouté avec succès !";
            // Rediriger après 2 secondes
            echo "<script>setTimeout(function(){ window.location.href = 'products_list.php'; }, 2000);</script>";
        } else {
            $error = "❌ Erreur lors de l'ajout : " . $conn->error;
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter un produit - Administration</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f5f5f5;
            color: #333;
        }
        
        /* Header */
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem 0;
            position: sticky;
            top: 0;
            z-index: 1000;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        .nav {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .logo h2 {
            font-size: 1.8rem;
        }
        
        .logo a {
            color: white;
            text-decoration: none;
        }
        
        .nav-links {
            display: flex;
            gap: 20px;
            align-items: center;
            flex-wrap: wrap;
        }
        
        .nav-links a {
            color: white;
            text-decoration: none;
            transition: opacity 0.3s;
        }
        
        .nav-links a:hover {
            opacity: 0.8;
        }
        
        /* Page Title */
        .page-title {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 0;
            text-align: center;
        }
        
        .page-title h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
        }
        
        .page-title p {
            font-size: 1.1rem;
            opacity: 0.9;
        }
        
        /* Form Container */
        .form-container {
            padding: 40px 0;
        }
        
        .form-card {
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            max-width: 800px;
            margin: 0 auto;
            overflow: hidden;
        }
        
        .form-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px 30px;
        }
        
        .form-header h2 {
            font-size: 1.5rem;
        }
        
        .form-body {
            padding: 30px;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #555;
        }
        
        .form-group label .required {
            color: #f44336;
        }
        
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
            transition: border-color 0.3s;
        }
        
        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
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
        
        .checkbox-group input {
            width: auto;
        }
        
        .checkbox-group label {
            margin-bottom: 0;
        }
        
        .image-preview {
            margin-top: 10px;
            max-width: 200px;
            border: 1px solid #ddd;
            border-radius: 5px;
            padding: 10px;
            background: #f9f9f9;
        }
        
        .image-preview img {
            width: 100%;
            height: auto;
            border-radius: 5px;
        }
        
        .btn-submit {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #4CAF50 0%, #45a049 100%);
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            transition: transform 0.3s;
        }
        
        .btn-submit:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(76,175,80,0.3);
        }
        
        .btn-cancel {
            width: 100%;
            padding: 14px;
            background: #f0f0f0;
            color: #333;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 10px;
            transition: all 0.3s;
            text-decoration: none;
            text-align: center;
            display: inline-block;
        }
        
        .btn-cancel:hover {
            background: #e0e0e0;
        }
        
        .message {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        
        .message-success {
            background-color: #e8f5e9;
            color: #2e7d32;
            border-left: 4px solid #2e7d32;
        }
        
        .message-error {
            background-color: #ffebee;
            color: #c62828;
            border-left: 4px solid #c62828;
        }
        
        /* Footer */
        .footer {
            background: #2c3e50;
            color: white;
            padding: 30px 0 20px;
            margin-top: 50px;
        }
        
        .footer-bottom {
            text-align: center;
            padding-top: 20px;
            border-top: 1px solid #34495e;
            color: #bdc3c7;
        }
        
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

<!-- Header -->
<header class="header">
    <div class="container">
        <div class="nav">
            <div class="logo">
                <a href="../index.php">
                    <h2>🛍️ ShopEase Admin</h2>
                </a>
            </div>
            <div class="nav-links">
                <a href="../index.php"><i class="fas fa-home"></i> Accueil</a>
                <a href="products_list.php"><i class="fas fa-box"></i> Produits</a>
                <a href="add_product.php"><i class="fas fa-plus"></i> Ajouter</a>
                <a href="../logout.php"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </div>
    </div>
</header>

<!-- Page Title -->
<section class="page-title">
    <div class="container">
        <h1><i class="fas fa-plus-circle"></i> Ajouter un produit</h1>
        <p>Ajoutez un nouveau produit à votre catalogue</p>
    </div>
</section>

<!-- Form Container -->
<section class="form-container">
    <div class="container">
        <div class="form-card">
            <div class="form-header">
                <h2><i class="fas fa-box"></i> Informations produit</h2>
            </div>
            <div class="form-body">
                <?php if($message): ?>
                    <div class="message message-success">
                        <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                
                <?php if($error): ?>
                    <div class="message message-error">
                        <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" enctype="multipart/form-data">
                    <div class="form-group">
                        <label>Nom du produit <span class="required">*</span></label>
                        <input type="text" name="name" placeholder="Ex: Smartphone Pro Max" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Description</label>
                        <textarea name="description" placeholder="Description détaillée du produit..."></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Prix (€) <span class="required">*</span></label>
                            <input type="number" name="price" step="0.01" placeholder="0.00" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Stock <span class="required">*</span></label>
                            <input type="number" name="stock" value="0" required>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label>Catégorie <span class="required">*</span></label>
                            <select name="category_id" required>
                                <option value="">Sélectionner une catégorie</option>
                                <?php while($cat = $categories->fetch_assoc()): ?>
                                    <option value="<?php echo $cat['id']; ?>">
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label>Image du produit</label>
                            <input type="file" name="image" accept="image/*" id="imageInput">
                            <div class="image-preview" id="imagePreview" style="display: none;">
                                <img id="previewImg" src="#" alt="Aperçu">
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" name="is_available" id="is_available" checked>
                            <label for="is_available">Produit disponible à la vente</label>
                        </div>
                    </div>
                    
                    <button type="submit" name="add_product" class="btn-submit">
                        <i class="fas fa-save"></i> Ajouter le produit
                    </button>
                    
                    <a href="products_list.php" class="btn-cancel">
                        <i class="fas fa-times"></i> Annuler
                    </a>
                </form>
            </div>
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="footer">
    <div class="container">
        <div class="footer-bottom">
            <p>&copy; 2024 ShopEase - Administration</p>
        </div>
    </div>
</footer>

<script>
// Aperçu de l'image avant upload
document.getElementById('imageInput').addEventListener('change', function(e) {
    const preview = document.getElementById('imagePreview');
    const img = document.getElementById('previewImg');
    
    if(this.files && this.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            img.src = e.target.result;
            preview.style.display = 'block';
        }
        reader.readAsDataURL(this.files[0]);
    } else {
        preview.style.display = 'none';
    }
});
</script>

</body>
</html>