
<?php
session_start();

if (!isset($_SESSION["user_id"])) {
    header("Location: login.php");
    exit();
}

require_once "config/database.php";

$userId = $_SESSION["user_id"];
$userName = $_SESSION["user_name"];

// ==================================
// USER SELECTED CAREER
// ==================================

$careerStmt = mysqli_prepare(
    $conn,
    "SELECT c.id, c.career_name
     FROM users u
     LEFT JOIN careers c ON u.career_id = c.id
     WHERE u.id = ?"
);

mysqli_stmt_bind_param($careerStmt, "i", $userId);
mysqli_stmt_execute($careerStmt);

$careerResult = mysqli_stmt_get_result($careerStmt);
$userCareer = mysqli_fetch_assoc($careerResult);

$careerId = $userCareer['id'] ?? null;
$careerName = $userCareer['career_name'] ?? null;


// ==================================
// DASHBOARD STATISTICS
// ==================================

$careerCount = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM careers")
)['total'];

$skillCount = mysqli_fetch_assoc(
    mysqli_query($conn, "SELECT COUNT(*) AS total FROM skills")
)['total'];

// Assessed skills
$stmt = mysqli_prepare(
    $conn,
    "SELECT COUNT(*) AS total
     FROM user_skills
     WHERE user_id = ?"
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
     FROM user_skills
     WHERE user_id = ?"
);

mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);

$average = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
)['average'];

$average = $average === null
    ? 0
    : round(($average / 5) * 100);


// ==================================
// RECENTLY UPDATED SKILLS
// ==================================

$stmt = mysqli_prepare(
    $conn,
    "SELECT
        skills.skill_name,
        user_skills.current_level,
        user_skills.updated_at
     FROM user_skills
     INNER JOIN skills
        ON user_skills.skill_id = skills.id
     WHERE user_skills.user_id = ?
     ORDER BY user_skills.updated_at DESC
     LIMIT 5"
);

mysqli_stmt_bind_param($stmt, "i", $userId);
mysqli_stmt_execute($stmt);

$recentSkills = mysqli_stmt_get_result($stmt);


// ==================================
// CAREER-BASED RECOMMENDED NEXT SKILLS
// ==================================

if ($careerId !== null) {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT
            s.id,
            s.skill_name,
            COALESCE(us.current_level, 0) AS current_level,
            cs.required_level

         FROM career_skills cs

         INNER JOIN skills s
            ON cs.skill_id = s.id

         LEFT JOIN user_skills us
            ON us.skill_id = s.id
            AND us.user_id = ?

         WHERE cs.career_id = ?

         AND COALESCE(us.current_level, 0) < cs.required_level

         AND NOT EXISTS (
            SELECT 1
            FROM skill_dependencies sd

            WHERE sd.skill_id = s.id

            AND NOT EXISTS (
                SELECT 1
                FROM user_skills prereq_us

                WHERE prereq_us.user_id = ?
                AND prereq_us.skill_id = sd.prerequisite_skill_id
                AND prereq_us.current_level >= 3
            )
         )

         ORDER BY
            (cs.required_level - COALESCE(us.current_level, 0)) DESC,
            s.skill_name ASC

         LIMIT 5"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "iii",
        $userId,
        $careerId,
        $userId
    );

} else {

    // General recommendations when no career is selected

    $stmt = mysqli_prepare(
        $conn,
        "SELECT
            s.id,
            s.skill_name,
            COALESCE(us.current_level, 0) AS current_level,
            5 AS required_level

         FROM skills s

         LEFT JOIN user_skills us
            ON us.skill_id = s.id
            AND us.user_id = ?

         WHERE COALESCE(us.current_level, 0) < 5

         AND NOT EXISTS (
            SELECT 1
            FROM skill_dependencies sd

            WHERE sd.skill_id = s.id

            AND NOT EXISTS (
                SELECT 1
                FROM user_skills prereq_us

                WHERE prereq_us.user_id = ?
                AND prereq_us.skill_id = sd.prerequisite_skill_id
                AND prereq_us.current_level >= 3
            )
         )

         ORDER BY current_level ASC, s.skill_name ASC
         LIMIT 5"
    );

    mysqli_stmt_bind_param($stmt, "ii", $userId, $userId);
}

mysqli_stmt_execute($stmt);
$recommendedSkills = mysqli_stmt_get_result($stmt);


// ==================================
// CAREER-BASED PERSONALIZED SKILLS
// ==================================

$careerSkills = false;

if ($careerId !== null) {

    $stmt = mysqli_prepare(
        $conn,
        "SELECT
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
            s.skill_name ASC"
    );

    mysqli_stmt_bind_param($stmt, "ii", $userId, $careerId);
    mysqli_stmt_execute($stmt);

    $careerSkills = mysqli_stmt_get_result($stmt);
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard | SkillGraph</title>

    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body class="dashboard-page">

<?php include "includes/navbar.php"; ?>

<main class="dashboard-container">


    <!-- WELCOME SECTION -->

    <section class="dashboard-welcome">

        <div>

            <span class="dashboard-label">
                PERSONAL DASHBOARD
            </span>

            <h1>
                Welcome back,
                <?php echo htmlspecialchars($userName); ?>!
            </h1>

            <p>
                Keep learning, improve your skills and move closer
                to your dream career.
            </p>

        </div>

        <a href="logout.php" class="dashboard-logout">
            Logout
        </a>

    </section>


    <!-- CAREER OVERVIEW -->

    <section class="dashboard-recommend">

        <div class="dashboard-section-heading">

            <span class="dashboard-label">
                YOUR CAREER GOAL
            </span>

            <h2>
                <?php echo $careerName
                    ? htmlspecialchars($careerName)
                    : "No Career Selected"; ?>
            </h2>

            <p>
                <?php echo $careerName
                    ? "Your learning recommendations are based on this selected career."
                    : "Select a target career through Skill Assessment to get personalized recommendations."; ?>
            </p>

            <a href="pages/assessment.php">
                <?php echo $careerName
                    ? "Change Career →"
                    : "Select Career →"; ?>
            </a>

        </div>

    </section>


    <!-- STATISTICS -->

    <section class="dashboard-stats">

        <div class="stat-card">
            <div class="stat-icon">💼</div>
            <p>Available Careers</p>
            <h2><?php echo $careerCount; ?></h2>
            <span>Explore career opportunities</span>
        </div>

        <div class="stat-card">
            <div class="stat-icon">🧠</div>
            <p>Total Skills</p>
            <h2><?php echo $skillCount; ?></h2>
            <span>Skills in SkillGraph</span>
        </div>

        <div class="stat-card">
            <div class="stat-icon">📚</div>
            <p>Assessed Skills</p>
            <h2><?php echo $assessedCount; ?></h2>
            <span>Your evaluated skills</span>
        </div>

        <div class="stat-card">
            <div class="stat-icon">📈</div>
            <p>Average Skill Level</p>
            <h2><?php echo $average; ?>%</h2>
            <span>Your current skill average</span>
        </div>

    </section>


    <!-- SKILL DEVELOPMENT PROGRESS -->

    <section class="dashboard-progress">

        <div>
            <h2>Your Skill Development</h2>
            <p>Average progress across your assessed skills.</p>
        </div>

        <div class="progress-info">
            <strong><?php echo $average; ?>%</strong>
        </div>

        <div class="progress-track">

            <div
                class="progress-fill"
                style="width: <?php echo $average; ?>%;">
            </div>

        </div>

    </section>


    <!-- CAREER-BASED PERSONALIZED SKILLS -->

    <?php if ($careerId !== null): ?>

    <section class="dashboard-recommend">

        <div class="dashboard-section-heading">

            <span class="dashboard-label">
                PERSONALIZED LEARNING PATH
            </span>

            <h2>Skills Required for Your Career</h2>

            <p>
                Compare your current skill levels with the requirements
                of <?php echo htmlspecialchars($careerName); ?>.
            </p>

        </div>


        <?php if ($careerSkills && mysqli_num_rows($careerSkills) > 0): ?>

            <div class="recommended-skills-grid">

                <?php while ($skill = mysqli_fetch_assoc($careerSkills)): ?>

                    <?php

                    $current = (int)$skill['current_level'];
                    $required = (int)$skill['required_level'];

                    $percentage = $required > 0
                        ? min(100, round(($current / $required) * 100))
                        : 100;

                    $gap = max(0, $required - $current);

                    ?>

                    <div class="recommended-skill-card">

                        <div class="recommended-icon">🎯</div>

                        <h3>
                            <?php echo htmlspecialchars($skill['skill_name']); ?>
                        </h3>

                        <p>
                            Current Level:
                            <?php echo $current; ?>/5
                        </p>

                        <p>
                            Required Level:
                            <?php echo $required; ?>/5
                        </p>

                        <div class="progress-track">

                            <div
                                class="progress-fill"
                                style="width: <?php echo $percentage; ?>%;">
                            </div>

                        </div>

                        <span class="recommended-status">

                            <?php

                            if ($gap === 0) {
                                echo "Requirement Achieved";
                            } else {
                                echo $gap . " Level(s) Remaining";
                            }

                            ?>

                        </span>

                    </div>

                <?php endwhile; ?>

            </div>

        <?php else: ?>

            <div class="recommend-empty">

                <h3>No Career Skills Found</h3>

                <p>
                    No required skills have been added for this career yet.
                </p>

                <a href="pages/careers.php">
                    Explore Careers →
                </a>

            </div>

        <?php endif; ?>

    </section>

    <?php endif; ?>


    <!-- RECENTLY UPDATED SKILLS -->

    <section class="dashboard-recent">

        <div class="dashboard-section-heading">

            <span class="dashboard-label">
                YOUR LATEST ACTIVITY
            </span>

            <h2>Recently Updated Skills</h2>

            <p>
                Your five most recently assessed or updated skills.
            </p>

        </div>

        <?php if (mysqli_num_rows($recentSkills) > 0): ?>

            <div class="recent-skills-list">

                <?php while ($skill = mysqli_fetch_assoc($recentSkills)): ?>

                    <?php

                    $level = (int)$skill['current_level'];

                    $percentage = round(($level / 5) * 100);

                    $levelName = [
                        0 => "Not Started",
                        1 => "Beginner",
                        2 => "Beginner",
                        3 => "In Progress",
                        4 => "In Progress",
                        5 => "Completed"
                    ][$level] ?? "Unknown";

                    ?>

                    <div class="recent-skill-card">

                        <div class="recent-skill-info">

                            <div>

                                <h3>
                                    <?php echo htmlspecialchars($skill['skill_name']); ?>
                                </h3>

                                <span class="recent-skill-level">
                                    <?php echo $levelName; ?>
                                </span>

                            </div>

                            <strong>
                                <?php echo $percentage; ?>%
                            </strong>

                        </div>

                        <div class="progress-track">

                            <div
                                class="progress-fill"
                                style="width: <?php echo $percentage; ?>%;">
                            </div>

                        </div>

                        <small>
                            Updated:
                            <?php
                            echo htmlspecialchars(
                                date(
                                    "d M Y, h:i A",
                                    strtotime($skill['updated_at'])
                                )
                            );
                            ?>
                        </small>

                    </div>

                <?php endwhile; ?>

            </div>

        <?php else: ?>

            <div class="recent-empty">

                <div>📚</div>

                <h3>No Skills Assessed Yet</h3>

                <p>
                    Start your skill assessment to see your recent activity here.
                </p>

                <a href="pages/assessment.php">
                    Start Assessment →
                </a>

            </div>

        <?php endif; ?>

    </section>


    <!-- RECOMMENDED NEXT SKILLS -->

    <section class="dashboard-recommend">

        <div class="dashboard-section-heading">

            <span class="dashboard-label">
                SMART LEARNING SUGGESTIONS
            </span>

            <h2>Recommended Next Skills</h2>

            <p>
                <?php echo $careerName
                    ? "Recommended skills based on your career goal and completed prerequisites."
                    : "Skills you can learn based on your completed prerequisites."; ?>
            </p>

        </div>

        <?php if (mysqli_num_rows($recommendedSkills) > 0): ?>

            <div class="recommended-skills-grid">

                <?php while ($recommended = mysqli_fetch_assoc($recommendedSkills)): ?>

                    <?php

                    $currentLevel = (int)$recommended['current_level'];
                    $requiredLevel = (int)$recommended['required_level'];

                    $skillPercentage = $requiredLevel > 0
                        ? min(100, round(($currentLevel / $requiredLevel) * 100))
                        : 100;

                    ?>

                    <div class="recommended-skill-card">

                        <div class="recommended-icon">🚀</div>

                        <h3>
                            <?php echo htmlspecialchars($recommended['skill_name']); ?>
                        </h3>

                        <p>
                            Current Level:
                            <?php echo $currentLevel; ?>/5
                        </p>

                        <p>
                            Required Level:
                            <?php echo $requiredLevel; ?>/5
                        </p>

                        <div class="progress-track">

                            <div
                                class="progress-fill"
                                style="width: <?php echo $skillPercentage; ?>%;">
                            </div>

                        </div>

                        <span class="recommended-status">

                            <?php
                            echo $currentLevel === 0
                                ? "Ready to Start"
                                : "Needs Improvement";
                            ?>

                        </span>

                        <a href="pages/assessment.php">
                            Update Skill Level →
                        </a>

                    </div>

                <?php endwhile; ?>

            </div>

        <?php else: ?>

            <div class="recommend-empty">

                <div>🎯</div>

                <h3>No Recommendations Available</h3>

                <p>
                    Complete your prerequisite skills or check your career skill requirements to unlock recommendations.
                </p>

                <a href="pages/assessment.php">
                    Go to Assessment →
                </a>

            </div>

        <?php endif; ?>

    </section>


    <!-- EXPLORE SKILLGRAPH -->

    <section class="dashboard-explore">

        <div class="dashboard-section-heading">

            <div>

                <span class="dashboard-label">
                    YOUR LEARNING SPACE
                </span>

                <h2>Explore SkillGraph</h2>

                <p>
                    Everything you need to build your career path.
                </p>

            </div>

        </div>


        <div class="dashboard-feature-grid">

            <a href="pages/careers.php" class="feature-card">
                <div class="feature-icon">💼</div>
                <h3>Career Explorer</h3>
                <p>Discover different career opportunities and required skills.</p>
                <span>Explore Careers →</span>
            </a>

            <a href="pages/assessment.php" class="feature-card">
                <div class="feature-icon">📝</div>
                <h3>Skill Assessment</h3>
                <p>Evaluate your current knowledge and skill levels.</p>
                <span>Start Assessment →</span>
            </a>

            <a href="pages/skill-gap.php" class="feature-card">
                <div class="feature-icon">🎯</div>
                <h3>Skill Gap Analysis</h3>
                <p>Identify missing skills for your selected career.</p>
                <span>Analyze Skills →</span>
            </a>

            <a href="pages/dependencies.php" class="feature-card">
                <div class="feature-icon">🔗</div>
                <h3>Skill Dependencies</h3>
                <p>Understand which skills you should learn first.</p>
                <span>View Dependencies →</span>
            </a>

            <a href="pages/roadmap.php" class="feature-card">
                <div class="feature-icon">🗺️</div>
                <h3>Learning Roadmap</h3>
                <p>Follow a structured path toward your career goal.</p>
                <span>View Roadmap →</span>
            </a>

            <a href="pages/progress.php" class="feature-card">
                <div class="feature-icon">📊</div>
                <h3>Progress Tracking</h3>
                <p>Monitor your learning progress and achievements.</p>
                <span>View Progress →</span>
            </a>

        </div>

    </section>

</main>


<footer class="dashboard-footer">

    <p>
        © 2026 SkillGraph |
        Intelligent Skill Dependency & Career Path Explorer
    </p>

</footer>

</body>
</html>
