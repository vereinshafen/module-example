# Beispielmodul für Vereinshafen

Das Modul führt eine Liste von Notizen. Es ist die Vorlage für eigene Module von
[Vereinshafen](https://github.com/vereinshafen/vereinshafen) und zeigt jeden
Erweiterungspunkt einmal.

**Stand:** in Entwicklung, noch keine Version zum Benutzen.

| Was | Wo |
|-----|----|
| Kennung, Version, Bundle-Klasse | `composer.json`, `src/ExampleModule.php` |
| Eigene Tabelle | `src/Entity/Note.php`, `migrations/` |
| Seite mit Formular, Mail | `src/Controller/NoteController.php`, `templates/note/index.html.twig` |
| Formular mit eigener Fehlermeldung | `src/Form/NoteType.php`, `translations/validators.de.yaml` |
| Menüeintrag | `src/ExampleMenu.php` |
| Block auf dem Dashboard | `src/ExampleDashboardSlot.php`, `templates/dashboard.html.twig` |
| Karte in den Einstellungen | `src/ExampleCard.php`, `src/Form/SettingsType.php` |
| Geplante Aufgabe | `src/Task/NoteCleanupTask.php` |
| Befehl `example:notes` | `src/Command/ListNotesCommand.php` |
| Ereignis | `src/EventListener/HeaderListener.php` |
| Texte | `translations/example.de.yaml` |

Die Schnittstellen beschreibt das Handbuch
[Module entwickeln](https://github.com/vereinshafen/vereinshafen/blob/wcc/milestone-1/docs/entwickler/module.md).

## Ein eigenes Modul daraus machen

Ersetze überall die Kennung `example`, den Namensraum `Vereinshafen\Example` und den
Klassennamen `ExampleModule` (im Template `@ExampleModule`) durch deine eigenen.
Tabellen, Routen, Befehle und Einstellungen beginnen mit deiner Kennung.

## Prüfen

Du brauchst nur Git und Docker mit Compose. `scripts/ci` führt aus, was auch GitHub
prüft. Es holt den Kern nach `~/.cache/vereinshafen-core` und ruft dort
`scripts/check-module` auf: Der Kern prüft das Modul mit seinem eigenen Linter und
führt die Tests des Moduls aus. Das Modul braucht dafür keine eigene Konfiguration.
Welcher Stand des Kerns benutzt wird, steht oben in `scripts/ci`.

## Installieren

Packe das Modul als ZIP und lade es auf der Seite „Module“ hoch:

```bash
git archive --prefix=example/ --output=example.zip HEAD
```

## Lizenz

[AGPL-3.0](LICENSE)
