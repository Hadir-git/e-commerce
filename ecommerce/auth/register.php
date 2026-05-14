<?php
include "../config/db.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require __DIR__ . '/../PHPMailer/PHPMailer/src/Exception.php';
require __DIR__ . '/../PHPMailer/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/../PHPMailer/PHPMailer/src/SMTP.php';

if(isset($_POST['register'])){

    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    
    // Validation
    $errors = [];
    if(empty($name) || strlen($name) < 2) $errors[] = "Le nom doit contenir au moins 2 caractères";
    if(empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = "Email invalide";
    if(empty($password) || strlen($password) < 6) $errors[] = "Le mot de passe doit contenir au moins 6 caractères";
    
    if(!empty($errors)){
        die(implode("<br>", $errors));
    }
    
    $hashed_password = password_hash($password, PASSWORD_BCRYPT);

    // Vérifier si l'email existe déjà
    $stmt = $conn->prepare("SELECT id FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if($res->num_rows > 0){
        die("❌ Email déjà utilisé");
    }

    // Générer un token de vérification
    $token = bin2hex(random_bytes(32));

    // Insérer l'utilisateur
    $stmt = $conn->prepare("
        INSERT INTO users(name, email, password, is_verified, verify_token)
        VALUES(?, ?, ?, 0, ?)
    ");
    $stmt->bind_param("ssss", $name, $email, $hashed_password, $token);
    
    if($stmt->execute()){
        
        $protocol = isset($_SERVER['HTTPS']) ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'];
        $link = $protocol . $host . "/ecommerce/auth/verify.php?token=" . $token;

        // Configuration EMAIL
        $monEmailReel = 'benmansourhiba74@gmail.com';
        $monMotDePasseApp = 'pdpyiqsbpwlgwdrz';
        
        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = $monEmailReel;
            $mail->Password = $monMotDePasseApp;
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            $mail->SMTPOptions = ['ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]];
            
            $mail->setFrom($monEmailReel, 'E-commerce');
            $mail->addAddress($email, $name);
            $mail->isHTML(true);
            $mail->Subject = "Vérification de votre compte";
            $mail->Body = "<h2>Bonjour $name 👋</h2><p>Cliquez ici pour activer votre compte :</p><a href='$link'>Activer mon compte</a>";
            
            $mail->send();
            
            echo "
            <!DOCTYPE html>
            <html>
            <head><meta charset='UTF-8'><title>Inscription réussie</title>
            <style>
                body{font-family:'Segoe UI',sans-serif;background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);min-height:100vh;display:flex;justify-content:center;align-items:center;}
                .container{background:white;border-radius:10px;padding:40px;text-align:center;max-width:500px;}
                .icon{color:#4CAF50;font-size:64px;margin-bottom:20px;}
                .btn{display:inline-block;padding:12px 30px;background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;text-decoration:none;border-radius:5px;}
            </style>
            </head>
            <body>
            <div class='container'>
                <div class='icon'>✅</div>
                <h2>Inscription réussie !</h2>
                <p>Un email de vérification a été envoyé à <strong>$email</strong></p>
                <a href='login.php' class='btn'>Aller à la connexion</a>
            </div>
            </body>
            </html>";
            
        } catch (Exception $e) {
            echo "❌ Erreur SMTP: " . $mail->ErrorInfo;
        }
    } else {
        echo "❌ Erreur lors de l'inscription";
    }
} else {
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inscription - ShopEase</title>
    <style>
        *{margin:0;padding:0;box-sizing:border-box;}
        body{font-family:'Segoe UI',sans-serif;background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);min-height:100vh;display:flex;justify-content:center;align-items:center;padding:20px;}
        .register-container{background:white;border-radius:10px;box-shadow:0 15px 35px rgba(0,0,0,0.2);width:100%;max-width:450px;padding:40px;}
        h2{text-align:center;color:#333;margin-bottom:30px;}
        .form-group{margin-bottom:20px;}
        input{width:100%;padding:12px 15px;border:1px solid #ddd;border-radius:5px;font-size:16px;}
        input:focus{outline:none;border-color:#667eea;}
        button{width:100%;padding:12px;background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;border:none;border-radius:5px;font-size:16px;font-weight:bold;cursor:pointer;transition:transform 0.2s;}
        button:hover{transform:translateY(-2px);}
        .login-link{text-align:center;margin-top:20px;color:#666;}
        .login-link a{color:#667eea;text-decoration:none;}
    </style>
</head>
<body>
    <div class="register-container">
        <h2>📝 Inscription</h2>
        <form method="POST">
            <div class="form-group"><input type="text" name="name" placeholder="Nom complet" required></div>
            <div class="form-group"><input type="email" name="email" placeholder="Email" required></div>
            <div class="form-group"><input type="password" name="password" placeholder="Mot de passe (min 6 caractères)" required></div>
            <button type="submit" name="register">S'inscrire</button>
        </form>
        <div class="login-link">Déjà un compte ? <a href="login.php">Connectez-vous</a></div>
    </div>
</body>
</html>
<?php } ?>