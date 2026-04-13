<?php
// Ali Ozan Ocak - playlistpage.php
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
$playlist_id = $_GET['id'] ?? 0;


$all_playlists = $conn->query("SELECT * FROM PLAYLISTS WHERE user_id = $user_id ORDER BY date_created DESC");


$plq = $conn->query("SELECT * FROM PLAYLISTS WHERE playlist_id = $playlist_id");
$playlist = $plq->fetch_assoc();


$songs = $conn->query("
    SELECT S.song_id, S.title AS song_title, S.image AS song_image, 
           A.name AS artist_name, C.country_name
    FROM PLAYLIST_SONGS PS
    JOIN SONGS S ON PS.song_id = S.song_id
    JOIN ALBUMS AL ON S.album_id = AL.album_id
    JOIN ARTISTS A ON AL.artist_id = A.artist_id
    JOIN COUNTRY C ON A.country_id = C.country_id
    WHERE PS.playlist_id = $playlist_id
");


$searchResult = null;
if (isset($_GET['search'])) {
    $query = $conn->real_escape_string($_GET['search']);
    $searchResult = $conn->query("
        SELECT S.song_id, S.title, S.image, A.name AS artist_name
        FROM SONGS S
        JOIN ALBUMS AL ON S.album_id = AL.album_id
        JOIN ARTISTS A ON AL.artist_id = A.artist_id
        WHERE S.title LIKE '%$query%'
        LIMIT 1
    ");
}


if (isset($_GET['add_song_id'])) {
    $song_id = intval($_GET['add_song_id']);
    $today = date('Y-m-d');
    $conn->query("INSERT INTO PLAYLIST_SONGS (playlist_id, song_id, date_added) VALUES ($playlist_id, $song_id, '$today')");
    header("Location: playlistpage.php?id=$playlist_id");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Playlist: <?php echo htmlspecialchars($playlist['title']); ?></title>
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

        .playlist-header {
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

        .search-form {
            margin-bottom: 2rem;
        }

        .search-input {
            width: 100%;
            padding: 1rem;
            border: none;
            border-radius: 20px;
            background: rgba(255, 255, 255, 0.1);
            color: var(--text-primary);
            font-size: 1rem;
            margin-bottom: 1rem;
        }

        .search-input::placeholder {
            color: var(--text-secondary);
        }

        .search-input:focus {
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

        .song-artist {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }

        .song-country {
            color: var(--text-secondary);
            font-size: 0.8rem;
            margin-left: auto;
            padding-left: 1rem;
        }

        .search-result {
            background: rgba(255, 255, 255, 0.05);
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        .nav-links {
            list-style: none;
            padding: 0;
            margin: 0;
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
            <?php if ($playlist_id && $playlist): ?>
            <div class="playlist-header">
                <h1><?php echo htmlspecialchars($playlist['title']); ?></h1>
            </div>

            <section class="section">
                <h2 class="section-title">Add Songs</h2>
                <form method="get" class="search-form">
                    <input type="hidden" name="id" value="<?php echo $playlist_id; ?>">
                    <input type="text" name="search" placeholder="Search for songs to add..." class="search-input">
                    <button type="submit" class="button">Search</button>
                </form>

                <?php if ($searchResult && $searchResult->num_rows > 0): 
                    $song = $searchResult->fetch_assoc(); ?>
                    <div class="search-result">
                        <div style="display: flex; align-items: center; gap: 1rem;">
                            <img src="<?php echo htmlspecialchars($song['image']); ?>" alt="<?php echo htmlspecialchars($song['title']); ?>" style="width: 50px; height: 50px; border-radius: 4px;">
                            <div class="song-info">
                                <div class="song-title"><?php echo htmlspecialchars($song['title']); ?></div>
                                <div class="song-artist"><?php echo htmlspecialchars($song['artist_name']); ?></div>
                            </div>
                        </div>
                        <form method="get" style="margin-top: 1rem;">
                            <input type="hidden" name="id" value="<?php echo $playlist_id; ?>">
                            <input type="hidden" name="add_song_id" value="<?php echo $song['song_id']; ?>">
                            <button type="submit" class="button">Add to Playlist</button>
                        </form>
                    </div>
                <?php elseif (isset($_GET['search'])): ?>
                    <p style="color: var(--text-secondary);">No songs found.</p>
                <?php endif; ?>
            </section>

            <section class="section">
                <h2 class="section-title">Playlist Songs</h2>
                <ul class="song-list">
                    <?php while ($row = $songs->fetch_assoc()): ?>
                        <li class="song-item" onclick="window.location.href='songpage.php?id=<?php echo $row['song_id']; ?>'" style="cursor: pointer;">
                            <img src="<?php echo htmlspecialchars($row['song_image']); ?>" alt="<?php echo htmlspecialchars($row['song_title']); ?>" style="width: 50px; height: 50px; border-radius: 4px; margin-right: 1rem;">
                            <div class="song-info">
                                <div class="song-title"><?php echo htmlspecialchars($row['song_title']); ?></div>
                                <div class="song-artist"><?php echo htmlspecialchars($row['artist_name']); ?></div>
                            </div>
                            <div class="song-country"><?php echo htmlspecialchars($row['country_name']); ?></div>
                        </li>
                    <?php endwhile; ?>
                </ul>
            </section>
            <?php else: ?>
            <div class="section">
                <h2 class="section-title">Your Playlists</h2>
                <?php if ($all_playlists->num_rows > 0): ?>
                <div class="playlist-grid">
                    <?php while($pl = $all_playlists->fetch_assoc()): ?>
                        <div class="playlist-card" onclick="window.location.href='playlistpage.php?id=<?php echo $pl['playlist_id']; ?>'">
                            <img src="<?php echo htmlspecialchars($pl['image']); ?>" alt="<?php echo htmlspecialchars($pl['title']); ?>" class="playlist-image">
                            <div class="playlist-title"><?php echo htmlspecialchars($pl['title']); ?></div>
                            <div class="playlist-info"><?php echo date('M d, Y', strtotime($pl['date_created'])); ?></div>
                        </div>
                    <?php endwhile; ?>
                </div>
                <?php else: ?>
                <p style="color: var(--text-secondary);">You don't have any playlists yet.</p>
                <?php endif; ?>
                <div style="margin-top: 2rem;">
                    <a href="createplaylist.php" class="button">Create New Playlist</a>
                </div>
            </div>
            <?php endif; ?>
        </main>
    </div>

    <?php include 'player_bar.php'; ?>
</body>
</html>
