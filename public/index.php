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

// Page d'accueil : formulaire de réservation et liste des réservations.
Flight::route('GET /', function () {
    afficherAccueil();
});

Flight::route('POST /reserver', function () {
    $donnees = Flight::request()->data->getData();
    $dateJour = $donnees['date_jour'] ?? '2026-03-02';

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
    $stmt = $pdo->prepare(
        "INSERT INTO reservations
            (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (:client, :menu, :couverts, :debut, :fin, 0, 'confirmee', :jour)"
    );
    $stmt->execute([
        ':client'   => $client,
        ':menu'     => $donnees['menu'] ?? '',
        ':couverts' => (int) $couverts,
        ':debut'    => $donnees['date_debut'] ?? '',
        ':fin'      => $donnees['date_fin'] ?? '',
        ':jour'     => $dateJour,
    ]);

    afficherAccueil('Réservation n° ' . $pdo->lastInsertId() . ' enregistrée.', 'succes', [], $dateJour);
});

Flight::start();
