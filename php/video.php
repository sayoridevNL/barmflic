<?php
// heeft de database connectie file nodig om zichzelf te connecten aan de database
require_once './db_connect.php';

// Hier haalt de code de id op uit de url zodat het weet welke film hij moet afspelen 
$id = $_GET['id'] ?? 0;

// hier haalt de code de naam en de video url op uit de database waar het opgeslagen is 
try {
    $stmt = $pdo->prepare("SELECT movie, video, description FROM video WHERE id = ?");
    $stmt->execute([$id]);
    $video = $stmt->fetch();
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}
// als video link er niet meer is door een domme fout is dan laat de code dat lief aan mij weten zodat ik weet dat ik mijn laptop in 2en moet slaan
if (!$video) {
    echo "Video not found! <a href='../index.php'>Go back</a>";
    exit;
}
?>
<!DOCTYPE html>
<!-- ik denk dat je slim genoeg bent voor de html-->
<html lang="en">
<head>
    <meta charset="UTF-8">
    <!-- hier wordt de filmnaam opgehaald uit de database om hem in de titel te laten zien-->
    <title><?= htmlspecialchars($video['movie']) ?> | Barmflix</title>
    <link rel="stylesheet" href="../styling/style.css">
</head>
<body>
    <nav>
        <a href="../index.php"> &larr; Back to List</a>
    </nav>

    <div class="container player-section">
        <!-- de h1 is om de titel van de film te laten zien-->
        <h1><?= htmlspecialchars($video['movie']) ?></h1>
        <?php if ($video['description']): ?>
            <p class="description"><?= htmlspecialchars($video['description']) ?></p>
        <?php endif; ?>
        <div class="video-wrapper">
            <!-- hier checked de code of the link wel geldig is om af te spelen-->
            <?php if (strpos($video['video'], '.mp4') !== false): ?>
                <video controls autoplay>
                    <?php 
                        $videoPath = (strpos($video['video'], 'http') === 0) ? $video['video'] : '../video/' . $video['video'];
                    ?>
                    <source src="<?= htmlspecialchars($videoPath) ?>" type="video/mp4">
                    Your browser does not support the video tag.
                </video>
            <?php else: ?>
                <!-- hier wordt dan de video geupload vanuit de database en kan de gebruiker lekker lui op de bank zitten (dikzak)-->
                <iframe src="<?= htmlspecialchars($video['video']) ?>" frameborder="0" allowfullscreen></iframe>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
