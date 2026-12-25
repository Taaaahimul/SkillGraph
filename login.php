
<?php
session_start();
require_once "config/database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    $stmt = mysqli_prepare(
        $conn,
        "SELECT id, name, password FROM users WHERE email = ?"
    );

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    if ($user = mysqli_fetch_assoc($result)) {

        if (password_verify($password, $user["password"])) {

            session_regenerate_id(true);

            $_SESSION["user_id"] = $user["id"];
            $_SESSION["user_name"] = $user["name"];

            header("Location: dashboard.php");
            exit();

        } else {
            $message = "Incorrect email or password.";
        }

    } else {
        $message = "Incorrect email or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | SkillGraph</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<section class="career-section">

    <div class="career-card">

        <h1>Welcome Back!</h1>
        <p>Login to continue your learning journey.</p>

        <p><?php echo htmlspecialchars($message); ?></p>

        <form method="POST">

            <label>Email Address</label>
            <input type="email" name="email" required>

            <br><br>

            <label>Password</label>
            <input type="password" name="password" required>

            <br><br>

            <button type="submit">Login</button>

        </form>

        <p>Don't have an account?
            <a href="register.php">Register</a>
        </p>

    </div>

</section>

</body>
</html>
