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

    $pdo = Database::connexion();
    $stmt = $pdo->prepare(
        "INSERT INTO reservations
            (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (:client, :menu, :couverts, :debut, :fin, 0, 'confirmee', :jour)"
    );
    $stmt->execute([
        ':client'   => $donnees['client'] ?? '',
        ':menu'     => $donnees['menu'] ?? '',
        ':couverts' => $donnees['couverts'] ?? '',
        ':debut'    => $donnees['date_debut'] ?? '',
        ':fin'      => $donnees['date_fin'] ?? '',
        ':jour'     => $dateJour,
    ]);

    afficherAccueil('Réservation n° ' . $pdo->lastInsertId() . ' enregistrée.', 'succes', [], $dateJour);
});

Flight::start();
