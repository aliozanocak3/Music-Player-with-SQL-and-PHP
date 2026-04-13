<?php
// Ali Ozan Ocak - generalSQL.php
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


$predefined_queries = [
    'top_genres' => [
        'title' => 'Top 5 Most Popular Genres',
        'query' => "SELECT genre, COUNT(*) as play_count 
                   FROM SONGS s 
                   JOIN PLAY_HISTORY ph ON s.song_id = ph.song_id 
                   GROUP BY genre 
                   ORDER BY play_count DESC 
                   LIMIT 5"
    ],
    'country_listens' => [
        'title' => 'Top 5 Countries by Music Listening',
        'query' => "SELECT c.country_name, COUNT(*) as listen_count 
                   FROM COUNTRY c 
                   JOIN USERS u ON c.country_id = u.country_id 
                   JOIN PLAY_HISTORY ph ON u.user_id = ph.user_id 
                   GROUP BY c.country_name 
                   ORDER BY listen_count DESC 
                   LIMIT 5"
    ],
    'genre_by_country' => [
        'title' => 'Most Popular Genre in Each Country (Top 5)',
        'query' => "SELECT c.country_name, s.genre, COUNT(*) as genre_count 
                   FROM COUNTRY c 
                   JOIN USERS u ON c.country_id = u.country_id 
                   JOIN PLAY_HISTORY ph ON u.user_id = ph.user_id 
                   JOIN SONGS s ON ph.song_id = s.song_id 
                   GROUP BY c.country_name, s.genre 
                   ORDER BY genre_count DESC 
                   LIMIT 5"
    ],
    'artist_countries' => [
        'title' => 'Top 5 Countries Producing Most Artists',
        'query' => "SELECT c.country_name, COUNT(a.artist_id) as artist_count 
                   FROM COUNTRY c 
                   JOIN ARTISTS a ON c.country_id = a.country_id 
                   GROUP BY c.country_name 
                   ORDER BY artist_count DESC 
                   LIMIT 5"
    ],
    'genre_growth' => [
        'title' => 'Fastest Growing Genres (Last 30 Days)',
        'query' => "SELECT s.genre, COUNT(*) as recent_plays 
                   FROM SONGS s 
                   JOIN PLAY_HISTORY ph ON s.song_id = ph.song_id 
                   WHERE ph.playtime >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
                   GROUP BY s.genre 
                   ORDER BY recent_plays DESC 
                   LIMIT 5"
    ]
];

$result = null;
$error = null;
$query_title = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['predefined_query']) && isset($predefined_queries[$_POST['predefined_query']])) {
        $selected_query = $predefined_queries[$_POST['predefined_query']];
        $query_title = $selected_query['title'];
        $result = $conn->query($selected_query['query']);
    } elseif (isset($_POST['custom_query']) && !empty($_POST['custom_query'])) {
        $custom_query = trim($_POST['custom_query']);
        
        if (stripos($custom_query, 'LIMIT') === false) {
            $custom_query .= " LIMIT 5";
        }
        $query_title = 'Custom Query Results';
        $result = $conn->query($custom_query);
        if (!$result) {
            $error = "Error executing query: " . $conn->error;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Music Analytics</title>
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

        .query-form {
            margin-bottom: 2rem;
        }

        select, textarea {
            width: 100%;
            padding: 0.8rem;
            background: rgba(255, 255, 255, 0.1);
            border: none;
            border-radius: 5px;
            color: var(--text-primary);
            margin-bottom: 1rem;
        }

        textarea {
            height: 100px;
            resize: vertical;
        }

        .button {
            padding: 0.8rem 1.5rem;
            background-color: var(--primary-color);
            color: var(--text-primary);
            border: none;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .button:hover {
            background-color: #1ed760;
        }

        .results {
            margin-top: 2rem;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }

        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        th {
            background-color: rgba(255, 255, 255, 0.1);
        }

        .error {
            color: #ff4444;
            padding: 1rem;
            background: rgba(255, 68, 68, 0.1);
            border-radius: 5px;
            margin: 1rem 0;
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
    </style>
</head>
<body>
    <div class="container">
        <aside class="sidebar">
            <nav>
                <ul class="nav-links">
                    <li><a href="homepage.php" class="nav-link">Home</a></li>
                    <li><a href="playlistpage.php" class="nav-link">My Playlists</a></li>
                    <li><a href="generalSQL.php" class="nav-link active">Analytics</a></li>
                </ul>
            </nav>
        </aside>

        <main class="main-content">
            <section class="section">
                <h2>Music Analytics</h2>
                
                <form method="post" class="query-form">
                    <h3>Predefined Queries</h3>
                    <select name="predefined_query">
                        <?php foreach ($predefined_queries as $key => $query): ?>
                            <option value="<?php echo htmlspecialchars($key); ?>">
                                <?php echo htmlspecialchars($query['title']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="button">Run Predefined Query</button>
                </form>

                <form method="post" class="query-form">
                    <h3>Custom Query</h3>
                    <textarea name="custom_query" placeholder="Enter your SQL query here..."></textarea>
                    <button type="submit" class="button">Run Custom Query</button>
                </form>

                <?php if ($error): ?>
                    <div class="error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>

                <?php if ($result && $result->num_rows > 0): ?>
                    <div class="results">
                        <h3><?php echo htmlspecialchars($query_title); ?></h3>
                        <table>
                            <thead>
                                <tr>
                                    <?php
                                    $fields = $result->fetch_fields();
                                    foreach ($fields as $field) {
                                        echo "<th>" . htmlspecialchars($field->name) . "</th>";
                                    }
                                    ?>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <?php foreach ($row as $value): ?>
                                            <td><?php echo htmlspecialchars($value); ?></td>
                                        <?php endforeach; ?>
                                    </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>
</body>
</html>
