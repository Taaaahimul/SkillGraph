
<<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/database.php";

$userId = $_SESSION["user_id"];
$selectedCareer = 0;
$results = null;

if (isset($_GET['career_id'])) {
    $selectedCareer = (int) $_GET['career_id'];

    $sql = "SELECT
                s.skill_name,
                cs.required_level,
                COALESCE(us.current_level, 0) AS current_level
            FROM career_skills cs
            JOIN skills s ON cs.skill_id = s.id
            LEFT JOIN user_skills us
                ON us.skill_id = s.id
                AND us.user_id = ?
            WHERE cs.career_id = ?";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $userId,
        $selectedCareer
    );

    mysqli_stmt_execute($stmt);
    $results = mysqli_stmt_get_result($stmt);
}

$careers = mysqli_query(
    $conn,
    "SELECT * FROM careers ORDER BY career_name"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Skill Gap Analysis | SkillGraph</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include "../includes/navbar.php"; ?>
<section class="career-section">

    <h1>Skill Gap Analysis</h1>

    <p>Discover which skills you need to improve for your career.</p>

    <form method="GET">

        <label>Select Your Target Career:</label>

        <select name="career_id" required>

            <option value="">Choose a Career</option>

            <?php while ($career = mysqli_fetch_assoc($careers)): ?>

                <option
                    value="<?php echo $career['id']; ?>"
                    <?php echo ($selectedCareer == $career['id']) ? 'selected' : ''; ?>
                >
                    <?php echo htmlspecialchars($career['career_name']); ?>
                </option>

            <?php endwhile; ?>

        </select>

        <button type="submit">Analyze Skills</button>

    </form>

    <?php if ($results !== null): ?>

        <h2>Analysis Results</h2>

        <?php if (mysqli_num_rows($results) > 0): ?>

            <?php while ($skill = mysqli_fetch_assoc($results)): ?>

                <?php
                $current = (int) $skill['current_level'];
                $required = (int) $skill['required_level'];

                $gap = max(0, $required - $current);

                $percentage = $required > 0
                    ? min(100, ($current / $required) * 100)
                    : 100;
                ?>

                <div class="career-card">

                    <h3>
                        <?php echo htmlspecialchars($skill['skill_name']); ?>
                    </h3>

                    <p>
                        Current Level: <?php echo $current; ?>/5
                    </p>

                    <p>
                        Required Level: <?php echo $required; ?>/5
                    </p>

                    <p>
                        Skill Gap: <?php echo $gap; ?>
                    </p>

                    <div class="gap-bar">
                        <div class="gap-progress"
                             style="width: <?php echo $percentage; ?>%">
                        </div>
                    </div>

                    <p>
                        <?php
                        echo $gap == 0
                            ? "Skill Requirement Completed!"
                            : "You need to improve this skill.";
                        ?>
                    </p>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p>No skill requirements found for this career.</p>

        <?php endif; ?>

    <?php endif; ?>

</section>

</body>
</html>
