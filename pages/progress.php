
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/database.php";

$userId = $_SESSION["user_id"];

$sql = "SELECT
            s.id,
            s.skill_name,
            COALESCE(us.current_level, 0) AS current_level
        FROM skills s
        LEFT JOIN user_skills us
            ON s.id = us.skill_id
            AND us.user_id = ?
        ORDER BY s.skill_name";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Progress Tracking | SkillGraph</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include "../includes/navbar.php"; ?>
<section class="career-section">

    <h1>My Learning Progress</h1>

    <p>Track your current skill development levels.</p>

    <?php
    $totalSkills = 0;
    $totalProgress = 0;
    ?>

    <div class="career-grid">

        <?php while ($skill = mysqli_fetch_assoc($result)): ?>

            <?php
            $level = (int)$skill['current_level'];
            $percentage = ($level / 5) * 100;

            $totalSkills++;
            $totalProgress += $percentage;
            ?>

            <div class="career-card">

                <h3>
                    <?php echo htmlspecialchars($skill['skill_name']); ?>
                </h3>

                <p>
                    Current Level: <?php echo $level; ?>/5
                </p>

                <div class="gap-bar">
                    <div class="gap-progress"
                         style="width: <?php echo $percentage; ?>%">
                    </div>
                </div>

                <p><?php echo $percentage; ?>% Completed</p>

            </div>

        <?php endwhile; ?>

    </div>

    <?php
    $overallProgress = $totalSkills > 0
        ? round($totalProgress / $totalSkills)
        : 0;
    ?>

    <div class="career-card">
        <h2>Overall Skill Progress</h2>
        <h1><?php echo $overallProgress; ?>%</h1>
        <p>Based on your current assessment levels.</p>
    </div>

</section>

</body>
</html>
