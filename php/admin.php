<?php
require_once './db_connect.php';

try {
    $stmt = $pdo->query("SELECT id, movie, thumbnail FROM video");
    $movies = $stmt->fetchAll();
}
catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $description = $_POST['description'] ?? '';

    if (!empty($title) && !empty($_FILES['video']['name']) && !empty($_FILES['thumbnail']['name'])) {
        $videoFile = $_FILES['video'];
        $thumbnailFile = $_FILES['thumbnail'];

        $videoName = basename($videoFile['name']);
        $thumbnailName = basename($thumbnailFile['name']);

        $videoTarget = "../video/" . $videoName;
        $thumbnailTarget = "../thumbnails/" . $thumbnailName;

        if (move_uploaded_file($videoFile['tmp_name'], $videoTarget) && move_uploaded_file($thumbnailFile['tmp_name'], $thumbnailTarget)) {
            $sql = "INSERT INTO video (movie, video, thumbnail, description) VALUES (?, ?, ?, ?)";
            $stmt = $pdo->prepare($sql);

            if ($stmt->execute([$title, $videoName, $thumbnailName, $description])) {
                echo "Movie added successfully!";
            }
            else {
                echo "Error adding movie to database.";
            }
        }
        else {
            echo "Error uploading files.";
        }
    }
    else {
        echo "All fields and files are required.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Barmflix Control Panel</title>
    <link rel="stylesheet" href="../styling/style.css">
</head>
<body>
    <nav>
        <a href="../index.php">HOME</a>
    </nav>

    <div class="container">
        <h1>Administrative Area</h1>
        <p>Use the form below to add a new movie to the system.</p>
        
        <div class="admin-panel">
            <h2>Add Movie</h2>
            <form method="POST" enctype="multipart/form-data">
                <label for="title">Movie Title:</label>
                <input type="text" id="title" name="title" required>

                <label for="video">Video File:</label>
                <input type="file" id="video" name="video" accept="video/mp4" required>

                <label for="thumbnail">Thumbnail Image:</label>
                <input type="file" id="thumbnail" name="thumbnail" accept="image/*" required>

                <label for="description">Description:</label>
                <textarea id="description" name="description" rows="4" placeholder="Enter movie description..."></textarea>
                
                <button type="submit">ADD MOVIE</button>
            </form>
        </div>
    </div>
</body>
</html>