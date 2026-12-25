```php
<?php
session_start();

require_once "../config/database.php";

// Check login
if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

$userId = $_SESSION["user_id"];
$message = "";

// Get available careers
$careers = mysqli_query(
    $conn,
    "SELECT id, career_name FROM careers ORDER BY career_name ASC"
);

// Get previously selected career
$careerStmt = mysqli_prepare(
    $conn,
    "SELECT career_id FROM users WHERE id = ?"
);

mysqli_stmt_bind_param($careerStmt, "i", $userId);
mysqli_stmt_execute($careerStmt);

$careerResult = mysqli_stmt_get_result($careerStmt);
$userCareer = mysqli_fetch_assoc($careerResult);

$selectedCareer = $userCareer['career_id'] ?? '';

// Handle form submission
if (isset($_POST['submit'])) {

    // Save selected career
    $careerId = isset($_POST['career_id'])
        ? (int) $_POST['career_id']
        : 0;

    // Validate career exists
    $checkCareer = mysqli_prepare(
        $conn,
        "SELECT id FROM careers WHERE id = ?"
    );

    mysqli_stmt_bind_param($checkCareer, "i", $careerId);
    mysqli_stmt_execute($checkCareer);

    $checkResult = mysqli_stmt_get_result($checkCareer);

    if (mysqli_num_rows($checkResult) > 0) {

        $updateCareer = mysqli_prepare(
            $conn,
            "UPDATE users SET career_id = ? WHERE id = ?"
        );

        mysqli_stmt_bind_param(
            $updateCareer,
            "ii",
            $careerId,
            $userId
        );

        mysqli_stmt_execute($updateCareer);

        $selectedCareer = $careerId;
    }

    // Save skill assessment
    if (isset($_POST['skills']) && is_array($_POST['skills'])) {

        $stmt = mysqli_prepare(
            $conn,
            "INSERT INTO user_skills
            (user_id, skill_id, current_level)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE
            current_level = VALUES(current_level)"
        );

        if ($stmt) {

            foreach ($_POST['skills'] as $skillId => $level) {

                $skillId = (int) $skillId;
                $level = (int) $level;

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
        }
    }

    $message = "Your career and skill assessment have been saved successfully!";
}

// Get all skills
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

    <p>Choose your career goal and evaluate your current skills.</p>

    <?php if ($message): ?>
        <p><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <form action="" method="POST">

        <!-- Career Selection -->

        <div class="career-card">

            <h3>Select Your Target Career</h3>

            <label for="career_id">Choose Your Career:</label>

            <select name="career_id" id="career_id" required>

                <option value="">Select a Career</option>

                <?php while ($career = mysqli_fetch_assoc($careers)): ?>

                    <option
                        value="<?php echo (int) $career['id']; ?>"
                        <?php echo ((string)$selectedCareer === (string)$career['id']) ? 'selected' : ''; ?>
                    >
                        <?php echo htmlspecialchars($career['career_name']); ?>
                    </option>

                <?php endwhile; ?>

            </select>

        </div>

        <!-- Skill Assessment -->

        <h2>Evaluate Your Skills</h2>

        <?php while ($skill = mysqli_fetch_assoc($result)): ?>

            <div class="career-card">

                <h3>
                    <?php echo htmlspecialchars($skill['skill_name']); ?>
                </h3>

                <label>Choose Your Current Level:</label>

                <select name="skills[<?php echo (int)$skill['id']; ?>]">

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
            Save Career & Assessment
        </button>

    </form>

</section>

</body>
</html>
```