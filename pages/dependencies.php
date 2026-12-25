<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/database.php";

$userId = $_SESSION["user_id"];
$sql = "SELECT
            s.skill_name AS skill,
            p.skill_name AS prerequisite
        FROM skill_dependencies d
        JOIN skills s ON d.skill_id = s.id
        JOIN skills p ON d.prerequisite_skill_id = p.id
        ORDER BY s.skill_name";

$result = mysqli_query($conn, $sql);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Skill Dependencies | SkillGraph</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include "../includes/navbar.php"; ?>
<section class="career-section">

    <h1>Skill Dependency Explorer</h1>

    <p>Understand which skills you should learn first.</p>

    <div class="dependency-container">

        <?php if (mysqli_num_rows($result) > 0): ?>

            <?php while ($row = mysqli_fetch_assoc($result)): ?>

                <div class="dependency-card">

                    <div class="dependency-skill">
                        <?php echo htmlspecialchars($row['prerequisite']); ?>
                    </div>

                    <div class="dependency-arrow">
                        <span>↓</span>
                        <small>Learn first</small>
                    </div>

                    <div class="dependency-skill target">
                        <?php echo htmlspecialchars($row['skill']); ?>
                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p>No dependencies found.</p>

        <?php endif; ?>

    </div>

</section>

</body>
</html>
