<?php
session_start();
require_once './db_connect.php';

// Beveiliging: moet ingelogd zijn
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$message = "";
$user_id = $_SESSION['user_id'];

// 1. Haal de huidige gegevens op
$stmt = $pdo->prepare("SELECT * FROM `name` WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_username = trim($_POST['username']);
    $new_email = trim($_POST['email']);
    $new_password = $_POST['password'];
    
    try {
        // --- Deel A: Tekst gegevens bijwerken ---
        $sql = "UPDATE `name` SET username = ?, email = ? WHERE id = ?";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$new_username, $new_email, $user_id]);
        $_SESSION['username'] = $new_username; // Update sessie naam

        // --- Deel B: Wachtwoord bijwerken (alleen als het is ingevuld) ---
        if (!empty($new_password)) {
            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE `name` SET password = ? WHERE id = ?");
            $stmt->execute([$hashed_password, $user_id]);
        }

        // --- Deel C: Profielfoto uploaden ---
        if (!empty($_FILES['pfp']['name'])) {
            $target_dir = "../profile_pictures/";
            // Zorg dat de bestandsnaam uniek is (bijv: 1_16253412.jpg)
            $file_extension = pathinfo($_FILES["pfp"]["name"], PATHINFO_EXTENSION);
            $new_pfp_name = $user_id . "_" . time() . "." . $file_extension;
            $target_file = $target_dir . $new_pfp_name;

            if (move_uploaded_file($_FILES["pfp"]["tmp_name"], $target_file)) {
                // Verwijder oude foto als die bestaat (behalve de standaard)
                if ($user['profilePicture'] && file_exists($target_dir . $user['profilePicture'])) {
                    unlink($target_dir . $user['profilePicture']);
                }
                
                $stmt = $pdo->prepare("UPDATE `name` SET profilePicture = ? WHERE id = ?");
                $stmt->execute([$new_pfp_name, $user_id]);
            }
        }

        $message = "Profiel succesvol bijgewerkt!";
        // Ververs de data voor de weergave
        header("Refresh:2"); 
    } catch (Exception $e) {
        $message = "Fout bij bijwerken: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Barmflix | Mijn Profiel</title>
    <link rel="stylesheet" href="../styling/style.css">
</head>
<body>
    <nav>
        <a href="../index.php">TERUG NAAR HOME</a>
    </nav>

    <div class="container" style="max-width: 600px;">
        <h1>Profiel Instellingen</h1>
        
        <?php if ($message): ?>
            <div style="background: #1a1a1a; padding: 10px; border-left: 4px solid #39ff14; color: #39ff14; margin-bottom: 20px;">
                <?= $message ?>
            </div>
        <?php endif; ?>

        <div class="admin-panel">
            <form method="POST" enctype="multipart/form-data">
                <div style="text-align: center; margin-bottom: 20px;">
                    <?php 
                        $pfp = !empty($user['profilePicture']) ? "../profile_pictures/".$user['profilePicture'] : "https://via.placeholder.com/150";
                    ?>
                    <img src="<?= $pfp ?>" alt="PFP" style="width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 3px solid #39ff14;">
                    <br>
                    <label for="pfp" style="cursor: pointer; color: #39ff14; font-size: 0.8em;">Verander Foto</label>
                    <input type="file" id="pfp" name="pfp" style="display:none;" accept="image/*">
                </div>

                <label>Gebruikersnaam</label>
                <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>

                <label>E-mail</label>
                <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>

                <label>Nieuw Wachtwoord (leeg laten om niet te wijzigen)</label>
                <input type="password" name="password" placeholder="********">

                <button type="submit" style="width: 100%; margin-top: 20px;">OPSLAAN</button>
            </form>
        </div>
    </div>
</body>
</html>