<?php
declare(strict_types=1);

use App\Config\AhbotConfig;
use App\Config\WorldserverConfig;
use App\DB\Db;
use App\Repo\ItemRepository;
use App\Pricing\PricingEngine;
use App\Util\ItemEnums;
use App\Repo\CharacterRepository;

// Simple front controller

header('Content-Type: application/json');

$root = realpath(__DIR__ . '/../../src');
if (!is_string($root)) {
    http_response_code(500);
    echo json_encode(['error' => 'Bad server path']);
    exit;
}
require_once $root . '/autoload.php';

function jsonOut(int $status, array $data): void {
    http_response_code($status);
    echo json_encode($data, JSON_PRETTY_PRINT);
}

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

try {
    if ($path === '/api/reload' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $ah = new AhbotConfig($root);
        $ah->reload();
        jsonOut(200, ['ok' => true]);
        return;
    }

    if ($path === '/api/price' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $itemId = isset($_GET['itemId']) ? (int)$_GET['itemId'] : 0;
        $stackCount = isset($_GET['stackCount']) ? max(1, (int)$_GET['stackCount']) : 1;
        if ($itemId <= 0) {
            jsonOut(400, ['error' => 'Invalid itemId']);
            return;
        }

        $worldCfg = new WorldserverConfig($root);
        $db = new Db($worldCfg);
        $repo = new ItemRepository($db->pdo());
        $item = $repo->findById($itemId);
        if (!$item) {
            jsonOut(404, ['error' => 'Item not found']);
            return;
        }

        $ah = new AhbotConfig($root);
        $ah->maybeReload();

        $pricing = PricingEngine::compute($ah, $item, $stackCount);

        $payload = [
            'stackCount' => $stackCount,
            'item' => [
                'entry' => $item['entry'],
                'name' => $item['name'],
                'class' => $item['class'],
                'className' => ItemEnums::className($item['class']),
                'subclass' => $item['subclass'],
                'subclassName' => ItemEnums::subclassName($item['class'], $item['subclass']),
                'quality' => $item['Quality'],
                'qualityName' => PricingEngine::mapQuality($item['Quality']),
                'itemLevel' => $item['ItemLevel'],
                'sellPriceCopper' => $item['SellPrice'],
            ],
            'inputs' => $pricing['inputs'],
            'output' => $pricing['output'],
        ];

        jsonOut(200, $payload);
        return;
    }

    if ($path === '/api/search' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
        if ($q === '' || strlen($q) < 2) {
            jsonOut(400, ['error' => 'Query too short']);
            return;
        }
        $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 20;
        $worldCfg = new WorldserverConfig($root);
        $db = new Db($worldCfg);
        $repo = new ItemRepository($db->pdo());
        $rows = $repo->searchByNameLike($q, $limit);
        jsonOut(200, ['results' => $rows]);
        return;
    }

    if ($path === '/api/character/inventory' && $_SERVER['REQUEST_METHOD'] === 'GET') {
        $name = isset($_GET['name']) ? trim((string)$_GET['name']) : '';
        if ($name === '') { jsonOut(400, ['error' => 'Missing name']); return; }

        $cfg = new WorldserverConfig($root);
        $dbChars = new \PDO($cfg->getCharDsn(), $cfg->getCharUser(), $cfg->getCharPass(), [\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION, \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC]);
        $dbWorld = new Db($cfg); // world for consistency if needed later
        $charRepo = new CharacterRepository($dbChars, $dbWorld->pdo());
        $guid = $charRepo->findGuidByName($name);
        if (!$guid) { jsonOut(404, ['error' => 'Character not found']); return; }

        $items = $charRepo->getBagItems($guid);
        $ah = new AhbotConfig($root);
        $ah->maybeReload();

        $result = [];
        foreach ($items as $row) {
            $pricing = PricingEngine::compute($ah, $row, max(1, (int)($row['stackCount'] ?? 1)));
            $out = $pricing['output']['buyout'];
            $result[] = [
                'entry' => $row['entry'],
                'name' => $row['name'],
                'class' => $row['class'],
                'quality' => $row['Quality'],
                'itemLevel' => $row['ItemLevel'],
                'stackCount' => $row['stackCount'],
                'min' => $out['minCopper'],
                'safeMin' => $out['safeMinCopper'],
                'median' => $out['medianCopper'],
                'safeMax' => $out['safeMaxCopper'],
                'max' => $out['maxCopper'],
            ];
        }

        jsonOut(200, ['guid' => $guid, 'items' => $result]);
        return;
    }

    jsonOut(404, ['error' => 'Not found']);
} catch (Throwable $e) {
    jsonOut(500, ['error' => $e->getMessage()]);
}


