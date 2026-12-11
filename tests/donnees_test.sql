-- Jeu de données utilisé par le bot de migrations (CI) pour vérifier que
-- les pages de l'application fonctionnent avec le schéma migré.
-- Ce n'est pas une migration : ne pas l'exécuter en production.

INSERT INTO congres (CODECONGRES, VILLECONGRES, NUMEDITIONCONGRES, DTDEBUTCONGRES, DTFINCONGRES) VALUES
  (1, 'Lyon',   12, '2026-03-12', '2026-03-14'),
  (2, 'Nantes',  3, '2026-06-02', '2026-06-05');

INSERT INTO activites (CODEACTIVITE, NOMACTIVITE, PRIXACTIVITE) VALUES
  (1, 'Visite guidee',      42.50),
  (2, 'Diner de gala',      85.00),
  (3, 'Atelier sans congres', 10.00);

INSERT INTO proposer (CODECONGRES, CODEACTIVITE) VALUES
  (1, 1), (1, 2), (2, 1);
