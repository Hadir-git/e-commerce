<?php
session_start();
include "../config/db.php";

$error = "";
$email_saved = "";

if(isset($_COOKIE['remember_email'])){
    $email_saved = $_COOKIE['remember_email'];
}

if(isset($_POST['login'])){
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']) ? true : false;
    
    if(empty($email) || empty($password)){
        $error = "Veuillez remplir tous les champs";
    } else {
        $stmt = $conn->prepare("SELECT * FROM users WHERE email=?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();
        $user = $res->fetch_assoc();

        if($user){
            if($user['is_verified'] == 0){
                $error = "❌ Compte non vérifié. Veuillez vérifier votre email.";
            } elseif(password_verify($password, $user['password'])){
                $_SESSION['user'] = $user;
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                
                if($remember){
                    setcookie('remember_email', $email, time() + (86400 * 30), "/");
                } else {
                    if(isset($_COOKIE['remember_email'])){
                        setcookie('remember_email', '', time() - 3600, "/");
                    }
                }
                header("Location: ../index.php");
                exit();
            } else {
                $error = "❌ Mot de passe incorrect";
            }
        } else {
            $error = "❌ Aucun compte trouvé avec cet email";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - ShopEase</title>
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',sans-serif;background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);min-height:100vh;display:flex;justify-content:center;align-items:center;padding:20px;}
        .login-container{background:white;border-radius:10px;box-shadow:0 15px 35px rgba(0,0,0,0.2);width:100%;max-width:450px;padding:40px;}
        h2{text-align:center;color:#333;margin-bottom:30px;}
        .form-group{margin-bottom:20px;}
        label{display:block;margin-bottom:5px;color:#666;font-size:14px;}
        input{width:100%;padding:12px 15px;border:1px solid #ddd;border-radius:5px;font-size:16px;}
        input:focus{outline:none;border-color:#667eea;}
        .checkbox-group{display:flex;align-items:center;margin-bottom:20px;}
        .checkbox-group input{width:auto;margin-right:10px;}
        button{width:100%;padding:12px;background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;border:none;border-radius:5px;font-size:16px;font-weight:bold;cursor:pointer;transition:transform 0.2s;}
        button:hover{transform:translateY(-2px);}
        .register-link{text-align:center;margin-top:20px;}
        .register-link a{color:#667eea;text-decoration:none;}
        .forgot-password{text-align:right;margin-bottom:20px;}
        .forgot-password a{color:#999;text-decoration:none;font-size:12px;}
        .error-message{background:#ffebee;color:#c62828;padding:12px;border-radius:5px;margin-bottom:20px;text-align:center;}
    </style>
</head>
<body>
    <div class="login-container">
        <h2>🔐 Connexion</h2>
        <?php if($error): ?><div class="error-message"><?php echo $error; ?></div><?php endif; ?>
        <form method="POST">
            <div class="form-group"><label>Email</label><input type="email" name="email" placeholder="votre@email.com" required value="<?php echo htmlspecialchars($email_saved); ?>"></div>
            <div class="form-group"><label>Mot de passe</label><input type="password" name="password" placeholder="Votre mot de passe" required></div>
            <div class="checkbox-group"><input type="checkbox" name="remember" id="remember"><label for="remember">Se souvenir de moi</label></div>
            <div class="forgot-password"><a href="forgot_password.php">Mot de passe oublié ?</a></div>
            <button type="submit" name="login">Se connecter</button>
        </form>
        <div class="register-link">Pas encore de compte ? <a href="register.php">Inscrivez-vous</a></div>
    </div>
</body>
</html>