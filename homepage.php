<?php
// Ali Ozan Ocak - homepage.php
session_start();
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in']) {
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
$playlists_query = "SELECT * FROM PLAYLISTS WHERE user_id = $user_id ORDER BY date_created DESC";
$playlists = $conn->query($playlists_query);

$history_query = "SELECT s.song_id, s.title, s.image, a.name as artist_name, MAX(ph.playtime) as playtime 
                 FROM PLAY_HISTORY ph 
                 JOIN SONGS s ON ph.song_id = s.song_id 
                 JOIN ALBUMS al ON s.album_id = al.album_id 
                 JOIN ARTISTS a ON al.artist_id = a.artist_id 
                 WHERE ph.user_id = $user_id 
                 GROUP BY s.song_id, s.title, s.image, a.name
                 ORDER BY MAX(ph.playtime) DESC 
                 LIMIT 10";
$history = $conn->query($history_query);


$country_query = "SELECT a.artist_id, a.name, a.image, a.listeners 
                 FROM ARTISTS a 
                 JOIN USERS u ON a.country_id = u.country_id 
                 WHERE u.user_id = $user_id 
                 ORDER BY a.listeners DESC LIMIT 5";
$artists = $conn->query($country_query);


$main_search_results = null;
if (isset($_GET['main_search']) && !empty($_GET['main_search'])) {
    $search = $conn->real_escape_string($_GET['main_search']);
    
   
    $main_search_results = [
        'playlists' => $conn->query("
            SELECT playlist_id, title, image 
            FROM PLAYLISTS 
            WHERE title LIKE '%$search%' 
            LIMIT 5
        "),
        'songs' => $conn->query("
            SELECT s.song_id, s.title, s.image, a.name as artist_name 
            FROM SONGS s
            JOIN ALBUMS al ON s.album_id = al.album_id
            JOIN ARTISTS a ON al.artist_id = a.artist_id
            WHERE s.title LIKE '%$search%'
            LIMIT 5
        ")
    ];
}


$artist_search_results = null;
if (isset($_GET['artist_search']) && !empty($_GET['artist_search'])) {
    $search = $conn->real_escape_string($_GET['artist_search']);
    $artist_search_results = $conn->query("
        SELECT artist_id, name, image, listeners 
        FROM ARTISTS 
        WHERE name LIKE '%$search%' 
        LIMIT 5
    ");
}


$history_search_results = null;
if (isset($_GET['history_search']) && !empty($_GET['history_search'])) {
    $search = $conn->real_escape_string($_GET['history_search']);
    $history_search_results = $conn->query("
        SELECT s.song_id, s.title, s.image, a.name as artist_name
        FROM SONGS s
        JOIN ALBUMS al ON s.album_id = al.album_id
        JOIN ARTISTS a ON al.artist_id = a.artist_id
        WHERE s.title LIKE '%$search%'
        LIMIT 5
    ");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Music Player - Home</title>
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

        .welcome-header {
            background: linear-gradient(to right, var(--primary-color), #1ed760);
            padding: 2rem;
            border-radius: 10px;
            display: flex;
            justify-content: space-between;
            align-items: center;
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

        .history-list {
            list-style: none;
            padding: 0;
            display: grid;
            gap: 1rem;
        }

        .history-item {
            display: flex;
            align-items: center;
            padding: 1rem;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 8px;
            transition: background 0.3s ease;
        }

        .history-item:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .song-image {
            width: 60px;
            height: 60px;
            border-radius: 4px;
            margin-right: 1rem;
        }

        .song-info {
            flex-grow: 1;
        }

        .song-title {
            font-weight: 600;
            margin-bottom: 0.3rem;
        }

        .song-artist {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .artist-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            gap: 1.5rem;
        }

        .artist-card {
            text-align: center;
            transition: transform 0.3s ease;
        }

        .artist-card:hover {
            transform: scale(1.05);
        }

        .artist-image {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            margin-bottom: 1rem;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .artist-name {
            font-weight: 600;
            margin-bottom: 0.3rem;
        }

        .artist-listeners {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .search-bar {
            width: 100%;
            padding: 0.8rem;
            border: none;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            margin-bottom: 1rem;
            font-size: 0.9rem;
        }

        .search-bar::placeholder {
            color: var(--text-secondary);
        }

        .search-bar:focus {
            outline: none;
            background: rgba(255, 255, 255, 0.15);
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

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }

        .add-playlist-button {
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 50%;
            width: 32px;
            height: 32px;
            font-size: 1.5rem;
            line-height: 1;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: transform 0.3s ease;
        }

        .add-playlist-button:hover {
            transform: scale(1.1);
        }

        .search-results {
            background: rgba(0, 0, 0, 0.3);
            border-radius: 8px;
            margin-top: 0.5rem;
            padding: 0.5rem;
        }

        .search-result-item {
            display: flex;
            align-items: center;
            padding: 0.5rem;
            border-radius: 4px;
            cursor: pointer;
            transition: background 0.2s;
        }

        .search-result-item:hover {
            background: rgba(255, 255, 255, 0.1);
        }

        .search-result-img {
            width: 40px;
            height: 40px;
            border-radius: 4px;
            margin-right: 1rem;
        }

        .search-result-info {
            flex: 1;
        }

        .search-result-title {
            color: var(--text-primary);
            font-size: 0.9rem;
            margin-bottom: 0.2rem;
        }

        .search-result-subtitle {
            color: var(--text-secondary);
            font-size: 0.8rem;
        }
    </style>
</head>
<body>
    <div class="container">
        <aside class="sidebar">
            <form method="get" action="">
                <input type="text" name="main_search" class="search-bar" placeholder="Search for songs, playlists..." value="<?php echo htmlspecialchars($_GET['main_search'] ?? ''); ?>">
            </form>
            <?php if ($main_search_results): ?>
                <div class="search-results">
                    <?php if ($main_search_results['playlists']->num_rows > 0): ?>
                        <div style="color: var(--text-secondary); font-size: 0.8rem; margin: 0.5rem;">Playlists</div>
                        <?php while ($playlist = $main_search_results['playlists']->fetch_assoc()): ?>
                            <div class="search-result-item" onclick="window.location.href='playlistpage.php?id=<?php echo $playlist['playlist_id']; ?>'">
                                <img src="<?php echo htmlspecialchars($playlist['image']); ?>" alt="" class="search-result-img">
                                <div class="search-result-info">
                                    <div class="search-result-title"><?php echo htmlspecialchars($playlist['title']); ?></div>
                                    <div class="search-result-subtitle">Playlist</div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php endif; ?>

                    <?php if ($main_search_results['songs']->num_rows > 0): ?>
                        <div style="color: var(--text-secondary); font-size: 0.8rem; margin: 0.5rem;">Songs</div>
                        <?php while ($song = $main_search_results['songs']->fetch_assoc()): ?>
                            <div class="search-result-item" onclick="window.location.href='songpage.php?id=<?php echo $song['song_id']; ?>'">
                                <img src="<?php echo htmlspecialchars($song['image']); ?>" alt="" class="search-result-img">
                                <div class="search-result-info">
                                    <div class="search-result-title"><?php echo htmlspecialchars($song['title']); ?></div>
                                    <div class="search-result-subtitle"><?php echo htmlspecialchars($song['artist_name']); ?></div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <nav>
                <ul class="nav-links">
                    <li><a href="homepage.php" class="nav-link active">Home</a></li>
                    <li><a href="playlistpage.php" class="nav-link">My Playlists</a></li>
                    <li><a href="generalSQL.php" class="nav-link">Explore</a></li>
                </ul>
            </nav>
        </aside>

        <main class="main-content">
            <div class="welcome-header">
                <h1>Welcome back, <?php echo htmlspecialchars($_SESSION['name']); ?>!</h1>
                <a href="logout.php" style="color: white; text-decoration: none;">Logout</a>
            </div>

            <section class="section">
                <div class="section-header">
                    <h2 class="section-title">Your Playlists</h2>
                    <a href="createplaylist.php" class="add-playlist-button" title="Create new playlist">+</a>
                </div>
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

            <section class="section">
                <div class="section-header">
                    <h2 class="section-title">Recently Played</h2>
                    <form method="get" action="" style="flex: 1; max-width: 300px; margin-left: 1rem;">
                        <input type="text" name="history_search" class="search-bar" placeholder="Search songs..." value="<?php echo htmlspecialchars($_GET['history_search'] ?? ''); ?>">
                    </form>
                </div>
                <?php if ($history_search_results && $history_search_results->num_rows > 0): ?>
                    <div class="search-results">
                        <?php while ($song = $history_search_results->fetch_assoc()): ?>
                            <div class="search-result-item" onclick="window.location.href='songpage.php?id=<?php echo $song['song_id']; ?>'">
                                <img src="<?php echo htmlspecialchars($song['image']); ?>" alt="" class="search-result-img">
                                <div class="search-result-info">
                                    <div class="search-result-title"><?php echo htmlspecialchars($song['title']); ?></div>
                                    <div class="search-result-subtitle"><?php echo htmlspecialchars($song['artist_name']); ?></div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>
                <ul class="history-list">
                    <?php while($song = $history->fetch_assoc()): ?>
                        <li class="history-item" onclick="window.location.href='songpage.php?id=<?php echo $song['song_id']; ?>'" style="cursor: pointer;">
                            <img src="<?php echo htmlspecialchars($song['image']); ?>" alt="<?php echo htmlspecialchars($song['title']); ?>" class="song-image">
                            <div class="song-info">
                                <div class="song-title"><?php echo htmlspecialchars($song['title']); ?></div>
                                <div class="song-artist"><?php echo htmlspecialchars($song['artist_name']); ?></div>
                            </div>
                            <div class="song-time"><?php echo date('M d, H:i', strtotime($song['playtime'])); ?></div>
                        </li>
                    <?php endwhile; ?>
                </ul>
            </section>

            <section class="section">
                <div class="section-header">
                    <h2 class="section-title">Popular Artists in Your Country</h2>
                    <form method="get" action="" style="flex: 1; max-width: 300px; margin-left: 1rem;">
                        <input type="text" name="artist_search" class="search-bar" placeholder="Search artists..." value="<?php echo htmlspecialchars($_GET['artist_search'] ?? ''); ?>">
                    </form>
                </div>
                <?php if ($artist_search_results && $artist_search_results->num_rows > 0): ?>
                    <div class="search-results">
                        <?php while ($artist = $artist_search_results->fetch_assoc()): ?>
                            <div class="search-result-item" onclick="window.location.href='artistpage.php?id=<?php echo $artist['artist_id']; ?>'">
                                <img src="<?php echo htmlspecialchars($artist['image']); ?>" alt="" class="search-result-img">
                                <div class="search-result-info">
                                    <div class="search-result-title"><?php echo htmlspecialchars($artist['name']); ?></div>
                                    <div class="search-result-subtitle"><?php echo number_format($artist['listeners']); ?> listeners</div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php endif; ?>
                <div class="artist-grid">
                    <?php while($artist = $artists->fetch_assoc()): ?>
                        <div class="artist-card" onclick="window.location.href='artistpage.php?id=<?php echo $artist['artist_id']; ?>'">
                            <img src="<?php echo htmlspecialchars($artist['image']); ?>" alt="<?php echo htmlspecialchars($artist['name']); ?>" class="artist-image">
                            <div class="artist-name"><?php echo htmlspecialchars($artist['name']); ?></div>
                            <div class="artist-listeners"><?php echo number_format($artist['listeners']); ?> listeners</div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </section>
        </main>
    </div>

    <?php include 'player_bar.php'; ?>
</body>
</html>

<?php $conn->close(); ?>
