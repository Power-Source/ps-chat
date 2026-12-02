# PS Chat – Handbuch

PS Chat ergänzt ClassicPress oder WordPress um selbstgehostete Chats für
Community, Inhalte, Gruppen und Support. Die Bedienung erfolgt im Backend über
**PS-Chat**.

![Beitragschat-Einstellungen](images/admin-post-chat.png)

## Voraussetzungen und Installation

- ClassicPress 2.7 oder neuer oder WordPress 5.0 oder neuer
- PHP 8.0 oder neuer

Installiere PS Chat über **Plugins → Installieren** oder kopiere den Ordner
`ps-chat` nach `wp-content/plugins/`. Aktiviere das Plugin anschließend unter
**Plugins**. Danach erscheint der Menüpunkt **PS-Chat**.

## Chat-Varianten

PS Chat kann mehrere Chat-Instanzen gleichzeitig bereitstellen:

- **Beitragschat:** Ein thematischer Chat direkt in Beiträgen oder Seiten.
- **Frontendchat:** Ein schwebender Corner-Chat auf der Website.
- **Widgetchat:** Ein Chat in einem Widget-Bereich.
- **Dashboardchat:** Ein Chat innerhalb des Adminbereichs.
- **Private Chats:** Direkte Gespräche zwischen angemeldeten Benutzern.
- **Gruppenchat:** Ein Raum für PS-Community- oder BuddyPress-Gruppen.
- **Privater Supportchat:** Ein separater Gast-Supportchat über PS Support.

## Beitragschat einrichten

1. Öffne **PS-Chat → Beitragschat**.
2. Lege fest, auf welchen Beitragstypen der Chat verfügbar sein soll.
3. Bestimme, wer Nachrichten lesen und schreiben darf.
4. Konfiguriere Moderator-Rollen, Zeichenlimits und gegebenenfalls die
   Darstellung.
5. Speichere die Einstellungen.

Füge den Chat anschließend in den gewünschten Inhalt ein:

```text
[chat]
```

Der Chat wird im Kontext des jeweiligen Beitrags oder der jeweiligen Seite
erstellt. Verwende ihn daher nur auf Inhalten, die einen eigenen Chat-Raum
haben sollen.

## Frontend-, Widget- und Dashboardchat

### Frontendchat

Unter **PS-Chat → Frontendchat** aktivierst und positionierst Du den
schwebenden Corner-Chat.

![Frontendchat-Einstellungen](images/admin-frontend-chat.png)

Prüfe insbesondere:

- Position und Größe des Chatfensters
- Sichtbarkeit für angemeldete Benutzer und Gäste
- erlaubte Rollen und Moderator-Rollen
- Ton, Anzeigeoptionen und Eingabemodus

PS Chat gruppiert Corner-, Netzwerk- und private Chats standardmäßig in einem
gemeinsamen Fenster mit Tabs, wenn der konfigurierte Breakpoint erreicht ist
oder die Fenster nebeneinander nicht genügend Platz haben. Unter
**Frontendchat → Box Position** kann die Gruppierung abgeschaltet oder der
Breakpoint angepasst werden. Zulässig sind 320 bis 1024 Pixel; der Standard
liegt bei 768 Pixeln. Ist die Gruppierung deaktiviert, werden die Chats nicht
automatisch in Tabs zusammengefasst.

### Widgetchat

Konfiguriere **PS-Chat → Widgetchat** und füge das passende Widget danach
unter **Design → Widgets** in eine verfügbare Widget-Zone ein.

### Dashboardchat

Der **Dashboardchat** ist für Gespräche im Adminbereich gedacht. Aktiviere ihn
nur für Rollen, die ihn tatsächlich benötigen, und kontrolliere die
Moderator-Berechtigungen.

## Teilnehmerliste und private Chats

In den Darstellungseinstellungen des jeweiligen Chats kannst Du die
Teilnehmerliste links, rechts, oberhalb oder unterhalb der Nachrichten
platzieren oder ausschalten. Außerdem stehen Avatar, Name oder beide zusammen
zur Auswahl. Die Avatarform lässt sich auf rund oder eckig einstellen.

![Beispiel für die Einstellungen der Teilnehmerliste](images/admin-teilnehmerliste.png)

### Sichtbarkeit nach Rollen

Unter **Benutzerliste → Benutzerliste anzeigen für** ist zunächst
**Alle Chat-Teilnehmer** ausgewählt. Mit **Ausgewählte Rollen und Gäste**
beschränkst Du die Anzeige auf die angekreuzten Gruppen. Ohne Auswahl sieht
niemand die Liste; die Position **Benutzerliste nicht anzeigen** schaltet sie
unabhängig davon für alle aus.

![Rollenauswahl für die Teilnehmerliste](images/admin-sichtbarkeit-teilnehmerliste.png)

Die Einstellung steuert nur die Darstellung der Liste. Teilnehmerdaten
werden weiterhin für andere Chatfunktionen übertragen; Namen können
beispielsweise in Nachrichten und privaten Chattiteln erscheinen. Sie ist
deshalb keine Datenschutz- oder Zugriffssperre.

### Private Chats und Einladungen

Private Chats beginnen zwischen zwei angemeldeten Benutzern. In einem
nicht privaten Chat können Moderatoren über die Aktion an einer Nachricht
einen privaten Chat mit deren Verfasser starten. Die Aktion erscheint nicht
für die eigene Nachricht und nicht in einem bereits privaten Chat.

Unter **Frontendchat → Untere Ecke → Privater Chat** kannst Du Einladungen
weiterer Personen in bestehende private Chats aktivieren. Wähle dort, ob PS-Community-Freunde,
die Benutzersuche oder beides angeboten werden und wie Suchergebnisse
beschriftet sind. Angemeldete Teilnehmer finden die Einladungsfunktion
anschließend als Person-plus-Symbol in der Kopfzeile des privaten Chats.
Die Freundesliste setzt PS Community mit verfügbarer Freundschaftsfunktion
voraus.

### Freundschaft über die Moderationsleiste

Wenn PS Community mit Freundschaften aktiv ist, sehen Moderatoren an
Nachrichten anderer angemeldeter Mitglieder ein Freundschaftssymbol:

![Symbol zum Senden einer Freundschaftsanfrage](images/moderationsleiste-freundschaft.png)

Ein Klick sendet eine Anfrage über PS Community. Bei bestehender Freundschaft
erscheint ein Häkchen, bei einer ausstehenden Anfrage drei Punkte. Der
Tooltip verwendet die in PS Community eingestellten Bezeichnungen. Eigene
Nachrichten und beidseitig blockierte Beziehungen erhalten keine Aktion.
Eingehende Anfragen beantwortest Du in PS Community.

## Globale Einstellungen und Moderation

Unter **PS-Chat → Einstellungen** verwaltest Du die globalen Einstellungen.

![Globale Chat-Einstellungen](images/admin-global-settings.png)

Hier kannst Du unter anderem gesperrte Wörter, IP-Adressen, Benutzer sowie
ausgeschlossene Backend- und Frontend-URLs festlegen. Jede Angabe wird
zeilenweise eingetragen.

Lege Moderator-Rollen sparsam fest. Moderatoren können Nachrichten und
Sitzungen verwalten; diese Berechtigung sollte nur vertrauenswürdigen Personen
erteilt werden.

## Dateien, Medien und Emojis

PS Chat kann Link-Vorschauen, Bilder, YouTube-Inhalte, Emojis und optionale
Dateiuploads anzeigen. Aktiviere Uploads nur, wenn Speicherplatz,
Dateitypen und Berechtigungen dafür bewusst geplant sind. Für öffentliche oder
große Communities ist es sinnvoll, erlaubte Dateitypen und die maximale
Dateigröße restriktiv zu halten.

Der Emoji-Picker bietet Kategorien und Suche. In der kompakten
Markup-Werkzeugleiste können Nutzer außerdem Fett-, Kursiv-, Code- und
Link-Markierungen verwenden.

## Sitzungsprotokolle

Unter **PS-Chat → Session Logs** werden Chat-Sitzungen zur Verwaltung und
Moderation aufgelistet.

![Sitzungsprotokolle](images/admin-session-logs.png)

Nutze Protokolle nur für die vorgesehenen administrativen Zwecke. Lege
Aufbewahrungs- und Löschkonzepte passend zu Deiner Datenschutzerklärung fest.

## Privater Supportchat mit PS Support

Der Supportchat ist von öffentlichen Räumen und privaten Mitglieder-Chats
getrennt. Besucher benötigen kein Benutzerkonto. Der Shortcode lautet:

```text
[ps_chat_support]
```

Für den Supportchat wird zusätzlich **PS Support** benötigt:

1. Aktiviere PS Support und konfiguriere dort Kategorien mit zuständigen
   Mitarbeitern oder Teams.
2. Öffne **Support → Einstellungen → Supportchat** und aktiviere den Chat.
3. Lege mindestens einen Ersatz-Ansprechpartner für Anfragen ohne zuständigen
   Bearbeiter fest.
4. Binde den Chat über das schwebende Support-Icon, den Shortcode oder das
   Widget **PS Chat: Privater Support** ein.

Erst die erste Nachricht erstellt eine Support-Sitzung. Berechtigte
Mitarbeiter übernehmen den Chat aktiv; nur der zugewiesene Mitarbeiter kann
antworten oder ihn schließen. Die Einstellungen für Pflichtangaben,
Browser-Zugangsfrist und automatische Datenlöschung gehören vor dem
Livegang in die Datenschutz- und Support-Prozesse.

## Single-Site und Multisite

### Single-Site

In einer normalen Installation werden alle Chat-Varianten über **PS-Chat**
konfiguriert. Einstellungen, Moderation und Protokolle gelten für diese
Website.

### Multisite

Bei Netzwerkaktivierung stehen in der Netzwerkverwaltung eigene Bereiche für
Netzwerk-Frontendchat, Netzwerk-Dashboardchat, globale Einstellungen und
Sitzungsprotokolle bereit. Netzwerkweite Einstellungen werden als
Netzwerkoptionen gespeichert; lokale Seiten behalten ihre eigenen
Site-Einstellungen.

Für den privaten Supportchat aktivierst Du ihn zunächst in
**Netzwerkverwaltung → Support → Einstellungen → Supportchat**. Unterwebsites
benötigen zusätzlich eine Netzwerkfreigabe, ein aktives PS Chat und die lokale
Auswahl zwischen eigenem und Netzwerk-Support. Netzwerk-Support übernimmt
Pflichtangaben, Besucher-Hinweis, Aufbewahrung und Ansprechpartner zentral;
Chatname und Platzierung bleiben lokal einstellbar.

## Checkliste vor dem Livegang

- Zugriffs- und Moderator-Rollen sind auf das notwendige Minimum beschränkt.
- Gastzugang, Uploads und Medienfunktionen sind bewusst aktiviert oder
  deaktiviert.
- Mobile Darstellung und die Tab-Gruppierung wurden auf einem echten
  Smartphone geprüft.
- Die vorgesehenen Einbettungen, Widgets und Chatseiten wurden getestet.
- Für Supportchats sind Ansprechpartner, Benachrichtigungen, Fristen und
  Datenschutzinformationen festgelegt.
- Aufbewahrung, Moderation und Löschung von Chat-Daten entsprechen dem
  eigenen Datenschutzkonzept.
