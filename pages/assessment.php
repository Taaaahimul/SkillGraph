
<?php
require_once "../config/database.php";

$message = "";

if (isset($_POST['submit'])) {

    session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

$userId = $_SESSION["user_id"];

    if (isset($_POST['skills']) && is_array($_POST['skills'])) {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO user_skills (user_id, skill_id, current_level)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE current_level = VALUES(current_level)"
        );

        if ($stmt) {
            foreach ($_POST['skills'] as $skillId => $level) {

                $skillId = (int)$skillId;
                $level = (int)$level;

                if ($skillId > 0 && $level >= 0 && $level <= 5) {
                    mysqli_stmt_bind_param(
                        $stmt,
                        "iii",
                        $userId,
                        $skillId,
                        $level
                    );

                    mysqli_stmt_execute($stmt);
                }
            }

            mysqli_stmt_close($stmt);
            $message = "Your assessment has been saved successfully!";
        }
    }
}

$sql = "SELECT * FROM skills ORDER BY skill_name ASC";
$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Skill Assessment | SkillGraph</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include "../includes/navbar.php"; ?>
<section class="career-section">

    <h1>Skill Assessment</h1>

    <p>Evaluate your current skills and discover where to improve.</p>

    <?php if ($message): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <form action="" method="POST">

        <?php while ($skill = mysqli_fetch_assoc($result)): ?>

            <div class="career-card">

                <h3>
                    <?php echo htmlspecialchars($skill['skill_name']); ?>
                </h3>

                <label>Choose Your Current Level:</label>

                <select name="skills[<?php echo $skill['id']; ?>]">
                    <option value="0">No Knowledge</option>
                    <option value="1">Beginner</option>
                    <option value="2">Basic</option>
                    <option value="3">Intermediate</option>
                    <option value="4">Advanced</option>
                    <option value="5">Expert</option>
                </select>

            </div>

        <?php endwhile; ?>

        <br>

        <button type="submit" name="submit">
            Submit Assessment
        </button>

    </form>

</section>

</body>
</html>
