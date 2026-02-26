# Barmflix - Technical Documentation

This document provides a detailed walkthrough of the Barmflix codebase, explaining the logic and technical decisions behind each component.

---

## 🏗️ 1. Database Connection (`db_connect.php`)

This file is the heart of the application's data layer. It uses **PDO (PHP Data Objects)**, which is the modern standard for database interactions in PHP.

### Why PDO?
Unlike the older `mysqli` extension, PDO provides a consistent interface for different database systems and, most importantly, makes it extremely easy to use **prepared statements** to prevent SQL injection.

### Key Logic:
- **DSN (Data Source Name)**: `mysql:host=$host;dbname=$db;charset=$charset`. This string tells PDO exactly which driver to use and where the database is located.
- **Options Array**:
    - `PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`: This forces PDO to throw an "Exception" if something goes wrong, allowing us to catch it in a `try-catch` block.
    - `PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`: This ensures that every time we fetch data, it comes back as an "Associative Array" (where we can use the column names like `$row['name']`).
- **Try-Catch Block**: We wrap the connection in a `try` block. If the connection fails (e.g., wrong password), the code inside `catch` runs, allowing us to display a clean error message instead of a messy system crash.

---

## 🏠 2. Homepage Logic (`index.php`)

The homepage serves as the "Browse" section, dynamically listing every movie in our database.

### The PHP Logic:
1. **Query**: `$pdo->query("SELECT id, name FROM video")`. This sends a direct SQL command to the database.
2. **FetchAll**: `$stmt->fetchAll()`. This takes every single row found and stores it in one large PHP array called `$movies`.

### The Rendering (HTML/PHP):
- **Foreach Loop**: `<?php foreach ($movies as $movie): ?>`. This is the most efficient way to loop through our movie list. For every "item" in the `$movies` array, it repeats the code block below it once.
- **Short Tag Output**: `<?= $movie['id'] ?>` is a shorthand for `<?php echo $movie['id']; ?>`. It makes the template much cleaner and easier to read.
- **Security**: Notice `htmlspecialchars($movie['name'])`. This is a critical security step that prevents "XSS" (Cross-Site Scripting) by ensuring that any special characters in the movie title aren't executed as code by the browser.

---

## 🎬 3. Video Playback (`video.php`)

This page handles the "Watching" experience, focusing on one specific video at a time.

### Security via Prepared Statements:
Instead of a normal query, we use:
```php
$stmt = $pdo->prepare("SELECT name, video FROM video WHERE id = ?");
$stmt->execute([$id]);
```
- **The Question Mark (`?`)**: This is a placeholder. It tells the database "I'm going to give you a value later."
- **Execute**: When we pass the `$id` in the `execute` array, PDO carefully cleans the value before putting it into the SQL. This is the **primary defense against SQL Injection**.

### Smart Playback:
The code checks the file extension:
- If the URL contains `.mp4`, it renders a `<video>` tag for native browser playback.
- If not, it assumes it's an Iframe source (like YouTube) and renders an `<iframe>` tag.

---

## 🎨 4. Design System (`style.css`)

The site uses a "Modern Dark Theme" design.

### Key Features:
- **CSS Variables (`:root`)**: We define colors in one place (like `--accent: #e50914`). This allows us to change the entire site's color scheme by editing just one line.
- **CSS Grid**: `.movie-grid` uses `display: grid`. The `repeat(auto-fill, minmax(200px, 1fr))` line is magic—it automatically adjusts how many movies appear in a row based on your screen size (Responsive Design).
- **Aspect Ratio**: We use `aspect-ratio: 16 / 9` on movie cards to ensure they always look like cinematic thumbnails, regardless of the content inside.
- **Transitions**: `transition: 0.3s` combined with `transform: scale(1.05)` creates a smooth, professional "zoom" effect when you hover over a movie.

---

## 🛠️ Summary of Execution Flow
1. User visits `index.php`.
2. PHP connects to the DB via `db_connect.php`.
3. PHP fetches all movie names/IDs.
4. PHP loops through the list and generates "Movie Cards".
5. User clicks a card, taking them to `video.php?id=X`.
6. PHP uses a **Prepared Statement** to fetch that specific video.
7. The browser renders the player and starts the show.
