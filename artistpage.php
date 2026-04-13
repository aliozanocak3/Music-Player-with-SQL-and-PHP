<?php
// Ali Ozan Ocak - artistpage.php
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

$artist_id = $_GET['id'] ?? 0;


$artist = $conn->query("SELECT * FROM ARTISTS WHERE artist_id = $artist_id")->fetch_assoc();


$albums = $conn->query("
    SELECT album_id, title, release_date 
    FROM ALBUMS 
    WHERE artist_id = $artist_id 
    ORDER BY release_date DESC 
    LIMIT 5
");


$topSongs = $conn->query("
    SELECT S.song_id, S.title, COUNT(PH.play_id) AS play_count
    FROM SONGS S
    JOIN ALBUMS A ON S.album_id = A.album_id
    JOIN PLAY_HISTORY PH ON PH.song_id = S.song_id
    WHERE A.artist_id = $artist_id
    GROUP BY S.song_id
    ORDER BY play_count DESC
    LIMIT 5
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($artist['name']); ?> - Artist Page</title>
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

        .artist-header {
            background: linear-gradient(to right, var(--primary-color), #1ed760);
            padding: 2rem;
            border-radius: 10px;
            display: flex;
            align-items: center;
            gap: 2rem;
        }

        .artist-image {
            width: 200px;
            height: 200px;
            border-radius: 50%;
            object-fit: cover;
            box-shadow: 0 4px 60px rgba(0, 0, 0, 0.5);
        }

        .artist-info {
            flex-grow: 1;
        }

        .artist-name {
            font-size: 3rem;
            font-weight: 700;
            margin: 0;
            margin-bottom: 1rem;
        }

        .artist-stats {
            display: flex;
            gap: 2rem;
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

        .album-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1.5rem;
        }

        .album-card {
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            padding: 1rem;
            transition: all 0.3s ease;
        }

        .album-card:hover {
            background: rgba(255, 255, 255, 0.1);
            transform: translateY(-5px);
        }

        .album-title {
            font-weight: 600;
            margin-bottom: 0.5rem;
        }

        .album-date {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .song-list {
            list-style: none;
            padding: 0;
            display: grid;
            gap: 0.5rem;
        }

        .song-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            transition: background 0.3s ease;
        }

        .song-item:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .song-info {
            flex-grow: 1;
        }

        .song-title {
            font-weight: 600;
            margin-bottom: 0.3rem;
        }

        .song-plays {
            color: var(--text-secondary);
            font-size: 0.9rem;
            margin-left: auto;
            padding-left: 1rem;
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

        .bio {
            color: var(--text-secondary);
            line-height: 1.6;
            margin-top: 1rem;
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
                    <li><a href="artistpage.php" class="nav-link active">Artists</a></li>
                    <li><a href="generalSQL.php" class="nav-link">Explore</a></li>
                </ul>
            </nav>
        </aside>

        <main class="main-content">
            <div class="artist-header">
                <img src="<?php echo htmlspecialchars($artist['image']); ?>" alt="<?php echo htmlspecialchars($artist['name']); ?>" class="artist-image">
                <div class="artist-info">
                    <h1 class="artist-name"><?php echo htmlspecialchars($artist['name']); ?></h1>
                    <div class="artist-stats">
                        <div><strong>Genre:</strong> <?php echo htmlspecialchars($artist['genre']); ?></div>
                        <div><strong>Listeners:</strong> <?php echo number_format($artist['listeners']); ?></div>
                    </div>
                    <p class="bio"><?php echo htmlspecialchars($artist['bio']); ?></p>
                </div>
            </div>

            <section class="section">
                <h2 class="section-title">Recent Albums</h2>
                <div class="album-grid">
                    <?php while ($row = $albums->fetch_assoc()): ?>
                        <div class="album-card" onclick="window.location.href='albumpage.php?id=<?php echo $row['album_id']; ?>'" style="cursor: pointer;">
                            <div class="album-title"><?php echo htmlspecialchars($row['title']); ?></div>
                            <div class="album-date"><?php echo date('M d, Y', strtotime($row['release_date'])); ?></div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </section>

            <section class="section">
                <h2 class="section-title">Top 5 Most Played Songs</h2>
                <ul class="song-list">
                    <?php while ($row = $topSongs->fetch_assoc()): ?>
                        <li class="song-item" onclick="window.location.href='songpage.php?id=<?php echo $row['song_id']; ?>'" style="cursor: pointer;">
                            <div class="song-info">
                                <div class="song-title"><?php echo htmlspecialchars($row['title']); ?></div>
                            </div>
                            <div class="song-plays"><?php echo number_format($row['play_count']); ?> plays</div>
                        </li>
                    <?php endwhile; ?>
                </ul>
            </section>
        </main>
    </div>

    <?php include 'player_bar.php'; ?>
</body>
</html>
