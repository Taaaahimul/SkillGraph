
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/database.php";

$userId = (int) $_SESSION["user_id"];


// ==================================
// INITIAL VARIABLES
// ==================================

$careerId = 0;
$careerName = "";

$roadmapItems = [];
$roadmapError = "";
$errorMessage = "";

$totalSkills = 0;
$completedSkills = 0;
$inProgressSkills = 0;
$notStartedSkills = 0;
$totalGap = 0;
$overallProgress = 0;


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
// SELECT CAREER
// ==================================

if (isset($_GET['career_id'])) {

    $careerId = (int)$_GET['career_id'];

} else {

    $careerId = $userCareerId;

}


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
// GENERATE LEARNING ROADMAP
// ==================================

if ($careerId > 0 && $errorMessage === "") {

    // Get career skills and user levels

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

    $skills = [];

    while ($row = mysqli_fetch_assoc($result)) {

        $skills[(int)$row['id']] = $row;

    }


    // ==================================
    // GET SKILL DEPENDENCIES
    // ==================================

    $dependencySql = "SELECT
                          skill_id,
                          prerequisite_skill_id
                      FROM skill_dependencies";

    $dependencyResult = mysqli_query(
        $conn,
        $dependencySql
    );

    $dependencies = [];

    while ($dependency = mysqli_fetch_assoc($dependencyResult)) {

        $skillId = (int)$dependency['skill_id'];

        $prerequisiteId = (int)$dependency['prerequisite_skill_id'];

        if (
            isset($skills[$skillId]) &&
            isset($skills[$prerequisiteId])
        ) {

            $dependencies[$skillId][] = $prerequisiteId;

        }

    }


    // ==================================
    // TOPOLOGICAL SORTING
    // ==================================

    $visited = [];
    $visiting = [];
    $orderedIds = [];

    $visitSkill = function ($id) use (
        &$visitSkill,
        &$visited,
        &$visiting,
        &$orderedIds,
        &$dependencies,
        &$roadmapError
    ) {

        if (isset($visited[$id])) {
            return;
        }

        if (isset($visiting[$id])) {

            $roadmapError = "Circular dependency detected. Please check your skill dependencies.";

            return;
        }

        $visiting[$id] = true;

        if (isset($dependencies[$id])) {

            foreach ($dependencies[$id] as $prerequisiteId) {

                $visitSkill($prerequisiteId);

                if ($roadmapError !== "") {
                    return;
                }

            }

        }

        unset($visiting[$id]);

        $visited[$id] = true;

        $orderedIds[] = $id;

    };


    foreach ($skills as $id => $skill) {

        $visitSkill($id);

        if ($roadmapError !== "") {
            break;
        }

    }


    // ==================================
    // BUILD ROADMAP ITEMS
    // ==================================

    if ($roadmapError === "") {

        foreach ($orderedIds as $id) {

            $item = $skills[$id];

            $prerequisiteNames = [];

            if (isset($dependencies[$id])) {

                foreach ($dependencies[$id] as $prerequisiteId) {

                    $prerequisiteNames[] =
                        $skills[$prerequisiteId]['skill_name'];

                }

            }

            $item['prerequisite'] = $prerequisiteNames;

            $level = (int)$item['current_level'];

            $required = (int)$item['required_level'];

            $gap = max(0, $required - $level);

            $item['gap'] = $gap;

            // Determine learning status

            if ($level >= $required) {

                $item['status'] = "Completed";

            } elseif ($level === 0) {

                $item['status'] = "Not Started";

            } elseif ($level <= 2) {

                $item['status'] = "Beginner";

            } else {

                $item['status'] = "In Progress";

            }

            // Individual progress percentage

            $item['percentage'] = $required > 0
                ? min(100, round(($level / $required) * 100))
                : 100;

            $roadmapItems[] = $item;

        }


        // ==================================
        // CALCULATE ROADMAP PROGRESS
        // ==================================

        $totalSkills = count($roadmapItems);

        foreach ($roadmapItems as $item) {

            if ($item['status'] === "Completed") {

                $completedSkills++;

            } elseif (
                $item['status'] === "Beginner" ||
                $item['status'] === "In Progress"
            ) {

                $inProgressSkills++;

            } else {

                $notStartedSkills++;

            }

            $totalGap += (int)$item['gap'];

        }


        // Overall progress based on required levels

        if ($totalSkills > 0) {

            $totalRequiredLevels = 0;
            $totalCurrentLevels = 0;

            foreach ($roadmapItems as $item) {

                $totalRequiredLevels += (int)$item['required_level'];

                $totalCurrentLevels += min(
                    (int)$item['current_level'],
                    (int)$item['required_level']
                );

            }

            $overallProgress = $totalRequiredLevels > 0
                ? round(
                    ($totalCurrentLevels / $totalRequiredLevels) * 100
                )
                : 100;

        }

    }

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Learning Roadmap | SkillGraph</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        .roadmap-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }

        .summary-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.07);
            text-align: center;
        }

        .summary-card h3 {
            font-size: 28px;
            color: #173b68;
            margin-bottom: 8px;
        }

        .summary-card p {
            color: #555;
        }

        .progress-container {
            background: white;
            padding: 25px;
            margin: 25px 0;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.07);
        }

        .progress-bar {
            width: 100%;
            height: 16px;
            background: #e5e7eb;
            border-radius: 20px;
            overflow: hidden;
            margin-top: 15px;
        }

        .progress-fill {
            height: 100%;
            background: #2563eb;
            border-radius: 20px;
            transition: width 0.4s ease;
        }

        .progress-percentage {
            font-size: 30px;
            font-weight: bold;
            color: #173b68;
        }

        .roadmap-card {
            margin-bottom: 20px;
        }

        .roadmap-status {
            font-weight: bold;
            color: #2563eb;
        }

        .roadmap-step {
            display: inline-block;
            background: #eff6ff;
            color: #2563eb;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .roadmap-error {
            padding: 18px;
            background: #fee2e2;
            color: #b91c1c;
            border-radius: 10px;
            margin: 20px 0;
        }

        .roadmap-empty {
            padding: 25px;
            background: white;
            border-radius: 12px;
            text-align: center;
            margin-top: 25px;
        }

        .roadmap-form {
            margin-top: 25px;
            margin-bottom: 25px;
        }

        .roadmap-card .progress-bar {
            height: 9px;
        }

        @media (max-width: 600px) {

            .roadmap-summary {
                grid-template-columns: 1fr 1fr;
            }

        }

    </style>

</head>

<body>

<?php include "../includes/navbar.php"; ?>

<main class="career-section">

    <!-- HEADER -->

    <h1>Your Learning Roadmap</h1>

    <p>
        Follow a structured learning path to develop
        the skills required for your career.
    </p>


    <!-- CAREER SELECTION -->

    <form method="GET" class="roadmap-form">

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
            Generate Roadmap
        </button>

    </form>


    <!-- ERROR MESSAGE -->

    <?php if ($errorMessage !== ""): ?>

        <div class="roadmap-error">
            <?php echo htmlspecialchars($errorMessage); ?>
        </div>

    <?php endif; ?>


    <!-- ROADMAP RESULTS -->

    <?php if ($careerId > 0 && $errorMessage === ""): ?>

        <?php if ($roadmapError !== ""): ?>

            <div class="roadmap-error">

                <h3>Roadmap Generation Failed</h3>

                <p>
                    <?php echo htmlspecialchars($roadmapError); ?>
                </p>

            </div>

        <?php elseif ($totalSkills > 0): ?>

            <h2>
                Learning Roadmap:
                <?php echo htmlspecialchars($careerName); ?>
            </h2>


            <!-- PROGRESS SUMMARY -->

            <div class="roadmap-summary">

                <div class="summary-card">

                    <h3><?php echo $totalSkills; ?></h3>

                    <p>Total Skills</p>

                </div>

                <div class="summary-card">

                    <h3><?php echo $completedSkills; ?></h3>

                    <p>Completed</p>

                </div>

                <div class="summary-card">

                    <h3><?php echo $inProgressSkills; ?></h3>

                    <p>Beginner / In Progress</p>

                </div>

                <div class="summary-card">

                    <h3><?php echo $notStartedSkills; ?></h3>

                    <p>Not Started</p>

                </div>

                <div class="summary-card">

                    <h3><?php echo $totalGap; ?></h3>

                    <p>Remaining Skill Levels</p>

                </div>

            </div>


            <!-- OVERALL PROGRESS -->

            <div class="progress-container">

                <h3>Overall Career Skill Progress</h3>

                <p class="progress-percentage">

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
                    career skills have reached their required level.
                </p>

            </div>


            <!-- PERSONALIZED LEARNING STEPS -->

            <h2>Personalized Learning Steps</h2>

            <p>
                Skills are arranged according to their prerequisite dependencies.
            </p>

            <?php $step = 1; ?>

            <?php foreach ($roadmapItems as $item): ?>

                <div class="career-card roadmap-card">

                    <span class="roadmap-step">
                        STEP <?php echo $step; ?>
                    </span>

                    <h3>
                        <?php echo htmlspecialchars($item['skill_name']); ?>
                    </h3>

                    <p>
                        Required Level:
                        <strong>
                            <?php echo (int)$item['required_level']; ?>/5
                        </strong>
                    </p>

                    <p>
                        Your Current Level:
                        <strong>
                            <?php echo (int)$item['current_level']; ?>/5
                        </strong>
                    </p>

                    <p>
                        Skill Gap:
                        <strong>
                            <?php echo (int)$item['gap']; ?>
                        </strong>
                    </p>

                    <p>
                        Learning Status:

                        <strong class="roadmap-status">
                            <?php echo htmlspecialchars($item['status']); ?>
                        </strong>

                    </p>

                    <div class="progress-bar">

                        <div
                            class="progress-fill"
                            style="width: <?php echo $item['percentage']; ?>%;">
                        </div>

                    </div>

                    <p>
                        Individual Progress:
                        <?php echo $item['percentage']; ?>%
                    </p>

                    <p>
                        Prerequisite:

                        <?php

                        echo htmlspecialchars(
                            count($item['prerequisite']) > 0
                                ? implode(", ", $item['prerequisite'])
                                : "No prerequisite"
                        );

                        ?>

                    </p>

                </div>

                <?php $step++; ?>

            <?php endforeach; ?>


        <?php else: ?>

            <div class="roadmap-empty">

                <h3>No Roadmap Skills Found</h3>

                <p>
                    No required skills have been added for this career yet.
                </p>

                <a href="careers.php">
                    Explore Careers →
                </a>

            </div>

        <?php endif; ?>

    <?php endif; ?>

</main>

</body>
</html>
