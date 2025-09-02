<?php

namespace App\DB;

use App\Config\WorldserverConfig;
use PDO;
use PDOException;

final class Db
{
    private PDO $pdo;

    public function __construct(WorldserverConfig $cfg)
    {
        $opts = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];
        try {
            $this->pdo = new PDO($cfg->getDsn(), $cfg->getUser(), $cfg->getPass(), $opts);
        } catch (PDOException $e) {
            throw $e;
        }
    }

    public function pdo(): PDO
    {
        return $this->pdo;
    }
}



