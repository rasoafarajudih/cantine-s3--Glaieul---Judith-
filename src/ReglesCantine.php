<?php

declare(strict_types=1);

namespace App;

use DateTimeImmutable;
use InvalidArgumentException;
use PDO;

final class ReglesCantine
{
    public const CAPACITE_JOUR = 120;

    public static function ecartJours(string $dateDebut, string $dateFin): int
    {
        $d1 = DateTimeImmutable::createFromFormat('!Y-m-d', $dateDebut);
        $d2 = DateTimeImmutable::createFromFormat('!Y-m-d', $dateFin);

        if ($d1 === false || $d2 === false) {
            throw new InvalidArgumentException('Format de date attendu : AAAA-MM-JJ');
        }

        $diff = $d1->diff($d2);

        return $diff->invert === 1 ? -(int) $diff->days : (int) $diff->days;
    }

    public static function verifierR3(string $dateJour, string $dateDebut): ?string
    {
        if (self::ecartJours($dateJour, $dateDebut) < 2) {
            return 'R3 : la réservation doit commencer au moins 2 jours après la date du jour.';
        }

        return null;
    }

    public static function couvertsReservesJour(PDO $pdo, string $jour): int
    {
        $stmt = $pdo->prepare(
            "SELECT COALESCE(SUM(couverts), 0) AS total
             FROM reservations
             WHERE statut = 'confirmee'
               AND date_debut <= :jour
               AND date_fin >= :jour"
        );
        $stmt->execute([':jour' => $jour]);

        return (int) ($stmt->fetch()['total'] ?? 0);
    }

    public static function verifierR4(
        PDO $pdo,
        string $dateDebut,
        string $dateFin,
        int $couvertsDemandes
    ): ?string {
        $courant = DateTimeImmutable::createFromFormat('!Y-m-d', $dateDebut);
        $fin = DateTimeImmutable::createFromFormat('!Y-m-d', $dateFin);

        if ($courant === false || $fin === false) {
            return 'R4 : dates invalides.';
        }

        for (; $courant <= $fin; $courant = $courant->modify('+1 day')) {
            $jour = $courant->format('Y-m-d');
            $deja = self::couvertsReservesJour($pdo, $jour);

            if ($deja + $couvertsDemandes > self::CAPACITE_JOUR) {
                return "R4 : capacité dépassée le {$jour} ({$deja} déjà réservés + {$couvertsDemandes} demandés > " . self::CAPACITE_JOUR . ').';
            }
        }

        return null;
    }

    public static function calculerMontant(
        int $prixUnitaire,
        int $couverts,
        int $nbJours,
        int $ecartJours
    ): int {
        $repas = $couverts * $nbJours;
        $montant = $repas * $prixUnitaire;

        if ($ecartJours >= 2 && $ecartJours <= 4) {
            $montant += intdiv($montant * 10, 100);
        }

        if ($repas >= 100) {
            $montant -= intdiv($montant * 10, 100);
        }

        if ($montant > 0) {
            $montant = intdiv($montant + 99, 100) * 100;
        }

        return $montant;
    }
}