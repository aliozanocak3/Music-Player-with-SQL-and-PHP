<?php
session_start();
$servername = "localhost";
$username = "root";
$password = "mysql";
$dbname = "ali_ozan_ocak";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $conn->real_escape_string($_POST['username']);
    $password = $_POST['password'];

    $sql = "SELECT user_id, name, password FROM USERS WHERE username = '$username'";
    $result = $conn->query($sql);

    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        if ($password === $user['password']) {
            $current_date = date('Y-m-d');
            $sql = "UPDATE USERS SET last_login = '$current_date' WHERE user_id = " . $user['user_id'];
            $conn->query($sql);
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['logged_in'] = true;
            header("Location: homepage.php");
            exit();
        }
    }
    header("Location: login.html?error=1");
    exit();
}

$conn->close();
?>
