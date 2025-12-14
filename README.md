# InventoryHub 2.0

InventoryHub is a desktop-distributed PHP/MySQL inventory management application. This repository contains the application and a bundled desktop distribution (CEF + PHP + MySQL) for Windows.

**Quick Links**
- **Desktop launcher:** [InventoryHub/desktop_dist/desktop_dist/launch.bat](InventoryHub/desktop_dist/desktop_dist/launch.bat)
- **Database setup script:** [InventoryHub/desktop_dist/desktop_dist/setup_db.bat](InventoryHub/desktop_dist/desktop_dist/setup_db.bat)
- **Web root:** [InventoryHub/desktop_dist/desktop_dist/www](InventoryHub/desktop_dist/desktop_dist/www)

**Prerequisites**
- Windows 10/11
- Git (for source management)

**Configure Git (if committing / pushing)**
If you see "Author identity unknown" when committing, configure Git:

```powershell
git config --global user.email "you@example.com"
git config --global user.name "Your Name"
```

To avoid repeated CRLF warnings on Windows you can set:

```powershell
git config --global core.autocrlf true
```

**Run (bundled desktop)**
1. Open PowerShell as Administrator.
2. From the repo root run the launcher:

```powershell
.\InventoryHub\desktop_dist\desktop_dist\launch.bat
```

This uses the bundled PHP and MySQL binaries inside `desktop_dist` and serves the app from the included `www` folder.

**Run (development / PHP web server)**
If you prefer running the PHP built-in server for quick dev testing:

```powershell
cd InventoryHub\desktop_dist\desktop_dist\www
php -S 127.0.0.1:8000
# then open http://127.0.0.1:8000 in a browser
```

**Database**
- A bundled MySQL is present at `InventoryHub/desktop_dist/desktop_dist/mysql` and can be configured via `setup_db.bat`.
- For custom setups, point the app's DB config to your MySQL instance and run the DB setup scripts found in `www/db` (if present).

**Project structure (high-level)**
- `InventoryHub/desktop_dist/desktop_dist/` — bundled desktop runtime: CEF, PHP, MySQL, and the `www` app.
- `InventoryHub/desktop_dist/desktop_dist/www/` — PHP application files and assets.

**Common tasks**
- Create initial commit and push to remote (example):

```powershell
git add -A
git commit -m "Initial commit"
git branch -M main
git remote add Inventory_hub https://github.com/Najeeb386/inventory-Hub.git
git push -u Inventory_hub main
```

If `git push` fails with `src refspec main does not match any`, ensure you created a commit and your local branch is named `main`.

**Troubleshooting**
- "LF will be replaced by CRLF" warnings are informational on Windows and are expected; set `core.autocrlf` if you want automatic normalization.
- If the app can't connect to MySQL, check that the bundled MySQL service is running or configure a local MySQL and update the app's DB config.

**Contributing**
- Fork the repo, create a feature branch, and open a pull request. Keep commits focused and include testing notes.

**License & Contact**
- See the `license.txt` files included in `desktop_dist` for bundled component licenses.
- For questions, open an issue in the remote repository or contact the repository owner.

---

This README is a concise starter. If you want, I can expand sections with configuration examples, API docs, or developer setup steps.
