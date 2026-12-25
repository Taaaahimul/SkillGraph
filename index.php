
<?php
$pageTitle = "SkillGraph | Build Your Career Path";
$currentYear = date("Y");
?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta name="description" content="SkillGraph helps you explore careers, identify skill gaps, understand skill dependencies and build personalized learning roadmaps.">

    <title><?php echo htmlspecialchars($pageTitle); ?></title>

    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body>

    <!-- ==================================
         NAVIGATION BAR
    ================================== -->

    <header class="navbar">

        <a href="index.php" class="logo">
            Skill<span>Graph</span>
        </a>

        <nav class="nav-links">

            <a href="#home">Home</a>

            <a href="#features">Features</a>

            <a href="#about">About</a>

        </nav>

        <div class="nav-buttons">

            <a href="login.php" class="login-btn">
                Login
            </a>

            <a href="register.php" class="signup-btn">
                Get Started
            </a>

        </div>

    </header>


    <!-- ==================================
         HERO SECTION
    ================================== -->

    <section class="hero" id="home">

        <div class="hero-content">

            <div class="tag">
                Your Career Journey Starts Here
            </div>

            <h1>
                Build Your Skills.
                <span>Shape Your Future.</span>
            </h1>

            <p>
                Discover your skill gaps, understand skill dependencies
                and follow a personalized roadmap to achieve your
                dream career.
            </p>

            <div class="hero-buttons">

                <a href="#features" class="primary-btn">
                    Explore Features
                </a>

                <a href="register.php" class="secondary-btn">
                    Get Started
                </a>

            </div>

            <div class="hero-stats">

                <div>
                    <h3>01</h3>
                    <p>Choose Career</p>
                </div>

                <div>
                    <h3>02</h3>
                    <p>Find Skill Gaps</p>
                </div>

                <div>
                    <h3>03</h3>
                    <p>Build Roadmap</p>
                </div>

            </div>

        </div>


        <!-- HERO ILLUSTRATION -->

        <div class="hero-visual">

            <div class="visual-card">

                <div class="card-heading">

                    <div>
                        <small>Your Career Goal</small>
                        <h2>Frontend Developer</h2>
                    </div>

                    <span class="status">Active</span>

                </div>


                <div class="progress-section">

                    <div class="progress-info">

                        <span>Learning Progress</span>

                        <strong>65%</strong>

                    </div>

                    <div class="progress-bar">

                        <div class="progress-fill"></div>

                    </div>

                </div>


                <div class="skill-list">

                    <div class="skill-item">

                        <span>HTML</span>

                        <strong class="completed">
                            Completed
                        </strong>

                    </div>

                    <div class="skill-item">

                        <span>CSS</span>

                        <strong class="completed">
                            Completed
                        </strong>

                    </div>

                    <div class="skill-item">

                        <span>JavaScript</span>

                        <strong class="learning">
                            Learning
                        </strong>

                    </div>

                    <div class="skill-item">

                        <span>React</span>

                        <strong class="pending">
                            Upcoming
                        </strong>

                    </div>

                </div>


                <div class="next-step">

                    <span>Next Recommended Step</span>

                    <h3>Master JavaScript</h3>

                    <p>
                        Build your programming foundation.
                    </p>

                </div>

            </div>


            <div class="floating-badge">

                <span>✓</span>
                Personalized Roadmap

            </div>

        </div>

    </section>


    <!-- ==================================
         FEATURES SECTION
    ================================== -->

    <section class="features" id="features">

        <div class="section-heading">

            <span>OUR FEATURES</span>

            <h2>Everything You Need to Grow</h2>

            <p>
                A smarter way to understand your abilities
                and plan your career journey.
            </p>

        </div>


        <div class="feature-container">


            <!-- CAREER EXPLORER -->

            <div class="feature-card">

                <div class="feature-icon">⌕</div>

                <h3>Career Explorer</h3>

                <p>
                    Explore different career paths and
                    discover the skills required for each role.
                </p>

            </div>


            <!-- SKILL ASSESSMENT -->

            <div class="feature-card">

                <div class="feature-icon">◎</div>

                <h3>Skill Assessment</h3>

                <p>
                    Evaluate your current skills and
                    understand your learning level.
                </p>

            </div>


            <!-- SKILL DEPENDENCY -->

            <div class="feature-card">

                <div class="feature-icon">↗</div>

                <h3>Skill Dependency</h3>

                <p>
                    Understand which skills should be
                    learned before moving to advanced topics.
                </p>

            </div>


            <!-- SKILL GAP ANALYSIS -->

            <div class="feature-card">

                <div class="feature-icon">▤</div>

                <h3>Skill Gap Analysis</h3>

                <p>
                    Identify the difference between
                    your current and target skill levels.
                </p>

            </div>


            <!-- LEARNING ROADMAP -->

            <div class="feature-card">

                <div class="feature-icon">⇢</div>

                <h3>Learning Roadmap</h3>

                <p>
                    Follow an organized learning sequence
                    based on your career goals.
                </p>

            </div>


            <!-- PROGRESS TRACKING -->

            <div class="feature-card">

                <div class="feature-icon">✓</div>

                <h3>Progress Tracking</h3>

                <p>
                    Track your milestones and
                    monitor your learning progress.
                </p>

            </div>

        </div>

    </section>


    <!-- ==================================
         ABOUT SECTION
    ================================== -->

    <section class="about" id="about">

        <div class="about-content">

            <span>ABOUT SKILLGRAPH</span>

            <h2>
                Stop Learning Randomly.
                Start Learning Strategically.
            </h2>

            <p>
                SkillGraph connects your current abilities
                with your desired career. It helps you
                identify missing skills, understand their
                prerequisites and follow a structured
                learning roadmap.
            </p>

            <a href="register.php" class="primary-btn">
                Start Your Journey
            </a>

        </div>

    </section>


    <!-- ==================================
         FOOTER
    ================================== -->

    <footer class="footer">

        <h2>
            Skill<span>Graph</span>
        </h2>

        <p>
            Intelligent Skill Dependency & Career Path Explorer
        </p>

        <small>
            &copy; <?php echo $currentYear; ?> SkillGraph.
            All rights reserved.
        </small>

    </footer>


</body>

</html>
