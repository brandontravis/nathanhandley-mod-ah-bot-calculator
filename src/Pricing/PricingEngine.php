<?php

namespace App\Pricing;

use App\Config\AhbotConfig;

final class PricingEngine
{
    public static function mapClassToCategory(int $class): string
    {
        return match ($class) {
            0 => 'Consumable', 1 => 'Container', 2 => 'Weapon', 3 => 'Gem', 4 => 'Armor',
            5 => 'Reagent', 6 => 'Projectile', 7 => 'TradeGood', 8 => 'Generic', 9 => 'Recipe',
            11 => 'Quiver', 12 => 'Quest', 13 => 'Key', 15 => 'Misc', 16 => 'Glyph',
            default => 'Misc',
        };
    }

    public static function mapQuality(int $q): string
    {
        return match ($q) {
            0 => 'Poor', 1 => 'Normal', 2 => 'Uncommon', 3 => 'Rare',
            4 => 'Epic', 5 => 'Legendary', 6 => 'Artifact', 7 => 'Heirloom',
            default => 'Normal',
        };
    }

    /**
     * @param array{entry:int,SellPrice:int,Quality:int,class:int,ItemLevel:int} $item
     * @return array<string,mixed>
     */
    public static function compute(AhbotConfig $cfg, array $item, int $stackCount): array
    {
        $entry = (int)$item['entry'];
        $sell = max(0, (int)$item['SellPrice']);
        $qualityName = self::mapQuality((int)$item['Quality']);
        $category = self::mapClassToCategory((int)$item['class']);
        $ilvl = (int)$item['ItemLevel'];

        $floorCenter = $cfg->getFloorCenter($category, $entry);
        $baseCenter = ($sell < $floorCenter && $floorCenter > 0) ? $floorCenter : $sell;

        $qualMult = (float)$cfg->getQualityMultiplier($qualityName);
        $catMult = (float)$cfg->getCategoryMultiplier($category);
        $ilvlMult = (float)$cfg->getItemLevelMultiplier();

        $baseMin = (int)floor($baseCenter * 0.75);
        $baseMax = (int)floor($baseCenter * 1.25);

        $priceMin = (int)floor($baseMin * $qualMult * $catMult);
        $priceMax = (int)floor($baseMax * $qualMult * $catMult);

        if ($ilvl > 0 && $ilvlMult > 0) {
            $factor = $ilvl * $ilvlMult;
            $priceMin = (int)floor($priceMin * $factor);
            $priceMax = (int)floor($priceMax * $factor);
        }

        $priceMin = max($priceMin, $sell);
        $priceMax = max($priceMax, $sell);

        $buyMin = (int)floor($priceMin * 0.70);
        $buyMax = (int)floor($priceMax * 1.30);
        if ($buyMin < $sell) {
            $buyMin = $sell;
            $altMax = (int)floor($sell * 1.25);
            if ($altMax < $buyMax) $buyMax = $altMax;
        }

        $central = (int)floor(($priceMin + $priceMax) / 2);
        $safeMin = max((int)floor($central * 0.80), $sell);
        $safeMax = max((int)floor($central * 1.20), $sell);
        $median = max($central, $sell);

        $st = max(1, (int)$stackCount);
        $scale = fn(int $c) => $c * $st;

        return [
            'inputs' => [
                'category' => $category,
                'quality' => $qualityName,
                'floorCenterCopper' => $floorCenter,
                'baseCenterCopper' => $baseCenter,
                'qualityMultiplier' => $qualMult,
                'categoryMultiplier' => $catMult,
                'itemLevelMultiplier' => $ilvlMult,
            ],
            'output' => [
                'buyout' => [
                    'minCopper' => $scale($buyMin),
                    'safeMinCopper' => $scale($safeMin),
                    'medianCopper' => $scale($median),
                    'safeMaxCopper' => $scale($safeMax),
                    'maxCopper' => $scale($buyMax),
                ],
            ],
        ];
    }
}


