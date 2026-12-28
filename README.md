# LoxBerry-Plugin WOLF ISM NG

Nimmt die Daten des Wolf-Schnittstellenmoduls **ISM8** entgegen, übersetzt die
KNX-Telegramme in lesbare Werte und reicht sie an den Loxone Miniserver weiter —
per MQTT oder, auf dem alten Weg, per UDP. In der Gegenrichtung nimmt es
Schreibbefehle des Miniservers entgegen.
Auf Wunsch sagt es eine Störung der Heizung und einen Ausfall (Dienst oder
ISM8 länger als 15 Minuten weg) an – über die gemeinsame Sprachausgabe der
Plugins dieses Hauses an den Loxone Music Server, MusicServer4Home, eine
eigene Adressvorlage, Alexa-NG oder Google-Lautsprecher (seit 3.1.8, ab Werk
aus; Adresse und Vorlage nur im Heimnetz, die Sprechtoken in keiner Sicherung).

## Neu in 3.1.32

- **Behoben – Ausfall nach einer Pause sofort gemeldet:** War das ISM8 gerade getrennt, als der LoxBerry oder das Plugin ausgeschaltet wurde, zählte die ganze Zeit bis zum Wiedereinschalten als Ausfall. Die Ansage „Die Verbindung ist seit mindestens 60 Minuten unterbrochen“ und die Meldung an SignalBot kamen dann schon beim ersten Durchgang, bevor sich das ISM8 überhaupt wieder verbinden konnte. Jetzt zählen nur die 15 Minuten, in denen das Plugin wirklich nachgesehen hat; nach dem ersten Neustart des Dienstes während der Trennung beginnen sie einmal neu.
- **Ansagen und SignalBot:** Steht dieselbe Meldung mehrfach in der Warteliste, geht sie nur einmal hinaus. Was während einer laufenden Ansage dazukommt, geht gleich danach hinaus und bleibt nicht liegen. Tritt dieselbe Störung nach einer Entwarnung bald wieder ein und hält an, kommt die zweite Meldung, sobald die eingestellte Sperre („Dieselbe Meldung frühestens wieder nach“) vorbei ist; bisher blieb sie aus. Wird eine Meldung eingeschaltet, während die Störung schon besteht, kommt sie nach der üblichen Wartezeit einmal; bisher blieb sie aus. Wer die Ansage ausschaltet, während eine Meldung noch auf das Ende der Sperre wartet, bekommt sie über SignalBot, sofern das eingeschaltet ist.
- **Behoben – dieselbe Störung jede Stunde gemeldet:** Ließ sich der Datenordner nicht beschreiben, etwa weil die Speicherkarte voll war, meldete das Plugin eine anhaltende Störung der Heizung jede Stunde neu. Jetzt kommt sie einmal.
- **Behoben – Störung nach dem Wiedereinschalten verschwiegen:** War eine Störung oder ein Ausfall gemeldet und wurde das Plugin danach ausgeschaltet, kam eine neue Störung, die beim Einschalten schon bestand, nicht mehr als Meldung. Jetzt wird sie gemeldet.
- **Behoben – Störung eines zweiten Geräts verschwiegen:** War schon ein Gerät der Heizung gestört und fiel kurz danach ein weiteres aus, etwa das zweite Heizgerät oder ein Mischermodul, kam dafür keine Meldung. Jetzt wird jedes Gerät für sich gemeldet, mit eigener Sperre.
- **Volle oder gesperrte Speicherkarte:** War der Datenträger voll, ging der gespeicherte Stand der Heizung verloren, und das Plugin meldete zu Unrecht einen Ausfall der Verbindung; bei gesperrtem Datenordner blieb eine neue Störung unbemerkt. Jetzt bleibt der Stand erhalten, neue Störungen werden gemeldet, und der Healthcheck nennt den Datenordner als Grund.
- **SignalBot ohne Broker:** Ist der MQTT-Broker gerade nicht erreichbar, holt das Plugin die Meldung nach, sobald er wieder da ist. Bisher ging sie verloren.

## Neu in 3.1.31

- **Neu – Zustand im Healthcheck des LoxBerry:** Das Plugin meldet dem LoxBerry selbst, ob es arbeitet. Geprüft wird: ob der Dienst läuft, ob das ISM8 verbunden ist, wie alt der letzte Wert ist, ob die eingestellte Firmware zu den Telegrammen passt und, falls SG Ready eingeschaltet ist, ob Strompreise und Dimmsignal vorliegen. Zu sehen ist das in LoxBerry unter *Healthcheck*.
- Fehlt in der `general.json` die Angabe, ob das MQTT-Gateway von selbst startet (LoxBerry 3.0), gilt es jetzt wie bei LoxBerry selbst als eingeschaltet. Bisher meldete das Plugin dort zu Unrecht, das Gateway sei aus.
- Fehlt die Einstellungsdatei oder ist sie leer oder beschädigt, etwa nach einem Stromausfall, holt das Öffnen der Plugin-Seite die Einstellungen aus der Zweitschrift zurück und sagt es. Bisher zeigte die Seite dann die Werkseinstellungen, und das nächste Speichern überschrieb damit auch die Zweitschrift. Auch eine abgeschnittene Datei wird erkannt, und eine Aktualisierung übernimmt sie nicht mehr in die Zweitschrift.
- Auch die Einstellungen der Sprachausgabe, der Meldungen an SignalBot und des Schaubilds (`wolf_ansage.json`) haben jetzt eine Zweitschrift. Sie gingen bisher verloren, wenn `wolf_ism8i.conf` bei einer Aktualisierung leer oder beschädigt war.
- Bricht eine Aktualisierung ab, liegen danach die mitgelieferten Werkseinstellungen im Konfigurationsordner. Das Plugin erkennt das jetzt und holt die eigenen Einstellungen aus der Zweitschrift zurück. Bisher galten dann die Werkseinstellungen.
- Wird eine abgebrochene Aktualisierung wiederholt, etwa nach einem Stromausfall, kommen Einstellungen und Daten auf den Stand davor zurück.
- Springt die Uhr des LoxBerry während einer Aktualisierung zurück, ruht der Hintergrundlauf trotzdem bis zu ihrem Ende. Bisher konnte er mitten in der Aktualisierung anlaufen.

## Neu in 3.1.30

- **Neuer Reiter „Schaubild“:** Er zeigt die gemeldeten Temperaturen mit ihren Sollwerten, je Heizkreis Programm, Sollwertkorrektur und Warmwasser und darunter den Strompreis mit den geplanten Ladefenstern. Die Werte der Heizkreise lassen sich dort erst schreiben, wenn „Regler im Schaubild dürfen schalten“ angehakt ist (ab Werk aus); der Probelauf zeigt vorher, was gesendet würde, und darunter stehen die letzten 20 Befehle.
- Beschriftungen sind mit ihrem Eingabefeld verbunden: Ein Klick auf den Text setzt den Cursor in das Feld, und ein Vorleseprogramm nennt es.
- Kommt ein Eingabewert als Liste statt als Text, antwortet das Plugin mit „400“ und einer Erklärung statt mit einer PHP-Meldung.
- Reiter *Test*: Ist ein Eintrag der Sprachausgabe ungültig, nennt die Prüfzeile ihn samt Grund. Bisher stand dort nur, dass die Ansage aus ist.

## Neu in 3.1.29

- Gemeinsames Sprachmodul 1.5.1 (Beitrag von Liver64, AWM-Abfuhr PR #4): Ist das Plugin Sonos4Lox auf demselben LoxBerry installiert und sind dort Zonen eingerichtet, wird die Sonos-Zone (Sprachausgabe und weitere Ausgabeziele) aus einer Liste gewählt statt von Hand eingetippt. Ohne Sonos4Lox bleibt das Eingabefeld. Ein gespeicherter Zonenname, den Sonos4Lox nicht mehr kennt, bleibt erhalten und wählbar.
- Interne Verweise in Kommentaren vereinheitlicht; am Verhalten ändert sich nichts.
- In der Oberfläche fehlte an einzelnen Stellen das Leerzeichen zwischen zwei Angaben, weil PHP den Zeilenumbruch hinter `?>` verschluckt (etwa „Zustandaus“ statt „Zustand aus“); berichtigt.

## Neu in 3.1.27

- **Themen-Präfix auf einem gemeinsamen Bereich (Entscheidung des Hausherrn 23.11.2026 „Nur gemeinsame Bereiche“):** Ein MQTT-Präfix, das einer der gemeinsamen Bereiche unter `haus/` ist oder darin beginnt (`haus/<bereich>` bzw. `haus/<bereich>/…` für abfahrt, abfuhr, alarm, ansage, anwesenheit, energie, fahrzeug, kalender, klima, pv, raumklima, sonne, speicher, strompreis, szene, tag, tuer, usv, wetter), weisen Speichern im Reiter *MQTT* und das Zurückspielen einer Sicherung jetzt mit Namen ab: Dort liefern die Plugins einander Zustände ohne eigenes Präfix. `haus` allein und andere Präfixe unter `haus/` (etwa `haus/fenster`) bleiben erlaubt; Groß und Klein zählen wie bei MQTT. Ist ein solches Präfix schon gespeichert, ändert sich am Betrieb nichts – das Plugin sendet weiter darunter, nennt es einmal im Protokoll, und der Reiter *Test* zeigt die Zeile „Liegt das Themen-Präfix außerhalb der gemeinsamen Bereiche unter haus/?“ rot. Liste und Texte kommen aus dem gemeinsamen Modul `haus_bereiche.php` (in diesem Plugin lässt das Muster keinen Schrägstrich zu, ein solches Präfix ist also schon bisher weder einzugeben noch zu senden).
- **Statusmeldungen an SignalBot (Auftrag des Hausherrn 23.11.2026):** Im Reiter *Einstellungen* steht unter den Sprachansagen der neue Block „Meldungen an SignalBot“, ab Werk aus. Eingeschaltet schickt das Plugin dieselben Anlässe, die es ansagen kann – je Anlass eigener Haken, auch ohne eingerichtete Ansage – als Nachricht über MQTT an das Plugin SignalBot (Thema `haus/meldung/<ordner>`, nie retained; SignalBot ab 0.9.44 mit „Meldungen unter haus/meldung annehmen“ und diesem Ordner unter „Meldungen anderer Plugins annehmen von“). Dieselbe Meldung frühestens wieder nach der eingestellten Sperre (Vorgabe 60 Minuten), „wieder da“ nur nach einer gemeldeten Störung, höchstens 10 Nachrichten je Stunde, darüber eine Sammelzeile; die Nachtruhe stellt SignalBot. Ein Text, der wie ein Zugangsdatum aussieht, geht nicht hinaus. Der Knopf „Testmeldung senden“ prüft den Weg mit Quittung, die Zeile darunter nennt die letzte. Gemeinsames Modul `meldung.php`, Texte im Abschnitt `[SIGNALMELDUNG]`.
- Gemeinsames Sicherungsmodul auf 1.3.0 nachgezogen (Einheitlichkeit, wie in der Welle Lade-Beanstandungen); am Verhalten von „Einstellungen sichern“ und „Einstellungen zurückspielen“ ändert sich nichts.

## Neu in 3.1.26

- Gemeinsames Sprachmodul 1.5.0 (Entscheidung des Hausherrn 22.11.2026): Die Nachtruhe der Ansagen kann an Nicht-Schultagen (Samstag, Sonntag, Feiertage, Ferien) später enden. Neues Feld „Nachtruhe an Nicht-Schultagen bis“ bei „Wann gesprochen wird“, ab Werk leer: Dann gilt die Zeit, die im Plugin Ferien und Feiertage eingestellt ist (MQTT-Thema `haus/ansage/nachtruhe_frei_bis`); ohne sie endet die Nachtruhe wie an Schultagen. Ob heute ein Schultag ist, sagt `haus/kalender/heute/frei` (nur bei `haus/kalender/datum` = heute); ohne diese Aussage zählen nur Samstag und Sonntag. Dringende Ansagen übergehen die Nachtruhe wie bisher. Ohne Vorgabe und ohne eigene Zeit ändert sich nichts.
- Reiter Test: neue Zeile zum Ende der Nachtruhe an Nicht-Schultagen (Quelle der Zeit, Art des heutigen Tages).
- Nach einer Beanstandung zeigt das Formular auch das neue Feld mit dem eingegebenen Wert wieder an.

## Neu in 3.1.25

- Die Kopfzeile zeigt jetzt die installierte Fassung, einheitlich in allen Plugins.

## Neu in 3.1.24

- **Neu – Prüfzeilen „Rechte der Konfiguration“ im Reiter Test:** Zwei Zeilen fragen, ob `wolf_ism8i.conf` und ihre Zweitschrift `<ordner>.backup.wolf_ism8i.conf` die Rechte 0600 tragen (seit 3.1.23 die Vorgabe). Gemessen werden die Rechte der echten Datei. Tragen sie etwas anderes, wird die Zeile rot und nennt die gefundenen Rechte und die Abhilfe (Speichern im Reiter Einstellungen schreibt beide Dateien mit 0600 neu). Fehlt eine Datei oder ist der LoxBerry-Ordner nicht bekannt, steht dort ein Strich mit eigener Aussage, kein Haken. Gemessen auf dem Arbeitsrechner (WSL, PHP 8.3) an sieben Fällen (0600, 0644, 0640, 4600, Datei fehlt, Zweitschrift fehlt, ohne LoxBerry-Ordner); am Gerät nicht gemessen.

## Neu in 3.1.23

- **Geändert – gemeinsame Abfrage der Upgrade-Marke:** Beide Takte (Minutentakt, Takt alle fünf Minuten) ruhen während einer Aktualisierung jetzt mit dem gemeinsamen Block statt mit der eigenen Abfrage. Für den Wächter (Takt alle fünf Minuten): eine Marke bis 300 s in der Zukunft galt bisher; jetzt gilt sie nicht. Ist die Marke eine Stunde oder älter, liegt sie in der Zukunft oder enthält sie keine Unixzeit, gilt sie nicht, damit eine abgebrochene Aktualisierung den Takt nicht dauerhaft stilllegt. Alle Plugins dieser Reihe fragen die Marke mit demselben Block ab. Es wirkt schon beim Update auf diese Fassung, denn der Installer legt die Takte der neuen Fassung vor der Lücke an, und das `preupgrade.sh` der neuen Fassung legt die Marke an. Gemessen in einer Nachstellung des Update-Ablaufs auf dem Arbeitsrechner (WSL); am Gerät nicht gemessen.
- **Geändert – Befehlsbrücke 1.0.3:** Während einer Aktualisierung legen Wächter und Start der Befehlsbrücke nichts mehr an. Bis 1.0.2 entstanden in der Lücke `befehle/`, die Optionsdateien und die Sperrdatei, bevor die Marke den Start abwies. Gemessen in einer Nachstellung auf dem Arbeitsrechner (WSL); am Gerät nicht gemessen.
- **Gemeinsames Sprachmodul 1.4.4:** Das Modul bringt einen gemeinsamen Weg mit, die Einstellungen der Sprachausgabe in der Konfiguration zu prüfen: unbekannte Einträge verwerfen, jeden ungültigen Eintrag einzeln nennen und alles mit denselben Sätzen melden. Dieses Plugin ruft diesen Weg nicht auf; an seinem Verhalten ändert sich dadurch nichts. Gemessen auf dem Arbeitsrechner: Abschrift byte-gleich mit der Stammfassung 1.4.4, Abschnitt [ANSAGE] der Sprachdateien um die drei Sätze dieses Wegs ergänzt und gleich der Textdatei 1.4.4 (317 Schlüssel), Syntax unter PHP 7.4 und 8.4; am Gerät nicht gemessen.
- **Geändert – Sprachdateien aufgeräumt:** Drei Sprachtexte der früheren eigenen Prüfung alter Textsicherungen sind entfallen; seit dem gemeinsamen Sicherungsmodul 1.2.11 prüft und meldet das Modul diese Dateien selbst. Wer eine wolf_ism8i.conf zurückspielt, liest den Hinweis auf die Umwandlung nur noch einmal, im Satz des Sicherungsmoduls; der eigene Satz sagt nur noch, dass die Sprachausgabe unverändert bleibt. Gemessen auf dem Arbeitsrechner: beide Sprachdateien unter PHP 7.4 und 8.4 gelesen, Prüfung der Sprachschlüssel und Platzhalter vorher und nachher gleich; am Gerät nicht gemessen.
- **Geändert – Rechte der Konfiguration 0600:** `wolf_ism8i.conf` und ihre Zweitschrift `<ordner>.backup.wolf_ism8i.conf` tragen jetzt die Rechte 0600 wie die Konfigurationen der übrigen Plugins; bis 3.1.22 durfte jeder Benutzer sie lesen (0644). Das gilt beim Speichern in jedem Reiter, beim Vervollständigen im Fünfminutentakt, bei der Installation (die Datei aus dem Archiv kommt mit 0644 an), bei einer Aktualisierung (Zweitschrift, Sicherung, Zurückspielen) und wenn der Dienst eine fehlende Konfiguration anlegt. Alle Leser und Schreiber laufen als Benutzer `loxberry`. Gemessen in einer Nachstellung auf dem Arbeitsrechner (WSL); am Gerät nicht gemessen; das Anlegen durch den Dienst nur auf Syntax geprüft.

## Neu in 3.1.22

- **Verhalten geändert – Einstellungen sichern und zurückspielen über das gemeinsame Sicherungsmodul 1.2.11:** Beide Knöpfe im Reiter Einstellungen verhalten sich jetzt wie in den übrigen Plugins dieser Reihe.
  - Die Sicherung ist jetzt eine JSON-Datei (`wolf_ism_ng_einstellungen.json`) mit einem lesbaren Kopf: Kennzeichen `LoxBerry-Plugin-WOLF-ISM-NG`, Fassung, Zeitpunkt und Hinweis. Inhalt wie bisher: alle Einstellungen aus `wolf_ism8i.conf` und die Sprachausgabe (Anlässe, Ausgabeart, Regeln), keine Sprechtoken.
  - Alte Textsicherungen der Fassungen 3.0.9 bis 3.1.21 werden weiter angenommen; die Meldung sagt dann, dass eine ältere Sicherung dieses Plugins erkannt wurde. Erkannt wird eine Textsicherung an ihrer ersten Zeile „# Wolf ISM8 - Sicherung der Einstellungen“. Ein Hinweis sagt danach, dass sie umgewandelt wurde, wie in Kodi NG und Smartmeter classic.
  - Wie bis 3.1.21 lässt sich auch die Konfigurationsdatei `wolf_ism8i.conf` selbst zurückspielen, ebenso ihre Zweitschrift `<ordner>.backup.wolf_ism8i.conf`. Erkannt wird sie an der Zeile „# Konfiguration des Wolf-ISM8-Servers.“ in ihrem Kommentarkopf, die jede Fassung seit 3.0.8 schreibt. Sie wird vorher umgewandelt und gelesen wie eine Textsicherung; ein Hinweis sagt es. Die Sprachausgabe steht nicht in dieser Datei und bleibt, wie sie ist. Jede andere Textdatei wird als „keine lesbare Sicherung“ abgewiesen.
  - Die umgewandelte Form trägt kein Kennzeichen, sondern den Kopf `_aus_textsicherung` mit der erkannten Kopfzeile; was sich nicht lesen ließ, steht mit Namen und Grund im Kopf `_text_mangel`. Kodi NG und Smartmeter classic verwenden seit ihren Fassungen 1.2.29 und 2.8.23 dieselbe Form.
  - Dass eine Textsicherung umgewandelt wurde, sagt nach dem Zurückspielen ein Satz des gemeinsamen Sicherungsmoduls, in Kodi NG, Smartmeter classic und WOLF ISM NG wortgleich. Was sich darin nicht lesen ließ, tragen alle drei mit denselben Kennungen in `_text_mangel` ein (`ZEILE`, `DOPPELT`, `KOPF`, `WERT`, `ABSCHNITT`), und das Modul weist die Datei wie bisher ab, mit denselben Sätzen und mit dem Namen der Stelle, nie mit einem Wert. Für eine `wolf_ism8i.conf` sagt ein eigener Satz dieses Plugins zusätzlich, dass die Sprachausgabe nicht darin steht.
  - „Zurückspielen“ wirkt nur, wenn der Haken „Ja, die geltenden Einstellungen durch die Sicherung ersetzen“ unmittelbar vor dem Knopf gesetzt ist; ohne ihn wird die Datei nicht gelesen und nichts geändert.
  - Eine Einstellung in der Datei, die diese Fassung nicht kennt, wird verworfen und mit ihrem Namen genannt; die übrigen werden trotzdem zurückgespielt. Bis 3.1.21 wurde die ganze Datei abgewiesen.
  - Ein leerer Wert in der Datei überschreibt keinen gespeicherten; der bisherige Wert bleibt und wird genannt.
  - Eine Einstellung, die eine ältere Sicherung noch nicht kannte, behält jetzt ihren geltenden Wert und wird genannt. Bis 3.1.21 bekam sie den Wert, den auch eine Aktualisierung einträgt. Wie bisher gilt für eine Sicherung bis 3.1.11 der alte Schreibweg über das Zustandsthema weiter (`mqtt_zustand_schreiben` = 1), und eine Sicherung, der eine Einstellung fehlt, die ihre Fassung schon schrieb, wird abgewiesen.
  - Wie bisher ändert eine Datei mit einem ungültigen Wert, einem doppelten Schlüssel, einer unlesbaren Zeile oder einem Sprechtoken gar nichts, und alle Beanstandungen werden genannt – jetzt mit dem Namen der Einstellung, nicht mehr mit ihrem Wert.
  - Einträge der geltenden Konfiguration, die diese Fassung nicht kennt (etwa aus einer Bearbeitung von Hand), fallen beim Zurückspielen weg und werden mit ihrem Namen genannt. Bisher fielen sie beim nächsten Speichern still weg.
  - Die Datei darf bis 256 KB groß sein (bisher 64 kB). Eine Datei, die ein Editor mit einer unsichtbaren Markierung am Anfang (UTF-8-BOM) gespeichert hat, wird gelesen wie ohne sie.
- **Zweitschrift bei jedem Speichern:** Jedes Speichern der Einstellungen – in jedem Reiter, beim Zurückspielen und beim Vervollständigen im Fünfminutentakt – legt die Zweitschrift `<ordner>.backup.wolf_ism8i.conf` neben dem Konfigurationsordner neu ab, byte-gleich mit der Konfiguration und mit denselben Rechten (0644). Bisher entstand sie nur bei einer Aktualisierung; ging die Konfiguration später verloren, fehlte alles, was seit der letzten Aktualisierung gespeichert worden war.
- **Rechte der Zweitschrift einheitlich:** Auch die Zweitschriften, die eine Aktualisierung anlegt (`preupgrade.sh`), tragen jetzt die Rechte ihres Originals; bisher bekamen sie immer 0600. Wird die Konfiguration bei der Installation aus der Zweitschrift wiederhergestellt (`postinstall.sh`), bekommen Konfiguration und Zweitschrift 0644 wie beim Speichern; bisher übertrug die Kopie die 0600 der Zweitschrift auf die Konfiguration. Die Konfiguration enthält weder Zugangsdaten noch ein Token, und alle Leser laufen als Benutzer `loxberry`.
- **Knopf „Dokumentation“:** `plugin.cfg` nennt jetzt `WEBSITE=` mit diesem Repository; LoxBerry übernimmt die Adresse bei der Installation und zeigt sie in der Plugin-Verwaltung als Knopf.
- Gemessen auf dem Arbeitsrechner unter PHP 7.4 und 8.4: mit dem Prüfstand, der über einen Webserver die echten Knöpfe drückt, und mit den Textsicherungen aller 25 Fassungen 3.0.9 bis 3.1.21, erzeugt über deren eigenen Knopf und über den Knopf dieser Fassung zurückgespielt. Am Gerät nicht gemessen; die Linie ist dort nicht installiert. Die Dateirechte der Zweitschrift sind unter Windows nicht messbar.

## Neu in 3.1.21

- **Einstellungen zurückspielen weist eine unvollständige Sicherung ab.** Bisher wurde eine Sicherung angenommen, auch wenn ihr Einstellungen fehlten; was fehlte, fiel still auf die Werkseinstellung zurück. Gemessen: eine Sicherung ohne die Zeile `praefix` wurde bei einem eingestellten Präfix `heizung` angenommen, danach galt `wolf_ng`, und mit dem Präfix wanderten alle MQTT-Themen. Jetzt nennt die Meldung die fehlenden Einstellungen, und es wird nichts geändert.
- **Sicherungen früherer Fassungen bleiben zurückspielbar.** Das Plugin erkennt an den Einstellungen einer Sicherung, aus welcher Fassung sie stammt (seit 3.0.8, 3.0.9, 3.1.0, 3.1.5 oder 3.1.12). Was diese Fassung noch nicht kannte, kommt mit dem Wert hinzu, den auch eine Aktualisierung einträgt, und die Meldung nennt jede dieser Einstellungen mit ihrem Wert. Fehlt dagegen eine Einstellung, die die Fassung der Sicherung schon schrieb, wird die Datei abgewiesen. Die Störcodetabelle gilt dabei nie als fehlend: ihr Vorgabewert ist „keine Tabelle“.
- Eine Meldung während einer Aktualisierung stand mit Umschrift da („Waehrend“); berichtigt.
- Gemessen ist das mit einem Prüfstand unter PHP 7.4, 8.4 und 8.5 auf dem Arbeitsrechner (gültig, halb gültig, fremd, unvollständig, eine Sicherung im Format 3.0.9 und eine ohne `praefix`, `herzschlag` und `abgleich_takt`, wie sie 3.0.8 nach dem Quelltextkommentar schrieb; eine echte Sicherung aus 3.0.8 lag nicht vor), nicht am Gerät; die Linie ist dort nicht installiert.

## Neu in 3.1.20

- **Konfiguration wird vervollständigt:** Fehlen in `wolf_ism8i.conf` Einstellungen, die eine neuere Fassung mitbringt, trägt der Fünfminutentakt (`cron/cron.05min` über `bin/wi_vervollstaendigen.php`) sie jetzt einmal mit ihrer Vorgabe in die Datei ein. Das Protokoll des Dienstes nennt die ergänzten Namen in einer Zeile, nie die Werte. Bisher ergänzte das Plugin fehlende Einstellungen nur beim Lesen; in die Datei kamen sie erst beim nächsten Speichern im Formular. Eine Datei, die der Dienst selbst angelegt hat, trägt 15 der 33 Einstellungen; dort kommen 18 hinzu (Störcodetabelle, SG-Ready und Paragraph 14a, die beiden Haken der Befehlsbrücke), alle mit den Werten, die das Plugin bisher ohnehin angenommen hat. Am Verhalten ändert sich nichts.
- Die vorhandenen Zeilen bleiben, wie sie sind: Kommentare, Groß- und Kleinschreibung, leere Werte, unbekannte Schlüssel und das Zeilenende. Die fehlenden Zeilen werden nur angehängt, geschrieben wird nur, wenn etwas fehlt. Angefasst wird nur eine Datei mit einer Zeile `enable 0` oder `enable 1`, nie während einer Aktualisierung und nie aus einem ausgepackten Archiv. Der Takt ruft das auch bei ausgeschaltetem Server auf, als Benutzer `loxberry`. Gemessen ist das im Prüfstand unter PHP 7.4 und 8.4 auf dem Arbeitsrechner, nicht am Gerät; die Linie ist dort nicht installiert. Nicht gemessen sind die Dateirechte nach dem Schreiben (unter Windows nicht messbar) und der Aufruf über `su loxberry`.

## Neu in 3.1.19

- Gemeinsames Sprachmodul 1.4.3: Als LoxBerry-Wurzel aus `LBHOMEDIR` gilt für die Sprachausgabe nur noch ein Ordner mit `config/plugins`, `data/plugins` und `config/system/general.json`; bis 1.4.2 genügte `config/system`, und ein Prüfstand oder Rest mit diesem Ordner wurde wie ein LoxBerry gelesen. Auf einem LoxBerry ändert sich nichts.

## Neu in 3.1.18

- Gemeinsames Sprachmodul 1.4.2: Wird eine Ansage bewusst nicht gesprochen (gerade eben schon gesagt, gesperrt oder Ruhezeit), steht das im Protokoll jetzt so – und nicht mehr als Fehler.

## Neu in 3.1.17

- **Update:** Scheitert die Sicherung oder die Marke, bricht das Update ab und die bisherige Fassung bleibt.
- **Sprechtoken:** Ein von Hand eingetragenes Alexa- oder Google-Token wird nicht mehr vom Token des Nachbar-Plugins überschrieben.
- **Formular:** Tafel- und HomePod-Felder gehören jetzt zu den Feldern, die eine Beanstandung im Formular mitführt und markiert. Ein beanstandeter Tafel- oder HomePod-Name bleibt zur Korrektur im Feld stehen.

## Neu in 3.1.16

- Vor einem Download wird jeder offene Ausgabepuffer geleert: PHP-Warnungen oder Reste landen nicht mehr in der heruntergeladenen Datei.

## Neu in 3.1.15

* **Ansagen auch auf den offenen Dashboard-Tafeln, ab Werk an.** Mit Dashboard ab 0.9.40 und einer offenen Tafel kommt jede Ansage dieses Plugins auch dort an: Gong, Sprache und der Text groß. Ohne Dashboard oder ohne offene Tafel wird das Ziel ohne Fehler übergangen. Ausschalten: Reiter *Einstellungen*, Haken „Auch auf offenen Dashboard-Tafeln ansagen“; ein gespeichertes Aus bleibt. Es gelten dieselben Regeln wie für die Lautsprecher.
* **Gemeinsame Sprachausgabe 1.4.0.** Einstellungen und ein gespeichertes Aus bleiben, wie sie sind; am Gerät ist nichts einzurichten.

## Neu in 3.1.14

**Ab dieser Fassung sind die Sprachansagen ab Werk an, auch nach einem Update, wenn Sie die Ausgabeart nie gespeichert haben.** Eine gespeicherte Einstellung bleibt, wie sie ist, auch „aus“. **Ausschalten:** Reiter *Einstellungen*, Abschnitt Sprachausgabe, Ausgabeart **„aus“** wählen und speichern; das bleibt auch nach jedem weiteren Update aus.

* **Was angesagt wird:** Störung der Heizung (dringend, also auch nachts) und Ausfall von Dienst oder ISM8, jeder Anlass mit eigenem Haken.
* **Wohin:** ab Werk zugleich Loxone Music Server (braucht seine Adresse), Google-Lautsprecher über Chromecast4lox (braucht dort ein Standardgerät oder hier den Namen) und Amazon Echo über Alexa-NG. Ein Ziel, das nicht bereitsteht, wird ohne Fehler übergangen; der Reiter *Test* sagt, was ihm fehlt. Das Sprechtoken der beiden Plugins müssen Sie nicht abschreiben: Es wird übernommen, in der Konfiguration gespeichert und nachgezogen; ein von Hand eingetragenes bleibt.
* **Wann nicht:** Nachtruhe 22 bis 7 Uhr (einstellbar, wird nicht nachgeholt; Dringendes spricht trotzdem), dieselbe Ansage höchstens einmal in 30 Minuten (einstellbar) und solange Loxone das retained MQTT-Thema `haus/ansage/ruhe` auf 1 setzt (das gilt auch für Dringendes). Die Testansage im Reiter *Test* spricht immer.
* **Der Minutenlauf wartet nicht auf Lautsprecher:** Gesprochen wird in einem eigenen Vorgang.
* **Berichtigt:** Die Zeilen der Befehlsbrücke im Protokoll tragen das Wort „Befehlsbruecke“ nur noch einmal. Der Leser der Haus-Themen hat jetzt auch beim Lesen eines Pakets eine feste Frist.


## Neu in 3.1.13

Pflegefassung der Nachtwelle (29.10.2026): die gemeinsamen Module auf dem Hausstand. Werte, Themen und Befehle bleiben,
wie sie sind; neu sind mehrere Lautsprecher gleichzeitig für die Ansagen.

* **Befehlsbrücke 1.0.2** (bisher 1.0.0): die Vorlage der MQTT-Befehle hat Windows-Zeilenenden wie die Ausfuhren der
  Loxone Config; `stop` legt als root nichts mehr an, `befehle_start.log` wird gekappt, eine leere Uhr startet den
  Dienst nicht, der Befehlsordner ist nur für das Plugin lesbar (0700).
* **Gemeinsame Sprachausgabe 1.2.1** (bisher 1.1.2) und als Ausgabeart neu **Sonos4Lox** und **SonoX** (ab Werk nicht
  gewählt, ungemessen – kein Sonos im Haus). Das Formular zeigt Zone bzw. Raum, Lautstärke und (SonoX) Sprache; der
  Reiter Test prüft, ob das Plugin installiert ist und die Zone bzw. den Raum kennt. **SonoX schickt den Ansagetext an
  Google** (Sprachausgabe dort) und antwortet erst nach der Wiedergabe (bis 30 s).
* **Mehrere Lautsprecher gleichzeitig (Sprachmodul 1.2.1):** Unter der Ausgabeart (jetzt „Ziel 1“) nimmt die Tabelle
  *Weitere Ausgabeziele (gleichzeitig)* bis zu fünf weitere Ziele auf – etwa Google-Lautsprecher (Chromecast 4 Lox NG)
  in einem Raum und Amazon Echo (Alexa-NG) in einem anderen neben dem Loxone Music Server. Die Ansage geht an alle
  eingeschalteten Ziele zugleich (eine Ansage dauert so lange wie das langsamste Ziel, höchstens 10 s, mit Sonos 30 s);
  scheitert eines, sprechen die anderen. Protokoll und Reiter Test nennen jedes Ziel, im Reiter Test gibt es je Ziel
  eine Testansage. Die bestehende Einstellung ist unverändert Ziel 1; ohne weitere Ziele verhält sich alles wie in
  3.1.12. Antwort an Loxone, MQTT-Themen und Brückenbefehl `ansage` bleiben, wie sie sind.
* **Vor einem Zurückgehen** auf 3.1.12 oder älter die weiteren Ziele entfernen: ältere Fassungen kennen die Liste nicht
  und fielen beim Laden auf die Werkseinstellung der Sprachausgabe zurück.
* **Reiter Test:** *Testansage* spricht wie bisher an alle Ziele; die Knöpfe *Testansage an Ziel n* daneben sprechen
  den Testsatz nur an diesem Ziel.
* **Reiter Test, neue Zeile „Gateway V2: sind alle Datenpunkte der Hakenliste angehakt?“** Unter MQTT-Gateway V2
  liest das Plugin `config/system/subscriptions.json` und nennt jeden Datenpunkt der Hakenliste, der dort nicht
  angehakt ist, und jeden, bei dem „Noncached“ nicht stimmt. Unter Gateway V1 und bei ausgeschalteter
  MQTT-Veröffentlichung heißt die Zeile „trifft nicht zu“.
* **Hakenliste mit Spalte „Noncached“:** `status/ok` und `status/befehle` brauchen „Noncached“ – sonst reicht Gateway V2 einen gleichbleibenden
  Wert nach einem Neustart des Miniservers nicht neu weiter. Wer schon angehakt hat, setzt dort den Haken nach.

## Neu in 3.1.12

Umstellung auf MQTT nach der Hausform (Gruppe 5): Werte in einfache Virtuelle Eingänge, Lebenszeichen in
Hausform, Befehle über die gemeinsame Befehlsbrücke.

* **Befehle über die Befehlsbrücke:** `publish wolf_ng/befehl/<gerät>/<datenpunkt> <wert>` an den UDP-Eingang
  des MQTT-Gateways, etwa `wolf_ng/befehl/direkter/heizkreis/warmwassersolltemperatur 48`. Die Brücke prüft Art
  und Bereich, legt gestaute Werte zusammen und gibt den Befehl an den Befehls-Port des Dienstes – dieselbe
  Prüfung wie Schreibprobe und SG-Modul (Bereiche, 60-s-Gleichwertsperre, ISM8-Verbindung). Quittung unter
  `…/befehl/<name>/quittung`, Lebenszeichen `wolf_ng/status/befehle`. Zwei Haken im Reiter MQTT, beide ab Werk
  aus: „Befehle über MQTT annehmen“ und „Heizung über MQTT stellen“. Die Brücke braucht das Paket
  `mosquitto-clients` (steht jetzt in `dpkg/apt`).
* **Alter Schreibweg hinter einem eigenen Haken:** `publish` auf das Thema des Istwerts (Ausgangsvorlage „Wolf
  ISM8 MQTT Befehle“) wirkt nur noch mit „Befehle über die Zustandsthemen annehmen (alter Weg)“. Ein Update von
  3.1.11 setzt ihn – bestehende Anlagen schalten weiter; bei einer Neuinstallation ist er aus.
* **Lebenszeichen in Hausform:** `status/zaehler`, `status/ok`, `status/ts` mit jedem Herzschlag, nie
  zurückbehalten. `zaehler`, `zeitstempel` und `online` bleiben für bestehende Anlagen.
* **Gateway V1:** `config/mqtt_subscriptions.cfg` mit `wolf_ng/#` wird mitgeliefert und dem Präfix nachgeführt
  (beim Speichern und alle fünf Minuten) – der Handschritt „Abo eintragen“ entfällt.
* **Reiter „Einbindung in Loxone“:** Namenstabelle mit Kopierknopf, Hakenliste für Gateway V2 (28 Haken),
  Befehlstabelle, „Vorlage MQTT-Befehle“; die Vorlagen „MQTT-Eingänge“ und „MQTT-Ausgänge“ sowie UDP/TCP
  zugeklappt unter „Bestehende Anlagen“. Die drei Musterseiten nutzen Virtuelle Eingänge und die Befehle am
  gemeinsamen Ausgang „LoxBerry MQTT-Gateway“; „Keine frischen Daten“ hängt an `status/ok` statt an `online`.
* Werte und Themen des Dienstes sind sonst unverändert; keine −1/−999 (der Dienst gibt nur weiter, was die
  Heizung meldet; ob ein Wert frisch ist, zeigt `status/ok`). Die Deinstallation hält die Brücke an und greift
  nicht mehr, wenn ein Plugin mit ähnlichem Namen deinstalliert wird. Gerendert unter PHP 7.4, 8.4 und 8.5,
  Brücke am Prüfstand; nicht an einer Heizung (keine WOLF-Heizung, kein ISM8 im Haus).

## Neu in 3.1.11

Einbindung in Loxone in Vollausstattung: drei Seiten aus dem
[LoxBerry-Plugins Musterprojekt](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt) – der gemeinsamen
Projektdatei mit allen Plugin-Seiten und Vorlagen – mit drei Bildern und je einer Schritt-für-Schritt-Anleitung
(„So übernehmen Sie diese Seite“). Sie ersetzen die Baustein-Liste B1–B15 im Reiter.

* **Seite „WOLF ISM NG“** (18 Zeilen): läuft es, meldet die Heizung eine Störung – gemeinsame Überwachung am
  Lebenszeichen `zaehler` (Analogwertvalidierung, Tmc 300 s) und an `online`, 600 s Bestätigung, eigene Meldung
  „Plugin gestört“; getrennt davon „Heizung gestört“ (Störung von Heizgerät oder Systembedienmodul, 60 s) mit
  Störcode; Betriebsart des Heizgeräts im Klartext.
* **Seite „WOLF ISM NG Werte“** (25 Zeilen): Kessel-, Soll-, Rücklauf-, Außen- und Raumtemperatur mit Spreizung,
  Brenner mit Leistung und Abgas, Warmwasser, Anlagendruck in bar mit Meldung „Anlagendruck niedrig“.
* **Seite „WOLF ISM NG Bedienung“** (19 Zeilen): Heizkreis- und Warmwasser-Programm über Radiotasten (nur die
  Werte, die die Heizung annimmt), Warmwasser-Solltemperatur und Sollwertkorrektur als Schieberegler, Rückmeldung,
  Anzeige des SG-Ready-Moduls.
* **Berichtigt – wer nach der bisherigen Liste gebaut hat, bitte ansehen:** zwischen ODER und Benachrichtigung
  fehlte eine Einschaltverzögerung (jede kurze Trennung des ISM8 meldete sofort); die Sammelstörung mischte
  „LoxBerry/ISM8 weg“ und „Heizung meldet Störung“ in eine Meldung. An der Analogwertvalidierung den Haken bei
  ‚En‘ im Eigenschaftsfenster entfernen – Config legt En negiert an, sonst prüft sie nie. Typnamen wie in Config
  (Status, Benachrichtigung, Radiotasten statt „Auswahlschalter“, Schieberegler statt „Analog-Sollwertgeber“).
* **Eingangsvorlage (MQTT) – nur bei einem Neuimport:** die Grenzen des Anlagendrucks reichen jetzt von −670 000
  bis 670 000 Pa (bisher ±10 000 Pa – Loxone machte aus jedem üblichen Druck 0). Wer die Vorlage schon importiert
  hat, setzt am Befehl `wolf_ng_Heizgerät_1_Anlagendruck` unter Validierung „Max“ auf 670000 – ein zweiter Import
  legt alle Eingänge doppelt an.
* **Ausgangsvorlagen (MQTT und TCP) – nur bei einem Neuimport:** ganzzahlige Befehle (Betriebsarten, Prozent,
  Zähler) schicken `<v.0>` statt `<v>`; der Behälter der MQTT-Ausgangsvorlage heißt „Wolf ISM8 MQTT Befehle“
  (bisher hießen beide MQTT-Behälter „Wolf ISM8 MQTT“). Wer schon importiert hat, ändert die Befehle von Hand –
  ein zweiter Import legt alle Befehle doppelt an.
* Vorlagen: der Kommentar des Behälters und der drei Lebenszeichen kommt aus der Sprachdatei, ohne Datum;
  Titel bleiben in jeder Sprache deutsch.
* Reiter Einbindung: Schritt 4 nennt den Weg in Loxone Config 17 (Peripherie → Virtuelle Eingänge bzw.
  Ausgänge → Vorlage importieren), Schritt 5 den Platzhalter `<v.0>`; Hilfe ebenso.
* Der Dienst, die Themen und die Absicherungen sind unverändert. Gerendert unter PHP 7.4, 8.4 und 8.5, Vorlagen
  gegen das Musterprojekt geprüft; nicht am Gerät (keine WOLF-Heizung, kein ISM8 im Haus).

## Neu in 3.1.10

Baustein-Liste in der Schreibweise des Leitungswerkzeugs, richtiger Baustein für das Lebenszeichen,
gemeinsame Sprachausgabe 1.1.2.

* **Lebenszeichen über die Analogwertvalidierung:** Die Liste nannte für #6 eine „Änderungsüberwachung“ –
  diesen Baustein gibt es in Loxone Config nicht. Jetzt: Analogwertvalidierung mit Tmc 300 s, Min 0, Max 999;
  den Zähler an V, an En eine Konstante 1. Ihr Ausgang error (in Config E) ist EIN, sobald der Zähler steht,
  und geht direkt ins ODER „Wolf Ausfall“. Das NICHT „Wolf schweigt“ entfällt; die Bausteine danach rücken
  eine Nummer vor (14 statt 15 Zeilen). Schritt 6 der Einbindung und die Beschreibung des Zählers sagen es ebenso.
* **Baustein-Liste (Reiter Einbindung in Loxone):** Die Spalte „Eingänge verbinden mit“ nennt die Quellen
  je Weg in fester Form: `MQTT-Weg: Ausgang von wolf_ng_online (#1). UDP-Weg: Ausgang von Online (#3)`,
  am Statusbaustein `V1 = …`, an der Analogwertvalidierung `V = …, En = Konstante 1`. Sonst gleiche
  Bausteine, gleiche Verbindungen.
* **In Loxone:** Wer die Ausfallerkennung nach der alten Liste gebaut hat, ersetzt den Baustein #6 durch die
  Analogwertvalidierung und legt ihren Ausgang error statt des NICHT an I1 des ODER.
* **Sprachausgabe 1.1.2:** gemeinsames Modul und Abschnitt [ANSAGE] mit 157 Sätzen. Den Satz zu einem
  unbekannten Eintrag im Block der Sprachausgabe bringt jetzt das Modul mit; die eigene Umlenkung ist
  gestrichen (gleicher Wortlaut). Dazu aus dem Modul: Zeichenzahl bei kaputtem UTF-8 in Zeichen, die
  Meldung „Port abgewiesen“ nennt das Feld nicht mehr doppelt.
* Gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 3.1.9

Kopf wie alle Hausplugins: Statusübersicht über den Reitern, Zusammenfassung oben im ersten Reiter.

* **Statusübersicht über den Reitern** als Tabelle: Server (mit PID), ISM8-Firmware und Zahl der Datenpunkte,
  Weg zu Loxone, Adresse des LoxBerry, Werte im Abbild und ihr Alter. Dieselben Werte standen bisher als
  eine Zeile in einem blauen Hinweiskasten.
* **Zusammenfassung** des Plugins in einem grünen Kasten oben im Reiter Einstellungen.
* Nur Oberfläche; gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Bitte zuerst lesen: Nutzungsbedingungen

Der Kern dieses Plugins — `bin/wolf_ism8i.pl` und `bin/wolf_server` — stammt
von **Dr. Mugur Dietrich** und steht unter den Bedingungen, die er selbst in
den Dateikopf geschrieben hat:

> Frei für den privaten und schulischen Einsatz.
> **Kommerziellen Einsatz nur nach vorhergehender Genehmigung!**

Das ist keine freie Lizenz im Sinne der OSI. Wer dieses Plugin gewerblich
einsetzen will, muss ihn vorher fragen (`m.i.dietrich@gmx.de`). Einzelheiten
und die vollständige Kette der Werke stehen in [LICENSE](LICENSE) und
[NOTICE](NOTICE).

Die Kette: **Dr. Mugur Dietrich** (Auswertungsmodul, 2017) → **Dominik
Holland** ([Gagi2k/LoxBerry-Plugin-WolfIsm8](https://github.com/Gagi2k/LoxBerry-Plugin-WolfIsm8),
Einbettung als LoxBerry-Plugin) → diese Fortführung.

## Version 3.1.8

Ansage bei Störung der Heizung und bei Ausfall, ab Werk aus (Entscheidung 36/40, gemeinsame Sprachausgabe 1.1.1 Stufe 2).
Gemessen unter PHP 7.4 und 8.5 gegen Attrappen (Music Server, Alexa-NG) und in WSL mit dem echten Dienst gegen eine
ISM8-Attrappe; nicht am Gerät, nicht an einem echten Lautsprecher, nicht an einer echten Heizung.

* **Neu: Ansage bei Störung und Ausfall (ab Werk aus).** Reiter Einstellungen, Abschnitt „Sprachausgabe“: Loxone
  Music Server, MusicServer4Home, eine eigene Adressvorlage, Alexa-NG oder Google-Lautsprecher (Chromecast 4 Lox NG).
  Zwei Anlässe mit eigenem Haken: Störung der Heizung (Datenpunkt „Störung“ wechselt auf An; mit gewählter
  Störcodetabelle samt Klartext des Störcodes) und Ausfall (Dienst oder ISM8 mindestens 15 Minuten weg).
* Jedes Ereignis einmal, bei Eintritt – nicht in jedem Takt. Ein Takt alle fünf Minuten (`bin/wolf_ansage.php` aus
  `cron/cron.05min`).
* Adresse des Music Servers und Adressvorlage nur im Heimnetz.
* Testansage per Knopf im Reiter Test; zwei Prüfzeilen dort.
* Die Sprechtoken stehen nie in der Seite, im Protokoll oder in einer Sicherung; eine Sicherungsdatei mit einem
  Sprechtoken wird abgewiesen. Sicherungen aus 3.1.6 lassen sich weiter zurückspielen.
* MQTT, UDP, die Werte in Loxone und der Dienst bleiben unverändert.

**In Loxone:** nichts zu tun; wer die Ansage will, schaltet sie im Reiter Einstellungen ein.

## Version 3.1.6

Baustein-Liste zum Nachbauen (Nachzug B: X-8, Hausregel A4).
Gemessen mit der gerenderten Oberfläche unter PHP 7.4 und 8.5 gegen die mitgelieferten Vorlagen; nicht am Gerät.

* **Baustein-Liste vollständig:** Die Liste im Reiter „Einbindung in Loxone“ nennt jetzt die vier Vorlagen
  (Wolf ISM8 MQTT Eingänge/Ausgänge, Wolf ISM8 UDP-Eingänge/TCP-Ausgänge) mit ihren Titeln und den Lebenszeichen-Eingängen,
  und an jedem Baustein den Namen des Eingangs bzw. Befehls, an den er gehört (Beispiele aus der eingestellten Firmware,
  je Weg MQTT und UDP/TCP). 15 statt 8 Zeilen.
* **Ausfallerkennung berichtigt:** Die Änderungsüberwachung des Lebenszeichens ist EIN, solange Lebenszeichen kommen –
  in die Sammelstörung gehört ihre Umkehrung (NICHT); dazu NICHT an `online`. Die Sammelstörung ist eine ODER-Kaskade
  mit je zwei Eingängen statt eines ODER mit „so vielen Eingängen wie Störmeldungen“.
* **In Loxone:** Wer die Sammelstörung nach der alten Liste gebaut hat (Ausgang der Änderungsüberwachung direkt im ODER),
  hat ein ODER, das EIN steht, solange alles läuft – eine echte Störung erzeugt dann keinen Wechsel und keine Meldung,
  ein Ausfall des Lebenszeichens schaltet es sogar AUS. Nach der neuen Liste umbauen (#6 bis #11).

## Version 3.1.5

Durchgang mit vier Prüfern (Befunde: `Pruefung-Durchgang-2026-09-29/WOLF-ISM-NG_BEFUNDE_UND_VERBESSERUNGEN.md`, Entscheidungen 1, 8, 16, 19, 26, 31).
Gemessen mit ISM8-, Broker- und Gateway-Attrappen unter PHP 7.4, 8.3 und 8.5 sowie im Installer-Prüfstand; nicht an einem echten ISM8, nicht an einer Heizung.

* SG-Ready: Höchstdauer der Anhebung (`sg_laden_max`, ab Werk 6 h); Ausschalten und Deinstallation nehmen einen gesendeten
  Zwang einmal zurück; `sg/lage` meldet, was an der Heizung gilt; Kreiswechsel stellt den alten Kreis zurück; § 14a-Signal
  mit Millisekunden-/Zukunftszeitstempel oder unbekanntem Wert gilt als kaputt, `sg/dimmen` −1. Der SG-Merker übersteht
  ein Update (liegt neben dem Datenordner), ein Zwang wird auch nach einem Update zurückgenommen; ohne Fahrplan sendet
  das Modul `sg/naechster_start 0` und `sg/naechster_preis -1`.
* Befehls-Port: nur LoxBerry und Miniserver aus general.json; Befehl bis Zeilenende; gleicher Sollwert binnen 60 s
  `OK … UNVERAENDERT=1`; Plausibilitätsbereiche nach ISM8i-Anleitung (`ERR BEREICH`); `ERR SENDEN` statt OK.
* ISM8: Sendeziel nur nach gültigem Telegramm, stille Verbindungen nach 60 s abgeräumt, Keepalive 60/10/3, `online` folgt
  der Verbindung; Rahmenzerlegung mit Grenzen und Längenprüfung.
* MQTT: neues Abo nach jeder Neuverbindung, Vollversand nach jeder Verbindung und alle 30 min, Präfixwechsel mit
  Vollversand und vorgemerkten alten Präfixen, „MQTT aus“ räumt ab und trennt, schreibbare Sollwerte retained,
  Aufräumen direkt am Broker mit Nachlesen. **Ausgangsvorlagen neu importieren.**
* Oberfläche: Umleitung nach jedem Absenden (F5 wiederholt nichts), bei einer Beanstandung wird nichts gespeichert und die
  Eingaben kommen markiert zurück, Miniserver mit Rechnernamen aufgelöst oder beanstandet, Sicherung warnt, neue
  Prüfzeilen, Ausgeschaltetes grau, scharfe Knöpfe unter „Schalten“.
* Installer: Neuinstallation legt liegengebliebene Zweitschriften nach `.alt`, eigene Zweitschrift der Störcodetabelle,
  Startsperre gegen doppelte Watchdogs, `wolf_server` als root steigt zu loxberry ab.
* Kern (Dr. Mugur Dietrich): Änderungen in NOTICE vermerkt; Urhebervermerk unverändert.

## Version 3.1.4 — `online` nach jeder Neuverbindung, Deinstallation räumt den Broker ab

Alles in WSL Ubuntu gemessen (Prüfstand `Pruefung-WOLF-ISM-NG-3.1.4`,
25.09.2026, 58 Fälle) — gegen einen nachgebauten Broker und eine Attrappe von
`Net::MQTT::Simple`. **An einem ISM8 und am echten Broker ist nichts davon
nachgemessen.**

### `online` steht nach einem Abriss wieder richtig im Broker

`<präfix>/online` heißt weiter „das ISM8 ist verbunden“ (1) oder nicht (0).
Der Broker setzt es über den Letzten Willen selbst auf 0, wenn die Verbindung
des Dienstes abreißt. Bis 3.1.3 sagte der Dienst den Stand aber erst beim
nächsten ISM8-Wechsel wieder an. Nach einem Abriss mit Neuverbindung stand
deshalb „0“ im Broker, obwohl Dienst und ISM8 liefen, und das blieb so, bis
das ISM8 die Verbindung wechselte. Dasselbe galt nach einer Präfix-Änderung.

Jetzt geht der aktuelle Stand bei **jedem** Verbinden retained hinaus: beim
Start, nach einer Neuverbindung und nach einer Präfix-Änderung. Ohne ISM8 ist
das 0, nicht 1. Unter dem alten Präfix wird `online` geleert.

**Neuverbindung, geklärt:** Die Bibliothek am Gerät
(`libs/perllib/Net/MQTT/Simple.pm`, 1.32-3LB, am 25.09.2026 gelesen) verbindet
nach einem Abriss selbst neu und schickt den Letzten Willen jedes Mal mit
(`_connect` → `_send_connect`). Dem Aufrufer meldet sie die Neuverbindung
nicht. Der Dienst erkennt sie deshalb selbst am neuen Socket
(`$mqtt->{socket}`, `last_connect`). Eine unveränderte 1.32-3LB erneuert nach
einer Neuverbindung die Abos **nicht** (Regeln/07: Juerd/Net-MQTT-Simple#27,
mschlenstedt/Loxberry#1571). Schaltbefehle aus Loxone über MQTT kommen dann bis
zum nächsten Dienststart nicht an. Das Gerät in diesem Haus trägt seit
17.09.2026 eine berichtigte Zeile; auf anderen Anlagen gilt die Lücke weiter.
Ein Neustart des Dienstes heilt sie, bis zum nächsten Abriss.

### Die Deinstallation räumt den Broker ab

Bis 3.1.3 blieben alle zurückbehaltenen Themen nach der Deinstallation im
Broker stehen, auch die „0“ von `online`. Nach jedem Neustart von Broker oder
Gateway bekam der Miniserver sie wieder.

`uninstall` leert jetzt jedes Thema, das die Linie je retained gesendet haben
kann: `online`, alle Datenpunkte aller Firmwarefassungen und die SG-Themen.
Geleert wird direkt am Broker, mit den Zugangsdaten aus `general.json`, und in
derselben Verbindung wird nachgelesen, höchstens drei Runden. Ein fremdes
Thema unter demselben Präfix bleibt stehen. Ist der Broker nicht zu fragen
(Anmeldung oder Abonnement abgewiesen), steht das als Warnung in der Ausgabe
des Installers, statt „erledigt“ zu melden. Ein hängendes Leeren wird nach 60 s
abgebrochen und nach weiteren 5 s hart beendet, auch das mit Warnung.

### SG-Themen und alte Messwerte gehen flüchtig

`sg/lage`, `laden`, `dimmen`, `fenster`, `naechster_start` und
`naechster_preis` gelten für jetzt bzw. für das nächste Fenster. Sie gingen
bisher retained hinaus: stand der Takt still, las Loxone nach einem Neustart
ein Ladefenster, das längst vorbei war. Jetzt gehen sie flüchtig. Nach einem
Neustart von Broker oder Gateway fehlen sie bis zum nächsten Takt, höchstens
fünf Minuten.

Die Altwerte räumt der SG-Lauf einmal am Broker ab. Der Merker
`data/plugins/<ordner>/sg_retain_geraeumt` entsteht erst, wenn der Broker
bestätigt, dass nichts mehr dasteht. Ist der Broker nicht zu fragen, gibt es
keinen Merker. Dann geht in jedem Lauf über den UDP-Eingang eine leere
Nachricht unmittelbar vor dem Wert hinaus. **Grenze:** Loxone sieht dabei für
einen Augenblick einen leeren Wert.

Messwerte und das Lebenszeichen, die Fassungen bis 3.0.10 retained gesendet
haben, räumt der Dienst selbst ab. Liefert ihm der Broker beim Abonnieren so
einen Altwert, wird er unmittelbar vor dem nächsten gültigen Wert gelöscht.
Beim nächsten Abonnieren wird nachgelesen.

### Wurzel, Archiv, Diensterkennung, Marke, Sicherung

- **Wurzel:** Alle Wege suchen die LoxBerry-Wurzel nur noch dort, wo
  `config/system/general.json` liegt. Danach gibt es keinen Rückfall mehr auf
  „drei Ebenen hoch“ oder auf einen Pfad ab `/`. Das gilt für `wolf_server`,
  Watchdog, `daemon`, `uninstall`, die Hakenskripte und `wi_lib.php`.
  Vorher startete `wolf_server` in einem fremden Baum ohne LoxBerry einen
  Dienst. `uninstall` löschte dort die Zweitschrift, und `preupgrade.sh`
  legte `data/plugins` an.
- **Archiv:** Aus einem ausgepackten Archiv unter einer echten Wurzel wird
  nichts gestartet, angehalten oder gesendet: weder über `wolf_server` noch
  über den Knopf „Dienst neu starten“ oder den SG-Lauf. Vorher griffen alle drei
  auf die Anlage zu. Ausnahme: `LBHOMEDIR` und `LBPPLUGINDIR` sind beide
  gesetzt.
- **Diensterkennung:** Ein Prozess gilt nur als Dienst, wenn er genau
  `<interpreter> <skript>` oder `perl -X <skript>` ist und dem Dienstbenutzer
  gehört. Vor `kill -9` wird er noch einmal geprüft. Vorher wurde ein
  `perl -e '…' <modulpfad>` mitbeendet, und ein SIGTERM-fester Dienst blieb
  nach `stop` stehen.
- **Marke:** Eine Marke, die bis zu 300 s in der Zukunft liegt, sperrt jetzt
  auch in `wolf_server`, `cron.05min` und `daemon`, wie schon in der
  Oberfläche.
- **Sicherung nach Inhalt:** Zweitschrift und Upgrade-Sicherung gelten nur mit
  einer Zeile `enable 0|1`. Eine Datei ohne Inhalt überschreibt keine gute
  Zweitschrift mehr und wird nicht zurückgespielt. Die Meldungen sagen, was
  wirklich geschah. Die Sicherung unter `/tmp` fällt nur nach gelungener
  Rückholung.
- **comtest:** Läuft über `timeout -k 5 20`. Ein Abbruch steht in der Antwort.

## Version 3.1.3 — kein zweiter Dienst, und eine Marke für die Aktualisierung

Drei Dinge, alle in WSL Ubuntu gemessen (Prüfstand
`Pruefung-WOLF-ISM-NG-3.1.3`, 18.09.2026, 28 Fälle). **An einem ISM8 ist
nichts davon nachgemessen** — es gibt in diesem Haus kein Gerät.

### 1. `wolf_server start` legte einen zweiten Dienst an

Der Zweig `start` startete den Watchdog in der ersten Zeile und sah erst
*danach* nach, ob er läuft — das war als Wirkungsmessung gedacht, nicht als
Bedingung. Ein zweiter Aufruf legte deshalb einen zweiten Watchdog an, und
jeder davon startet ein eigenes Auswertungsmodul auf demselben ISM8-Port.
Gemessen: **2 Prozesse statt 1** (Fall A1b). Der Weg dorthin führt über
`daemon/daemon` beim Systemstart — der Wächter aus `cron/cron.05min` fragt
schon seit langem selbst nach, der Systemstart nicht.

Jetzt fragt `start` zuerst und startet danach. Wer zweimal startet, bekommt
die Meldung, dass schon einer läuft, und den Rückgabewert 0.

### 2. Eine Marke, solange eine Aktualisierung läuft

Zwischen `preupgrade.sh` und `postupgrade.sh` räumt der Installer
`config/plugins/<ordner>/` und `data/plugins/<ordner>/` weg und legt die
Cron-Datei neu an. Was in dieser Lücke startet, startet mit den
mitgelieferten Vorgabewerten.

`preupgrade.sh` legt deshalb als Erstes die Datei
`data/plugins/<ordner>.upgrade_laeuft` mit der Unixzeit an — **neben** den
Datenordner, weil der Ordner selbst gelöscht wird. Jeder Startweg achtet sie,
solange sie jünger als eine Stunde ist: `bin/wolf_server`, `cron/cron.05min`
und `daemon/daemon`. Ist sie älter oder unlesbar, gilt sie nicht — eine
abgebrochene Installation darf das Plugin nicht für immer stilllegen. Ist die
Uhr nicht lesbar, gilt sie: ein Schutz fällt geschlossen aus.

`postupgrade.sh` — das letzte Hakenskript dieser Linie — startet den Dienst
mit der Ausnahme `WI_START_TROTZ_MARKE=1` und entfernt die Marke **danach**.
Die umgekehrte Reihenfolge ist gemessen falsch: zwischen dem Entfernen und
dem Augenblick, in dem der neue Dienst dasteht, sieht ein Wächterlauf weder
die Marke noch einen laufenden Dienst und startet einen eigenen (Fall C9).
`uninstall` räumt die Marke weg.

**Das ist keine Vorsorge, sondern ein gemessener Schaden.** Mit 120
Wächterläufen im Abstand von 0,02 Sekunden während der Hakenskripte standen
ohne die Marke am Ende **zwei** Watchdogs da (Fall C8). Am Gerät liegen fünf
Minuten zwischen zwei Wächterläufen — das Fenster ist also selten getroffen,
aber „selten" ist keine Bauweise.

### 3. Die Oberfläche hält an, solange die Marke gilt

Auch das ist gemessen, nicht vorsorglich. In der Lücke bot die Seite den
ISM8-Port **12004** an, eingestellt war **12777** (Fall B4); ein Speichern in
dieser Zeit meldete Erfolg und war hinterher fort, weil `postupgrade.sh` die
gesicherte Datei darüberlegt (Fall B5); und der Knopf *Dienst neu starten* im
Reiter Test startete den Dienst mitten in der Aktualisierung (Fall B3).

Solange die Marke gilt, zeigt die Seite deshalb nur einen Hinweis. Der Reiter
Test hat dazu eine neue Prüfzeile: *Läuft gerade eine Aktualisierung dieses
Plugins?* — mit drei Ausgängen, denn eine liegengebliebene Marke, die nicht
mehr gilt, ist etwas anderes als gar keine.

Der Knopf *Dienst anhalten* bleibt offen, und `wolf_server stop` ebenso: ein
Anhalten kann keinen zweiten Dienst erzeugen, und `postupgrade.sh` braucht
den Weg.

## Version 3.1.0 — SG-Ready und § 14a EnWG

Ein neuer Reiter **SG-Ready** zwischen *MQTT* und *Einbindung in Loxone*. Er
rechnet aus Stundenpreisen Ladefenster aus, hebt in diesen Fenstern den
Warmwassersollwert und die Sollwertkorrektur an und stellt außerhalb die
Normalwerte wieder her. Ein Dimmsignal des Netzbetreibers nach § 14a EnWG hat
Vorrang vor allem anderen.

### Zuerst das Wichtigste: was hier nicht gemessen ist

**Kein einziger der gebildeten Befehle ist je an einem WOLF-Gerät angekommen.**
Dieses Plugin wurde ohne ISM8 gebaut. Belegt ist:

* dass die Datenpunkte 56 bis 105 in den mitgelieferten Tabellen als
  beschreibbar geführt sind (Spalte `Out/In`),
* welche Zahlen die Betriebsarten bedeuten (`wi_betriebsarten()`, deckungsgleich
  mit `getCsvResult()` im Auswertungsmodul),
* dass `parseInput()` diese Werte annimmt und daraus ein Telegramm baut.

**Nicht belegt ist, was Ihre Heizung daraufhin tut.** Deshalb sind zwei
Schalter nötig, nicht einer, und deshalb steht der Vorbehalt im Reiter selbst
noch einmal in ganzen Sätzen.

### Zwei Schalter

| Schalter | Was er tut |
|---|---|
| **SG-Ready rechnen** | Das Modul plant, zeigt den Fahrplan und veröffentlicht ihn über MQTT. Es schreibt **nichts** an die Heizung. |
| **An die Heizung schreiben** | Erst mit diesem zweiten Schalter gehen Befehle wirklich hinaus. |

Beide stehen ab Werk auf 0. Der Grund für den zweiten: eine Plugin-Einstellung
lässt sich zurücknehmen, ein an die Heizung geschriebener Sollwert wirkt sofort
und in einem Haus, in dem Menschen wohnen. Wer das einschaltet, soll es zweimal
getan haben. Der zweite Schalter lässt sich außerdem nicht setzen, solange der
erste aus ist — ein scharfer Schalter an einem stillen Modul wäre eine Falle.

### Woher die Preise kommen

Zwei Wege, und jeder sagt von sich, wie belastbar er ist:

1. **Eine eigene Datei** `config/plugins/<ordner>/sg_preise.json`. Format:

       {"preise": {"1757116800": 12.34, "1757120400": 9.87}}

   Schlüssel ist der Unix-Zeitstempel des Stundenbeginns, Wert der Preis in
   ct/kWh. Diesen Weg kann jedes Plugin und jedes Skript bedienen, und er ist
   der einzige, dessen Format hier zugesagt wird.

2. **Der Zwischenspeicher des aWATTar-Plugins**
   (`data/plugins/spotpreis/markt_<tld>_<JJJJMMTT>.json`). Bequemer, aber das
   ist dessen **interne Ablage und keine Schnittstelle** — gemessen am
   04.09.2026 an `LoxBerry-Plugin-Spotpreis-aWATTar-1.2.20`, Funktion
   `spot_day()`. Ändert jenes Plugin sein Format, liefert dieser Weg **nichts**
   statt etwas Falsches. Viertelstundenwerte werden zu Stundenmitteln
   zusammengefasst, nicht ausgewählt — dieselbe Rechnung wie im Quellplugin.

Gezeigt wird der **Börsenpreis**, nicht Ihr Arbeitspreis. Netzentgelte, Umlagen
und Steuern kommen hinzu. Für die Frage, welche Stunde die günstigste ist,
genügt das, weil die übrigen Bestandteile über den Tag gleich sind; für eine
Kostenaussage genügt es nicht.

### Wie die Ladefenster entstehen

Das Verfahren ist gierig und in einem Satz erklärbar: es sucht das billigste
zusammenhängende Fenster der eingestellten Mindestlänge, bucht es, und
wiederholt das, bis die gewünschte Stundenzahl zusammen ist. Es ist **nicht
optimal**. Es ist dafür nachvollziehbar, wenn jemand um drei Uhr nachts wissen
will, warum die Heizung gerade lädt.

Ein Fenster muss **lückenlos** sein. Fehlt eine Stunde im Preisbestand, wird
sie nicht überbrückt — sonst wäre „zwei Stunden am Stück" eine Zusage, die der
Plan nicht hält.

**Warum hier nicht `planer.php` aus den Spotpreis-Plugins steht:** der
Fahrplaner dort beantwortet eine andere Frage — welche Zeitscheiben ein
Verbraucher mit Energiemenge, Frist, Rang und Leistungsbudget belegt. Eine
Heizung hat keine Frist und keine vorher bekannte Energiemenge; sie hat einen
Speicher, der sich zu füllen lohnt, solange der Strom billig ist. Das ist eine
Auswahl, keine Belegung. Ihn hierher zu kopieren hieße außerdem, eine dritte
Kopie derselben Datei zu führen.

### Was gestellt wird

Drei Lagen, die einander ausschließen:

| Lage | Heizkreis | Warmwasser | Sollwertkorrektur |
|---|---|---|---|
| **gedimmt (§ 14a)** | Sparbetrieb oder Standby (einstellbar) | Standby | 0 |
| **Ladefenster** | Automatik | Automatik, angehobener Sollwert | angehoben |
| **normal** | Automatik | Automatik, normaler Sollwert | 0 |

Die Datenpunktnummern werden **aus der Tabelle der eingestellten Firmware
gelesen**, nicht im Modul hinterlegt — sonst gäbe es eine zweite Wahrheit über
die Anlage. Kennt die Firmware einen der vier gebrauchten Punkte nicht, wird
**gar nichts** gestellt und die Oberfläche sagt, welcher fehlt: ein halb
gestellter Heizkreis ist schlimmer als ein ungestellter.

Gesendet wird nur bei einem **Wechsel** der Lage. Ein Cron alle fünf Minuten,
der jedes Mal vier Befehle schickt, erzeugte 1152 Schreibvorgänge am Tag an
einer Heizung, die sich dreimal ändert. Und der Merker wird nur fortgeschrieben,
wenn **alle** Befehle angekommen sind — sonst stünde beim nächsten Lauf
„unverändert", während die Heizung halb gestellt ist.

### § 14a EnWG

**Das Signal kommt nicht von hier.** Es kommt von der Steuerbox Ihres
Netzbetreibers. Dieses Modul ist die Energiemanagement-Seite daneben, kein
Ersatz für die netzdienliche Steuerung — die ist eine Pflicht des Betreibers
und hängt an dessen Gerät.

Gelesen wird `data/plugins/<ordner>/sg_14a.json`:

    {"dimmen": 1, "ts": 1757116800, "quelle": "Loxone VQ Steuerbox"}

Wer sie schreibt, ist offen: ein virtueller Ausgang in Loxone, ein Shelly, ein
Skript. Der Befehls-Port des Plugins kann es nicht — der nimmt nur
Datenpunktbefehle.

**Ist das Signal älter als die eingestellte Grenze, wird NICHT gedimmt.** Das
ist eine bewusste Entscheidung und keine Nachlässigkeit: ein ausgefallener
Melder ist kein Befehl des Netzbetreibers, und würde hier vorsorglich gedimmt,
kühlte das Haus aus, weil ein Draht locker ist. Gemeldet wird es dafür laut —
die Zeile im Reiter Test wird rot, und das Thema `sg/dimmen` trägt `-1`.

### Über MQTT

Sechs neue Themen unter `<präfix>/sg/`: `lage`, `laden`, `dimmen`, `fenster`,
`naechster_start`, `naechster_preis` — Zustände, also retained (seit 3.1.4
flüchtig, siehe dort) — und `ts` als Lebenszeichen der Rechnung, nicht
retained. Damit lässt sich der Fahrplan in
Loxone anzeigen, ohne dass Loxone irgendetwas rechnen muss.

### Der Reiter Test

Zwei neue Zeilen: *Ist das SG-Ready-Modul stimmig eingerichtet?* (mit Zahl der
Preise, Zahl der Fenster und der aktuellen Lage) und *Ist das Dimmsignal nach
§ 14a frisch?* Die zweite ist grün nur bei einem wirklich frischen Signal, ein
Strich bei ausgeschalteter Auswertung und sonst ein Kreuz — auch bei einem
veralteten Signal, denn ein Haken neben dem Satz „das Signal ist veraltet" wäre
genau der Fehlalarm, den diese Reihe sonst überall beseitigt.

Der Rechenkern hat einen eigenen Selbsttest ohne Anlage:

```bash
php bin/wolf_sg.php --selbsttest
```

13 Fälle, unter PHP 7.4 und 8.4 gemessen, darunter die Gegenprobe, dass eine
Lücke im Preisbestand kein Fenster überbrückt.

## Version 3.0.11 — dreiundzwanzig Befunde behoben

Eine reine Korrekturfassung. Sie bringt keine neue Funktion; jeder Punkt unten
ist auf diesem Rechner gemessen, keiner an einem WOLF-Gerät.

### Wichtig für alle, die das Themen-Präfix geändert haben

**Die MQTT-Vorlagen und die Themenliste zeigten `wolf_ng/…`, gleichgültig was
eingestellt war.** `wi_topic()` trug das Vorgabepräfix fest verdrahtet, während
der Kommentar daneben das Gegenteil zusicherte. Gemessen mit `praefix heizung`:
von 223 Titeln der MQTT-Eingangsvorlage trugen 220 das falsche Präfix, und alle
71 Befehle der Ausgangsvorlage schrieben auf ein Thema, das der Dienst gar nicht
abonniert. Der Dienst selbst sendete immer richtig — falsch war die Anzeige und
die daraus erzeugte Vorlage. Wer sein Präfix geändert hat, holt die Vorlagen
bitte neu und liest sie erneut ein.

**Der Dienst hörte nach einer Präfix-Änderung weiter auf das alte Thema.**
`connect_MQTT()` lief genau einmal beim Start; Abonnement und letzter Wille
hingen daran. Über die Oberfläche erzwingt eine Präfix-Änderung jetzt einen
Neustart des Dienstes, und der Dienst selbst verbindet bei SIGHUP neu, wenn
sich Präfix oder MQTT-Schalter geändert haben.

### Retain: Zustände ja, Messwerte nein, Lebenszeichen nie

Bis 3.0.10 ging **jeder** Wert retained hinaus — vier `retain`-Aufrufe, kein
einziger `publish`. Ein Miniserver, der sich verband, während die Heizung ruhte,
bekam eine Vorlauftemperatur von vorgestern und konnte sie von einem frischen
Wert nicht unterscheiden. Und das Lebenszeichen war als Ausfallerkennung
entwertet: ein toter Dienst lieferte einem neu abonnierenden Empfänger weiterhin
Zeitstempel und Zählerstand.

Jetzt entscheidet der KNX-Datenpunkttyp: Schalter, Freigaben, Betriebsarten und
die beiden Zähltypen gehen retained hinaus, alle Messgrößen mit Zeitbezug nicht.
`zeitstempel` und `zaehler` sind nicht mehr retained, der letzte Wille auf
`<präfix>/online` dagegen schon — erst damit hält er, was der Hilfetext ihm
zuschreibt. Die Namenstabelle im Reiter MQTT hat dafür eine dritte Spalte
bekommen, und der Reiter Test zählt die Typenliste der Oberfläche gegen die des
Dienstes.

**Für bestehende Anlagen:** Messwerte, die bisher retained im Broker standen,
bleiben dort stehen, bis jemand sie räumt. Der Knopf *Retained-Themen aufräumen*
im Reiter MQTT tut das.

### Sichern und Zurückspielen passten im Werkszustand nicht zueinander

Solange keine Störcodetabelle gewählt war — der Auslieferungszustand —, schrieb
*Einstellungen sichern* die Zeile `stoercodes` ohne Wert, und *Einstellungen
zurückspielen* lehnte deshalb **die ganze Datei** ab. Der Umzug auf einen
zweiten LoxBerry war damit auf jeder frischen Anlage unmöglich, und die Meldung
zeigte auf eine Einstellung, die der Anwender nie angefasst hatte. Eine Zeile
mit nur einem Schlüssel gilt jetzt als leerer Wert — dieselbe Regel in allen
drei Lesestellen. Der Reiter Test fährt den Rundlauf als eigene Prüfzeile.

Zusätzlich prüft das Zurückspielen jetzt **jeden Wert**, nicht nur den
Schlüssel, und zwar mit derselben Positivliste wie das Formular. Vorher kam
alles durch, was keinen Leerraum enthielt.

### Der Befehls-Port nahm negative Datenpunktkennungen an

Perl zählt negative Feldindizes vom Ende. Die Kennung `-1` wählte damit den
höchsten belegten Datenpunkt aus; unter Firmware 1.5 ist das die schreibbare
Kesselsolltemperaturvorgabe. Der Befehl `-1;25` wurde angenommen, und das
Telegramm ging mit der Kennung `0xFFFF` an den Heizungsbus. Unter 1.4, 1.8 und
1.9 wurde er zufällig abgewiesen — es hing allein daran, ob der höchste
Datenpunkt gerade schreibbar ist. Die Kennung muss jetzt eine Zahl sein.

Derselbe Zugriff blähte außerdem das Datenpunktfeld dauerhaft auf (gemessen:
372 → 65535 → 300000 Plätze). In einem Dauerläufer mit offenem Befehls-Port war
das Speicherwachstum auf Zuruf von außen.

### Ein Befehl mit Zeilenumbruch wurde weggeworfen

Der getrimmte Befehl wurde nur für den Antworttext benutzt, geprüft wurden die
rohen Daten. Ein `\r\n` — die Form, die ein virtueller Loxone-Ausgang je nach
Einstellung schickt — kam als `1\r` an und fiel bei `DPT_Switch`, `DPT_Bool`,
`DPT_Enable`, `DPT_OpenClose`, `DPT_HVACMode` und `DPT_DHWMode` durch die
Wertprüfung. Die Zahlentypen nahmen ihn an, weil ihr Muster ein `\s*` führt —
genau das machte den Fehler so schwer zu sehen.

### Die Deinstallation ließ die Zweitschrift liegen

`config/plugins/<ordner>.backup.wolf_ism8i.conf` liegt neben dem
Konfigurationsordner, und der Installer räumt nur den Ordner selbst ab. Sie
blieb also liegen, und `postinstall.sh` spielte sie bei der nächsten
Installation zurück: eine „saubere" Neuinstallation stand danach wieder auf
`enable 1`, den alten Ports und der alten Multicast-Adresse. `uninstall`
entfernt sie jetzt und sagt, ob es geklappt hat.

### Ausgangsvorlagen: `CmdOff` war leer, und acht Befehle konnten nie wirken

Alle 71 Befehle beider Ausgangsvorlagen hatten ein leeres `CmdOff` — die
Schalt-Datenpunkte ließen sich einschalten und nicht wieder aus. Digitale
Befehle tragen jetzt feste Nutzlasten für Ein und Aus. Und der Filter, der
Uhrzeit- und Datumstypen aus den **Eingangs**vorlagen hält, gilt jetzt auch für
die Ausgangsvorlagen: acht analoge Befehle je Datei konnten der Dienst
grundsätzlich nicht annehmen und erzeugten nur Fehlerzeilen im Protokoll.

**Für bestehende Anlagen:** Die Titel der Ausgangsbefehle tragen jetzt den
Zusatz `setzen`. Vorher hießen 63 von ihnen genauso wie der virtuelle Eingang
desselben Datenpunkts, und das MQTT-Gateway spricht seine Objekte über den
Namen an. Wer die Ausgangsvorlage neu einliest, bekommt die Befehle unter dem
neuen Namen **neben** den alten; die alten dürfen weg.

### Die Oberfläche

* **Die Selbstprüfung lief bei jedem Seitenaufruf**, auch beim Öffnen der
  Logdateien — gemessen 1,2 bis 1,7 Sekunden, darunter sechs Perl-Starts und die
  Erzeugung aller vier Loxone-Vorlagen. Sie läuft jetzt nur noch, wenn der
  Reiter Test der offene ist.
* **Die Reiterleiste war eine Schleife.** Damit war sie für
  `hausstandard_pruefen.py` unsichtbar, und die eigene Prüfzeile im Reiter Test
  meldete auf jeder Installation „Leiste 0, Bereiche 5, Liste 5" — ein
  Daueralarm, der nichts bedeutete. Die Leiste ist ausgeschrieben.
* **Der Speichern-Knopf war grün** und stand unter einer Legende, die Grün als
  „fragt nur ab, verändert nichts" erklärt. Er ist jetzt orange. Die
  Vorlage-Knöpfe sind grau statt orange, und die Legende dazu nennt keine
  zweite Bedeutung für dieselbe Farbe mehr.
* **Schritt 3 der Loxone-Anleitung** bekam das Abonnement statt einer Zahl
  eingesetzt und las sich „die vollständige Tabelle hätte `wolf_ng/#` Einträge".
* **133 von 228 Suchschlüsseln der Datenpunkttabelle waren leer** — gemessen
  unter PHP 7.4 mit einem deutschen Locale. `strtolower()` arbeitet byteweise
  und zerstörte die Umlaute, und `htmlspecialchars()` machte aus dem
  ungültigen UTF-8 stillschweigend eine leere Zeichenkette. Betroffen war jeder
  Datenpunkt mit Umlaut im Namen; über das Suchfeld war er nicht mehr zu finden.
* Der Rollbehälter breiter Tabellen wirkte nicht (`min-width` fehlte), ein
  abgewiesenes Formular sprang auf den falschen Reiter zurück, zwei Hinweistexte
  sagten etwas zu, was der Code nicht tut, und acht Sprachschlüssel waren tot.
* Der Reiter Test rät nicht mehr jedem Anwender zur Firmware 1.9. Die
  Kandidatenliste lief absteigend, und weil die fünf Tabellen echte Obermengen
  ineinander sind, traf 1.9 immer zuerst.

### Installation und Betrieb

* `bin/wolf_server` leitet seinen Pfad aus dem eigenen Ablageort ab statt aus
  `${LBPBIN}/wolf_ng`. War `LBPBIN` nicht gesetzt, startete `start` nichts und
  meldete trotzdem Erfolg, und `stop` beendete nichts und meldete ebenfalls
  Erfolg. Bei einer Zweitinstallation bediente das zweite Exemplar das erste.
* `start` und `restart` messen jetzt die Wirkung, statt den Rückgabewert eines
  Hintergrundstarts zu lesen. Dasselbe gilt für den Protokollordner des
  Watchdogs.
* Der Cron startet den Dienst als `loxberry`, nicht als root — sonst gehören
  Protokoll- und Zustandsdatei danach root, und die Oberfläche kommt nicht mehr
  daran.
* Die mitgelieferte `config/wolf_ism8i.conf` führt jetzt alle fünfzehn
  Einstellungen; `postinstall.sh` rechnet ihre Prüfsumme, statt sie
  einzutragen.
* Der Online-Zustand geht nicht mehr per UDP hinaus, wenn die Direktausgabe
  ausgeschaltet ist.

### Nicht gemessen — und deshalb nicht behauptet

Es gibt weiterhin kein WOLF-Gerät und kein ISM8. Ungeprüft bleiben: ob
Datenpunkt 372 die Nummer aus der Gerätetabelle sendet, ob das ISM8 den
Vollabzug hinter `F0 D0` annimmt, ob das MQTT-Gateway eine leere Nutzlast als
Löschung weiterreicht, und wie die Oberfläche im LoxBerry-Rahmen aussieht.

## Version 3.0.10 — der Abo-Text folgt der Gateway-Fassung

Der Reiter MQTT nannte bis dahin für beide Gateway-Fassungen denselben Schritt.
Jetzt steht die Themengruppe zuerst als eigene Zeile, und darunter genau der
Satz, der zur gemessenen Fassung passt: unter Gateway 1 die Aufforderung, das
Abonnement einzutragen, mit dem Hinweis, dass ohne diesen Eintrag am Miniserver
nichts ankommt; unter Gateway 2 die Feststellung, dass dort nichts einzutragen
ist. Ist die Fassung nicht lesbar, stehen beide Sätze da — eine Fassung zu
behaupten wäre für die Hälfte der Anlagen falsch.

## Version 3.0.9 — Störcodes im Klartext, und ein stiller Fehler behoben

### Zuerst der Fehler, denn er betrifft jede laufende 3.0.8

**Ein Speichervorgang löschte drei Einstellungen** — `praefix`,
`herzschlag` und `abgleich_takt`. Die Oberfläche bot die Felder an, der Dienst
las sie, aber sie fehlten in `wi_defaults()` — und `wi_config_write()` schreibt
ausschließlich die Schlüssel aus dieser Liste. Wer also ein eigenes
MQTT-Präfix gesetzt hatte und danach irgendetwas anderes speicherte, verlor es:
der Dienst fiel auf `wolf_ng` zurück, und **sämtliche MQTT-Themen wanderten
mit**. In Loxone standen danach virtuelle Eingänge, die nie wieder einen Wert
bekamen.

Gemessen an einem nachgebauten LoxBerry, in beide Richtungen: auf 3.0.8 sind
alle drei nach einem Speichern **fort**, auf 3.0.9 stehen sie unverändert da.
Die Gegenprobe läuft im selben Durchgang mit `fw_version` — einem Schlüssel,
der in `wi_defaults()` steht und deshalb auch auf 3.0.8 überlebt.

**Was zu tun ist:** nach dem Update Präfix, Lebenszeichen und Vollabzug einmal
nachsehen und neu setzen, falls sie auf der Vorgabe stehen. Der Reiter *Test*
hat dafür eine neue Zeile: *Speichern erhält alle Einstellungen*. Sie
vergleicht, was in der Konfiguration steht, mit dem, was ein Schreibvorgang
zurückschreiben würde, und nennt jede Einstellung, die dabei verlorenginge.

Der Fehler wirkte auch auf die Sicherung: sie wird ebenfalls aus
`wi_defaults()` gebildet und trug die drei Schlüssel deshalb nicht. Eine
zurückgespielte Sicherung war damit unvollständig. Jetzt trägt sie **alle**
Einstellungen — nachgemessen: 15 von 15.

### Störcodes im Klartext — sieben Tabellen, und keine Sammeltabelle

Datenpunkt 372 „Zuletzt aktiver Störcode“ liefert eine Zahl. In 3.0.8 blieb
sie eine Zahl, weil die Zuordnung nicht erfunden werden sollte. Sie ist jetzt
aus den offiziellen WOLF-Betriebsanleitungen ausgelesen — **und dabei kam
heraus, dass es die eine Tabelle gar nicht gibt:**

    72 verschiedene Codenummern über alle Geräte
    60 bedeuten überall dasselbe
    12 sind mehrdeutig

| Code | Brennwertgerät | Wärmepumpe | |
|---|---|---|---|
| 15 | Außentemperaturfühler defekt | T_Aussen | dieselbe Störung, anders benannt |
| **116** | **Externe Störung Eingang E1** | **ESM** | **andere Störung** |

Eine gemeinsame Tabelle wäre also nicht bloss ungenau, sondern stellenweise
falsch — und in Loxone stünde ein Klartext, auf den jemand eine
Benachrichtigung legt. **Deshalb liegt eine Tabelle je Gerätefamilie bei, und
im Reiter *Einstellungen* wählt man seinen Wärmeerzeuger.** Ohne Auswahl
bleibt der Störcode eine Zahl — geraten wird nicht.

| Tabelle | Geräte | Zeilen |
|---|---|---|
| CGB-2-38, CGB-2-55 | Gas-Brennwerttherme | 37 |
| CGB-2-75, CGB-2-100 | Gas-Brennwerttherme | 39 |
| TGB-2 | Gas-Brennwertkessel | 39 |
| COB-2 | Öl-Brennwertkessel | 35 |
| TOB | Öl-Brennwertkessel | 42 |
| CHA-07/10, CHA-16/20, CHA-20/24 | Wärmepumpe (HCM-4) | 25 |
| FHA-Standard, FHA-Center | Wärmepumpe (HCM-5) | 27 |

Die drei CHA-Anleitungen tragen **wortgleich** dieselbe Tabelle, die beiden
COB-2-Anleitungen ebenso — auch das gemessen, nicht angenommen. Daneben
liegen fünf `wolf_warncodes_*.csv`: die *Warn*meldungen sind eine eigene
Tabelle, die dieselben Nummern anders belegt. Sie gehören **nicht** zu
Datenpunkt 372 und werden nur mitgeliefert, damit niemand beides vermischt.

Eine eigene Datei unter `config/plugins/<ordner>/wolf_stoercodes.csv` schlägt
weiterhin alles. Der Reiter *Test* sagt jetzt, welche Tabelle gerade gilt und
woher sie stammt — mit drei Ausgängen, denn „keine gewählt“ ist weder
Fehler noch Erfolg.

### Wie belastbar der Auszug ist

Ausgelesen über die Wortkoordinaten der PDF-Seiten, Spaltengrenzen aus dem
Tabellenkopf. Gegengeprüft mit einem zweiten Werkzeug (`pdftotext`): 266 der
329 Zeilen unabhängig belegt. Die übrigen 63 sind nicht falsch, sondern mit
diesem Mittel nicht prüfbar — bei mehrzeiligen Zellen schiebt `pdftotext` den
Text der Nachbarspalte dazwischen. Dafür kam ein drittes Mittel dazu: vier
Tabellenseiten wurden gerendert und abgelesen, 19 Zeilen aus beiden
Gerätefamilien, darunter gezielt die offengebliebenen — alle 19 stimmten
zeichengenau.

**Und die Gegenrichtung:** jede Zahl, die auf einer Tabellenseite in der
Codespalte steht, ist auch im Auszug — null Fehlende über zehn Anleitungen,
geprüft mit einer Probe, die eine künstlich entfernte Zeile meldet.

**Was offen bleibt:** ob Datenpunkt 372 tatsächlich die Nummer aus der
Gerätetabelle sendet und nicht eine intern umgerechnete, ist ohne ein echtes
ISM8 nicht messbar. Das ist die eine Annahme, auf der die Klartexte stehen.
Wer es an seiner Anlage nachsehen kann, möge es melden.

## Version 3.0.8 — dreissig Befunde behoben, dreiundzwanzig Funktionen dazu

Aus einer zeilenweisen Durchsicht der 3.0.7 mit zwei Gegenlesern. Die
Prüfstände liegen unter `Pruefung-WOLF-ISM-NG-3.0.8/`; jede Korrektur ist in
beide Richtungen geeicht — die Prüfreihen sind auf der alten Fassung rot und
auf dieser grün.

### Neue Funktionen

**Das Wichtigste zuerst: die Oberfläche zeigt jetzt Werte.** Bis 3.0.7 gab es
dort keinen einzigen Messwert — wer wissen wollte, welche Vorlauftemperatur
anliegt, brauchte den MQTT-Finder oder eine Textsuche im Protokoll. Der Dienst
schreibt sein Zustandsabbild jetzt nach `data/plugins/<ordner>/zustand.json`
(unteilbar über `rename`), und der Reiter *Test* zeigt daraus eine Tabelle mit
Gerät, Datenpunkt, Wert, Einheit und Alter — samt Klartext für Betriebsarten
und Störcodes.

**Lebenszeichen.** `<präfix>/zeitstempel` und `<präfix>/zaehler` gehen bei jedem
Takt hinaus, auch wenn sich kein Wert geändert hat — sonst wäre der Zeitstempel
selbst der älteste Wert im Broker. Der Zähler läuft 0…999 um; darauf legt man in
Loxone eine Analogwertvalidierung. Ohne ihn ist ein toter Dienst von einer ruhigen
Heizung nicht zu unterscheiden. Ab Werk alle 60 s.

**Firmware-Plausibilität.** Unbekannte Datenpunktkennungen werden gezählt und ihr
Bereich gemerkt. Der Reiter *Test* sagt dann konkret: *39 Telegramme trugen
Kennungen zwischen 212 und 250, die in der eingestellten Tabelle nicht stehen —
diese kennt Firmware 1.9.* **Die Grenze steht dabei:** so lässt sich nur der Fall
„Tabelle zu alt“ erkennen. Ist sie zu neu, kommen die zusätzlichen Kennungen nie
an, und Ausbleiben ist kein Befund.

**Eigener Reiter MQTT.** Haken, Themen-Präfix, Gateway-Zustand, die vollständige
Themenliste mit Bedeutung — und der Satz, der bisher ganz fehlte: **welches Abo
im Gateway einzutragen ist.** Er hängt an `Mqtt.Gatewayversion`: unter Fassung 1
das Abonnement `<präfix>/#`, unter Fassung 2 ist nichts einzutragen. Ist die
Fassung nicht lesbar, stehen beide Sätze da — einen von beiden zu behaupten
wäre für die Hälfte der Anlagen falsch.

**Das Themen-Präfix ist einstellbar** (Vorgabe unverändert `wolf_ng`). Wer zwei
ISM8 am selben Broker betreibt, kann sie damit trennen. Eine Änderung benennt
**sämtliche** Themen um — dafür gibt es das Aufräumen.

**Selbstprüfung im Reiter Test.** Siebzehn Zeilen mit Haken, Kreuz oder Strich,
ohne einen einzigen Klick. Drei Ausgänge, nicht zwei: der Strich heißt *hier war
nichts zu messen* und zählt in keiner Zusammenfassung als bestanden. Und jede
Zeile, die über eine Menge urteilt, prüft zuerst, ob die Menge leer ist.

**Baustein-Liste.** Acht Bausteine zum 1:1-Nachbauen, mit Typ, Namensvorschlag,
Parametern und Anschlüssen — dazu die Erläuterungen, an denen es sonst scheitert
(der Benachrichtigungsbaustein sendet nur beim Wechsel von Aus auf Ein; mehrere
Quellen niemals direkt an seinen Eingang).

**Betriebsarten im Klartext.** Über MQTT geht die nackte Zahl hinaus; die
Klartexte standen bisher nur im Perl. Jetzt stehen sie als Tabelle im Reiter
*Einbindung in Loxone*, mit fertigem Statustext zum Kopieren. Der Reiter *Test*
zählt sie gegen das Auswertungsmodul nach, damit die beiden Tabellen nicht
auseinanderlaufen.

**Vorlagen nur für die tatsächliche Anlage.** Ein Haken schränkt die
Loxone-Vorlage auf die Datenpunkte ein, für die schon ein Telegramm kam. Aus 267
Zeilen wird damit die eigene Heizung — ein virtueller Eingang, der nie einen Wert
bekommt, sieht in Loxone genauso aus wie einer mit 0.

**Die Loxone-Vorlagen selbst** entsprechen jetzt den Ausfuhren aus Loxone Config:
`HintText`, `<Info templateType=…>`, `CmdAnswer`, die gemessene
Attributreihenfolge — und **Einheiten und Grenzen je KNX-Datenpunkttyp** statt
pauschal ±2147483647. 125 der 267 lesbaren Datenpunkte tragen eine Einheit, die
bisher nirgends ankam.

**Schreibprobe mit Trockenlauf.** Ein Schaltbefehl lässt sich erproben, ohne
Loxone einzurichten. Der Trockenlauf läuft durch **dieselbe** Funktion wie der
Ernstfall und sendet nichts — und er spricht nicht die Sprache des Ernstfalls.

**Wächter über den Wächter.** `cron/cron.05min` startet den Watchdog nach, wenn
er nicht mehr läuft. Er schweigt im Normalfall und tut nichts, wenn das Plugin
ausgeschaltet ist. Der Reiter *Test* prüft, ob der Eintrag überhaupt angekommen
ist — und ob er eine **Datei** ist.

**Weiteres:** Konfiguration ohne Neustart (`SIGHUP`; nur ein Portwechsel braucht
noch einen) · Rückmeldung `OK`/`ERR` auf dem TCP-Befehlsweg · Kappung des
Datenpunkt-Protokolls bei 512 kB, mit Knopf zum Leeren · Einstellungen sichern
und zurückspielen · Ausgabeformat als Auswahlfeld (`none`/`data`/`csv`/`fhem`)
· Multicast-Gruppe wieder wählbar · vollständige, filterbare Datenpunkttabelle
· Aufräumen retained gebliebener Themen · periodischer Vollabzug (ab Werk aus).

**Ein Vorschlag ist nur zur Hälfte umgesetzt, und das steht hier:** Die
**Störcode-Tabelle** (Datenpunkt 372) ist gebaut, aber **leer ausgeliefert**. Die
Zuordnung steht in der Wolf-Dokumentation, nicht im Plugin — und sie wurde
bewusst nicht erfunden. Wer sie hat, trägt sie in
`config/plugins/<ordner>/wolf_stoercodes.csv` ein; dort überlebt sie ein Update.
Die Form steht in `bin/wolf_stoercodes.csv`.

### Der Tippfehler im Gerätenamen

Der Datenpunkt 372 hieß in den Firmwaretabellen 1.8 und 1.9 **„Allgmein“**.
Er heißt jetzt **„Allgemein“**. Damit wandert genau ein MQTT-Thema:

    <präfix>/Allgmein/Zuletzt/aktiver/Störcode
    <präfix>/Allgemein/Zuletzt/aktiver/Störcode

Wer diesen Datenpunkt benutzt, zieht den virtuellen Eingang nach. Der alte Wert
bleibt retained im Broker stehen — dafür gibt es im Reiter *MQTT* das
Aufräumen.

### Was falsche Werte erzeugt hat

- **Die KNX-Kennung `0x7FFF` wurde zu 670760,96.** Der Dateikopf von
  `pdt_knx_float` nennt sie seit jeher als Kennzeichen für *ungültige Daten*;
  geprüft wurde sie nie. Ein abgezogener oder defekter Fühler lieferte damit
  einen Extremwert in die Loxone-Regelung — und der sah aus wie ein Messwert.
  Jetzt wird nichts gesendet und eine Meldung geschrieben.
- **`100;abc` hat den Datenpunkt ausgeschaltet.** Der Vergleich `$data < 0`
  machte aus einer Zeichenkette eine 0, die Prüfung bestand, und
  `pack("C", $data)` erzeugte das Byte `0x00`. Der Befehl wirkte, nur anders
  als gemeint, und im Protokoll stand kein Wort davon. Jetzt abgewiesen.
- **Der Fehlerwert `-1` wurde zu einem Telegramm.** `to_pdt_time` und
  `to_pdt_date` gaben ihn im Fehlerfall zurück, `parseInput` reichte ihn
  ungeprüft weiter, und auf dem Bus kamen die ASCII-Zeichen `2d 31` an.
- **`12:30:00` wurde zu „Sonntag 00:00:00“.** Ohne Wochentag lieferte
  `split / /` nur ein Feld, die Bereichsprüfungen behandelten `undef` als 0,
  und ein unbekannter Wochentag ergab über `-1 << 5` den Tag 7. KNX kennt
  Tag 0 — eine Angabe ohne Wochentag ist jetzt gültig, ein falscher Wochentag
  nicht.
- **Beim Kodieren fehlte der Bereichsschutz.** Der Exponent war nicht
  begrenzt; aus 700000 wurde −9,8. Nachgerechnet kamen schon die im Code
  dokumentierten Bereichsgrenzen nicht heil durch die eigene Kodierung.
- **Die Fehlerkennung sah das Wertfeld nicht an.** `ERR:NoResult` und
  `ERR:TypeNotFound` landen dort — auf den Wegen `fhem` und `csv` gingen sie
  als „Wert“ an den Miniserver.

### Verbindung und Rahmen

- **Eine zweite TCP-Verbindung hat die bestehende, gesunde hinausgeworfen.**
  Solange schon ein Client stand, wurde der Annahmezweig übersprungen; die
  wartende Verbindung blieb im Rückstau, `can_read` feuerte dauernd, und der
  Abbruchzähler riss die alte Verbindung binnen Millisekunden ab. Gemessen:
  26 von 30 folgenden Telegrammen wurden nie mehr verarbeitet. Der häufigste
  Auslöser im Alltag ist das ISM8 selbst, das nach einer Netzstörung neu
  verbindet. Jetzt werden mehrere Verbindungen nebeneinander gehalten, jede
  mit eigenem Puffer; abgeräumt wird eine erst, wenn die Gegenstelle sie
  wirklich schließt. Der Abbruchzähler ist ersatzlos entfallen.
- **Telegramme über Puffergrenzen gingen verloren.** Was ein einzelner `recv`
  lieferte, galt als vollständige Telegrammfolge. Ein Telegramm, das sich auf
  zwei Lesevorgänge verteilte, wurde in **beiden** Hälften verworfen — und da
  4096 kein Vielfaches der Telegrammlänge ist, trat das beim Vollabzug
  planmäßig ein. Jetzt wird angesammelt und nur zerlegt, was vollständig da
  ist.
- **Der Pull-Request hat 22 Byte behauptet und war 17 lang.** Zwölf Elemente,
  eine Vorlage für siebzehn, fünf stillschweigende Nullbytes. Das Längenfeld
  wird jetzt aus dem Rahmen gerechnet.
  **Offen und ausdrücklich nicht gemessen:** ob das ISM8 hinter `F0 D0` noch
  Nutzdaten erwartet. Dort stehen wie bisher Nullbytes; erfunden wurde nichts.
- **Ein misslungener UDP-Versand hat den ganzen Server beendet** — ein
  `or die` auf der Zeile, durch die jeder Weg zum Miniserver läuft.
- **MQTT wurde geprüft, nachdem es benutzt war.** War der Broker beim
  Hochfahren nicht erreichbar, starb der Dauerläufer, bevor die ISM8-Ports
  offen waren; der Wächter gab nach zwanzig Anläufen endgültig auf.
- **Der Online-Zustand geht jetzt `retain`** und wird einmal beim Start
  angesagt. Ein Miniserver, der sich nach dem Plugin verbindet, sah ihn sonst
  erst beim nächsten Wechsel.
- `SIGPIPE` wird ignoriert, `SIGTERM` meldet `online;0` und schließt das
  Protokoll — ein `LOGEND` kam in der ganzen Datei nicht vor.

### Oberfläche

- **Kein Merkmal gegen fremde Absender.** Zwölf Formulare, kein Wachposten:
  ein POST von einer fremden Seite mit `save=1` setzte `enable` auf 0,
  schaltete MQTT und Direktausgabe ab und hielt den Server an. Jetzt ein
  Merkmal je Formular und **ein** Wachposten davor.
- **Ein unvollständiger POST setzte Ports auf die Vorgabe** statt auf den
  bestehenden Wert. Und unzulässige Eingaben wurden stillschweigend
  zurechtgebogen; sie werden jetzt gesammelt beanstandet, ohne das Speichern
  der übrigen Felder zu verhindern.
- **Zwei Vorgabelisten widersprachen sich** in zwei von elf Werten (`output`,
  `mqtt`). Fehlte ein Schlüssel in der Datei, zeigte die Oberfläche einen
  Betriebszustand an, den es nicht gab.
- **`%MS_IP%` wurde nie ersetzt.** Der Platzhalter stand in der
  mitgelieferten Konfiguration, kein Installationsskript ersetzte ihn, und
  die Adressprüfung setzte still `239.7.7.77`. Bis zum ersten Speichern
  gingen die UDP-Daten damit an die Multicast-Gruppe statt an den
  Miniserver.
- **Die MQTT-Ausgangsvorlage wurde auch mit Port 0 ausgeliefert** — die
  Oberfläche warnte davor und der Knopf daneben lieferte sie trotzdem. Eine
  Vorlage ohne einen einzigen Datenpunkt ebenso.
- **Die Themenliste im Reiter Test nannte acht Themen, die nie erscheinen.**
- Ein Reiterklick verwarf Eingaben in den anderen Reitern (`preventDefault`
  fehlte). Die Reiterleiste ist wieder für `hausstandard_pruefen.py`
  messbar. Knöpfe tragen `!important` und je Gruppe eine eigene Hover-Farbe.
- Der Konfigurationsleser der Oberfläche hält sich an dieselbe
  Kommentarregel wie der Dienst — vorher waren es zwei Leser derselben Datei
  mit verschiedenen Regeln.

### Kleineres

- Der Doppelt-senden-Filter verglich den Zeitstempel mit und prüfte nur gegen
  den unmittelbaren Vorgänger; jetzt je Datenpunkt.
- MQTT-Weg und UDP-Weg tragen dieselben Werte — vorher wichen sie bei
  Uhrzeit, Datum und den beiden Ucount-Typen ab.
- Eine unbekannte Firmware (`fw_version 1.6`) hat das Plugin dauerhaft
  getötet; jetzt Rückfall auf 1.8 mit Meldung.
- `enable` wird mitgeschrieben, wenn der Dienst die Konfiguration neu anlegt.
- `wolf_server status` prüft beide Prozesse, `stop` misst seine Wirkung.
- Sieben Helfer ohne Aufrufer entfernt; `create_logdir` wird jetzt wirklich
  gerufen.
- Bytefolgemarke aus `wolf_datenpunkte_15.csv`, `defined(&ReusePort)` in
  `ism8i_comtest.pl` berichtigt, deutsche Anführungszeichen im englischen
  Text.

### Was sich für bestehende Anlagen ändert

Drei Punkte, die an einer laufenden Anlage sichtbar werden können:

1. **Auf dem UDP-Weg `data`** gehen Uhrzeit und Datum jetzt als Zahl hinaus
   statt als Text (`Mo 12:30:00`), und die beiden Ucount-Typen aufbereitet
   statt roh. Betroffen sind in Firmware 1.9 siebzehn Datenpunkte.
2. **Auf dem Weg `fhem`** enthalten Werte keine Leerzeichen mehr
   (`Heiz-_Warmwasserbetrieb`) — das Format trennt Name und Wert durch ein
   Leerzeichen, die Werte enthielten selbst welche.
3. **Ein defekter Fühler sendet keinen Wert mehr**, statt 670760,96 zu
   senden. In Loxone bleibt der letzte Wert stehen — wer das erkennen will,
   braucht die Ausfallerkennung (`online_timeout`, ab Werk aus).

Die Ports (12004, 12005, 35353) und die MQTT-Themen ändern sich **nicht**.

### Was an keiner echten Anlage gemessen ist

**Diese Fassung ist ohne ein ISM8 entstanden.** Alle 122 Prüfzeilen laufen
gegen Attrappen; jeder Prüfstand ist in beide Richtungen geeicht (rot auf
3.0.7, grün auf 3.0.8), aber ein Prüfstand misst den Quelltext, nicht die
Heizung. Was das offen lässt, steht hier zusammen — statt verteilt in den
Abschnitten darüber:

* **Der periodische Vollabzug wird ausgeschaltet ausgeliefert.** Der Rahmen
  lügt seit 3.0.8 nicht mehr über seine eigene Länge, aber ob das ISM8 die
  Nutzlast hinter `F0 D0` annimmt, ist ungemessen. Wer ihn einschaltet,
  probiert etwas aus.
* **Ob das MQTT-Gateway eine leere Nutzlast als Löschung weiterreicht**, ist
  ungemessen. Das Aufräumen sagt das in seiner eigenen Ausgabe.
* **Die Störcode-Tabelle ist leer.** Die Zuordnung steht in der
  Wolf-Dokumentation, nicht im Plugin — und sie wurde bewusst nicht erfunden.
* **Das Schreiben zurück zur Anlage** ist nur im Trockenlauf geprüft. Der
  läuft durch dieselbe Funktion wie der Ernstfall und sendet nichts.
* **Firmware 1.9** ist aus den Tabellen abgeleitet, nicht an einem Gerät
  gesehen. Die Erkennung meldet nur den Fall „Tabelle zu alt“; ist sie zu
  neu, kommen die zusätzlichen Kennungen nie an, und Ausbleiben ist kein
  Befund.
* **Langzeitverhalten** — Speicher und Verbindungsabbrüche über Tage — ist
  nicht beobachtet.

**Wer ein ISM8 hat, kann hier mehr beitragen als jeder weitere Prüfstand.**
Der Reiter *Test* zeigt siebzehn Selbstprüfungen und die empfangenen Werte;
ein Bildschirmfoto davon, zusammen mit Firmwarestand und Heizungstyp, genügt
für eine Rückmeldung:

    https://github.com/timanders22/LoxBerry-Plugin-WOLF-ISM-NG/issues

Besonders wertvoll: eine Störcode-Zuordnung aus der Wolf-Dokumentation, und
ob der Vollabzug an einem echten Gerät etwas auslöst.

## Umstieg auf 3.0.0 — bitte vor dem Update lesen

> **Diese Fassung heißt anders und wird deshalb nicht als Update angeboten.**

Ordner und MQTT-Thema hießen bisher `wolfism8` — genauso wie in dem Plugin,
aus dem diese Fassung hervorgegangen ist. Wer beide installiert hatte, bekam
die Datenpunkte zweier Installationen unter denselben Themen. Ab 3.0.0 heißt
beides `wolf_ng`.

Zwei Folgen:

1. **LoxBerry sieht ein anderes Plugin.** Die Kennung entsteht aus Autorname,
   E-Mail und Plugin-Name. Eine vorhandene Installation bekommt dieses Update
   **nicht** angeboten und muss einmal von Hand installiert werden.
2. **Die MQTT-Themen wandern:**

       wolfism8/<Gerät>/<Datenpunkt>   →   wolf_ng/<Gerät>/<Datenpunkt>
       wolfism8/online                 →   wolf_ng/online

   Jeder virtuelle Eingang im Miniserver, der darauf hört, muss nachgezogen
   werden. **An den Ports (12004, 12005, 35353) ändert sich nichts**, der
   UDP-Weg bleibt also unberührt.

Das Repository heißt jetzt `LoxBerry-Plugin-WOLF-ISM-NG`.

## Version 2.5.2 — nachgemessen und korrigiert

Vierzehn Punkte aus einer Durchsicht. Neun trafen zu, drei teilweise, zwei
nicht.

### `use bignum` kostete Faktor 1100

Der schwerste Fund. Das Pragma macht aus jeder Zahl im lexikalischen Bereich
ein `Math::BigInt`/`BigFloat`-Objekt — auch aus Schleifenzählern, Bitmasken
und Schiebeoperationen. Nachgemessen mit der KNX-Float-Dekodierung dieses
Plugins, 200 000 Durchläufe:

| | Dauer |
|---|---|
| ohne `bignum` | **0,053 s** |
| mit `bignum` | **58,621 s** |

Der Vorschlag sprach von „einem Vielfachen" — es ist rund das
Elfhundertfache. Gegenprobe auf die Werte: dieselben Rechnungen mit und ohne
Pragma liefern zeichengleich dasselbe Ergebnis, auch an den Rändern (0,
65535, 2147483647, 4294967295). Das ist auch zu erwarten — KNX liefert 16-
und 32-Bit-Werte, die in einem Perl-Integer und in einem `double` exakt
darstellbar sind. Genauigkeit geht keine verloren.

`use diagnostics;` ist ebenfalls entfallen (0,13 s Startzeit, vor allem aber
seitenlange Erklärungen zu jeder Warnung im Protokoll).

### `to_pdt_time` zerlegte die Uhrzeit falsch

Trifft zu und ist ein echter Fehler: `split / /, $d[1]` auf `"HH:MM:SS"`
liefert **ein** Feld, `$min` und `$sec` blieben `undef`. Jeder Zeit-Schaltbefehl
schickte damit Müll an den Heizungsbus. Jetzt `split /:/`.

### Absturz bei getrenntem ISM8i

Trifft zu. `$wolf_client->send(...)` ohne Prüfung war bei fehlender
Verbindung ein *„Can't call method \"send\" on an undefined value"* — und
damit das Ende des ganzen Servers, nicht nur dieses einen Befehls. Geprüft
wird jetzt an beiden Stellen (MQTT-Befehl und Pull-Request).

### Verbindungsabbruch — Befund richtig, Abhilfe hätte geschadet

Beanstandet war, bei null gelesenen Bytes solle sofort abgebaut werden statt
zehnmal zu zählen. Der Befund stimmt: `can_read` feuert bei geschlossenem
Socket sofort wieder, gemessen **10 Runden ohne Pause**.

Die vorgeschlagene Abhilfe wäre aber falsch gewesen. Null Bytes heißen
**zweierlei**, und die Unterscheidung steht nicht in der Länge, sondern im
Rückgabewert von `recv`. An einem echten Socket gemessen:

| Lage | `recv` | Länge | `errno` |
|---|---|---|---|
| Verbindung offen, nichts da | **undef** | 0 | EAGAIN (11) |
| Gegenstelle hat geschlossen | **definiert** | 0 | 0 |

Bei null Bytes bedingungslos abzubauen hätte also auch eine gesunde
Verbindung bei einem Weckruf ohne Daten weggeworfen. `read_wolf_messages`
liefert jetzt `-1` für „Gegenstelle zu, sofort abbauen" und `0` für „diesmal
nichts, weiter warten".

### Weitere zutreffende Punkte

**`loadConfig` verwarf zu viel.** `if ($line !~ m/#/)` warf jede Zeile weg,
in der irgendwo ein Doppelkreuz stand — ein Kommentar hinter dem Wert
reichte, und die Einstellung fiel stillschweigend auf den Vorgabewert
zurück. Jetzt zählt nur noch ein Doppelkreuz am Zeilenanfang. Der Hinweis in
der Kopfzeile der erzeugten Konfigurationsdatei, der genau diese Einschränkung
beschrieb, ist mit angepasst.

**Doppelter Shebang** in `ism8i_comtest.pl` (Zeile 1 und 7) — entfernt.

**Konfiguration nicht atomar** geschrieben. Fällt der Serverprozess in das
Fenster zwischen Kürzen und Füllen, liest er eine halbe Datei und fällt auf
lauter Vorgabewerte zurück — andere Ports, andere Firmware-Fassung. Jetzt
temp und `rename`.

**Sicherung beim Upgrade in `/tmp`.** Dass `/tmp` flüchtig ist, stimmt.
Nicht zutreffend ist der übliche Zusatz, `$1` sei der vom Installer
bereitgestellte Ordner: `$1` ist eine zehnstellige Zufallskennung
(`&generate(10)` in `plugininstall.pl`), der absolute Arbeitsordner kommt als
**sechstes** Argument — das dieses Skript oben ohnehin schon einliest.
Gesichert wird jetzt dorthin, mit Rückfall auf den alten Weg. Beide Wege
nachgestellt: Ports, Firmware-Fassung und Freigabe überstehen den
Schadensfall.

### Teilweise

**Log-Tail über `tail`.** Der Speicherhinweis war berechtigt — mit
eingeschalteter Datenpunkt-Protokollierung wächst die Datei schnell. `tail`
ist aber der langsamste der drei Wege (rund 1,9 ms gegen 0,05 ms beim
Rückwärtslesen mit `fseek`). Umgestellt auf `fseek`.

**Barrierefreiheit der Datenpunkttabelle.** Die Behauptung, die
Schreibbarkeit werde „nur über farbige Status-Spalten" dargestellt, trifft
nicht zu — dort stand schon immer Text, nämlich die Herstellerschreibweise
`Out/-`, `-/In`, `Out/In`. Verständlich war der Text nur nicht. Daneben steht
jetzt ein Wort in Klartext: *nur lesen*, *nur schreiben*, *lesen und
schreiben*.

### Was nicht zutraf

**`postinstall.sh` sei leer und müsse `chmod +x` setzen.** Die Datei ist ein
Gerüst aus Variablenzuweisungen — insofern tut sie tatsächlich nichts. Das
`chmod` braucht sie aber nicht: der Installer setzt die Rechte selbst,
`plugininstall.pl` ruft nach dem Kopieren
`setrights("755", "1", "$lbhomedir/bin/plugins/$pfolder", "BIN files")` auf,
und die `1` steht für rekursiv.

**`ARCHITECTURE=raspberry,x86` schließe 64-Bit-Systeme aus.** Der aktuelle
Installer liest `SYSTEM.ARCHITECTURE` zwar aus (`$parch`), benutzt den Wert
danach an **keiner einzigen Stelle**. Auf `false` gesetzt wurde er trotzdem —
der Eintrag war unwahr, und ältere oder künftige Fassungen könnten ihn sehr
wohl auswerten.

**Token-Konzept für einen Webhook.** Das Plugin hat keinen HTTP-Endpunkt; es
hört auf TCP-Sockets, wie das ISM8i-Protokoll es vorgibt. Der Vorschlag
beginnt mit „wenn Loxone-Befehle künftig auch über HTTP abgebildet werden
sollen" — das ist eine Anregung für eine andere Bauform, kein Mangel an
dieser.

## Version 2.5.1 — Abspaltung, Hausstandard, zwei Sprachen

- **Zweisprachig, deutsch und englisch.** In 2.5.0 stand `templates/lang` als
  leerer Ordner da — das Gerüst war gebaut, gefüllt hat es niemand; sämtliche
  Texte lagen im `index.php`. Jetzt gehen **183 Schlüssel** durch `wi_t()`,
  beide Dateien sind deckungsgleich, Englisch ist die Rückfallebene für jede
  Sprache ohne eigene Datei.
  Zwei Schreibweisen mit Absicht: Die Abschnitte der Oberfläche enthalten HTML
  samt Entitäten, der Abschnitt `[PRUEF]` mit den Testausgaben nicht — der wird
  von `wi_e()` maskiert, eine Entität stünde dort wörtlich da.
  Mehrzeilige Ausgaben stehen als ein Schlüssel **je Zeile**; INI-Werte über
  mehrere Zeilen wären mit `INI_SCANNER_RAW` eine Wette auf den Parser.
- **Ein toter Verweis dabei gefunden.** Die Meldung „noch kein Datenpunkt im
  Protokoll" verwies zur Abhilfe auf einen Knopf *Verbindung zum ISM8 prüfen* —
  den gibt es im Reiter *Test* nicht. Der Hinweis zeigt jetzt auf
  *Multicast 20 s mitlesen*.
- **Reiter sind echte Verweise** mit serverseitig gesetztem `sm-active`. Vorher
  waren es `<div>`-Elemente, und da alle Flächen bis zum Lauf des JavaScripts
  auf `display:none` stehen, war die Seite ohne JavaScript vollständig leer.
- **Die Modulprüfung prüfte am Bedarf vorbei.** Die Diagnose *Umgebung und
  Perl-Module* fragte nach `Config::Simple` — das Wort kommt im ganzen Plugin
  kein einziges Mal vor. `List::MoreUtils` dagegen fehlte in der Liste **und**
  in `dpkg/apt`, obwohl `wolf_ism8i.pl` es in Zeile 14 ohne `eval` lädt und
  `first_index` in Zeile 1315 wirklich braucht. Auf einem LoxBerry ohne dieses
  Modul startet der Server nicht — und die Diagnose hätte „alles vorhanden"
  gemeldet. Geprüft und angefordert wird jetzt, was die Skripte tatsächlich
  laden: `List::MoreUtils`, `IO::Socket::Multicast`, `Math::Round`,
  `Net::MQTT::Simple`, `HTML::Entities`, `IO::Select`.
- **Prozesserkennung** über PID-Datei und argumentweisen Vergleich gegen
  `/proc/<pid>/cmdline` statt `pgrep -f`. Ein Suchmuster wie `wolf` trifft auch
  fremde Prozesse; `cron.php` heißt bei einem Dutzend Plugins so.
- **`uninstall`** ergänzt, **eigenes Symbol** für die Abspaltung (sichtbar anders
  als das Original), CSS-Klassen auf das `sm-`-Schema vereinheitlicht und
  `data-role="none"` an **allen 39** Bedienelementen — sonst baut jQuery Mobile
  die Formulare um und die Oberfläche sieht auf jedem Gerät anders aus.
- Geprüft gegen **PHP 7.4 und PHP 8.1**: beide Fassungen liefern zeichengleiche
  Ausgabe ohne eine einzige Meldung, in beiden Sprachen.

## Version 2.5.0 — Oberfläche neu

- **Neue Oberfläche als `index.php`** mit vier Reitern: *Einstellungen*,
  *Einbindung in Loxone*, *Test*, *Logdateien*. Die alte Perl-CGI-Oberfläche
  (`index.cgi`, `ajax.cgi`, HTML::Template, zwei Sprachdateien) entfällt.
- **Reiter „Einbindung in Loxone"** erklärt in vier Schritten, wie die Werte in
  den Miniserver kommen, zeigt die Datenpunkttabelle der eingestellten Firmware
  mit dem jeweiligen MQTT-Thema und bündelt die vier Vorlagen-Downloads.
- **Reiter „Test"** nach Hausstandard mit drei Gruppen und Legende: *Ansehen*
  (grün), *Technische Auskunft* (blaugrau), *Löst etwas aus* (orange).
  Geprüft werden Watchdog und Auswertungsmodul getrennt, die beiden
  Netzwerkports, die benötigten Perl-Module und das MQTT-Gateway.
- **MQTT ist die Voreinstellung**, die TCP/UDP-Direktausgabe ist ab Werk aus.
- **Loxone-Vorlagen ohne `LoxBerry::LoxoneTemplateBuilder`.** Das Perl-Modul
  steht in PHP nicht zur Verfügung; die drei Bausteine (VirtualInUdp,
  VirtualInHttp, VirtualOut) sind in `wi_lib.php` nachgebaut. Die Ausgabe wurde
  Byte für Byte gegen das Original geprüft.
- **Ein bewusster Unterschied:** Die Perl-Fassung ruft auf ihre fertige Ausgabe
  noch einmal `decode_entities()` auf, macht die XML-Maskierung also wieder
  rückgängig. Ein `&` oder ein Anführungszeichen in einem Datenpunktnamen hätte
  die Datei zerlegt. Hier bleibt die Maskierung stehen.
- **Datumsfehler behoben:** der Kommentar in den erzeugten Vorlagen nannte
  bisher stets den Vormonat — `localtime()` zählt den Monat ab null.
- **Auto-Update abgeschaltet.** `plugin.cfg` stand auf `AUTOMATIC_UPDATES=true`
  mit `RELEASECFG` auf dem Repository des Originalautors — LoxBerry hätte diese
  umgebaute Fassung beim nächsten Update-Lauf durch die Originalversion ersetzt.
  Schalter auf `false`, beide URLs geleert.

## Aus Version 2.4.0 übernommen

- **Firmware 1.9**: `bin/wolf_datenpunkte_19.csv` mit den Datenpunkten 212–250
  (Wärmepumpe 2–4, BWL-1-S/CHA), Auswahl 1.9 in den Einstellungen, HVACMode- und
  HVACContrMode-Tabellen für 1.9 erweitert.
- **Fehler in `wolf_ism8i.pl`**: `$hash{ism8i_ip}` speicherte das Socket-Objekt
  statt der IP; Tippfehler in `loadConfig`; zwei fehlende undef-Prüfungen im
  Ereignisumlauf (ein Reconnect des ISM8 wurde nie angenommen, ein
  Verbindungsabbruch führte zur 100-%-Schleife); Kommando-Socket wurde nach
  `shutdown` nicht geschlossen; unbenutzte `$day_str` in `pdt_time`.
- **`ism8i_comtest.pl`**: UTF-8-BOM vor dem Shebang entfernt.
- **`daemon` und `postupgrade.sh`**: Absturz bei fehlendem `enable`-Eintrag
  abgefangen, awk-Muster auf `/^enable /` präzisiert.
- **Versionsversatz behoben**: `plugin.cfg` stand auf 2.1 bei `release.cfg` 2.2 —
  das hätte nach Einschalten des Auto-Updates eine Endlosschleife ausgelöst.

## Unterstützte Firmware

1.4, 1.5, 1.7, 1.8, 1.9 — im Plugin einstellbar, Datenpunktlisten in
`bin/wolf_datenpunkte_XX.csv`. Die eingestellte Version muss zu der passen, die
in der Weboberfläche des ISM8 steht, sonst stimmen die Datenpunktnummern nicht.

## Dateien

| Datei | Zweck |
|---|---|
| `webfrontend/htmlauth/index.php` | Oberfläche, vier Reiter |
| `webfrontend/htmlauth/wi_lib.php` | Konfiguration, Datenpunkte, Loxone-XML |
| `webfrontend/htmlauth/wi_test.php` | Aktionen des Reiters Test |
| `bin/wolf_ism8i.pl` | Auswertungsmodul, unverändert aus 2.4.0 |
| `bin/wolf_server`, `bin/wolf_watchdog.sh` | Start, Stopp, Überwachung |
| `bin/wolf_ansage.php` | Ansage bei Störung und Ausfall, alle fünf Minuten aus `cron/cron.05min` |
| `webfrontend/htmlauth/sprachausgabe.php` | gemeinsame Sprachausgabe (Abschrift, nicht von Hand ändern) |
| `bin/wolf_datenpunkte_1*.csv` | Datenpunkttabellen je Firmware |
| `config/wolf_ism8i.conf` | Konfiguration, Format unverändert |

Das Format der Konfigurationsdatei bleibt bewusst wie bisher (`schlüssel wert`,
durch Leerzeichen getrennt), damit `wolf_ism8i.pl`, `daemon` und
`postupgrade.sh` ohne Anpassung weiterlesen.

**Wichtig zum Dateiformat:** `loadConfig()` überspringt seit 2.5.2 nur noch
Zeilen, die **mit** einem `#` beginnen. Dieser Absatz beschrieb bis 3.0.7 noch
die alte Regel — im selben README, in dem die Änderung weiter oben steht.
Kommentare hinter einem Wert bleiben trotzdem unzulässig: die Zeile hätte dann
drei Felder statt zwei, und der Server verwirft sie.
