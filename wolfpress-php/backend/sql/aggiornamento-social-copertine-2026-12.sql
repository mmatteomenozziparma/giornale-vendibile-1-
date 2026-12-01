-- Aggiornamento di dicembre 2026: accesso con Google, Microsoft, Apple e Facebook,
-- e immagine di copertina degli articoli. Da eseguire UNA volta su un database già
-- esistente (un database nuovo usa direttamente schema.sql). Prima: backup verificato.
USE wolfpress;

CREATE TABLE IF NOT EXISTS identita_social (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  generalita_id  BIGINT UNSIGNED NOT NULL,
  fornitore      ENUM('google','microsoft','apple','facebook') NOT NULL,
  soggetto       VARCHAR(255) NOT NULL,
  creato_il      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_identita_social (fornitore, soggetto),
  UNIQUE KEY uq_identita_social_account (generalita_id, fornitore),
  CONSTRAINT fk_identita_social_generalita FOREIGN KEY (generalita_id) REFERENCES generalita (id) ON DELETE CASCADE
) ENGINE=InnoDB;

ALTER TABLE articoli_giornali
  ADD COLUMN copertina VARCHAR(80) NULL AFTER letture;
