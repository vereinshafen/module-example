<picture>
  <source media="(prefers-color-scheme: dark)" srcset=".github/branding/banner-dark.png">
  <img alt="Vereinshafen" src=".github/branding/banner-light.png" width="480">
</picture>

[![CI](https://github.com/vereinshafen/module-example/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/vereinshafen/module-example/actions/workflows/ci.yml)
[![Lizenz](https://img.shields.io/github/license/vereinshafen/module-example)](LICENSE)
[![Release](https://img.shields.io/github/v/release/vereinshafen/module-example)](https://github.com/vereinshafen/module-example/releases)

# Beispielmodul für Vereinshafen

Dieses Modul zeigt, wie ein Modul für [Vereinshafen](https://github.com/vereinshafen/vereinshafen) aufgebaut ist: eine Seite mit Notizen, eine Karte auf der Startseite, ein Menüeintrag, ein Befehl, eine E-Mail-Vorlage, eine Erweiterung des Mitgliederformulars, eine Einstellungskarte mit Hinweis, Einschübe in Seiten der Anwendung und eigene Tabellen mit Migrationen. Kopiere es als Ausgangspunkt für ein eigenes Modul.

![Die Seite des Beispielmoduls in Vereinshafen](.github/branding/example.png)

## Was das Modul in der Anwendung zeigt

- **Einstellungskarte:** Wer das Recht „Beispielmodul einstellen“ hat, findet auf der Einstellungsseite des Systems die Karte „Beispielmodul“. Dort speichert man einen Hinweis von höchstens 255 Zeichen; ein leeres Feld entfernt ihn. Ein längerer Text wird mit einer Meldung abgelehnt und nicht gespeichert. Ohne das Recht sieht man die Karte nicht und kann nichts speichern.
- **Hinweis:** Der gespeicherte Hinweis steht als einfacher Text über den Seiten der Anwendung und auf der Anmeldeseite. Ohne Hinweis erscheint nichts.
- **Link auf der Anmeldeseite:** Unter dem Formular steht ein Link „Über das Beispielmodul“ auf die öffentliche Seite des Moduls.
- **Bemerkung beim Mitglied:** Ist das Modul „members“ eingeschaltet und hat ein Mitglied eine Bemerkung, zeigt dessen Seite sie in einem eigenen Abschnitt „Bemerkung“. Ohne Bemerkung gibt es keinen Abschnitt.

Im Code liegen die Karte in `src/NoticeSettings.php` (ein `SettingsContributorInterface`), Hinweis und Link in `src/ExampleSlots.php` (Slots `core.notice` und `core.login`) und der Abschnitt in `src/Member/RemarkSlot.php` (Slot `members.member.detail`).

## Ein Release installieren

1. Lade `vereinshafen-example-X.Y.Z.zip` von der Seite der [Releases](https://github.com/vereinshafen/module-example/releases) herunter.
2. Entpacke das Archiv. Es enthält den Ordner `example`.
3. Kopiere den Ordner in den Modulordner deiner Installation und öffne die Modulseite von Vereinshafen oder starte `vereinshafen:update`. Das Modul erscheint dort ausgeschaltet und kann eingeschaltet werden.

`requires-core` in der `composer.json` nennt die Versionen von Vereinshafen, zu denen das Modul passt.

## Tests ausführen

Die Tests laufen in einer Kopie der Anwendung:

```sh
git clone https://github.com/vereinshafen/vereinshafen.git
git clone https://github.com/vereinshafen/module-example.git vereinshafen/modules/example
cd vereinshafen
cp .env.example .env
```

Fülle in der neuen `.env` die beiden leeren Werte aus. Für die Tests genügen diese:

```sh
APP_SECRET=nur-fuer-die-entwicklung
DATABASE_URL="postgresql://vereinshafen:vereinshafen@db:5432/vereinshafen?serverVersion=19&charset=utf8"
```

Danach:

```sh
docker compose -f compose.tools.yaml run --rm php composer install
docker compose -f compose.tools.yaml run --rm php bin/phpunit modules/example/tests
docker compose -f compose.tools.yaml run --rm php vendor/bin/php-cs-fixer check --diff modules/example
docker compose -f compose.tools.yaml run --rm php vendor/bin/phpstan analyse --no-progress --memory-limit=1G modules/example
```

Bis zum ersten Release von Vereinshafen liegt die Anwendung im Zweig `wcc/milestone-1`: Klone sie mit `git clone -b wcc/milestone-1 ...`.

## Handbuch

Wie man ein Modul schreibt und in einem eigenen Repository pflegt, steht im [Entwicklerhandbuch](https://github.com/vereinshafen/vereinshafen/blob/main/docs/dev/index.md) von Vereinshafen, bis zu dessen erstem Release im [Zweig `wcc/milestone-1`](https://github.com/vereinshafen/vereinshafen/blob/wcc/milestone-1/docs/dev/index.md).

## Lizenz

AGPL-3.0-or-later, siehe `LICENSE`.
