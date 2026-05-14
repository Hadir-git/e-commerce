<?php
session_start();
include "config/db.php";

if(!isset($_SESSION['user'])){
    header("Location: auth/login.php");
    exit();
}

$user_id = $_SESSION['user']['id'];
$message = "";
$error = "";

$user = $conn->query("SELECT * FROM users WHERE id = $user_id")->fetch_assoc();

if(isset($_POST['update_profile'])){
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    
    if(empty($name) || empty($email)){
        $error = "Tous les champs sont requis";
    } else {
        $stmt = $conn->prepare("UPDATE users SET name = ?, email = ? WHERE id = ?");
        $stmt->bind_param("ssi", $name, $email, $user_id);
        if($stmt->execute()){
            $_SESSION['user']['name'] = $name;
            $_SESSION['user']['email'] = $email;
            $message = "Profil mis à jour !";
            $user['name'] = $name;
            $user['email'] = $email;
        } else {
            $error = "Erreur lors de la mise à jour";
        }
    }
}

if(isset($_POST['change_password'])){
    $current = $_POST['current_password'];
    $new = $_POST['new_password'];
    $confirm = $_POST['confirm_password'];
    
    if(password_verify($current, $user['password'])){
        if($new === $confirm){
            if(strlen($new) >= 6){
                $hashed = password_hash($new, PASSWORD_DEFAULT);
                $conn->query("UPDATE users SET password = '$hashed' WHERE id = $user_id");
                $message = "Mot de passe changé !";
            } else {
                $error = "6 caractères minimum";
            }
        } else {
            $error = "Les mots de passe ne correspondent pas";
        }
    } else {
        $error = "Mot de passe actuel incorrect";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mon profil - ShopEase</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',sans-serif;background:#f5f5f5;}
        .header{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;padding:1rem 0;}
        .container{max-width:1000px;margin:0 auto;padding:0 20px;}
        .nav{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;}
        .logo a{color:white;text-decoration:none;font-size:1.8rem;}
        .nav-links{display:flex;gap:20px;}
        .nav-links a{color:white;text-decoration:none;}
        .page-title{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;padding:40px 0;text-align:center;}
        .profile-container{padding:40px 0;}
        .profile-card{background:white;border-radius:10px;box-shadow:0 2px 10px rgba(0,0,0,0.1);margin-bottom:30px;overflow:hidden;}
        .card-header{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;padding:20px 30px;}
        .card-body{padding:30px;}
        .form-group{margin-bottom:20px;}
        .form-group label{display:block;margin-bottom:8px;font-weight:600;}
        .form-group input{width:100%;padding:12px;border:1px solid #ddd;border-radius:5px;}
        .btn{padding:12px 24px;border:none;border-radius:5px;cursor:pointer;font-weight:bold;}
        .btn-primary{background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;}
        .message-success{background:#e8f5e9;color:#2e7d32;padding:12px;border-radius:5px;margin-bottom:20px;}
        .message-error{background:#ffebee;color:#c62828;padding:12px;border-radius:5px;margin-bottom:20px;}
        .footer{background:#2c3e50;color:white;text-align:center;padding:30px 0;margin-top:50px;}
    </style>
</head>
<body>

<header class="header">
    <div class="container">
        <div class="nav">
            <div class="logo"><a href="index.php">🛍️ ShopEase</a></div>
            <div class="nav-links"><a href="index.php">Accueil</a><a href="products.php">Produits</a><a href="cart.php">Panier</a><a href="orders.php">Commandes</a><a href="logout.php">Déconnexion</a></div>
        </div>
    </div>
</header>

<section class="page-title"><div class="container"><h1>Mon profil</h1></div></section>

<section class="profile-container">
    <div class="container">
        <?php if($message): ?><div class="message-success"><?php echo $message; ?></div><?php endif; ?>
        <?php if($error): ?><div class="message-error"><?php echo $error; ?></div><?php endif; ?>
        
        <div class="profile-card">
            <div class="card-header"><h2>Informations personnelles</h2></div>
            <div class="card-body">
                <form method="POST">
                    <div class="form-group"><label>Nom complet</label><input type="text" name="name" value="<?php echo htmlspecialchars($user['name']); ?>" required></div>
                    <div class="form-group"><label>Email</label><input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required></div>
                    <button type="submit" name="update_profile" class="btn btn-primary">Mettre à jour</button>
                </form>
            </div>
        </div>
        
        <div class="profile-card">
            <div class="card-header"><h2>Changer le mot de passe</h2></div>
            <div class="card-body">
                <form method="POST">
                    <div class="form-group"><label>Mot de passe actuel</label><input type="password" name="current_password" required></div>
                    <div class="form-group"><label>Nouveau mot de passe</label><input type="password" name="new_password" required></div>
                    <div class="form-group"><label>Confirmer</label><input type="password" name="confirm_password" required></div>
                    <button type="submit" name="change_password" class="btn btn-primary">Changer</button>
                </form>
            </div>
        </div>
    </div>
</section>

<footer class="footer"><div class="container"><p>&copy; 2024 ShopEase</p></div></footer>
</body>
</html>