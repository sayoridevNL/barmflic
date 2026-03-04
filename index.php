<?php
//opnieuw wordt de database geconnect om de films op te halen 
require_once './php/db_connect.php';

// hier wordt de code geconnect aan de database en haalt de films op zodat ze netjes in de rij kunnen staan net zoals kleuters 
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
        <div class="logo">BARMFLIX</div>
        <div class="links">
            <a href="./index.php">Browse</a>
            <a href="./php/admin.php">Admin Panel</a>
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
