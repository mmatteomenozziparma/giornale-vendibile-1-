-- Aggiornamento GDPR: da eseguire UNA volta su un database WolfPress già esistente
-- (un database nuovo usa direttamente schema.sql). Prima: backup verificato.
USE wolfpress;

ALTER TABLE generalita
  ADD COLUMN avviso_inattivita_il DATETIME NULL AFTER ultimo_accesso_il,
  ADD COLUMN eliminato_il DATETIME NULL AFTER avviso_inattivita_il;

ALTER TABLE iscrizioni
  ADD COLUMN newsletter_consenso_il DATETIME NULL AFTER newsletter;

-- Le iscrizioni alla newsletter già presenti non hanno una data di consenso:
-- nessun valore esistente prova un consenso, quindi vengono spente.
UPDATE iscrizioni SET newsletter = 0 WHERE newsletter = 1 AND newsletter_consenso_il IS NULL;

-- Registro delle operazioni sui dati personali (esportazioni, cancellazioni,
-- avvisi e pulizie automatiche): serve a dimostrare che cosa è stato fatto e
-- quando. Solo metadati: nessun nome, email o contenuto.
CREATE TABLE IF NOT EXISTS registro_privacy (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  generalita_id  BIGINT UNSIGNED NULL,
  azione         ENUM('esportazione','cancellazione','anonimizzazione','avviso_inattivita','cancellazione_inattivita',
                      'cancellazione_non_verificato','consenso_newsletter','revoca_newsletter','pulizia','backup','ripristino') NOT NULL,
  origine        ENUM('utente','staff','automatica') NOT NULL,
  dettaglio      VARCHAR(255) NULL,
  creato_il      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_registro_privacy (azione, creato_il)
) ENGINE=InnoDB;
