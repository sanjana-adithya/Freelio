-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jul 10, 2025 at 08:54 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `freelio`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin`
--

CREATE TABLE `admin` (
  `admin_id` int(10) NOT NULL,
  `name` varchar(100) NOT NULL,
  `password` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin`
--

INSERT INTO `admin` (`admin_id`, `name`, `password`) VALUES
(1, 'Sanjana Adithya', '123'),
(123, 'Yasiru Lakshan', '123');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `image` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `name`, `description`, `image`) VALUES
(3, 'Tech & Development', 'Includes web, mobile, software, and game development, as well as AI, cloud, and cybersecurity.', 'image1.jpeg'),
(4, 'Design & Creative', 'Covers graphic design, UI/UX, video editing, animation, 3D modeling, and more.', 'image2.jpeg'),
(5, 'Writing & Translation', 'Encompasses content writing, copywriting, technical writing, translation, and transcription.', 'image3.jpeg'),
(6, 'Business & Admin Support', 'Includes virtual assistance, data entry, customer support, and project management.', 'image4.jpeg'),
(7, 'Sales & Marketing', 'Focuses on SEO, social media marketing, email marketing, lead generation, and advertising.', 'image5.jpeg'),
(8, 'Finance & Legal', 'Involves bookkeeping, accounting, financial analysis, tax prep, and legal consulting.', 'image6.jpeg'),
(9, 'Engineering & Architecture', 'Covers civil, mechanical, electrical engineering, CAD drafting, and architectural design.', 'image7.jpeg'),
(10, 'Education & Training', 'Includes tutoring, course creation, instructional design, and language teaching.', 'image8.jpeg'),
(11, 'Audio & Music', 'Involves voiceovers, music production, audio editing, and sound design.', 'image9.jpeg'),
(13, 'monawa hari ekk bn', 'one ekkak', 'woman-silhouette-3840x2160-19810.jpg'),
(15, 'TC-018', 'TC-018', 'Code on Screen Close-Up.jpeg');

-- --------------------------------------------------------

--
-- Table structure for table `contactus`
--

CREATE TABLE `contactus` (
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `subject` varchar(100) NOT NULL,
  `message` text NOT NULL,
  `contact_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `contactus`
--

INSERT INTO `contactus` (`name`, `email`, `subject`, `message`, `contact_id`) VALUES
('Sanjana Adithya', 'sanjana@gmail.com', 'paminillak', 'melo rahak na bn', 1),
('Sanjana Adithya', 'sanjana@gmail.com', 'paminillak', 'melo rahak na bn', 2),
('Sanjana Adithya', 'sanjana@gmail.com', 'paminillak', 'melo rahak na bn', 3);

-- --------------------------------------------------------

--
-- Table structure for table `feedback`
--

CREATE TABLE `feedback` (
  `feedback_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `freelancers_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL,
  `review` text NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `freelancers`
--

CREATE TABLE `freelancers` (
  `freelancers_id` int(10) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(10) NOT NULL,
  `profile_pic` varchar(1000) NOT NULL,
  `bio` text NOT NULL,
  `password` varchar(100) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` tinytext NOT NULL,
  `isAvailable` tinyint(4) NOT NULL,
  `category_id` int(2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `freelancers`
--

INSERT INTO `freelancers` (`freelancers_id`, `name`, `email`, `phone`, `profile_pic`, `bio`, `password`, `create_at`, `status`, `isAvailable`, `category_id`) VALUES
(150, 'Sanjana Adithyasasasa', 'san@gmail.com', '0712687889', 'uploads/684d4f0de92a7_R.jpeg', 'dghjkl;\\\'', '$2y$10$ZPRkfoOTMtlbPtSX6oGUBu1xDq.RWiJUxvDo.JwTO9OcK0BsGp2ZS', '2025-07-06 15:25:19', 'active', 1, 9),
(151, 'Sanjana Adithya', 'sanjanaadithya2003@gmail.com', '1111111111', 'uploads/686a708291039_thumb-1920-1330752.png', 'mata godak wada puluwan', '$2y$10$AkcGepFEJ1FbTsJc60Kj7uZF8JpS7/DYW0xf5qz0qyM0xcHLEoTzq', '2025-06-14 16:58:22', 'active', 1, 4),
(162, 'san', 'sanadi@gmail.com', '+947126878', 'uploads/68525a9b57d41_best-gifs11-trippy.gif', 'asdsfghjkjlk;lkjhgfds', '$2y$10$Ak0NGDC1HWLYaNB2pCTSqeXOa95Yra6z7RGXLC6vdWjVh5plt5gKC', '2025-07-06 05:05:51', 'active', 1, 8),
(163, 'Arthur Morgan', 'Test1@gmail.com', '0712687889', 'uploads/6868b610d2d05_red-dead-redemption-art-o8-1920x1080.jpg', 'mata mukuth ba bn', '$2y$10$5GegmoGrmge6fqBEs.VyR.XDHS/.hEDVScaU9/nd6uNmS78PXFwdm', '2025-07-06 12:36:46', 'inactive', 1, 11),
(164, 'Test2@gmail.com', 'Test2@gmail.com', '0712687889', 'uploads/686a708291039_thumb-1920-1330752.png', 'ssss', '$2y$10$MzcRQTS6LFgeqZbLcislpuulzCPqDpHLYpmizbphNLedsuxjrVvte', '2025-07-06 14:27:07', 'active', 1, 6),
(165, 'Test4@gmail.com', 'Test4@gmail.com', '0712687889', 'uploads/686a9bb0da7a6_wp2614344.jpg', 'asa', '$2y$10$bVK4AOgrOU1dVHbMjmpnZelE5GNcO9RzXA.06X0fpO/2sbF4GOUMy', '2024-05-10 12:12:59', 'active', 1, 10),
(166, 'TC 007', 'Testcase1@gmail.com', '0711234567', 'uploads/686fe6ac92fab_red-dead-redemption-art-o8-1920x1080.jpg', 'web developer, mobile app developer, software engineer', '$2y$10$yrWMhQcWVMx0BEm8tRzUKu2QL8NhAqZ7v3i3O4.eBAg7CNHvT7duK', '2025-07-10 16:13:32', 'active', 1, 3);

-- --------------------------------------------------------

--
-- Table structure for table `gigs`
--

CREATE TABLE `gigs` (
  `gig_id` int(11) NOT NULL,
  `freelancer_id` int(11) NOT NULL,
  `title` text NOT NULL,
  `budget` decimal(10,2) NOT NULL,
  `description` text NOT NULL,
  `category_id` int(11) NOT NULL,
  `status` varchar(255) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `image_path` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `gigs`
--

INSERT INTO `gigs` (`gig_id`, `freelancer_id`, `title`, `budget`, `description`, `category_id`, `status`, `create_at`, `image_path`) VALUES
(1, 151, 'website hadanna puluwan', 1000.00, 'web hadanna puluwn', 3, 'active', '2025-07-07 21:58:26', 'uploads/gigs/gig_684dab71ddf98.jpg'),
(2, 161, 'gig ekk bn', 100.00, 'gig ekk yako meka', 11, 'active', '2025-07-08 01:37:25', 'uploads/gigs/gig_684dab71ddf98.jpg'),
(4, 151, 'gig ekka bn gig ekk', 333.00, 'cvcvcvcv', 3, 'active', '2025-07-08 01:38:22', 'uploads/gigs/gig_686c5b76a4764_red-dead-redemption-2-takes-over-dh-1920x1080.jpg'),
(6, 161, 'dsdsd', 232.00, 'sddsd', 9, 'active', '2025-07-06 17:44:43', 'uploads/gigs/gig_6850f2419f795.png'),
(7, 151, 'halo kohomda', 25.00, 'hiiiiii', 11, 'active', '2025-07-08 01:37:17', 'uploads/gigs/gig_6850f29ee784e.png'),
(8, 151, 'Gig test', 100.65, 'gig test 1', 3, 'active', '2025-07-08 01:37:13', 'uploads/gigs/gig_6851df077dcbd.gif'),
(9, 151, 'Gig test 2', 100.55, 'gig test 2', 5, 'active', '2025-07-07 23:41:02', 'uploads/gigs/gig_686c5b0ea0be9_red-dead-redemption-art-o8-1920x1080.jpg'),
(10, 163, 'Test1@gmail.com', 1212.00, 'Test1@gmail.com', 11, 'active', '2025-07-05 05:22:21', 'uploads/gigs/gig_6868b6798ee01.jpg'),
(11, 163, 'gig test gig test', 100.00, 'session eka test karanna damme', 11, 'active', '2025-07-10 12:02:29', 'uploads/gigs/gig_686da71d0bfd3.png'),
(13, 166, 'I will develop a responsive and modern website for your business', 50.00, 'Are you looking for a skilled and reliable developer to bring your digital vision to life? I specialize in creating high-quality, responsive, and user-friendly websites and web applications that drive engagement and achieve business goals.', 3, 'active', '2025-07-10 18:13:10', 'uploads/gigs/gig_686ff313afec1.png'),
(14, 166, 'TC0013', 11.00, 'TC0013', 11, 'active', '2025-07-10 18:40:09', 'uploads/gigs/gig_687000e2a4937.png');

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `message_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `gig_id` int(11) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message_text` text NOT NULL,
  `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
  `message_status` varchar(10) DEFAULT 'unread',
  `action` tinyint(4) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `messages`
--

INSERT INTO `messages` (`message_id`, `sender_id`, `receiver_id`, `gig_id`, `subject`, `message_text`, `timestamp`, `message_status`, `action`) VALUES
(56, 15, 163, 11, 'Regarding your Gig: gig test gig test', 'adooo', '2025-07-09 17:02:00', 'read', 0),
(57, 15, 151, 4, 'Regarding your Gig: gig ekka bn gig ekk', 'wwwwwwwww', '2025-07-09 17:02:51', 'read', 1),
(58, 15, 163, 11, 'mukuthma barida bn ithin', 'hiii...', '2025-07-09 17:05:08', 'read', 1),
(59, 8, 163, 11, 'Subject:', 'Message:', '2025-07-09 17:37:49', 'read', 1),
(60, 8, 163, 11, 'RDR2', 'machan Arthur Morgan', '2025-07-09 22:36:48', 'read', 1),
(61, 8, 163, 11, 'Regarding your Gig: gig test gig test', 'jkdhaskjhdkdajhfk', '2025-07-10 10:47:12', 'read', 1),
(62, 8, 163, 11, 'dsd', 'asdfghjkl', '2025-07-10 17:06:03', 'unread', NULL),
(63, 8, 166, 13, 'Regarding your Gig: I will develop a responsive and modern website for your business', 'I want to create a website for my business', '2025-07-10 23:02:43', 'read', 1),
(64, 8, 166, 13, 'Regarding your Gig: I will develop a responsive and modern website for your business', 'TC-005', '2025-07-10 23:06:55', 'read', 1),
(65, 8, 166, 13, 'Regarding your Gig: I will develop a responsive and modern website for your business', 'TC 0015', '2025-07-10 23:43:38', 'read', 1);

-- --------------------------------------------------------

--
-- Table structure for table `payment`
--

CREATE TABLE `payment` (
  `payment_id` int(11) NOT NULL,
  `contract_id` int(11) NOT NULL,
  `amount` int(11) NOT NULL,
  `status` int(11) NOT NULL,
  `payment_date` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `project`
--

CREATE TABLE `project` (
  `project_id` int(11) NOT NULL,
  `gig_id` int(11) NOT NULL,
  `freelancers_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `description` varchar(500) NOT NULL,
  `status` varchar(100) NOT NULL,
  `start_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `end_date` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `project`
--

INSERT INTO `project` (`project_id`, `gig_id`, `freelancers_id`, `user_id`, `description`, `status`, `start_date`, `end_date`) VALUES
(1, 11, 163, 15, 'session eka test karanna damme', 'Completed', '2025-07-08 18:30:00', '2025-07-15 18:30:00'),
(2, 11, 163, 15, 'ballo', 'Completed', '2025-07-08 18:30:00', '2025-07-08 18:30:00'),
(3, 11, 163, 15, 'hari hari hutto mn karala dennam', 'In Progress (50%)', '2025-07-08 18:30:00', '2025-08-06 18:30:00'),
(4, 11, 163, 8, 'hari ABC compny eke POS system ekka PHP walin', 'In Progress (50%)', '2025-07-08 18:30:00', '2025-07-15 18:30:00'),
(5, 4, 163, 15, 'cc', 'Not Started', '2025-07-08 18:30:00', '2025-07-15 18:30:00'),
(6, 11, 163, 8, 'oo kiyapan', 'In Progress (25%)', '2025-07-08 18:30:00', '2025-07-15 18:30:00'),
(7, 11, 163, 8, 'slkjsdkjsbfknb', 'Completed', '2025-07-09 18:30:00', '2025-07-16 18:30:00'),
(8, 13, 166, 8, 'OK, I\'ll create  your website', 'Completed', '2025-07-09 18:30:00', '2025-07-16 18:30:00'),
(9, 13, 166, 8, 'TC 006', 'Completed', '2025-07-09 18:30:00', '2025-07-16 18:30:00'),
(10, 13, 166, 8, 'TC 0015', 'Not Started', '2025-07-09 18:30:00', '2025-07-16 18:30:00');

-- --------------------------------------------------------

--
-- Table structure for table `project_submissions`
--

CREATE TABLE `project_submissions` (
  `submission_id` int(11) NOT NULL,
  `freelancer_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `submission_file_path` varchar(255) NOT NULL,
  `submission_message` text NOT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `project_submissions`
--

INSERT INTO `project_submissions` (`submission_id`, `freelancer_id`, `user_id`, `submission_file_path`, `submission_message`, `submitted_at`, `status`) VALUES
(1, 165, 10, 'submission_68527e8c9e73d3.49629088.pdf', '', '2025-06-18 08:53:32', 'accepted'),
(2, 165, 10, 'submission_6852809429d700.53139717.pdf', '', '2025-06-18 09:02:12', 'accepted'),
(3, 165, 10, 'submission_685281a6b39d18.80070673.pdf', 'rgfv', '2025-06-18 09:06:46', 'accepted'),
(4, 167, 10, 'submission_685287e2a49605.41247854.pdf', '', '2025-06-18 09:33:22', 'accepted'),
(5, 151, 8, 'submission_68529325b38f41.54359828.png', '', '2025-06-18 10:21:25', 'accepted'),
(6, 163, 15, 'submission_686e7f796592c3.26331140.png', 'check one', '2025-07-09 14:40:57', NULL),
(7, 163, 15, 'submission_686e8baf26c8e4.38195091.png', 'test one two', '2025-07-09 15:33:03', NULL),
(8, 163, 8, 'submission_686f4d1295ebe7.83629396.png', 'fnskbdkjb', '2025-07-10 05:18:10', NULL),
(9, 166, 8, 'submission_686ff9cb7f4495.97988499.pdf', '', '2025-07-10 17:35:07', NULL),
(10, 166, 8, 'submission_686ffaf3bfc8c2.31978104.zip', 'TC 006', '2025-07-10 17:40:03', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `proposal`
--

CREATE TABLE `proposal` (
  `proposal_id` int(11) NOT NULL,
  `gig_id` int(11) NOT NULL,
  `freelancer_id` int(11) NOT NULL,
  `text` text NOT NULL,
  `status` tinyint(4) NOT NULL,
  `create_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `ratings`
--

CREATE TABLE `ratings` (
  `rating_id` int(11) NOT NULL,
  `contract_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `freelancer_id` int(11) NOT NULL,
  `rating` int(1) NOT NULL,
  `review` text NOT NULL,
  `create_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `user`
--

CREATE TABLE `user` (
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(10) NOT NULL,
  `password` varchar(100) NOT NULL,
  `profile_pic` mediumtext NOT NULL,
  `isAvailable` tinyint(4) NOT NULL,
  `create_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user`
--

INSERT INTO `user` (`user_id`, `name`, `email`, `phone`, `password`, `profile_pic`, `isAvailable`, `create_at`) VALUES
(1, 'yasiru', 'k@gmail.com', '0717594693', '$2y$10$cBRrO/xOntMoEluWMd0a9uK4DKVCDZFUZGXD3kXCZbpt0AZrCddom', 'uploads/6846767aa81c2.jpeg', 1, '2025-07-06 14:45:36'),
(2, 'yasiru', 'l@gmail.com', '0717594693', '$2y$10$xV5S9LI7FoaGQpZlRqPnGuBpTZc.RlzbdI45rsd34zopg5LJ7i.Mu', 'uploads/6846767aa81c2.jpeg', 1, '2025-07-06 14:18:51'),
(3, 'yasiru', 'u@gmail.com', '0717594693', '$2y$10$Yqhqs8H.ZWopWAP.lW2YKeSFw4AQL14G.Rm2/mcDQNZJng33istui', 'uploads/6846767aa81c2.jpeg', 1, '2025-07-06 14:19:47'),
(5, 'Sanjana Adithya', 'sanjanaadithya@gmail.com', '0712687889', '$2y$10$GeLWfhrgZ2Pfm74wxQuBjeqKJHvtCC1ENMvsp/tWTHQI4OiuiAxhW', 'uploads/6843d56033754.jpg', 0, '2025-07-27 15:39:50'),
(6, 'Dulara', 'dulara@gmail.com', '0712687889', '$2y$10$i2FBGdPEaZj6aVG8Wy3Mte6PKSihf/kuZkdTFXm.vkXX5i3zQrRP6', 'uploads/6846767aa81c2.jpeg', 1, '2025-07-06 14:21:50'),
(7, 'Sanjana Adithya', 'san@gmail.com', '0712687889', '$2y$10$xy3v5B6UzMXj0F.MWW4lfOgCHfg.FQf4.H2bZWpMmv5CGiSbW3jaG', 'uploads/6846ad95b8020.jpg', 1, '2025-07-06 14:21:52'),
(8, 'Sanjana Adithya', 'sanjanaadithya2003@gmail.com', '0712687889', '$2y$10$mam5GyGncBshr.V/HRf4oOEKqdUGpduRf36z.4kN6qIzjzbiAZkMy', 'uploads/6846ad95b8020.jpg', 1, '2025-07-06 14:19:53'),
(14, '22@gmail.com', '22@gmail.com', '3233333333', '$2y$10$GQ9jC7KzQpyfqpBSYz4kTOOwzB/y8TBaK4lOa8QkH2/J629pm7p2S', 'uploads/6851db803affb.png', 0, '2025-07-06 15:39:28'),
(15, 'Test3@gmail.com', 'Test3@gmail.com', '0712687889', '$2y$10$RhHLyXY8z0WbjwNdVkvZoOaI3eCxPU6v8m.NRc9VVKzcqCKwL0u/W', 'uploads/686a9ad400119.png', 1, '2025-03-10 15:48:35');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`admin_id`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`);

--
-- Indexes for table `contactus`
--
ALTER TABLE `contactus`
  ADD PRIMARY KEY (`contact_id`);

--
-- Indexes for table `feedback`
--
ALTER TABLE `feedback`
  ADD PRIMARY KEY (`feedback_id`);

--
-- Indexes for table `freelancers`
--
ALTER TABLE `freelancers`
  ADD PRIMARY KEY (`freelancers_id`);

--
-- Indexes for table `gigs`
--
ALTER TABLE `gigs`
  ADD PRIMARY KEY (`gig_id`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`message_id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`),
  ADD KEY `gig_id` (`gig_id`);

--
-- Indexes for table `payment`
--
ALTER TABLE `payment`
  ADD PRIMARY KEY (`payment_id`);

--
-- Indexes for table `project`
--
ALTER TABLE `project`
  ADD PRIMARY KEY (`project_id`);

--
-- Indexes for table `project_submissions`
--
ALTER TABLE `project_submissions`
  ADD PRIMARY KEY (`submission_id`);

--
-- Indexes for table `proposal`
--
ALTER TABLE `proposal`
  ADD PRIMARY KEY (`proposal_id`);

--
-- Indexes for table `ratings`
--
ALTER TABLE `ratings`
  ADD PRIMARY KEY (`rating_id`);

--
-- Indexes for table `user`
--
ALTER TABLE `user`
  ADD PRIMARY KEY (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin`
--
ALTER TABLE `admin`
  MODIFY `admin_id` int(10) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=124;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `contactus`
--
ALTER TABLE `contactus`
  MODIFY `contact_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `feedback`
--
ALTER TABLE `feedback`
  MODIFY `feedback_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `freelancers`
--
ALTER TABLE `freelancers`
  MODIFY `freelancers_id` int(10) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=167;

--
-- AUTO_INCREMENT for table `gigs`
--
ALTER TABLE `gigs`
  MODIFY `gig_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `message_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

--
-- AUTO_INCREMENT for table `payment`
--
ALTER TABLE `payment`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `project`
--
ALTER TABLE `project`
  MODIFY `project_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `project_submissions`
--
ALTER TABLE `project_submissions`
  MODIFY `submission_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `proposal`
--
ALTER TABLE `proposal`
  MODIFY `proposal_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `ratings`
--
ALTER TABLE `ratings`
  MODIFY `rating_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `user`
--
ALTER TABLE `user`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
