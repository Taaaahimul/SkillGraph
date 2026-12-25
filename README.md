# SkillGraph – Intelligent Skill Dependency & Career Path Explorer

SkillGraph is a web-based career exploration and skill management platform that helps students discover career opportunities, evaluate their current skills, identify skill gaps, and follow personalized learning roadmaps.

## Features

- **User Authentication:** Secure registration and login system.
- **Career Explorer:** Browse and search different career paths.
- **Skill Assessment:** Assess your current skill levels.
- **Skill Gap Analysis:** Identify skills you need to improve for a selected career.
- **Skill Dependencies:** Understand which skills should be learned first.
- **Personalized Roadmap:** Follow a dependency-based learning roadmap.
- **Progress Tracking:** Monitor your learning progress.

## Technologies Used

| Technology | Purpose |
|---|---|
| HTML5 | Page structure |
| CSS3 | Styling and responsive design |
| JavaScript | Client-side interactions |
| PHP | Backend development |
| MySQL | Database management |
| XAMPP | Local development server |
| Git & GitHub | Version control and collaboration |

## Project Structure

```text
SkillGraph/
├── index.php
├── login.php
├── register.php
├── dashboard.php
├── logout.php
├── config/
│   ├── database.example.php
│   └── database.php
├── includes/
│   └── navbar.php
├── pages/
│   ├── careers.php
│   ├── assessment.php
│   ├── skill-gap.php
│   ├── dependencies.php
│   ├── roadmap.php
│   └── progress.php
├── assets/
│   └── css/
│       └── style.css
└── skillgraph.sql
```

## Requirements

Before running this project, install:

- XAMPP
- Visual Studio Code
- Git

## Installation Guide

### 1. Clone the Repository

Open your terminal and run:

```bash
git clone https://github.com/Taaaahimul/SkillGraph.git
```

### 2. Move the Project

Move the downloaded `SkillGraph` folder into:

```text
C:\xampp\htdocs\
```

### 3. Start XAMPP

Open XAMPP Control Panel and start:

- Apache
- MySQL

### 4. Create the Database

1. Open `http://localhost/phpmyadmin`
2. Create a new database named:

```text
skillgraph
```

3. Select the `skillgraph` database.
4. Open the **Import** tab.
5. Choose the project's `skillgraph.sql` file.
6. Click **Import** or **Go**.

### 5. Configure Database Connection

Inside the `config` folder:

1. Copy `database.example.php`.
2. Rename the copied file to `database.php`.
3. Open `database.php`.
4. Configure the database credentials according to your local MySQL setup.

Do not upload your personal `database.php` credentials to GitHub.

### 6. Run the Project

Open your browser and visit:

```text
http://localhost/SkillGraph/
```

You can now register a new account and explore SkillGraph.

## GitHub Collaboration

Repository:

https://github.com/Taaaahimul/SkillGraph

### Get the Latest Updates

Before starting your work:

```bash
git pull origin main
```

### Save Your Changes

After modifying the project:

```bash
git add .
git commit -m "Describe your changes"
git push origin main
```

Always pull the latest changes before starting new work to reduce conflicts.

## Team Members

**Project:** SkillGraph – Intelligent Skill Dependency & Career Path Explorer

**Team Size:** 3 Members

## Important Notes

- Each team member must configure their own local database connection.
- Import `skillgraph.sql` before running the application.
- Never commit database passwords or private credentials.
- Keep the GitHub repository updated with project changes.

---

*Developed as a Web Programming course project at United International University (UIU).* 