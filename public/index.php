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

function afficher(string $message, string $type, array $saisie, string $dateJour): void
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

Flight::route('POST /reserver', function () {
    $d = Flight::request()->data->getData();

    $client   = trim((string) ($d['client'] ?? ''));
    $menu     = (string) ($d['menu'] ?? '');
    $couverts = trim((string) ($d['couverts'] ?? ''));
    $debut    = trim((string) ($d['date_debut'] ?? ''));
    $fin      = trim((string) ($d['date_fin'] ?? ''));
    $dateJour = trim((string) ($d['date_jour'] ?? '2026-03-02'));

    $pdo = Database::connexion();
    $stmt = $pdo->prepare(
        "INSERT INTO reservations
            (client, menu, couverts, date_debut, date_fin, montant, statut, date_reservation)
         VALUES (:client, :menu, :couverts, :debut, :fin, 0, 'confirmee', :jour)"
    );
    $stmt->execute([
        ':client'   => $client,
        ':menu'     => $menu,
        ':couverts' => (int) $couverts,
        ':debut'    => $debut,
        ':fin'      => $fin,
        ':jour'     => $dateJour,
    ]);

    //affichage de la page avec un message de succès
    afficher('Réservation n°' . $pdo->lastInsertId() . ' enregistrée.', 'succes', [], $dateJour);
});


// Vos routes sont à ajouter ici, avant Flight::start() (voir ENONCE.md).

Flight::start();