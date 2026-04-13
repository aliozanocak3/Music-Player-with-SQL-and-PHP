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

$album_id = $_GET['id'] ?? 0;


$album_query = "
    SELECT al.*, ar.name as artist_name, ar.artist_id,
           COUNT(DISTINCT s.song_id) as total_songs,
           SUM(ph.play_id IS NOT NULL) as total_plays
    FROM ALBUMS al
    JOIN ARTISTS ar ON al.artist_id = ar.artist_id
    LEFT JOIN SONGS s ON al.album_id = s.album_id
    LEFT JOIN PLAY_HISTORY ph ON s.song_id = ph.song_id
    WHERE al.album_id = $album_id
    GROUP BY al.album_id";

$album = $conn->query($album_query)->fetch_assoc();


$songs_query = "
    SELECT s.*, 
           COUNT(ph.play_id) as play_count
    FROM SONGS s
    LEFT JOIN PLAY_HISTORY ph ON s.song_id = ph.song_id
    WHERE s.album_id = $album_id
    GROUP BY s.song_id
    ORDER BY s.song_rank ASC";

$songs = $conn->query($songs_query);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($album['title']); ?> - Album Details</title>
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

        .album-header {
            background: linear-gradient(to right, var(--primary-color), #1ed760);
            padding: 2rem;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .album-image {
            width: 300px;
            height: 300px;
            border-radius: 10px;
            object-fit: cover;
            box-shadow: 0 4px 60px rgba(0, 0, 0, 0.5);
        }

        .album-info {
            flex-grow: 1;
        }

        .album-title {
            font-size: 3rem;
            font-weight: 700;
            margin: 0;
            margin-bottom: 1rem;
        }

        .album-metadata {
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

        .song-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .song-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-radius: 8px;
            transition: background-color 0.3s ease;
            cursor: pointer;
        }

        .song-item:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }

        .song-number {
            width: 2rem;
            text-align: right;
            margin-right: 1rem;
            color: var(--text-secondary);
        }

        .song-image {
            width: 40px;
            height: 40px;
            border-radius: 4px;
            margin-right: 1rem;
        }

        .song-details {
            flex-grow: 1;
        }

        .song-title {
            font-weight: 500;
            margin-bottom: 0.3rem;
        }

        .song-duration {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .song-plays {
            color: var(--text-secondary);
            font-size: 0.9rem;
            margin-left: 1rem;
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
            <?php if ($album): ?>
            <div class="album-header">
                <img src="<?php echo htmlspecialchars($album['image']); ?>" alt="<?php echo htmlspecialchars($album['title']); ?>" class="album-image">
                <div class="album-info">
                    <h1 class="album-title"><?php echo htmlspecialchars($album['title']); ?></h1>
                    <div class="album-metadata">
                        <div>By <a href="artistpage.php?id=<?php echo $album['artist_id']; ?>" class="artist-link"><?php echo htmlspecialchars($album['artist_name']); ?></a></div>
                        <div>Genre: <?php echo htmlspecialchars($album['genre']); ?></div>
                        <div>Release Date: <?php echo date('F j, Y', strtotime($album['release_date'])); ?></div>
                    </div>

                    <div class="stats">
                        <div class="stat-item">
                            <div class="stat-value"><?php echo number_format($album['total_songs']); ?></div>
                            <div class="stat-label">Songs</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value"><?php echo number_format($album['total_plays']); ?></div>
                            <div class="stat-label">Total Plays</div>
                        </div>
                        <div class="stat-item">
                            <div class="stat-value"><?php echo date('Y', strtotime($album['release_date'])); ?></div>
                            <div class="stat-label">Release Year</div>
                        </div>
                    </div>
                </div>
            </div>

            <section class="section">
                <h2 class="section-title">Songs</h2>
                <ul class="song-list">
                    <?php 
                    $song_number = 1;
                    while ($song = $songs->fetch_assoc()): 
                    ?>
                        <li class="song-item" onclick="window.location.href='songpage.php?id=<?php echo $song['song_id']; ?>'">
                            <div class="song-number"><?php echo $song_number++; ?></div>
                            <img src="<?php echo htmlspecialchars($song['image']); ?>" alt="<?php echo htmlspecialchars($song['title']); ?>" class="song-image">
                            <div class="song-details">
                                <div class="song-title"><?php echo htmlspecialchars($song['title']); ?></div>
                                <div class="song-duration"><?php echo htmlspecialchars($song['duration']); ?></div>
                            </div>
                            <div class="song-plays"><?php echo number_format($song['play_count']); ?> plays</div>
                        </li>
                    <?php endwhile; ?>
                </ul>
            </section>
            <?php else: ?>
            <div class="section">
                <h2 class="section-title">Album not found</h2>
                <p>The requested album could not be found.</p>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <?php include 'player_bar.php'; ?>
</body>
</html> 