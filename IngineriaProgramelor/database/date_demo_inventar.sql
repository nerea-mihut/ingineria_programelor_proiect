-- M.E.S.H. - piese demonstrative pentru inventar (versiunea 3, cu hale).
-- Sterge si reface DOAR stocul pieselor cu cod DEMO-. Piesele tale (de exemplu 156834)
-- si datele lor nu sunt atinse. Se poate rula de mai multe ori.
SET NAMES utf8mb4;
USE gestiune_cnc;

START TRANSACTION;

-- 1. Curata stocul demonstrativ vechi (miscari si pozitii), inclusiv duplicatele
DELETE m FROM miscare_stoc m
JOIN stoc_piesa sp ON sp.id_stoc = m.id_stoc
JOIN articol a ON a.id_articol = sp.id_articol
WHERE a.cod_articol LIKE 'DEMO-%';

DELETE sp FROM stoc_piesa sp
JOIN articol a ON a.id_articol = sp.id_articol
WHERE a.cod_articol LIKE 'DEMO-%';

-- 2. Sterge amplasarile "Hala principala" create de scripturile vechi, doar daca nu le foloseste nicio piesa
DELETE am FROM amplasare am
WHERE am.hala = 'Hala principala'
  AND NOT EXISTS (SELECT 1 FROM stoc_piesa sp WHERE sp.id_amplasare = am.id_amplasare);

-- 3. Piesele
INSERT INTO articol (cod_articol, denumire, producator, categorie, prag_minim) VALUES
('DEMO-SNZ-001', 'Senzor inductiv M12',     'Producator demo A', 'Senzori',     5),
('DEMO-REL-002', 'Releu 24 V DC',           'Producator demo B', 'Relee',      10),
('DEMO-CNT-003', 'Contactor tripolar 16 A', 'Producator demo A', 'Contactoare', 4),
('DEMO-CAB-004', 'Cablu M12 4 pini, 2 m',   'Producator demo B', 'Cabluri',     6),
('DEMO-SIG-005', 'Siguranta fuzibila 10 A', 'Producator demo C', 'Sigurante',  20)
AS nou
ON DUPLICATE KEY UPDATE
    denumire = nou.denumire,
    producator = nou.producator,
    categorie = nou.categorie,
    prag_minim = nou.prag_minim;

-- 4. Amplasarile alese de tine (hala, rotomat, raft), fiecare o singura data
INSERT INTO amplasare (hala, rotomat, raft) VALUES
('Hala 2', '2', '7'),
('Hala 1', '1', '5'),
('Hala 1', '1', '11'),
('Hala 2', '2', '3'),
('Hala 1', '1', '6')
AS nou
ON DUPLICATE KEY UPDATE hala = nou.hala;

-- 5. Stocul, cate un rand pe piesa, amplasare si stare
INSERT INTO stoc_piesa (id_articol, id_amplasare, stare, cantitate)
SELECT a.id_articol, am.id_amplasare, 'utilizabila', 8
FROM articol a, amplasare am
WHERE a.cod_articol = 'DEMO-SNZ-001' AND am.hala = 'Hala 2' AND am.rotomat = '2' AND am.raft = '7'
ON DUPLICATE KEY UPDATE cantitate = stoc_piesa.cantitate;

INSERT INTO stoc_piesa (id_articol, id_amplasare, stare, cantitate)
SELECT a.id_articol, am.id_amplasare, 'defecta', 2
FROM articol a, amplasare am
WHERE a.cod_articol = 'DEMO-SNZ-001' AND am.hala = 'Hala 1' AND am.rotomat = '1' AND am.raft = '5'
ON DUPLICATE KEY UPDATE cantitate = stoc_piesa.cantitate;

INSERT INTO stoc_piesa (id_articol, id_amplasare, stare, cantitate)
SELECT a.id_articol, am.id_amplasare, 'utilizabila', 10
FROM articol a, amplasare am
WHERE a.cod_articol = 'DEMO-REL-002' AND am.hala = 'Hala 1' AND am.rotomat = '1' AND am.raft = '11'
ON DUPLICATE KEY UPDATE cantitate = stoc_piesa.cantitate;

INSERT INTO stoc_piesa (id_articol, id_amplasare, stare, cantitate)
SELECT a.id_articol, am.id_amplasare, 'utilizabila', 6
FROM articol a, amplasare am
WHERE a.cod_articol = 'DEMO-CNT-003' AND am.hala = 'Hala 2' AND am.rotomat = '2' AND am.raft = '3'
ON DUPLICATE KEY UPDATE cantitate = stoc_piesa.cantitate;

INSERT INTO stoc_piesa (id_articol, id_amplasare, stare, cantitate)
SELECT a.id_articol, am.id_amplasare, 'utilizabila', 3
FROM articol a, amplasare am
WHERE a.cod_articol = 'DEMO-CAB-004' AND am.hala = 'Hala 2' AND am.rotomat = '2' AND am.raft = '7'
ON DUPLICATE KEY UPDATE cantitate = stoc_piesa.cantitate;

INSERT INTO stoc_piesa (id_articol, id_amplasare, stare, cantitate)
SELECT a.id_articol, am.id_amplasare, 'utilizabila', 40
FROM articol a, amplasare am
WHERE a.cod_articol = 'DEMO-SIG-005' AND am.hala = 'Hala 1' AND am.rotomat = '1' AND am.raft = '6'
ON DUPLICATE KEY UPDATE cantitate = stoc_piesa.cantitate;

-- 6. Istoricul: cate o receptie pentru fiecare rand de stoc demonstrativ
INSERT INTO miscare_stoc (id_stoc, id_utilizator, tip, variatie_cantitate, motiv)
SELECT sp.id_stoc,
       COALESCE(
           (SELECT id_utilizator FROM utilizator WHERE email = 'admin.mentenanta@mesh.test'),
           (SELECT id_utilizator FROM utilizator WHERE email = 'admin@mesh.test')
       ),
       'receptie', sp.cantitate, 'Stoc demonstrativ'
FROM stoc_piesa sp
JOIN articol a ON a.id_articol = sp.id_articol
WHERE a.cod_articol LIKE 'DEMO-%'
  AND sp.cantitate > 0
  AND NOT EXISTS (
      SELECT 1 FROM miscare_stoc m
      WHERE m.id_stoc = sp.id_stoc AND m.motiv = 'Stoc demonstrativ'
  );

COMMIT;

-- 7. Verificare: trebuie sa vezi 6 randuri de stoc, fiecare cu hala, rotomat si raft ale tale
SELECT a.cod_articol, am.hala, am.rotomat, am.raft, sp.stare, sp.cantitate
FROM articol a
JOIN stoc_piesa sp ON sp.id_articol = a.id_articol
JOIN amplasare am ON am.id_amplasare = sp.id_amplasare
WHERE a.cod_articol LIKE 'DEMO-%'
ORDER BY a.cod_articol, sp.stare;
