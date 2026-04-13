<?php
if (!isset($_SESSION)) {
    session_start();
}


if (isset($_GET['close_player'])) {
    unset($_SESSION['current_song']);
    header("Location: " . $_SERVER['HTTP_REFERER']);
    exit();
}


if (isset($_GET['play_song']) && isset($_SESSION['user_id'])) {
    $song_id = $_GET['play_song'];
    $user_id = $_SESSION['user_id'];
    $current_time = date('Y-m-d H:i:s');
    
    
    $conn->query("INSERT INTO PLAY_HISTORY (user_id, song_id, playtime) VALUES ($user_id, $song_id, '$current_time')");
    
    
    $player_query = "
        SELECT s.*, al.title as album_title, ar.name as artist_name
        FROM SONGS s
        JOIN ALBUMS al ON s.album_id = al.album_id
        JOIN ARTISTS ar ON al.artist_id = ar.artist_id
        WHERE s.song_id = $song_id";
    
    $song_result = $conn->query($player_query);
    if ($song_result && $song_result->num_rows > 0) {
        $_SESSION['current_song'] = $song_result->fetch_assoc();
    }
}
?>

<style>
.player-bar {
    position: fixed;
    bottom: 0;
    left: 0;
    right: 0;
    background: rgba(24, 24, 24, 0.98);
    padding: 1rem;
    display: flex;
    align-items: center;
    z-index: 1000;
    border-top: 1px solid #282828;
}

.now-playing {
    display: flex;
    align-items: center;
    max-width: 1400px;
    margin: 0 auto;
    padding: 0 2rem;
    width: 100%;
    justify-content: space-between;
}

.now-playing-img {
    width: 56px;
    height: 56px;
    border-radius: 4px;
    margin-right: 1rem;
}

.now-playing-info {
    display: flex;
    flex-direction: column;
}

.now-playing-title {
    color: var(--text-primary, #FFFFFF);
    font-size: 0.9rem;
    font-weight: 500;
    margin-bottom: 0.3rem;
}

.now-playing-artist {
    color: var(--text-secondary, #B3B3B3);
    font-size: 0.8rem;
}

.close-button {
    background: none;
    border: none;
    color: var(--text-secondary, #B3B3B3);
    cursor: pointer;
    padding: 8px;
    margin-left: auto;
    font-size: 1.2rem;
    transition: color 0.3s ease;
}

.close-button:hover {
    color: var(--text-primary, #FFFFFF);
}
</style>

<?php if (isset($_SESSION['current_song'])): ?>
<div class="player-bar">
    <div class="now-playing">
        <div style="display: flex; align-items: center;">
            <img src="<?php echo htmlspecialchars($_SESSION['current_song']['image']); ?>" 
                 alt="<?php echo htmlspecialchars($_SESSION['current_song']['title']); ?>" 
                 class="now-playing-img">
            <div class="now-playing-info">
                <div class="now-playing-title"><?php echo htmlspecialchars($_SESSION['current_song']['title']); ?></div>
                <div class="now-playing-artist"><?php echo htmlspecialchars($_SESSION['current_song']['artist_name']); ?></div>
            </div>
        </div>
        <a href="?close_player=1" class="close-button" title="Close Player">✕</a>
    </div>
</div>
<?php endif; ?> 