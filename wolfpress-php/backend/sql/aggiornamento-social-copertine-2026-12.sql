-- Aggiornamento di dicembre 2026: accesso con account esterni (Google, Microsoft, Apple,
-- Facebook, GitHub, X, LinkedIn, WordPress.com, Disqus), immagine di copertina e commenti. Da eseguire UNA volta su un database già
-- esistente (un database nuovo usa direttamente schema.sql). Prima: backup verificato.
USE wolfpress;

CREATE TABLE IF NOT EXISTS identita_social (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  generalita_id  BIGINT UNSIGNED NOT NULL,
  fornitore      VARCHAR(20) NOT NULL,
  soggetto       VARCHAR(255) NOT NULL,
  creato_il      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_identita_social (fornitore, soggetto),
  UNIQUE KEY uq_identita_social_account (generalita_id, fornitore),
  CONSTRAINT fk_identita_social_generalita FOREIGN KEY (generalita_id) REFERENCES generalita (id) ON DELETE CASCADE
) ENGINE=InnoDB;

ALTER TABLE articoli_giornali
  ADD COLUMN copertina VARCHAR(80) NULL AFTER letture;

-- Chi aveva già eseguito la prima versione di questo file: la colonna diventa testo libero
-- per accogliere i nuovi fornitori (su una tabella appena creata non cambia nulla).
ALTER TABLE identita_social MODIFY fornitore VARCHAR(20) NOT NULL;

-- Commenti dei lettori agli articoli.
CREATE TABLE IF NOT EXISTS commenti_articoli (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  articolo_id    BIGINT UNSIGNED NOT NULL,
  generalita_id  BIGINT UNSIGNED NOT NULL,
  testo          TEXT NOT NULL,
  -- nascosto = tolto dalla pagina da chi modera (editore della testata o tecnico)
  stato          ENUM('visibile','nascosto') NOT NULL DEFAULT 'visibile',
  creato_il      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_commenti_articolo (articolo_id, stato, id),
  CONSTRAINT fk_commenti_articolo   FOREIGN KEY (articolo_id)   REFERENCES articoli_giornali (id) ON DELETE CASCADE,
  CONSTRAINT fk_commenti_generalita FOREIGN KEY (generalita_id) REFERENCES generalita (id) ON DELETE CASCADE
) ENGINE=InnoDB;
