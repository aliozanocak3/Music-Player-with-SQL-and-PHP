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

$song_id = $_GET['id'] ?? 0;
$song_query = "
    SELECT s.*, al.title as album_title, al.image as album_image, al.album_id,
           ar.name as artist_name, ar.artist_id,
           COUNT(ph.play_id) as play_count
    FROM SONGS s
    JOIN ALBUMS al ON s.album_id = al.album_id
    JOIN ARTISTS ar ON al.artist_id = ar.artist_id
    LEFT JOIN PLAY_HISTORY ph ON ph.song_id = s.song_id
    WHERE s.song_id = $song_id
    GROUP BY s.song_id";

$song = $conn->query($song_query)->fetch_assoc();

if ($song) {
    $user_id = $_SESSION['user_id'];
    $current_time = date('Y-m-d H:i:s');
    $conn->query("INSERT INTO PLAY_HISTORY (user_id, song_id, playtime) VALUES ($user_id, $song_id, '$current_time')");
    $_GET['play_song'] = $song_id;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($song['title']); ?> - Song Details</title>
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
            padding-bottom: 90px; 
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
            height: calc(100vh - 4rem - 90px); 
            position: sticky;
            top: 2rem;
        }

        .main-content {
            display: grid;
            gap: 2rem;
        }

        .song-header {
            background: linear-gradient(to right, var(--primary-color), #1ed760);
            padding: 2rem;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .song-image {
            width: 300px;
            height: 300px;
            border-radius: 10px;
            object-fit: cover;
            box-shadow: 0 4px 60px rgba(0, 0, 0, 0.5);
        }

        .song-info {
            flex-grow: 1;
        }

        .song-title {
            font-size: 3rem;
            font-weight: 700;
            margin: 0;
            margin-bottom: 1rem;
        }

        .song-metadata {
            display: grid;
            gap: 1rem;
            color: var(--text-secondary);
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

        .artist-link {
            color: var(--primary-color);
            text-decoration: none;
            transition: color 0.3s ease;
        }

        .artist-link:hover {
            color: #1ed760;
            text-decoration: underline;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 2rem;
        }

        .stat-item {
            background: rgba(255, 255, 255, 0.05);
            padding: 1rem;
            border-radius: 8px;
            text-align: center;
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .stat-label {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <aside class="sidebar">
            <nav>
                <ul class="nav-links">
                    <li><a href="homepage.php" class="nav-link">Home</a></li>
                    <li><a href="playlistpage.php" class="nav-link">My Playlists</a></li>
                    <li><a href="generalSQL.php" class="nav-link">Explore</a></li>
                </ul>
            </nav>
        </aside>

        <main class="main-content">
            <?php if ($song): ?>
            <div class="song-header">
                <img src="<?php echo htmlspecialchars($song['image']); ?>" alt="<?php echo htmlspecialchars($song['title']); ?>" class="song-image">
                <div class="song-info">
                    <h1 class="song-title"><?php echo htmlspecialchars($song['title']); ?></h1>
                    <div class="song-metadata">
                        <div>By <a href="artistpage.php?id=<?php echo $song['artist_id']; ?>" class="artist-link"><?php echo htmlspecialchars($song['artist_name']); ?></a></div>
                        <div>From the album: <a href="albumpage.php?id=<?php echo $song['album_id']; ?>" class="artist-link"><?php echo htmlspecialchars($song['album_title']); ?></a></div>
                        <div>Genre: <?php echo htmlspecialchars($song['genre']); ?></div>
                        <div>Duration: <?php echo htmlspecialchars($song['duration']); ?></div>
                    </div>

                    <div class="stats">
                        <div class="stat-item">
                            <div class="stat-value"><?php echo number_format($song['play_count']); ?></div>
                            <div class="stat-label">Total Plays</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value"><?php echo htmlspecialchars($song['song_rank']); ?></div>
                            <div class="stat-label">Rank</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value"><?php echo date('Y', strtotime($song['release_date'])); ?></div>
                            <div class="stat-label">Release Year</div>
                        </div>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <div class="section">
                <h2 class="section-title">Song not found</h2>
                <p>The requested song could not be found.</p>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <?php include 'player_bar.php'; ?>

</body>
</html> 