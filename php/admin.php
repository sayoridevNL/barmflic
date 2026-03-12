<?php
session_start();

// 1. Authentication
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// 2. Admin Check
if ($_SESSION['isAdmin'] != 1) {
    header("Location: ../index.php");
    exit;
}

require_once './db_connect.php';

// Handle Messages from Session (for redirect survival)
$message = "";
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}

// ACTION: DELETE (The final step)
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    try {
        $stmt = $pdo->prepare("SELECT video, thumbnail FROM video WHERE id = ?");
        $stmt->execute([$id]);
        $movie = $stmt->fetch();

        if ($movie) {
            @unlink("../video/" . $movie['video']);
            @unlink("../thumbnails/" . $movie['thumbnail']);

            $stmt = $pdo->prepare("DELETE FROM video WHERE id = ?");
            if ($stmt->execute([$id])) {
                $_SESSION['message'] = "Movie deleted successfully!";
                header("Location: admin.php");
                exit;
            }
        }
    }
    catch (Exception $e) {
        $message = "Error deleting movie: " . $e->getMessage();
    }
}

// ACTION: UPDATE (The Edit Save)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $id = (int)$_POST['id'];
    $title = $_POST['title'];
    $description = $_POST['description'] ?? '';

    try {
        if (!empty($_FILES['thumbnail']['name'])) {
            $thumbnailFile = $_FILES['thumbnail'];
            $thumbnailName = time() . '_' . basename($thumbnailFile['name']);
            $thumbnailTarget = "../thumbnails/" . $thumbnailName;

            if (move_uploaded_file($thumbnailFile['tmp_name'], $thumbnailTarget)) {
                $stmt = $pdo->prepare("SELECT thumbnail FROM video WHERE id = ?");
                $stmt->execute([$id]);
                $oldThumb = $stmt->fetch();
                if ($oldThumb) {
                    @unlink("../thumbnails/" . $oldThumb['thumbnail']);
                }

                $sql = "UPDATE video SET movie = ?, description = ?, thumbnail = ? WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([$title, $description, $thumbnailName, $id]);
            } else {
                throw new Exception("Error uploading thumbnail.");
            }
        } else {
            $sql = "UPDATE video SET movie = ?, description = ? WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$title, $description, $id]);
        }
        
        $_SESSION['message'] = "Movie updated successfully!";
        header("Location: admin.php");
        exit;
    }
    catch (Exception $e) {
        $message = "Error updating movie: " . $e->getMessage();
    }
}

// ACTION: ADD NEW MOVIE
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['action'])) {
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
                $_SESSION['message'] = "Movie added successfully!";
                header("Location: admin.php");
                exit;
            }
        } else {
            $message = "Error uploading files.";
        }
    } else {
        $message = "All fields and files are required for new movies.";
    }
}

// Fetch all movies for the list
try {
    $stmt = $pdo->query("SELECT id, movie, thumbnail, description FROM video ORDER BY id DESC");
    $movies = $stmt->fetchAll();
}
catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

// Handle Modal Visibility
$editMovie = null;
$deleteMovie = null;

if (isset($_GET['action'])) {
    $targetId = (int)$_GET['id'];
    foreach ($movies as $m) {
        if ((int)$m['id'] === $targetId) {
            if ($_GET['action'] === 'edit') $editMovie = $m;
            if ($_GET['action'] === 'confirm_delete') $deleteMovie = $m;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Barmflix | Admin Control Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../styling/style.css?v=<?php echo time(); ?>">
</head>
<body>
    <nav>
        <a href="../index.php" class="logo">BARMFLIX</a>
        <a href="../index.php">HOME</a>
    </nav>

    <div class="container">
        <h1>Administrative Area</h1>
        
        <?php if ($message): ?>
            <div class="admin-panel" style="border-left: 4px solid #39ff14; padding: 15px; background: #1a1a1a; margin-bottom: 30px;">
                <p style="color: #39ff14; margin: 0; font-weight: bold;"><?php echo htmlspecialchars($message); ?></p>
            </div>
        <?php endif; ?>

        <div class="admin-panel">
            <h2>Add New Movie</h2>
            <form method="POST" enctype="multipart/form-data">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                    <div>
                        <label for="title">Movie Title</label>
                        <input type="text" id="title" name="title" placeholder="e.g. Inception" required>
                        <label for="video">Video File (MP4)</label>
                        <input type="file" id="video" name="video" accept="video/mp4" required>
                    </div>
                    <div>
                        <label for="thumbnail">Thumbnail Image</label>
                        <input type="file" id="thumbnail" name="thumbnail" accept="image/*" required>
                        <label for="description">Short Description</label>
                        <textarea id="description" name="description" rows="3" placeholder="Enter a brief summary..."></textarea>
                    </div>
                </div>
                <div style="text-align: right; margin-top: 10px;">
                    <button type="submit">ADD TO COLLECTION</button>
                </div>
            </form>
        </div>

        <div style="margin-top: 50px;">
            <h2>Manage Movies</h2>
            <table class="admin-movie-table">
                <thead>
                    <tr>
                        <th class="col-thumb">Preview</th>
                        <th class="col-title">Movie Title</th>
                        <th class="col-actions">Operations</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($movies)): ?>
                        <tr>
                            <td colspan="3" style="text-align: center; padding: 60px; color: #555;">Your movie collection is currently empty.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($movies as $movie): ?>
                            <tr>
                                <td class="col-thumb">
                                    <img src="../thumbnails/<?php echo htmlspecialchars($movie['thumbnail']); ?>" alt="Thumb" class="thumb-preview">
                                </td>
                                <td class="col-title">
                                    <div style="font-weight: 600; color: #fff; font-size: 16px;"><?php echo htmlspecialchars($movie['movie']); ?></div>
                                    <div style="font-size: 12px; color: #666; margin-top: 6px; line-height: 1.4; max-width: 500px;">
                                        <?php echo htmlspecialchars(substr($movie['description'] ?? '', 0, 150)) . (strlen($movie['description'] ?? '') > 150 ? '...' : ''); ?>
                                    </div>
                                </td>
                                <td class="col-actions">
                                    <a href="?action=edit&id=<?php echo $movie['id']; ?>" class="button action-btn edit-btn">EDIT</a>
                                    <a href="?action=confirm_delete&id=<?php echo $movie['id']; ?>" class="button action-btn delete-btn">DELETE</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($editMovie): ?>
    <div class="edit-overlay">
        <div class="edit-modal">
            <h2>Edit Movie Details</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?php echo $editMovie['id']; ?>">
                
                <label for="edit-title">Movie Title</label>
                <input type="text" id="edit-title" name="title" value="<?php echo htmlspecialchars($editMovie['movie']); ?>" required>

                <label for="edit-thumbnail">Update Thumbnail (Optional)</label>
                <input type="file" id="edit-thumbnail" name="thumbnail" accept="image/*">

                <label for="edit-description">Description</label>
                <textarea id="edit-description" name="description" rows="5"><?php echo htmlspecialchars($editMovie['description']); ?></textarea>
                
                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" style="flex: 2;">SAVE CHANGES</button>
                    <a href="admin.php" class="button cancel-btn" style="flex: 1; text-align: center; text-decoration: none; line-height: 40px;">CANCEL</a>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <?php if ($deleteMovie): ?>
    <div class="edit-overlay">
        <div class="edit-modal" style="text-align: center; max-width: 450px;">
            <h2 style="color: #ff4444;">Confirm Deletion</h2>
            <p>Are you sure you want to permanently delete:</p>
            <p style="font-size: 18px; font-weight: bold; color: #fff;">"<?php echo htmlspecialchars($deleteMovie['movie']); ?>"</p>
            <p style="font-size: 13px; color: #888; margin-bottom: 25px;">The video and thumbnail files will be deleted forever.</p>
            
            <div style="display: flex; gap: 15px;">
                <a href="?action=delete&id=<?php echo $deleteMovie['id']; ?>" class="button" style="flex: 1; background: #ff4444; color: white; text-align: center; text-decoration: none; line-height: 40px;">YES, DELETE</a>
                <a href="admin.php" class="button cancel-btn" style="flex: 1; text-align: center; text-decoration: none; line-height: 40px;">CANCEL</a>
            </div>
        </div>
    </div>
    <?php endif; ?>

</body>
</html>