# Beispielmodul für Vereinshafen

Das Modul führt eine Liste von Notizen. Es ist die Vorlage für eigene Module von
[Vereinshafen](https://github.com/vereinshafen/vereinshafen) und zeigt jeden
Erweiterungspunkt einmal.

**Stand:** in Entwicklung, noch keine Version zum Benutzen.

| Was | Wo |
|-----|----|
| Kennung, Version, Bundle-Klasse | `composer.json`, `src/ExampleModule.php` |
| Eigene Tabelle mit Bereich je Notiz, Text beliebiger Länge (Spaltentyp `TEXT`) | `src/Entity/Note.php`, `migrations/` |
| Recht „Notizen verwalten“ (`example.notes`), je Bereich vergeben | `src/ExampleRights.php` |
| Seite mit Formular, Liste, Löschen mit Rückfrage, Mail, geschützt durch das Recht | `src/Controller/NoteController.php`, `templates/note/index.html.twig` |
| Formular mit Auswahl des Bereichs, mehrzeiligem Textfeld und eigener Fehlermeldung | `src/Form/NoteType.php`, `translations/validators.de.yaml` |
| Menüeintrag, nur mit dem Recht | `src/ExampleMenu.php` |
| Block auf dem Dashboard (die drei neuesten Notizen der eigenen Bereiche), nur mit dem Recht | `src/ExampleDashboardSlot.php`, `templates/dashboard.html.twig` |
| Karte in den Einstellungen | `src/ExampleCard.php`, `src/Form/SettingsType.php` |
| Geplante Aufgabe | `src/Task/NoteCleanupTask.php` |
| Befehl `example:notes` | `src/Command/ListNotesCommand.php` |
| Ereignis | `src/EventListener/HeaderListener.php` |
| Texte | `translations/example.de.yaml` |
| Erfundene Daten für die Demo des Kerns (nicht im ZIP) | `scripts/demo-data.php` |

Die Schnittstellen beschreibt das Handbuch
[Module entwickeln](https://github.com/vereinshafen/vereinshafen/blob/main/docs/entwickler/module.md).

## Der Text einer Notiz

Eine Notiz kann mehrere Zeilen und beliebig viel Text haben. Das Formular hat ein
mehrzeiliges Feld (`TextareaType`), die Spalte `text` ist vom Typ `TEXT`, die
Migration `Version20270102120000_NoteTextToText` stellt eine ältere Spalte darauf um.
Die Liste auf der Seite „Notizen“ zeigt die Zeilenumbrüche mit dem Twig-Filter `nl2br`
(er maskiert den Text zuvor, die Ausgabe bleibt sicher). Der Dashboard-Block zeigt
die drei neuesten Notizen in einer Zeile gekürzt, mit einem Link auf die Seite.

## Die erste Migration

`Version20270102110000_CreateNote` legt die Tabelle `example_note` an, mit einem
fremden Schlüssel auf `area` (ohne `onDelete`, Bereiche werden nur archiviert). Ihr
Zeitstempel muss nach dem der Kerntabelle liegen, `Version20270102100050_CreateArea`,
sonst gibt es `area` noch nicht, wenn der Schlüssel entsteht.

## Eine Tabelle ändern

`Version20270102120000_NoteTextToText` ist das Beispiel, wie ein Modul seine Tabelle
ändert und die gespeicherten Einträge behält: Die Änderung kommt in eine neue
Migration, die erste Migration bleibt, wie sie ist, und Entity und Migration ändern
sich im selben Commit. Die Migration nutzt die Schema-API von Doctrine
(`Table::modifyColumn`), wie es die Regeln des Kerns verlangen, obwohl Doctrine DBAL
sie als veraltet markiert.

## Das Recht „Notizen verwalten“ und die Bereiche

Das Modul bringt das Recht `example.notes`. Es ist ein Recht je Bereich
(`perArea: true`): Wer es in einem Bereich hat, darf dort Notizen sehen, anlegen und
löschen. Wer es nicht hat, sieht weder die Seite „Notizen“ noch ihren Menüeintrag noch
den Block auf dem Dashboard und bekommt beim Aufruf der Seite eine Absage. Der
Administrator hat es überall.

- **Anlegen:** Jede Notiz gehört zu genau einem Bereich. Das Formular bietet nur
  Bereiche an, die nicht archiviert sind und in denen der Benutzer das Recht hat
  (`UserAreas::active()`). Gibt es keinen, steht ein Hinweis statt des Formulars.
- **Anzeigen:** Die Liste und der Dashboard-Block fragen nur Notizen der Bereiche ab, in
  denen der Benutzer das Recht hat, archivierte eingeschlossen (`UserAreas::all()`). Die
  Liste nennt den Bereich jeder Notiz. Der Befehl `example:notes`, die nächtliche Aufgabe
  und die Mail bei einer neuen Notiz betreffen alle Bereiche.
- **Löschen:** Jede Notiz hat „Löschen“. Der Knopf öffnet einen Dialog mit Rückfrage; erst
  „Löschen“ im Dialog schickt ein POST mit CSRF-Token an `example_notes_delete`. Die
  Methode prüft `#[IsGranted('example.notes', subject: 'note')]`: Die Notiz
  implementiert `BelongsToAreaInterface`, der Kern entscheidet nach ihrem Bereich. Eine
  Notiz eines Bereichs ohne das Recht beantwortet die Adresse mit 403.

Das Recht nennt `ExampleRights`, dazu die Überschrift, unter der es in einer Rolle steht: den
Namen des Moduls, „Notizen“. Dieselbe Kennung steht an den Controller-Methoden, im
Menüeintrag (dritter Parameter von `MenuItem`) und im Dashboard-Block
(`isGranted('example.notes')`).

## Ein eigenes Modul daraus machen

Ersetze überall die Kennung `example`, den Namensraum `Vereinshafen\Example` und den
Klassennamen `ExampleModule` (im Template `@ExampleModule`) durch deine eigenen.
Tabellen, Routen, Befehle und Einstellungen beginnen mit deiner Kennung.

## Demo ansehen

Der Kern startet eine Demo mit diesem Modul (Anwendung auf Port 8080, Mailpit auf 8025).
Im Ordner des Kerns:

```bash
scripts/demo ../module-example
```

Danach läuft `scripts/demo-data.php` und legt erfundene Notizen in den Bereichen „Jugend“
und „Sommerfest“ und im archivierten Bereich an; die Rolle „Jugendleitung“ bekommt das
Recht. `jugend@example.org` sieht nur die Notizen von „Jugend“, `vorstand@example.org`
alle. Das Skript ist nicht im ZIP.

## Prüfen

Du brauchst nur Git und Docker mit Compose. `scripts/ci` führt aus, was auch GitHub
prüft. Es holt den Kern nach `~/.cache/vereinshafen-core` und ruft dort
`scripts/check-module` auf: Der Kern prüft das Modul mit seinem eigenen Linter und
führt die Tests des Moduls aus. Das Modul braucht dafür keine eigene Konfiguration.
Welcher Stand des Kerns benutzt wird, steht oben in `scripts/ci`; zurzeit ist es der
Branch `wcc/milestone-2`, weil das Recht den Kern dieses Meilensteins braucht.
Die Tests melden sich mit dem Hilfsmittel `LoggedIn` des Kerns an (Trait
`Vereinshafen\Tests\LoggedIn`): `administratorClient()` liefert einen Client mit dem
Recht, `userClient()` einen ohne. Weitere Hilfen des Traits legen Daten an:
`createArea()`, `createRole()` und `grantRole()` (Rolle an einen Benutzer, in einem
Bereich oder überall). Die Anmeldung leert die Tabelle `area`; weil `example_note`
darauf verweist, leert das Modul seine Tabelle selbst in `tearDown()` der Tests.

## Installieren

Packe das Modul als ZIP und lade es auf der Seite „Module“ hoch:

```bash
git archive --prefix=example/ --output=example.zip HEAD
```

## Lizenz

[AGPL-3.0](LICENSE)
