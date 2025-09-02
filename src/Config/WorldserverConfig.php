<?php

namespace App\Config;

final class WorldserverConfig
{
    private string $host = '127.0.0.1';
    private int $port = 3306;
    private string $user = 'acore';
    private string $pass = '';
    private string $db = 'acore_world';

    private string $charHost = '127.0.0.1';
    private int $charPort = 3306;
    private string $charUser = 'acore';
    private string $charPass = '';
    private string $charDb = 'acore_characters';

    private string $rootPath;

    public function __construct(string $rootPath)
    {
        $this->rootPath = rtrim($rootPath, DIRECTORY_SEPARATOR);
        $this->parse();
    }

    private function parse(): void
    {
        // ../../configs/worldserver.conf relative to src
        $conf = $this->rootPath
            . DIRECTORY_SEPARATOR . '..'
            . DIRECTORY_SEPARATOR . '..'
            . DIRECTORY_SEPARATOR . 'configs'
            . DIRECTORY_SEPARATOR . 'worldserver.conf';

        if (!is_file($conf)) {
            return;
        }

        $content = file($conf, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        foreach ($content as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#') {
                continue;
            }
            if (stripos($line, 'WorldDatabaseInfo') === 0) {
                $parts = explode('=', $line, 2);
                if (count($parts) < 2) continue;
                $val = trim($parts[1]);
                $val = trim($val, " \t\"'");
                $ds = explode(';', $val);
                if (count($ds) >= 5) {
                    $this->host = $ds[0];
                    $this->port = (int)$ds[1];
                    $this->user = $ds[2];
                    $this->pass = $ds[3];
                    $this->db = $ds[4];
                }
            }
            if (stripos($line, 'CharacterDatabaseInfo') === 0) {
                $parts = explode('=', $line, 2);
                if (count($parts) < 2) continue;
                $val = trim($parts[1]);
                $val = trim($val, " \t\"'");
                $ds = explode(';', $val);
                if (count($ds) >= 5) {
                    $this->charHost = $ds[0];
                    $this->charPort = (int)$ds[1];
                    $this->charUser = $ds[2];
                    $this->charPass = $ds[3];
                    $this->charDb = $ds[4];
                }
            }
        }
    }

    public function getDsn(): string
    {
        return sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $this->host, $this->port, $this->db);
    }
    public function getUser(): string { return $this->user; }
    public function getPass(): string { return $this->pass; }

    public function getCharDsn(): string
    {
        return sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $this->charHost, $this->charPort, $this->charDb);
    }
    public function getCharUser(): string { return $this->charUser; }
    public function getCharPass(): string { return $this->charPass; }
}


