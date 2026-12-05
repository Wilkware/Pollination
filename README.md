# 🌿 Pollenflug (Pollination)

[![Home](https://img.shields.io/badge/Home-wilkware.de-0b1830.svg?style=flat-square)](https://wilkware.de/module/pollenflug/)
[![Version](https://img.shields.io/badge/Symcon-PHP--Modul-red.svg?style=flat-square)](https://www.symcon.de/service/dokumentation/entwicklerbereich/sdk-tools/sdk-php/)
[![Product](https://img.shields.io/badge/Symcon%20Version-8.1-blue.svg?style=flat-square)](https://www.symcon.de/produkt/)
[![Version](https://img.shields.io/badge/Modul%20Version-4.1.20261205-orange.svg?style=flat-square)](https://github.com/Wilkware/Pollination)
[![License](https://img.shields.io/badge/License-CC%20BY--NC--SA%204.0-green.svg?style=flat-square)](https://creativecommons.org/licenses/by-nc-sa/4.0/)
[![Actions](https://img.shields.io/github/actions/workflow/status/wilkware/Pollination/ci.yml?branch=main&label=CI&style=flat-square)](https://github.com/Wilkware/Pollination/actions)

Das Modul nutzt den von Deutschen Wetterdienst (DWD) bereitgestellten Pollenflug-Gefahrenindex (opendata.dwd.de) zur graphischen Aufbereitung und
erzeugt über alle Meldungen einen kurzen Tageshinweis für die entsprechenden Gefahren.

![Module-Visu](imgs/pollination.png) 

## Inhaltsverzeichnis

1. [Funktionsumfang](#user-content-1-funktionsumfang)
2. [Voraussetzungen](#user-content-2-voraussetzungen)
3. [Installation](#user-content-3-installation)
4. [Einrichtung](#user-content-4-einrichtung)
5. [Statusvariablen](#user-content-5-statusvariablen)
6. [Darstellungen](#user-content-6-darstellungen)
7. [Visualisierung](#user-content-7-visualisierung)
8. [Befehlsreferenz](#user-content-8-befehlsreferenz)
9. [Versionshistorie](#user-content-9-versionshistorie)

### 1. Funktionsumfang

Dieses Modul ruft den Pollenflug-Gefahrenindex von DWD ab und stellt ihn textuell bzw. graphisch dar.

* Auswahl des gewünschten Bundeslandes
* Auswahl der gewünschten Region
* Auswahl der darzustellenden Tage (max. 3 Tage)
* Auswahl der darzustellenden Gefahren/Pollenarten
* Meldungen an Visualisierung und/oder Meldungsdashboard ab einem bestimmten Gefahrenlevel
* Möglichkeit der Medieneinbindung von Pollenflugkalender(n) (www.pollenstiftung.de)
* Tägliche Aktualisierung der Daten um 11:15 Uhr (der DWD aktualisiert gegen 11 Uhr), bei einem Fehler erneuter Versuch nach einer Stunde
* Schlägt der Abruf fehl, bleiben die zuletzt bekannten Daten erhalten und die Instanz zeigt einen Fehlerstatus

Der Pollen-Gefahrenindex kann auch über die Methode [POLLEN_IndexInfo](#user-content-8-befehlsreferenz) als JSON abgerufen werden.

### 2. Voraussetzungen

* Symcon ab Version 8.1

### 3. Installation

* Über den Modul Store das Modul _Pollenflug_ installieren.
* Alternativ über das Modul Control folgende URL hinzufügen.  
`https://github.com/Wilkware/Pollination` oder `git://github.com/Wilkware/Pollination.git`

### 4. Einrichtung

* Unter 'Instanz hinzufügen' ist das _Pollenflug_-Modul unter dem Hersteller '(Geräte)' aufgeführt.

__Konfigurationsseite__:

Einstellungsbereich:

> 📆 Pollenflugkalender ...

Name                                                          | Beschreibung
------------------------------------------------------------- | ---------------------------------
Gesamtdeutscher Pollenflugkalender (2016–2021)                | Aktiv, wird entsprechender Kalender als Bild (Medien) angelegt
Pollenflugkalender für Norddeutschland (2016–2021)            | Aktiv, wird entsprechender Kalender als Bild (Medien) angelegt
Pollenflugkalender für Mittel- und Ostdeutschland (2016–2021) | Aktiv, wird entsprechender Kalender als Bild (Medien) angelegt
Pollenflugkalender für Süddeutschland (2016–2021)             | Aktiv, wird entsprechender Kalender als Bild (Medien) angelegt
Pollenflugkalender für Westdeutschland (2016–2021)            | Aktiv, wird entsprechender Kalender als Bild (Medien) angelegt

> ✨ Visualisierung ...

Name                        | Beschreibung
--------------------------- | ---------------------------------
Ambrosia                    | Wenn Aktiv, wird dazugehöriger Gefahrindex in der Visualisierung angezeigt
Beifuß                      | Wenn Aktiv, wird dazugehöriger Gefahrindex in der Visualisierung angezeigt
Birke                       | Wenn Aktiv, wird dazugehöriger Gefahrindex in der Visualisierung angezeigt
Erle                        | Wenn Aktiv, wird dazugehöriger Gefahrindex in der Visualisierung angezeigt
Esche                       | Wenn Aktiv, wird dazugehöriger Gefahrindex in der Visualisierung angezeigt
Gräser                      | Wenn Aktiv, wird dazugehöriger Gefahrindex in der Visualisierung angezeigt
Hasel                       | Wenn Aktiv, wird dazugehöriger Gefahrindex in der Visualisierung angezeigt
Roggen                      | Wenn Aktiv, wird dazugehöriger Gefahrindex in der Visualisierung angezeigt
Zeitpunkt der letzten Aktualisierung unter der Grafik anzeigen (nur wenn genug Platz ist) | Wenn Aktiv, zeigt die Kachel unten rechts den Zeitpunkt der letzten DWD-Aktualisierung (Abschnitt „Weitere Anzeigeoptionen“)

> 📢 Meldungsverwaltung ...

Name                               | Beschreibung
---------------------------------- | ---------------------------------
Meldung an Anzeige senden          | Auswahl ob Eintrag in die Meldungsverwaltung erfolgen soll oder nicht (Ja/Nein)
Ab Stufe                           | Auswahl ab welcher Stufe (Keine Pollen bis Sehr hoch) die Meldung erfolgen soll
Nachricht an Visualisierung senden | Auswahl ob Push-Nachricht gesendet werden soll oder nicht (Ja/Nein)
Ab Stufe                           | Auswahl ab welcher Stufe (Keine Pollen bis Sehr hoch) die Nachricht erfolgen soll
Ton der Benachrichtigung           | Ton der Push-Nachricht (WebFront und Kachel-Visu, Standard: space)
Visualisierungs-Instanz            | ID der Visualisierung, an welche die Push-Nachrichten zum Pollenflug gesendet werden sollen (WebFront oder TileVisu Instanz)
Meldungsskript                     | Skript ID des Meldungsverwaltungsskripts, weiterführende Infos im Forum: [Meldungsanzeige im Webfront](https://community.symcon.de/t/meldungsanzeige-im-webfront/23473)
Meldungsschlüssel (optional)       | Leer = jede Meldung wird neu hinzugefügt (wie bisher). Mit Schlüssel wird die bestehende Meldung aktualisiert und wieder entfernt, sobald die Belastung unter die eingestellte Stufe fällt (Meldungsskript ab v8, ältere Skripte ignorieren den Schlüssel).

Meldungen und Nachrichten werden nur bei der täglichen Aktualisierung bzw. über die Schaltfläche _Aktualisieren_ versendet, nicht beim Speichern der Konfiguration oder beim Wechsel von Bundesland/Region.


> ⚙️ Erweiterte Einstellungen ...

Name                                        | Beschreibung
------------------------------------------- | ---------------------------------
Variable für Tageshinweis anlegen?          | Schalter, ob der tägliche Tageshinweis (Text) angelegt und aktualisiert werden soll.

Aktionsbereich:

> 🌼 Gefahrenindex ...

Aktion         | Beschreibung
-------------- | ------------------------------------------------------------
AKTUALISIEREN  | Ermittelt für das aktuelle Datum den Gefahrenindex und versendet die Meldungen (Update)

### 5. Statusvariablen

Die Statusvariablen werden automatisch angelegt. Das Löschen einzelner kann zu Fehlfunktionen führen.  
Die Variable 'Tageshinweis' wird nur angelegt, wenn dies in den erweiterten Einstellungen aktiviert ist.

Ident      | Name                   | Typ     | Beschreibung
---------- | ---------------------- | ------- | ------------------------------
LastUpdate | Letzte Aktualisierung  | Integer | vom DWD gelieferter Zeitstempel der letzten Aktualisierung
NextUpdate | Nächste Aktualisierung | Integer | vom DWD gelieferter Zeitstempel für die nächste Aktualisierung
State      | Bundesland             | Integer | Bundesland, für welches man den Gefahrenindex haben möchte
Region     | Region                 | Integer | Teilregion innerhalb des Bundeslandes
Days       | Tage                   | Integer | Anzahl der vorhergesagten Tage
Hint       | Tageshinweis           | String  | Textuelle Zusammenfassung der Vorhersage für heute

_Hinweis:_ Zusätzlich werden für die aktivierten Pollenflugkalender (Gesamtdeutsch, Nord, West, Ost, Süd) entsprechende Bilder (Medien) angelegt.

### 6. Darstellungen

Die Darstellungen werden direkt an den Statusvariablen hinterlegt, es werden keine Profile angelegt.

Variable               | Darstellung   | Werte
---------------------- | ------------- | ------------------------------
Letzte Aktualisierung  | Datum/Uhrzeit | Datum (mit Wochentag und Monatsname) und Uhrzeit
Nächste Aktualisierung | Datum/Uhrzeit | Datum (mit Wochentag und Monatsname) und Uhrzeit
Bundesland             | Aufzählung    | 12 Bundesländer bzw. Ländergruppen des DWD (z.B. Schleswig-Holstein und Hamburg, Bayern)
Region                 | Aufzählung    | Teilregionen des gewählten Bundeslandes (wird beim Wechsel des Bundeslandes angepasst)
Tage                   | Schieberegler | 1 – 3 (Schrittweite 1)
Tageshinweis           | Wertanzeige   | Text

### 7. Visualisierung

Man kann die gesamte Instanz direkt in die Visualisierung verlinken.
Die Kachel zeigt je Pollenart und Tag die Belastungsstufe (0–6). Über die Schaltflächen oben links lässt sich zwischen
Pollenarten als Zeilen (vertikal) und Tagen als Zeilen (horizontal) umschalten; die Wahl wird pro Gerät und Instanz gespeichert.
In kleinen Kacheln entfallen Monatsname und Stufentext. Die optionale Fußzeile mit dem Zeitpunkt der letzten DWD-Aktualisierung
wird nur angezeigt, wenn sie ohne Scrollen in die Kachel passt.

### 8. Befehlsreferenz

```php
void POLLEN_Update(int $InstanzID);
```

Holt entsprechend der Konfiguration die gewählten Daten.
Die Funktion liefert keinerlei Rückgabewert.

__Beispiel__: `POLLEN_Update(12345);`

```php
string POLLEN_IndexInfo(int $InstanzID);
```

Holt den aktuellen Gefahrenindex ab und gibt diese als JSON zurück.

__Beispiel__: `POLLEN_IndexInfo(12345);`

```json
{
    "last": 1614420000,
    "next": 1614506400,
    "legend": {
        "0": "keine",
        "1": "keine bis gering",
        "2": "gering",
        "3": "gering bis mittel",
        "4": "mittel",
        "5": "mittel bis hoch",
        "6": "hoch"
    },
    "index": {
        "Ambrosia": [1, 1, 0],
        "Beifuss": [1, 1, 0],
        "Birke": [1, 1, 0],
        "Erle": [6, 6, 0],
        "Esche": [1, 1, 0],
        "Graeser": [1, 1, 0],
        "Hasel": [6, 5, 0],
        "Roggen": [1, 1, 0]
    }
}
```

Die Werte im Index stehen für heute, morgen und übermorgen (Stufe 0–6). Bei einem Fehler beim Abruf wird `[]` zurückgegeben.

### 9. Versionshistorie

v4.1.20261205

* _NEU_: Ton der Push-Nachricht einstellbar
* _NEU_: Optionaler Meldungsschlüssel (Meldung wird aktualisiert und bei Unterschreiten der Stufe entfernt)
* _NEU_: Fehlerstatus bei fehlgeschlagenem Abruf, die zuletzt bekannten Daten bleiben erhalten, erneuter Versuch nach einer Stunde
* _NEU_: Daten werden direkt nach dem Speichern bzw. Systemstart geladen (ohne Meldungen)
* _NEU_: Kachel überarbeitet (Theme-Farben, Bedienelemente wie Symcon, Größenstufen, Hinweis ohne Daten, optionale Fußzeile mit Aktualisierungszeit)
* _FIX_: Tägliche Aktualisierung lief erst am Folgetag, wenn vor 11:15 Uhr gespeichert wurde
* _FIX_: Pollenflugkalender werden nur noch einmalig geladen statt bei jedem Speichern und Systemstart
* _FIX_: Kein Absturz mehr, wenn DWD oder Pollenstiftung nicht erreichbar sind
* _FIX_: Meldungen werden nicht mehr beim Wechsel von Bundesland/Region versendet
* _FIX_: Werte aus der Visualisierung werden geprüft
* _FIX_: Ausrichtung der Kachel wird pro Instanz gespeichert
* _FIX_: Tageshinweis und Legende übersetzt (Pollennamen jetzt z.B. „Gräser“ statt „Graeser“)
* _FIX_: Formular, Übersetzungen und Dokumentation vereinheitlicht

v4.0.20260309

* _FIX_: HTML optimiert (weniger Platzbedarf)
* _FIX_: Fehler in Tageslabel gefixt
* _FIX_: Legende wird wieder mit ausgeliefert (neues Format)
* _FIX_: Rechtschreibfehler korriegiert

v4.0.20260208

* _NEU_: Umstellung auf IPSModuleStrict
* _NEU_: Umstellung von Profilen auf Darstellungen
* _NEU_: Modulversion wird in Quellcodesektion angezeigt
* _NEU_: Projektumstrukturierung hin zu einer globalen CI/CD-Pipeline
* _NEU_: Kompatibilität auf IPS 8.1 hoch gesetzt
* _NEU_: Direkte Unterstützung der TileVisu, keine HTML-Boxen mehr
* _NEU_: Senden von Nachrichten ab definiertem Gefahrenindex
* _NEU_: Version der Pollenflugkalender nachgezogen und als echtes Bild(Medien) realisiert
* _FIX_: Gefahrenindex wird jetzt korrekt abgebildet, konnte unter gewissen Umständen um eins zu niedrig gewesen sein
* _FIX_: Übersetzungen vollständig nachgezogen
* _FIX_: Bibliotheksfunktionen angeglichen

v3.0.20221007

* _NEU_: Örtliche und zeitliche Einstellungen per Webfront ermöglicht
* _FIX_: Vereinheitlichungen des Konfigurationsformulars
* _FIX_: Libs nachgezogen

v2.0.20210227

* _NEU_: Gefahrenindex kann als JSON Objekt abgerufen werden.
* _NEU_: Tabellarische Ausgabe kann mittels CSS angepasst werden.
* _FIX_: Gefahrenindex wird jetzt immer alphabetisch sortiert dargestellt.
* _FIX_: Vereinheitlichungen des Konfigurationsformulars
* _FIX_: Vereinheitlichungen der Libs

v1.0.20190821

* _NEU_: Initialversion (Migration vom Script _Online.Pollination.ips.php_ v1.2.20181012).

## Danksagung

Die verwendeten Icons sind vom Autor "Freepik" von www.flaticon.com (Icon made by Freepik from <https://www.flaticon.com>).  
Vielen Dank für die hervorragende und tolle Arbeit! Thanks!

## Entwickler

Seit nunmehr über 10 Jahren fasziniert mich das Thema Haussteuerung. In den letzten Jahren betätige ich mich auch intensiv in der Symcon Community und steuere dort verschiedenste Skript und Module bei. Ihr findet mich dort unter dem Namen @pitti ;-)

[![GitHub](https://img.shields.io/badge/GitHub-@wilkware-181717.svg?style=for-the-badge&logo=github)](https://wilkware.github.io/)

## Spenden

Die Software ist für die nicht kommerzielle Nutzung kostenlos, über eine Spende bei Gefallen des Moduls würde ich mich freuen.

[![PayPal](https://img.shields.io/badge/PayPal-spenden-00457C.svg?style=for-the-badge&logo=paypal)](https://www.paypal.com/cgi-bin/webscr?cmd=_s-xclick&hosted_button_id=8816166)

## Lizenz

Namensnennung - Nicht-kommerziell - Weitergabe unter gleichen Bedingungen 4.0 International

[![Licence](https://img.shields.io/badge/License-CC_BY--NC--SA_4.0-EF9421.svg?style=for-the-badge&logo=creativecommons)](https://creativecommons.org/licenses/by-nc-sa/4.0/)
