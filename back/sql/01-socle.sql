-- =====================================================================
-- Plateforme Opso Santé : socle (comptes, sécurité, journal)
-- À importer UNE fois, dans une base vide en utf8mb4.
-- =====================================================================

-- Rôles : 1 = administrateur PRN, 2 = administrateur Opso Santé, 3 = utilisateur
CREATE TABLE IF NOT EXISTS `user` (
  `id`               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idRole`           TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `email`            VARCHAR(190) NOT NULL,
  `pswd`             VARCHAR(255) NULL COMMENT 'password_hash ; NULL = mot de passe jamais choisi',
  `nom`              VARCHAR(100) NOT NULL DEFAULT '',
  `prenom`           VARCHAR(100) NOT NULL DEFAULT '',
  `fonction`         VARCHAR(150) NOT NULL DEFAULT '',
  `tel`              VARCHAR(30) NOT NULL DEFAULT '',
  `idExterne`        VARCHAR(190) NULL COMMENT 'identifiant dans l''extranet (connexion future)',
  `active`           TINYINT(1) NOT NULL DEFAULT 1,
  `created`          DATETIME NOT NULL,
  `derniereConnexion` DATETIME NULL,
  `dateDesactivation` DATETIME NULL COMMENT 'départ du délai de 30 jours avant effacement',
  `dateEffacement`   DATETIME NULL COMMENT 'compte anonymisé',
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `idExterne` (`idExterne`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Échecs de connexion et verrouillage (y compris pour des adresses inconnues)
CREATE TABLE IF NOT EXISTS `user_session` (
  `username`     VARCHAR(190) NOT NULL,
  `nb_tenta`     INT UNSIGNED NOT NULL DEFAULT 0,
  `derniere`     DATETIME NOT NULL,
  `date_blocage` DATETIME NULL,
  PRIMARY KEY (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jetons de choix du mot de passe : aléatoires, stockés hachés, usage unique
CREATE TABLE IF NOT EXISTS `password_reset` (
  `id`        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `idUser`    INT UNSIGNED NOT NULL,
  `tokenHash` CHAR(64) NOT NULL,
  `expires`   DATETIME NOT NULL,
  `used`      TINYINT(1) NOT NULL DEFAULT 0,
  `created`   DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tokenHash` (`tokenHash`),
  KEY `idUser` (`idUser`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Journal des accès et des actions sur les données personnelles
CREATE TABLE IF NOT EXISTS `journal` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `dateAction` DATETIME NOT NULL,
  `idUser`     INT UNSIGNED NULL,
  `username`   VARCHAR(190) NULL,
  `ip`         VARCHAR(45) NULL,
  `action`     VARCHAR(50) NOT NULL,
  `details`    VARCHAR(500) NULL,
  PRIMARY KEY (`id`),
  KEY `dateAction` (`dateAction`),
  KEY `idUser` (`idUser`),
  KEY `action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
