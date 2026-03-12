<?php
session_start();

// 1. Maak EERST verbinding met de database
// Let op: index.php staat in de hoofdmap, dus we gaan de map 'php' in.
require_once './php/db_connect.php'; 

$userPfp = null;

// 2. Nu pas kunnen we $pdo gebruiken
if (isset($_SESSION['user_id'])) {
    try {
        // We halen de PFP op van de ingelogde gebruiker
        $stmt = $pdo->prepare("SELECT profilePicture FROM `name` WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $currentUser = $stmt->fetch();
        
        if ($currentUser) {
            $userPfp = $currentUser['profilePicture'];
        }
    } catch (Exception $e) {
        // Als er iets misgaat, laten we het stilzwijgend falen of loggen we het
        error_log($e->getMessage());
    }
}

// 3. Je bestaande code om de films op te halen
try {
    $stmt = $pdo->query("SELECT id, movie, thumbnail FROM video");
    $movies = $stmt->fetchAll();
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Barmflix | Home</title>
    <link rel="stylesheet" href="./styling/style.css">
</head>
<body>
    <nav>
    <a href="./index.php" class="logo">BARMFLIX</a>
    <div class="links">
        <a href="./index.php">Browse</a>
        
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="./php/profile.php" class="profile-link" style="display: flex; align-items: center; gap: 8px;">
                <?php 
                    // Check of het bestand echt bestaat, anders default
                    $imagePath = !empty($userPfp) && file_exists("./profile_pictures/" . $userPfp) 
                                 ? "./profile_pictures/" . $userPfp 
                                 : "./profile_pictures/default.png";
                ?>
                <img src="<?= $imagePath ?>" alt="PFP" style="width: 30px; height: 30px; border-radius: 50%; object-fit: cover; border: 2px solid #39ff14;">
                Mijn Profiel
            </a>

            <?php if ($_SESSION['isAdmin'] == 1): ?>
                <a href="./php/admin.php">Admin Panel</a>
            <?php endif; ?>
            
            <a href="./php/logout.php">Uitloggen</a>
        <?php else: ?>
            <a href="./php/login.php">Inloggen</a>
        <?php endif; ?>
    </div>
</nav>

    <div class="container">
        <h1>Available Content</h1>
        <div class="movie-grid">
            <!-- Hier worden de titels opgehaald zodat je met je vriendin ruzie kan maken over wat je wilt gaan kijken. Na de ruzie kunnen jullie in vrede scheiden-->
            <?php foreach ($movies as $movie): ?>
                <!--Als je vriendin nog bij je is of je bent single, kan je nu de keuze maken om de film te kijken en door op de keuzes te klikken en naar de video pagina te gaan-->
                <a href="./php/video.php?id=<?= $movie['id'] ?>" class="movie-card">
                    <!-- thumbnail van de film uit de database -->
                    <div class="thumbnail">
                        <?php if ($movie['thumbnail']): 
                            $thumbnailPath = (strpos($movie['thumbnail'], 'http') === 0) ? $movie['thumbnail'] : './thumbnails/' . $movie['thumbnail'];
                        ?>
                            <img src="<?= htmlspecialchars($thumbnailPath) ?>" alt="<?= htmlspecialchars($movie['movie']) ?>">
                        <?php else: ?>
                            <div class="no-thumbnail">No Image</div>
                        <?php endif; ?>
                    </div>
                    <!-- hier wordt de titel van de film opgehaald en netjes weergegeven niet zoals ik deze tekst nu schrijf-->
                    <h3><?= htmlspecialchars($movie['movie']) ?></h3>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>
