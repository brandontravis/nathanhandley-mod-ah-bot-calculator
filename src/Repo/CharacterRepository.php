<?php

namespace App\Repo;

use PDO;

final class CharacterRepository
{
    public function __construct(private PDO $pdoChars, private PDO $pdoWorld) {}

    public function findGuidByName(string $name): ?int
    {
        $stmt = $this->pdoChars->prepare('SELECT guid FROM characters WHERE name = :n LIMIT 1');
        $stmt->execute([':n' => $name]);
        $row = $stmt->fetch();
        return $row ? (int)$row['guid'] : null;
    }

    /**
     * Returns backpack items and items in equipped bags (excludes equipped and bank).
     * @return array<int,array{entry:int,name:string,class:int,Quality:int,ItemLevel:int,SellPrice:int,stackCount:int}>
     */
    public function getBagItems(int $guid): array
    {
        $sql = <<<SQL
SELECT ii.itemEntry AS entry,
       IFNULL(ii.count, 1) AS stackCount
FROM character_inventory ci
JOIN item_instance ii ON ii.guid = ci.item
LEFT JOIN character_inventory cb ON cb.item = ci.bag
WHERE ci.guid = :g
  AND (
        (ci.bag = 0 AND ci.slot BETWEEN 23 AND 38)
        OR (
            ci.bag > 0 AND cb.guid = ci.guid AND cb.bag = 0 AND cb.slot BETWEEN 19 AND 22
        )
      )
SQL;
        $stmt = $this->pdoChars->prepare($sql);
        $stmt->execute([':g' => $guid]);
        $items = $stmt->fetchAll() ?: [];
        if (!$items) return [];

        $entries = [];
        foreach ($items as $it) { $entries[(int)$it['entry']] = true; }
        $entryList = array_keys($entries);

        $templates = [];
        $inChunks = array_chunk($entryList, 500);
        foreach ($inChunks as $chunk) {
            $placeholders = implode(',', array_fill(0, count($chunk), '?'));
            $stmtW = $this->pdoWorld->prepare("SELECT entry, name, class, Quality, ItemLevel, SellPrice FROM item_template WHERE entry IN ($placeholders)");
            $stmtW->execute($chunk);
            foreach ($stmtW->fetchAll() ?: [] as $row) {
                $e = (int)$row['entry'];
                $templates[$e] = [
                    'entry' => $e,
                    'name' => (string)$row['name'],
                    'class' => (int)$row['class'],
                    'Quality' => (int)$row['Quality'],
                    'ItemLevel' => (int)$row['ItemLevel'],
                    'SellPrice' => (int)$row['SellPrice'],
                ];
            }
        }

        $out = [];
        foreach ($items as $it) {
            $e = (int)$it['entry'];
            $stack = (int)$it['stackCount'];
            if (!isset($templates[$e])) continue;
            $tpl = $templates[$e];
            $tpl['stackCount'] = $stack;
            $out[] = $tpl;
        }
        return $out;
    }
}


