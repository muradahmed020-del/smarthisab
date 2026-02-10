-- ==========================================
-- স্মার্ট খাতা - ডেটাবেজ সেটআপ
-- ==========================================
-- এই SQL queries গুলো আপনার হোস্টিং প্যানেলের phpMyAdmin বা SQL ট্যাবে রান করুন

-- 1. Users টেবিল (ইউজার অ্যাকাউন্ট তথ্য)
CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(100) UNIQUE NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Hishab টেবিল (দৈনিক হিসাব)
CREATE TABLE IF NOT EXISTS `hishab` (
    `id` BIGINT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `reason` TEXT,
    `amount` DECIMAL(10,2),
    `type` VARCHAR(10),
    `date` DATE,
    INDEX `idx_user` (`user_id`),
    INDEX `idx_date` (`date`),
    INDEX `idx_user_date` (`user_id`, `date`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Baki টেবিল (বাকি হিসাব - কাস্টমার লেনদেন)
CREATE TABLE IF NOT EXISTS `baki` (
    `id` BIGINT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `name` VARCHAR(100),
    `phone` VARCHAR(20),
    `addr` TEXT,
    `reason` TEXT,
    `amount` DECIMAL(10,2),
    `type` VARCHAR(10),
    `date` DATE,
    INDEX `idx_user` (`user_id`),
    INDEX `idx_name` (`name`),
    INDEX `idx_date` (`date`),
    INDEX `idx_user_name` (`user_id`, `name`),
    INDEX `idx_user_date` (`user_id`, `date`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Savings টেবিল (সঞ্চয়)
CREATE TABLE IF NOT EXISTS `savings` (
    `id` BIGINT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `reason` TEXT,
    `amount` DECIMAL(10,2),
    `date` DATE,
    INDEX `idx_user` (`user_id`),
    INDEX `idx_date` (`date`),
    INDEX `idx_user_date` (`user_id`, `date`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Archive টেবিল (আর্কাইভ - পরিশোধিত বিল)
CREATE TABLE IF NOT EXISTS `archive` (
    `id` BIGINT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `customer` VARCHAR(100),
    `date` DATE,
    `total` DECIMAL(10,2),
    `details` LONGTEXT,
    INDEX `idx_user` (`user_id`),
    INDEX `idx_customer` (`customer`),
    INDEX `idx_date` (`date`),
    INDEX `idx_user_customer` (`user_id`, `customer`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ==========================================
-- সেটআপ সম্পন্ন!
-- ==========================================
-- এখন আপনার index.php ফাইল আপলোড করুন এবং ব্যবহার শুরু করুন
-- প্রথমে রেজিস্ট্রেশন করে নতুন অ্যাকাউন্ট তৈরি করুন
