<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header("Location: login.html");
    exit();
}

$servername = "localhost";
$username = "root";
$password = "mysql";
$dbname = "ali_ozan_ocak";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$user_id = $_SESSION['user_id'];
$message = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['title'])) {
    $title = $conn->real_escape_string($_POST['title']);
    $description = $conn->real_escape_string($_POST['description'] ?? '');
    $today = date('Y-m-d');
    
    
    $result = $conn->query("SELECT MAX(playlist_id) as max_id FROM PLAYLISTS");
    $row = $result->fetch_assoc();
    $next_playlist_id = ($row['max_id'] ?? 0) + 1;
    
    
    $categories = ['music', 'concert', 'party', 'dance', 'festival', 'band'];
    $category = $categories[array_rand($categories)];
    $image = "https://source.unsplash.com/350x350/?" . $category . "&sig=" . $next_playlist_id;

    $sql = "INSERT INTO PLAYLISTS (user_id, title, description, date_created, image) 
            VALUES ($user_id, '$title', '$description', '$today', '$image')";

    if ($conn->query($sql)) {
        $playlist_id = $conn->insert_id;
        header("Location: playlistpage.php?id=$playlist_id");
        exit();
    } else {
        $message = "Error creating playlist: " . $conn->error;
    }
}


$playlists = $conn->query("SELECT * FROM PLAYLISTS WHERE user_id = $user_id ORDER BY date_created DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Create Playlist</title>
    <style>
        :root {
            --primary-color: #1DB954;
            --background-dark: #121212;
            --background-light: #282828;
            --text-primary: #FFFFFF;
            --text-secondary: #B3B3B3;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 0;
            min-height: 100vh;
            background-color: var(--background-dark);
            color: var(--text-primary);
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 2rem;
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 2rem;
        }

        .sidebar {
            background-color: var(--background-light);
            border-radius: 10px;
            padding: 1.5rem;
            height: calc(100vh - 4rem);
            position: sticky;
            top: 2rem;
        }

        .main-content {
            display: grid;
            gap: 2rem;
        }

        .section {
            background-color: var(--background-light);
            padding: 1.5rem;
            border-radius: 10px;
        }

        .section-title {
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            color: var(--text-primary);
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        .form-label {
            display: block;
            margin-bottom: 0.5rem;
            color: var(--text-primary);
        }

        .form-input {
            width: 100%;
            padding: 0.8rem;
            border: none;
            border-radius: 5px;
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            font-size: 1rem;
        }

        .form-input:focus {
            outline: none;
            background: rgba(255, 255, 255, 0.15);
        }

        .button {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 20px;
            background-color: var(--primary-color);
            color: var(--text-primary);
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .button:hover {
            transform: scale(1.05);
            background-color: #1ed760;
        }

        .playlist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
            gap: 1.5rem;
        }

        .playlist-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            padding: 1rem;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .playlist-card:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-5px);
        }

        .playlist-image {
            width: 100%;
            aspect-ratio: 1;
            object-fit: cover;
            border-radius: 4px;
            margin-bottom: 1rem;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .playlist-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .playlist-info {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .nav-links {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .nav-link {
            padding: 1rem;
            color: var(--text-secondary);
            text-decoration: none;
            display: flex;
            align-items: center;
            border-radius: 5px;
            transition: all 0.3s ease;
        }

        .nav-link:hover {
            color: var(--text-primary);
            background: rgba(255, 255, 255, 0.1);
        }

        .nav-link.active {
            color: var(--text-primary);
            background: var(--primary-color);
        }

        .error-message {
            color: #ef4444;
            background: rgba(239, 68, 68, 0.1);
            padding: 1rem;
            border-radius: 5px;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <aside class="sidebar">
            <nav>
                <ul class="nav-links">
                    <li><a href="homepage.php" class="nav-link">Home</a></li>
                    <li><a href="playlistpage.php" class="nav-link active">My Playlists</a></li>
                    <li><a href="generalSQL.php" class="nav-link">Explore</a></li>
                </ul>
            </nav>
        </aside>

        <main class="main-content">
            <section class="section">
                <h2 class="section-title">Create New Playlist</h2>
                <?php if ($message): ?>
                    <div class="error-message"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>
                <form method="post" action="">
                    <div class="form-group">
                        <label class="form-label" for="title">Playlist Title</label>
                        <input type="text" id="title" name="title" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label" for="description">Description (optional)</label>
                        <textarea id="description" name="description" class="form-input" rows="3"></textarea>
                    </div>
                    <button type="submit" class="button">Create Playlist</button>
                </form>
            </section>

            <section class="section">
                <h2 class="section-title">Your Playlists</h2>
                <div class="playlist-grid">
                    <?php while($playlist = $playlists->fetch_assoc()): ?>
                        <div class="playlist-card" onclick="window.location.href='playlistpage.php?id=<?php echo $playlist['playlist_id']; ?>'">
                            <img src="<?php echo htmlspecialchars($playlist['image']); ?>" alt="<?php echo htmlspecialchars($playlist['title']); ?>" class="playlist-image">
                            <div class="playlist-title"><?php echo htmlspecialchars($playlist['title']); ?></div>
                            <div class="playlist-info"><?php echo date('M d, Y', strtotime($playlist['date_created'])); ?></div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </section>
        </main>
    </div>

    <?php include 'player_bar.php'; ?>
</body>
</html> 