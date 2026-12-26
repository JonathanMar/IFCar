<?php

declare(strict_types=1);

namespace IFCar\Domain;

/**
 * Pontos em que uma carona pode começar ou terminar, agrupados como aparecem na tela.
 * Para adaptar o IFCar a outro campus, basta trocar estas listas.
 *
 * Fontes: OpenStreetMap e projeto pedagógico do Técnico em Informática (setores de produção).
 */
final class Places
{
    /** Pelo menos uma ponta da carona fica em um destes grupos. */
    public const CAMPUS = [
        'Entrada e serviços' => [
            'Guarita',
            'Refeitório',
            'Lanchonete',
            'Almoxarifado',
            'Ambulatório',
            'Cooperativa Escolar (Coopam)',
            'Estação de Tratamento de Água',
            'Pavilhão Administrativo',
            'Registros Acadêmicos',
            'Outro ponto do campus',
        ],
        'Salas e biblioteca' => [
            'Biblioteca Monteiro Lobato',
            'CEAD (Educação a Distância)',
            'NIPE (Pesquisa e Extensão)',
            'Prédio da Agronomia',
            'Prédio da Biologia',
            'Prédio da Informática',
            'Prédio da Medicina Veterinária',
            'Prédio da Pedagogia',
            'Prédio do Café e Alimentos',
            'Prédio Pedagógico H',
            'Sala de Músicas',
        ],
        'Laboratórios e produção' => [
            'Agroindústria',
            'Apicultura',
            'Avicultura',
            'Bromatologia',
            'Cafeicultura',
            'Fruticultura',
            'Gado de Corte',
            'Laboratório de Café',
            'Laboratório de Solos',
            'Mecanização Agrícola',
            'Suinocultura',
            'Viveiro Florestal',
        ],
        'Esporte e moradia' => [
            'Campo de futebol',
            'CeCAES',
            'Moradia Estudantil',
            'Poliesportivo',
            'Quadrinha',
            'SELCA (Esporte, Lazer e Cultura)',
        ],
    ];

    public const CITY = [
        'Centro da cidade',
        'Rodoviária',
        'Igreja Matriz',
        'Santa Casa',
        'Praça São Judas Tadeu',
        'Outro ponto da cidade',
    ];

    /** "Outro ponto" só ajuda se a pessoa disser qual é. */
    public static function needsNote(string $place): bool
    {
        return str_starts_with($place, 'Outro ponto');
    }

    /** @return array<string, list<string>> */
    public static function groups(): array
    {
        return self::CAMPUS + ['Na cidade' => self::CITY];
    }

    public static function exists(string $place): bool
    {
        return self::onCampus($place) || in_array($place, self::CITY, true);
    }

    public static function onCampus(string $place): bool
    {
        return in_array($place, array_merge(...array_values(self::CAMPUS)), true);
    }
}
