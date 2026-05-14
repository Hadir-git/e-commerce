<?php
include "../config/db.php";
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;
require __DIR__ . '/../PHPMailer/PHPMailer/src/Exception.php';
require __DIR__ . '/../PHPMailer/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/../PHPMailer/PHPMailer/src/SMTP.php';

$message = "";
$error = "";

if(isset($_POST['send'])){
    $email = trim($_POST['email']);
    
    $stmt = $conn->prepare("SELECT id, name FROM users WHERE email=?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if($res->num_rows == 0){
        $error = "❌ Email introuvable";
    } else {
        $user = $res->fetch_assoc();
        $token = bin2hex(random_bytes(32));
        
        $stmt = $conn->prepare("UPDATE users SET reset_token=? WHERE email=?");
        $stmt->bind_param("ss", $token, $email);
        $stmt->execute();
        
        $protocol = isset($_SERVER['HTTPS']) ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'];
        $link = $protocol . $host . "/ecommerce/auth/reset_password.php?token=" . $token;
        
        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host = 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = 'benmansourhiba74@gmail.com';
            $mail->Password = 'pdpyiqsbpwlgwdrz';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port = 587;
            $mail->setFrom('benmansourhiba74@gmail.com', 'E-commerce');
            $mail->addAddress($email);
            $mail->isHTML(true);
            $mail->Subject = "Réinitialisation mot de passe";
            $mail->Body = "<h2>Bonjour {$user['name']}</h2><p>Cliquez ici pour réinitialiser :</p><a href='$link'>Réinitialiser</a>";
            $mail->send();
            $message = "✅ Email envoyé !";
        } catch(Exception $e){
            $error = "❌ Erreur d'envoi";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Mot de passe oublié</title>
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
        .login-link{text-align:center;margin-top:20px;}
        a{color:#667eea;text-decoration:none;}
    </style>
</head>
<body>
    <div class="container">
        <h2>Mot de passe oublié</h2>
        <?php if($message): ?><div class="success"><?php echo $message; ?></div><?php endif; ?>
        <?php if($error): ?><div class="error"><?php echo $error; ?></div><?php endif; ?>
        <form method="POST">
            <div class="form-group"><input type="email" name="email" placeholder="Votre email" required></div>
            <button type="submit" name="send">Envoyer</button>
        </form>
        <div class="login-link"><a href="login.php">Retour à la connexion</a></div>
    </div>
</body>
</html>