-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 29, 2025 at 05:53 PM
-- Server version: 10.4.27-MariaDB
-- PHP Version: 8.2.0

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `faith_fusion`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_approvals`
--

CREATE TABLE `admin_approvals` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `requested_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `approved_at` timestamp NULL DEFAULT NULL,
  `approved_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `forum_posts`
--

CREATE TABLE `forum_posts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `post_content` text NOT NULL,
  `status` enum('pending','approved','rejected') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `forum_posts`
--

INSERT INTO `forum_posts` (`id`, `user_id`, `post_content`, `status`, `created_at`) VALUES
(1, 4, 'need to add quizzes', 'pending', '2025-07-29 13:46:12');

-- --------------------------------------------------------

--
-- Table structure for table `lessons`
--

CREATE TABLE `lessons` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `lessons`
--

INSERT INTO `lessons` (`id`, `title`, `content`, `created_by`, `created_at`) VALUES
(1, 'The Five Pillars of Islam', 'The Five Pillars of Islam are the fundamental practices that Muslims are required to observe. They are the framework of Muslim life, providing a guide for worship and a path to living a good and faithful life.\n\n1. Shahada (Declaration of Faith): This is the belief that \"There is no god but Allah, and Muhammad is His messenger.\" It\'s the most important pillar and the foundation of Islam.\n2. Salat (Prayer): Muslims pray five times a day facing the Kaaba in Mecca. These prayers are a direct connection with Allah and help keep believers mindful of their faith throughout the day.\n3. Zakat (Charity): This is the obligatory giving of a portion of one\'s wealth to those in need. It purifies wealth and helps distribute resources more equitably within the community.\n4. Sawm (Fasting): Muslims fast from dawn till dusk during the month of Ramadan. It\'s a time for spiritual reflection, self-discipline, and empathy for the less fortunate.\n5. Hajj (Pilgrimage): The pilgrimage to Mecca, which every Muslim must undertake at least once in their lifetime if they are able. It\'s a journey of spiritual significance and unity.\n', 1, '2025-07-29 13:02:51'),
(2, 'Prophet Muhammad (PBUH) - The Last Prophet', 'Prophet Muhammad (Peace Be Upon Him) is considered the last prophet sent by Allah to guide humanity. He was born in Mecca (now in Saudi Arabia) in the year 570 CE. His life was a perfect example of how to live according to God\'s will.\n\nHe received revelations from Allah through the Angel Jibreel (Gabriel) over 23 years, which were compiled into the Holy Quran, the sacred scripture of Islam. He taught people about monotheism (worshipping one God), justice, compassion, and morality. His teachings and actions, known as the Sunnah, serve as a guide for Muslims worldwide.\n\nProphet Muhammad (PBUH) migrated from Mecca to Medina in 622 CE, an event known as the Hijra, which marks the beginning of the Islamic calendar. He established the first Muslim community in Medina and eventually returned to Mecca, spreading the message of Islam throughout the Arabian Peninsula.', 1, '2025-07-29 13:30:50'),
(3, 'The Importance of Prayer (Salat)', 'Salat, the ritual prayer, is one of the Five Pillars of Islam and a direct connection between a Muslim and Allah. It is performed five times a day at specific times: Fajr (dawn), Dhuhr (noon), Asr (afternoon), Maghrib (sunset), and Isha (night).\n\nPrayer is a fundamental act of worship that brings a sense of peace, discipline, and mindfulness to a Muslim\'s life. It reminds believers of their purpose and their relationship with their Creator. Before performing Salat, Muslims must perform Wudu, a ritual washing to purify themselves.\n\nThe prayer consists of various postures, including standing, bowing, prostrating, and sitting, each accompanied by specific recitations from the Quran and supplications. Performing Salat regularly helps Muslims stay connected to their faith, seek guidance, and express gratitude to Allah.', 1, '2025-07-29 13:32:40'),
(4, 'Islamic Festivals (Eid)', 'Muslims celebrate two major festivals each year, known as Eid: Eid al-Fitr and Eid al-Adha. These festivals are times of joy, gratitude, and community gathering.\n\nEid al-Fitr: This festival marks the end of Ramadan, the month of fasting. It is celebrated on the first day of Shawwal, the tenth month of the Islamic calendar. Muslims gather for special congregational prayers, visit family and friends, exchange gifts, and enjoy festive meals. Giving charity (Zakat al-Fitr) before the Eid prayer is obligatory.\n\nEid al-Adha: Known as the \"Festival of Sacrifice,\" this Eid commemorates Prophet Ibrahim\'s (Abraham\'s) willingness to sacrifice his son Ismail (Ishmael) in obedience to Allah. It occurs on the 10th day of Dhu al-Hijjah, the twelfth and final month of the Islamic calendar, coinciding with the Hajj pilgrimage. Muslims perform special prayers and, if able, sacrifice an animal, distributing its meat among family, friends, and the needy.\n\nBoth Eids are opportunities for Muslims to strengthen their bonds with family and community, express gratitude to Allah, and remember the blessings they have received.', 1, '2025-07-29 13:33:09');

-- --------------------------------------------------------

--
-- Table structure for table `linked_children`
--

CREATE TABLE `linked_children` (
  `parent_id` int(11) NOT NULL,
  `child_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `linked_children`
--

INSERT INTO `linked_children` (`parent_id`, `child_id`) VALUES
(4, 2);

-- --------------------------------------------------------

--
-- Table structure for table `prophet_stories`
--

CREATE TABLE `prophet_stories` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `video_url` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `prophet_stories`
--

INSERT INTO `prophet_stories` (`id`, `title`, `image_url`, `video_url`, `description`, `created_at`) VALUES
(1, 'Prophet Muhammad (PBUH) - The Early Life', 'muhammad.jfif', 'https://youtu.be/WEEORXFj-lo?si=RbyflHA09FlY3U_N', 'This story covers the early life of Prophet Muhammad (Peace Be Upon Him), his birth in Mecca, his childhood, and his early experiences before prophethood. It highlights his honesty, trustworthiness, and compassion that earned him the title Al-Amin (The Trustworthy).', '2025-07-29 15:02:14'),
(2, 'Prophet Nuh (Noah) - The Ark and the Flood', 'nuh.jfif\r\n', 'https://youtu.be/d2D6WuKlymM?si=PA7mwcTr4UnwaCSW', 'The story of Prophet Nuh (Noah) and the great flood, a powerful narrative of faith, perseverance, and the consequences of disbelief. It recounts his tireless efforts to call his people to monotheism and the miraculous building of the ark.', '2025-07-29 15:02:14'),
(3, 'Prophet Yusuf (Joseph) - The Story of Patience', 'yusuf.jfif', 'https://youtu.be/GkS-JrIFnsY?si=aBJ5RYuamd7GqVYh', 'The beautiful and detailed story of Prophet Yusuf (Joseph), highlighting themes of patience, forgiveness, and divine planning. From the jealousy of his brothers to his rise in power, his life is a testament to trust in Allah.', '2025-07-29 15:02:14'),
(4, 'Prophet Ibrahim (Abraham) - The Builder of Kaaba', 'ibrahim.jfif', 'https://youtu.be/EuPHP9rHYTg?si=nCXTECDIA4SXXhSR', 'The story of Prophet Ibrahim, a central figure in Islam, known for his unwavering faith, his challenges with idol worship, and his role in rebuilding the Kaaba with his son Ismail.', '2025-07-29 15:08:48'),
(5, 'Prophet Musa (Moses) - The Deliverer', 'musa.jfif', 'https://youtu.be/wVV32k_NDl0?si=poJyJYfR24EQuMxz', 'The epic story of Prophet Musa, from his miraculous rescue as a baby to his confrontation with Pharaoh, the parting of the Red Sea, and his leadership in guiding the Children of Israel.', '2025-07-29 15:08:48'),
(6, 'Prophet Isa (Jesus) - The Messiah', 'isa.jpg', 'https://youtu.be/cR3TvX9S1tA?si=2MCNxVM8JSmps6CN', 'The miraculous birth and life of Prophet Isa, his teachings, and the miracles he performed. This story emphasizes his role as a prophet of God in Islam and his eventual return.', '2025-07-29 15:08:48');

-- --------------------------------------------------------

--
-- Table structure for table `quizzes`
--

CREATE TABLE `quizzes` (
  `id` int(11) NOT NULL,
  `lesson_id` int(11) DEFAULT NULL,
  `title` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quiz_options`
--

CREATE TABLE `quiz_options` (
  `id` int(11) NOT NULL,
  `question_id` int(11) NOT NULL,
  `option_text` varchar(255) NOT NULL,
  `is_correct` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `quiz_questions`
--

CREATE TABLE `quiz_questions` (
  `id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `question_text` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('child','parent','admin') NOT NULL,
  `avatar_url` varchar(255) DEFAULT 'https://placehold.co/150x150/20c997/ffffff?text=Default',
  `points` int(11) DEFAULT 0,
  `streak` int(11) DEFAULT 0,
  `lessons_completed` int(11) DEFAULT 0,
  `quizzes_passed` int(11) DEFAULT 0,
  `total_lessons` int(11) DEFAULT 0,
  `total_quizzes` int(11) DEFAULT 0,
  `is_approved` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `role`, `avatar_url`, `points`, `streak`, `lessons_completed`, `quizzes_passed`, `total_lessons`, `total_quizzes`, `is_approved`, `created_at`) VALUES
(1, 'SuperAdmin', 'admin@faithfusion.com', '$2y$10$7oXB/vbWbRuJBrta8p9k5uZAAgM8QKh3TTq341jHzqqOiO1FNHv.u', 'admin', 'https://placehold.co/150x150/20c997/ffffff?text=Default', 20, 0, 2, 0, 4, 0, 1, '2025-07-29 11:02:13'),
(2, 'maneeha', 'mj@gmail.com', '$2y$10$qW8G0lurlkBXJwOubaktrub0Nks6QHcwLMOV48rH4T6tmmtx716/u', 'child', 'https://placehold.co/150x150/ff69b4/ffffff?text=Girl3', 40, 0, 4, 0, 4, 0, 1, '2025-07-29 11:54:26'),
(4, 'jawaid', 'jawaid@gmail.com', '$2y$10$fkixTNsTzbGSF3y528.cEe1OBBes5NhIND8tfgCLiTpin2nzlfCTO', 'parent', 'https://placehold.co/150x150/20c997/ffffff?text=Default', 0, 0, 0, 0, 0, 0, 1, '2025-07-29 13:45:38'),
(5, 'haha', 'h@gmail.com', '$2y$10$A3So0HGmZSX0tCxVXqfu9ujYLb4XjVlxCwQ9LIzvFBtkef8gdljs2', 'parent', 'https://placehold.co/150x150/20c997/ffffff?text=Default', 0, 0, 0, 0, 0, 0, 1, '2025-07-29 13:49:03');

-- --------------------------------------------------------

--
-- Table structure for table `user_lesson_progress`
--

CREATE TABLE `user_lesson_progress` (
  `user_id` int(11) NOT NULL,
  `lesson_id` int(11) NOT NULL,
  `is_completed` tinyint(1) DEFAULT 0,
  `completion_date` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_lesson_progress`
--

INSERT INTO `user_lesson_progress` (`user_id`, `lesson_id`, `is_completed`, `completion_date`) VALUES
(1, 1, 0, '2025-07-29 13:29:55'),
(1, 2, 0, '2025-07-29 13:31:07'),
(2, 1, 0, '2025-07-29 13:40:29'),
(2, 2, 0, '2025-07-29 13:40:31'),
(2, 3, 0, '2025-07-29 13:40:34'),
(2, 4, 0, '2025-07-29 13:40:37');

-- --------------------------------------------------------

--
-- Table structure for table `user_quiz_progress`
--

CREATE TABLE `user_quiz_progress` (
  `user_id` int(11) NOT NULL,
  `quiz_id` int(11) NOT NULL,
  `score` int(11) DEFAULT 0,
  `total_questions` int(11) DEFAULT 0,
  `passed` tinyint(1) DEFAULT 0,
  `is_passed` tinyint(1) DEFAULT 0,
  `attempt_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_approvals`
--
ALTER TABLE `admin_approvals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD KEY `approved_by` (`approved_by`);

--
-- Indexes for table `forum_posts`
--
ALTER TABLE `forum_posts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `lessons`
--
ALTER TABLE `lessons`
  ADD PRIMARY KEY (`id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `linked_children`
--
ALTER TABLE `linked_children`
  ADD PRIMARY KEY (`parent_id`,`child_id`),
  ADD KEY `child_id` (`child_id`);

--
-- Indexes for table `prophet_stories`
--
ALTER TABLE `prophet_stories`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `quizzes`
--
ALTER TABLE `quizzes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `lesson_id` (`lesson_id`);

--
-- Indexes for table `quiz_options`
--
ALTER TABLE `quiz_options`
  ADD PRIMARY KEY (`id`),
  ADD KEY `question_id` (`question_id`);

--
-- Indexes for table `quiz_questions`
--
ALTER TABLE `quiz_questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `quiz_id` (`quiz_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_lesson_progress`
--
ALTER TABLE `user_lesson_progress`
  ADD PRIMARY KEY (`user_id`,`lesson_id`),
  ADD KEY `lesson_id` (`lesson_id`);

--
-- Indexes for table `user_quiz_progress`
--
ALTER TABLE `user_quiz_progress`
  ADD PRIMARY KEY (`user_id`,`quiz_id`),
  ADD KEY `quiz_id` (`quiz_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_approvals`
--
ALTER TABLE `admin_approvals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `forum_posts`
--
ALTER TABLE `forum_posts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `lessons`
--
ALTER TABLE `lessons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `prophet_stories`
--
ALTER TABLE `prophet_stories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `quizzes`
--
ALTER TABLE `quizzes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `quiz_options`
--
ALTER TABLE `quiz_options`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `quiz_questions`
--
ALTER TABLE `quiz_questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admin_approvals`
--
ALTER TABLE `admin_approvals`
  ADD CONSTRAINT `admin_approvals_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `admin_approvals_ibfk_2` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `forum_posts`
--
ALTER TABLE `forum_posts`
  ADD CONSTRAINT `forum_posts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `lessons`
--
ALTER TABLE `lessons`
  ADD CONSTRAINT `lessons_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `linked_children`
--
ALTER TABLE `linked_children`
  ADD CONSTRAINT `linked_children_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `linked_children_ibfk_2` FOREIGN KEY (`child_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `quizzes`
--
ALTER TABLE `quizzes`
  ADD CONSTRAINT `quizzes_ibfk_1` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `quiz_options`
--
ALTER TABLE `quiz_options`
  ADD CONSTRAINT `quiz_options_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `quiz_questions` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `quiz_questions`
--
ALTER TABLE `quiz_questions`
  ADD CONSTRAINT `quiz_questions_ibfk_1` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_lesson_progress`
--
ALTER TABLE `user_lesson_progress`
  ADD CONSTRAINT `user_lesson_progress_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_lesson_progress_ibfk_2` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_quiz_progress`
--
ALTER TABLE `user_quiz_progress`
  ADD CONSTRAINT `user_quiz_progress_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_quiz_progress_ibfk_2` FOREIGN KEY (`quiz_id`) REFERENCES `quizzes` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
