-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 25, 2026 at 05:45 PM
-- Server version: 10.11.20-MariaDB
-- PHP Version: 8.6.1

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `skillgraph`
--

-- --------------------------------------------------------

--
-- Table structure for table `careers`
--

CREATE TABLE `careers` (
  `id` int(11) NOT NULL,
  `career_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `careers`
--

INSERT INTO `careers` (`id`, `career_name`, `description`, `created_at`) VALUES
(1, 'Frontend Developer', 'Builds the visual and interactive parts of websites.', '2026-12-25 14:09:01'),
(2, 'Backend Developer', 'Develops server-side applications and database systems.', '2026-12-25 14:09:01'),
(3, 'Full Stack Developer', 'Works with both frontend and backend technologies.', '2026-12-25 14:09:01'),
(4, 'Data Analyst', 'Analyzes data to find useful insights.', '2026-12-25 14:09:01'),
(5, 'AI Engineer', 'Develops intelligent systems using AI and machine learning.', '2026-12-25 14:09:01'),
(6, 'UI/UX Designer', 'Designs user-friendly and attractive digital experiences.', '2026-12-25 14:09:01');

-- --------------------------------------------------------

--
-- Table structure for table `career_skills`
--

CREATE TABLE `career_skills` (
  `id` int(11) NOT NULL,
  `career_id` int(11) NOT NULL,
  `skill_id` int(11) NOT NULL,
  `required_level` int(11) DEFAULT 3
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `career_skills`
--

INSERT INTO `career_skills` (`id`, `career_id`, `skill_id`, `required_level`) VALUES
(1, 1, 1, 4),
(2, 1, 2, 4),
(3, 1, 3, 4),
(4, 1, 4, 4),
(8, 2, 5, 4),
(9, 2, 6, 4),
(10, 2, 7, 4),
(11, 2, 8, 4),
(15, 3, 1, 4),
(16, 3, 2, 4),
(17, 3, 3, 4),
(18, 3, 5, 4),
(19, 3, 6, 4),
(22, 4, 7, 4),
(23, 4, 8, 4),
(24, 4, 9, 4),
(25, 5, 7, 4),
(26, 5, 10, 4),
(27, 5, 11, 4),
(28, 6, 12, 4),
(29, 6, 13, 4),
(30, 6, 14, 4);

-- --------------------------------------------------------

--
-- Table structure for table `progress`
--

CREATE TABLE `progress` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `skill_id` int(11) NOT NULL,
  `progress_percentage` int(11) DEFAULT 0,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `skills`
--

CREATE TABLE `skills` (
  `id` int(11) NOT NULL,
  `skill_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `skills`
--

INSERT INTO `skills` (`id`, `skill_name`, `description`) VALUES
(1, 'HTML', 'Structure of web pages'),
(2, 'CSS', 'Styling and designing web pages'),
(3, 'JavaScript', 'Interactive web development'),
(4, 'React', 'Frontend JavaScript library'),
(5, 'PHP', 'Server-side programming'),
(6, 'MySQL', 'Relational database management'),
(7, 'Python', 'General-purpose programming language'),
(8, 'SQL', 'Database query language'),
(9, 'Statistics', 'Data analysis and probability'),
(10, 'Machine Learning', 'Training models from data'),
(11, 'Mathematics', 'Mathematical foundations for AI'),
(12, 'Figma', 'Interface design and prototyping'),
(13, 'UI Design', 'User interface design'),
(14, 'UX Research', 'Understanding user needs'),
(15, 'API Development', 'Building application interfaces');

-- --------------------------------------------------------

--
-- Table structure for table `skill_dependencies`
--

CREATE TABLE `skill_dependencies` (
  `id` int(11) NOT NULL,
  `skill_id` int(11) NOT NULL,
  `prerequisite_skill_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Dumping data for table `skill_dependencies`
--

INSERT INTO `skill_dependencies` (`id`, `skill_id`, `prerequisite_skill_id`) VALUES
(1, 2, 1),
(2, 3, 1),
(3, 4, 3);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user_skills`
--

CREATE TABLE `user_skills` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `skill_id` int(11) NOT NULL,
  `current_level` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `careers`
--
ALTER TABLE `careers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `career_skills`
--
ALTER TABLE `career_skills`
  ADD PRIMARY KEY (`id`),
  ADD KEY `career_id` (`career_id`),
  ADD KEY `skill_id` (`skill_id`);

--
-- Indexes for table `progress`
--
ALTER TABLE `progress`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `skill_id` (`skill_id`);

--
-- Indexes for table `skills`
--
ALTER TABLE `skills`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `skill_dependencies`
--
ALTER TABLE `skill_dependencies`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `skill_id` (`skill_id`,`prerequisite_skill_id`),
  ADD KEY `prerequisite_skill_id` (`prerequisite_skill_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_skills`
--
ALTER TABLE `user_skills`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`,`skill_id`),
  ADD KEY `skill_id` (`skill_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `careers`
--
ALTER TABLE `careers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `career_skills`
--
ALTER TABLE `career_skills`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `progress`
--
ALTER TABLE `progress`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `skills`
--
ALTER TABLE `skills`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `skill_dependencies`
--
ALTER TABLE `skill_dependencies`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user_skills`
--
ALTER TABLE `user_skills`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `career_skills`
--
ALTER TABLE `career_skills`
  ADD CONSTRAINT `career_skills_ibfk_1` FOREIGN KEY (`career_id`) REFERENCES `careers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `career_skills_ibfk_2` FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `progress`
--
ALTER TABLE `progress`
  ADD CONSTRAINT `progress_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `progress_ibfk_2` FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `skill_dependencies`
--
ALTER TABLE `skill_dependencies`
  ADD CONSTRAINT `skill_dependencies_ibfk_1` FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `skill_dependencies_ibfk_2` FOREIGN KEY (`prerequisite_skill_id`) REFERENCES `skills` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_skills`
--
ALTER TABLE `user_skills`
  ADD CONSTRAINT `user_skills_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_skills_ibfk_2` FOREIGN KEY (`skill_id`) REFERENCES `skills` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
