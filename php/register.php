<?php
require_once './db_connect.php';
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (!empty($username) && !empty($email) && !empty($password)) {
        // Hash het wachtwoord precies zoals je vroeg
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $isAdmin = 0; // Standaard is een nieuwe gebruiker GEEN admin

        try {
            // Check of de gebruiker al bestaat
            $stmt = $pdo->prepare("SELECT id FROM `name` WHERE username = ? OR email = ?");
            $stmt->execute([$username, $email]);
            
            if ($stmt->rowCount() > 0) {
                $message = "Gebruikersnaam of e-mailadres is al in gebruik!";
            } else {
                // Voeg de nieuwe gebruiker toe
                $sql = "INSERT INTO `name` (username, email, password, isAdmin) VALUES (?, ?, ?, ?)";
                $stmt = $pdo->prepare($sql);
                if ($stmt->execute([$username, $email, $hashed_password, $isAdmin])) {
                    $message = "Registratie succesvol! Je kunt nu inloggen.";
                }
            }
        } catch (Exception $e) {
            $message = "Fout bij registreren: " . $e->getMessage();
        }
    } else {
        $message = "Vul alle velden in aub.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Barmflix | Registreren</title>
    <link rel="stylesheet" href="../styling/style.css">
</head>
<body>
    <div class="container" style="max-width: 400px; margin-top: 100px;">
        <h1>Registreren</h1>
        <?php if ($message): ?>
            <p style="color: #39ff14;"><?= $message ?></p>
        <?php endif; ?>
        <form method="POST">
            <label>Gebruikersnaam</label>
            <input type="text" name="username" required>
            
            <label>E-mailadres</label>
            <input type="email" name="email" required>
            
            <label>Wachtwoord</label>
            <input type="password" name="password" required>
            
            <button type="submit" style="margin-top: 15px;">Account Aanmaken</button>
        </form>
        <p style="margin-top: 15px;">Al een account? <a href="login.php">Log hier in</a>.</p>
    </div>
</body>
</html>