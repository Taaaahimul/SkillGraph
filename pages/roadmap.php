
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: ../login.php");
    exit();
}

require_once "../config/database.php";

$userId = $_SESSION["user_id"];

$careerId = isset($_GET['career_id'])
    ? (int) $_GET['career_id'] : 0;

$careers = mysqli_query(
    $conn,
    "SELECT * FROM careers ORDER BY career_name"
);

$roadmapItems = [];
$roadmapError = "";

if ($careerId > 0) {

    // Get career skills and user's current skill levels
    $sql = "SELECT
                s.id,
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

    mysqli_stmt_bind_param($stmt, "ii", $userId, $careerId);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);

    $skills = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $skills[$row['id']] = $row;
    }

    // Get skill dependencies
    $dependencySql = "SELECT
                          skill_id,
                          prerequisite_skill_id
                      FROM skill_dependencies";

    $dependencyResult = mysqli_query($conn, $dependencySql);

    $dependencies = [];

    while ($dependency = mysqli_fetch_assoc($dependencyResult)) {

        $skillId = $dependency['skill_id'];
        $prerequisiteId = $dependency['prerequisite_skill_id'];

        if (isset($skills[$skillId]) && isset($skills[$prerequisiteId])) {
            $dependencies[$skillId][] = $prerequisiteId;
        }
    }

    // Topological sorting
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
            $roadmapError = "Circular dependency detected.";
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

    // Build final roadmap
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

            // Determine learning status
            $level = (int) $item['current_level'];

            if ($level === 0) {
                $item['status'] = "Not Started";
            } elseif ($level <= 2) {
                $item['status'] = "Beginner";
            } elseif ($level <= 4) {
                $item['status'] = "In Progress";
            } else {
                $item['status'] = "Completed";
            }

            $roadmapItems[] = $item;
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
</head>

<body>

<?php include "../includes/navbar.php"; ?>

<section class="career-section">

    <h1>Your Learning Roadmap</h1>

    <p>Follow a structured path to develop your career skills.</p>

    <form method="GET">

        <label>Select Target Career:</label>

        <select name="career_id" required>

            <option value="">Choose a Career</option>

            <?php while ($career = mysqli_fetch_assoc($careers)): ?>

                <option
                    value="<?php echo $career['id']; ?>"
                    <?php echo ($careerId == $career['id']) ? 'selected' : ''; ?>>

                    <?php echo htmlspecialchars($career['career_name']); ?>

                </option>

            <?php endwhile; ?>

        </select>

        <button type="submit">Generate Roadmap</button>

    </form>

    <?php if ($careerId > 0): ?>

        <h2>Personalized Learning Steps</h2>

        <?php if ($roadmapError !== ""): ?>

            <p><?php echo htmlspecialchars($roadmapError); ?></p>

        <?php elseif (count($roadmapItems) > 0): ?>

            <?php $step = 1; ?>

            <?php foreach ($roadmapItems as $item): ?>

                <div class="career-card roadmap-card">

                    <h3>
                        Step <?php echo $step; ?>:
                        <?php echo htmlspecialchars($item['skill_name']); ?>
                    </h3>

                    <p>
                        Required Level:
                        <?php echo (int)$item['required_level']; ?>/5
                    </p>

                    <p>
                        Your Current Level:
                        <?php echo (int)$item['current_level']; ?>/5
                    </p>

                    <p>
                        Learning Status:
                        <strong>
                            <?php echo htmlspecialchars($item['status']); ?>
                        </strong>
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

            <p>No roadmap skills found.</p>

        <?php endif; ?>

    <?php endif; ?>

</section>

</body>
</html>

