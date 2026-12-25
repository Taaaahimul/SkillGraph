
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/database.php";

$userId = (int)$_SESSION["user_id"];


// ==================================
// INITIAL VARIABLES
// ==================================

$careerId = 0;
$careerName = "";
$errorMessage = "";

$progressItems = [];

$totalSkills = 0;
$completedSkills = 0;
$inProgressSkills = 0;
$notStartedSkills = 0;

$totalRequiredLevels = 0;
$totalCurrentLevels = 0;
$totalGap = 0;

$overallProgress = 0;


// ==================================
// GET USER SELECTED CAREER
// ==================================

$userStmt = mysqli_prepare(
    $conn,
    "SELECT career_id
     FROM users
     WHERE id = ?"
);

mysqli_stmt_bind_param($userStmt, "i", $userId);
mysqli_stmt_execute($userStmt);

$userResult = mysqli_stmt_get_result($userStmt);
$userData = mysqli_fetch_assoc($userResult);

$userCareerId = (int)($userData['career_id'] ?? 0);


// ==================================
// CAREER SELECTION
// ==================================

if (isset($_GET['career_id'])) {

    $careerId = (int)$_GET['career_id'];

} else {

    $careerId = $userCareerId;

}


// ==================================
// GET CAREER LIST
// ==================================

$careers = mysqli_query(
    $conn,
    "SELECT id, career_name
     FROM careers
     ORDER BY career_name"
);


// ==================================
// CAREER VALIDATION
// ==================================

if ($careerId > 0) {

    $careerStmt = mysqli_prepare(
        $conn,
        "SELECT career_name
         FROM careers
         WHERE id = ?"
    );

    mysqli_stmt_bind_param(
        $careerStmt,
        "i",
        $careerId
    );

    mysqli_stmt_execute($careerStmt);

    $careerResult = mysqli_stmt_get_result($careerStmt);
    $careerData = mysqli_fetch_assoc($careerResult);

    if ($careerData) {

        $careerName = $careerData['career_name'];

    } else {

        $errorMessage = "Selected career was not found.";
        $careerId = 0;

    }

}


// ==================================
// GET CAREER SKILL PROGRESS
// ==================================

if ($careerId > 0 && $errorMessage === "") {

    $sql = "SELECT
                s.id,
                s.skill_name,
                cs.required_level,
                COALESCE(us.current_level, 0) AS current_level

            FROM career_skills cs

            INNER JOIN skills s
                ON cs.skill_id = s.id

            LEFT JOIN user_skills us
                ON us.skill_id = s.id
                AND us.user_id = ?

            WHERE cs.career_id = ?

            ORDER BY s.skill_name ASC";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $userId,
        $careerId
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);


    // ==================================
    // PROCESS SKILL PROGRESS
    // ==================================

    while ($skill = mysqli_fetch_assoc($result)) {

        $level = (int)$skill['current_level'];
        $requiredLevel = (int)$skill['required_level'];

        // Calculate remaining skill levels

        $gap = max(0, $requiredLevel - $level);

        // Calculate individual progress

        $percentage = $requiredLevel > 0
            ? min(100, round(($level / $requiredLevel) * 100))
            : 100;


        // Determine status

        if ($level >= $requiredLevel) {

            $status = "Completed";

            $completedSkills++;

        } elseif ($level === 0) {

            $status = "Not Started";

            $notStartedSkills++;

        } elseif ($level <= 2) {

            $status = "Beginner";

            $inProgressSkills++;

        } else {

            $status = "In Progress";

            $inProgressSkills++;

        }


        // Store processed information

        $skill['current_level'] = $level;
        $skill['required_level'] = $requiredLevel;
        $skill['gap'] = $gap;
        $skill['percentage'] = $percentage;
        $skill['status'] = $status;

        $progressItems[] = $skill;


        // Update summary values

        $totalSkills++;

        $totalRequiredLevels += $requiredLevel;

        $totalCurrentLevels += min($level, $requiredLevel);

        $totalGap += $gap;

    }


    // ==================================
    // CALCULATE OVERALL PROGRESS
    // ==================================

    if ($totalRequiredLevels > 0) {

        $overallProgress = round(
            ($totalCurrentLevels / $totalRequiredLevels) * 100
        );

    } elseif ($totalSkills > 0) {

        $overallProgress = 100;

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Progress Tracking | SkillGraph</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        .progress-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }

        .progress-summary-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 3px 12px rgba(0,0,0,0.07);
        }

        .progress-summary-card h3 {
            font-size: 28px;
            color: #173b68;
            margin-bottom: 8px;
        }

        .progress-summary-card p {
            color: #555;
        }

        .overall-progress-card {
            background: white;
            padding: 25px;
            margin: 25px 0;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.07);
        }

        .overall-progress-percentage {
            font-size: 36px;
            font-weight: bold;
            color: #173b68;
            margin: 10px 0;
        }

        .progress-bar {
            width: 100%;
            height: 14px;
            background: #e5e7eb;
            border-radius: 20px;
            overflow: hidden;
            margin: 12px 0;
        }

        .progress-fill {
            height: 100%;
            background: #2563eb;
            border-radius: 20px;
            transition: width 0.4s ease;
        }

        .skill-progress-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.07);
        }

        .skill-progress-card h3 {
            color: #173b68;
            margin-bottom: 12px;
        }

        .skill-progress-details {
            line-height: 1.8;
            color: #555;
        }

        .skill-progress-status {
            font-weight: bold;
            color: #2563eb;
        }

        .progress-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
            margin: 25px 0;
        }

        .progress-form {
            margin: 25px 0;
        }

        .progress-error {
            background: #fee2e2;
            color: #b91c1c;
            padding: 18px;
            border-radius: 10px;
            margin: 20px 0;
        }

        .progress-empty {
            background: white;
            padding: 30px;
            text-align: center;
            border-radius: 12px;
            margin-top: 25px;
        }

        @media (max-width: 600px) {

            .progress-grid {
                grid-template-columns: 1fr;
            }

            .progress-summary {
                grid-template-columns: 1fr 1fr;
            }

        }

    </style>

</head>

<body>

<?php include "../includes/navbar.php"; ?>

<main class="career-section">

    <!-- PAGE HEADER -->

    <h1>My Learning Progress</h1>

    <p>
        Track your skill development and monitor
        your progress toward your target career.
    </p>


    <!-- CAREER SELECTION -->

    <form method="GET" class="progress-form">

        <label for="career_id">
            <strong>Select Target Career:</strong>
        </label>

        <select name="career_id" id="career_id" required>

            <option value="">
                Choose a Career
            </option>

            <?php while ($career = mysqli_fetch_assoc($careers)): ?>

                <option
                    value="<?php echo (int)$career['id']; ?>"
                    <?php echo ($careerId == $career['id']) ? 'selected' : ''; ?>
                >

                    <?php echo htmlspecialchars($career['career_name']); ?>

                </option>

            <?php endwhile; ?>

        </select>

        <button type="submit">
            View Progress
        </button>

    </form>


    <!-- ERROR MESSAGE -->

    <?php if ($errorMessage !== ""): ?>

        <div class="progress-error">

            <?php echo htmlspecialchars($errorMessage); ?>

        </div>

    <?php endif; ?>


    <!-- PROGRESS RESULTS -->

    <?php if ($careerId > 0 && $errorMessage === ""): ?>

        <h2>
            Progress for
            <?php echo htmlspecialchars($careerName); ?>
        </h2>


        <?php if ($totalSkills > 0): ?>


            <!-- SUMMARY CARDS -->

            <div class="progress-summary">

                <div class="progress-summary-card">

                    <h3><?php echo $totalSkills; ?></h3>

                    <p>Total Required Skills</p>

                </div>

                <div class="progress-summary-card">

                    <h3><?php echo $completedSkills; ?></h3>

                    <p>Completed</p>

                </div>

                <div class="progress-summary-card">

                    <h3><?php echo $inProgressSkills; ?></h3>

                    <p>Beginner / In Progress</p>

                </div>

                <div class="progress-summary-card">

                    <h3><?php echo $notStartedSkills; ?></h3>

                    <p>Not Started</p>

                </div>

                <div class="progress-summary-card">

                    <h3><?php echo $totalGap; ?></h3>

                    <p>Remaining Skill Levels</p>

                </div>

            </div>


            <!-- OVERALL PROGRESS -->

            <div class="overall-progress-card">

                <h2>Overall Career Progress</h2>

                <p class="overall-progress-percentage">

                    <?php echo $overallProgress; ?>%

                </p>

                <div
                    class="progress-bar"
                    role="progressbar"
                    aria-valuenow="<?php echo $overallProgress; ?>"
                    aria-valuemin="0"
                    aria-valuemax="100"
                >

                    <div
                        class="progress-fill"
                        style="width: <?php echo $overallProgress; ?>%;">
                    </div>

                </div>

                <p>
                    <?php echo $completedSkills; ?>
                    out of
                    <?php echo $totalSkills; ?>
                    skills have reached their required level.
                </p>

                <p>
                    Remaining skill levels:
                    <strong><?php echo $totalGap; ?></strong>
                </p>

            </div>


            <!-- INDIVIDUAL SKILL PROGRESS -->

            <h2>Individual Skill Progress</h2>

            <p>
                Your current progress for each required career skill.
            </p>

            <div class="progress-grid">

                <?php foreach ($progressItems as $skill): ?>

                    <div class="skill-progress-card">

                        <h3>
                            <?php echo htmlspecialchars($skill['skill_name']); ?>
                        </h3>

                        <div class="skill-progress-details">

                            <p>
                                Current Level:
                                <strong>
                                    <?php echo $skill['current_level']; ?>/5
                                </strong>
                            </p>

                            <p>
                                Required Level:
                                <strong>
                                    <?php echo $skill['required_level']; ?>/5
                                </strong>
                            </p>

                            <p>
                                Remaining Levels:
                                <strong>
                                    <?php echo $skill['gap']; ?>
                                </strong>
                            </p>

                            <p>
                                Status:

                                <span class="skill-progress-status">
                                    <?php echo htmlspecialchars($skill['status']); ?>
                                </span>
                            </p>

                        </div>

                        <div
                            class="progress-bar"
                            role="progressbar"
                            aria-valuenow="<?php echo $skill['percentage']; ?>"
                            aria-valuemin="0"
                            aria-valuemax="100"
                        >

                            <div
                                class="progress-fill"
                                style="width: <?php echo $skill['percentage']; ?>%;">
                            </div>

                        </div>

                        <p>
                            <strong>
                                <?php echo $skill['percentage']; ?>% Completed
                            </strong>
                        </p>

                    </div>

                <?php endforeach; ?>

            </div>


        <?php else: ?>

            <div class="progress-empty">

                <h3>No Career Skills Found</h3>

                <p>
                    No required skills have been added
                    for this career yet.
                </p>

                <a href="careers.php">
                    Explore Careers
                </a>

            </div>

        <?php endif; ?>

    <?php endif; ?>

</main>

</body>
</html>
