<?php
include "../config/db.php";

$message = "";
$error = "";

if(!isset($_GET['token'])){
    die("❌ Token invalide");
}

$token = $_GET['token'];

$stmt = $conn->prepare("SELECT id, name FROM users WHERE reset_token=?");
$stmt->bind_param("s", $token);
$stmt->execute();
$res = $stmt->get_result();

if($res->num_rows == 0){
    die("❌ Token invalide ou expiré");
}

$user = $res->fetch_assoc();

if(isset($_POST['reset'])){
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    
    if(strlen($password) < 6){
        $error = "Le mot de passe doit contenir au moins 6 caractères";
    } elseif($password !== $confirm_password){
        $error = "Les mots de passe ne correspondent pas";
    } else {
        $hashed_password = password_hash($password, PASSWORD_BCRYPT);
        $stmt = $conn->prepare("UPDATE users SET password=?, reset_token=NULL WHERE reset_token=?");
        $stmt->bind_param("ss", $hashed_password, $token);
        if($stmt->execute()){
            $message = "✅ Mot de passe changé avec succès !";
        } else {
            $error = "❌ Erreur lors de la mise à jour";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Réinitialisation</title>
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',sans-serif;background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);min-height:100vh;display:flex;justify-content:center;align-items:center;}
        .container{background:white;border-radius:10px;padding:40px;max-width:450px;width:100%;}
        h2{text-align:center;margin-bottom:20px;}
        .form-group{margin-bottom:20px;}
        input{width:100%;padding:12px;border:1px solid #ddd;border-radius:5px;}
        button{width:100%;padding:12px;background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;border:none;border-radius:5px;cursor:pointer;}
        .success{background:#e8f5e9;color:#2e7d32;padding:12px;border-radius:5px;margin-bottom:20px;}
        .error{background:#ffebee;color:#c62828;padding:12px;border-radius:5px;margin-bottom:20px;}
    </style>
</head>
<body>
    <div class="container">
        <h2>Nouveau mot de passe</h2>
        <p style="text-align:center;margin-bottom:20px;">Bonjour <?php echo htmlspecialchars($user['name']); ?></p>
        <?php if($message): ?><div class="success"><?php echo $message; ?><br><a href="login.php" style="color:#2e7d32;">Se connecter</a></div><?php endif; ?>
        <?php if($error): ?><div class="error"><?php echo $error; ?></div><?php endif; ?>
        <?php if(!$message): ?>
        <form method="POST">
            <div class="form-group"><input type="password" name="password" placeholder="Nouveau mot de passe" required></div>
            <div class="form-group"><input type="password" name="confirm_password" placeholder="Confirmer" required></div>
            <button type="submit" name="reset">Changer</button>
        </form>
        <?php endif; ?>
    </div>
</body>
</html>