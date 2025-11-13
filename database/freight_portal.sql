-- Freight portal schema

CREATE TABLE IF NOT EXISTS `freight` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `origin` VARCHAR(255) NOT NULL,
  `destination` VARCHAR(255) NOT NULL,
  `weight` DECIMAL(10,2) NOT NULL,
  `bid_deadline` DATETIME NULL,
  `assigned_to` INT(11) NULL,
  `status` ENUM('available','won_pending','confirmed') NOT NULL DEFAULT 'available',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `won_at` DATETIME NULL,
  PRIMARY KEY (`id`),
  KEY `assigned_to` (`assigned_to`),
  CONSTRAINT `freight_assigned_to_adresse_fk` FOREIGN KEY (`assigned_to`) REFERENCES `adresse` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `freight_bid` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `freight_id` INT(11) NOT NULL,
  `adresse` INT(11) NOT NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `freight_id` (`freight_id`),
  KEY `adresse` (`adresse`),
  CONSTRAINT `freight_bid_freight_fk` FOREIGN KEY (`freight_id`) REFERENCES `freight` (`id`) ON DELETE CASCADE,
  CONSTRAINT `freight_bid_adresse_fk` FOREIGN KEY (`adresse`) REFERENCES `adresse` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

CREATE TABLE IF NOT EXISTS `freight_confirmation` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `freight_id` INT(11) NOT NULL,
  `adresse` INT(11) NOT NULL,
  `license_plate` VARCHAR(64) NOT NULL,
  `delivery_date` DATE NOT NULL,
  `confirmed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `freight_id` (`freight_id`),
  KEY `adresse` (`adresse`),
  CONSTRAINT `freight_conf_freight_fk` FOREIGN KEY (`freight_id`) REFERENCES `freight` (`id`) ON DELETE CASCADE,
  CONSTRAINT `freight_conf_adresse_fk` FOREIGN KEY (`adresse`) REFERENCES `adresse` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_general_ci;

-- Optional: rights entries to be inserted manually per user
-- INSERT INTO userrights (`user`,`module`,`action`,`permission`) VALUES (USER_ID,'freight','list',1);
-- INSERT INTO userrights (`user`,`module`,`action`,`permission`) VALUES (ADMIN_USER_ID,'freight','admin',1);
