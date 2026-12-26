<picture>
  <source media="(prefers-color-scheme: dark)" srcset=".github/branding/banner-dark.png">
  <img alt="Vereinshafen" src=".github/branding/banner-light.png" width="480">
</picture>

[![CI](https://github.com/vereinshafen/module-example/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/vereinshafen/module-example/actions/workflows/ci.yml)
[![Lizenz](https://img.shields.io/github/license/vereinshafen/module-example)](LICENSE)
[![Release](https://img.shields.io/github/v/release/vereinshafen/module-example)](https://github.com/vereinshafen/module-example/releases)

# Beispielmodul für Vereinshafen

Dieses Modul zeigt, wie ein Modul für [Vereinshafen](https://github.com/vereinshafen/vereinshafen) aufgebaut ist: eine Seite mit Notizen, eine Karte auf der Startseite, ein Menüeintrag, ein Befehl, eine E-Mail-Vorlage, eine Erweiterung des Mitgliederformulars, eine Einstellungskarte mit Hinweis, Einschübe in Seiten der Anwendung und eine Datei an einer Notiz, eine Kontoart und ein Importformat für das Finanzmodul, ein Bild von einem anderen Server, ein Skript für das Notizformular und eigene Tabellen mit Migrationen. Kopiere es als Ausgangspunkt für ein eigenes Modul.

![Die Seite des Beispielmoduls in Vereinshafen](.github/branding/example.png)

## Was das Modul in der Anwendung zeigt

- **Einstellungskarte:** Wer das Recht „Beispielmodul einstellen“ hat, findet auf der Einstellungsseite des Systems die Karte „Beispielmodul“. Dort speichert man einen Hinweis von höchstens 255 Zeichen; ein leeres Feld entfernt ihn. Ein längerer Text wird mit einer Meldung abgelehnt und nicht gespeichert. Ohne das Recht sieht man die Karte nicht und kann nichts speichern.
- **Hinweis:** Der gespeicherte Hinweis steht als einfacher Text über den Seiten der Anwendung und auf der Anmeldeseite. Ohne Hinweis erscheint nichts.
- **Link auf der Anmeldeseite:** Unter dem Formular steht ein Link „Über das Beispielmodul“ auf die öffentliche Seite des Moduls.
- **Bemerkung beim Mitglied:** Ist das Modul „members“ eingeschaltet und hat ein Mitglied eine Bemerkung, zeigt dessen Seite sie in einem eigenen Abschnitt „Bemerkung“. Ohne Bemerkung gibt es keinen Abschnitt.
- **Datei an einer Notiz:** Wer das Recht „Beispielnotizen benutzen“ hat, kann einer neuen Notiz eine Datei bis 1 MB anhängen. Die Liste zeigt den Dateinamen als Link; er lädt die Datei unverändert herunter. Ohne das Recht wird der Download verweigert. Eine größere Datei wird mit einer Meldung abgelehnt, weder Notiz noch Datei werden gespeichert.
- **Zeichenzähler:** Das Formular für eine neue Notiz zeigt, wie viele der 255 Zeichen noch frei sind. Das Skript ist `assets/controllers/example/counter_controller.js`; die Anwendung liefert es, solange das Modul eingeschaltet ist.
- **Bild von der Projektseite:** Die öffentliche Seite des Moduls zeigt das Logo von `https://vereinshafen.github.io/logo.svg`. Die Quelle steht unter `extra.vereinshafen.sources.image` in der `composer.json`; die Anwendung erlaubt Bilder von dort, solange das Modul eingeschaltet ist.
- **Kontoart „Beispielkonto“:** Ist das Finanzmodul eingeschaltet, bietet das Formular für ein Konto die Art „Beispielkonto“ an, mit dem Feld „Kennung des Beispielkontos“. Das Beispielkonto nimmt jede Kennung an, wird mit dieser Art in der Kontenliste gezeigt und kann Dateien importieren.
- **Importformat für das Finanzmodul:** Beim Import von Kontoauszügen eines Bankkontos oder eines Beispielkontos erkennt das Finanzmodul Dateien im „Zeilenformat des Beispielmoduls“ und zeigt ihre Buchungen in der Vorschau. Die erste Zeile lautet `VEREINSHAFEN-EXAMPLE-LINES`, jede weitere `Kennung;JJJJ-MM-TT;Cent;Gegenpartei;Verwendungszweck`. Eine unlesbare Zeile wird mit ihrer Nummer und einer deutschen Meldung gemeldet, die übrigen Zeilen werden gelesen. Eine Buchung mit bekannter Kennung gilt als bereits importiert. Für eine Kasse wird die Datei abgelehnt. Ist das Finanzmodul aus, arbeitet das Modul weiter; `config/finance.yaml` wird dann nicht geladen.

Beispiel einer Datei:

```
VEREINSHAFEN-EXAMPLE-LINES
b-1;2026-03-01;-2500;Gärtnerei Müller;Blumen
b-2;2026-03-02;12000;Anna Beispiel;Spende
```

Im Code liegen die Karte in `src/NoticeSettings.php` (ein `SettingsContributorInterface`), Hinweis und Link in `src/ExampleSlots.php` (Slots `core.notice` und `core.login`) und der Abschnitt in `src/Member/RemarkSlot.php` (Slot `members.member.detail`). Die Kontoart liegt in `src/Finance/ExampleAccountKind.php` (ein `AccountKindInterface`), das Importformat in `src/Finance/LinesFormat.php`, die Notiz mit Datei in `src/Note.php`, `src/NoteType.php` und `src/NoteController.php`.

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
