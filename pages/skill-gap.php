
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/database.php";

$userId = (int) $_SESSION["user_id"];

$selectedCareer = 0;
$results = null;
$careerName = "";
$totalSkills = 0;
$completedSkills = 0;
$totalGap = 0;
$averageProgress = 0;
$errorMessage = "";


// ==================================
// USER SELECTED CAREER
// ==================================

$careerStmt = mysqli_prepare(
    $conn,
    "SELECT career_id
     FROM users
     WHERE id = ?"
);

mysqli_stmt_bind_param($careerStmt, "i", $userId);
mysqli_stmt_execute($careerStmt);

$userCareerResult = mysqli_stmt_get_result($careerStmt);
$userCareer = mysqli_fetch_assoc($userCareerResult);

$userCareerId = (int)($userCareer['career_id'] ?? 0);


// ==================================
// CAREER LIST
// ==================================

$careers = mysqli_query(
    $conn,
    "SELECT id, career_name
     FROM careers
     ORDER BY career_name"
);


// ==================================
// SELECTED CAREER
// ==================================

if (isset($_GET['career_id'])) {

    $selectedCareer = (int) $_GET['career_id'];

} else {

    $selectedCareer = $userCareerId;

}


// ==================================
// SKILL GAP ANALYSIS
// ==================================

if ($selectedCareer > 0) {

    // Verify career exists

    $careerStmt = mysqli_prepare(
        $conn,
        "SELECT career_name
         FROM careers
         WHERE id = ?"
    );

    mysqli_stmt_bind_param(
        $careerStmt,
        "i",
        $selectedCareer
    );

    mysqli_stmt_execute($careerStmt);

    $careerResult = mysqli_stmt_get_result($careerStmt);
    $selectedCareerData = mysqli_fetch_assoc($careerResult);

    if ($selectedCareerData) {

        $careerName = $selectedCareerData['career_name'];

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

                ORDER BY
                    (cs.required_level - COALESCE(us.current_level, 0)) DESC,
                    s.skill_name ASC";

        $stmt = mysqli_prepare($conn, $sql);

        mysqli_stmt_bind_param(
            $stmt,
            "ii",
            $userId,
            $selectedCareer
        );

        mysqli_stmt_execute($stmt);

        $results = mysqli_stmt_get_result($stmt);

        // Calculate summary

        $summaryStmt = mysqli_prepare(
            $conn,
            "SELECT
                COUNT(*) AS total_skills,

                SUM(
                    CASE
                        WHEN COALESCE(us.current_level, 0) >= cs.required_level
                        THEN 1
                        ELSE 0
                    END
                ) AS completed_skills,

                SUM(
                    GREATEST(
                        0,
                        cs.required_level - COALESCE(us.current_level, 0)
                    )
                ) AS total_gap,

                AVG(
                    CASE
                        WHEN cs.required_level > 0
                        THEN LEAST(
                            100,
                            COALESCE(us.current_level, 0) * 100.0 / cs.required_level
                        )
                        ELSE 100
                    END
                ) AS average_progress

            FROM career_skills cs

            LEFT JOIN user_skills us
                ON us.skill_id = cs.skill_id
                AND us.user_id = ?

            WHERE cs.career_id = ?"
        );

        mysqli_stmt_bind_param(
            $summaryStmt,
            "ii",
            $userId,
            $selectedCareer
        );

        mysqli_stmt_execute($summaryStmt);

        $summaryResult = mysqli_stmt_get_result($summaryStmt);
        $summary = mysqli_fetch_assoc($summaryResult);

        $totalSkills = (int)($summary['total_skills'] ?? 0);
        $completedSkills = (int)($summary['completed_skills'] ?? 0);
        $totalGap = (int)($summary['total_gap'] ?? 0);
        $averageProgress = round((float)($summary['average_progress'] ?? 0));

    } else {

        $errorMessage = "The selected career could not be found.";

    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Skill Gap Analysis | SkillGraph</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        .gap-page-container {
            max-width: 1100px;
            margin: 40px auto;
            padding: 20px;
        }

        .gap-header {
            margin-bottom: 30px;
        }

        .gap-header h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .gap-form {
            background: #ffffff;
            padding: 25px;
            border-radius: 14px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .gap-form select {
            width: 100%;
            padding: 12px;
            margin: 12px 0;
            border: 1px solid #dbe2ea;
            border-radius: 8px;
        }

        .gap-form button {
            padding: 12px 22px;
            border: none;
            border-radius: 8px;
            background: #2563eb;
            color: white;
            cursor: pointer;
        }

        .gap-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 18px;
            margin-bottom: 30px;
        }

        .gap-summary-card {
            background: #ffffff;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .gap-summary-card h3 {
            font-size: 14px;
            color: #64748b;
            margin-bottom: 10px;
        }

        .gap-summary-card h2 {
            font-size: 28px;
            color: #1e293b;
        }

        .gap-results-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
            gap: 20px;
        }

        .gap-result-card {
            background: #ffffff;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .gap-result-card h3 {
            margin-bottom: 15px;
            color: #1e293b;
        }

        .gap-result-card p {
            margin: 8px 0;
            color: #475569;
        }

        .gap-bar {
            width: 100%;
            height: 9px;
            background: #e2e8f0;
            border-radius: 20px;
            overflow: hidden;
            margin: 15px 0;
        }

        .gap-progress {
            height: 100%;
            background: #2563eb;
            border-radius: 20px;
        }

        .gap-status {
            display: inline-block;
            margin-top: 8px;
            font-size: 13px;
            font-weight: 600;
        }

        .gap-completed {
            color: #15803d;
        }

        .gap-pending {
            color: #d97706;
        }

        .gap-empty {
            background: #ffffff;
            padding: 30px;
            border-radius: 12px;
            text-align: center;
        }

        .gap-error {
            color: #dc2626;
            padding: 15px;
            background: #fee2e2;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        @media (max-width: 600px) {
            .gap-page-container {
                padding: 15px;
            }

            .gap-header h1 {
                font-size: 26px;
            }
        }

    </style>

</head>

<body>

<?php include "../includes/navbar.php"; ?>

<main class="gap-page-container">

    <!-- HEADER -->

    <section class="gap-header">

        <h1>Skill Gap Analysis</h1>

        <p>
            Discover which skills you need to improve
            to achieve your target career.
        </p>

    </section>


    <!-- CAREER SELECTION -->

    <section class="gap-form">

        <form method="GET">

            <label for="career_id">
                <strong>Select Your Target Career:</strong>
            </label>

            <select name="career_id" id="career_id" required>

                <option value="">
                    Choose a Career
                </option>

                <?php while ($career = mysqli_fetch_assoc($careers)): ?>

                    <option
                        value="<?php echo (int)$career['id']; ?>"
                        <?php echo ($selectedCareer == $career['id']) ? 'selected' : ''; ?>
                    >
                        <?php echo htmlspecialchars($career['career_name']); ?>
                    </option>

                <?php endwhile; ?>

            </select>

            <button type="submit">
                Analyze Skills
            </button>

        </form>

    </section>


    <!-- ERROR MESSAGE -->

    <?php if ($errorMessage !== ""): ?>

        <div class="gap-error">
            <?php echo htmlspecialchars($errorMessage); ?>
        </div>

    <?php endif; ?>


    <!-- ANALYSIS RESULTS -->

    <?php if ($results !== null): ?>

        <section>

            <h2>
                Analysis Results:
                <?php echo htmlspecialchars($careerName); ?>
            </h2>

            <?php if ($totalSkills > 0): ?>

                <!-- SUMMARY -->

                <div class="gap-summary">

                    <div class="gap-summary-card">

                        <h3>Total Required Skills</h3>

                        <h2><?php echo $totalSkills; ?></h2>

                    </div>

                    <div class="gap-summary-card">

                        <h3>Completed Skills</h3>

                        <h2><?php echo $completedSkills; ?></h2>

                    </div>

                    <div class="gap-summary-card">

                        <h3>Remaining Skill Levels</h3>

                        <h2><?php echo $totalGap; ?></h2>

                    </div>

                    <div class="gap-summary-card">

                        <h3>Overall Skill Progress</h3>

                        <h2><?php echo $averageProgress; ?>%</h2>

                    </div>

                </div>


                <!-- OVERALL PROGRESS -->

                <div class="gap-summary-card" style="margin-bottom: 30px;">

                    <h3>Your Overall Career Skill Progress</h3>

                    <div class="gap-bar">

                        <div
                            class="gap-progress"
                            style="width: <?php echo $averageProgress; ?>%;">
                        </div>

                    </div>

                    <strong>
                        <?php echo $averageProgress; ?>% Completed
                    </strong>

                </div>


                <!-- INDIVIDUAL SKILLS -->

                <div class="gap-results-grid">

                    <?php while ($skill = mysqli_fetch_assoc($results)): ?>

                        <?php

                        $current = (int)$skill['current_level'];
                        $required = (int)$skill['required_level'];

                        $gap = max(0, $required - $current);

                        $percentage = $required > 0
                            ? min(100, round(($current / $required) * 100))
                            : 100;

                        ?>

                        <div class="gap-result-card">

                            <h3>
                                <?php echo htmlspecialchars($skill['skill_name']); ?>
                            </h3>

                            <p>
                                Current Level:
                                <strong><?php echo $current; ?>/5</strong>
                            </p>

                            <p>
                                Required Level:
                                <strong><?php echo $required; ?>/5</strong>
                            </p>

                            <p>
                                Skill Gap:
                                <strong><?php echo $gap; ?></strong>
                            </p>

                            <div class="gap-bar">

                                <div
                                    class="gap-progress"
                                    style="width: <?php echo $percentage; ?>%;">
                                </div>

                            </div>

                            <span class="gap-status <?php echo $gap === 0 ? 'gap-completed' : 'gap-pending'; ?>">

                                <?php

                                echo $gap === 0
                                    ? "Requirement Achieved"
                                    : $gap . " Level(s) Remaining";

                                ?>

                            </span>

                        </div>

                    <?php endwhile; ?>

                </div>

            <?php else: ?>

                <div class="gap-empty">

                    <h3>No Skill Requirements Found</h3>

                    <p>
                        No required skills have been added for this career yet.
                    </p>

                </div>

            <?php endif; ?>

        </section>

    <?php endif; ?>

</main>

</body>
</html>
