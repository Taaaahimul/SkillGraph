
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/database.php";

$search = trim($_GET['search'] ?? '');

$stmt = mysqli_prepare(
    $conn,
    "SELECT * FROM careers
     WHERE career_name LIKE ?
     ORDER BY id ASC"
);

$searchTerm = "%" . $search . "%";

mysqli_stmt_bind_param($stmt, "s", $searchTerm);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Career Explorer | SkillGraph</title>

    <link rel="stylesheet" href="../assets/css/style.css">
</head>

<body>

<?php include "../includes/navbar.php"; ?>

<section class="career-section">

    <h1>Explore Your Career Path</h1>

    <!-- Career Search Form -->
    <form method="GET" action="">

        <input
            type="text"
            name="search"
            placeholder="Search careers..."
            value="<?php echo htmlspecialchars($search); ?>"
        >

        <button type="submit">Search</button>

    </form>

    <p>Discover careers and find the skills you need to succeed.</p>

    <div class="career-grid">

        <?php if (mysqli_num_rows($result) > 0): ?>

            <?php while ($career = mysqli_fetch_assoc($result)): ?>

                <?php
                $careerId = (int) $career['id'];

                $skillSql = "SELECT s.skill_name, cs.required_level
                             FROM career_skills cs
                             JOIN skills s ON cs.skill_id = s.id
                             WHERE cs.career_id = $careerId";

                $skillResult = mysqli_query($conn, $skillSql);
                ?>

                <!-- Career Card -->
                <div class="career-card">

                    <h2>
                        <?php echo htmlspecialchars($career['career_name']); ?>
                    </h2>

                    <p>
                        <?php echo htmlspecialchars($career['description']); ?>
                    </p>

                    <h4>Required Skills</h4>

                    <div class="career-skills">

                        <?php if ($skillResult && mysqli_num_rows($skillResult) > 0): ?>

                            <?php while ($skill = mysqli_fetch_assoc($skillResult)): ?>

                                <span>
                                    <?php echo htmlspecialchars($skill['skill_name']); ?>
                                </span>

                            <?php endwhile; ?>

                        <?php else: ?>

                            <p>No skills added yet.</p>

                        <?php endif; ?>

                    </div>

                    <p>Required Level: 4/5</p>

                    <a href="assessment.php" class="career-btn">
                        Explore Career
                    </a>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p>No careers found. Try another search.</p>

        <?php endif; ?>

    </div>

</section>

</body>
</html>
