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
            <form>
                <label>Movie Title:</label>
                <input type="text" placeholder="Title">
                
                <label>Video URL (.mp4 only):</label>
                <input type="text" placeholder="http://example.com/movie.mp4">
                
                <label>Brief Description:</label>
                <textarea rows="4" placeholder="Enter text here..."></textarea>
                
                <button type="button" onclick="alert('Action completed successfully (simulated)')">SAVE TO DATABASE</button>
            </form>
        </div>
    </div>
</body>
</html>
