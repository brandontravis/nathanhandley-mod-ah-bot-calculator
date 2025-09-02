<?php

namespace App\Config;

final class AhbotConfig
{
    private string $rootPath;
    private string $confPath;
    private int $mtime = 0;

    /** @var array<string,int> */
    private array $priceMinimumCenterBase = [];
    /** @var array<int,int> */
    private array $overrideItems = [];
    /** @var array<string,float> */
    private array $categoryMultiplier = [];
    /** @var array<string,float> */
    private array $qualityMultiplier = [];
    private float $itemLevelMultiplier = 0.0;

    public function __construct(string $rootPath)
    {
        $this->rootPath = rtrim($rootPath, DIRECTORY_SEPARATOR);
        // ../../configs/modules/mod_ahbot.conf relative to src
        $this->confPath = $this->rootPath
            . DIRECTORY_SEPARATOR . '..'
            . DIRECTORY_SEPARATOR . '..'
            . DIRECTORY_SEPARATOR . 'configs'
            . DIRECTORY_SEPARATOR . 'modules'
            . DIRECTORY_SEPARATOR . 'mod_ahbot.conf';
        $this->reload();
    }

    public function maybeReload(): void
    {
        $cur = is_file($this->confPath) ? (int)filemtime($this->confPath) : 0;
        if ($cur !== $this->mtime) {
            $this->reload();
        }
    }

    public function reload(): void
    {
        $this->priceMinimumCenterBase = [];
        $this->overrideItems = [];
        $this->categoryMultiplier = [];
        $this->qualityMultiplier = [];
        $this->itemLevelMultiplier = 0.0;

        if (!is_file($this->confPath)) {
            return;
        }
        $this->mtime = (int)filemtime($this->confPath);
        $lines = file($this->confPath, FILE_IGNORE_NEW_LINES) ?: [];
        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') continue;

            if (preg_match('/^AuctionHouseBot\.PriceMinimumCenterBase\.(\w+)\s*=\s*(\d+)/i', $line, $m)) {
                $this->priceMinimumCenterBase[$m[1]] = (int)$m[2];
                continue;
            }
            if (preg_match('/^AuctionHouseBot\.PriceMinimumCenterBase\.OverrideItems\s*=\s*(.*)$/i', $line, $m)) {
                $list = trim($m[1]);
                if ($list !== '') {
                    $pairs = explode(',', $list);
                    foreach ($pairs as $p) {
                        $p = trim($p);
                        if ($p === '') continue;
                        [$id, $copper] = array_map('trim', explode(':', $p));
                        $idNum = (int)$id; $copNum = (int)$copper;
                        if ($idNum > 0 && $copNum >= 0) $this->overrideItems[$idNum] = $copNum;
                    }
                }
                continue;
            }
            if (preg_match('/^AuctionHouseBot\.PriceMultiplier\.Category\.(\w+)\s*=\s*([0-9.]+)/i', $line, $m)) {
                $this->categoryMultiplier[$m[1]] = (float)$m[2];
                continue;
            }
            if (preg_match('/^AuctionHouseBot\.PriceMultiplier\.Quality\.(\w+)\s*=\s*([0-9.]+)/i', $line, $m)) {
                $this->qualityMultiplier[$m[1]] = (float)$m[2];
                continue;
            }
            if (preg_match('/^AuctionHouseBot\.PriceMultiplier\.ItemLevel\s*=\s*([0-9.]+)/i', $line, $m)) {
                $this->itemLevelMultiplier = (float)$m[1];
                continue;
            }
        }
    }

    public function getFloorCenter(string $category, int $itemId): int
    {
        if (isset($this->overrideItems[$itemId])) {
            return $this->overrideItems[$itemId];
        }
        return $this->priceMinimumCenterBase[$category] ?? 0;
    }

    public function getCategoryMultiplier(string $category): float
    {
        return $this->categoryMultiplier[$category] ?? 1.0;
    }

    public function getQualityMultiplier(string $quality): float
    {
        return $this->qualityMultiplier[$quality] ?? 1.0;
    }

    public function getItemLevelMultiplier(): float
    {
        return $this->itemLevelMultiplier;
    }
}


