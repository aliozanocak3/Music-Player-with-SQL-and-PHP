<?php

@ob_end_clean();
error_reporting(0);
ini_set('display_errors', 0);


$sql_file = fopen('output.sql', 'w');


fwrite($sql_file, "-- Database initialization SQL for Music Player\n");
fwrite($sql_file, "-- Generated on " . date('Y-m-d H:i:s') . "\n\n");

fwrite($sql_file, "\n");


function readDataFromFile($filename) {
    $data = [];
    if (file_exists($filename)) {
        $data = file($filename, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    }
    return $data;
}


function randomDate($start_date, $end_date) {
    $min = strtotime($start_date);
    $max = strtotime($end_date);
    $rand_time = rand($min, $max);
    return date('Y-m-d', $rand_time);
}


function getArtistImage($artist_id) {
    $services = [
        "https://randomuser.me/api/portraits/men/{$artist_id}.jpg",
        "https://randomuser.me/api/portraits/women/{$artist_id}.jpg",
        "https://picsum.photos/seed/artist{$artist_id}/300/300"
    ];
    return $services[array_rand($services)];
}

function getAlbumImage($album_id) {
    return "https://picsum.photos/seed/album" . $album_id . "/300/300";
}


function getSongImage($song_id, $genre) {
    return "https://picsum.photos/seed/song" . $song_id . "/400/400";
}


function getUserImage($user_id) {
    $services = [
        "https://i.pravatar.cc/150?u=user{$user_id}",
        "https://randomuser.me/api/portraits/men/" . ($user_id % 70) . ".jpg",
        "https://randomuser.me/api/portraits/women/" . ($user_id % 70) . ".jpg"
    ];
    return $services[array_rand($services)];
}

function getPlaylistImage($playlist_id) {
    return "https://picsum.photos/seed/playlist" . $playlist_id . "/350/350";
}


function updateSongImages($conn) {
    $songs = $conn->query("SELECT song_id, genre FROM SONGS");
    while ($song = $songs->fetch_assoc()) {
        $song_id = $song['song_id'];
        $new_image = "https://picsum.photos/seed/song" . $song_id . "/400/400";
        
        $update_sql = "UPDATE SONGS SET image = ? WHERE song_id = ?";
        $stmt = $conn->prepare($update_sql);
        $stmt->bind_param("si", $new_image, $song_id);
        $stmt->execute();
        $stmt->close();
    }
}


function generateCountriesSQL($sql_file) {
    $countries = [
        ['US', 'United States'],
        ['GB', 'United Kingdom'],
        ['TR', 'Türkiye'],
        ['FR', 'France'],
        ['DE', 'Germany'],
        ['IT', 'Italy'],
        ['ES', 'Spain'],
        ['CA', 'Canada'],
        ['AU', 'Australia'],
        ['JP', 'Japan']
    ];
    
    fwrite($sql_file, "-- Inserting Countries\n");
    foreach ($countries as $country) {
        $code = addslashes($country[0]);
        $name = addslashes($country[1]);
        fwrite($sql_file, "INSERT INTO COUNTRY (country_name, country_code) VALUES ('$name', '$code');\n");
    }
    fwrite($sql_file, "\n");
}


function generateArtistsSQL($sql_file) {
    $artist_names = readDataFromFile('data/artist_names.txt');
    $genres = ['Pop', 'Rock', 'Jazz', 'Classical', 'Hip Hop', 'Electronic', 'Country'];
    
    fwrite($sql_file, "-- Inserting Artists\n");
    for ($i = 1; $i <= 100; $i++) {
        $name = addslashes($artist_names[array_rand($artist_names)]);
        $genre = $genres[array_rand($genres)];
        $date_joined = randomDate('2010-01-01', '2024-03-01');
        $total_num_music = rand(10, 200);
        $total_albums = rand(1, 20);
        $listeners = rand(1000, 1000000);
        $bio = addslashes("Bio for $name");
        $country_id = rand(1, 10);
        $image = getArtistImage($i);
        
        fwrite($sql_file, "INSERT INTO ARTISTS (name, genre, date_joined, total_num_music, total_albums, listeners, bio, country_id, image) " .
               "VALUES ('$name', '$genre', '$date_joined', $total_num_music, $total_albums, $listeners, '$bio', $country_id, '$image');\n");
    }
    fwrite($sql_file, "\n");
}


function generateAlbumsSQL($sql_file) {
    $album_names = readDataFromFile('data/album_names.txt');
    $genres = ['Pop', 'Rock', 'Jazz', 'Classical', 'Hip Hop', 'Electronic', 'Country'];
    
    fwrite($sql_file, "-- Inserting Albums\n");
    for ($i = 1; $i <= 200; $i++) {
        $artist_id = rand(1, 100);
        $title = addslashes($album_names[array_rand($album_names)]);
        $release_date = randomDate('2010-01-01', '2024-03-01');
        $genre = $genres[array_rand($genres)];
        $music_number = rand(8, 15);
        $image = getAlbumImage($i);
        
        fwrite($sql_file, "INSERT INTO ALBUMS (artist_id, title, release_date, genre, music_number, image) " .
               "VALUES ($artist_id, '$title', '$release_date', '$genre', $music_number, '$image');\n");
    }
    fwrite($sql_file, "\n");
}


function generateSongsSQL($sql_file) {
    $song_names = readDataFromFile('data/song_names.txt');
    $genres = ['Pop', 'Rock', 'Jazz', 'Classical', 'Hip Hop', 'Electronic', 'Country'];
    
    fwrite($sql_file, "-- Inserting Songs\n");
    for ($i = 1; $i <= 1000; $i++) {
        $album_id = rand(1, 200);
        $title = addslashes($song_names[array_rand($song_names)]);
        $duration = sprintf("%02d:%02d", rand(2, 5), rand(0, 59));
        $genre = $genres[array_rand($genres)];
        $release_date = randomDate('2010-01-01', '2024-03-01');
        $rank = rand(1, 1000);
        $image = getSongImage($i, $genre);
        
        fwrite($sql_file, "INSERT INTO SONGS (album_id, title, duration, genre, release_date, song_rank, image) " .
               "VALUES ($album_id, '$title', '$duration', '$genre', '$release_date', $rank, '$image');\n");
    }
    fwrite($sql_file, "\n");
}


function generateUsersSQL($sql_file) {
    $names = readDataFromFile('data/names.txt');
    $emails = readDataFromFile('data/emails.txt');
    $subscription_types = ['Free', 'Premium', 'Family'];
    $genres = ['Pop', 'Rock', 'Jazz', 'Classical', 'Hip Hop', 'Electronic', 'Country'];
    
    fwrite($sql_file, "-- Inserting Users\n");
    for ($i = 1; $i <= 100; $i++) {
        $name = addslashes($names[array_rand($names)]);
        $username = strtolower(str_replace(' ', '', $name)) . rand(100, 999);
        $email = str_replace('NAME', strtolower(str_replace(' ', '', $name)), $emails[array_rand($emails)]);
        $password = 'password123';
        $age = rand(13, 70);
        $country_id = rand(1, 10);
        $date_joined = randomDate('2020-01-01', '2024-03-01');
        $last_login = randomDate($date_joined, '2024-03-01');
        $follower_num = rand(0, 1000);
        $subscription_type = $subscription_types[array_rand($subscription_types)];
        $top_genre = $genres[array_rand($genres)];
        $num_songs_liked = rand(0, 500);
        $most_played_artist = rand(1, 100);
        $image = getUserImage($i);
        
        fwrite($sql_file, "INSERT INTO USERS (country_id, age, name, username, email, password, date_joined, last_login, " .
               "follower_num, subscription_type, top_genre, num_songs_liked, most_played_artist, image) " .
               "VALUES ($country_id, $age, '$name', '$username', '$email', '$password', '$date_joined', '$last_login', " .
               "$follower_num, '$subscription_type', '$top_genre', $num_songs_liked, $most_played_artist, '$image');\n");
    }
    fwrite($sql_file, "\n");
}


function generatePlaylistsSQL($sql_file) {
    $playlist_names = readDataFromFile('data/playlist_names.txt');
    
    fwrite($sql_file, "-- Inserting Playlists\n");
    for ($i = 1; $i <= 200; $i++) {
        $user_id = rand(1, 100);
        $title = addslashes($playlist_names[array_rand($playlist_names)]);
        $description = addslashes("Playlist description for $title");
        $date_created = randomDate('2020-01-01', '2024-03-01');
        $image = getPlaylistImage($i);
        
        fwrite($sql_file, "INSERT INTO PLAYLISTS (user_id, title, description, date_created, image) " .
               "VALUES ($user_id, '$title', '$description', '$date_created', '$image');\n");
    }
    fwrite($sql_file, "\n");
}

// Generate Playlist Songs SQL
function generatePlaylistSongsSQL($sql_file) {
    fwrite($sql_file, "-- Inserting Playlist Songs\n");
    for ($i = 1; $i <= 1000; $i++) {
        $playlist_id = rand(1, 200);
        $song_id = rand(1, 1000);
        $date_added = randomDate('2020-01-01', '2024-03-01');
        
        fwrite($sql_file, "INSERT INTO PLAYLIST_SONGS (playlist_id, song_id, date_added) " .
               "VALUES ($playlist_id, $song_id, '$date_added');\n");
    }
    fwrite($sql_file, "\n");
}


function generatePlayHistorySQL($sql_file) {
    fwrite($sql_file, "-- Inserting Play History\n");
    for ($i = 1; $i <= 500; $i++) {
        $user_id = rand(1, 100);
        $song_id = rand(1, 1000);
        $playtime = randomDate('2020-01-01', '2024-03-01');
        
        fwrite($sql_file, "INSERT INTO PLAY_HISTORY (user_id, song_id, playtime) " .
               "VALUES ($user_id, $song_id, '$playtime');\n");
    }
    fwrite($sql_file, "\n");
}


generateCountriesSQL($sql_file);
generateArtistsSQL($sql_file);
generateAlbumsSQL($sql_file);
generateSongsSQL($sql_file);
generateUsersSQL($sql_file);
generatePlaylistsSQL($sql_file);
generatePlaylistSongsSQL($sql_file);
generatePlayHistorySQL($sql_file);


fclose($sql_file);


if (isset($_GET['update_images']) && $_GET['update_images'] === 'true') {
    $conn = new mysqli($servername, $username, $password, $dbname);
    if (!$conn->connect_error) {
        updateSongImages($conn);
        $conn->close();
        echo "All song images have been updated successfully!";
    }
}


header("Location: install.php");
exit();
?> 