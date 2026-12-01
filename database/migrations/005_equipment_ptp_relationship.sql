ALTER TABLE equipements
  DROP INDEX code_equipement,
  DROP INDEX idx_equipements_mac,
  DROP COLUMN fabricant,
  DROP COLUMN numero_serie,
  DROP COLUMN adresse_mac,
  ADD COLUMN id_antenne_ptp BIGINT UNSIGNED NULL AFTER id_equipement,
  ADD INDEX idx_equipements_antenne_ptp (id_antenne_ptp),
  ADD INDEX idx_equipements_code (code_equipement),
  ADD CONSTRAINT fk_equipements_antenne_ptp
    FOREIGN KEY (id_antenne_ptp) REFERENCES equipements(id_equipement)
    ON UPDATE CASCADE ON DELETE SET NULL;
