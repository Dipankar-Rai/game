<?php

namespace App\Games;

use Random\Randomizer;

/**
 * Cards are whole numbers: suit * 13 + rank - 1, with ace as rank 1. A printed joker is 52.
 */
final class Card
{
    public const JOKER = 52;

    private const SUITS = ['♠', '♥', '♣', '♦'];

    private const SUIT_NAMES = ['spades', 'hearts', 'clubs', 'diamonds'];

    private const RANKS = [1 => 'A', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K'];

    private const RANK_NAMES = [1 => 'Ace', 11 => 'Jack', 12 => 'Queen', 13 => 'King'];

    public static function make(string $label): int
    {
        return array_search(mb_substr($label, -1), self::SUITS, true) * 13
            + array_search(mb_substr($label, 0, -1), self::RANKS) - 1;
    }

    public static function rank(int $card): int
    {
        return $card % 13 + 1;
    }

    public static function suit(int $card): int
    {
        return intdiv($card, 13);
    }

    public static function rankLabel(int $rank): string
    {
        return self::RANKS[$rank];
    }

    public static function suitLabel(int $card): string
    {
        return self::SUITS[self::suit($card)];
    }

    public static function isRed(int $card): bool
    {
        return $card !== self::JOKER && self::suit($card) % 2 === 1;
    }

    public static function name(int $card): string
    {
        if ($card === self::JOKER) {
            return 'Joker';
        }

        $rank = self::rank($card);

        return (self::RANK_NAMES[$rank] ?? $rank).' of '.self::SUIT_NAMES[self::suit($card)];
    }

    /**
     * Shuffle with the system's secure random source.
     *
     * @param  list<int>  $cards
     * @return list<int>
     */
    public static function shuffle(array $cards): array
    {
        return (new Randomizer)->shuffleArray($cards);
    }
}
