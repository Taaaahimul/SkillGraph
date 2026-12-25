
<?php
require_once "config/database.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $name = trim($_POST["name"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];

    if (empty($name) || empty($email) || empty($password)) {
        $message = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Please enter a valid email.";
    } elseif (strlen($password) < 8) {
        $message = "Password must be at least 8 characters.";
    } else {

        $check = mysqli_prepare(
            $conn,
            "SELECT id FROM users WHERE email = ?"
        );

        mysqli_stmt_bind_param($check, "s", $email);
        mysqli_stmt_execute($check);

        $result = mysqli_stmt_get_result($check);

        if (mysqli_num_rows($result) > 0) {
            $message = "This email is already registered.";
        } else {

            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmt = mysqli_prepare(
                $conn,
                "INSERT INTO users (name, email, password)
                 VALUES (?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "sss",
                $name,
                $email,
                $hashedPassword
            );

            if (mysqli_stmt_execute($stmt)) {
                $message = "Registration successful! You can now login.";
            } else {
                $message = "Registration failed. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | SkillGraph</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<section class="career-section">

    <div class="career-card">
        <h1>Create Your Account</h1>
        <p>Join SkillGraph and explore your career path.</p>

        <p><?php echo htmlspecialchars($message); ?></p>

        <form method="POST" action="">

            <label>Full Name</label>
            <input type="text" name="name" required>

            <br><br>

            <label>Email Address</label>
            <input type="email" name="email" required>

            <br><br>

            <label>Password</label>
            <input type="password" name="password" minlength="8" required>

            <br><br>

            <button type="submit">Create Account</button>

        </form>

        <p>Already have an account?
            <a href="login.php">Login</a>
        </p>

    </div>

</section>

</body>
</html>
