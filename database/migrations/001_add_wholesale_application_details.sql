-- Adds business details for new wholesale applications without changing existing orders or users.
CREATE TABLE IF NOT EXISTS `fp_wholesale_applications` (
  `wholesale_application_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `business_name` VARCHAR(180) NOT NULL,
  `business_type` VARCHAR(100) NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `region` VARCHAR(100) NOT NULL,
  `website_social_url` VARCHAR(255) DEFAULT NULL,
  `estimated_monthly_order_volume` VARCHAR(120) DEFAULT NULL,
  `application_note` VARCHAR(500) DEFAULT NULL,
  `submitted_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`wholesale_application_id`),
  UNIQUE KEY `uq_fp_wholesale_applications_user` (`user_id`),
  CONSTRAINT `fk_fp_wholesale_applications_user`
    FOREIGN KEY (`user_id`) REFERENCES `fp_users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
