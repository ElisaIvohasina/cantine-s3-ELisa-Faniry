# Journal de travail : ETU5007

> Copiez ce fichier dans `journal/` sous le nom `journal-ETU<numéro>.md` (avec votre numéro d'étudiant), puis remplissez-le au fil du travail.

- **Nom et prénom** : Razafindrainibe 
- **Numéro d'étudiant** : ETU5007
- **Rôle dans le binôme** : A
- **Dépôt** : https://github.com/ElisaIvohasina/cantine-s3-ELisa-Faniry
- **Binôme** : Rakotomalala Faniry Ulrich(ETU4734)

## Journal des tâches

Une ligne par tâche (ou par correction importante).

| Date | Tâche | Hash du commit | Jeux d'essai vérifiés (numéros) | Relecture croisée (qui a relu, remarque) |
|---|---|---|---|---|
 2026-12-18 13:35| mise en Configuration interne (completer le tache de mise en route d'enonce), et creation des fichiers journale Dépôt public créé  | - | mise en place de repositories interne | Nous deux a decouvre que il faut des plusituer config pour le fonctionne
|  2026-12-18 14:00 |premier commit « Projet de départ »| f0aeee7| Pages d'acceuille afficher | Faniry clone ce repository est il faire son travaille il|
| 2026-12-18 | Repérage du formulaire, des champs envoyés, des tables `menus` et `reservations`, et des données de démonstration | 9a1f2ab | — | — |
| 2026-12-18 | T1 : lecture des champs POST, conservation des valeurs saisies, préparation du message et réaffichage de la page | 9a1f2ab | — | — |
| 2026-12-18 | T2 : validation R1 du nom, du nombre entier de couverts (1 à 50) et de l’existence du menu | 9a1f2ab | N1-01 à N1-09 | — |
| 2026-12-18 | T2 : validation R2 du format et de l’existence des dates, de leur ordre et de la durée inclusive maximale de 5 jours | 9a1f2ab | N1-10 à N1-14 | — |
| 2026-12-18 | T3 : validation R3 du délai minimum de deux jours depuis la date reçue du formulaire | 9a1f2ab | N1-15 à N1-17 | — |
| 2026-12-18 | T3 : validation R4 en vérifiant chaque jour et en excluant les réservations annulées | 9a1f2ab | N1-18 à N1-24 | — |
| 2026-12-18 | T1 : enregistrement des demandes acceptées avec le statut `confirmee`, le montant 0 et la date reçue | 9a1f2ab | N1-09, N1-14, N1-17, N1-18, N1-20, N1-22, N1-24 | — |
| 2026-12-18 | T4 : exécution des 24 jeux d’essai ; correction de la comparaison de dates révélée par N1-09, puis nouvelle vérification | 9a1f2ab | N1-01 à N1-24 : résultats attendus obtenus | Relecture croisée du binôme à consigner |
| 2026-12-18 | Rédaction des réponses de réflexion du niveau 1 dans `NOTES.md` | 9a1f2ab | — | — |
| | | | | |
| | | | | |

## Difficultés rencontrées

(Un problème, la cause trouvée, la solution.)

### 1 - Validation des dates et calcul du délai
La comparaison des dates devait aussi accepter les réservations futures valides. J'ai corrigé le calcul en mesurant l'écart signé entre la date du jour reçue du formulaire et le premier jour de la réservation, puis j'ai vérifié les cas de début le jour même, demain et dans deux jours.

### 2 - Vérification de la disponibilité
Il fallait vérifier chaque jour de la période et ne pas compter les réservations annulées. J'ai fait une requête pour additionner les couverts des seules réservations confirmées dont la période inclut le jour contrôlé.

## Apprentissages

(Deux ou trois phrases : une notion maintenant comprise, une erreur à ne plus faire.)

Les valeurs envoyées par un formulaire doivent être vérifiées côté serveur, même si le navigateur propose des contrôles de saisie. Je sais maintenant valider une date réelle, calculer une durée inclusive et tester les règles dans un ordre fixe.

Pour éviter les erreurs de capacité, il faut contrôler tous les jours demandés et filtrer les réservations selon leur statut. Les essais limites m'ont aidé à repérer puis corriger une comparaison de dates incorrecte.
