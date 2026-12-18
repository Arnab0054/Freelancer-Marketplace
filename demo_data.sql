-- ===================================================
-- Freelancer Marketplace - DEMO DATA
-- ===================================================
-- Run this AFTER importing database.sql (and after running
-- setup_admin.php once to create the admin account).
--
-- Import order:
--   1. database.sql
--   2. setup_admin.php  (visit in browser once, then delete it)
--   3. demo_data.sql    (this file — phpMyAdmin > Import, or:
--                        mysql -u root -p freelancer_marketplace < demo_data.sql)
--
-- All demo users share the same password so you can log in
-- as any of them during your demo:
--
--      Password for every demo user:  Demo@1234
--
-- (Their emails are listed next to each name below.)
-- ===================================================

USE freelancer_marketplace;

-- ---------------------------------------------------
-- USERS (10 demo accounts — everyone can post AND apply to jobs)
-- password hash below = "Demo@1234" (bcrypt, works with PHP password_verify)
-- ---------------------------------------------------
INSERT INTO users (id, name, email, password, role, phone, bio, skills, profile_pic, is_trusted, status, created_at) VALUES
(101, 'Rafiul Islam',   'rafiul@example.com',  '$2b$10$O/9wJnftJBZYRz3rl9hO8OLANbAaQfB2GJ88OB88ad2Hg8FnfdqVq', 'user', '01711000101', 'Full-stack web developer with 4 years of experience building business websites and admin panels.', 'PHP, MySQL, JavaScript, Laravel', 'default.png', 1, 'active', '2025-01-05 10:15:00'),
(102, 'Nusrat Jahan',   'nusrat@example.com',  '$2b$10$O/9wJnftJBZYRz3rl9hO8OLANbAaQfB2GJ88OB88ad2Hg8FnfdqVq', 'user', '01711000102', 'UI/UX designer who loves clean, minimal interfaces and mobile-first design.', 'Figma, Adobe XD, HTML, CSS', 'default.png', 1, 'active', '2025-01-06 09:20:00'),
(103, 'Tanvir Ahmed',   'tanvir@example.com',  '$2b$10$O/9wJnftJBZYRz3rl9hO8OLANbAaQfB2GJ88OB88ad2Hg8FnfdqVq', 'user', '01711000103', 'Content writer and SEO specialist. I write blog posts, product descriptions, and landing pages.', 'Content Writing, SEO, Copywriting', 'default.png', 0, 'active', '2025-01-08 14:40:00'),
(104, 'Farzana Akter',  'farzana@example.com', '$2b$10$O/9wJnftJBZYRz3rl9hO8OLANbAaQfB2GJ88OB88ad2Hg8FnfdqVq', 'user', '01711000104', 'Small business owner looking for reliable freelancers to build and maintain my online store.', 'Project Management', 'default.png', 0, 'active', '2025-01-10 11:00:00'),
(105, 'Shakib Hasan',   'shakib@example.com',  '$2b$10$O/9wJnftJBZYRz3rl9hO8OLANbAaQfB2GJ88OB88ad2Hg8FnfdqVq', 'user', '01711000105', 'Mobile app developer specializing in Flutter and React Native cross-platform apps.', 'Flutter, React Native, Firebase', 'default.png', 1, 'active', '2025-01-12 16:25:00'),
(106, 'Mim Akter',      'mim@example.com',     '$2b$10$O/9wJnftJBZYRz3rl9hO8OLANbAaQfB2GJ88OB88ad2Hg8FnfdqVq', 'user', '01711000106', 'Graphic designer focused on logo design, branding, and social media creatives.', 'Photoshop, Illustrator, Branding', 'default.png', 0, 'active', '2025-01-14 08:50:00'),
(107, 'Imran Kabir',    'imran@example.com',   '$2b$10$O/9wJnftJBZYRz3rl9hO8OLANbAaQfB2GJ88OB88ad2Hg8FnfdqVq', 'user', '01711000107', 'Startup founder hiring freelancers for various web and marketing projects.', 'Business Strategy', 'default.png', 0, 'active', '2025-01-16 12:05:00'),
(108, 'Sadia Islam',    'sadia@example.com',   '$2b$10$O/9wJnftJBZYRz3rl9hO8OLANbAaQfB2GJ88OB88ad2Hg8FnfdqVq', 'user', '01711000108', 'Digital marketer with experience running Facebook and Google ad campaigns.', 'Digital Marketing, Facebook Ads, Google Ads', 'default.png', 1, 'active', '2025-01-18 15:30:00'),
(109, 'Arafat Rahman',  'arafat@example.com',  '$2b$10$O/9wJnftJBZYRz3rl9hO8OLANbAaQfB2GJ88OB88ad2Hg8FnfdqVq', 'user', '01711000109', 'WordPress developer who builds custom themes, plugins, and e-commerce sites.', 'WordPress, WooCommerce, PHP', 'default.png', 0, 'active', '2025-01-20 10:10:00'),
(110, 'Lamia Chowdhury','lamia@example.com',   '$2b$10$O/9wJnftJBZYRz3rl9hO8OLANbAaQfB2GJ88OB88ad2Hg8FnfdqVq', 'user', '01711000110', 'Video editor and motion graphics artist for YouTube channels and ads.', 'Premiere Pro, After Effects, Motion Graphics', 'default.png', 0, 'active', '2025-01-22 13:45:00');

-- ---------------------------------------------------
-- JOBS (posted by the "client-ish" users above — Farzana, Imran, Sadia, Rafiul, etc.)
-- ---------------------------------------------------
INSERT INTO jobs (id, client_id, title, description, category, budget, is_urgent, is_featured, status, created_at) VALUES
(201, 104, 'Build an Online Shop for Handmade Jewelry',      'Need a responsive e-commerce site with product catalog, cart, and mobile payment integration (bKash/Nagad).', 'Web Development', 25000.00, 0, 1, 'completed', '2025-02-01 09:00:00'),
(202, 107, 'Redesign Startup Landing Page',                  'Looking for a modern, conversion-focused landing page redesign for our SaaS product. Figma file will be provided.', 'UI/UX Design',     12000.00, 1, 1, 'completed', '2025-02-03 10:30:00'),
(203, 107, 'Write 15 SEO Blog Articles for Tech Niche',      'Need 15 articles (800-1000 words each) about software development trends, optimized for SEO.', 'Content Writing',   9000.00, 0, 0, 'hired', '2025-02-05 11:15:00'),
(204, 104, 'Flutter App for Local Delivery Service',         'Cross-platform delivery tracking app with live order status and push notifications.', 'Mobile Development', 40000.00, 1, 1, 'open', '2025-02-07 14:00:00'),
(205, 108, 'Logo & Brand Identity for Coffee Shop',          'Need a full brand identity package: logo, color palette, and social media templates.', 'Graphic Design',     7000.00, 0, 0, 'completed', '2025-02-09 15:20:00'),
(206, 107, 'WordPress Site Migration & Speed Optimization',  'Migrate existing WordPress site to new hosting and optimize page load speed.', 'Web Development',   10000.00, 0, 0, 'open', '2025-02-11 09:45:00'),
(207, 104, 'Facebook & Google Ads Campaign Setup',           'Need someone to set up and manage ad campaigns for a new product launch, 1-month contract.', 'Digital Marketing', 15000.00, 1, 0, 'hired', '2025-02-13 16:10:00'),
(208, 108, 'YouTube Intro/Outro Video Editing',              'Need 5 short intro/outro videos with motion graphics for a YouTube channel.', 'Video Editing',      6000.00, 0, 0, 'open', '2025-02-15 12:25:00'),
(209, 107, 'Custom Admin Dashboard in Laravel',              'Need a custom admin dashboard with charts, user management, and role-based access.', 'Web Development',   30000.00, 0, 1, 'open', '2025-02-17 10:05:00'),
(210, 104, 'Mobile App UI Kit Design (15 screens)',          'Need clean UI designs for a fitness tracking app, 15 screens, Figma source files.', 'UI/UX Design',      11000.00, 0, 0, 'open', '2025-02-19 13:35:00');

-- ---------------------------------------------------
-- APPLICATIONS (freelancers applying to jobs)
-- ---------------------------------------------------
INSERT INTO applications (id, job_id, freelancer_id, proposal, bid_amount, status, created_at) VALUES
(301, 201, 101, 'I have built several e-commerce sites with bKash integration. I can deliver this in 3 weeks.', 24000.00, 'hired',    '2025-02-01 12:00:00'),
(302, 201, 109, 'I specialize in WooCommerce and can set this up quickly on WordPress.', 22000.00, 'rejected', '2025-02-01 13:10:00'),
(303, 202, 102, 'I would love to redesign your landing page with a focus on conversions. Portfolio attached.', 11500.00, 'hired',    '2025-02-03 11:00:00'),
(304, 203, 103, 'I write technical/SEO content regularly and can deliver 3 articles per week.', 8500.00, 'hired',   '2025-02-05 12:00:00'),
(305, 203, 110, 'I can also write content but video editing is my main focus — happy to help though.', 9000.00, 'rejected', '2025-02-05 14:30:00'),
(306, 204, 105, 'I have shipped 3 Flutter delivery apps before, including live tracking with Firebase.', 38000.00, 'pending',  '2025-02-07 15:00:00'),
(307, 205, 106, 'I design brand identities for cafes and restaurants regularly. Here is my portfolio.', 6500.00, 'hired',    '2025-02-09 16:00:00'),
(308, 206, 109, 'I have optimized many WordPress sites for speed using caching and CDN.', 9500.00, 'pending',  '2025-02-11 10:30:00'),
(309, 207, 108, 'I run performance-based ad campaigns and can start immediately.', 14000.00, 'hired',    '2025-02-13 17:00:00'),
(310, 208, 110, 'I can create 5 branded intro/outro videos within a week.', 5500.00, 'pending',  '2025-02-15 13:00:00'),
(311, 209, 101, 'I build Laravel admin dashboards with Chart.js and role-based permissions regularly.', 29000.00, 'pending',  '2025-02-17 11:00:00'),
(312, 210, 102, 'I can design a clean, modern fitness app UI kit with all 15 screens.', 10500.00, 'pending',  '2025-02-19 14:00:00');

-- ---------------------------------------------------
-- HIRES (jobs where a freelancer was hired)
-- ---------------------------------------------------
INSERT INTO hires (id, job_id, freelancer_id, client_id, status, hired_at, completed_at) VALUES
(401, 201, 101, 104, 'completed',   '2025-02-01 18:00:00', '2025-02-20 10:00:00'),
(402, 202, 102, 107, 'completed',   '2025-02-03 18:00:00', '2025-02-14 09:00:00'),
(403, 203, 103, 107, 'in_progress', '2025-02-05 18:00:00', NULL),
(404, 205, 106, 108, 'completed',   '2025-02-09 18:00:00', '2025-02-18 12:00:00'),
(405, 207, 108, 104, 'in_progress', '2025-02-13 18:00:00', NULL);

-- ---------------------------------------------------
-- RATINGS (only for completed hires)
-- ---------------------------------------------------
INSERT INTO ratings (id, job_id, freelancer_id, client_id, rating, review, created_at) VALUES
(501, 201, 101, 104, 5, 'Excellent work! Delivered on time and the site works perfectly on mobile.', '2025-02-20 11:00:00'),
(502, 202, 102, 107, 5, 'Amazing design sense, our conversion rate improved right after launch.', '2025-02-14 10:00:00'),
(503, 205, 106, 108, 4, 'Great logo design, just took a bit longer than expected on revisions.', '2025-02-18 13:00:00');

-- ---------------------------------------------------
-- PORTFOLIO (freelancers showcasing past work)
-- ---------------------------------------------------
INSERT INTO portfolio (id, user_id, title, description, image, project_link, created_at) VALUES
(601, 101, 'E-commerce Platform for Boutique Store', 'Full-stack MERN e-commerce build with admin panel and payment gateway.', 'default.png', 'https://example.com/project1', '2025-01-06 10:00:00'),
(602, 101, 'School Management System',               'Laravel-based system for attendance, grading, and fee management.', 'default.png', 'https://example.com/project2', '2025-01-06 10:05:00'),
(603, 102, 'Fintech Mobile App UI Kit',               'Complete UI kit for a digital wallet app, 20+ screens in Figma.', 'default.png', 'https://example.com/project3', '2025-01-07 09:00:00'),
(604, 106, 'Restaurant Branding Package',              'Logo, menu design, and social media kit for a local restaurant chain.', 'default.png', 'https://example.com/project4', '2025-01-15 09:00:00'),
(605, 105, 'Fitness Tracker App (Flutter)',            'Cross-platform fitness app with step counter and workout plans.', 'default.png', 'https://example.com/project5', '2025-01-13 11:00:00');

-- ---------------------------------------------------
-- BOOKMARKS (freelancers saving jobs for later)
-- ---------------------------------------------------
INSERT INTO bookmarks (id, user_id, job_id, created_at) VALUES
(701, 105, 209, '2025-02-17 12:00:00'),
(702, 109, 204, '2025-02-07 16:00:00'),
(703, 110, 209, '2025-02-17 13:00:00'),
(704, 101, 208, '2025-02-15 14:00:00');

-- ---------------------------------------------------
-- MESSAGES (simple chat between client & freelancer on a job)
-- ---------------------------------------------------
INSERT INTO messages (id, sender_id, receiver_id, job_id, message, is_read, created_at) VALUES
(801, 104, 101, 201, 'Hi Rafiul, thanks for applying! Can you share a live demo of a similar store you built?', 1, '2025-02-01 13:30:00'),
(802, 101, 104, 201, 'Sure! Here is the link: https://example.com/demo-store — let me know if this matches what you need.', 1, '2025-02-01 14:00:00'),
(803, 104, 101, 201, 'This looks great, you are hired. Let us get started this week.', 1, '2025-02-01 18:05:00'),
(804, 107, 102, 202, 'Hi Nusrat, loved your portfolio. When can you start on the landing page?', 1, '2025-02-03 12:00:00'),
(805, 102, 107, 202, 'I can start tomorrow and share the first draft within 4 days.', 0, '2025-02-03 12:20:00'),
(806, 108, 106, 205, 'Can you also include an Instagram highlight icon set with the branding?', 0, '2025-02-09 17:00:00');

-- ---------------------------------------------------
-- NOTIFICATIONS
-- ---------------------------------------------------
INSERT INTO notifications (id, user_id, message, link, is_read, created_at) VALUES
(901, 101, 'Your application for "Build an Online Shop for Handmade Jewelry" was accepted!', '/freelancer-marketplace/user/job_details.php?id=201', 1, '2025-02-01 18:05:00'),
(902, 104, 'Rafiul Islam applied to your job "Build an Online Shop for Handmade Jewelry".',      '/freelancer-marketplace/user/view_applications.php?job_id=201', 1, '2025-02-01 12:05:00'),
(903, 102, 'Your application for "Redesign Startup Landing Page" was accepted!',                '/freelancer-marketplace/user/job_details.php?id=202', 1, '2025-02-03 18:05:00'),
(904, 106, 'You received a new 4-star rating on "Logo & Brand Identity for Coffee Shop".',      '/freelancer-marketplace/user/public_profile.php?id=106', 0, '2025-02-18 13:05:00'),
(905, 105, 'Your application for "Flutter App for Local Delivery Service" is pending review.',  '/freelancer-marketplace/user/my_applications.php', 0, '2025-02-07 15:05:00'),
(906, 109, 'New job posted matching your skills: "WordPress Site Migration & Speed Optimization".', '/freelancer-marketplace/user/job_details.php?id=206', 0, '2025-02-11 10:00:00');
