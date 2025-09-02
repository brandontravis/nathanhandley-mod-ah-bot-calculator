<?php

namespace App\Repo;

use PDO;

final class ItemRepository
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * @return array{entry:int,name:string,class:int,subclass:int,Quality:int,ItemLevel:int,SellPrice:int}|null
     */
    public function findById(int $entry): ?array
    {
        $stmt = $this->pdo->prepare('SELECT entry, name, class, subclass, Quality, ItemLevel, SellPrice FROM item_template WHERE entry = :id');
        $stmt->execute([':id' => $entry]);
        $row = $stmt->fetch();
        if (!$row) return null;
        // Normalize to ints
        $row['entry'] = (int)$row['entry'];
        $row['class'] = (int)$row['class'];
        $row['subclass'] = (int)$row['subclass'];
        $row['Quality'] = (int)$row['Quality'];
        $row['ItemLevel'] = (int)$row['ItemLevel'];
        $row['SellPrice'] = (int)$row['SellPrice'];
        return $row;
    }

    /**
     * Lightweight name LIKE search with limit.
     * @return array<int,array{entry:int,name:string,Quality:int,ItemLevel:int}>
     */
    public function searchByNameLike(string $nameLike, int $limit = 20): array
    {
        $limit = max(1, min(100, $limit));
        $stmt = $this->pdo->prepare('SELECT entry, name, Quality, ItemLevel FROM item_template WHERE name LIKE :q ORDER BY Quality DESC, ItemLevel DESC LIMIT :lim');
        $q = '%' . $nameLike . '%';
        $stmt->bindParam(':q', $q, PDO::PARAM_STR);
        $stmt->bindParam(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll() ?: [];
        foreach ($rows as &$r) {
            $r['entry'] = (int)$r['entry'];
            $r['Quality'] = (int)$r['Quality'];
            $r['ItemLevel'] = (int)$r['ItemLevel'];
        }
        return $rows;
    }
}


