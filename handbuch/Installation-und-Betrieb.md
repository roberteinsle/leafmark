# Installation und Betrieb

Leafmark wird nach dem Muster **GitHub → GHCR → Coolify** betrieben: GitHub Actions baut das Image, die GitHub Container Registry speichert es, Coolify zieht und startet es nur. Coolify baut nie selbst.

## Bausteine

| Baustein | Aufgabe |
|---|---|
| App-Container | `serversideup/php` mit PHP 8.5, Nginx und PHP-FPM; lauscht auf Port 8080 |
| PostgreSQL 16 | eigene Coolify-Resource, nicht Teil des App-Compose |
| Volume `app-storage` | `storage/` der App: Cover, Logs, Sessions, Caches |

Ein Worker oder Scheduler ist nicht nötig: Leafmark stellt keine Jobs in eine Warteschlange und plant keine Aufgaben.

## Einrichtung in Coolify

Voraussetzung ist ein Server mit Coolify und eine Domain, deren DNS-Eintrag auf ihn zeigt. Beides erklärt Schritt für Schritt die allgemeine Anleitung [Apps selbst hosten](https://www.einsle.com/selbst-hosten) (Schritte 1 bis 5). Die folgenden Schritte ersetzen dort Schritt 6.

1. **GHCR-Zugriff für den Server:** nur nötig, wenn du ein eigenes, privates Image nutzt. Das Image des Projekts ist öffentlich, dann weiter mit Schritt 2. Sonst einmalig einen GitHub-Token (classic) nur mit `read:packages` anlegen und auf dem Server anmelden:
   ```bash
   echo '<TOKEN>' | docker login ghcr.io -u <github-account> --password-stdin
   ```
2. **Postgres-Resource:** New Resource → PostgreSQL 16, nicht öffentlich erreichbar. Den internen Hostnamen aus „Postgres URL (internal)“ notieren.
3. **App-Resource:** New Resource → Docker Compose Empty, Inhalt von `deploy/docker-compose.coolify.yml` einfügen. Die App hängt im Netz `coolify` und erreicht darüber Postgres.
4. **Umgebungsvariablen** setzen (Tabelle unten).
5. **Domain** am Service `app` mit internem Port **8080**.
6. **Backups** an der Postgres-Resource aktivieren. Das Volume `app-storage` sichert das Server-Backup.
7. **Deploy** klicken, die Domain öffnen und **sofort das erste Konto anlegen**: Es wird Admin.
8. Unter **Admin → Systemeinstellungen** SMTP einrichten und festlegen, wer ein Konto bekommt: offen für alle, nur per Einladung oder niemand (siehe [Administration](Administration.md#registrierung)).

### Umgebungsvariablen

| Variable | Pflicht | Bedeutung |
|---|---|---|
| `APP_IMAGE` | ja | z. B. `ghcr.io/<owner>/leafmark` |
| `APP_TAG` | nein | leer = `latest`; für Rollbacks ein älterer Tag |
| `APP_KEY` | ja | auf dem Server erzeugen mit `echo "base64:$(openssl rand -base64 32)"`. **Nie mehr ändern**: damit sind 2FA-Schlüssel, SMTP-Passwort und API-Schlüssel verschlüsselt |
| `APP_URL` | ja | öffentliche Adresse, z. B. `https://books.example.com`; Passkeys sind daran gebunden |
| `DB_HOST` | ja | interner Hostname der Postgres-Resource |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | ja | Zugangsdaten der Postgres-Resource |
| `DB_PORT` | nein | Standard 5432 |
| `APP_LOCALE` | nein | Standardsprache für Besucher und neue Konten, wenn die Browsersprache nicht passt: `en`, `de`, `fr`, `it`, `pl`, `es` |
| `ADMIN_EMAIL` | nein | wer sich mit dieser Adresse registriert, wird Admin (mit SMTP erst nach Bestätigung der Adresse) |
| `GOOGLE_BOOKS_API_KEY` | nein | Ersatz, falls kein Schlüssel in den Systemeinstellungen steht |
| `GOOGLE_SITE_VERIFICATION` | nein | Token der Google Search Console, erzeugt das passende Meta-Tag |
| `PROJECT_REPOSITORY` | nein | `<owner>/leafmark`: zeigt unter `/` die Projekt-Landingpage mit Links zu diesem Repository und liefert `/sitemap.xml`, `/robots.txt` und `/llms.txt` (Kurzbeschreibung für KI-Assistenten). Leer = kurze Willkommensseite |

SMTP und die übrigen API-Schlüssel werden in der Oberfläche gesetzt, siehe [Administration](Administration.md).

## Deployment

Ein Merge nach `main` startet die GitHub Action: Tests gegen Postgres, Image bauen, nach GHCR schieben, PHP-Version ausgeben, Frontend auf Schlüssel prüfen. Ist die Repository-Variable `AUTO_DEPLOY=true` gesetzt, stößt die Action danach Coolify über den Webhook an (`COOLIFY_WEBHOOK`, `COOLIFY_TOKEN` als Secrets); sonst in Coolify auf **Deploy** klicken.

Beim Start führt der Container Migrationen aus, legt den Storage-Link an und baut die Caches. Die App ist dabei einige Sekunden nicht erreichbar.

**Prüfen nach dem Deploy:** `<APP_URL>/up` liefert 200, und `docker exec <container> php -v` zeigt die aktuelle PHP-Version.

## Auf einen anderen Server oder eine neue Domain umziehen

Beim reinen Domainwechsel entfallen die Schritte 2 bis 5.

**Einfacher bei wenigen Nutzern:** die neue Instanz leer mit eigenem `APP_KEY` einrichten und jede Bibliothek per [ZIP-Export und -Import](Buecher-und-Import.md#bibliothek-sichern-und-umziehen-zip) übertragen. Konten, Buchclubs und Systemeinstellungen (SMTP, API-Schlüssel, Registrierung) werden dann neu angelegt; die Schritte 3 und 4 entfallen.

**Vorher prüfen:** Kann sich jeder Nutzer ohne Passkey anmelden (E-Mail-Link oder Passwort mit 2FA)? **Passkeys sind an die alte Domain gebunden** und müssen danach neu eingerichtet werden.

1. **Neue Adresse eintragen:** am Service `app` die neue Domain (Port 8080), `APP_URL` auf die neue Adresse.
2. **Neuen Server vorbereiten:** wie unter [Einrichtung in Coolify](#einrichtung-in-coolify), alle Umgebungsvariablen vom alten Server übernehmen. **`APP_KEY` muss identisch sein**, sonst sind 2FA-Schlüssel, SMTP-Passwort und API-Schlüssel verloren. `DB_*` zeigt auf die neue Postgres-Resource. Die App noch nicht starten.
3. **Alte App stoppen** (nur die App, nicht Postgres), damit keine Änderungen verloren gehen. Dann auf dem alten Server sichern:
   ```bash
   docker exec <postgres-container> pg_dump -U <db-user> -Fc <db-name> > leafmark.dump
   docker run --rm -v <resource-uuid>_app-storage:/s:ro -v "$PWD":/b alpine tar czf /b/leafmark-storage.tgz -C /s .
   scp leafmark.dump leafmark-storage.tgz <neuer-server>:
   ```
4. **Auf dem neuen Server einspielen:**
   ```bash
   docker exec -i <postgres-container> pg_restore -U <db-user> -d <db-name> --clean --if-exists --no-owner --no-acl --exit-on-error < leafmark.dump
   docker volume create <resource-uuid>_app-storage
   docker run --rm -v <resource-uuid>_app-storage:/s -v "$PWD":/b:ro alpine sh -c 'tar xzf /b/leafmark-storage.tgz -C /s && chown -R 82:82 /s'
   ```
   `<resource-uuid>` ist die UUID der neuen App-Resource (steht in der Coolify-URL).
5. **Auto-Deploy umstellen:** `COOLIFY_WEBHOOK` und `COOLIFY_TOKEN` in den GitHub-Secrets auf die neue Coolify-Instanz ändern. Sonst aktualisiert ein Merge weiter den alten Server.
6. **App deployen und vor der DNS-Umstellung testen:**
   ```bash
   curl -kI --resolve <neue-domain>:443:127.0.0.1 https://<neue-domain>/up   # erwartet: 200
   ```
7. **DNS** der neuen Domain auf den Server setzen, dann Anmeldung, Bücher und Cover im Browser prüfen.
8. Ist der Google-Books-Schlüssel auf eine IP-Adresse beschränkt, in der Google Cloud Console die neue Server-IP eintragen.
9. Alten Stand etwa zwei Wochen gestoppt aufbewahren, dann löschen.

## Releases und Rollback

Ein Git-Tag `v1.2.3` erzeugt zusätzlich die Image-Tags `1.2.3` und `1.2`. Jeder Build bekommt außerdem `sha-<commit>`.

**Rollback:** `APP_TAG` in Coolify auf einen älteren Tag setzen und deployen; zurück auf aktuell mit leerem `APP_TAG`. Datenbank-Migrationen werden dabei nicht zurückgerollt – vor einem Rollback über eine Migration hinweg erst das Datenbank-Backup einspielen. Nie auf ein Image mit ungepatchter PHP-Version zurückrollen (die Version steht im Log der Action).

## PHP-Updates

- **Kritischer Patch:** in GitHub unter Actions → Build & Push → **Run workflow** mit `no_cache` starten, PHP-Version im Log prüfen, deployen.
- **Normaler Patch:** nichts zu tun, der wöchentliche Rebuild (montags) holt ihn.
- **Neue Minor-Version:** `Dockerfile` (`ARG PHP_VERSION`), `composer.json` (`"php"`) und `.devcontainer/devcontainer.json` im selben Commit ändern, `composer update`, Tests, mergen, Release-Tag setzen.

## Fehlerbehebung

**Container startet ständig neu, Meldung „storage is not writable“:** Coolify hat das Volume `app-storage` leer und mit Besitzer `root` angelegt. Einmal auf dem Server:

```bash
docker run --rm -u root -v <resource-uuid>_app-storage:/s --entrypoint sh <APP_IMAGE>:latest -c 'chown -R 82:82 /s'
```

Danach den Container neu starten. Fehlende Unterordner legt Leafmark beim Start selbst an.

**„could not translate host name“ beim Start:** `DB_HOST` prüfen und ob die Postgres-Resource auf demselben Server im Netz `coolify` läuft.

**Google Books liefert nichts:** in den Systemeinstellungen **Google-Books-Schlüssel testen**; meist passt die IP-Einschränkung nicht oder das Kontingent ist erschöpft.

**Logs:** in Coolify unter der Resource → Logs, oder `docker logs <container>`.
