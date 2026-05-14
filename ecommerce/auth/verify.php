<?php
include "../config/db.php";

if(isset($_GET['token'])){
    $token = $_GET['token'];
    
    $stmt = $conn->prepare("SELECT id, name FROM users WHERE verify_token=? AND is_verified=0");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $res = $stmt->get_result();
    
    if($res->num_rows == 1){
        $user = $res->fetch_assoc();
        
        $stmt = $conn->prepare("UPDATE users SET is_verified=1, verify_token=NULL WHERE verify_token=?");
        $stmt->bind_param("s", $token);
        
        if($stmt->execute()){
            echo "
            <!DOCTYPE html>
            <html>
            <head><meta charset='UTF-8'><title>Compte vérifié</title>
            <style>
                body{font-family:'Segoe UI',sans-serif;background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);min-height:100vh;display:flex;justify-content:center;align-items:center;}
                .container{background:white;border-radius:10px;padding:40px;text-align:center;max-width:500px;}
                .success{color:#4CAF50;font-size:64px;}
                .btn{display:inline-block;padding:12px 30px;background:linear-gradient(135deg,#667eea 0%,#764ba2 100%);color:white;text-decoration:none;border-radius:5px;}
            </style>
            </head>
            <body>
            <div class='container'>
                <div class='success'>✅</div>
                <h2>Compte vérifié avec succès !</h2>
                <p>Félicitations {$user['name']}, votre compte est maintenant actif.</p>
                <a href='login.php' class='btn'>Se connecter</a>
            </div>
            </body>
            </html>";
        } else {
            echo "❌ Erreur lors de la vérification";
        }
    } else {
        echo "❌ Token invalide ou déjà utilisé";
    }
} else {
    echo "❌ Aucun token fourni";
}
?>