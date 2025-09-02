## mod-ah-bot price calculator (local MVP)

A lightweight local web app to compute AHBot price ranges using:
- Live DB item data from `server/configs/worldserver.conf`
- Live AHBot config from `server/configs/modules/mod_ahbot.conf`
- Static pricing formula mirrored from `source/modules/mod-ah-bot/src/AuctionHouseBot.cpp`

### Checklist

- [x] Create folder structure
- [x] Initialize git repo (done if available)
- [ ] Ensure PHP with pdo_mysql is installed (Windows)
- [ ] Add config parsers (`worldserver.conf`, `mod_ahbot.conf`)
- [ ] Add DB access (PDO, `item_template` lookup)
- [ ] Implement pricing engine (bands, clamps, medians, safe ranges)
- [ ] Build API endpoints: `GET /api/price`, `POST /api/reload`
- [ ] Build frontend (Bootstrap + jQuery)
- [ ] Add "Model it" what-if controls (client-side recompute)
- [ ] Add reload-config button (calls `/api/reload`)
- [ ] Start server script and smoke test

### Quick start

1) Install PHP if missing (PowerShell):
```
winget install --id PHP.PHP -e
```
If `winget` is unavailable, download from `https://windows.php.net/download/` and add `php.exe` to PATH.

2) Start the local server:
```
scripts\start-server.bat
```
This serves the app at `http://127.0.0.1:8080/`.

3) Enter an item ID and fetch results.

### Notes

- Reads live configs directly from `../configs/` relative to this folder.
- No Composer/npm required. CDN Bootstrap and jQuery.
- Config is cached in memory; auto-reloads when you press the Reload button or if the file mtime changes.



