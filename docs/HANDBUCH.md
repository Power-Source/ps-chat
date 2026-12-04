# PS Chat – Handbuch

PS Chat ergänzt ClassicPress oder WordPress um selbstgehostete Chats für
Community, Inhalte, Gruppen und Support. Die Bedienung erfolgt im Backend über
**PS-Chat**.

![Beitragschat-Einstellungen](images/admin-post-chat.png)

## Voraussetzungen und Installation

- ClassicPress 2.7 oder neuer oder WordPress 5.0 oder neuer
- PHP 8.2 oder neuer

Ab Version 1.1.8 benötigt das gesamte Plugin PHP 8.2 oder neuer. Prüfe vor
einem Update die PHP-Version Deiner Website und aktualisiere sie gegebenenfalls.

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

## Browser-Benachrichtigungen

PS Chat kann das optionale **PSOURCE Push Management** des PSOURCE Managers
verwenden. Aktiviere dort unter **Tools → Web-Push** das Tool und richte
anschließend unter **PS-Chat → Einstellungen** die gewünschten
Chat-Kanäle ein. Standardmäßig sind sie deaktiviert. Bei Netzwerkaktivierung
entscheidet die Netzwerkverwaltung über den Hauptschalter und darüber, ob
Unterseiten die Kanalvorgaben ändern dürfen.

Die Netzwerkverwaltung kann im Manager unter **Tools → Web-Push →
Netzwerkweite Kanäle abonnieren** wählen, ob gemeinsame Netzwerk-Kanäle auf
jeder Website oder nur auf der Netzwerk-Hauptseite angeboten werden. Dazu
zählen bei PS Chat private Chats und Einladungen sowie Netzwerk-Chats. Der
Netzwerk-Dashboardchat ist unabhängig davon nur auf der Hauptseite verfügbar.
Website-, Beitrags-, Seiten-, Widget- und Gruppenchats bleiben an ihre
jeweilige Website gebunden. Bei zentraler Auswahl müssen Mitglieder ihre
Netzwerk-Kanäle auf der Hauptseite neu abonnieren; vorhandene Unterseiten-Abos
werden nicht übertragen und erhalten in diesem Modus keine Benachrichtigungen.
Ist PS Chat nur auf einer einzelnen Website statt netzwerkweit aktiviert,
bleiben auch dessen private Kanäle auf dieser Website verfügbar.

Unterstützt werden Website- und Netzwerk-Chat, Beitrags- und Seitenchats,
Widget- und Dashboardchats, private Einladungen und angenommene private Chats
sowie Gruppenchats. In den
Gruppenchat-Einstellungen unter **Erweitert** kann Push für die einzelne
Gruppe deaktiviert werden; die übergeordneten Einstellungen müssen Push
ebenfalls erlauben. Für jedes Chat-Widget gibt es eine entsprechende Auswahl
unter **Design → Widgets**. Bei einem Beitrags- oder Seitenchat kann Push für
die jeweilige Instanz mit `[chat push_instance="disabled"]` abgeschaltet
werden. Ohne diesen Zusatz gelten die zentralen Einstellungen.

Beitrags- und Seitenchats müssen als `[chat]` direkt im veröffentlichten,
nicht passwortgeschützten Inhalt stehen, damit ihre aktuelle Konfiguration
geprüft werden kann. Dynamisch durch andere Erweiterungen eingefügte Chats und
mehrdeutige doppelte Chat-IDs innerhalb desselben Inhalts werden nicht
berücksichtigt. Bei zusätzlichen, nicht bekannten Inhalts- oder Blockfiltern
ist Push für diese Chats vorsorglich nicht verfügbar, da deren Sichtbarkeit im
Hintergrund nicht zuverlässig bestimmt werden kann. Widgetchats müssen einem
aktiven Widgetbereich zugeordnet sein;
bei zusätzlichen Filtern für die Widget-Sichtbarkeit wird vorsichtshalber kein
Push gesendet. Für Dashboardchats gilt das auch bei zusätzlichen Filtern für
Chat-Standardoptionen, deren Benutzerkontext im Hintergrund nicht zuverlässig
rekonstruiert werden kann. Der Netzwerk-Dashboardchat ist auf der Hauptseite
des Netzwerks abonnierbar. Der separate Supportchat erzeugt keine
Push-Benachrichtigungen.

Füge auf einer für angemeldete Mitglieder erreichbaren Seite folgenden
Shortcode ein:

```text
[psource_push_management_settings]
```

Mitglieder wählen dort die verfügbaren Kanäle aus und speichern ihre Auswahl.
Erst dann fragt der Browser nach der Freigabe, sofern sie noch nicht erteilt
wurde. Ein Administrator kann sie nicht für Mitglieder erteilen. Die
Browserfreigabe gilt pro Browser und Origin; unterschiedliche Domains
benötigen eigene Freigaben. Die Kanal-Auswahl gilt für die jeweilige Website
und den jeweiligen Browser. Private Chats erscheinen erst nach Annahme der
Einladung; nach Annahme muss ihr Kanal separat abonniert werden. Dort können
Kanäle auch wieder abgewählt werden. Der Shortcode kann auch in einem
Shortcode-fähigen Widget eingebunden werden.

In den globalen Chat-Einstellungen kann eine veröffentlichte,
nicht passwortgeschützte Zielseite über ihre ID ausgewählt werden; `0` führt
zur Startseite. Auf dieser Seite muss der betreffende Chat auch erreichbar
sein; dies gilt insbesondere für Widgets und private Chats. Ein Klick auf eine
private Nachricht oder Einladung öffnet den zugehörigen Chat, sofern die
Anmeldung und die Berechtigung noch bestehen. Beitragschats verlinken zum
jeweiligen Beitrag, Gruppenchats zur Gruppe und Dashboardchats zum Dashboard.

HTTPS, OpenSSL, ein geeigneter Browser und funktionierender WordPress- oder
ClassicPress-Cron sind erforderlich. Browser-Push-Dienste werden technisch
für die Zustellung benötigt. Vorschauen sind im Manager standardmäßig
deaktiviert; bei Aktivierung können Inhalte auf Sperrbildschirmen sichtbar
sein. Für den Abruf von Inhalt und Ziel muss das Mitglied angemeldet und
weiterhin berechtigt sein. Ein geschlossener Tab ist möglich; bei vollständig
beendetem Browser ist die Zustellung nicht garantiert.

Zum Schutz der Privatsphäre sendet PS Chat keinen Push, wenn die
Empfängerberechtigung im Hintergrund nicht zuverlässig geprüft werden kann.
Das gilt insbesondere bei aktiven IP-Lesesperren auf der Website und bei
unbekannten Filtern für den Chat-Zugriff. Nachrichten von eigenen
Systemchats werden nicht über diese Anbindung verschickt.
Weitere Informationen zur Einrichtung und zur Entwickler-API stehen im
Manager-Handbuch `docs/WEB-PUSH.md`.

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
Die Tableiste übernimmt Höhe, Schriftgröße und Farben vom jeweils aktiven
Chat. Die Höhe des eigentlichen Titelbereichs lässt sich in den
Container-Einstellungen des Chats festlegen.
Unter **Nachrichteneingabe → Mobile Werkzeugleiste: Höhe** lässt sich die
Größe der mobilen Werkzeugschaltflächen zwischen 25 und 64 Pixeln einstellen
(Standard: 30 Pixel). Symbole skalieren mit; bei Platzmangel lässt sich die
Leiste seitlich scrollen. Die Einstellung gilt für die jeweilige Chatart
beziehungsweise bei Gruppen für den jeweiligen Gruppenchat. Für private
Chats gibt es unter **Frontendchat → Nachrichteneingabe** eine eigene
gemeinsame Vorgabe. Bleibt diese leer, gilt die Höhe des Frontendchats.
Unter **Nachrichteneingabe → Sendenschaltfläche Position** platziert
**Inline** das Senden-Icon innerhalb des Eingabefelds. Die Schaltfläche
muss dafür unter **Sendenschaltfläche anzeigen** aktiviert sein; ihre
Beschriftung dient beim Icon als zugänglicher Name.
Der Hintergrund um die Nachrichteneingabe verwendet die Hintergrundfarbe der
Chatbox; die mobilen Werkzeugschaltflächen verwenden die Text- und
Hintergrundfarbe der Nachrichteneingabe.

Unter **Box Aussehen → Mobile Darstellung …** können Breite, Höhe, Titel, Farben,
Schriften, Nachrichten, Eingabe und Teilnehmerliste getrennt für die mobile
Ansicht angepasst werden. Leere Felder übernehmen die normale Darstellung;
Größen benötigen eine Einheit wie `px`, `%` oder `rem`. Die Einstellungen
sind nach Chatbox, Nachrichten, Eingabe und Teilnehmerleiste aufklappbar
gegliedert. Farben und Deckkraft lassen sich im Farbwähler einstellen.
Die Vorgaben gelten bis 768 Pixel und für tatsächlich gruppierte
Chats auch bei breiteren Fenstern. Gruppen verwenden ihre eigenen
Gruppeneinstellungen. Widget-Instanzen können einzelne mobile Vorgaben unter
**Design → Widgets** überschreiben; leere Widget-Felder übernehmen die
mobile Vorgabe des Widgetchats. Für private Chats gibt es im
Frontendchat eigene gemeinsame Mobile-Styles. Im Chat-Einfügedialog lassen
sich Mobile-Styles für einzelne Seiten- und Beitragschats festlegen. Diese
überschreiben die mobilen Vorgaben der Chatart; leere Felder übernehmen sie.
Die Schaltfläche **Standards** entfernt auch die individuellen Mobile-Styles.
Im Shortcode stehen sie beispielsweise als
`mobile_style_box_width="90%"` oder `mobile_style_box_background_color="#12345680"`.

Unter **Einstellungen → Darstellung** lassen sich globale Vorgaben für
Titel, Nachrichtenblasen, Eingabe, Werkzeugleiste, Teilnehmerleiste und
Menüs sowie Emoji-Auswahl, Nachrichtenaktionen, Dateianhänge, Linkvorschauen
und die Gastanmeldung festlegen. Dazu gehören je nach Bereich Farben,
Abstände, Rahmen, Rundungen und Schriften. Unter **Box Aussehen →
Darstellung: Icons, Menüs und Chatbereiche** lassen sie sich für eine
Chatart überschreiben.
Ausgefüllte Felder in diesem Bereich haben Vorrang vor den älteren
Darstellungsfeldern derselben Chatart. Sollen dort andere Werte als die
globalen Vorgaben gelten, müssen sie in den entsprechenden neuen Feldern
der Chatart oder Instanz eingetragen werden.
Für das Dropdown stehen außerdem Schrift und Schriftgröße zur Auswahl;
„Vom Theme übernehmen“ verwendet die Schrift beziehungsweise Schriftgröße
des umgebenden Themes. Farben lassen sich über den Farbwähler auswählen oder
als Hexwerte wie `#ffffff` eingeben. Der Regler **Deckkraft** reicht von
0 % (durchsichtig) bis 100 % (undurchsichtig); Transparenz wird als
achtstelliger Hexwert gespeichert, etwa `#ffffff80`. Mit **Leeren** wird
wieder die jeweilige Vorgabe übernommen. In den Einstellungen einer Chatart
zeigen Farbwähler vorhandene übernommene globale Farben und passende ältere
Chatfarben mit **Übernommen** an, ohne sie als eigene Einstellung zu speichern.
Für weitere Farben zeigt **Plugin-Standard** eine Desktop-Vorschau aus den
Chat-Styles. Theme-, Seiten- oder Mobile-Styles können die tatsächliche Farbe
verändern. Globale Einstellungen zeigen nur dort Farben, wo globale Werte
gesetzt sind.
Die Standard-Nachrichtenblasen behalten auch bei dunklem Systemdesign ihren
hellen Hintergrund; eine konfigurierte Blasenfarbe hat weiterhin Vorrang.
Die Darstellungs- und Mobile-Styles
sind in aufklappbare Kategorien gegliedert. Beitrags- und Seitenchats können
im Chat-Einfügedialog, Gruppenchats in ihren Gruppeneinstellungen und
Widgetchats unter **Design → Widgets** individuell angepasst werden. Leere
Instanzfelder übernehmen die Vorgaben der jeweiligen Chatart und danach die
globalen Vorgaben. Farbige Emojis behalten ihre eigenen Farben.

### Widgetchat

Konfiguriere **PS-Chat → Widgetchat** und füge das passende Widget danach
unter **Design → Widgets** in eine verfügbare Widget-Zone ein.

### Dashboardchat

Der **Dashboardchat** ist für Gespräche im Adminbereich gedacht. Aktiviere ihn
nur für Rollen, die ihn tatsächlich benötigen, und kontrolliere die
Moderator-Berechtigungen.

### Moderatorabhängige Verfügbarkeit

Für den jeweiligen Chat kannst Du festlegen, dass er ohne aktiven Moderator
automatisch nicht verfügbar ist oder dass die Nachrichteneingabe bei
Abwesenheit ausgeblendet wird. Beide Einstellungen verhindern in diesem Fall
auch das serverseitige Senden von Nachrichten und den Datei-Upload. Ohne
gespeicherte Einstellung ist die automatische Schließung ausgeschaltet.

Unter **Moderator-Rollen** lassen sich der Wartetext und die Nachricht für den
verfügbaren Chat getrennt anpassen. Ist ein Moderator im betreffenden Chat
aktiv, erscheint der verfügbare Status; nach seiner Inaktivität erscheint der
Wartetext. Die Anzeige ist auch für Gäste und im minimierten Chat sichtbar.
Eine manuell geschlossene Sitzung bleibt geschlossen, bis ein Moderator sie
wieder öffnet. Moderatoren können den Chat weiterhin verwalten.

Die Anwesenheit läuft nach mindestens 20 Sekunden beziehungsweise dem
Dreifachen des längeren Nachrichten- oder Metadaten-Abfrageintervalls ab.
Die Anzeigedauer in der Teilnehmerliste wird weiterhin unabhängig davon
eingestellt. Technische Anwesenheitsdatensätze angemeldeter Personen können
bis zum Ablauf dieser Anwesenheitszeit gespeichert bleiben.

Die bestehenden Einstellungen für Gastanmeldung und Leserechte gelten
unverändert. Private Chats und gesonderte Supportchats verwenden ihre eigene
Zugriffsregelung. Wenn das normale Abrufen im minimierten Chat ausgeschaltet
ist, wird nur die Verfügbarkeit leichtgewichtig aktualisiert; Nachrichten
werden dort weiterhin nicht abgerufen. Ein Moderator mit abgeschaltetem
Polling im minimierten Chat gilt nach Ablauf der Anwesenheitszeit als inaktiv.

## Teilnehmerliste und private Chats

In den Darstellungseinstellungen des jeweiligen Chats kannst Du die
Teilnehmerliste links, rechts, oberhalb oder unterhalb der Nachrichten
platzieren oder ausschalten. Außerdem stehen Avatar, Name oder beide zusammen
zur Auswahl. Die Avatarform lässt sich auf rund oder eckig einstellen.

Für angemeldete Mitglieder verwendet PS Chat überall das aktuelle Profilbild
von PS Community, wenn das Plugin auf der Website oder netzwerkweit aktiv ist,
das Avatar-Modul eingeschaltet und ein Community-Bild vorhanden ist.
Andernfalls gilt das in WordPress bereitgestellte Profilbild einschließlich
des dort eingestellten Standardbilds.
Bei Gästen bleibt das für ihre Anmeldung verwendete Bild maßgeblich. Bereits
angezeigte Nachrichten zeigen Änderungen nach dem erneuten Laden des Chats.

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

### Teilnehmer-Kontextmenü

Unter **Benutzerliste → Teilnehmer-Kontextmenü** lassen sich die angebotenen
Aktionen getrennt für Mitglieder und Gäste auswählen. Das Menü erscheint an
anderen Teilnehmern, sofern für deren Anmeldeart mindestens eine Aktion
aktiviert ist. Öffne es durch Anklicken oder Antippen des Namens oder Avatars,
per Rechtsklick oder durch etwa 0,6 Sekunden langes Drücken auf dem Touchscreen.
Das Menü bleibt innerhalb der Chatbox und passt seine Größe an die verfügbaren
Aktionen an; bei Platzmangel wird es scrollbar. Die Aktion **@: Erwähnen**
fügt den Namen in das Nachrichtenfeld ein.
Ist für einen Eintrag kein Menü aktiviert, fügt ein Klick weiterhin direkt eine
Erwähnung ein. Ist unter
**Mitglieder** die Aktion **Eigenen Chat-Status ändern** aktiviert, können
angemeldete Mitglieder über ihren eigenen Eintrag den Chat-Status in einer
kompakten Auswahl auf Online, Abwesend oder Offline stellen. Ein farbiger
Punkt zeigt den aktuellen Status. Bei
bereits gespeicherten Einstellungen muss die neue Aktion ausdrücklich
aktiviert werden. Gäste können keinen Kontostatus ändern. Bei Abwesend oder
Offline werden eingehende private Einladungen nicht angezeigt; laufende Chats
werden dadurch nicht beendet.

Aktionen für Meldung und Moderation nutzen eine
vorhandene, angezeigte Nachricht des Teilnehmers und die zugehörigen Berechtigungen.
Ohne solche Nachricht stehen sie nicht zur Verfügung; Gast-Sperren benötigen
zusätzlich eine verifizierte IP-Adresse. Das Bannmenü verwendet dieselben
serverseitigen Prüfungen wie die Nachrichtenleiste.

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
Nachrichten anderer angemeldeter Mitglieder ein Freundschaftssymbol.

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

Die Aktionen stehen kompakt rechts im Kopf der jeweiligen Nachricht. Die
Symbole besitzen beschreibende Tooltips; das Auge blendet die Nachricht aus
oder wieder ein.

### Stummschalten und Bannen

Administratoren und Chat-Moderatoren sehen bei Nachrichten anderer
Mitglieder und geeigneter Gastnachrichten die Aktionen **Stummschalten** und **Bannen** in der
Moderationsleiste. Die Aktionen sind nicht an eigenen Nachrichten sichtbar.
Gib die Dauer in Minuten und optional einen internen Grund an. Beim Bann
öffnet das Schild ein Menü für zeitlich begrenzte oder dauerhafte Sperren.
Bei Nachrichten mit überprüft gespeicherter IP-Adresse kann dort auch die
IP eines Mitglieds zeitlich begrenzt oder dauerhaft gesperrt werden. Das
kann weitere Personen am selben Anschluss betreffen.
Administratoren können im selben Menü das Konto oder eine überprüfte
IP-Adresse auf die jeweilige Ausnahmeliste setzen. Bestehende Konto- oder
IP-Sperren der entsprechenden Art wirken dann nicht, bis die Ausnahme
entfernt wird.
Wer Benutzerkonten löschen darf, kann aus dem Bannmenü die
Bestätigungsseite der WordPress- beziehungsweise Netzwerk-Benutzerverwaltung
für das Konto öffnen. PS Chat löscht das Konto nicht selbst; Konten auf der
Ausnahmeliste sind von dieser Aktion ausgeschlossen.
Zusätzlich entscheidest Du, ob der Lesezugriff gesperrt wird. Eine dauerhafte
Sperre bleibt bis zur manuellen
Aufhebung in **Chat-Sperren** aktiv. Stummschaltungen benötigen eine
positive Dauer. In der Sperrverwaltung und auf der Meldungsseite steht die
Dauer `0` für einen dauerhaften Bann.

Unter **PS-Chat → Chat-Sperren → Moderationsstufe** wählst Du
websiteweit zwischen **Schreiben sperren** (Standard) und **Schreiben sperren
und vorhandene Nachrichten bis zur Aufhebung ausblenden**. Wähle die
gewünschte Stufe und klicke auf **Moderationsstufe speichern**.

In der zweiten Stufe erscheinen vorhandene Nachrichten des stummgeschalteten Kontos oder
der überprüften IP-Adresse als neutraler Platzhalter. Sie werden nicht
gelöscht und nach Ablauf oder Aufhebung der Stummschaltung wieder angezeigt.
Die Einstellung betrifft auch öffentlich angezeigte Chatprotokolle und neue
Meldekontexte. In der administrativen Nachrichtenverwaltung und in bereits
gespeicherten vertraulichen Meldeverläufen bleiben die Inhalte für dazu
berechtigte Personen sichtbar. Konto- und IP-Ausnahmen verhindern die
jeweilige Ausblendung. Zum Aufheben einer Stummschaltung verwende die
Sperrverwaltung, da ausgeblendete Nachrichten keine Moderationsaktionen
anzeigen.

Stummgeschaltete und gebannte Konten können während der Laufzeit keine
Chatnachrichten oder Einladungen senden und keine Dateien hochladen. Ein Bann
mit Lesesperre verhindert zusätzlich den Zugriff auf Chat-Sitzungen und
Dateidownloads. Die Sperre gilt für das angemeldete WordPress-Konto; öffentliche
Chats können gegebenenfalls nach dem Abmelden weiterhin als Gast erreichbar
sein. Bei Gästen gilt die zeitlich begrenzte Maßnahme stattdessen für die
serverseitig erfasste IP-Adresse und kann auch andere Personen am selben
Anschluss betreffen. Nur Nachrichten mit überprüft gespeicherter IP-Adresse
ermöglichen diese Aktion. Die eigene IP und Adressen auf der IP-Ausnahmeliste
können nicht so gesperrt werden. In privaten Chats stehen die Aktionen nur
angenommenen Teilnehmern zur Verfügung, die zusätzlich Administrator sind
oder eine im Frontendchat konfigurierte Moderator-Rolle besitzen. Die Rolle
als Gastgeber allein verleiht keine websiteweiten Moderationsrechte.

Unter **PS-Chat → Chat-Sperren** zeigt die Übersicht die Anzahl aktiver
Maßnahmen, Stummschaltungen und Banns sowie abgelaufener Einträge. Ein Klick
auf eine Kennzahl filtert die Liste; zusätzlich stehen Statusfilter und eine
Suche zur Verfügung. Die Schnellzugriffe führen zur neuen Kontosperre, zur
Moderationsstufe, zur Benutzerverwaltung und zu den IP- und E-Mail-Sperrlisten.
Abgelaufene Einträge bleiben zur Nachvollziehbarkeit in der Liste, sind aber
nicht mehr wirksam. Gelöschte
WordPress-Konten sind entsprechend gekennzeichnet. Die Liste löscht selbst
keine Benutzerkonten. Ein Link führt von dort zu den bestehenden IP- und
E-Mail-Sperrlisten. Berechtigte Netzwerkadministratoren können ein noch
vorhandenes Konto aus der Liste in der Netzwerk-Benutzerverwaltung öffnen und
dort die WordPress-Löschfunktion verwenden. Beachte deren Warnungen und
Bestätigungsschritte: Eine Netzwerklöschung kann auch Inhalte des Kontos auf
anderen Websites entfernen.

So verwaltest Du eine Kontosperre:

1. Öffne **PS-Chat → Chat-Sperren**, wähle **Neue Sperre** und trage die
   WordPress-Benutzer-ID ein.
2. Wähle **Stummschalten** oder **Bannen** und gib die Dauer in Minuten an.
   Nur für einen dauerhaften Bann verwendest Du `0`.
3. Optional kannst Du beim Bann auch den Lesezugriff sperren und einen
   internen Grund eintragen. Klicke auf **Sperre speichern**.
4. Über **Bearbeiten** kannst Du Konto- und Gast-IP-Einträge ändern. Der
   bisherige Ablauf bleibt unverändert, auch bei bereits abgelaufenen
   Einträgen. Nur wenn Du **Neue Dauer ab jetzt** auswählst, beginnt die
   angegebene Dauer erneut. Ein dauerhafter Bann benötigt eine neue positive
   Dauer, um ihn in eine Stummschaltung umzuwandeln.
5. Um eine Maßnahme zu entfernen, wähle **Aufheben** und bestätige den
   Dialog. Ohne JavaScript werden neue Kontosperren und das Aufheben weiterhin
   direkt über die Formulare ausgeführt; Bearbeiten und Listenfilter benötigen
   JavaScript.

Die Sperren gelten pro Website, auch wenn derselbe Netzwerk-Chat auf mehreren
Websites erscheint. Sie gelten auch beim Lesen und Schreiben im separaten
privaten Supportchat.

### IP-Sperren

Aktiviere IP-Sperren global und zusätzlich in den Einstellungen des
betreffenden Chats. Moderatoren können dann über **IP-Sperre** an einer
Nachricht die zugehörige Adresse sperren oder entsperren. Die Sperrliste gilt
für alle Chats dieser Website, in denen IP-Sperren aktiviert sind; private
Chats und Moderatoren sind ausgenommen. Gesperrte Personen können dort keine
Nachrichten senden. Eine IP-Adresse kann von mehreren Personen gemeinsam
genutzt werden.

Unter **PS-Chat → Allgemein → Blockiere IP/User** enthält die
**IP-Ausnahmeliste** einzelne IPv4- oder IPv6-Adressen, die trotz Eintrags in
der IP-Sperrliste nicht gesperrt werden. Das gilt auch für zeitlich begrenzte
Gastmaßnahmen. Eine neue IP-Sperre für eine solche Adresse wird abgelehnt.
Die Ausnahme gilt nur für IP-Sperren, nicht für
Kontosperren; sie kann alle Personen an einer gemeinsam genutzten Adresse
betreffen. Bereiche und Muster werden nicht unterstützt.

PS Chat verwendet die vom Webserver als `REMOTE_ADDR` bereitgestellte Adresse
und vertraut keinen vom Browser gesendeten Weiterleitungsheadern. Hinter einem
Reverse-Proxy muss der Webserver die echte Clientadresse ausschließlich von
vertrauenswürdigen Proxys übernehmen; andernfalls kann eine Sperre viele
Besucher gleichzeitig treffen. Nachrichten, die vor der Absicherung
gespeichert wurden, bieten keine IP-Sperraktion an: Bei ihnen lässt sich die
Herkunft der Adresse nicht zuverlässig nachweisen. Bereits eingetragene
IP-Sperren bleiben bestehen und können in den Einstellungen überprüft oder
entfernt werden. Für die einmalige Datenbankerweiterung benötigt PS Chat
`ALTER TABLE`-Rechte. Schlägt sie fehl, sind IP-Sperraktionen an Nachrichten
deaktiviert und Administratoren erhalten einen Hinweis.

### Bisherige Benutzersperrliste

Die globale Liste enthält E-Mail-Adressen und gilt für Chats der jeweiligen
Website. Angemeldete Benutzer werden anhand der E-Mail-Adresse ihres
WordPress-Kontos beim Senden geprüft; Moderatoren sind ausgenommen. Bei Gästen
ist die angegebene E-Mail-Adresse nicht verifiziert und kann geändert werden.
Die Liste ist deshalb keine zuverlässige Kontosperre für Gäste. Sie bietet
weder einen Ablaufzeitpunkt noch eine Sperre des Lesezugriffs.

Unter **PS-Chat → Allgemein → Blockiere IP/User** schützt die
**Konto-Ausnahmeliste** eingetragene Benutzer-IDs vor Konto- und
E-Mail-Sperren auf dieser Website. Bereits vorhandene Kontosperren werden
während der Ausnahme nicht angewendet; neue werden abgelehnt. Entfernst Du
die Ausnahme, gelten noch aktive Sperren wieder. IP-Sperren sind davon
unabhängig und können auch ein ausgenommenes Konto betreffen.

### Multisite

Bei einer Netzwerkinstallation verwenden die Chats gemeinsame Datenbanktabellen.
Normale Chats sind über die Website-ID getrennt; der optionale Netzwerk-Chat
und private Mitglieder-Chats verwenden dagegen websiteübergreifende Sitzungen.
Der Netzwerk-Chat wird in der Netzwerkverwaltung eingerichtet und kann auf
mehreren Websites angezeigt werden. Das Ausblenden einer seiner Nachrichten
betrifft den gemeinsamen Chat und damit alle Websites, auf denen er erscheint.

Die allgemeinen Chat-Einstellungen und bisherigen IP- und Benutzersperrlisten
werden im normalen Website-Kontext pro Website verwaltet. Die bisherige
E-Mail-Sperrliste ist von der zeitlich begrenzten Sperrverwaltung getrennt.

### Support-Meldungen

#### Einrichtung

1. Aktiviere PS Support und lege dort eine passende Ticketkategorie an.
2. Öffne **PS-Chat → Einstellungen → Support-Meldungen** und wähle bei
   **Meldungen aktivieren** die Einstellung **Aktiviert**.
3. Wähle die vorhandene **Support-Kategorie** und trage unter
   **Meldegründe** einen Grund pro Zeile ein.
4. Wähle unter **Empfänger der Systemnachrichten** die gewünschten
   Administratoren und Chat-Moderatoren aus. Für mehrere Einträge nutze
   Strg beziehungsweise Cmd.
5. Klicke auf **Änderungen speichern**. Die Einstellung gilt für die gesamte
   Website und übersteuert die einzelnen Chats.

![Einstellungen für Support-Meldungen und Empfänger mit Beispieldaten](images/admin-support-meldungen.png)

*Beispiel aus einer isolierten Testinstallation mit frei erfundenen Konten und
einer Beispielkategorie.*

#### Meldung und Systemchat

1. Ein angemeldeter Teilnehmer wählt **Melden** an einer Nachricht einer
   anderen Person und gibt im Dialog die Nummer des Meldegrunds ein.
2. PS Chat erstellt ein Ticket für das meldende Konto. Die Bestätigung zeigt
   die Ticketnummer. Falls ein Fehler angezeigt wird, prüfe die Rückmeldung,
   bevor Du eine weitere Meldung versuchst.
3. Bei erfolgreicher Meldung schreibt **System** einen neutralen Hinweis in
   den gemeinsamen privaten Chat der ausgewählten Empfänger. Berechtigte
   Mitarbeiter öffnen den zugehörigen Fall in PS Support.

![Neutraler Hinweis im Systemchat mit Beispieldaten](images/systemchat-hinweis.png)

*Beispiel aus der isolierten Testinstallation; der Hinweis wurde zu
Demonstrationszwecken erzeugt.*

Ohne
ausgewählte Empfänger wird keine Systemnachricht gesendet. Entfernte
Empfänger und Personen, denen die Moderationsberechtigung entzogen wurde,
verlieren den Zugriff; weitere Teilnehmer können nicht über den Chat
eingeladen werden. Eine neue Meldung öffnet den Chat bei Bedarf wieder.
Der Hinweis enthält weder den vertraulichen Chatverlauf noch einen
Moderationslink.

Angemeldete Teilnehmer können Nachrichten anderer Personen über **Melden**
an PS Support übergeben. PS Chat erstellt ein Ticket für das meldende Konto.
Mehrfache Meldungen derselben Nachricht durch dasselbe Konto werden verhindert;
außerdem sind höchstens fünf Meldungen pro Stunde und Konto möglich.

Eine interne Ticketnotiz verlinkt auf den geschützten Meldekontext. Dort sieht
der Support die gemeldete Nachricht und jeweils bis zu 20 zum Meldezeitpunkt
bereits vorhandene Nachrichten davor und danach sowie verfügbare Profil- und
Chatlinks. Der Verlauf wird nicht als Text in die Ticketnotiz oder öffentliche
Ticketnachricht geschrieben. Er bleibt als Ticket-Metadatum gespeichert, bis
das Ticket gelöscht wird; die Löschung entfernt auch den Meldekontext.

Supportmitarbeiter benötigen für **Ausblenden**, **Stummschalten** und
**Bannen** zusätzlich Administratorrechte oder eine im Frontendchat
konfigurierte Moderator-Rolle auf der betreffenden Website. Gastmaßnahmen
gelten für die überprüfte IP-Adresse und können weitere Personen betreffen.
Ausgeblendete Nachrichten gemeinsamer Netzwerk- und Privat-Chats sind für alle
beteiligten Websites ausgeblendet; Sperren gelten weiterhin pro Website.

## Dateien, Medien und Emojis

PS Chat kann Link-Vorschauen, Bilder, YouTube-Inhalte, Emojis und optionale
Dateiuploads anzeigen. Aktiviere Uploads nur, wenn Speicherplatz,
Dateitypen und Berechtigungen dafür bewusst geplant sind. Für öffentliche oder
große Communities ist es sinnvoll, erlaubte Dateitypen und die maximale
Dateigröße restriktiv zu halten.

Der Emoji-Picker öffnet sich beim Emoji-Symbol nahe der Eingabe und bietet
Kategorien und Suche. Bei Platzmangel wird er am sichtbaren Fenster begrenzt.
In der kompakten
Markup-Werkzeugleiste können Nutzer außerdem Fett-, Kursiv-, Code- und
Link-Markierungen verwenden.

## Sitzungsprotokolle

Unter **PS-Chat → Session Logs** werden Chat-Sitzungen zur Verwaltung und
Moderation aufgelistet. Die Übersicht zeigt die Anzahl der Protokolle und
ihren Status **Nicht archiviert**, **Archiviert** oder **Versteckt** auf der aktuell
angezeigten Seite. Suche und Filter berücksichtigen dagegen die gesamte
Liste; bei mehreren Seiten kannst Du unten oder oben weiterblättern.

- **Protokolle nach Chat** gruppiert alle nicht privaten Chats im jeweiligen
  Verwaltungsbereich nach Chat-ID und Chat-Typ, unabhängig von den
  Tabellenfiltern und der aktuellen Seite. **Protokolle anzeigen** setzt
  die Tabellenfilter auf diesen Chat zurück. Private Chats bleiben über den
  bisherigen Typfilter zugänglich und werden nicht in dieser Gruppenübersicht
  aufgeführt.
- Hat ein Chat mehrere nicht archivierte Protokolleinträge, weist die Gruppe
  darauf hin und zeigt, wie viele davon keine zugeordneten Nachrichten haben.
  Dabei zählen auch ausgeblendete oder archivierte Nachrichten als
  Zuordnung. **Offen** bedeutet in der Protokollliste „nicht archiviert“,
  nicht, dass der Chat gerade benutzt wird. Die Übersicht verändert, löscht
  oder vereinigt keine Protokolle; prüfe Einträge vor einer Bereinigung.
- Mit **Nachrichten durchsuchen** suchst Du in Nachrichteninhalten nach
  passenden Sitzungen. Über die Filter grenzt Du Status, Chat, Typ und
  Zeitraum ein. **Alle Filter zurücksetzen** stellt die Übersicht wieder her.
- **Details** öffnet die Nachrichten einer Sitzung. Bei offenen Sitzungen
  führt **Chat anzeigen** zur Live-Ansicht. Je nach Status stehen weitere
  Aktionen zum Aus- oder Einblenden und Löschen zur Verfügung. Über die
  Kontrollkästchen und die Mehrfachaktionen kannst Du mehrere Einträge
  verwalten.
- Teilnehmer und Moderatoren sind zusätzlich mit **aktiv** oder
  **nicht aktiv** gekennzeichnet. Die Chat-Sperren erreichst Du über den
  Schnellzugriff in der Website-Verwaltung.

Auf kleinen Bildschirmen lässt sich die Tabelle seitlich verschieben. Auch in
der Nachrichtenansicht bleiben Suche, Filter und Mehrfachaktionen verfügbar.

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

## Erweiterung für Entwickler

Nach dem erfolgreichen Speichern einer regulären Chatnachricht wird die Aktion
`psource_chat_message_saved` ausgelöst. Sie erhält die Nachrichten-ID, ein
Array mit `id`, `blog_id` und `session_type`, den Authentifizierungs-Hash des
Absenders, dessen Benutzertyp und ein Array mit `access_provider`,
`login_options` und `session_url`. Einladungen und separat gespeicherte
Systemmeldungen lösen diese Aktion nicht aus. Die optionale Push-Anbindung
verwendet die Aktion; weitere Erweiterungen müssen Zugriffsrechte selbst prüfen.

Nach dem Speichern oder erneuten Aktivieren einer privaten Einladung wird
`psource_chat_private_invitation_saved` mit der Einladungs-ID, der privaten
Chat-ID und der WordPress-Benutzer-ID des eingeladenen Mitglieds ausgelöst.
Bei einem Speicherfehler wird die Aktion nicht ausgelöst.
