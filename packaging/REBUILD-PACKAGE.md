# Glamour Stitch: Rebuild and Update Guide

Use this every time a code change has to reach the master's PC.
Do the parts in order. Every command is for **PowerShell**.
Paste only the command itself, never the `PS C:\...>` prompt in front of it.

---

## The folders and what each one is for

| Folder | What it is | Rules |
|---|---|---|
| `C:\Projects\glamour-stitch` | The development project | Where code is written. Runs with `php artisan serve` and `npm run dev` |
| `C:\GlamourStitch-Package` | The package that is shipped | Never run it. It must never contain a `data` folder |
| `C:\GlamourStitch` (your PC) | Test install | Behaves like the master's PC and has its own `data` folder |
| `C:\GlamourStitch` (master's PC) | Live install | Its `data` folder holds all his customers and orders. Never overwrite or delete it |
| `C:\GlamourStitch-Tools` | Your private license tools | `private.key` lives here. Never copy it into the project or the package. Keep a backup somewhere safe |

## Golden rules

1. Never copy a `data` folder from one PC to another.
2. Never put `private.key` in the project or the package.
3. Stop `npm run dev` before building. A leftover `public\hot` file makes the packaged app open as a blank, unstyled page.
4. Always test in `C:\GlamourStitch` on your PC before touching the master's PC.
5. On the master's PC, update only the `app` folder.

---

## Part A: Before you build

1. In the two PowerShell windows running `php artisan serve` and `npm run dev`, press **Ctrl+C**.
2. Check these settings are real, not placeholders:
   - `config/shop.php`: `'phone'` is the shop's real number.
   - `config/app.php`: `'timezone' => 'Asia/Karachi'`.
   - `config/license.php`: `public_key` is your real public key and `contact` is your real phone.
3. Make sure everything you changed works in the dev project first (`php artisan serve` plus `npm run dev`).

## Part B: Build the front end

```
cd C:\Projects\glamour-stitch
npm run build
dir public\build\manifest.json
Remove-Item public\hot -ErrorAction SilentlyContinue
```

The `dir` line must show `manifest.json`. If it says the file is missing, the build failed. Read the error above it and fix that first.

## Part C: Update the package folder

```
Remove-Item C:\GlamourStitch-Package\app\public\build -Recurse -Force -ErrorAction SilentlyContinue

robocopy C:\Projects\glamour-stitch C:\GlamourStitch-Package\app /E /XD node_modules .git vendor tests /XF .env hot *.sqlite *.sqlite-journal license.key *.log

cd C:\GlamourStitch-Package\app
Remove-Item bootstrap\cache\*.php -ErrorAction SilentlyContinue
Remove-Item storage\framework\views\*.php, storage\framework\sessions\*, storage\framework\cache\data\* -Recurse -Force -ErrorAction SilentlyContinue
New-Item -ItemType Directory -Force storage\framework\cache\data, storage\framework\sessions, storage\framework\views, storage\logs, storage\app | Out-Null
composer install --no-dev --optimize-autoloader
```

Notes:
- robocopy prints a summary. Exit codes 0 to 7 all mean success.
- The copy skips `.env`, so the package keeps its own production `.env`.
- `composer install` only takes a few seconds when nothing changed. Run it every time, because it also refreshes the class list for any new PHP file.

Check the package is clean (the first must be `False`, the second `True`):

```
Test-Path C:\GlamourStitch-Package\data
Test-Path C:\GlamourStitch-Package\app\.env
```

## Part D: Test on your own PC

Close the Glamour Stitch window first, wait 10 seconds, then:

```
Remove-Item C:\GlamourStitch\app\public\build -Recurse -Force -ErrorAction SilentlyContinue
robocopy C:\GlamourStitch-Package\app C:\GlamourStitch\app /E
```

Open the **Glamour Stitch** desktop icon and check:

1. The app opens in its own window with the new changes visible.
2. The screens you changed work (do one real order from start to receipt).
3. Close the window, wait 10 seconds, and confirm there is no `php.exe` left in Task Manager.
4. Open it again. Your test data is still there.

If `C:\GlamourStitch` does not exist yet (first time, or after deleting it):

```
robocopy C:\GlamourStitch-Package C:\GlamourStitch /E
powershell -ExecutionPolicy Bypass -File C:\GlamourStitch\create-shortcut.ps1
```

## Part E: Update the master's PC

1. Copy `C:\GlamourStitch-Package\app` to a USB drive (the folder is called `app`).
2. On his PC, close Glamour Stitch and wait 10 seconds.
3. Optional safety copy, so you can roll back:
   ```
   robocopy C:\GlamourStitch\app C:\GlamourStitch\app-previous /E
   ```
4. Install the update (change `E:` to the USB drive letter):
   ```
   Remove-Item C:\GlamourStitch\app\public\build -Recurse -Force -ErrorAction SilentlyContinue
   robocopy E:\app C:\GlamourStitch\app /E
   ```
5. Open the icon. On start, the launcher first makes a backup of the database, then applies any new database changes by itself.
6. Check one real thing the update changed, and make sure an existing customer and order are still there.
7. He may need to tap his language button again after an update. That is normal.
8. After a week, delete `C:\GlamourStitch\app-previous`.

**Do not touch** `C:\GlamourStitch\data` and `C:\GlamourStitch\runtime`. Replace `runtime` only if the bundled PHP itself ever changes.

### Rolling back an update

Close the app, then:

```
robocopy C:\GlamourStitch\app-previous C:\GlamourStitch\app /MIR
```

Database changes are not undone by this. If the data itself is damaged, restore a backup (see below).

---

## Appendix 1: Installing on a new PC for the first time

1. Copy the whole `C:\GlamourStitch-Package` folder to the new PC and rename it `C:\GlamourStitch` (not Program Files, not the Desktop).
2. Check PHP runs:
   ```
   C:\GlamourStitch\runtime\php\php.exe -v
   ```
   If it fails or a DLL is missing, install the Microsoft Visual C++ Redistributable (x64) ("vc_redist.x64.exe" from Microsoft), restart, and try again.
3. Create the desktop icon:
   ```
   powershell -ExecutionPolicy Bypass -File C:\GlamourStitch\create-shortcut.ps1
   ```
4. Open the icon. It shows a **computer code** (`GS-XXXX-XXXX-XXXX-XXXX`).
5. Issue the license on your PC (see Appendix 2), paste the long key into the app, and press Activate.
6. Do one real order and print a test receipt on his printer.

He needs Microsoft Edge or Google Chrome (Windows 10 and 11 have Edge built in).

## Appendix 2: Issuing or re-issuing a license

On your PC, with the customer's computer code:

```
php C:\GlamourStitch-Tools\issue-license.php GS-XXXX-XXXX-XXXX-XXXX "Customer name"
```

Optional expiry date (a license that stops working after that day):

```
php C:\GlamourStitch-Tools\issue-license.php GS-XXXX-XXXX-XXXX-XXXX "Customer name" 2027-12-31
```

- The command prints one long line. Send it to the customer (WhatsApp works) and they paste it into the license box.
- A license only works on the PC it was made for. If Windows is reinstalled or the PC is replaced, the computer code changes and you issue a new license.
- The license is stored in `C:\GlamourStitch\data\license.key`.
- If you lose `private.key`, you can no longer issue licenses for this app. Keep two backups.

## Appendix 3: Backups

- Every time the app starts, it copies the database to `C:\GlamourStitch\data\backups\database-YYYY-MM-DD.sqlite` (one per day, the newest 30 are kept).
- These are on the same PC. Ask him to copy `C:\GlamourStitch\data\database.sqlite` to a USB drive every week.
- To restore: close the app, then copy the chosen backup file over `C:\GlamourStitch\data\database.sqlite` (rename the copy to `database.sqlite`).

## Appendix 4: If something goes wrong

Logs to read (send these when asking for help):

- `C:\GlamourStitch\data\launcher-error.log`
- `C:\GlamourStitch\data\php-errors.log`
- `C:\GlamourStitch\app\storage\logs\laravel.log`

| Problem | Likely cause and fix |
|---|---|
| Window opens blank or unstyled | `public\hot` existed when packaging, or `npm run build` was skipped. Redo Part B and C |
| Old screens after an update | `public\build` was not replaced. Delete `app\public\build` and copy again |
| "The program did not start in time" | Check `php-errors.log`. Often a missing Visual C++ Redistributable, or a PHP error in the new code |
| Shows "not activated" after an update | Check `data\license.key` still exists. Never overwrite `data` |
| Shows "not activated" on a new PC | Normal. Issue a license for that PC's computer code |
| Computer code shows `UNKNOWN` | PHP could not read the Windows machine ID. Check that `shell_exec` is not disabled |
| Page shows an error with `.env` or key wording | `app\.env` is missing from the package. See Appendix 5 |
| Nothing opens at all | Edge or Chrome is missing, or an old `php.exe` is still running on port 8765. Restart the PC |
| "Class not found" after update | `composer install --no-dev --optimize-autoloader` was skipped in Part C |

## Appendix 5: Re-creating the package from scratch

Only needed if `C:\GlamourStitch-Package` is lost.

1. Keep these four launcher files (copies are in any installed `C:\GlamourStitch`): `GlamourStitch.vbs`, `launcher.ps1`, `create-shortcut.ps1`, `icon.ico`.
2. Copy the PHP runtime (the same PHP the app was tested with):
   ```
   robocopy C:\xampp\php C:\GlamourStitch-Package\runtime\php /E /XD dev docs pear sessions logs tmp
   ```
3. Do Part A to Part C above (robocopy creates `app`).
4. Get a key for the production app, from the dev project:
   ```
   cd C:\Projects\glamour-stitch
   php artisan key:generate --show
   ```
5. Create `C:\GlamourStitch-Package\app\.env` containing (use the key printed above):
   ```
   APP_NAME="Glamour Stitch"
   APP_ENV=production
   APP_KEY=base64:PASTE_THE_KEY_HERE
   APP_DEBUG=false
   APP_URL=http://127.0.0.1:8765

   APP_LOCALE=en
   APP_FALLBACK_LOCALE=en

   LOG_CHANNEL=single
   LOG_LEVEL=error

   DB_CONNECTION=sqlite

   SESSION_DRIVER=file
   SESSION_LIFETIME=525600
   CACHE_STORE=file
   QUEUE_CONNECTION=sync
   ```
6. Run `composer install --no-dev --optimize-autoloader` inside `C:\GlamourStitch-Package\app`.

---

## Update log

Write one line each time an update is delivered.

| Date | What changed | Delivered to |
|---|---|---|
| | | |
