<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

require_once './db_connect.php';

$id = $_GET['id'] ?? 0;
$current_user_id = $_SESSION['user_id'];

// 1. Haal PFP van de ingelogde gebruiker op voor de header
$userPfp = null;
$stmtPfp = $pdo->prepare("SELECT profilePicture FROM `name` WHERE id = ?");
$stmtPfp->execute([$current_user_id]);
$currentUser = $stmtPfp->fetch();
if ($currentUser) {
    $userPfp = $currentUser['profilePicture'];
}

// 2. Verwerk nieuwe comment (bestaande logica)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_comment'])) {
    $text = trim($_POST['comment_text']);
    if (!empty($text)) {
        $insertStmt = $pdo->prepare("INSERT INTO comments (video_id, user_id, comment_text) VALUES (?, ?, ?)");
        $insertStmt->execute([$id, $current_user_id, $text]);
        header("Location: video.php?id=" . $id);
        exit;
    }
}

// 3. Haal video info op
try {
    $stmt = $pdo->prepare("SELECT movie, video, description FROM video WHERE id = ?");
    $stmt->execute([$id]);
    $video = $stmt->fetch();
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

if (!$video) {
    echo "Video not found! <a href='../index.php'>Go back</a>";
    exit;
}

// 4. Haal comments op (bestaande logica)
$commentStmt = $pdo->prepare("
    SELECT c.comment_text, c.created_at, u.username, u.profilePicture 
    FROM comments c 
    JOIN `name` u ON c.user_id = u.id 
    WHERE c.video_id = ? 
    ORDER BY c.created_at DESC
");
$commentStmt->execute([$id]);
$comments = $commentStmt->fetchAll();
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
    <a href="../index.php" class="logo">BARMFLIX</a>
    <div class="links">
        <a href="../index.php">Browse</a>
        
        <?php if (isset($_SESSION['user_id'])): ?>
            <a href="profile.php" class="profile-link" style="display: flex; align-items: center; gap: 8px;">
                <?php 
                    // Pad is anders dan in index.php omdat we al in de php/ map zitten
                    $imagePath = !empty($userPfp) && file_exists("../profile_pictures/" . $userPfp) 
                                 ? "../profile_pictures/" . $userPfp 
                                 : "../profile_pictures/default.png";
                ?>
                <img src="<?= $imagePath ?>" alt="PFP" style="width: 30px; height: 30px; border-radius: 50%; object-fit: cover; border: 2px solid #39ff14;">
                Mijn Profiel
            </a>

            <?php if ($_SESSION['isAdmin'] == 1): ?>
                <a href="admin.php">Admin Panel</a>
            <?php endif; ?>
            
            <a href="logout.php">Uitloggen</a>
        <?php else: ?>
            <a href="login.php">Inloggen</a>
        <?php endif; ?>
    </div>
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
        <hr style="border: 1px solid #333; margin: 40px 0;">

<div class="comments-section">
    <h2>Comments (<?= count($comments) ?>)</h2>

    <form method="POST" style="margin-bottom: 30px;">
        <textarea name="comment_text" placeholder="Wat vind je van deze film?" required style="width: 100%; background: #1a1a1a; color: white; border: 1px solid #39ff14; padding: 10px; border-radius: 5px; min-height: 80px;"></textarea>
        <button type="submit" name="submit_comment" style="margin-top: 10px; padding: 10px 20px;">POST COMMENT</button>
    </form>

    <div class="comments-list">
        <?php foreach ($comments as $c): ?>
            <div class="comment" style="display: flex; gap: 15px; margin-bottom: 20px; background: #111; padding: 15px; border-radius: 8px;">
                <?php $c_pfp = !empty($c['profilePicture']) ? "../profile_pictures/".$c['profilePicture'] : "../profile_pictures/default.png"; ?>
                <img src="<?= $c_pfp ?>" style="width: 50px; height: 50px; border-radius: 50%; object-fit: cover;">
                
                <div>
                    <strong style="color: #39ff14;"><?= htmlspecialchars($c['username']) ?></strong> 
                    <small style="color: #666; margin-left: 10px;"><?= date('d-m-Y H:i', strtotime($c['created_at'])) ?></small>
                    <p style="margin-top: 8px; line-height: 1.5;"><?= nl2br(htmlspecialchars($c['comment_text'])) ?></p>
                </div>
            </div>
        <?php endforeach; ?>
        
        <?php if (empty($comments)): ?>
            <p style="color: #555;">Nog geen reacties. Wees de eerste!</p>
        <?php endif; ?>
    </div>
</div>
    </div>
</body>
</html>
