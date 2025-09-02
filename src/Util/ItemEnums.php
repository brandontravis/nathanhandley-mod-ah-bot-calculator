<?php

namespace App\Util;

final class ItemEnums
{
    public static function className(int $classId): string
    {
        return match ($classId) {
            0 => 'Consumable', 1 => 'Container', 2 => 'Weapon', 3 => 'Gem', 4 => 'Armor',
            5 => 'Reagent', 6 => 'Projectile', 7 => 'Trade Good', 8 => 'Generic', 9 => 'Recipe',
            10 => 'Money', 11 => 'Quiver', 12 => 'Quest', 13 => 'Key', 15 => 'Misc', 16 => 'Glyph',
            default => 'Class ' . $classId,
        };
    }

    public static function subclassName(int $classId, int $subId): string
    {
        switch ($classId) {
            case 2: // Weapon
                $map = [
                    0 => 'Axe (1H)', 1 => 'Axe (2H)', 2 => 'Bow', 3 => 'Gun', 4 => 'Mace (1H)',
                    5 => 'Mace (2H)', 6 => 'Polearm', 7 => 'Sword (1H)', 8 => 'Sword (2H)', 9 => 'Obsolete',
                    10 => 'Staff', 11 => 'Exotic (1H)', 12 => 'Exotic (2H)', 13 => 'Fist Weapon',
                    14 => 'Miscellaneous', 15 => 'Dagger', 16 => 'Thrown', 17 => 'Spear', 18 => 'Crossbow',
                    19 => 'Wand', 20 => 'Fishing Pole',
                ];
                return $map[$subId] ?? ('Subclass ' . $subId);
            case 4: // Armor
                $map = [
                    0 => 'Miscellaneous', 1 => 'Cloth', 2 => 'Leather', 3 => 'Mail', 4 => 'Plate',
                    5 => 'Buckler (OBSOLETE)', 6 => 'Shield', 7 => 'Libram', 8 => 'Idol', 9 => 'Totem', 10 => 'Sigil',
                ];
                return $map[$subId] ?? ('Subclass ' . $subId);
            default:
                return 'Subclass ' . $subId;
        }
    }
}


