<?php
session_start();
require_once './db_connect.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input_username = trim($_POST['username']);
    $input_password = $_POST['password'];

    // Zoek de gebruiker in de tabel `name`
    $stmt = $pdo->prepare("SELECT * FROM `name` WHERE username = ?");
    $stmt->execute([$input_username]);
    $user = $stmt->fetch();

    if ($user) {
        // Debug tip: Haal de onderstaande comment weg als het nog niet werkt
        // die("Ingevoerd: $input_password | Database hash: " . $user['password']);

        if (password_verify($input_password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['isAdmin'] = $user['isAdmin'];
            $_SESSION['username'] = $user['username'];

            if ($user['isAdmin'] == 1) {
                header("Location: admin.php");
            } else {
                header("Location: ../index.php");
            }
            exit;
        }
    }
    // Als we hier komen, was de user niet gevonden OF het wachtwoord fout
    $message = "Gebruikersnaam of wachtwoord is onjuist.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Barmflix | Login</title>
    <link rel="stylesheet" href="../styling/style.css">
</head>
<body>
    <div class="container" style="max-width: 400px; margin-top: 100px;">
        <h1>Inloggen</h1>
        <?php if ($message): ?>
            <p style="color: red;"><?= $message ?></p>
        <?php endif; ?>
        <form method="POST">
            <label>Gebruikersnaam</label>
            <input type="text" name="username" required>
            
            <label>Wachtwoord</label>
            <input type="password" name="password" required>
            
            <button type="submit" style="margin-top: 15px;">Inloggen</button>
        </form>
        <p style="margin-top: 15px;">Nog geen account? <a href="register.php">Registreer hier</a>.</p>
    </div>
</body>
</html>