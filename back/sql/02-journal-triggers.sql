-- =====================================================================
-- Protection du journal : ni modification, ni suppression avant 12 mois.
-- À importer APRÈS 01-socle.sql, avec un compte administrateur MySQL
-- (privilège SUPER nécessaire si la journalisation binaire est active, erreur #1419 sinon).
-- =====================================================================
DROP TRIGGER IF EXISTS `journal_no_update`;
DROP TRIGGER IF EXISTS `journal_no_delete`;
DELIMITER $$
CREATE TRIGGER `journal_no_update` BEFORE UPDATE ON `journal` FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'journal : modification interdite';
END$$
CREATE TRIGGER `journal_no_delete` BEFORE DELETE ON `journal` FOR EACH ROW
BEGIN
  IF OLD.dateAction > NOW() - INTERVAL 12 MONTH THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'journal : suppression interdite avant 12 mois';
  END IF;
END$$
DELIMITER ;
