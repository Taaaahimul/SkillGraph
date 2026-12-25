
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

$dependencies = [];
$errorMessage = "";

$totalDependencies = 0;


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
// GET CAREER DEPENDENCIES
// ==================================

if ($careerId > 0 && $errorMessage === "") {

    $sql = "SELECT
                target.id AS skill_id,
                target.skill_name AS skill,

                prerequisite.id AS prerequisite_id,
                prerequisite.skill_name AS prerequisite,

                COALESCE(target_user.current_level, 0)
                    AS current_level,

                COALESCE(prerequisite_user.current_level, 0)
                    AS prerequisite_level,

                target_career.required_level
                    AS required_level

            FROM skill_dependencies d

            INNER JOIN skills target
                ON d.skill_id = target.id

            INNER JOIN skills prerequisite
                ON d.prerequisite_skill_id = prerequisite.id

            INNER JOIN career_skills target_career
                ON target_career.skill_id = target.id
                AND target_career.career_id = ?

            INNER JOIN career_skills prerequisite_career
                ON prerequisite_career.skill_id = prerequisite.id
                AND prerequisite_career.career_id = ?

            LEFT JOIN user_skills target_user
                ON target_user.skill_id = target.id
                AND target_user.user_id = ?

            LEFT JOIN user_skills prerequisite_user
                ON prerequisite_user.skill_id = prerequisite.id
                AND prerequisite_user.user_id = ?

            ORDER BY prerequisite.skill_name, target.skill_name";

    $stmt = mysqli_prepare($conn, $sql);

    mysqli_stmt_bind_param(
        $stmt,
        "iiii",
        $careerId,
        $careerId,
        $userId,
        $userId
    );

    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);


    while ($row = mysqli_fetch_assoc($result)) {

        $row['current_level'] = (int)$row['current_level'];
        $row['prerequisite_level'] = (int)$row['prerequisite_level'];
        $row['required_level'] = (int)$row['required_level'];

        // Target skill status

        if ($row['current_level'] >= $row['required_level']) {

            $row['status'] = "Completed";

        } elseif ($row['current_level'] === 0) {

            $row['status'] = "Not Started";

        } elseif ($row['current_level'] <= 2) {

            $row['status'] = "Beginner";

        } else {

            $row['status'] = "In Progress";

        }


        // Prerequisite status

        if ($row['prerequisite_level'] >= 3) {

            $row['prerequisite_status'] = "Ready";

        } elseif ($row['prerequisite_level'] > 0) {

            $row['prerequisite_status'] = "Learning";

        } else {

            $row['prerequisite_status'] = "Not Started";

        }


        $dependencies[] = $row;

    }

    $totalDependencies = count($dependencies);

}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Skill Dependencies | SkillGraph</title>

    <link rel="stylesheet" href="../assets/css/style.css">

    <style>

        .dependency-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
            margin: 25px 0;
        }

        .dependency-summary-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 3px 12px rgba(0,0,0,0.07);
        }

        .dependency-summary-card h3 {
            font-size: 28px;
            color: #173b68;
            margin-bottom: 8px;
        }

        .dependency-container {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 22px;
            margin-top: 25px;
        }

        .dependency-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.07);
            text-align: center;
        }

        .dependency-skill {
            padding: 15px;
            background: #eff6ff;
            color: #173b68;
            border: 1px solid #bfdbfe;
            border-radius: 10px;
            font-weight: bold;
        }

        .dependency-skill.target {
            background: #ecfdf5;
            color: #047857;
            border-color: #a7f3d0;
        }

        .dependency-arrow {
            margin: 15px 0;
            color: #2563eb;
        }

        .dependency-arrow span {
            display: block;
            font-size: 28px;
            font-weight: bold;
        }

        .dependency-arrow small {
            font-size: 12px;
        }

        .dependency-details {
            text-align: left;
            margin-top: 18px;
            line-height: 1.8;
        }

        .dependency-status {
            font-weight: bold;
            color: #2563eb;
        }

        .dependency-error {
            background: #fee2e2;
            color: #b91c1c;
            padding: 18px;
            border-radius: 10px;
            margin: 20px 0;
        }

        .dependency-empty {
            background: white;
            padding: 30px;
            text-align: center;
            border-radius: 12px;
            margin-top: 25px;
        }

        .dependency-form {
            margin: 25px 0;
        }

        @media (max-width: 600px) {

            .dependency-container {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>

<body>

<?php include "../includes/navbar.php"; ?>

<main class="career-section">

    <h1>Skill Dependency Explorer</h1>

    <p>
        Understand which skills you should learn first
        before moving to advanced skills.
    </p>


    <!-- CAREER SELECTION -->

    <form method="GET" class="dependency-form">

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
            Explore Dependencies
        </button>

    </form>


    <!-- ERROR MESSAGE -->

    <?php if ($errorMessage !== ""): ?>

        <div class="dependency-error">

            <?php echo htmlspecialchars($errorMessage); ?>

        </div>

    <?php endif; ?>


    <!-- DEPENDENCY RESULTS -->

    <?php if ($careerId > 0 && $errorMessage === ""): ?>

        <h2>
            Dependencies for
            <?php echo htmlspecialchars($careerName); ?>
        </h2>


        <?php if ($totalDependencies > 0): ?>

            <div class="dependency-summary">

                <div class="dependency-summary-card">

                    <h3><?php echo $totalDependencies; ?></h3>

                    <p>Total Dependencies</p>

                </div>

            </div>


            <div class="dependency-container">

                <?php foreach ($dependencies as $row): ?>

                    <div class="dependency-card">

                        <!-- PREREQUISITE -->

                        <div class="dependency-skill">

                            <?php echo htmlspecialchars($row['prerequisite']); ?>

                        </div>

                        <div class="dependency-arrow">

                            <span>↓</span>

                            <small>Learn this skill first</small>

                        </div>


                        <!-- TARGET SKILL -->

                        <div class="dependency-skill target">

                            <?php echo htmlspecialchars($row['skill']); ?>

                        </div>


                        <!-- SKILL DETAILS -->

                        <div class="dependency-details">

                            <p>
                                <strong>Prerequisite Level:</strong>

                                <?php echo $row['prerequisite_level']; ?>/5

                            </p>

                            <p>
                                <strong>Prerequisite Status:</strong>

                                <span class="dependency-status">

                                    <?php echo htmlspecialchars($row['prerequisite_status']); ?>

                                </span>

                            </p>

                            <p>
                                <strong>Target Current Level:</strong>

                                <?php echo $row['current_level']; ?>/5

                            </p>

                            <p>
                                <strong>Target Required Level:</strong>

                                <?php echo $row['required_level']; ?>/5

                            </p>

                            <p>
                                <strong>Target Skill Status:</strong>

                                <span class="dependency-status">

                                    <?php echo htmlspecialchars($row['status']); ?>

                                </span>

                            </p>

                        </div>

                    </div>

                <?php endforeach; ?>

            </div>


        <?php else: ?>

            <div class="dependency-empty">

                <h3>No Dependencies Found</h3>

                <p>
                    No prerequisite relationships have been configured
                    between the skills required for this career.
                </p>

            </div>

        <?php endif; ?>

    <?php endif; ?>

</main>

</body>
</html>
