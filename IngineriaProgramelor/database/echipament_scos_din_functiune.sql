USE gestiune_cnc;

-- Ruleaza o singura data. Daca primesti "Duplicate column name", coloanele exista deja.
ALTER TABLE echipament
    ADD COLUMN scos_din_functiune TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN scos_la DATETIME NULL,
    ADD COLUMN motiv_scoatere VARCHAR(255) NULL;

SHOW COLUMNS FROM echipament LIKE '%scos%';
