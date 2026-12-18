<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database;

Flight::set('flight.views.path', __DIR__ . '/../views');

function afficherAccueil(?string $message = null, string $type = 'succes', array $saisie = [], string $dateJour = '2026-03-02'): void
{
    $pdo = Database::connexion();

    Flight::render('accueil', [
        'reservations' => $pdo->query('SELECT * FROM reservations ORDER BY date_debut, id')->fetchAll(),
        'menus' => $pdo->query('SELECT code, libelle, prix FROM menus ORDER BY prix')->fetchAll(),
        'message' => $message,
        'type' => $type,
        'saisie' => $saisie,
        'dateJour' => $dateJour,
    ]);
}

function dateValide(string $texte): bool
{
    $d = DateTime::createFromFormat('!Y-m-d', $texte);
    return $d !== false && $d->format('Y-m-d') === $texte;
}

function couvertsReserves(PDO $pdo, string $jour): int
{
    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(couverts), 0) FROM reservations
         WHERE statut = 'confirmee' AND date_debut <= :jour AND date_fin >= :jour"
    );
    $stmt->execute([':jour' => $jour]);
    return (int) $stmt->fetchColumn();
}

function clientChevauche(PDO $pdo, string $client, string $debut, string $fin): bool
{
    $stmt = $pdo->prepare(
        "SELECT client FROM reservations
         WHERE statut = 'confirmee' AND date_debut <= :fin AND date_fin >= :debut"
    );
    $stmt->execute([':debut' => $debut, ':fin' => $fin]);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $autre) {
        if (mb_strtolower(trim($autre)) === mb_strtolower($client)) {
            return true;
        }
    }
    return false;
}

function calculerMontant(int $prixCouvert, int $couverts, int $jours, int $ecart): int
{
    $repas = $couverts * $jours;
    $montant = $repas * $prixCouvert;                  // prix de base

    if ($ecart >= 2 && $ecart <= 4) {                  // préparation express
        $montant += intdiv($montant * 10, 100);
    }

    if ($repas >= 100) {                               // remise grand groupe
        $montant -= intdiv($montant * 10, 100);
    }

    return intdiv($montant + 99, 100) * 100;           // arrondi à la centaine supérieure
}

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    afficherAccueil();
});

Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();
    $dateJour = trim($donnees['date_jour'] ?? '2026-03-02');

    $client = trim($donnees['client'] ?? '');
    if (mb_strlen($client) < 1 || mb_strlen($client) > 40) {
        afficherAccueil('R1 : le nom du client doit compter de 1 à 40 caractères.', 'erreur', $donnees, $dateJour);
        return;
    }

    $couverts = trim($donnees['couverts'] ?? '');
    if ($couverts === '' || !ctype_digit($couverts) || strlen($couverts) > 3
        || (int) $couverts < 1 || (int) $couverts > 50) {
            afficherAccueil('R1 : le nombre de couverts par jour doit être un entier de 1 à 50.', 'erreur', $donnees, $dateJour);
            return;
    }

    $pdo = Database::connexion();
    $stmt = $pdo->prepare('SELECT prix FROM menus WHERE code = :code');
    $stmt->execute([':code' => $donnees['menu'] ?? '']);
    $prixCouvert = $stmt->fetchColumn();   // false si aucun menu ne porte ce code
    if ($prixCouvert === false) {
        afficherAccueil("R1 : ce menu n'existe pas.", 'erreur', $donnees, $dateJour);
        return;
    }

    $debut = trim($donnees['date_debut'] ?? '');
    $fin = trim($donnees['date_fin'] ?? '');
    if (!dateValide($dateJour) || !dateValide($debut) || !dateValide($fin)) {
        afficherAccueil('R2 : les dates doivent être de vraies dates au format AAAA-MM-JJ.', 'erreur', $donnees, $dateJour);
        return;
    }

    if ($fin < $debut) {
        afficherAccueil('R2 : la date de fin ne peut pas être avant la date de début.', 'erreur', $donnees, $dateJour);
        return;
    }

    $jours = (new DateTime($debut))->diff(new DateTime($fin))->days + 1;
    if ($jours > 5) {
        afficherAccueil("R2 : la durée est de $jours jours, le maximum est 5.", 'erreur', $donnees, $dateJour);
        return;
    }

    $ecart = (int) (new DateTime($dateJour))->diff(new DateTime($debut))->format('%r%a');
    if ($ecart < 2) {
        afficherAccueil('R3 : le premier jour doit tomber au moins 2 jours après la date du jour.', 'erreur', $donnees, $dateJour);
        return;
    }

    $jour = new DateTime($debut);
    for ($i = 0; $i < $jours; $i++) {
        $texte = $jour->format('Y-m-d');
        $deja = couvertsReserves($pdo, $texte);
        if ($deja + (int) $couverts > 120) {
            afficherAccueil("R4 : le $texte, $deja couverts sont déjà réservés, avec $couverts de plus on dépasse 120.", 'erreur', $donnees, $dateJour);
            return;
        }
        $jour->modify('+1 day');
    }

    if (clientChevauche($pdo, $client, $debut, $fin)) {
        afficherAccueil('B1 : ce client a déjà une réservation confirmée qui chevauche cette période.', 'erreur', $donnees, $dateJour);
        return;
    }

    $montant = calculerMontant((int) $prixCouvert, (int) $couverts, $jours, $ecart);

    $stmt = $pdo->prepare(
        "INSERT INTO reservations
            (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (:client, :menu, :couverts, :debut, :fin, :montant, 'confirmee', :jour)"
    );
    $stmt->execute([
        ':client'   => $client,
        ':menu'     => $donnees['menu'] ?? '',
        ':couverts' => (int) $couverts,
        ':debut'    => $debut,
        ':fin'      => $fin,
        ':montant'  => $montant,
        ':jour'     => $dateJour,
    ]);

    afficherAccueil('Réservation n° ' . $pdo->lastInsertId() . ' enregistrée : montant ' . number_format($montant, 0, '', ' ') . ' Ar.', 'succes', [], $dateJour);
});

Flight::route('POST /annuler/@id', function (string $id) {
    $donnees = Flight::request()->data->getData();
    $dateJour = trim($donnees['date_jour'] ?? '2026-03-02');

    $pdo = Database::connexion();
    $stmt = $pdo->prepare('SELECT * FROM reservations WHERE id = :id');
    $stmt->execute([':id' => $id]);
    $reservation = $stmt->fetch();   // false si aucune ligne ne correspond

    if ($reservation === false) {
        afficherAccueil("R8 : la réservation n° $id n'existe pas.", 'erreur', [], $dateJour);
        return;
    }
    if ($reservation['statut'] === 'annulee') {
        afficherAccueil("R8 : la réservation n° $id est déjà annulée.", 'erreur', [], $dateJour);
        return;
    }

        if (!dateValide($dateJour)) {
        afficherAccueil('R8 : la date du jour doit être une vraie date au format AAAA-MM-JJ.', 'erreur', [], $dateJour);
        return;
    }

    $ecart = (int) (new DateTime($dateJour))->diff(new DateTime($reservation['date_debut']))->format('%r%a');
    if ($ecart < 0) {
        afficherAccueil("R8 : la réservation n° $id a déjà commencé, elle ne peut plus être annulée.", 'erreur', [], $dateJour);
        return;
    }

    if ($ecart >= 7) {
        $pourcentage = 100;
    } elseif ($ecart >= 3) {
        $pourcentage = 50;
    } else {
        $pourcentage = 0;
    }
    $remboursement = intdiv((int) $reservation['montant'] * $pourcentage, 100);

    $stmt = $pdo->prepare(
        "UPDATE reservations
        SET statut = 'annulee', date_annulation = :jour, remboursement = :remb
        WHERE id = :id"
    );
    $stmt->execute([':jour' => $dateJour, ':remb' => $remboursement, ':id' => $id]);

    afficherAccueil("Annulation n° $id : remboursement de $remboursement Ar ($pourcentage %).", 'succes', [], $dateJour);
});

Flight::start();
