<?php

declare(strict_types=1);

namespace IFCar\Domain;

/**
 * Pontos em que uma carona pode começar ou terminar.
 * Para adaptar o IFCar a outro campus, basta trocar estas listas.
 * Nomes conferidos no OpenStreetMap e em páginas do Campus Muzambinho.
 */
final class Places
{
    public const CAMPUS = [
        'Guarita',
        'Refeitório',
        'Biblioteca Monteiro Lobato',
        'Prédio Pedagógico H',
        'Prédio da Informática',
        'Pavilhão Administrativo',
        'Prédio da Agronomia',
        'Prédio da Medicina Veterinária',
        'Prédio da Biologia',
        'Prédio do Café e Alimentos',
        'Agroindústria',
        'Mecanização Agrícola',
        'CeCAES (Educação Física)',
        'Moradia Estudantil',
    ];

    public const CITY = [
        'Centro da cidade',
        'Rodoviária',
        'Igreja Matriz',
        'Santa Casa',
        'Praça São Judas Tadeu',
        'Outro ponto da cidade',
    ];

    /** @return array<string, list<string>> */
    public static function groups(): array
    {
        return ['No campus' => self::CAMPUS, 'Na cidade' => self::CITY];
    }

    public static function exists(string $place): bool
    {
        return self::onCampus($place) || in_array($place, self::CITY, true);
    }

    public static function onCampus(string $place): bool
    {
        return in_array($place, self::CAMPUS, true);
    }
}
