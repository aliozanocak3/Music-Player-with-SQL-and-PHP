<?php
ob_start();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Database Setup</title>
    <style>
        body { 
            font-family: Arial; 
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            padding: 40px; 
            min-height: 100vh;
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .output { 
            background: white; 
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.2);
            max-width: 600px;
            width: 100%;
        }
        .ok { 
            color: #10b981; 
            padding: 10px;
            margin: 5px 0;
            border-radius: 6px;
            background: #ecfdf5;
        }
        .fail { 
            color: #ef4444; 
            padding: 10px;
            margin: 5px 0;
            border-radius: 6px;
            background: #fef2f2;
        }
        .info {
            color: #3b82f6;
            padding: 10px;
            margin: 5px 0;
            border-radius: 6px;
            background: #eff6ff;
        }
        h2 {
            color: #1e3c72;
            margin-bottom: 20px;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #1e3c72;
            color: white;
            text-decoration: none;
            border-radius: 6px;
            margin-top: 20px;
            transition: background 0.3s;
        }
        .btn:hover {
            background: #2a5298;
        }
    </style>
</head>
<body>
    <div class="output">
        <h2>Database Setup</h2>
        <?php
        $servername = "localhost";
        $username = "root";
        $password = "mysql";

        $conn = new mysqli($servername, $username, $password);

        if ($conn->connect_error) {
            echo "<p class='fail'>Connection failed</p>";
            echo "<a href='index.html' class='btn'>Back to Home</a>";
            exit();
        }

        $sql = "CREATE DATABASE IF NOT EXISTS ali_ozan_ocak";
        if ($conn->query($sql) === TRUE) {
            $conn->select_db("ali_ozan_ocak");
            
            $tables = [
                // 1. COUNTRY (no dependencies)
                "CREATE TABLE IF NOT EXISTS COUNTRY (
                    country_id INT PRIMARY KEY AUTO_INCREMENT,
                    country_name VARCHAR(100),
                    country_code VARCHAR(5)
                )",

                // 2. ARTISTS (depends on COUNTRY)
                "CREATE TABLE IF NOT EXISTS ARTISTS (
                    artist_id INT PRIMARY KEY AUTO_INCREMENT,
                    name VARCHAR(100),
                    genre VARCHAR(50),
                    date_joined DATE,
                    total_num_music INT,
                    total_albums INT,
                    listeners INT,
                    bio TEXT,
                    country_id INT,
                    image VARCHAR(255),
                    FOREIGN KEY (country_id) REFERENCES COUNTRY(country_id)
                )",

                // 3. ALBUMS (depends on ARTISTS)
                "CREATE TABLE IF NOT EXISTS ALBUMS (
                    album_id INT PRIMARY KEY AUTO_INCREMENT,
                    artist_id INT,
                    title VARCHAR(100),
                    release_date DATE,
                    genre VARCHAR(50),
                    music_number INT,
                    image VARCHAR(255),
                    FOREIGN KEY (artist_id) REFERENCES ARTISTS(artist_id)
                )",

                // 4. SONGS (depends on ALBUMS)
                "CREATE TABLE IF NOT EXISTS SONGS (
                    song_id INT PRIMARY KEY AUTO_INCREMENT,
                    album_id INT,
                    title VARCHAR(100),
                    duration TIME,
                    genre VARCHAR(50),
                    release_date DATE,
                    song_rank INT,
                    image VARCHAR(255),
                    FOREIGN KEY (album_id) REFERENCES ALBUMS(album_id)
                )",

                // 5. USERS (depends on COUNTRY and ARTISTS)
                "CREATE TABLE IF NOT EXISTS USERS (
                    user_id INT PRIMARY KEY AUTO_INCREMENT,
                    country_id INT,
                    age INT,
                    name VARCHAR(100),
                    username VARCHAR(50),
                    email VARCHAR(100) ,
                    password VARCHAR(255),
                    date_joined DATE,
                    last_login DATE,
                    follower_num INT,
                    subscription_type VARCHAR(20),
                    top_genre VARCHAR(50),
                    num_songs_liked INT,
                    most_played_artist INT,
                    image VARCHAR(255),
                    FOREIGN KEY (country_id) REFERENCES COUNTRY(country_id),
                    FOREIGN KEY (most_played_artist) REFERENCES ARTISTS(artist_id)
                )",

                // 6. PLAYLISTS (depends on USERS)
                "CREATE TABLE IF NOT EXISTS PLAYLISTS (
                    playlist_id INT PRIMARY KEY AUTO_INCREMENT,
                    user_id INT,
                    title VARCHAR(100),
                    description TEXT,
                    date_created DATE,
                    image VARCHAR(255),
                    FOREIGN KEY (user_id) REFERENCES USERS(user_id)
                )",

                // 7. PLAYLIST_SONGS (depends on PLAYLISTS and SONGS)
                "CREATE TABLE IF NOT EXISTS PLAYLIST_SONGS (
                    playlistsong_id INT PRIMARY KEY AUTO_INCREMENT,
                    playlist_id INT,
                    song_id INT,
                    date_added DATE,
                    FOREIGN KEY (playlist_id) REFERENCES PLAYLISTS(playlist_id),
                    FOREIGN KEY (song_id) REFERENCES SONGS(song_id)
                )",

                // 8. PLAY_HISTORY (depends on USERS and SONGS)
                "CREATE TABLE IF NOT EXISTS PLAY_HISTORY (
                    play_id INT PRIMARY KEY AUTO_INCREMENT,
                    user_id INT,
                    song_id INT,
                    playtime DATETIME,
                    FOREIGN KEY (user_id) REFERENCES USERS(user_id),
                    FOREIGN KEY (song_id) REFERENCES SONGS(song_id)
                )"
            ];

            $all_tables_created = true;
            foreach ($tables as $sql) {
                if (!$conn->query($sql)) {
                    echo "<p class='fail'>Error creating tables</p>";
                    $all_tables_created = false;
                    break;
                }
            }

            if ($all_tables_created) {
                echo "<p class='ok'>Database setup complete</p>";
                
                if (file_exists('output.sql')) {
                    $sql = file_get_contents('output.sql');
                    $statements = array_filter(array_map('trim', explode(';', $sql)));
                    $success = true;
                    
                    foreach ($statements as $statement) {
                        if (!empty($statement)) {
                            if (!$conn->query($statement)) {
                                echo "<p class='fail'>Error importing data</p>";
                                $success = false;
                                break;
                            }
                        }
                    }
                    
                    if ($success) {
                        echo "<p class='ok'>Setup complete</p>";
                        header("refresh:2;url=login.html");
                        echo "<a href='login.html' class='btn'>Go to Login</a>";
                    } else {
                        echo "<a href='index.html' class='btn'>Back to Home</a>";
                    }
                } else {
                    header("refresh:2;url=generate_data.php");
                    echo "<a href='generate_data.php' class='btn'>Generate Data</a>";
                }
            } else {
                echo "<a href='index.html' class='btn'>Back to Home</a>";
            }
        } else {
            echo "<p class='fail'>Database creation failed</p>";
            echo "<a href='index.html' class='btn'>Back to Home</a>";
        }

        $conn->close();
        ?>
    </div>
</body>
</html><?php
ob_end_flush();
?>

