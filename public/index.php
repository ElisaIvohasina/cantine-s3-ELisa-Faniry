<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => null,        // texte affiché en haut de page
        'type' => 'succes',       // 'succes' ou 'erreur'
        'saisie' => [],           // valeurs à remettre dans le formulaire
        'dateJour' => '2026-03-02',
    ]);
});

// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).
Flight::route('POST /reserver', function () {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data->getData();
    $client = trim((string) ($donnees['client'] ?? ''));
    $menu = (string) ($donnees['menu'] ?? '');
    $couvertsTexte = (string) ($donnees['couverts'] ?? '');
    $debutTexte = (string) ($donnees['date_debut'] ?? '');
    $finTexte = (string) ($donnees['date_fin'] ?? '');
    $dateJour = (string) ($donnees['date_jour'] ?? '');
    $saisie = ['client' => $client, 'menu' => $menu, 'couverts' => $couvertsTexte,
        'date_debut' => $debutTexte, 'date_fin' => $finTexte];
    $message = null;
    $type = 'erreur';

    // R1 : vérifier les champs et l'existence du menu.
    $menuStmt = $pdo->prepare('SELECT code FROM menus WHERE code = :code');
    $menuStmt->execute([':code' => $menu]);
    if (mb_strlen($client, 'UTF-8') < 1 || mb_strlen($client, 'UTF-8') > 40
        || !preg_match('/^[0-9]+$/', $couvertsTexte)
        || (int) $couvertsTexte < 1 || (int) $couvertsTexte > 50
        || $menuStmt->fetchColumn() === false) {
        $message = 'R1 : nom, couverts ou menu invalide.';
    } else {
        $couverts = (int) $couvertsTexte;
        $dateValide = static function (string $texte): bool {
            $date = DateTime::createFromFormat('!Y-m-d', $texte);
            return $date !== false && $date->format('Y-m-d') === $texte;
        };
        $debut = $dateValide($debutTexte) ? new DateTime($debutTexte) : false;
        $fin = $dateValide($finTexte) ? new DateTime($finTexte) : false;
        // R2 : format, existence, ordre et durée inclusive.
        if ($debut === false || $fin === false || $fin < $debut
            || ($debut !== false && $fin !== false && (int) $debut->diff($fin)->format('%a') + 1 > 5)) {
            $message = 'R2 : dates invalides ou période supérieure à 5 jours.';
        } elseif (!$dateValide($dateJour)
            || (int) (new DateTime($dateJour))->diff($debut)->format('%r%a') < 2) {
            // R3 : le début doit être au moins deux jours après la date reçue.
            $message = 'R3 : le premier jour doit être au moins deux jours après la date du jour.';
        } else {
            // R4 : contrôler chaque journée contre les réservations confirmées.
            $jour = clone $debut;
            $disponible = true;
            $occupation = $pdo->prepare("SELECT COALESCE(SUM(couverts), 0) FROM reservations
                WHERE statut = 'confirmee' AND date_debut <= :jour AND date_fin >= :jour");
            while ($jour <= $fin) {
                $jourTexte = $jour->format('Y-m-d');
                $occupation->execute([':jour' => $jourTexte]);
                if ((int) $occupation->fetchColumn() + $couverts > 120) {
                    $disponible = false;
                    break;
                }
                $jour->modify('+1 day');
            }
            if (!$disponible) {
                $message = 'R4 : capacité quotidienne de 120 couverts dépassée.';
            } else {
                // R5-R7 : repas × prix, majoration express, remise groupe, arrondi supérieur.
                $jours = (int) $debut->diff($fin)->format('%a') + 1;
                $repas = $couverts * $jours;
                $prixStmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
                $prixStmt->execute([':code' => $menu]);
                $montant = $repas * (int) $prixStmt->fetchColumn();
                $ecart = (int) (new DateTime($dateJour))->diff($debut)->format('%r%a');
                if ($ecart >= 2 && $ecart <= 4) {
                    $montant += intdiv($montant, 10);
                }
                if ($repas >= 100) {
                    $montant -= intdiv($montant, 10);
                }
                $montant = intdiv($montant + 99, 100) * 100;

                $insert = $pdo->prepare("INSERT INTO reservations
                    (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
                    VALUES (:client, :menu, :couverts, :debut, :fin, :montant, 'confirmee', :date_jour)");
                $insert->execute([':client' => $client, ':menu' => $menu, ':couverts' => $couverts,
                    ':debut' => $debutTexte, ':fin' => $finTexte, ':montant' => $montant, ':date_jour' => $dateJour]);
                $message = 'Réservation confirmée — montant : ' . number_format($montant, 0, '', ' ') . ' Ar.';
                $type = 'succes';
            }
        }
    }

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message, 'type' => $type, 'saisie' => $saisie, 'dateJour' => $dateJour,
    ]);
});

// R8 : annulation et remboursement calculés à partir de la date fournie.
Flight::route('POST /annuler/@id', function (string $id) {
    $pdo = Database::connexion();
    $donnees = Flight::request()->data->getData();
    $dateJour = (string) ($donnees['date_jour'] ?? '');
    $message = null;
    $type = 'erreur';
    $dateValide = static function (string $texte): bool {
        $date = DateTime::createFromFormat('!Y-m-d', $texte);
        return $date !== false && $date->format('Y-m-d') === $texte;
    };

    $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $reservation = $stmt->fetch();
    if (!$dateValide($dateJour) || $reservation === false || $reservation['statut'] !== 'confirmee') {
        $message = 'R8 : date, numéro ou statut de réservation invalide.';
    } else {
        $debut = new DateTime($reservation['date_debut']);
        $ecart = (int) (new DateTime($dateJour))->diff($debut)->format('%r%a');
        if ($ecart < 0) {
            $message = 'R8 : la réservation a déjà commencé.';
        } else {
            $pourcentage = $ecart >= 7 ? 100 : ($ecart >= 3 ? 50 : 0);
            $remboursement = intdiv((int) $reservation['montant'] * $pourcentage, 100);
            $update = $pdo->prepare("UPDATE reservations SET statut = 'annulee', date_annulation = :date,
                remboursement = :remboursement WHERE id = :id AND statut = 'confirmee'");
            $update->execute([':date' => $dateJour, ':remboursement' => $remboursement, ':id' => $id]);
            $message = 'R8 : réservation annulée — remboursement : ' . number_format($remboursement, 0, '', ' ') . ' Ar.';
            $type = 'succes';
        }
    }

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message, 'type' => $type, 'saisie' => [], 'dateJour' => $dateJour,
    ]);
});

Flight::start();
