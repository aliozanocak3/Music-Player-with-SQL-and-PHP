<?php
// Ali Ozan Ocak - currentmusic.php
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
$song_id = $_GET['song_id'] ?? 0;


$query = $conn->query("
    SELECT S.title AS song_title, S.duration, S.genre, S.release_date, S.rank, S.image,
           A.title AS album_title, A.album_id,
           AR.name AS artist_name, AR.genre AS artist_genre
    FROM SONGS S
    JOIN ALBUMS A ON S.album_id = A.album_id
    JOIN ARTISTS AR ON A.artist_id = AR.artist_id
    WHERE S.song_id = $song_id
");

$song = $query->fetch_assoc();


$now = date('Y-m-d H:i:s');
$conn->query("INSERT INTO PLAY_HISTORY (user_id, song_id, playtime) VALUES ($user_id, $song_id, '$now')");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title><?php echo htmlspecialchars($song['song_title']); ?> - Now Playing</title>
  <style>
    body {
      font-family: Arial, sans-serif;
      background-color: #f4f6f8;
      padding: 30px;
    }

    .container {
      max-width: 600px;
      margin: auto;
      background-color: white;
      padding: 30px;
      border-radius: 8px;
      box-shadow: 0 0 10px rgba(0,0,0,0.1);
    }

    h2 {
      color: #1a1a1a;
      text-align: center;
    }

    img {
      width: 100%;
      max-width: 300px;
      display: block;
      margin: 20px auto;
      border-radius: 10px;
    }

    .info p {
      margin: 8px 0;
    }

    .info strong {
      display: inline-block;
      width: 120px;
    }

    a {
      display: inline-block;
      margin-top: 20px;
      text-decoration: none;
      background-color: #1e90ff;
      color: white;
      padding: 10px 20px;
      border-radius: 5px;
    }

    a:hover {
      background-color: #0c78d2;
    }
  </style>
</head>
<body>
  <div class="container">
    <h2>Now Playing: <?php echo htmlspecialchars($song['song_title']); ?></h2>
    <img src="<?php echo $song['image']; ?>" alt="Song Image">

    <div class="info">
      <p><strong>Artist:</strong> <?php echo $song['artist_name']; ?> (<?php echo $song['artist_genre']; ?>)</p>
      <p><strong>Album:</strong> <a href="albumpage.php?id=<?php echo $song['album_id']; ?>" style="display: inline; background: none; color: #1e90ff; padding: 0;"><?php echo $song['album_title']; ?></a></p>
      <p><strong>Genre:</strong> <?php echo $song['genre']; ?></p>
      <p><strong>Duration:</strong> <?php echo $song['duration']; ?></p>
      <p><strong>Release Date:</strong> <?php echo $song['release_date']; ?></p>
      <p><strong>Rank:</strong> <?php echo $song['rank']; ?></p>
    </div>

    <a href="homepage.php">⬅ Back to Home</a>
  </div>
</body>
</html>
