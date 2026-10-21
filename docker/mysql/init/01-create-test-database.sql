-- Runs once, when the MySQL volume is first created.
CREATE DATABASE IF NOT EXISTS ielts_prep_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON ielts_prep_test.* TO 'ielts'@'%';
FLUSH PRIVILEGES;
