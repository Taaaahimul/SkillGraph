
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_once "config/database.php";

$userId = $_SESSION["user_id"];
$userName = $_SESSION["user_name"];

// Total careers
$careerCount = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM careers")
)['total'];

// Total skills
$skillCount = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM skills")
)['total'];

// Assessed skills
$stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total FROM user_skills WHERE user_id = ?"
);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$assessedCount = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
)['total'];

// Average skill level
$stmt = mysqli_prepare(
    $conn,
    "SELECT AVG(current_level) AS average
     FROM user_skills WHERE user_id = ?"
);
mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);
$average = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
)['average'];

$average = $average === null ? 0 : round(($average / 5) * 100);
?>


<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | SkillGraph</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<?php include "includes/navbar.php"; ?>


<section class="career-section">

   <h1>Welcome, <?php echo htmlspecialchars($userName); ?>!</h1>
   <a href="logout.php">Logout</a>

    <p>Your personal career development dashboard.</p>

    <div class="career-grid">

        <div class="career-card">
            <h2><?php echo $careerCount; ?></h2>
            <p>Available Careers</p>
        </div>

        <div class="career-card">
            <h2><?php echo $skillCount; ?></h2>
            <p>Total Skills</p>
        </div>

        <div class="career-card">
            <h2><?php echo $assessedCount; ?></h2>
            <p>Assessed Skills</p>
        </div>

        <div class="career-card">
            <h2><?php echo $average; ?>%</h2>
            <p>Average Skill Level</p>
        </div>

    </div>

    <h2>Explore SkillGraph</h2>

    <div class="career-grid">

        <div class="career-card">
            <h3>Career Explorer</h3>
            <p>Explore different career opportunities.</p>
            <a href="pages/careers.php">Explore Careers</a>
        </div>

        <div class="career-card">
            <h3>Skill Assessment</h3>
            <p>Evaluate your current skill levels.</p>
            <a href="pages/assessment.php">Start Assessment</a>
        </div>

        <div class="career-card">
            <h3>Skill Gap Analysis</h3>
            <p>Discover your missing skills.</p>
            <a href="pages/skill-gap.php">Analyze Skills</a>
        </div>

        <div class="career-card">
            <h3>Skill Dependencies</h3>
            <p>Understand skill prerequisites.</p>
            <a href="pages/dependencies.php">View Dependencies</a>
        </div>

        <div class="career-card">
            <h3>Learning Roadmap</h3>
            <p>Follow your career learning path.</p>
            <a href="pages/roadmap.php">View Roadmap</a>
        </div>

        <div class="career-card">
            <h3>Progress Tracking</h3>
            <p>Track your skill development.</p>
            <a href="pages/progress.php">View Progress</a>
        </div>

    </div>

</section>

</body>
</html>

