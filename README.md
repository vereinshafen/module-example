# Beispielmodul für Vereinshafen

Das Modul führt eine Liste von Notizen. Es ist die Vorlage für eigene Module von
[Vereinshafen](https://github.com/vereinshafen/vereinshafen) und zeigt jeden
Erweiterungspunkt einmal.

**Stand:** in Entwicklung, noch keine Version zum Benutzen.

| Was | Wo |
|-----|----|
| Kennung, Version, Bundle-Klasse | `composer.json`, `src/ExampleModule.php` |
| Eigene Tabelle, Text beliebiger Länge (Spaltentyp `TEXT`) | `src/Entity/Note.php`, `migrations/` |
| Recht „Notizen verwalten“ (`example.notes`) | `src/ExampleRights.php` |
| Seite mit Formular, Mail, geschützt durch das Recht | `src/Controller/NoteController.php`, `templates/note/index.html.twig` |
| Formular mit mehrzeiligem Textfeld und eigener Fehlermeldung | `src/Form/NoteType.php`, `translations/validators.de.yaml` |
| Menüeintrag, nur mit dem Recht | `src/ExampleMenu.php` |
| Block auf dem Dashboard (die drei neuesten Notizen), nur mit dem Recht | `src/ExampleDashboardSlot.php`, `templates/dashboard.html.twig` |
| Karte in den Einstellungen | `src/ExampleCard.php`, `src/Form/SettingsType.php` |
| Geplante Aufgabe | `src/Task/NoteCleanupTask.php` |
| Befehl `example:notes` | `src/Command/ListNotesCommand.php` |
| Ereignis | `src/EventListener/HeaderListener.php` |
| Texte | `translations/example.de.yaml` |

Die Schnittstellen beschreibt das Handbuch
[Module entwickeln](https://github.com/vereinshafen/vereinshafen/blob/main/docs/entwickler/module.md).

## Der Text einer Notiz

Eine Notiz kann mehrere Zeilen und beliebig viel Text haben. Das Formular hat ein
mehrzeiliges Feld (`TextareaType`), die Spalte `text` ist vom Typ `TEXT`, die
Migration `Version20270102120000_NoteTextToText` stellt eine ältere Spalte darauf um.
Die Liste auf der Seite „Notizen“ zeigt die Zeilenumbrüche mit dem Twig-Filter `nl2br`
(er maskiert den Text zuvor, die Ausgabe bleibt sicher). Der Dashboard-Block zeigt
die drei neuesten Notizen in einer Zeile gekürzt, mit einem Link auf die Seite.

## Eine Tabelle ändern

`Version20270102120000_NoteTextToText` ist das Beispiel, wie ein Modul seine Tabelle
ändert und die gespeicherten Einträge behält: Die Änderung kommt in eine neue
Migration, die erste Migration bleibt, wie sie ist, und Entity und Migration ändern
sich im selben Commit. Die Migration nutzt die Schema-API von Doctrine
(`Table::modifyColumn`), wie es die Regeln des Kerns verlangen, obwohl Doctrine DBAL
sie als veraltet markiert.

## Das Recht „Notizen verwalten“

Das Modul bringt das Recht `example.notes`. Wer es nicht hat, sieht weder die Seite
„Notizen“ noch ihren Menüeintrag noch den Block auf dem Dashboard und bekommt beim
Aufruf der Seite eine Absage. Der Administrator hat es.

Das Recht nennt `ExampleRights`, dazu die Überschrift, unter der es in einer Rolle steht: den
Namen des Moduls, „Notizen“. Dieselbe Kennung steht an der Controller-Methode
(`#[IsGranted('example.notes')]`), im Menüeintrag (dritter Parameter von `MenuItem`)
und im Dashboard-Block (`isGranted('example.notes')`).

## Ein eigenes Modul daraus machen

Ersetze überall die Kennung `example`, den Namensraum `Vereinshafen\Example` und den
Klassennamen `ExampleModule` (im Template `@ExampleModule`) durch deine eigenen.
Tabellen, Routen, Befehle und Einstellungen beginnen mit deiner Kennung.

## Prüfen

Du brauchst nur Git und Docker mit Compose. `scripts/ci` führt aus, was auch GitHub
prüft. Es holt den Kern nach `~/.cache/vereinshafen-core` und ruft dort
`scripts/check-module` auf: Der Kern prüft das Modul mit seinem eigenen Linter und
führt die Tests des Moduls aus. Das Modul braucht dafür keine eigene Konfiguration.
Welcher Stand des Kerns benutzt wird, steht oben in `scripts/ci`; zurzeit ist es der
Branch `wcc/milestone-2`, weil das Recht den Kern dieses Meilensteins braucht.
Die Tests melden sich mit dem Hilfsmittel `LoggedIn` des Kerns an (Trait
`Vereinshafen\Tests\LoggedIn`): `administratorClient()` liefert einen Client mit dem
Recht, `userClient()` einen ohne.

## Installieren

Packe das Modul als ZIP und lade es auf der Seite „Module“ hoch:

```bash
git archive --prefix=example/ --output=example.zip HEAD
```

## Lizenz

[AGPL-3.0](LICENSE)
