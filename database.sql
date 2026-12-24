-- پایگاه داده سایت آشپزی «آشپزی من»
-- طراحی و پیاده‌سازی: زینب احمدی

CREATE DATABASE IF NOT EXISTS `ashpazi_man`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `ashpazi_man`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `favorites`;
DROP TABLE IF EXISTS `contact_messages`;
DROP TABLE IF EXISTS `survey_answers`;
DROP TABLE IF EXISTS `likes`;
DROP TABLE IF EXISTS `ratings`;
DROP TABLE IF EXISTS `comments`;
DROP TABLE IF EXISTS `recipe_images`;
DROP TABLE IF EXISTS `recipe_steps`;
DROP TABLE IF EXISTS `ingredients`;
DROP TABLE IF EXISTS `recipes`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;

SET FOREIGN_KEY_CHECKS = 1;

-- ۱. جدول کاربران
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `phone` VARCHAR(20) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('user', 'admin') NOT NULL DEFAULT 'user',
  `remember_token` VARCHAR(128) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_users_email` (`email`),
  UNIQUE KEY `uniq_users_phone` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ۲. جدول دسته‌بندی‌ها و زیرمنوها
CREATE TABLE `categories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(100) NOT NULL,
  `parent_id` INT UNSIGNED DEFAULT NULL,
  `description` VARCHAR(255) DEFAULT NULL,
  `icon` VARCHAR(30) DEFAULT '🍽️',
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_categories_slug` (`slug`),
  KEY `idx_categories_parent` (`parent_id`),
  CONSTRAINT `fk_categories_parent` FOREIGN KEY (`parent_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ۳. جدول غذاها / دستورهای پخت
CREATE TABLE `recipes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` INT UNSIGNED NOT NULL,
  `subcategory_id` INT UNSIGNED DEFAULT NULL,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(180) NOT NULL,
  `slug` VARCHAR(180) NOT NULL,
  `short_description` TEXT NOT NULL,
  `prep_time` INT UNSIGNED NOT NULL DEFAULT 15,
  `cook_time` INT UNSIGNED NOT NULL DEFAULT 30,
  `servings` INT UNSIGNED NOT NULL DEFAULT 4,
  `difficulty` ENUM('آسان', 'متوسط', 'سخت') NOT NULL DEFAULT 'متوسط',
  `calories` VARCHAR(60) DEFAULT NULL,
  `cooking_tips` TEXT DEFAULT NULL,
  `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
  `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_recipes_slug` (`slug`),
  KEY `idx_recipes_category` (`category_id`),
  KEY `idx_recipes_subcategory` (`subcategory_id`),
  CONSTRAINT `fk_recipes_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_recipes_subcategory` FOREIGN KEY (`subcategory_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_recipes_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ۴. جدول مواد اولیه
CREATE TABLE `ingredients` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `recipe_id` INT UNSIGNED NOT NULL,
  `item_name` VARCHAR(160) NOT NULL,
  `amount` VARCHAR(100) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_ingredients_recipe` (`recipe_id`),
  CONSTRAINT `fk_ingredients_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ۵. جدول مراحل پخت
CREATE TABLE `recipe_steps` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `recipe_id` INT UNSIGNED NOT NULL,
  `step_number` INT UNSIGNED NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `instruction` TEXT NOT NULL,
  `image_path` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_steps_recipe` (`recipe_id`),
  CONSTRAINT `fk_steps_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ۶. جدول گالری تصاویر دستور پخت (نهایی، یک‌جای مواد اولیه، مراحل پخت)
CREATE TABLE `recipe_images` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `recipe_id` INT UNSIGNED NOT NULL,
  `image_type` ENUM('final', 'ingredients', 'step') NOT NULL DEFAULT 'final',
  `image_path` VARCHAR(255) NOT NULL,
  `title` VARCHAR(160) NOT NULL,
  `alt_text` VARCHAR(255) NOT NULL,
  `sort_order` INT NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_images_recipe` (`recipe_id`),
  CONSTRAINT `fk_images_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ۷. جدول دیدگاه‌های کاربران
CREATE TABLE `comments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `recipe_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `comment_text` TEXT NOT NULL,
  `status` ENUM('approved', 'hidden') NOT NULL DEFAULT 'approved',
  `is_reported` TINYINT(1) NOT NULL DEFAULT 0,
  `report_reason` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_comments_recipe` (`recipe_id`),
  KEY `idx_comments_user` (`user_id`),
  CONSTRAINT `fk_comments_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ۸. جدول امتیازدهی ۵ ستاره
CREATE TABLE `ratings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `recipe_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rating_user_recipe` (`recipe_id`, `user_id`),
  CONSTRAINT `fk_ratings_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_ratings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ۹. جدول لایک و دیسلایک (یک واکنش فعال برای هر کاربر در هر دستور)
CREATE TABLE `likes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `recipe_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `reaction` ENUM('like', 'dislike') NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_like_user_recipe` (`recipe_id`, `user_id`),
  CONSTRAINT `fk_likes_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_likes_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ۱۰. جدول پاسخ‌های نظرسنجی
CREATE TABLE `survey_answers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `satisfaction` ENUM('خیلی زیاد', 'زیاد', 'متوسط', 'کم', 'خیلی کم') NOT NULL,
  `favorite_content` ENUM('غذای ایرانی', 'فست‌فود', 'دسر', 'غذای سالم') NOT NULL,
  `site_rating` TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `suggestion` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_survey_user` (`user_id`),
  CONSTRAINT `fk_survey_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- جدول علاقه‌مندی‌ها
CREATE TABLE `favorites` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `recipe_id` INT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_fav_user_recipe` (`user_id`, `recipe_id`),
  CONSTRAINT `fk_favorites_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_favorites_recipe` FOREIGN KEY (`recipe_id`) REFERENCES `recipes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ۱۲. جدول پیام‌های تماس با ما
CREATE TABLE `contact_messages` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `full_name` VARCHAR(120) NOT NULL,
  `email` VARCHAR(160) NOT NULL,
  `subject` VARCHAR(180) NOT NULL,
  `message` TEXT NOT NULL,
  `is_read` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- داده‌های اولیه سایت

-- کاربران نمونه
-- مدیر: admin@ashpaziman.ir / رمز: admin123
-- کاربر عادی: zeinab@ashpaziman.ir / رمز: 123456
INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `password_hash`, `role`) VALUES
(1, 'مدیر آشپزی من', 'admin@ashpaziman.ir', '09120000001', '$2y$10$L1C5ty7vuq6fp.l0NLlbAeRuC6nBw18Q.JZBQiJe9pdUgysaf2FfG', 'admin'),
(2, 'زینب احمدی', 'zeinab@ashpaziman.ir', '09121112233', '$2y$10$h01MYuR7OILNIeHF0CIfGu0boqJoLnFcXzM6.dMsarXCh7.8UmnL6', 'user'),
(3, 'مریم کریمی', 'maryam@ashpaziman.ir', '09123334455', '$2y$10$h01MYuR7OILNIeHF0CIfGu0boqJoLnFcXzM6.dMsarXCh7.8UmnL6', 'user');

-- دسته‌بندی‌های اصلی و زیرمنوها
INSERT INTO `categories` (`id`, `name`, `slug`, `parent_id`, `description`, `icon`, `sort_order`) VALUES
(1, 'غذای ایرانی', 'iranian', NULL, 'خورش‌ها، پلوها، کباب‌ها و غذاهای اصیل و سنتی ایرانی', '🍲', 1),
(2, 'غذای اصلی', 'main-course', NULL, 'غذاهای کامل و مجلسی مناسب ناهار و شام روزانه', '🍛', 2),
(3, 'فست‌فود', 'fast-food', NULL, 'برگرها، پیتزاها و ساندویچ‌های خوش‌طعم خانگی', '🍔', 3),
(4, 'پیش‌غذا', 'appetizer', NULL, 'انواع سوپ، آش و پیش‌غذاهای سبک و اشتهاآور', '🥣', 4),
(5, 'دسر', 'dessert', NULL, 'کیک‌ها، شیرینی‌های خانگی، دسرهای یخچالی و بستنی', '🍰', 5),
(6, 'نوشیدنی', 'drinks', NULL, 'نوشیدنی‌های خنک، شربت‌های سنتی و اسموتی‌های تازه', '🍹', 6),
(7, 'صبحانه', 'breakfast', NULL, 'صبحانه‌های مقوی، پنکیک و غذاهای سریع صبحگاهی', '🥞', 7),
(8, 'غذای سالم', 'healthy', NULL, 'سالادها و غذاهای رژیمی، سبک و سرشار از ویتامین', '🥗', 8),
(9, 'بین‌الملل', 'international', NULL, 'پاستاها و غذاهای محبوب از سراسر دنیا', '🍝', 9),
-- زیرمنوی غذای ایرانی
(10, 'خورش‌ها', 'iranian-stews', 1, 'انواع خورش‌های اصیل ایرانی', '🥘', 10),
(11, 'پلوها', 'iranian-rice', 1, 'پلوهای مخلوط و مجلسی', '🍚', 11),
(12, 'کباب‌ها', 'iranian-kebabs', 1, 'کباب‌های خوش‌عطر ایرانی', '🍢', 12),
(13, 'آش و سوپ', 'iranian-ash', 1, 'آش‌ها و سوپ‌های سنتی', '🥣', 13),
(14, 'غذاهای محلی و سنتی', 'iranian-local', 1, 'طعم‌های بومی شهرهای ایران', '🫕', 14),
-- زیرمنوی دسر و شیرینی
(15, 'کیک', 'dessert-cake', 5, 'کیک‌های خانگی نرم و اسفنجی', '🎂', 15),
(16, 'شیرینی خشک و کاپ‌کیک', 'dessert-pastry', 5, 'شیرینی‌های عصرانه و مهمانی', '🧁', 16),
(17, 'دسرهای یخچالی و بستنی', 'dessert-cold', 5, 'دسرهای خنک و مجلسی', '🍨', 17);

-- دستورهای پخت نمونه
INSERT INTO `recipes` (`id`, `category_id`, `subcategory_id`, `user_id`, `title`, `slug`, `short_description`, `prep_time`, `cook_time`, `servings`, `difficulty`, `calories`, `cooking_tips`, `is_featured`, `views_count`) VALUES
(1, 1, 10, 1, 'قورمه‌سبزی اصیل ایرانی', 'ghormeh-sabzi', 'خورش محبوب ایرانی با سبزی معطر سرخ‌شده، لوبیا قرمز و لیموعمانی جاافتاده.', 30, 120, 4, 'متوسط', '۴۸۰ کیلوکالری', 'برای جاافتادن بهتر قورمه‌سبزی، سبزی را با حرارت ملایم سرخ کنید تا تغییر رنگ دهد و تلخ نشود. سوراخ کردن لیموعمانی پیش از اضافه کردن مانع تلخی خورش می‌شود.', 1, 342),
(2, 1, 11, 1, 'زرشک‌پلو با مرغ مجلسی', 'zereshk-polo', 'برنج زعفرانی معطر همراه با مرغ طعم‌دار و زرشک تفت‌داده‌شده در کره و زعفران.', 25, 75, 4, 'متوسط', '۵۲۰ کیلوکالری', 'زرشک را فقط ۳۰ ثانیه با حرارت بسیار کم در کره تفت دهید تا نسوزد و رنگ یاقوتی آن حفظ شود.', 1, 289),
(3, 1, 12, 2, 'چلوکباب کوبیده خانگی', 'chelo-kabab-koobideh', 'کباب کوبیده آبدار با گوشت مخلوط گوسفندی و گوساله همراه با برنج زعفرانی و گوجه کبابی.', 40, 20, 4, 'سخت', '۶۱۰ کیلوکالری', 'آب پیاز را کاملاً بگیرید و مایه کباب را حداقل ۱۰ دقیقه ورز دهید و یک ساعت در یخچال استراحت دهید تا روی سیخ نریزد.', 0, 215),
(4, 2, NULL, 1, 'پاستا پنه آلفردو با مرغ', 'penne-alfredo', 'پاستای خامه‌ای خوش‌طعم با سینه مرغ گریل‌شده، سیر معطر، خامه و پنیر پارمزان.', 15, 25, 3, 'آسان', '۴۹۰ کیلوکالری', 'نصف لیوان از آب پخت پاستا را نگه دارید و به سس آلفردو اضافه کنید تا سس کاملاً لطیف و یکدست شود.', 1, 310),
(5, 2, NULL, 2, 'مرغ گریل با سس قارچ و سبزیجات', 'grilled-chicken-mushroom', 'فیله مرغ لطیف و گریل‌شده با سس خامه‌ای قارچ، رزماری و سبزیجات بخارپز.', 20, 25, 2, 'آسان', '۳۹۰ کیلوکالری', 'فیله‌ها را پیش از گریل کردن با آبلیمو، روغن زیتون و سیر مزه‌دار کنید تا کاملاً آبدار بمانند.', 0, 148),
(6, 3, NULL, 1, 'برگر دست‌ساز کلاسیک با پنیر چدار', 'classic-cheeseburger', 'برگر گوشت تازه در نان بریوش تست‌شده با پنیر چدار آب‌شده، کاهو و سس مخصوص.', 20, 15, 2, 'آسان', '۵۸۰ کیلوکالری', 'وسط گوشت برگر را پیش از پخت کمی گود کنید تا هنگام سرخ شدن جمع نشود و شکل یکنواختی داشته باشد.', 1, 265),
(7, 3, NULL, 3, 'پیتزا مارگاریتا خانگی', 'homemade-margherita-pizza', 'خمیر ترد و خانگی با سس گوجه‌فرنگی تازه، پنیر موزارلا و برگ ریحان معطر.', 45, 18, 4, 'متوسط', '۴۱۰ کیلوکالری', 'فر را از ۲۰ دقیقه قبل با بالاترین دما گرم کنید تا کف پیتزا ترد و برشته شود.', 0, 190),
(8, 4, 13, 1, 'سوپ جو و خامه مجلسی', 'creamy-barley-soup', 'سوپ جو نرم و لعاب‌دار با هویج، مرغ ریش‌ریش، جعفری تازه و خامه.', 15, 50, 4, 'آسان', '۲۴۰ کیلوکالری', 'خامه را در دمای محیط قرار دهید و پیش از افزودن به قابلمه با کمی از آب سوپ هم‌دما کنید تا نبرد.', 1, 176),
(9, 5, 15, 1, 'کیک شکلاتی خیس و نرم', 'moist-chocolate-cake', 'کیک شکلاتی لطیف با روکش گاناش براق، مناسب عصرانه و مهمانی‌های خاص.', 20, 40, 8, 'متوسط', '۳۶۰ کیلوکالری', 'مواد خشک را حتماً دو بار الک کنید تا بافت کیک کاملاً پف‌دار و سبک شود.', 1, 412),
(10, 5, 16, 2, 'کاپ‌کیک خامه‌ای با تزئین میوه', 'cream-cupcakes', 'شیرینی تک‌نفره وانیلی با کرم خامه‌ای سبک و تزئین توت‌فرنگی تازه.', 20, 22, 6, 'آسان', '۲۸۰ کیلوکالری', 'پس از پخت اجازه دهید کاپ‌کیک‌ها کاملاً خنک شوند، سپس خامه فرم‌گرفته را روی آن‌ها ماسوره بزنید.', 0, 164),
(11, 6, NULL, 1, 'موهیتو نعناع و لیموی خنک', 'fresh-mint-mojito', 'نوشیدنی خنک و طراوت‌بخش با برگ نعناع تازه، لیموترش، یخ خردشده و سودا.', 10, 0, 2, 'آسان', '۹۵ کیلوکالری', 'برگ‌های نعناع را فقط به آرامی فشار دهید تا عطر آن آزاد شود و تلخ نشود.', 1, 205),
(12, 7, NULL, 2, 'پنکیک عسلی با توت‌فرنگی', 'honey-pancake', 'پنکیک‌های پف‌دار و طلایی صبحانه همراه با سس خامه، عسل و میوه‌های تازه.', 10, 15, 3, 'آسان', '۳۲۰ کیلوکالری', 'تا زمانی که روی سطح پنکیک حباب‌های ریز ظاهر نشده است، آن را برنگردانید.', 1, 298),
(13, 8, NULL, 1, 'سالاد آووکادو و گوجه‌گیلاسی', 'avocado-herb-salad', 'سالاد تازه و رنگارنگ با آووکادو، گوجه‌گیلاسی، پیاز قرمز، گشنیز و سس لیمو.', 12, 0, 2, 'آسان', '۲۱۰ کیلوکالری', 'آب لیموترش تازه را بلافاصله پس از خرد کردن آووکادو اضافه کنید تا رنگ سبز آن حفظ شود.', 1, 187),
(14, 9, NULL, 3, 'اسپاگتی بلونز ایتالیایی', 'spaghetti-bolognese', 'اسپاگتی اصیل ایتالیایی با سس گوشت، پیاز، سیر، گوجه‌فرنگی و ریحان تازه.', 20, 45, 4, 'متوسط', '۴۷۰ کیلوکالری', 'سس بلونز هر چه با حرارت ملایم‌تر بپزد، طعم عمیق‌تر و خوش‌عطر‌تری پیدا می‌کند.', 0, 229);

-- مواد اولیه دستورها
INSERT INTO `ingredients` (`recipe_id`, `item_name`, `amount`, `sort_order`) VALUES
-- 1. قورمه‌سبزی
(1, 'برنج ایرانی', '۳ پیمانه', 1),
(1, 'سبزی خورشتی خردشده', '۵۰۰ گرم', 2),
(1, 'لوبیا قرمز', '۱ پیمانه', 3),
(1, 'پیاز بزرگ', '۲ عدد', 4),
(1, 'لیمو عمانی', '۳ عدد', 5),
(1, 'گوشت گوسفندی خورشتی', '۴۰۰ گرم', 6),
(1, 'روغن، نمک، فلفل و زردچوبه', 'به میزان لازم', 7),
-- 2. زرشک‌پلو با مرغ
(2, 'برنج ایرانی', '۳ پیمانه', 1),
(2, 'ران یا سینه مرغ', '۴ تکه', 2),
(2, 'زرشک پلویی', 'نصف پیمانه', 3),
(2, 'زعفران دم‌کرده غلیظ', '۳ قاشق غذاخوری', 4),
(2, 'پیاز و رب گوجه‌فرنگی', '۱ عدد پیاز + ۲ قاشق رب', 5),
(2, 'کره و شکر', '۵۰ گرم کره + ۱ قاشق مرباخوری شکر', 6),
-- 3. چلوکباب کوبیده
(3, 'گوشت مخلوط گوسفندی و گوساله', '۶۰۰ گرم', 1),
(3, 'پیاز رنده‌شده آب‌گرفته', '۲ عدد', 2),
(3, 'زعفران دم‌کرده و سماق', 'به میزان لازم', 3),
(3, 'برنج و گوجه‌فرنگی', '۳ پیمانه برنج + ۴ عدد گوجه', 4),
-- 4. پاستا پنه آلفردو
(4, 'پاستا پنه', '۳۰۰ گرم', 1),
(4, 'سینه مرغ خردشده', '۳۰۰ گرم', 2),
(4, 'خامه صبحانه', '۲۰۰ میلی‌لیتر', 3),
(4, 'سیر رنده‌شده', '۳ حبه', 4),
(4, 'پنیر پارمزان و کره', 'نصف پیمانه پنیر + ۳۰ گرم کره', 5),
-- 5. مرغ گریل
(5, 'فیله سینه مرغ', '۴۰۰ گرم', 1),
(5, 'قارچ اسلایس‌شده', '۲۰۰ گرم', 2),
(5, 'خامه و شیر', 'نصف پیمانه', 3),
(5, 'آبلیمو، سیر و رزماری', 'به میزان لازم', 4),
-- 6. برگر کلاسیک
(6, 'گوشت چرخ‌کرده گوساله', '۳۵۰ گرم', 1),
(6, 'نان همبرگر بریوش', '۲ عدد', 2),
(6, 'پنیر چدار ورقه‌ای', '۲ ورق', 3),
(6, 'کاهو، گوجه، خیارشور و پیاز', 'به میزان لازم', 4),
-- 7. پیتزا مارگاریتا
(7, 'خمیر پیتزا آماده یا خانگی', '۳۰۰ گرم', 1),
(7, 'سس گوجه‌فرنگی ایتالیایی', 'نصف پیمانه', 2),
(7, 'پنیر موزارلا رنده‌شده', '۲۰۰ گرم', 3),
(7, 'برگ ریحان تازه و روغن زیتون', 'به میزان لازم', 4),
-- 8. سوپ جو
(8, 'جو پوست‌کنده خیس‌خورده', '۱ پیمانه', 1),
(8, 'سینه مرغ', '۲۰۰ گرم', 2),
(8, 'هویج رنده‌شده و پیاز', '۱ عدد هویج + ۱ عدد پیاز', 3),
(8, 'خامه و جعفری خردشده', 'نصف پیمانه خامه + ۳ قاشق جعفری', 4),
-- 9. کیک شکلاتی
(9, 'آرد سفید قنادی', '۲ پیمانه', 1),
(9, 'تخم‌مرغ همدمای محیط', '۳ عدد', 2),
(9, 'پودر کاکائو مرغوب', 'نصف پیمانه', 3),
(9, 'شیر، روغن مایع و شکر', '۱ پیمانه شیر + نصف پیمانه روغن + ۱ پیمانه شکر', 4),
(9, 'شکلات تخته‌ای و خامه برای گاناش', '۱۵۰ گرم شکلات + ۱۰۰ گرم خامه', 5),
-- 10. کاپ‌کیک خامه‌ای
(10, 'آرد و شکر', '۱.۵ پیمانه آرد + نصف پیمانه شکر', 1),
(10, 'تخم‌مرغ و وانیل', '۲ عدد تخم‌مرغ + نصف قاشق چای‌خوری وانیل', 2),
(10, 'خامه فرم‌گرفته و توت‌فرنگی', '۲۰۰ گرم خامه + ۶ عدد توت‌فرنگی', 3),
-- 11. موهیتو
(11, 'برگ نعناع تازه', '۲۰ برگ', 1),
(11, 'لیموترش تازه', '۲ عدد', 2),
(11, 'آب گازدار (سودا) و یخ', '۲ لیوان', 3),
(11, 'عسل یا شربت شکر', '۲ قاشق غذاخوری', 4),
-- 12. پنکیک
(12, 'آرد سفید', '۱.۵ پیمانه', 1),
(12, 'تخم‌مرغ و شیر', '۱ عدد تخم‌مرغ + ۱ پیمانه شیر', 2),
(12, 'کره ذوب‌شده و بیکینگ‌پودر', '۲ قاشق کره + ۱ قاشق مرباخوری بیکینگ‌پودر', 3),
(12, 'عسل و توت‌فرنگی تازه', 'برای سرو', 4),
-- 13. سالاد آووکادو
(13, 'آووکادو رسیده خردشده', '۲ عدد', 1),
(13, 'گوجه‌گیلاسی نصف‌شده', '۱ پیمانه', 2),
(13, 'پیاز قرمز و گشنیز تازه', 'نصف پیاز + نصف پیمانه گشنیز', 3),
(13, 'روغن زیتون و آب لیموترش', '۳ قاشق غذاخوری', 4),
-- 14. اسپاگتی بلونز
(14, 'اسپاگتی', '۴۰۰ گرم', 1),
(14, 'گوشت چرخ‌کرده', '۳۰۰ گرم', 2),
(14, 'پیاز، سیر و رب گوجه‌فرنگی', '۱ پیاز + ۲ حبه سیر + ۲ قاشق رب', 3),
(14, 'گوجه‌فرنگی پوره و پنیر پارمزان', '۳ عدد گوجه + ۵۰ گرم پارمزان', 4);

-- مراحل پخت
INSERT INTO `recipe_steps` (`recipe_id`, `step_number`, `title`, `instruction`, `image_path`) VALUES
(1, 1, 'تفت دادن پیاز', 'پیاز را نگینی خرد کرده و در روغن با حرارت ملایم تفت دهید تا طلایی و سبک شود.', 'assets/images/recipes/ghormeh-step1.jpg'),
(1, 2, 'تفت دادن گوشت و سبزی', 'گوشت و زردچوبه را با پیاز تفت دهید، سپس سبزی خورشتی سرخ‌شده را اضافه کرده و چند دقیقه تفت دهید.', 'assets/images/recipes/ghormeh-step2.jpg'),
(1, 3, 'افزودن لوبیا و آب', 'لوبیای خیس‌خورده و آب جوش را اضافه کنید و اجازه دهید خورش با حرارت ملایم حدود ۲ ساعت بپزد.', 'assets/images/recipes/ghormeh-step3.jpg'),
(1, 4, 'چاشنی و جاافتادن خورش', 'لیمو عمانی و نمک را در نیم ساعت پایانی اضافه کنید تا خورش کاملاً لعاب بیندازد و همراه برنج سرو شود.', NULL),

(2, 1, 'تفت دادن پیاز و مرغ', 'پیاز را تفت داده و تکه‌های مرغ را با زردچوبه و نمک سرخ کنید تا طلایی شوند.', 'assets/images/recipes/ghormeh-step1.jpg'),
(2, 2, 'پخت مرغ با سس زعفرانی', 'رب گوجه‌فرنگی و زعفران را اضافه کرده، با آب جوش بگذارید مرغ بپزد و سس غلیظ شود.', 'assets/images/recipes/zereshk-step2.png'),
(2, 3, 'آماده‌سازی زرشک و سرو', 'زرشک را در کره و کمی شکر ۳۰ ثانیه تفت دهید و روی پلو زعفرانی بریزید.', NULL),

(3, 1, 'ورز دادن مایه کباب', 'گوشت چرخ‌کرده را با پیاز آب‌گرفته، نمک، فلفل و زعفران به‌خوبی ورز دهید تا چسبندگی پیدا کند.', 'assets/images/recipes/kebab-step1.png'),
(3, 2, 'سیخ گرفتن و کباب کردن', 'مایه را روی سیخ پهن کرده و روی حرارت یکنواخت کباب کنید و با گوجه و برنج سرو نمایید.', 'assets/images/recipes/kebab-final.png'),

(4, 1, 'آماده‌سازی مرغ و پاستا', 'پاستا پنه را در آب جوش نمک‌دار بجوشانید و تکه‌های مرغ مزه‌دار شده را در تابه تفت دهید.', 'assets/images/recipes/pasta-step1.png'),
(4, 2, 'تهیه سس آلفردو', 'سیر را در کره تفت دهید، خامه و پنیر پارمزان را اضافه کنید و پاستا و مرغ را در سس ترکیب کنید.', 'assets/images/recipes/pasta-step2.png'),

(5, 1, 'مزه‌دار و گریل کردن مرغ', 'فیله‌ها را با روغن زیتون، لیمو و ادویه گریل کنید تا هر دو طرف طلایی شود.', 'assets/images/recipes/pasta-step1.png'),
(5, 2, 'تهیه سس قارچ', 'قارچ را تفت داده، خامه را بیفزایید تا غلیظ شود و روی مرغ بریزید.', NULL),

(6, 1, 'شکل دادن و گریل برگر', 'گوشت را با نمک و فلفل مخلوط کرده، فرم دهید و روی تابه داغ گریل کنید و پنیر چدار را روی آن بگذارید.', 'assets/images/recipes/burger-step1.png'),
(6, 2, 'چیدمان برگر در نان', 'نان تست‌شده را با سس، کاهو، گوجه و برگر پنیر‌دار کامل کنید.', 'assets/images/recipes/burger-final.png'),

(7, 1, 'پهن کردن خمیر و سس', 'خمیر پیتزا را باز کنید و سس گوجه‌فرنگی را یکنواخت روی آن بمالید.', 'assets/images/recipes/pizza-step1.png'),
(7, 2, 'افزودن پنیر و پخت در فر', 'پنیر موزارلا و برگ ریحان را قرار دهید و ۱۵ دقیقه در فر داغ بپزید.', 'assets/images/recipes/pizza-final.png'),

(8, 1, 'پخت جو و مرغ', 'جو را به همراه پیاز، هویج و مرغ با آب بپزید تا کاملاً نرم و لعاب‌دار شود.', 'assets/images/recipes/soup-step1.png'),
(8, 2, 'افزودن خامه و جعفری', 'مرغ را ریش‌ریش کرده به سوپ برگردانید و در پایان خامه و جعفری را اضافه کنید.', 'assets/images/recipes/soup-final.png'),

(9, 1, 'ترکیب مواد خشک و تر', 'تخم‌مرغ و شکر را هم بزنید، شیر و روغن را بیفزایید و آرد و کاکائو الک‌شده را کم‌کم مخلوط کنید.', 'assets/images/recipes/cake-step1.png'),
(9, 2, 'پخت کیک و روکش گاناش', 'مایه را در قالب ریخته و ۴۰ دقیقه در فر بپزید، سپس گاناش شکلاتی را روی آن بریزید.', 'assets/images/recipes/cake-step2.png'),

(10, 1, 'تهیه مایه کاپ‌کیک و پخت', 'مواد کاپ‌کیک را مخلوط کرده در کپسول‌ها بریزید و ۲۲ دقیقه در فر بپزید.', 'assets/images/recipes/cake-step1.png'),
(10, 2, 'تزئین با خامه و میوه', 'پس از خنک شدن با خامه فرم‌گرفته و توت‌فرنگی تزئین کنید.', NULL),

(11, 1, 'آزاد کردن عطر نعناع و لیمو', 'برگ نعناع و آب لیموترش را در لیوان ریخته و با شربت به آرامی مخلوط کنید.', 'assets/images/recipes/mojito-step1.png'),
(11, 2, 'افزودن یخ و سودا', 'لیوان را با یخ خردشده و آب گازدار پر کرده و خنک سرو کنید.', 'assets/images/recipes/mojito-final.png'),

(12, 1, 'آماده‌سازی مایه پنکیک', 'مواد خشک و تر را با همزن دستی مخلوط کنید تا مایه یکدستی حاصل شود.', 'assets/images/recipes/pancake-step1.png'),
(12, 2, 'پخت در تابه و سرو با عسل', 'هر طرف پنکیک را تا طلایی شدن بپزید و با خامه، عسل و توت‌فرنگی سرو کنید.', 'assets/images/recipes/pancake-final.png'),

(13, 1, 'خرد کردن مواد سالاد', 'آووکادو، گوجه‌گیلاسی، پیاز قرمز و گشنیز را خرد کرده و در کاسه بریزید.', 'assets/images/recipes/salad-step1.png'),
(13, 2, 'افزودن سس لیمو و سرو', 'روغن زیتون، آب لیموترش تازه و نمک را اضافه و به آرامی زیر و رو کنید.', 'assets/images/recipes/salad-final.png'),

(14, 1, 'تفت دادن پیاز و گوشت', 'پیاز و سیر را تفت دهید و گوشت چرخ‌کرده را اضافه کرده تا رنگ عوض کند.', 'assets/images/recipes/ghormeh-step1.jpg'),
(14, 2, 'تهیه سس گوجه و ترکیب با اسپاگتی', 'پوره گوجه و رب را افزوده تا سس جا بیفتد و روی اسپاگتی آبکش‌شده بریزید.', 'assets/images/recipes/bolognese-step2.png');

-- گالری تصاویر دستورهای پخت
INSERT INTO `recipe_images` (`recipe_id`, `image_type`, `image_path`, `title`, `alt_text`, `sort_order`) VALUES
-- 1. قورمه‌سبزی
(1, 'final', 'assets/images/recipes/ghormeh-final.jpg', 'تصویر غذای نهایی: قورمه‌سبزی جاافتاده', 'نمایی اشتهابرانگیز از خورش قورمه‌سبزی در کنار پلو زعفرانی و ته‌دیگ', 1),
(1, 'ingredients', 'assets/images/recipes/ghormeh-ingredients.jpg', 'تصویر یک‌جای مواد اولیه قورمه‌سبزی', 'مجموعه مواد لازم شامل سبزی خورشتی، لوبیا، پیاز، لیموعمانی، برنج و ادویه در کنار هم', 2),
(1, 'step', 'assets/images/recipes/ghormeh-step1.jpg', 'مرحله ۱: تفت دادن پیاز نگینی', 'پیاز خردشده در حال طلایی شدن با روغن در تابه', 3),
(1, 'step', 'assets/images/recipes/ghormeh-step2.jpg', 'مرحله ۲: تفت دادن سبزی خورشتی', 'سرخ کردن سبزی معطر با حرارت ملایم تا تیره و خوش‌عطر شود', 4),
(1, 'step', 'assets/images/recipes/ghormeh-step3.jpg', 'مرحله ۳: جاافتادن خورش با لوبیا و لیموعمانی', 'پخت آرام خورش قورمه‌سبزی در قابلمه تا انداختن روغن', 5),
-- 2. زرشک‌پلو با مرغ
(2, 'final', 'assets/images/recipes/zereshk-final.png', 'تصویر غذای نهایی: زرشک‌پلو با مرغ مجلسی', 'پلو زعفرانی با زرشک یاقوتی و مرغ سس‌دار', 1),
(2, 'ingredients', 'assets/images/recipes/zereshk-ingredients.png', 'تصویر یک‌جای مواد اولیه زرشک‌پلو', 'برنج، مرغ، زرشک، زعفران دم‌کرده، کره و رب گوجه‌فرنگی کنار هم', 2),
(2, 'step', 'assets/images/recipes/ghormeh-step1.jpg', 'مرحله ۱: تفت دادن پیاز و ادویه', 'طلایی کردن پیاز برای پایه‌گذاری طعم مرغ', 3),
(2, 'step', 'assets/images/recipes/zereshk-step2.png', 'مرحله ۲: پخت مرغ در سس زعفران و رب', 'مرغ در حال جاافتادن درون سس خوش‌رنگ زعفرانی', 4),
-- 3. چلوکباب کوبیده
(3, 'final', 'assets/images/recipes/kebab-final.png', 'تصویر غذای نهایی: چلوکباب کوبیده', 'کباب کوبیده در کنار برنج زعفرانی، گوجه کبابی و ریحان', 1),
(3, 'ingredients', 'assets/images/recipes/kebab-ingredients.png', 'تصویر یک‌جای مواد اولیه کباب کوبیده', 'گوشت مخلوط، پیاز رنده‌شده، زعفران، سماق و گوجه‌فرنگی', 2),
(3, 'step', 'assets/images/recipes/kebab-step1.png', 'مرحله ۱: ورز دادن مایه کباب', 'ترکیب و ورز دادن کامل گوشت و پیاز برای استحکام کباب', 3),
-- 4. پاستا پنه آلفردو
(4, 'final', 'assets/images/recipes/pasta-final.png', 'تصویر غذای نهایی: پاستا پنه آلفردو', 'پاستای گرم و خامه‌ای با سینه مرغ گریل و جعفری تازه', 1),
(4, 'ingredients', 'assets/images/recipes/pasta-ingredients.png', 'تصویر یک‌جای مواد اولیه پاستا آلفردو', 'پاستا پنه، سینه مرغ، خامه، سیر، کره و پنیر پارمزان در کنار هم', 2),
(4, 'step', 'assets/images/recipes/pasta-step1.png', 'مرحله ۱: تفت دادن مرغ و سیر در کره', 'تفت دادن تکه‌های مرغ با سیر معطر در تابه', 3),
(4, 'step', 'assets/images/recipes/pasta-step2.png', 'مرحله ۲: غلیظ شدن سس آلفردو', 'ترکیب خامه و پنیر پارمزان با پاستا در تابه', 4),
-- 5. مرغ گریل
(5, 'final', 'assets/images/recipes/chicken-final.png', 'تصویر غذای نهایی: مرغ گریل با سس قارچ', 'فیله مرغ گریل‌شده با سس قارچ و سبزیجات کنار بشقاب', 1),
(5, 'ingredients', 'assets/images/recipes/pasta-ingredients.png', 'تصویر یک‌جای مواد اولیه مرغ گریل', 'فیله مرغ، قارچ تازه، خامه، سیر و رزماری', 2),
(5, 'step', 'assets/images/recipes/pasta-step1.png', 'مرحله ۱: گریل کردن فیله مرغ', 'سرخ و گریل شدن مرغ با ادویه و روغن زیتون', 3),
-- 6. برگر کلاسیک
(6, 'final', 'assets/images/recipes/burger-final.png', 'تصویر غذای نهایی: برگر دست‌ساز چدار', 'همبرگر آبدار با پنیر چدار ذوب‌شده، کاهو و گوجه‌فرنگی', 1),
(6, 'ingredients', 'assets/images/recipes/burger-ingredients.png', 'تصویر یک‌جای مواد اولیه برگر خانگی', 'گوشت تازه، نان بریوش، پنیر چدار، کاهو، گوجه و خیارشور', 2),
(6, 'step', 'assets/images/recipes/burger-step1.png', 'مرحله ۱: گریل کردن برگر و ذوب شدن پنیر', 'پخت برگر روی تابه چدنی همراه با پنیر چدار', 3),
-- 7. پیتزا مارگاریتا
(7, 'final', 'assets/images/recipes/pizza-final.png', 'تصویر غذای نهایی: پیتزا مارگاریتا', 'پیتزا ترد خانگی با پنیر موزارلای کش‌دار و برگ ریحان', 1),
(7, 'ingredients', 'assets/images/recipes/pizza-ingredients.png', 'تصویر یک‌جای مواد اولیه پیتزا', 'خمیر، سس گوجه، پنیر موزارلا، ریحان و روغن زیتون', 2),
(7, 'step', 'assets/images/recipes/pizza-step1.png', 'مرحله ۱: چیدمان سس و پنیر روی خمیر', 'آماده‌سازی خمیر پیتزا پیش از قرار دادن در فر', 3),
-- 8. سوپ جو
(8, 'final', 'assets/images/recipes/soup-final.png', 'تصویر غذای نهایی: سوپ جو و خامه', 'کاسه سوپ جو گرم تزئین‌شده با جعفری و لیمو', 1),
(8, 'ingredients', 'assets/images/recipes/soup-ingredients.png', 'تصویر یک‌جای مواد اولیه سوپ جو', 'جو پوست‌کنده، هویج، مرغ، خامه و سبزی معطر', 2),
(8, 'step', 'assets/images/recipes/soup-step1.png', 'مرحله ۱: پخت و لعاب انداختن سوپ', 'پخت ملایم جو و هویج در قابلمه سوپ', 3),
-- 9. کیک شکلاتی خیس
(9, 'final', 'assets/images/recipes/cake-final.png', 'تصویر غذای نهایی: کیک شکلاتی خیس', 'برش کیک شکلاتی با گاناش براق شکلات تلخ', 1),
(9, 'ingredients', 'assets/images/recipes/cake-ingredients.png', 'تصویر یک‌جای مواد اولیه کیک شکلاتی', 'تخم‌مرغ، آرد، پودر کاکائو، کره، شیر و شکر در کنار هم', 2),
(9, 'step', 'assets/images/recipes/cake-step1.png', 'مرحله ۱: الک و ترکیب مواد خشک', 'الک کردن آرد و پودر کاکائو درون کاسه', 3),
(9, 'step', 'assets/images/recipes/cake-step2.png', 'مرحله ۲: ریختن گاناش روی کیک', 'پوشاندن کیک گرم با سس شکلاتی براق', 4),
-- 10. کاپ‌کیک
(10, 'final', 'assets/images/recipes/cupcake-final.png', 'تصویر غذای نهایی: کاپ‌کیک خامه‌ای', 'کاپ‌کیک‌های وانیلی تزئین‌شده با خامه صورتی و میوه', 1),
(10, 'ingredients', 'assets/images/recipes/cake-ingredients.png', 'تصویر یک‌جای مواد اولیه کاپ‌کیک', 'آرد، شکر، تخم‌مرغ، خامه و توت‌فرنگی', 2),
(10, 'step', 'assets/images/recipes/cake-step1.png', 'مرحله ۱: مخلوط کردن مایه کاپ‌کیک', 'هم زدن مایه نرم وانیلی در کاسه', 3),
-- 11. موهیتو
(11, 'final', 'assets/images/recipes/mojito-final.png', 'تصویر غذای نهایی: موهیتو خنک', 'لیوان موهیتو با یخ، اسلایس لیمو و برگ نعناع تازه', 1),
(11, 'ingredients', 'assets/images/recipes/mojito-ingredients.png', 'تصویر یک‌جای مواد اولیه موهیتو', 'لیموترش تازه، برگ نعناع، یخ و سودا در کنار هم', 2),
(11, 'step', 'assets/images/recipes/mojito-step1.png', 'مرحله ۱: ترکیب نعناع و لیموترش', 'آزاد کردن عطر نعناع تازه درون لیوان', 3),
-- 12. پنکیک
(12, 'final', 'assets/images/recipes/pancake-final.png', 'تصویر غذای نهایی: پنکیک عسلی', 'پشته پنکیک‌های طلایی با سس کرم سفید و توت‌فرنگی تازه', 1),
(12, 'ingredients', 'assets/images/recipes/pancake-ingredients.png', 'تصویر یک‌جای مواد اولیه پنکیک', 'آرد، شیر، تخم‌مرغ، کره، عسل و توت‌فرنگی', 2),
(12, 'step', 'assets/images/recipes/pancake-step1.png', 'مرحله ۱: پخت پنکیک در تابه', 'حباب زدن پنکیک روی حرارت ملایم تابه', 3),
-- 13. سالاد آووکادو
(13, 'final', 'assets/images/recipes/salad-final.png', 'تصویر غذای نهایی: سالاد آووکادو', 'کاسه سالاد تازه آووکادو، گوجه‌گیلاسی، پیاز قرمز و گشنیز', 1),
(13, 'ingredients', 'assets/images/recipes/salad-ingredients.png', 'تصویر یک‌جای مواد اولیه سالاد', 'آووکادو، گوجه‌گیلاسی، گشنیز، پیاز قرمز و لیموترش', 2),
(13, 'step', 'assets/images/recipes/salad-step1.png', 'مرحله ۱: ترکیب و سس زدن سالاد', 'مخلوط کردن سبزیجات تازه با سس لیمو و روغن زیتون', 3),
-- 14. اسپاگتی بلونز
(14, 'final', 'assets/images/recipes/bolognese-final.png', 'تصویر غذای نهایی: اسپاگتی بلونز', 'اسپاگتی ایتالیایی با سس غلیظ گوشت و گوجه و برگ ریحان', 1),
(14, 'ingredients', 'assets/images/recipes/bolognese-ingredients.png', 'تصویر یک‌جای مواد اولیه بلونز', 'اسپاگتی، گوشت چرخ‌کرده، گوجه‌فرنگی، پیاز، سیر و ادویه', 2),
(14, 'step', 'assets/images/recipes/ghormeh-step1.jpg', 'مرحله ۱: تفت دادن پیاز و سیر', 'سرخ کردن پیاز برای پایه سس بلونز', 3),
(14, 'step', 'assets/images/recipes/bolognese-step2.png', 'مرحله ۲: پخت سس گوشت و گوجه', 'جاافتادن سس قرمز بلونز در تابه', 4);

-- امتیازهای نمونه
INSERT INTO `ratings` (`recipe_id`, `user_id`, `rating`) VALUES
(1, 2, 5), (1, 3, 5),
(2, 2, 5), (2, 3, 4),
(4, 2, 5), (4, 3, 5),
(6, 2, 4), (6, 3, 5),
(9, 2, 5), (9, 3, 5),
(12, 2, 5), (13, 3, 5);

-- لایک‌های نمونه
INSERT INTO `likes` (`recipe_id`, `user_id`, `reaction`) VALUES
(1, 2, 'like'), (1, 3, 'like'),
(2, 2, 'like'),
(4, 2, 'like'), (4, 3, 'like'),
(9, 2, 'like'), (9, 3, 'like'),
(12, 2, 'like');

-- دیدگاه‌های نمونه
INSERT INTO `comments` (`recipe_id`, `user_id`, `comment_text`, `status`, `is_reported`) VALUES
(1, 2, 'با این دستور قورمه‌سبزی‌ام دقیقاً مثل رستوران‌ها جا افتاد! بخش تصویر یک‌جای مواد اولیه خیلی کمک‌کننده بود.', 'approved', 0),
(1, 3, 'مراحل پخت مرحله‌به‌مرحله همراه با عکس باعث شد اولین بار هم عالی بپزم.', 'approved', 0),
(4, 2, 'سس آلفردو با اضافه کردن آب پاستا فوق‌العاده لطیف شد. ممنون از آموزش خوبتون.', 'approved', 0),
(9, 3, 'این کیک شکلاتی خیلی نرم و خوش‌طعم شد، حتماً گاناش رو امتحان کنید.', 'approved', 0);

-- علاقه‌مندی‌های نمونه
INSERT INTO `favorites` (`user_id`, `recipe_id`) VALUES
(2, 1), (2, 4), (2, 9), (3, 2);

-- نظرسنجی نمونه
INSERT INTO `survey_answers` (`user_id`, `satisfaction`, `favorite_content`, `site_rating`, `suggestion`) VALUES
(2, 'خیلی زیاد', 'غذای ایرانی', 5, 'نمایش تصویر یک‌جای مواد اولیه کنار مراحل پخت ایده‌ای بسیار کاربردی و عالی است.'),
(3, 'زیاد', 'دسر', 5, 'لطفاً دستورهای شیرینی خانگی بیشتری هم اضافه کنید.');

-- پیام تماس نمونه
INSERT INTO `contact_messages` (`full_name`, `email`, `subject`, `message`, `is_read`) VALUES
('سارا رضایی', 'sara@example.com', 'پیشنهاد دستور پخت محلی', 'سلام، سایت بسیار زیبایی دارید. اگر امکان دارد دستور باقالی‌قاتوق گیلانی را هم اضافه کنید.', 0);
