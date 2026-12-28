# EVCC für LoxBerry

Ein LoxBerry-Plugin, das [EVCC](https://evcc.io/) auf dem LoxBerry einrichtet
und seine Werte in die Form übersetzt, die der Loxone-Energiemanager erwartet.

EVCC hat sich als herstellerübergreifender Standard für das PV-Überschussladen
etabliert. Es kann das gut und braucht dafür keine Hilfe. Was fehlt, ist der
Weg nach Loxone: EVCC rechnet in Watt und veröffentlicht unter eigenen Namen,
der Energiemanager will Kilowatt an vier bestimmten Anschlüssen. Dieses Plugin
ist der Übersetzer dazwischen.

## Neu in 0.9.72

- **EVCC angehalten ist kein Ausfall:** Wer EVCC im Reiter Test selbst anhält, bekommt keine Meldung mehr, EVCC liefere keine Daten. Der Healthcheck nennt diesen Zustand jetzt einen Hinweis, keinen Fehler. Startet EVCC wieder, gilt die Überwachung wie zuvor.
- **Ausfall erst nach fünf beobachteten Minuten:** Nach einem Neustart des LoxBerry oder einer langen Pause genügt ein einzelner Fehlversuch nicht mehr für eine Meldung. Die Zeit, in der der LoxBerry aus war, zählt nicht mit.
- **Ausfall nach einem Neustart:** Kommt EVCC nach einem Neustart des LoxBerry nicht mehr hoch, wird das jetzt nach fünf Minuten gemeldet. Bisher blieb es still, bis EVCC wieder einmal geantwortet hatte. War der Ausfall schon vor dem Neustart gemeldet, kommt er nicht noch einmal.
- **Startfehler nur einmal gemeldet:** Derselbe Startfehler von EVCC wird nach einem Neustart des LoxBerry oder einem Update nicht noch einmal gemeldet. Neu gemeldet wird erst, wenn EVCC dazwischen mindestens fünf Minuten fehlerfrei lief.
- **Healthcheck und Startfehler:** Meldet EVCC einen Startfehler, zeigt der Healthcheck ihn jetzt immer an. Bisher stand dort unter Umständen nur, dass noch etwas einzurichten sei.
- **Mehrere Schreiber:** Die LoxBerry-Meldung, dass mehrere Programme EVCC steuern, kommt nur noch, wenn ein weiterer Schreiber dazukommt. Bisher kam sie bei jeder Unterbrechung derselben Runde erneut. Vergessen werden die Schreiber erst, wenn einen Tag lang nur einer davon Befehle geschickt hat. Schalten Sie die Meldung ein, während schon mehrere Schreiber Befehle schicken, kommt sie jetzt auch; bisher blieb sie aus.
- **Ansagen und SignalBot:** Steht dieselbe Meldung mehrfach in der Warteliste, geht sie nur einmal hinaus. Was während einer laufenden Ansage dazukommt, geht gleich danach hinaus und bleibt nicht liegen. Tritt dieselbe Störung kurz nach ihrem Ende wieder ein und hält an, kommt die zweite Meldung, sobald die eingestellte Sperre („Dieselbe Meldung frühestens wieder nach“) vorbei ist; bisher blieb sie aus. Wird eine Meldung eingeschaltet, während die Störung schon besteht, kommt sie nach der üblichen Wartezeit einmal; bisher blieb sie aus. Ist der MQTT-Broker gerade nicht erreichbar, geht die Meldung an SignalBot hinaus, sobald er wieder da ist; bisher ging sie verloren.
- **„Fertig geladen“ nur für das Auto, das geladen hat:** Ändert sich in EVCC die Reihenfolge der Ladepunkte, während ein Auto lädt, kommt für ein anderes, schon volles Auto keine Meldung mehr.
- **Healthcheck bei voller oder gesperrter Speicherkarte:** Lassen sich Daten- oder Konfigurationsordner des Plugins nicht beschreiben, nennt der Healthcheck das jetzt als Warnung.
- **LoxBerry-Benachrichtigung geht nicht mehr verloren:** Nimmt der Webserver des LoxBerry sie gerade nicht an, etwa kurz nach einem Stromausfall, versucht es das Plugin später erneut. Sie zählt im LoxBerry jetzt als Meldung dieses Plugins; bisher zählte sie als Meldung des Systems. Danach richtet sich, ob der LoxBerry dazu eine E-Mail schickt.

## Neu in 0.9.71

- **Neu – Zustand im Healthcheck des LoxBerry:** Das Plugin meldet dem LoxBerry selbst, ob es arbeitet. Geprüft wird, ob EVCC antwortet, ob es ohne Fehler gestartet ist, ob es einen Ladepunkt führt und ob die Einstellungen des Plugins lesbar sind. Zu sehen ist das in LoxBerry unter *Healthcheck*.
- **Verlorene Einstellungen kommen von selbst zurück:** Ist die Einstellungsdatei nach einem Stromausfall leer oder beschädigt, holt das Plugin sie beim nächsten Abruf oder beim Öffnen der Seite unverändert aus der Zweitschrift zurück. Bisher blieb eine geleerte oder mit Nullbytes gefüllte Datei liegen.
- Fehlt in der `general.json` die Angabe, ob das MQTT-Gateway von selbst startet (LoxBerry 3.0), gilt es jetzt wie bei LoxBerry selbst als eingeschaltet. Bisher meldete das Plugin dort zu Unrecht, das Gateway sei aus.
- Wird eine abgebrochene Aktualisierung wiederholt, etwa nach einem Stromausfall, kommen Einstellungen und Daten auf den Stand davor zurück.
- Springt die Uhr des LoxBerry während einer Aktualisierung zurück, ruht der Hintergrundlauf trotzdem bis zu ihrem Ende. Bisher konnte er mitten in der Aktualisierung anlaufen.

## Neu in 0.9.70

- **Berichtigt:** Im Reiter *Test* war die Zeile zum Abgleich von Reiterleiste, Bereichen und Positivliste seit der letzten Fassung rot, obwohl nichts fehlte. Die Zeile suchte noch die frühere Schreibweise im eigenen Quelltext.

## Neu in 0.9.69

- **Berichtigt – ungültige Angaben zur Sprachausgabe:** Steht in der Konfigurationsdatei ein ungültiger Wert (etwa der Port 0 nach einer Bearbeitung von Hand), gilt die Ansage als ausgeschaltet. Bisher arbeitete das Plugin mit dem ungültigen Wert weiter. Der gelbe Kasten über den Reitern nennt das Feld und den Stand, der wirklich gilt.
- **Neu – Reiter Schaubild:** Er zeigt jeden Ladepunkt mit Fahrzeug, Lademodus, Leistung und Ladeplan, den Ladestand von Fahrzeugen und Hausspeicher als Ring, die Strompreise der kommenden Stunden mit der Preisgrenze zum Ziehen, die gesendeten Ladepläne mit Ziel und Uhrzeit, den Energiefluss und die Statistik. Schalten aus dem Schaubild ist ab Werk aus, und der Haken „Steuerung aus Loxone zulassen“ gilt weiter; der Probelauf zeigt, was gesendet würde. Weist die Schreiber-Wache fremde Schreiber ab, braucht das Schaubild den Eintrag „schaubild“ in der Liste der erlaubten Schreiber. Darunter stehen die letzten 20 Befehle mit Quelle und Ergebnis.
- **Berichtigt:** Nach einem Befehl aus Loxone fehlten Strompreise, Prognose und Statistik bis zum nächsten Abruf (`PREIS_OK=0`). Sie bleiben jetzt stehen, nur der übrige Zustand wird neu geholt.
- Beschriftungen sind mit ihrem Eingabefeld verbunden: Ein Klick auf den Text setzt den Cursor in das Feld, und ein Vorleseprogramm nennt es.
- Kommt ein Eingabewert als Liste statt als Text, antwortet das Plugin mit „400“ und einer Erklärung statt mit einer PHP-Meldung.
- Reiter *Test*: Ist ein Eintrag der Sprachausgabe ungültig, nennt die Prüfzeile ihn samt Grund. Bisher stand dort nur, dass die Ansage aus ist.

## Neu in 0.9.68

- Gemeinsames Sprachmodul 1.5.1 (Beitrag von Liver64, AWM-Abfuhr PR #4): Ist das Plugin Sonos4Lox auf demselben LoxBerry installiert und sind dort Zonen eingerichtet, wird die Sonos-Zone (Sprachausgabe und weitere Ausgabeziele) aus einer Liste gewählt statt von Hand eingetippt. Ohne Sonos4Lox bleibt das Eingabefeld. Ein gespeicherter Zonenname, den Sonos4Lox nicht mehr kennt, bleibt erhalten und wählbar.
- Interne Verweise in Kommentaren vereinheitlicht; am Verhalten ändert sich nichts.

## Neu in 0.9.66

- **Themen-Präfix auf einem gemeinsamen Bereich (Entscheidung des Hausherrn 23.11.2026 „Nur gemeinsame Bereiche“):** Ein MQTT-Präfix, das einer der gemeinsamen Bereiche unter `haus/` ist oder darin beginnt (`haus/<bereich>` bzw. `haus/<bereich>/…` für abfahrt, abfuhr, alarm, ansage, anwesenheit, energie, fahrzeug, kalender, klima, pv, raumklima, sonne, speicher, strompreis, szene, tag, tuer, usv, wetter), weisen Speichern im Reiter *MQTT* und das Zurückspielen einer Sicherung jetzt mit Namen ab: Dort liefern die Plugins einander Zustände ohne eigenes Präfix. `haus` allein und andere Präfixe unter `haus/` (etwa `haus/fenster`) bleiben erlaubt; Groß und Klein zählen wie bei MQTT. Ist ein solches Präfix schon gespeichert, ändert sich am Betrieb nichts – das Plugin sendet weiter darunter, nennt es einmal im Protokoll, und der Reiter *Test* zeigt die Zeile „Liegt das Themen-Präfix außerhalb der gemeinsamen Bereiche unter haus/?“ rot. Liste und Texte kommen aus dem gemeinsamen Modul `haus_bereiche.php`.
- **Gespeicherte Einstellungen, die beim Laden nicht gelten (Entscheidung des Hausherrn 23./24.11.2026, Regeln/05 „Lade-Beanstandungen“):** Trägt die Konfigurationsdatei einen ungültigen Wert, arbeitet das Plugin weiter mit einem gültigen, sagt es aber jetzt. Ein gelber Kasten über den Reitern nennt jetzt jedes Feld mit gespeichertem und verwendetem Wert, die Selbstprüfung im Reiter *Test* zeigt die Zeile „Gelten die gespeicherten Einstellungen beim Laden so, wie sie gespeichert sind?“ rot, und das Protokoll nennt die Namen einmal je Änderung. Bis 0.9.65 geschah das still – Takt und Grenzen wurden geklemmt, Zeichen aus dem MQTT-Thema entfernt, eine leere Adresse durch die Vorgabe ersetzt –, und das Anlegen des Aktionstokens sowie jedes Speichern schrieben die bereinigte Konfiguration in die Datei. Speichern behält bei einem genannten Feld, das Sie nicht ändern, den gespeicherten Wert, und die angezeigten Werte übernimmt nur der Knopf „Angezeigte Werte übernehmen“ mit gesetztem Haken. Token und Zugangsdaten erscheinen in keiner Meldung mit ihrem Wert, das Protokoll nennt keinen Wert. Gemeinsames Sicherungsmodul 1.3.0.
- **Statusmeldungen an SignalBot (Auftrag des Hausherrn 23.11.2026):** Im Reiter *Einstellungen* steht unter den Sprachansagen der neue Block „Meldungen an SignalBot“, ab Werk aus. Eingeschaltet schickt das Plugin dieselben Anlässe, die es ansagen kann – je Anlass eigener Haken, auch ohne eingerichtete Ansage – als Nachricht über MQTT an das Plugin SignalBot (Thema `haus/meldung/<ordner>`, nie retained; SignalBot ab 0.9.44 mit „Meldungen unter haus/meldung annehmen“ und diesem Ordner unter „Meldungen anderer Plugins annehmen von“). Dieselbe Meldung frühestens wieder nach der eingestellten Sperre (Vorgabe 60 Minuten), „wieder da“ nur nach einer gemeldeten Störung, höchstens 10 Nachrichten je Stunde, darüber eine Sammelzeile; die Nachtruhe stellt SignalBot. Ein Text, der wie ein Zugangsdatum aussieht, geht nicht hinaus. Der Knopf „Testmeldung senden“ prüft den Weg mit Quittung, die Zeile darunter nennt die letzte. Gemeinsames Modul `meldung.php`, Texte im Abschnitt `[SIGNALMELDUNG]`.

## Neu in 0.9.65

- Gemeinsames Sprachmodul 1.5.0 (Entscheidung des Hausherrn 22.11.2026): Die Nachtruhe der Ansagen kann an Nicht-Schultagen (Samstag, Sonntag, Feiertage, Ferien) später enden. Neues Feld „Nachtruhe an Nicht-Schultagen bis“ bei „Wann gesprochen wird“, ab Werk leer: Dann gilt die Zeit, die im Plugin Ferien und Feiertage eingestellt ist (MQTT-Thema `haus/ansage/nachtruhe_frei_bis`); ohne sie endet die Nachtruhe wie an Schultagen. Ob heute ein Schultag ist, sagt `haus/kalender/heute/frei` (nur bei `haus/kalender/datum` = heute); ohne diese Aussage zählen nur Samstag und Sonntag. Dringende Ansagen übergehen die Nachtruhe wie bisher. Ohne Vorgabe und ohne eigene Zeit ändert sich nichts.
- Reiter Test: neue Zeile zum Ende der Nachtruhe an Nicht-Schultagen (Quelle der Zeit, Art des heutigen Tages).

## Neu in 0.9.64

- Die Kopfzeile zeigt jetzt die installierte Fassung, einheitlich in allen Plugins.

## Neu in 0.9.63

- **Geändert – PHP-Abfrage der Upgrade-Marke nach der gemeinsamen Regel:** Die Bibliothek lässt die Marke einer laufenden Aktualisierung jetzt nach derselben Regel gelten wie der Minutentakt: nur, wenn sie eine Unixzeit enthält, die nicht in der Zukunft liegt und weniger als eine Stunde zurückliegt. Bis 0.9.62 galt jede liegende Marke, gleich wie alt und gleich welchen Inhalts; eine liegengebliebene Marke verhinderte dann dauerhaft, dass bei einer neuen Einrichtung ein Aktionstoken entsteht, und dass fehlende Einstellungen in die Konfiguration nachgetragen werden. Während einer laufenden Aktualisierung bleibt beides gesperrt wie bisher. Gemessen auf dem Arbeitsrechner (WSL mit PHP 8.3, Windows mit PHP 7.4 und 8.4) an zehn Fällen, die Fassung 0.9.62 zur Gegenprobe; am Gerät nicht gemessen.
- **Geändert – Installationsskripte fragen die Upgrade-Marke nach der gemeinsamen Regel:** `preinstall.sh`, `postinstall.sh` und `postupgrade.sh` erkennen eine laufende Aktualisierung jetzt nach derselben Regel wie Minutentakt und Bibliothek: nur an einer Marke mit einer Unixzeit, die nicht in der Zukunft liegt und weniger als eine Stunde zurückliegt. Bis 0.9.62 genügte, dass eine Marke lag, gleich wie alt und welchen Inhalts. Eine liegengebliebene Marke aus einer abgebrochenen Aktualisierung ließ eine spätere Neuinstallation dann wie eine Aktualisierung behandeln: Zweitschrift und Upgrade-Sicherung einer früheren Installation wurden nicht beiseitegelegt, die Befehlsbrücke wurde nicht gestartet, und die Schlussmeldung kündigte ein Zurückspielen an, das nicht kam. `postupgrade.sh` spielt die Sicherung nur zurück, wenn die Marke gilt; gilt sie nicht, bleibt die Sicherung liegen, und eine Warnung sagt, warum. Während einer laufenden Aktualisierung ändert sich nichts. Gemessen in einer Nachstellung auf dem Arbeitsrechner (WSL) an fünf Fällen (keine Marke, frisch, zwei Stunden alt, in der Zukunft, ohne Unixzeit), die Fassung vor dieser Änderung zur Gegenprobe; am Gerät nicht gemessen.

## Neu in 0.9.62

- **Geändert – gemeinsame Abfrage der Upgrade-Marke:** Der Minutentakt ruht während einer Aktualisierung jetzt mit dem gemeinsamen Block statt mit der eigenen Abfrage. Bisher hielt jede liegende Marke den Takt an, gleich wie alt; eine liegengebliebene Marke legte den Abruf dauerhaft still. `preupgrade.sh` schreibt die Marke jetzt mit der Unixzeit statt sie nur anzulegen. Ist die Marke eine Stunde oder älter, liegt sie in der Zukunft oder enthält sie keine Unixzeit, gilt sie nicht, damit eine abgebrochene Aktualisierung den Takt nicht dauerhaft stilllegt. Alle Plugins dieser Reihe fragen die Marke mit demselben Block ab. Es wirkt schon beim Update auf diese Fassung, denn der Installer legt die Takte der neuen Fassung vor der Lücke an, und das `preupgrade.sh` der neuen Fassung legt die Marke an. Gemessen in einer Nachstellung des Update-Ablaufs auf dem Arbeitsrechner (WSL); am Gerät nicht gemessen.
- **Geändert – Befehlsbrücke 1.0.3:** Während einer Aktualisierung legen Wächter und Start der Befehlsbrücke nichts mehr an. Bis 1.0.2 entstanden in der Lücke `befehle/`, die Optionsdateien und die Sperrdatei, bevor die Marke den Start abwies. Gemessen in einer Nachstellung auf dem Arbeitsrechner (WSL); am Gerät nicht gemessen.
- **Gemeinsames Sprachmodul 1.4.4:** Das Modul bringt einen gemeinsamen Weg mit, die Einstellungen der Sprachausgabe in der Konfiguration zu prüfen: unbekannte Einträge verwerfen, jeden ungültigen Eintrag einzeln nennen und alles mit denselben Sätzen melden. Dieses Plugin ruft diesen Weg nicht auf; an seinem Verhalten ändert sich dadurch nichts. Gemessen auf dem Arbeitsrechner: Abschrift byte-gleich mit der Stammfassung 1.4.4, Abschnitt [ANSAGE] der Sprachdateien um die drei Sätze dieses Wegs ergänzt und gleich der Textdatei 1.4.4 (317 Schlüssel), Syntax unter PHP 7.4 und 8.4; am Gerät nicht gemessen.

## Neu in 0.9.61

- **Einstellungen sichern und zurückspielen mit dem gemeinsamen Sicherungsmodul 1.2.11 statt 1.2.9:** Neu in 1.2.10 ist, dass ein leerer Wert auch in einem Teil der Sicherung, der nur aus einem einzelnen Wert besteht (etwa einem Zugangsschlüssel in einer eigenen Datei), einen gesetzten Wert nicht mehr überschreibt; er bleibt stehen und wird in der Meldung genannt. Dieses Plugin führt keinen solchen Teil; an seinem Verhalten ändert sich dadurch nichts. Gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4 (3 Vorfassungen zurückgespielt). Am Gerät nicht gemessen.
- **Sicherungsmodul 1.2.11:** Wandelt ein Plugin beim Zurückspielen eine Sicherung aus einer Textdatei um, sagt die Meldung das jetzt mit einem gemeinsamen Satz, und Mängel darin werden in allen Plugins mit denselben Bezeichnungen genannt. Dieses Plugin wandelt keine Textdateien um; an seinem Verhalten ändert sich dadurch nichts. Gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4. Am Gerät nicht gemessen.

## Neu in 0.9.60

- **Verhalten geändert – Einstellungen sichern und zurückspielen mit dem gemeinsamen Sicherungsmodul 1.2.9 statt 1.2.2:**
  - Eine Sicherungsdatei, die ein Editor mit einer unsichtbaren Markierung am Anfang (UTF-8-BOM) gespeichert hat, wird jetzt gelesen wie ohne sie. Bis 0.9.59 wurde sie als nicht lesbare Sicherung abgewiesen.
  - Einträge der geltenden Einstellungen, die diese Fassung nicht kennt (etwa aus einer Bearbeitung von Hand), fallen beim Zurückspielen weiter weg, werden jetzt aber mit ihrem Namen genannt, nie mit ihrem Wert. Bis 0.9.59 fielen sie still weg.
  - Jede unbekannte Einstellung wird in der Meldung genau einmal genannt.
  - Die übrigen Neuerungen der Modulfassungen bis 1.2.9 betreffen Fähigkeiten, die dieses Plugin nicht nutzt; an ihm ändert sich dadurch nichts.
- **Knopf „Dokumentation“:** `plugin.cfg` nennt jetzt `WEBSITE=` mit diesem Repository; LoxBerry übernimmt die Adresse bei der Installation und zeigt sie in der Plugin-Verwaltung als Knopf.
- Sicherungen der früheren Fassungen werden weiter angenommen wie bisher; gemessen mit dem Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4, der über einen Webserver die echten Knöpfe drückt und 3 Vorfassungen zurückspielt. Am Gerät nicht gemessen.

## Neu in 0.9.59

- **Verhalten geändert – Einstellungen sichern und zurückspielen nach der gemeinsamen Vorlage:** Die Knöpfe „Einstellungen sichern“ und „Einstellungen zurückspielen“ arbeiten jetzt mit demselben Sicherungsmodul (1.2.2) wie die übrigen Plugins dieser Reihe.
  - Die Sicherungsdatei trägt im Kopf das Kennzeichen des Plugins (`_plugin` = `LoxBerry-Plugin-EVCC`) und die Fassung (`_fassung`). Eine Datei eines anderen Plugins und eine Datei ohne Kennzeichen werden als Ganzes abgewiesen. Sicherungen von 0.9.27 bis 0.9.58 werden an ihrem Kopf `_hinweis` erkannt und weiter angenommen; die Meldung sagt das. Sicherungen von 0.9.24 bis 0.9.26 hatten keinen Kopf und werden abgewiesen (bis 0.9.58 angenommen).
  - Eine Einstellung, die diese Fassung nicht kennt, wird nicht übernommen und mit ihrem Namen gemeldet, nie mit ihrem Wert – oben in der Datei und in den Blöcken (Sprachausgabe, Ansageregeln). Die übrigen Einstellungen werden zurückgespielt. Bisher wies ein unbekannter Name die ganze Datei ab.
  - Ein leerer Wert in der Sicherung überschreibt keinen bestehenden; der bisherige Wert bleibt, und die Meldung nennt den Namen. Bisher galt das nur für das Aktionstoken.
  - Fehlt einer Sicherung eine Einstellung, die ihre Fassung noch nicht kannte, behält diese ihren geltenden Wert, und die Meldung nennt sie. Bisher wurden Sicherungen von 0.9.27 bis 0.9.32 abgewiesen, weil ihnen der Vollversand-Abstand fehlte, und „Befehle über MQTT annehmen“ ging bei einer Sicherung von vor 0.9.45 auf aus.
  - Die Meldung sagt, was mit dem Abruf geschieht: Er liest die Einstellungen bei jedem Lauf im Minutentakt neu; neu gestartet wird nichts.
- **Verhalten geändert – Zurückspielen nur mit Haken:** Zwischen dem Feld für die Sicherungsdatei und dem Knopf „Einstellungen zurückspielen“ steht ein Haken „Ja, die geltenden Einstellungen durch die Sicherung ersetzen“, ab Werk aus. Ohne ihn wird die Datei nicht gelesen und nichts geändert, und die Meldung sagt es. Haken, Text und die Prüfung der hochgeladenen Datei (über das Formular gekommen, höchstens 256 KB, bisher 64 KB) kommen aus dem gemeinsamen Sicherungsmodul und sind in allen Plugins dieser Reihe gleich.
- Unverändert: Eine Datei mit einem unzulässigen Wert ändert gar nichts, alle Beanstandungen werden genannt. Aktionstoken und EVCC-Passwort gehören in die Datei, die Sprechtoken nicht; eine Datei mit Sprechtoken wird abgewiesen. „Fremde Schreiber abweisen“ ohne erlaubten Schreiber wird abgewiesen. Die Zweitschrift zieht mit, die Abo-Datei des MQTT-Gateways und die Befehlsbrücke folgen dem zurückgespielten Stand.
- Am Gerät nicht gemessen. Gemessen wurde mit einem Prüfstand unter PHP 7.4 und 8.4 auf dem Arbeitsrechner, der über einen Webserver die echten Knöpfe drückt, mit den Sicherungen aller 35 Vorfassungen von 0.9.24 bis 0.9.58.

## Neu in 0.9.58

Pflegefassung aus der Nachtprüfung vom 12.11.2026. Werte, MQTT-Themen und Loxone-Namen bleiben, wie sie sind.

- **Fehler behoben: Sehr große Zahlen wurden zu 0.** Ein Befehl mit einem Wert wie `1e40` oder `18446744073709551616` wurde unter PHP 7.4 und 8.x zu 0 umgewandelt und angenommen – beim Lademodus heißt 0 „off“, `?aktion=modus&wert=1e40` beendete also die Ladung mit `OK=1`. Solche Werte werden jetzt abgewiesen wie jeder andere unzulässige Wert.
- **Fehler behoben: Ein Aktionstoken, das in der Datei als Liste steht, galt als „Array“.** Mit einem von Hand verdorbenen `evcc.json` (`"aktionstoken": ["x"]`) nahm der Endpunkt `?token=Array` an. Ein solches Token gilt jetzt als nicht eingerichtet; der Endpunkt weist ab.
- **Reiter Test:** Der apt-Kandidat wurde als neuer gemeldet, wenn er gleich der laufenden Fassung war, weil EVCC die eigene Fassung mit dem Commit in Klammern nennt (`0.315.0 (abc123)`). Verglichen wird jetzt nur die Fassungsnummer.

## Neu in 0.9.57

- **Konfiguration wird nach einem Update vervollständigt:** Fehlen in `evcc.json` Einstellungen, die eine neuere Fassung mitbringt, trägt der Minutentakt (`bin/ev_abruf.php cron`) sie jetzt einmal in die Datei ein, hinter seiner Sperre und vor dem ersten Lesen der Konfiguration. Geschrieben wird über denselben Weg wie beim Speichern im Formular (`ev_config_write()`, Rechte 0600, Zweitschrift daneben); das Protokoll `evcc.log` nennt die ergänzten Namen in einer Zeile, keine Werte. Bisher ergänzte das Plugin fehlende Einstellungen nur beim Lesen; in die Datei kamen sie erst beim nächsten Speichern, beim ersten Aktionstoken oder beim Heilen aus der Zweitschrift.
- Geschrieben werden die Werte aus der Datei, wie sie dort stehen, plus die fehlenden Vorgaben: ein Takt außerhalb von 5 bis 60 Sekunden oder eine Adresse mit Schrägstrich am Ende bleiben in der Datei so stehen, wie sie eingetragen sind (gelesen werden sie weiter begrenzt bzw. bereinigt), und Schlüssel, die das Plugin nicht kennt, bleiben stehen. Was das Plugin aus der Konfiguration liest, ändert sich dadurch nicht. Nicht angefasst werden eine fehlende oder unlesbare `evcc.json`, eine ohne Aktionstoken oder mit bewusst geleertem Aktionstoken und jede Datei, solange die Marke „Aktualisierung läuft“ liegt.
- Gemessen im Prüfstand auf dem Arbeitsrechner unter PHP 7.4 und 8.4; die Aufrufstelle im Minutentakt ist nur am Quelltext geprüft (ein echter Lauf schreibt in `/tmp`), am Gerät ist es noch nicht gemessen.

## Neu in 0.9.56

- Gemeinsames Sprachmodul 1.4.3: Als LoxBerry-Wurzel aus `LBHOMEDIR` gilt für die Sprachausgabe nur noch ein Ordner mit `config/plugins`, `data/plugins` und `config/system/general.json`; bis 1.4.2 genügte `config/system`, und ein Prüfstand oder Rest mit diesem Ordner wurde wie ein LoxBerry gelesen. Auf einem LoxBerry ändert sich nichts.

## Neu in 0.9.55

- Reiter MQTT: Wird das Formular beanstandet, steht der Haken „Befehle über MQTT annehmen“ danach so da, wie er abgeschickt wurde. Bisher kam der gespeicherte Stand zurück. Gespeichert wurde in beiden Fällen nichts.

## Neu in 0.9.54

- Gemeinsames Sprachmodul 1.4.2: Wird eine Ansage bewusst nicht gesprochen (gerade eben schon gesagt, gesperrt oder Ruhezeit), steht das im Protokoll jetzt so – und nicht mehr als Fehler.

## Neu in 0.9.53

- **Sprechtoken:** Ein von Hand eingetragenes Alexa- oder Google-Token wird nicht mehr vom Token des Nachbar-Plugins überschrieben.
- **Formular:** Tafel- und HomePod-Felder gehören jetzt zu den Feldern, die eine Beanstandung im Formular mitführt und markiert. Ein beanstandeter Tafel- oder HomePod-Name bleibt zur Korrektur im Feld stehen.
- **Dauerfelder:** Restzeit, PV-Wartezeit, Phasen-Wartezeit und Ladedauer standen bei aktuellem EVCC immer auf 0 Minuten und zeigen jetzt den echten Wert; alte EVCC-Fassungen mit Nanosekunden bleiben richtig.

## Neu in 0.9.52

- Vor einem Download wird jeder offene Ausgabepuffer geleert: PHP-Warnungen oder Reste landen nicht mehr in der heruntergeladenen Datei.

## Neu in 0.9.51

* **Ansagen auch auf den offenen Dashboard-Tafeln, ab Werk an.** Mit Dashboard ab 0.9.40 und einer offenen Tafel kommt jede Ansage dieses Plugins auch dort an: Gong, Sprache und der Text groß. Ohne Dashboard oder ohne offene Tafel wird das Ziel ohne Fehler übergangen. Ausschalten: Reiter *Einstellungen*, Haken „Auch auf offenen Dashboard-Tafeln ansagen“; ein gespeichertes Aus bleibt. Es gelten dieselben Regeln wie für die Lautsprecher.
* **Berichtigt:** Auf einem englischen LoxBerry steht in den Testzeilen nicht mehr das deutsche „keine Antwort“.
* **Gemeinsame Sprachausgabe 1.4.0.** Einstellungen und ein gespeichertes Aus bleiben, wie sie sind; am Gerät ist nichts einzurichten.

## Neu in 0.9.50

**Ab dieser Fassung sind die Sprachansagen ab Werk an, auch nach einem Update, wenn Sie die Ausgabeart nie gespeichert haben.** Eine gespeicherte Einstellung bleibt, wie sie ist, auch „aus“. **Ausschalten:** Reiter *Einstellungen*, Abschnitt Ansage bei Störung und Ladeende, Ausgabeart **„aus“** wählen und speichern; das bleibt auch nach jedem weiteren Update aus.

* **Was angesagt wird:** EVCC liefert keine Daten mehr, Startfehler, Ladung fertig, jeder Anlass mit eigenem Haken; nachts schweigt alles davon.
* **Wohin:** ab Werk zugleich Loxone Music Server (braucht seine Adresse), Google-Lautsprecher über Chromecast4lox (braucht dort ein Standardgerät oder hier den Namen) und Amazon Echo über Alexa-NG. Ein Ziel, das nicht bereitsteht, wird ohne Fehler übergangen; der Reiter *Test* sagt, was ihm fehlt. Das Sprechtoken der beiden Plugins müssen Sie nicht abschreiben: Es wird übernommen, in der Konfiguration gespeichert und nachgezogen; ein von Hand eingetragenes bleibt.
* **Wann nicht:** Nachtruhe 22 bis 7 Uhr (einstellbar, wird nicht nachgeholt; dieses Plugin hat nichts Dringendes), dieselbe Ansage höchstens einmal in 30 Minuten (einstellbar) und solange Loxone das retained MQTT-Thema `haus/ansage/ruhe` auf 1 setzt. Die Testansage im Reiter *Test* spricht immer.
* **Der Minutenlauf wartet nicht auf Lautsprecher:** Gesprochen wird in einem eigenen Vorgang.
* **Berichtigt:** Die Zeilen der Befehlsbrücke im Protokoll tragen das Wort „Befehlsbruecke“ nur noch einmal. Der Leser der Haus-Themen hat jetzt auch beim Lesen eines Pakets eine feste Frist.


## Neu in 0.9.49

Bilder der Einbindung erneuert: Das Bild der Hauptseite „EVCC“ zeigt die neu angeordnete Seite. Sonst keine Änderung gegen 0.9.48.

## Neu in 0.9.48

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
  0.9.47. Antwort an Loxone, MQTT-Themen und Brückenbefehl `ansage` bleiben, wie sie sind.
* **Vor einem Zurückgehen** auf 0.9.47 oder älter die weiteren Ziele entfernen: ältere Fassungen kennen die Liste nicht
  und fielen beim Laden auf die Werkseinstellung der Sprachausgabe zurück.
* **Reiter Test:** *Testansage* spricht wie bisher an alle Ziele; die Knöpfe *Testansage an Ziel n* darunter sprechen
  den Testsatz nur an diesem Ziel.
* **Reiter Test, neue Zeile „Gateway V2: sind alle Datenpunkte der Hakenliste angehakt?“** Unter MQTT-Gateway V2
  liest das Plugin `config/system/subscriptions.json` und nennt jeden Datenpunkt der Hakenliste, der dort nicht
  angehakt ist, und jeden, bei dem „Noncached“ nicht stimmt. Unter Gateway V1 und bei ausgeschalteter
  MQTT-Veröffentlichung heißt die Zeile „trifft nicht zu“.
* **Hakenliste mit Spalte „Noncached“:** `ok` (Lebenszeichen) und `status/befehle` brauchen „Noncached“ – sonst reicht Gateway V2 einen gleichbleibenden
  Wert nach einem Neustart des Miniservers nicht neu weiter. Wer schon angehakt hat, setzt dort den Haken nach.
* **Einbindung in Loxone, Spotpreise:** die Sätze „Bewährt hat sich …“ und „Der Rang ist die nützliche Zahl …“
  nennen jetzt die Namen, die das MQTT-Gateway vergibt (`evcc2lox_preis_ok`, `evcc2lox_preis_rang`,
  `evcc2lox_tarif_netz`, `evcc2lox_lp1_smartcost_aktiv` beim Präfix ab Werk), statt der alten HTTP-Namen.

## Neu in 0.9.47

Beim Aktualisieren meldete 0.9.46 „Die Konfiguration liess sich NICHT vollstaendig zurueckstellen“, obwohl sie richtig zurückgespielt war: Die Prüfung verglich den ganzen Konfigurationsordner, in dem seit 0.9.45 zusätzlich `mqtt_subscriptions.cfg` liegt. Jetzt wird nur jede gesicherte Datei verglichen. Wer 0.9.46 mit dieser Meldung eingespielt hat, muss nichts tun – die Einstellungen sind vollständig; die liegengebliebene Sicherung räumt das nächste Update auf.

## Neu in 0.9.46

Die Baustein-Listen und die Namenstabelle nennen bei `lp1_plan_aktiv` und `lp1_smartcost_aktiv` auch 0 und −1 (EVCC liefert keinen Wert), und der Status „Ladeplan“ prüft `V1 <= 0`, damit −1 nicht mehr als „Ladeplan aktiv“ erscheint.

## Neu in 0.9.45

Werte und Befehle über MQTT – der Weg des [LoxBerry-Plugins Musterprojekts](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt).
Der Weg über HTTP (Vorlagen, Token, Endpunkt) wirkt unverändert weiter.

* **Befehle über MQTT (Befehlsbrücke):** 15 Befehle je Ladepunkt unter `evcc2lox/befehl/lp<N>/…` (Lademodus,
  Ladegrenzen, Ströme, Phasen, Priorität, Preisgrenze, Battery Boost, Ladeplan aus Ziel und Stunden, Energieziel,
  Fahrzeug) und 7 für die Anlage (`batteriemodus`, `prioritaetssoc`, `puffersoc`, `residualleistung`,
  `entladeregelung`, `netzladegrenze`, `netzladenaus`). Sie wirken nur mit zwei Haken: „Befehle über MQTT annehmen“
  (Reiter **MQTT**, neu, ab Werk aus) und „Steuerung aus Loxone zulassen“ (Reiter **Einstellungen**). Geprüft wird
  wie über den Endpunkt – Bereich, Befehlsbremse samt Nachreichen, Schreiber-Wache (Kennung `mqtt`). Preisgrenze,
  Energieziel und Netzladegrenze mit `<v.3>`. Quittung auf `…/befehl/<name>/quittung`, Lebenszeichen
  `evcc2lox/status/befehle`, neuer Knopf „Vorlage MQTT-Befehle“. EVCCs eigenes `evcc/…/set` nimmt das Plugin nicht.
* **Lebenszeichen** `evcc2lox/status/ok`, `status/ts` und `status/zaehler` (0–999) alle 30 s, nie retained, auch
  wenn EVCC nicht antwortet. Ausfallerkennung im Musterprojekt: Analogwertvalidierung an `evcc2lox_status_zaehler`,
  Tmc 300 s; „EVCC stumm“ hängt an `evcc2lox_ok`. Kein Alter in Sekunden mehr aus `ts` rechnen (Ortszeit).
* **−1/−999 statt „-“ oder 0, auch über HTTP:** Zustände ohne Aussage senden −1 (über MQTT auch Ja/Nein-Werte),
  Preisgrenze und Preise −999, Preisrang, CO₂ und Solarprognose −1, Texte „-“. Messwerte (Leistungen, Energien,
  Ladestand) bleiben 0, Ja/Nein über HTTP bleibt 0. **Wer in einer bestehenden HTTP-Anlage auf „= 0“ prüft, sieht
  künftig −1 bzw. −999.** Die HTTP-Vorlage nimmt diese Werte an (MinVal).
* **Reiter Einbindung in Loxone:** MQTT zuerst – Gateway V1 (Abo `evcc2lox/#` mitgeliefert in
  `mqtt_subscriptions.cfg`, beim Präfixwechsel nachgeführt) und V2 mit Hakenliste (71 Datenpunkte), Namenstabelle
  mit Kopierknopf statt Werte-Vorlage, Ausfallerkennung, Befehle; die vier Baustein-Listen mit Virtuellen Eingängen
  und den Befehlen am Ausgang „LoxBerry MQTT-Gateway“, neue Bilder. Der Weg über HTTP steht zugeklappt darunter.
* Deinstallation: tut nichts, wenn LoxBerry sie für ein anderes Plugin aufruft (dessen Name ein Anfang von „evcc“
  ist); sie hält zuerst die Befehlsbrücke an und entfernt deren Zugangsdaten.
* Geprüft unter PHP 7.4, 8.4 und 8.5 mit Attrappen, nicht am Gerät.

## Neu in 0.9.44

* **Einbindung in Loxone:** Eingang En der Analogwertvalidierung (#21 „LoxBerry antwortet nicht“ auf der
  Seite „EVCC“) nicht negieren (Hinweis im Kasten „So übernehmen Sie diese Seite“ und neues Bild). Config
  legt den Eingang negiert an; die Konstante 1 (#20) kam dann als 0 an, und ohne diese Korrektur löste die
  Ausfallmeldung nie aus. Wer die Seite schon gebaut hat: im Eigenschaftsfenster der Analogwertvalidierung
  unter Parameter den Haken bei „En“ entfernen.
* Gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 0.9.43

Vollausstattung aus dem [LoxBerry-Plugins Musterprojekt](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt): Der Reiter „Einbindung in
Loxone“ zeigt in Schritt 4 vier Baustein-Listen – „Energiefluss, Tarif und Meldungen“ (43 Zeilen),
„Ladepunkt 1“ (32), „Steuerung Ladepunkt 1“ (27) und „Hausspeicher und Tarif“ (33) –, je mit Bild und
Schritt-für-Schritt-Anleitung (zusammen 135 statt 13 Zeilen, vier Bilder).

* **Liste berichtigt:** `EVCC_SET_MODUS_LP1` (#12) hängt an den Radiotasten „Lademodus Ladepunkt 1“
  (#35) statt an „Günstig und Preis gültig“ (#11) – mit der Liste von 0.9.42 stand der Lademodus in
  jeder nicht günstigen Stunde auf AUS. „EVCC Meldung“ (#9) meldet erst, wenn eine Störung 120 s
  anhält (#25), „Ladung fertig“ (#5) nur, wenn das Ladeziel erreicht ist (#34), nicht bei jeder
  PV-Pause. Wer die Seite nach 0.9.42 gebaut hat, löscht die Leitungen #4 (Off) → #5, #8 → #9 und
  #11 → #12 und verbindet wie in der Liste.
* **`<v.3>` für Preisgrenzen und Energieziel:** Die Vorlage der virtuellen Ausgänge sendet
  `EVCC_SET_SMARTCOSTLIMIT_LP1/_LP2`, `EVCC_SET_LIMITENERGIE_LP1/_LP2` und `EVCC_SET_NETZLADEGRENZE`
  mit `wert=<v.3>` statt `<v.0>` – bis 0.9.42 wurde aus 0,25 je kWh eine glatte 0. Wer die Vorlage
  schon eingelesen hat, ändert bei diesen Befehlen `<v.0>` von Hand auf `<v.3>` (ein zweiter Import
  legte alles doppelt an).
* **Fahrzeugwahl je Fahrzeug:** Statt des allgemeinen `EVCC_SET_FAHRZEUG_LP1/_LP2`, der beim
  Einschalten „1“ als Fahrzeugnamen sandte, enthält die Vorlage je Fahrzeug, das EVCC beim letzten
  Abruf gemeldet hat, einen Digitalbefehl mit festem Namen: `EVCC_SET_FAHRZEUG_<N>_LP1` (N in der
  Reihenfolge der Fahrzeuge wie bei `EVCC_FZ<N>_…`, Kommentar = Fahrzeugname). Ohne gelungenen Abruf
  fehlen diese Befehle; ein Name außerhalb von Buchstaben, Ziffern, `_`, `.`, `-` und Leerzeichen
  bekommt keinen.
* **Befehlsbremse reicht nach (Verhaltensänderung):** Ein Wert, den die Bremse mit HTTP 429 abweist
  (anderer Wert innerhalb von 10 s), war bis 0.9.42 verloren – in EVCC blieb der vorletzte Wert stehen,
  in der App der letzte. Jetzt merkt sich der Endpunkt den abgewiesenen Wert (Antwort
  `;NACHREICHEN=1`), und der Abrufdienst sendet ihn nach Ablauf der 10 s mit dem nächsten Abruf – je
  Befehl und Ladepunkt nur den letzten. Ein später durchgegangener oder gleicher Wert streicht ihn,
  nach 300 s verfällt er, der Trockenlauf merkt sich nichts. `bin/ev_abruf.php --selbsttest` rechnet
  Bremse, Nachreichen, `<v.3>` und Fahrzeugwahl an 18 Fällen durch.
* **Vorlagentitel fest deutsch:** Die Ausgangsvorlage heißt in beiden Sprachen „EVCC Befehle“ (bisher
  in einer englischen Oberfläche „EVCC commands“), wie im Musterprojekt und in der Liste; die
  Kommentare bleiben übersetzt.
* Gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 0.9.42

Reiter „Einbindung in Loxone“ zeigt ein Bild der Bausteine aus dem gemeinsamen Musterprojekt und
verlinkt die Projektdatei; die Baustein-Liste ist die dort in Loxone Config gebaute.

* Unter der Baustein-Liste steht das Bild der Seite „EVCC“ aus dem
  [LoxBerry-Plugins Musterprojekt](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt); das Bild liegt im Plugin,
  nachgeladen wird nichts. Config kürzt lange Bausteinnamen, die vollen Namen stehen in der Tabelle.
* **Baustein-Liste neu (13 statt 10 Zeilen):** eine Zeile = ein Baustein, nur die Hauptvariante,
  so wie im Musterprojekt gebaut und verbunden. Neu als eigene Zeilen: Flankenerkennung „Ladung
  beendet“ (#4) vor der Benachrichtigung „Ladung fertig“ (#5), Schwellwertschalter „EVCC stumm“ (#6),
  „Ungleich“ auf `EVCC_FEHLER_NR` (#7), das ODER (#8) vor „EVCC Meldung“ (#9), „Kleiner oder gleich“
  auf den Preisrang (#10) mit dem UND auf `EVCC_PREIS_OK` (#11) an `EVCC_SET_MODUS_LP1` (#12) und der
  Schwellwertschalter „Solarprognose hoch“ (#13). Die Abfahrtszeit (Zeitschaltuhr oder Kalender auf
  `EVCC_SET_PLANSOC_ZIEL_LP1` und `EVCC_SET_PLANSOC_STUNDEN_LP1`) steht jetzt als Hinweis unter der
  Tabelle, ebenso, dass die Schwellen (Preisrang 6, Solarprognose 20/15) zur eigenen Anlage passen
  müssen.
* Gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 0.9.41

Baustein-Liste in der Schreibweise des Leitungswerkzeugs, gemeinsame Sprachausgabe 1.1.2.

* **Baustein-Liste (Reiter Einbindung in Loxone):** Die Spalte „Eingänge verbinden mit“ nennt die
  Quellen in fester Form: `Ausgang von EVCC_FEHLER_NR (#1)`, `I1 = #6, I2 = #5`, am Statusbaustein
  `V1 = …`, am Energiemanager die Anschlüsse so, wie Loxone Config sie zeigt (`Gpwr = EVCC_NETZ_KW` …).
  #7 heißt im Typ jetzt „ODER → Benachrichtigung“ – das ODER stand schon im Text. Gleiche Bausteine,
  gleiche Verbindungen.
* **Sprachausgabe 1.1.2:** gemeinsames Modul und Abschnitt [ANSAGE] mit 157 Sätzen. Den Satz zu einem
  unbekannten Eintrag im Block der Sprachausgabe bringt jetzt das Modul mit; die eigene Umlenkung ist
  gestrichen (gleicher Wortlaut). Dazu aus dem Modul: Zeichenzahl bei kaputtem UTF-8 in Zeichen, die
  Meldung „Port abgewiesen“ nennt das Feld nicht mehr doppelt.
* Gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 0.9.40

Kopf wie alle Hausplugins: Statusübersicht über den Reitern, Zusammenfassung oben im ersten Reiter.

* **Statusübersicht über den Reitern:** EVCC-Dienst, Verbindung, letzter gelungener Abruf, Zahl der
  Ladepunkte und Fassung von EVCC – aus dem Zwischenspeicher des Abrufdienstes, ohne eigene Anfrage an
  EVCC. Sie ersetzt die drei Kacheln, die bisher oben im Reiter Einstellungen standen.
* **Zusammenfassung** des Plugins in einem grünen Kasten oben im Reiter Einstellungen.
* Nur Oberfläche; gerendert unter PHP 7.4, 8.4 und 8.5, nicht am Gerät angesehen.

## Neu in 0.9.39

Ansage bei Störung und Ladeende über die gemeinsame Sprachausgabe (ab Werk aus).

* **Drei Anlässe, je abwählbar:** EVCC liefert seit 5 Minuten keine Daten (Ausfall), EVCC meldet
  einen Startfehler, ein Fahrzeug ist fertig geladen (Ladepunkt hört auf zu laden, Fahrzeug steckt,
  Ladestand hat die Ladegrenze erreicht – ohne bekannten Fahrzeug-Ladestand keine Ansage, eine
  Pause im PV-Modus sähe sonst genauso aus). Höchstens einmal je Anlass in 30 Minuten (Ladeende: je
  Ladepunkt), nie Werte im Takt.
* **Ausgabe:** Loxone Music Server, MusicServer4Home, eigene Adressvorlage, Alexa-NG oder
  Google-Lautsprecher über Chromecast 4 Lox NG. Adresse und Vorlage müssen im Heimnetz liegen; die
  Sprechtoken stehen in keiner Sicherung, keiner Seite und keinem Protokoll.
* **Nebeneinander:** Zeile, MQTT und die LoxBerry-Meldung der Schreiber-Wache laufen unverändert
  weiter; die Ansage kommt aus dem Abrufdienst. In Loxone ist dafür nichts anzulegen.
* Einstellungen im Reiter Einstellungen, Testansage und Prüfzeile im Reiter Test.

## Neu in 0.9.38

Hinweise zur Schreiber-Kennung (Energie-1, Entscheidung 25).
Nur Text in Hilfe, README und Einstellungen; das Verhalten des Plugins ist unverändert.

* **Kennung für EVCC selbst:** Steuert EVCC einen Hausspeicher über ein LoxBerry-Plugin (Eintrag in `/etc/evcc.yaml`), gehört `&von=evcc` an diese Adresse. Das Plugin ändert `evcc.yaml` nie.
* **Erlaubte Schreiber:** Die Hilfe nennt die Kennungen der Hausplugins für die Liste der erlaubten Schreiber: `loxone`, `einspeisebremse`, `awattar`.

## Neu in 0.9.37

Energie-1 Teile C1 und C6 (Verbesserungsliste `Pruefung-Durchgang-2026-09-29/VERBESSERUNGEN_OFFEN.md`, Entscheidung 25).
Gemessen an einer EVCC-Attrappe unter PHP 7.4 und 8.5; nicht an einem echten Ladepunkt.

* **Schreiber-Wache an den schaltenden Aufrufen:** Befehle dürfen eine Kennung
  tragen (`&von=<kennung>`, 1–32 Zeichen; ungültig ergibt 400 `GRUND=VON`). Kommen
  innerhalb von 15 Minuten (einstellbar) Befehle von mehr als einem Schreiber,
  meldet das Plugin es im Protokoll, im Reiter Test („Schreiber der letzten
  24 Stunden“) und in der Antwort (`;SCHREIBER=n`); abgewiesen wird dabei nichts.
  Eine LoxBerry-Meldung ist zuschaltbar (ab Werk aus).
* **Fremde Schreiber abweisen** (ab Werk aus): 409 `GRUND=FREMDSCHREIBER`, es geht
  nichts an EVCC. Rücknahmen (`batteriemodus=normal`, `planaus`, `netzladenaus`)
  gehen immer durch. Bremse und Gleichwert-Unterdrückung bleiben unverändert.
* Die Loxone-Vorlage setzt `&von=loxone`; in einer bestehenden Einbindung genügt
  es, `&von=loxone` an die Befehle anzuhängen.
* Neuer Abschnitt „EVCC neben Hausspeichern“ in Hilfe und README:
  `residualleistung` und `batterieboost` passend zur Vorrangkette
  Hausspeicher → Auto. Erst nötig, wenn EVCC einen Ladepunkt steuert.
* Hinweis: Eine mit dieser Fassung erstellte Sicherung lässt sich in 0.9.36 und
  älter nicht zurückspielen (unbekannte Felder).

## Neu in 0.9.36

Verbesserungen aus dem Durchgang vom 30.09.2026 (Verbesserungsliste
`Pruefung-Durchgang-2026-09-29/VERBESSERUNGEN_OFFEN.md`). Gemessen an einer
EVCC-Attrappe unter PHP 7.4 und 8.5, je mit und ohne php-curl; nicht am Gerät.

* **Fällt EVCC aus, fragt der Abruf Tarif und Statistik nicht mehr ab.** Ein
  Lauf dauert dann 8 s statt 20 s. Die gespeicherten Preise gelten weiter,
  solange sie die laufende Stunde decken; ist EVCC zurück, holt der nächste
  Lauf den Tarif sofort nach.
* **Trockenlauf für Schaltbefehle:** `&probe=1` prüft Token, Befehl, Ladepunkt,
  Wert und Bremse und antwortet wie echt mit `PROBE=1`, sendet aber nichts und
  lässt die Bremse unberührt. Andere Werte als `1` werden mit 400 abgewiesen,
  damit ein vertippter Trockenlauf nie als echter Befehl hinausgeht. Ein halber
  Ladeplan antwortet im Trockenlauf `GEMERKT=0`.
* Nach einer Beanstandung stehen die eingetippten Werte wieder im Formular, das
  beanstandete Feld ist markiert; Passwort und Token reisen nie mit.
* „Einstellungen sichern“ warnt gelb am Knopf, wenn ein gespeicherter Wert das
  Zurückspielen nicht bestehen würde. Die Sicherung kommt trotzdem vollständig;
  ihr Kopf `_warnung` nennt nur die Namen, nie die Werte.

## Neu in 0.9.35

Sammelnachzug vom 30.09.2026, sonst keine Änderung: `curl_close()` wird nur
noch unter PHP 7 aufgerufen. Ab PHP 8.0 wirkt der Aufruf nicht mehr, und
PHP 8.5 meldet ihn zur Laufzeit als veraltet. Bei eingeschalteter
Fehleranzeige konnte diese Meldung vor einer Antwort an Loxone landen. Am
LoxBerry mit PHP 7.4 ändert sich nichts.

## Neu in 0.9.34

Durchgang vom 30.09.2026 mit vier Prüfern (Code, Oberfläche, Installer, MQTT).
Gemessen an Attrappen für EVCC, Broker und Gateway unter PHP 7.4, 8.3 und 8.5,
nicht am Gerät. Befunde mit Datei:Zeile:
`Pruefung-Durchgang-2026-09-29/EVCC_BEFUNDE_UND_VERBESSERUNGEN.md`.
Die Abschnitte zu älteren Fassungen darunter beschreiben den damaligen Stand.

**Preise und Endpunkt**

* **Fällt der Tarifabruf aus, gibt es keine Dauer-Ladefreigabe mehr.** Bisher
  wurde `PREIS_RANG` dann 0, also „günstigste Stunde“. Jetzt gelten die
  gespeicherten Preise weiter, solange sie die laufende Stunde abdecken; sonst
  tragen `PREIS_RANG`, `PREIS_STUNDEN` und `PREIS_GUENSTIGSTE_STUNDE` den Wert
  `-1`. Neu ist `EVCC_PREIS_OK`; die Baustein-Liste verknüpft es per UND.
* Vor dem ersten gelungenen Abruf antwortet der Endpunkt mit HTTP 503 statt mit
  Nullen. Danach bleibt es bei 200 mit `OK=0` und den letzten Werten.
* `OK` geht auf 0, sobald die Werte älter als das Dreifache des Takts sind.
* Zahlen ohne Aussage tragen `-1` statt 0. Ja/Nein-Zustände und Werte mit
  negativem Wertebereich bleiben bei 0; dort entscheiden `OK` und
  `BETRIEBSBEREIT`.
* **Befehlsbremse:** Derselbe Wert innerhalb von 60 s wird nicht erneut
  gesendet (`UNVERAENDERT=1`), ein anderer Wert frühestens nach 10 s (sonst
  HTTP 429).
* Umleitungen von EVCC werden nicht mehr verfolgt; ohne php-curl ging das
  Passwort dabei unter PHP 7.4 an das Umleitungsziel.
* **Ladeplan aus Loxone:** zwei Ausgänge `EVCC_SET_PLANSOC_ZIEL_LPn` (Ziel in %)
  und `EVCC_SET_PLANSOC_STUNDEN_LPn` (Stunden ab jetzt). Der Plan geht hinaus,
  sobald beide Werte da sind. Die bisherige Vorlage mit zwei Werten in einer
  Adresse konnte Loxone nicht füllen; Ausgangsvorlage neu einlesen.
* Ein Handlauf als root wird abgelehnt; der Aufruf lautet
  `sudo -u loxberry php …/ev_abruf.php`.
* Eine Konfiguration ohne Aktionstoken wird aus der Zweitschrift geheilt, statt
  still ein neues Token zu würfeln. Ein neues Token meldet der Reiter
  Einstellungen 24 Stunden lang.
* Konfiguration und Zweitschrift sind auch während des Schreibens nie für
  andere lesbar.

**MQTT**

* Ein Wert ohne Aussage geht einmal als `-` hinaus statt als erfundene 0.
* Nach einem Neustart ohne EVCC gehen nur noch die sechs Themen des
  Lebenszeichens hinaus, keine Zustände (bisher 109 Nachrichten mit Nullen).
* Präfixwechsel, Abschalten, weniger Ladepunkte oder Fahrzeuge, Zurückspielen
  und Deinstallation räumen die alten Themen ab, jeweils vom Broker bestätigt.
  Die Deinstallation räumt alle je benutzten Präfixe ab.
* `fehler_nr` ist nicht mehr zurückbehalten.
* Das Lebenszeichen geht bei Änderung sofort, sonst höchstens alle 30 s
  (bisher 52 Nachrichten je Cron-Lauf, jetzt 4). Zwischen den Nachrichten
  eines Stoßes liegen 5 ms.

**Oberfläche**

* Nach jedem Knopf leitet die Seite um; F5 wiederholt nichts mehr.
* Eingaben werden abgewiesen statt still gerundet oder beschnitten.
* Die Prüfungen laufen nur im Reiter Test. Ein Seitenaufruf braucht 0,2 statt
  10 s und fragt EVCC nicht mehr.
* Kachelnamen in den Vorlagen sind höchstens 40 Zeichen lang; die englische
  Oberfläche zeigt keine deutschen Bausteinnamen mehr.
* „Protokoll leeren“ nur mit Haken.

**Installation**

* Eine Neuinstallation übernimmt Token und Passwort einer früheren
  Installation nicht mehr (neu: `preinstall.sh`, Reste nach `.alt`).
* Die Cron-Zeile schreibt Fehler nach `cron.err`, steigt als root zu loxberry
  ab und schweigt während eines Updates.

## Neu in 0.9.33

**Die Deinstallation hat die Zugangsdaten liegen lassen.** `uninstall` nahm
den Pluginordner aus dem ersten Argument – dort übergibt der Installer eine
Zufallskennung. Entfernt wurde damit nichts: die Zweitschrift
`config/plugins/evcc.backup.evcc.json` mit dem EVCC-Passwort im Klartext und
dem Token des Endpunkts blieb liegen, und das Protokoll sagte, beides sei
gelöscht. Jetzt kommt der Ordner aus dem dritten Argument, und gemeldet wird,
was wirklich weg ist.

**MQTT: was zurückbehalten wird.** Hausregel: ein Wert, der von selbst
veraltet, und eine Aussage des Plugins über sich selbst gehen nicht retained
hinaus; Zustände und Einstellungen der Anlage schon.

* `lpN_pv_warten_min` und `lpN_phasen_warten_min` sind Restzeiten („noch
  4 min“) und gehen nicht mehr retained hinaus.
* Zurückbehalten wird nur noch, was EVCC im selben Lauf geliefert hat.
  Antwortet EVCC nicht, gehen auch Zustände und Einstellungen flüchtig
  hinaus: Loxone sieht sie wie bisher, im Broker bleibt der zuletzt von EVCC
  gemeldete Stand. Bisher schrieb ein gescheiterter Abruf ohne
  Zwischenspeicher – etwa nach einem Neustart des LoxBerry, solange EVCC noch
  nicht antwortet – Nullen retained über den letzten echten Stand, beim
  Lademodus also „aus“.
* `FEHLER_NR` behält Namen und Bedeutung. 0, 4 und 5 meldet EVCC selbst und
  gehen retained hinaus; 1, 2, 3 und 9 sind Fehlschläge des eigenen Abrufs
  und gehen flüchtig hinaus.
* Alte zurückbehaltene Werte dieser Themen räumt das Plugin einmal ab. Es
  fragt dazu beim Broker nach (Zugangsdaten aus der LoxBerry-Konfiguration)
  und hält die Sache erst für erledigt, wenn der Broker bestätigt, dass nichts
  mehr dasteht. Ist der Broker nicht zu fragen, wird in jedem Lauf unmittelbar
  vor dem gültigen Wert abgeräumt; das kostet je Altthema ein Datagramm mehr.
  Grenze: der UDP-Eingang des MQTT-Gateways verwirft unter Last Datagramme –
  was dabei verloren geht, räumt der nächste Lauf ab.
* **Die Deinstallation leert jetzt alle zurückbehaltenen Themen der Linie**
  (bis zu 84 unter `evcc2lox/`), mit Nachfrage beim Broker vor und nach jeder
  von höchstens drei Runden. Hängt das Leeren, bricht die Deinstallation es
  nach 60 s ab (nach weiteren 5 s hart) und sagt es als Warnung.

**Ein ausgepacktes Archiv wirkt nicht mehr auf die Anlage.**

* Als LoxBerry-Wurzel gilt nur noch ein Verzeichnis mit `config/plugins`,
  `data/plugins` und `config/system/general.json`; der fest eingetragene
  Rückfall auf das Heimatverzeichnis des Benutzers `loxberry` ist weg.
* Die Pfade der Anlage gelten nur, wenn die Bibliothek dort installiert liegt
  oder `LBHOMEDIR` **und** `LBPPLUGINDIR` gesetzt sind. Bisher legte
  `bin/ev_abruf.php` aus einem Archiv heraus in der Anlage eine Konfiguration
  mit neuem Token an und sandte 109 Themen an deren MQTT-Gateway – schon mit
  `LBHOMEDIR` allein, das auf dem LoxBerry systemweit gesetzt ist. Jetzt
  verweigert es sich und sagt, warum. Die Knöpfe „Dienst starten/anhalten/neu
  starten“ und „EVCC aktualisieren“ schalten aus einem Archiv heraus nichts.
* Endpunkt, Abrufprogramm und Sprachtexte suchen nichts mehr ab der
  Laufwerkswurzel: welche Bibliothek gilt, entscheidet der eigene Ablageort.
* `postinstall.sh` und `uninstall` prüfen die Wurzel wie `preupgrade.sh`;
  ohne brauchbare Wurzel warnen sie und tun nichts.

**Nach einem Update** sagt `postinstall.sh` nicht mehr, die Oberfläche lege
beim ersten Aufruf ein Zugriffstoken an – es ist da, und die Adressen im
Miniserver gelten weiter.

**MQTT sendet nur noch Änderungen.** Bis 0.9.32 gingen in jedem Lauf – bei
der Vorgabe alle 15 s – alle Themen hinaus, mit zwei Ladepunkten rund 109
Datagramme. Am Gerät kamen so 82 % des Verkehrs am UDP-Eingang des
MQTT-Gateways von diesem Plugin, und dieser Eingang verwirft unter Last
Datagramme – auch die anderer Plugins.

* In jedem Lauf gehen nur das Lebenszeichen (`ok`, `ts`, `dienst`,
  `betriebsbereit`) und die Werte, die sich geändert haben (Wert oder
  Retain-Merkmal), hinaus.
* Alles geht hinaus nach einem Neustart des LoxBerry, nach einem Update des
  Plugins, nach einem Wechsel des Präfixes, auf Knopfdruck im Reiter *Test*
  und im groben Takt: **Reiter MQTT, „Alle Werte erneut senden … alle …
  Minuten“, Vorgabe 15**, 0 = nur zu den genannten Anlässen. Startet der
  Miniserver neu, ohne dass der LoxBerry neu startet, fehlen ihm die nicht
  zurückbehaltenen Werte bis zur nächsten Änderung oder bis zu diesem
  Vollversand.
* Grenze: der UDP-Eingang bestätigt nichts. Geht eine Änderung dort
  verloren, fehlt sie in Loxone bis zur nächsten Änderung oder zum nächsten
  Vollversand.

Gemessen in WSL (Fälle N1–N13): unveränderte Werte 100 → 4 Datagramme je
Lauf, eine geänderte Größe 100 → 5 (Prüfkonfiguration mit zwei Ladepunkten,
Tarife aus; mit Tarifen sind es vorher 109).

**`alter_s` geht nicht mehr über MQTT hinaus**, dafür **`ts`**: der
Zeitpunkt des letzten gelungenen Abrufs in Unix-Sekunden (0 = noch nie), nie
zurückbehalten. Über MQTT gibt es kein Alter, nur einen Zeitstempel; Loxone
rechnet `(Loxone-Zeit + 1230768000) − ts`. Wer einen virtuellen Eingang an
`evcc2lox/alter_s` hat, stellt ihn auf `ts` um – der alte Eingang behält
sonst seinen letzten Wert. `alter_s` war nie zurückbehalten; im Broker steht
kein Altwert. Über HTTP bleibt `ALTER_S` unverändert.

Nicht geändert: Befehle an EVCC gehen weiterhin sofort und ohne Warteschlange
hinaus; ist EVCC nicht erreichbar, antwortet der Endpunkt mit `OK=0`, und
nichts wird für später abgelegt.

Gemessen in WSL/Ubuntu (`Pruefung-EVCC-0.9.33/messe_nachlese.sh`, 69 Fälle,
Broker- und Gateway-Attrappe): 0.9.32 45 rot, 0.9.33 0 rot; jede Behebung
einzeln zurückgebaut (Eichung, siehe dort). Am LoxBerry ist nichts davon
gemessen.

## Neu in 0.9.32

**Das Update verliert die Konfiguration nicht mehr, wenn die Sicherung
scheitert.** Bis 0.9.31 meldete `preupgrade.sh` immer „Konfiguration
gesichert“ – der Kopierbefehl wurde nicht geprüft, seine Fehlerausgabe ging
ins Leere, und das Wurzelverzeichnis des LoxBerry wurde aus dem fünften
Argument geglaubt. Danach löscht der Installer den Konfigurationsordner. Hatte
das Sichern nicht geklappt, waren EVCC-Passwort und Endpunkt-Token weg.

* **`preupgrade.sh`** sucht die LoxBerry-Wurzel und prüft sie (mit
  `config/system/general.json`). Die Sicherung entsteht neben ihrem Platz,
  wird per `diff -r` gegen das Original geprüft und erst dann an ihren Platz
  gebracht; die alte Sicherung fällt zuletzt. Scheitert etwas, bricht das
  Update mit Rückgabewert 2 ab, **bevor** etwas gelöscht wird, und die alte
  Fassung bleibt samt Konfiguration stehen.
* **`postupgrade.sh`** löscht die Sicherung nur, wenn das Zurückstellen
  nachweislich gelungen ist. Sonst bleibt sie liegen, und das Protokoll sagt,
  wo.
* Eine Datei, die es in der Konfiguration nicht mehr gibt, kommt aus einer
  alten Sicherung nicht mehr zurück (bis 0.9.31 wurde in die vorhandene
  Sicherung hineinkopiert).
* **`uninstall`** räumt auch die Zwischenstände `.neu` und `.alt` weg – sie
  tragen dieselben Zugangsdaten.

Gemessen in WSL/Ubuntu mit nachgestelltem `purge_installation`
(`Pruefung-EVCC-0.9.32/messe_upgrade.sh`, sieben Fälle): 0.9.32 ohne Befund,
0.9.31 als Eichung mit fünf. Am LoxBerry selbst ist das Update **nicht**
gemessen.

## Neu in 0.9.30

**Behebt eine schwere Regression aus 0.9.29: die Oberfläche brauchte 19
Sekunden.** Wer 0.9.29 eingespielt hat, sollte 0.9.30 nachziehen.

Gemessen am 10.09.2026 auf einem LoxBerry mit EVCC 0.315.0-dev, unmittelbar
nach der Installation von 0.9.29:

```
http://<loxberry>/admin/plugins/evcc/index.php   HTTP 200 nach 19,37 s
```

Die Seite war nie kaputt — sie war unbenutzbar langsam. Die Ursache, einzeln
nachgemessen:

| Aufruf | Dauer |
|---|---|
| `apt-mark showhold` | 7,85 s |
| `apt-cache policy evcc` | 8,57 s |
| `dpkg --get-selections evcc` | 0,06 s |
| die Summe im Reiter Test | 16,95 s |

0.9.29 hatte für die neue Frage *Welche Fassung würde der Knopf einspielen?*
zwei apt-Aufrufe eingeführt. Der Reiter *Test* ist aber Teil **derselben**
Seite wie alle anderen Reiter — die beiden Aufrufe liefen deshalb bei jedem
Seitenaufruf. Ein Werkzeug mit siebzehn Sekunden Laufzeit gehört nicht an
einen Seitenaufbau.

Zwei Änderungen:

* **Die Sperre wird über `dpkg` gelesen, nicht über `apt-mark`.** Beide lesen
  denselben Zustand aus `/var/lib/dpkg/status`, aber `apt-mark` lädt dazu den
  ganzen Paketbestand. Die Reihenfolge war schlicht falsch herum.
* **Die Fassung, die apt einspielen würde, bestimmt der Abrufdienst**, höchstens
  einmal je Stunde, und legt sie unter `/tmp/evcc/apt_kandidat.txt` ab. Die
  Oberfläche liest nur noch das Ergebnis. Steht nichts Frisches bereit, sagt
  sie über den Kandidaten **nichts** — „konnte ich nicht feststellen" und „es
  gibt keinen" bleiben unterscheidbar. Nach einem Update wird die hinterlegte
  Zahl weggeworfen; der nächste Lauf des Abrufdienstes holt sie innerhalb
  einer Minute nach.

Am Gerät nachgemessen: **19,37 s → 2,10 s**, `ev_update_lage()` von 16,95 s auf
0,05 s. Der Abrufdienst legte den Kandidaten `0.315.0` ab.

Bei der Gelegenheit am selben Gerät belegt, was 0.9.29 eingeführt hatte:
`mosquitto_sub -t 'evcc2lox/#' --retained-only` liefert **46** zurückbehaltene
Themen — genau die 46, die die Tabelle vorsieht.

## Neu in 0.9.29

Alles in diesem Abschnitt ist am 10.09.2026 an einem laufenden LoxBerry mit
EVCC 0.315.0-dev gemessen, nicht abgeleitet.

**Der Knopf *EVCC jetzt aktualisieren* konnte nicht wirken — und sagte es
nicht.** Steht das Paket `evcc` auf halten (`apt-mark hold`), bricht
`apt-get install -y` mit Rückgabewert 100 ab: *Held packages were changed and
-y was used without --allow-change-held-packages*. Zwei Knopfdrücke endeten so,
und im Protokoll stand nur die Zahl 100. Das Aktualisierungsskript erkennt die
Sperre jetzt **vor** dem Lauf, nennt sie im Klartext und hört auf. Überfahren
wird sie ausdrücklich nicht — wer sie gesetzt hat, wollte sie; oft ist sie das
Einzige, was eine nightly-Paketquelle aufhält. Aufheben lässt sie sich als root
mit `apt-mark unhold evcc`.

**Die Oberfläche nannte eine Fassung und der Knopf holte eine andere.** Unter
*Gibt es eine neuere EVCC-Fassung?* stand EVCCs eigene Angabe
`availableVersion` — das ist die neueste **stabile** Fassung, die EVCC kennt.
Eingespielt wird aber, was `apt` aus allen eingetragenen Paketquellen als
höchste findet. Gemessen standen beide Zahlen gleichzeitig da: EVCC meldete
`0.315.0`, `apt` hätte `0.316.0~dev.1788920311` aus der nightly-Quelle
genommen. Der Reiter *Test* hat dafür jetzt eine eigene, gemessene Zeile:
*Welche Fassung würde der Knopf einspielen?*

**Ein Rückschritt wurde als neuere Fassung gemeldet.** Verglichen wurde nur auf
Ungleichheit. Sobald einmal eine Entwicklerfassung `0.316.0-dev` läuft, meldete
dieselbe Zeile `0.315.0` als „neuer". Der Vergleich kennt jetzt eine Ordnung
(`dev` < `alpha` < `beta` < `RC` < Release) und beide Schreibweisen — `apt`
führt die Tilde, `evcc -v` den Bindestrich.

**Ein Haken auf einem gesperrten Weg.** *Kann die Oberfläche EVCC
aktualisieren?* prüfte nur, ob die Skriptdatei vorhanden ist. Sie fragt jetzt
zusätzlich, ob das Paket gesperrt ist und welche Fassung die Paketquelle
anbietet — und unterscheidet „konnte ich nicht feststellen" von „geprüft und in
Ordnung".

**MQTT: Zustände werden jetzt zurückbehalten.** Bis 0.9.28 ging jedes Thema
flüchtig hinaus; nach einem Neustart des Miniservers oder des Gateways standen
die virtuellen Eingänge leer, bis der nächste Abruf lief. Gemessen: unter
`evcc2lox` kamen in 25 Sekunden 266 Zeilen an, zurückbehalten lag **nichts** —
während im selben Broker 2331 zurückbehaltene Themen anderer Linien lagen.
Von den 109 Feldern gehen jetzt **46 zurückbehalten** und 63 flüchtig hinaus:

* **zurückbehalten** — Zustände und Einstellungen: Betriebsart, Grenzen,
  Ströme, Prioritäten, Pläne, `verbunden`, `lädt`, `freigegeben`, die
  Speichereinstellungen der Anlage und das Fehlerflag;
* **flüchtig** — alles mit Zeitbezug: Leistungen, Energien, Preise, Prognosen,
  Restzeiten, Sitzungswerte und der gemessene Ladestand;
* **nie zurückbehalten** — das Lebenszeichen `OK`, `ALTER_S`, `DIENST`,
  `BETRIEBSBEREIT`. Sonst stünde nach einem gestorbenen Abrufdienst für immer
  „läuft“ im Broker.

Ein Thema mit **leerer** Nutzlast geht immer flüchtig hinaus, auch wenn die
Tabelle es zurückbehalten würde: eine leere Nutzlast **löscht** ein
zurückbehaltenes Thema im Broker. Aus demselben Grund stehen `letzter_fehler`
und `lpN_fahrzeug_name` gar nicht erst in der Tabelle — sie sind im Regelfall
leer. Welches Thema zurückbehalten wird, steht jetzt in der Namenstabelle im
Reiter *Einbindung in Loxone*.

Wer in Loxone auf einen zurückbehaltenen Zustand baut, verknüpft ihn mit `OK`
und `BETRIEBSBEREIT` — ein zurückbehaltener Wert sagt nicht, ob er fünf
Sekunden oder fünf Tage alt ist.

**Die Begründung von EVCC ging verloren.** Ein Befehl, den EVCC ablehnt,
lieferte nur `HTTP 400 von http://127.0.0.1:7070/api/buffersoc/1`. Gemessen
antwortet EVCC dabei mit `{"error":"battery not configured"}` — dem Satz, der
alles erklärt. Er steht jetzt in der Antwort und im Protokoll.

**Gerundet wird weiterhin, aber nicht mehr still.** Loxone sendet aus einem
Analogbaustein Kommazahlen; `limitsoc=50.5` ging als `.../limitsoc/51` hinaus
und in der Antwort stand nur `WERT=51`. Abgewiesen wird die Kommazahl
weiterhin nicht — sonst wäre der Befehl aus Loxone unbenutzbar —, aber die
Antwort trägt jetzt zusätzlich `GERUNDET=50.5`.

### Nicht geändert

Die Prüfmatrix des Endpunkts wurde am Gerät durchgemessen und hielt durch:
fehlendes Token, falsches Token, unbekannte Aktion, eingeschleuster Befehl
(`aktion=status;id`, `wert=pv;rm -rf /`, `feld=../../etc/passwd`), die Grenzen
aller Zahlbefehle und ein Ladepunkt außerhalb 1..4 wurden sämtlich mit einer
eigenen Begründung abgewiesen. Die drei Ausgänge der Selbstprüfung antworteten
wie vorgeschrieben.

### Was nicht gemessen ist

An dieser Anlage führt EVCC **keinen Ladepunkt** und **keinen Hausspeicher**.
Alle schreibenden Befehle wurden deshalb bis zur Grenze des Plugins gemessen —
Token, Bereich, Pfadbildung, Weiterreichen an EVCC —, aber keiner hat je eine
Ladung geschaltet. Ob `retain` an dieser Linie in Loxone ankommt, ist am
Broker belegt, nicht am Miniserver: die virtuellen Eingänge dieser Linie sind
noch nicht eingerichtet.

## Neu in 0.9.28

Ein Wort in der erzeugten Loxone-Vorlage: „muessen" heißt jetzt „müssen".
Sichtbar war es in Loxone Config als Anzeigename.

## Neu in 0.9.27

Eine Durchsicht der veröffentlichten 0.9.26 hat 38 Punkte ergeben; behoben
sind alle bis auf einen (siehe *Offen* am Ende dieses Abschnitts). Was für den
Betrieb zählt:

**Ein Lademodus außerhalb 0..3 beendete die Ladung.** `wert=4`, `7`, `99` oder
`-3` an `aktion=modus` wurden stillschweigend auf `off` abgebildet und mit
`OK=1` quittiert — ein Analogausgang, der aus irgendeinem Grund einen falschen
Wert schickte, schaltete damit die Ladung ab. Jetzt wird abgewiesen:
`MODUS_UNGUELTIG`. Ebenso kennen `smartcostlimit`, `limitenergie` und
`netzladegrenze` jetzt Grenzen; ohne sie ging eine negative Ladeenergiegrenze
ungeprüft an EVCC.

**Neun Felder standen dauerhaft auf 0.** `PROGNOSE_HEUTE/MORGEN/UEBERMORGEN`
und `PREIS_MIN/MAX/SCHNITT/RANG/STUNDEN/GUENSTIGSTE_STUNDE` wurden nur vom
Knopf im Reiter *Test* gefüllt, nie vom Abrufdienst. Wer der Empfehlung des
Plugins gefolgt ist und in Loxone `EVCC_PREIS_RANG ≤ 6` verglichen hat, hatte
damit eine **dauerhafte Ladefreigabe** — ein echter Rang beginnt bei 1, die 0
bedeutete „keine Daten". Der Abrufdienst holt die Werte jetzt selbst.

**Ein hinterlegtes Aktionstoken wurde stumm ersetzt.** Passte es nicht auf das
Muster der eigenen Erzeugung (32 Zeichen, Buchstaben und Ziffern), erzeugte das
Plugin beim nächsten Aufruf ein neues und überschrieb das alte — ohne eine
Zeile im Protokoll. Jede im Miniserver eingetragene Adresse wurde damit
ungültig, und ein Virtueller Ausgang wertet die 403 nicht aus. Betroffen war,
wer sein Token von Hand gesetzt oder aus einer Sicherung zurückgespielt hat.
Jetzt entsteht ein Token nur, wenn noch nie eines hinterlegt war; ein bewusst
geleertes bleibt leer, und der Reiter *Test* sagt, wie stark das vorhandene ist.

**Eine beschädigte `evcc.json` wurde nie geheilt.** Sie blieb beschädigt, jeder
Aufruf zog erneut die Zweitschrift und schrieb dabei eine Fehlerzeile — im Cron
bis zu zwölfmal die Minute. Jetzt wird aus der Zweitschrift wirklich
zurückgeschrieben, und gemeldet wird einmal, was tatsächlich geschah.

**`aktion=json` konnte mit HTTP 200 und null Byte antworten**, wenn EVCCs
Fehlermeldung an der Kappungsgrenze mitten in einem Umlaut endete. Die Kappung
ist jetzt zeichensicher, und der Endpunkt prüft das Ergebnis von `json_encode`.

**Neu: `?selftest=1&token=…`** beantwortet die Tokenfrage, ohne etwas
auszulösen — drei festgelegte Antworten. Und der Endpunkt schreibt jetzt auf
**jedem** Weg eine Protokollzeile mit der Adresse des Anrufers; bisher war
„der Miniserver ruft nicht an" von „er ruft an und wird abgewiesen" nicht zu
unterscheiden.

**Beim Zurückspielen einer Sicherung wird jetzt jeder Wert geprüft**, nicht nur
der Schlüsselname; ein Feld als Adresse, ein Text als Takt oder ein Nullbyte im
Passwort kamen bisher durch. Die Sicherungsdatei trägt einen lesbaren Kopf.

**Umbenannt: die Titel der Ausgangsvorlage** heißen jetzt `EVCC_SET_…` statt
`EVCC_…`. Grund: das Feld `entladeregelung` und der gleichnamige Befehl ergaben
zweimal denselben Bausteintitel, und in der Bausteinsuche von Loxone Config
stehen Eingänge und Ausgänge nebeneinander. **Wer die Ausgangsvorlage schon
importiert hat und sie erneut einliest, bekommt die neuen Ausgänge NEBEN die
alten** — Loxone Config legt beim Import neu an und überschreibt nichts. Die
alten löschen Sie von Hand. Eingänge, Statuszeile, MQTT-Themen und jede
Befehlserkennung sind unverändert; wer die Ausgänge nicht neu importiert, merkt
nichts.

**Die Feldtabelle ist umsortiert.** Gemessen gegen das Tag-Archiv v0.9.10:
alle 50 Felder von damals sind noch da und stehen untereinander in
unveränderter Reihenfolge — aber die 59 seither hinzugekommenen saßen mitten
drin, das erste an Stelle 11, mit 40 alten Feldern dahinter. Jetzt stehen sie
am Ende, und eine Prüfzeile im Reiter *Test* hält es so. **Für bestehende
Anlagen ändert sich dadurch nichts**: die Befehlserkennung von Loxone arbeitet
über den Feldnamen (`\i;NAME=\i\v`), nicht über die Position. Wer die
Statuszeile mit einem eigenen Skript nach Position ausliest, muss nachziehen.
Auch die Reihenfolge in der Importvorlage und in der Thementabelle des Reiters
*MQTT* folgt jetzt dieser Ordnung.

**Installer:** `postroot.sh` legt die sudo-Regel jetzt auch dann an, wenn der
Download der Paketquelle oder die Installation von EVCC fehlschlägt — genau die
zwei Fälle, in denen das Skript rät, EVCC von Hand nachzuinstallieren; bisher
hatte man danach Dienstknöpfe, die nicht wirken konnten. Die Paketliste wird
nur noch für die eigene Quelle aufgefrischt. `dos2unix` steht jetzt in
`dpkg/apt` und wird geprüft, statt Erfolg zu melden. Das Deinstallationsskript
räumt die Sicherung neben dem Datenordner wirklich ab; bisher blieb dort das
EVCC-Passwort im Klartext liegen, während die Meldung das Gegenteil sagte.
`cron.err` wird gekappt.

**Oberfläche:** Die Schlusszeile der Selbstprüfung zählt „nicht feststellbar"
nicht mehr als bestanden (gemessen: 24 Zeilen, 12 Haken, 8 Hinweise, 4 Kreuze —
ausgegeben wurde „20 von 24 bestanden"). Der Reiter *Einbindung in Loxone*
zeigt in Schritt 3 die Adresse, von der er spricht. Die sudo-Zeile und die
Dienstknöpfe messen die Wirkung statt des Rückgabewerts. Vier neue Prüfzeilen:
Eindeutigkeit der Bausteintitel über beide Vorlagen, Regeln fürs
Zurückspielen, Stärke des Aktionstokens, und die Reiterprüfung urteilt nicht
mehr über die leere Menge.

**Offen:** Der Hausstandard verlangt, Zustände mit *retain* zu senden und
Messwerte ohne. Dieses Plugin sendet bisher **kein** Thema retained. Die
Umstellung steht aus, bis am laufenden Gateway gemessen ist, wie es das
`retain`-Verb auf dem UDP-Eingang behandelt — eine leere Nutzlast als retained
gesendet löscht ein Thema im Broker, und das ist kein Risiko für eine
ungemessene Annahme.

## Neu in 0.9.18

Die Erkennung einer Entwicklerfassung prüfte nur auf `-dev`. Gemessen an
derselben Fassung schreibt `apt` sie aber als `0.315.0~dev.1786876734+3c25327f7`
mit **Tilde**, während `evcc -v` sie als `0.315.0-dev+3c25327f7` mit
Bindestrich meldet. Beide Schreibweisen werden jetzt erkannt — im Skript und im
Reiter *Test*.

## Neu in 0.9.17

**Das Update spielte eine Entwicklerfassung ein, ohne es zu sagen.**

Am Gerät gemessen: angekündigt war `0.314.0` (EVCCs eigene `availableVersion`),
eingespielt wurde `0.315.0-dev+3c25327f7`. Auf der Maschine ist der
**nightly**-Kanal von `dl.evcc.io` eingetragen, und `apt` nimmt die höchste
Fassung aus *allen* Quellen. Das Skript aus 0.9.15 begrenzte nur das
Auffrischen auf die EVCC-Quelle, nicht die Auswahl — und es nahm mit `head -1`
die erste gefundene Quelldatei, ohne zu erwähnen, dass es mehrere gibt.

- **Alle** `dl.evcc.io`-Quellen werden aufgefrischt und aufgelistet. Sind es
  mehrere, steht der Hinweis dabei, dass `apt` die höchste Fassung aus allen
  nimmt.
- Vor der Installation gibt das Skript **`apt-cache policy evcc`** aus. Dort
  steht, welche Fassung aus welchem Kanal genommen wird — wer das liest, wird
  nicht überrascht.
- Ist das Ergebnis eine Entwicklerfassung, wird das ausdrücklich gesagt — im
  Ausgabetext des Skripts **und** als Hinweis im Reiter *Test*, solange sie
  läuft.

**Gepinnt wird nicht.** Wer den nightly-Kanal eingetragen hat, hat das
vielleicht mit Absicht getan. Das Plugin entscheidet das nicht — es macht es
sichtbar.

## Neu in 0.9.16

Zwei Texte, die seit 0.9.15 nicht mehr stimmten — beide am Bildschirm einer
laufenden Anlage aufgefallen.

- **„Das Plugin aktualisiert EVCC nicht selbst"** stand unter dem Hinweis auf
  eine neuere EVCC-Fassung, während zwei Zeilen darüber in derselben
  Selbstprüfung *„Kann die Oberfläche EVCC aktualisieren? **Ja**"* stand. Zwei
  Aussagen auf einer Seite, die sich widersprechen. Der Satz hängt jetzt an
  dem, was wirklich möglich ist: Knopf vorhanden und freigegeben, vorhanden
  aber gesperrt, oder gar nicht vorhanden. Beide Stellen — Reiter *Test* und
  der Hinweis im Reiter *Einstellungen* — holen ihn aus **einer** Quelle.
- **„Fehlt ein Gerät (kein Speicher, keine PV), ist das richtig so"** erklärte
  nicht, warum 23 Felder fehlen, wenn EVCC schlicht keinen Ladepunkt führt.
  Gemessen an einer Anlage **mit** PV, aber ohne Wallbox: 13 von 51 Feldern
  aufgelöst, und alle fehlenden `lp*`- und `fz*`-Felder hatten genau diesen
  einen Grund. Führt EVCC keinen Ladepunkt, steht das jetzt dabei.

## Neu in 0.9.15

**EVCC lässt sich aus der Oberfläche aktualisieren — als Option, ab Werk aus.**

Das Plugin installiert EVCC ohnehin selbst und zeigt seit 0.9.13 an, wenn eine
neuere Fassung angeboten wird. Der Verweis auf die Kommandozeile war damit eine
halbe Funktion. Der Knopf steht im Reiter *Test*, ist **orange** (er unterbricht
eine laufende Ladung) und erscheint erst, wenn im Reiter *Einstellungen* der
Haken gesetzt ist.

Vier Wachen, ohne die es die Funktion nicht gäbe:

- **`/etc/evcc.yaml` wird nie ersetzt.** Bei einer geänderten
  Konfigurationsdatei fragt `dpkg` nach; in einem nicht-interaktiven Lauf
  entschiede sonst eine Vorgabe über die Datei des Anwenders. Deshalb
  `--force-confold` **und** eine datierte Sicherung vor jedem Lauf.
- **Das ausgeführte Skript liegt nicht im Plugin-Ordner.** Der gehört dem
  Benutzer `loxberry`; eine von root ausgeführte Datei, die ein
  unprivilegierter Benutzer schreiben kann, wäre eine Hintertür. Die
  Installation legt es nach `/usr/local/sbin/loxberry-evcc-update`, es gehört
  `root`, und die sudo-Regel nennt genau diesen einen Pfad — **ohne
  Argumente**, es gibt also nichts einzuschleusen.
- **Nur die Paketquelle von EVCC wird aufgefrischt**, nicht das ganze System.
  Ein `apt-get update` über alle Quellen kann an einer fremden, kaputten
  Quelle scheitern — und dann hätte das Plugin etwas zerlegt, was es nichts
  angeht.
- **Nie automatisch.** Kein Cron, kein stiller Lauf. Ein Update startet EVCC
  neu, und das entscheidet der Mensch.

Gemeldet wird die **Wirkung**, nicht der Rückgabewert allein: die Fassung wird
vor und nach dem Lauf ausgelesen und beides angezeigt. Hat sich nichts
geändert, steht das ausdrücklich da, statt einen Erfolg zu behaupten.

Die Deinstallation räumt Skript und sudo-Regel wieder weg — und sagt es
ausdrücklich, wenn sie ohne Root-Rechte läuft und es nicht kann, statt still zu
scheitern.

## Neu in 0.9.14

Beides am Bildschirm einer echten Anlage aufgefallen.

- **Die Fehlermeldung von EVCC kam abgeschnitten an.** Angezeigt wurde
  *„EVCC meldet: sponsorship"* statt *„sponsorship: token is expired — get a
  fresh one from https://sponsor.evcc.io"*. Der Grund: die Auswertung nahm den
  **ersten** lesbaren Teil der Struktur, und das ist offenbar nur die
  Fehlerklasse. Die Form von `fatal` ist nicht dokumentiert — sie war geraten.
  Jetzt werden **alle** lesbaren Teile in ihrer Reihenfolge zusammengesetzt:
  eine Zeichenkette kommt unverändert heraus, `{klasse, meldung}` ergibt genau
  den Satz aus der EVCC-Oberfläche, und jede andere Form verliert ebenfalls
  nichts.
- **„Es steht hier immer noch 127.0.0.1."** Der Wert im Feld *Adresse von
  EVCC* ist richtig — das Plugin läuft auf dem LoxBerry und erreicht EVCC über
  die Rückschleife. Anklicken lässt er sich von einem anderen Rechner aus
  nicht, denn im Browser heißt `127.0.0.1` immer *dieser* PC. Unter dem Feld
  steht jetzt die Adresse, die von dort aus wirklich trägt.

## Neu in 0.9.13

**Das Plugin hat gemeldet, alles sei in Ordnung, während nichts funktionierte.**

An einer echten Anlage gemessen: EVCC 0.311.1 läuft als Dienst, `/api/state`
antwortet mit HTTP 200 und gültigem JSON — und liefert 30 Schlüssel, die
ausnahmslos Konfiguration sind. Kein Messwert. Die eigene Oberfläche von EVCC
nannte den Grund: `sponsorship: token is expired`. EVCC hatte den Start
abgebrochen. In der Antwort stand das die ganze Zeit, im Schlüssel `fatal`,
dazu `setupRequired: true` und leere `loadpoints`.

Bis 0.9.12 hat das Plugin daraus 97 Nullen gemacht, **22 von 22 Prüfungen als
bestanden gemeldet** und die Leere mit *„Fehlt ein Gerät (kein Speicher, keine
PV), ist das richtig so"* erklärt. Beruhigend und falsch — und in Loxone sieht
0 kW Netzbezug aus wie ein ausgeglichenes Haus. Das ist die stille
Falschaussage, die diese Hausregeln als schlimmste Fehlerart führen.

- Eine neue Prüfzeile **„Läuft EVCC wirklich?"** steht vor der Feldzuordnung,
  weil sie deren Ursache beantwortet. Sie zeigt ein Kreuz und **gibt den
  Fehlertext von EVCC wörtlich wieder**.
- Die Reihenfolge der Diagnose ist Absicht: erst der Startfehler, dann
  „nicht eingerichtet". Wer damit anfängt, schickt jemanden in die
  Grundeinrichtung, dessen Konfiguration längst steht.
- Feldzuordnung und die vier Energiemanager-Zeilen beschwichtigen nicht mehr
  mit *„ohne PV-Anlage ist das normal"*, solange EVCC nicht läuft.
- Lässt sich **kein einziges** Feld zuordnen, obwohl EVCC läuft, ist das ein
  Befund und kein Hinweis.
- Neu für Loxone: **`EVCC_BETRIEBSBEREIT`** (0/1), **`FEHLER_NR = 5`**
  (Startfehler) und **`FEHLER_NR = 4`** (nicht eingerichtet). Der Fehlertext
  steht zusätzlich im Klartextfeld `LETZTER_FEHLER`. `OK` bleibt 1, denn die
  Werte *sind* aktuell; es gibt nur keine. Wer auf brauchbare Zahlen wartet,
  verknüpft `OK` **und** `BETRIEBSBEREIT`.
- Meldet EVCC eine neuere Fassung (`availableVersion`), steht das jetzt in der
  Oberfläche. Das Plugin aktualisiert EVCC nicht selbst.

Die Feldpfade wurden **nicht** geändert. Der erste Verdacht lautete, die Form
von `/api/state` habe sich in EVCC 0.311 verschoben; die Messung hat ihn
widerlegt. Wer hier „korrigiert" hätte, hätte funktionierende Pfade gegen
erfundene getauscht.

## Neu in 0.9.12

Drei Fehler, alle im Betrieb an einer echten Anlage aufgefallen — nicht am
Prüfstand.

- **Die Zweitschrift wurde gelesen, aber nie zurückgeschrieben.** Fehlt
  `evcc.json` (etwa weil ein Update den Konfigurationsordner entfernt hat),
  holte 0.9.11 die Werte bei *jedem* Aufruf erneut aus der Sicherung und
  schrieb jedes Mal eine Protokollzeile. Gemessen: fünf Aufrufe, fünf Zeilen,
  Datei nicht wiederhergestellt — und `ev_config()` läuft je Endpunktaufruf
  mehrfach, der Cron viermal die Minute. 0.9.10 hatte die Datei einmal kopiert
  und danach Ruhe gegeben; das war ein Rückschritt. Jetzt wird sie einmal
  wiederhergestellt und einmal gemeldet. Der unangemeldete Endpunkt legt
  weiterhin nichts an.
- **Der Reiter MQTT trug drei Überschriften mit demselben Wort** — eine fest
  im PHP, dazu `EINST.H_MQTT` und `MQTT.H_TITEL`, beide „MQTT". Die feste ist
  weg, die beiden anderen heißen jetzt *Veröffentlichung nach MQTT* und
  *MQTT-Gateway von LoxBerry*.
- **Der Knopf „EVCC-Oberfläche" konnte nie funktionieren.** Er zeigte auf die
  eingetragene Adresse, und die lautet üblicherweise `http://127.0.0.1:7070`.
  Aus Sicht des LoxBerry ist das richtig — im Browser des Anwenders heißt
  `127.0.0.1` aber *dieser PC*, und es kam ausnahmslos
  `ERR_CONNECTION_REFUSED`. Der Knopf setzt jetzt den Namen ein, unter dem die
  Seite gerade aufgerufen wurde, und behält den Port von EVCC. Die
  Konfiguration bleibt unangetastet: der Abruf des Plugins läuft weiter über
  `127.0.0.1`, und das ist dort auch richtig.
- **„Dienst start ausgeführt."** — der englische Unterbefehl von `systemctl`
  stand wörtlich in einem deutschen Satz. Es gibt jetzt je Vorgang einen
  eigenen, richtig gebeugten Satz in beiden Sprachen: *Der EVCC-Dienst wurde
  gestartet / angehalten / neu gestartet.*

## Neu in 0.9.11

### Zwei Ausfälle, die das Plugin am Gerät unbrauchbar gemacht haben

**Der Endpunkt für den Miniserver ist nie angelaufen.** `webfrontend/html/index.php`
suchte seine Programmbibliothek über `dirname(__DIR__) . '/htmlauth/ev_lib.php'`.
Im entpackten Archiv liegen `html/` und `htmlauth/` nebeneinander, auf dem
installierten LoxBerry in getrennten Bäumen — gesucht wurde dort
`webfrontend/html/plugins/htmlauth/ev_lib.php`, ein Verzeichnis, das es nicht
gibt. `require_once` brach fatal ab, und weil vier Zeilen darüber
`display_errors` abgeschaltet wird, kam beim Miniserver ein **leerer HTTP 500**
an: keine Meldung, kein Protokolleintrag. Gemessen im nachgebauten Aufbau:
**alle 18 Aufrufe** — vier lesende, vierzehn schreibende, dazu die
Token-Abweisung — endeten mit HTTP 500 und 0 Byte. Damit hat dieses Plugin auf
keiner echten Anlage je einen Wert nach Loxone geliefert und keinen Befehl
ausgeführt.

Genau diese Korrektur hatte `bin/ev_abruf.php` schon in 0.9.9 bekommen. Die
Nachbardatei nicht.

**Die Bedienoberfläche war ebenfalls nicht erreichbar.** `loxberry_system.php`
überschreibt beim Einbinden das `$p` des Aufrufers. `webfrontend/htmlauth/index.php`
las danach `$p['home']` und suchte `/libs/phplib/loxberry_web.php` — die Seite
brach fatal ab. Gemessen unter PHP 7.4 **und** 8.4: 0 Zeichen Ausgabe.

Beides ist behoben; jede Variable im Hauptteil trägt jetzt das Plugin-Kürzel.

### Die Selbstheilung hat ihre eigene Rettung zerstört

Eine **abgeschnittene** `evcc.json` — Stromausfall mitten im Schreiben — galt
nicht als beschädigt, sondern als leer. Es entstand die Werkseinstellung, und
weil das Token damit fehlte, wurde sofort zurückgeschrieben — **über die
intakte Zweitschrift**. Gemessen: EVCC-Passwort weg, Token neu (und damit alle
Adressen in Loxone Config ungültig), Sicherung mit vernichtet, kein Wort im
Protokoll.

Jetzt ist ungültiges JSON ein Fehler: er wird protokolliert, die Zweitschrift
wird **gelesen** statt überschrieben, und die beschädigte Datei bleibt als
`evcc.json.kaputt` liegen. Geschrieben wird über eine Nebendatei mit `rename` —
ein halb geschriebener Stand kann nicht mehr entstehen.

### Weitere behobene Fehler

- **MQTT-Autostart** wurde am Schlüssel `Autostart` abgelesen; er heißt
  `Gatewayautostart`. Der Reiter *Test* zeigte deshalb bei korrekt
  eingerichtetem Gateway ein dauerhaftes Kreuz und der Reiter *MQTT* eine
  Warnung, die nie zutraf.
- **Ohne JavaScript war die Seite leer.** `sm-active` stand nur in CSS und
  Skript, nie im ausgelieferten HTML. Jetzt entscheidet der Server, welcher
  Reiter offen ist.
- **Der unangemeldete Endpunkt hat geschrieben.** Ein Aufruf *ohne* Token legte
  Konfiguration, Sperrdatei und Zweitschrift an. Er liest jetzt nur noch.
- **Die Deinstallation ließ Passwort und Token liegen** — in
  `config/plugins/evcc.backup.evcc.json`, neben dem Ordner, den sie entfernt —
  und meldete zwei Zeilen später, beides sei gelöscht.
- **Die sudo-Regel wurde nie angelegt**, wenn EVCC schon installiert war. Wer
  EVCC von Hand eingerichtet hatte, bekam drei Knöpfe, die nie wirken konnten.
- **Die Loxone-Vorlage war nicht stabil**: ohne Zwischenspeicher fehlte je
  Fahrzeug ein Eingang. Da `/tmp` eine Ramdisk ist, entstand nach jedem
  Neustart die kurze Fassung.
- **MQTT lief über `socket_create`** aus der Erweiterung `php-sockets`, die
  nicht in `dpkg/apt` stand. Fehlt sie, ist das kein abfangbarer Fehler,
  sondern ein fataler. Jetzt über `stream_socket_client`, das zum Kern gehört.
- **Der Cron warf die Fehlerausgabe weg** — genau die Auskunft, die 0.9.9
  eingebaut hatte. Sie landet jetzt in `cron.err`.
- **Fehlermeldungen nennen den Antwortenden**: „Verbindung abgewiesen",
  „Zeitüberschreitung" und „kein Weg dorthin" sind drei verschiedene Ursachen.
  Kommt HTML statt JSON, steht das samt HTTP-Code und Anfang der Antwort da.
- Der Endpunkt fragt EVCC nicht mehr bei **jeder** Loxone-Abfrage selbst an;
  die Ausgangsvorlage trägt `CmdOnMethod`, `CmdOffMethod` und `Repeat`, die
  Eingangsvorlage ein `<Info>`-Element und `Unit`; `ctype_digit` ist raus;
  `CUSTOM_LOGLEVELS` und `ARCHITECTURE` stehen auf `false`, weil beide nichts
  bewirkt haben; die Überschrift im Reiter *Logdateien* heißt nicht mehr
  „Protokoll".

### Der Reiter Test ruft den Endpunkt jetzt wirklich auf

Achtzehn Prüfzeilen hatte 0.9.10 — und keine einzige rief den eigenen Endpunkt
auf. Beide Ausfälle wären am ersten Tag sichtbar gewesen. Die erste Zeile ist
jetzt ein echter HTTP-Aufruf. Geeicht in drei Richtungen: gegen 0.9.11 grün,
gegen den Endpunkt aus 0.9.10 rot mit der Meldung *„leere Antwort — der
Endpunkt ist mit einem fatalen Fehler abgebrochen"*, und ohne erreichbaren
Server ein **Hinweis** statt eines Kreuzes — ein Webserver, der nur eine
Anfrage zugleich bearbeitet, kann sich nicht selbst aufrufen, und ein Kreuz,
das nichts bedeutet, ist schlimmer als keine Prüfung.

Dazu neu: findet der Endpunkt seine Bibliothek, stimmen Reiterleiste, Bereiche
und Positivliste überein, ist die Vorlage unabhängig vom Zwischenspeicher, ist
jedes Suchmuster in der Statuszeile eindeutig, darf die Oberfläche den Dienst
schalten, gibt es eine Zweitschrift.

### Neue Werte und Befehle

**Rückmeldung für alles Schaltbare.** Bis 0.9.10 gingen 15 Befehle hinaus und
nur 7 kamen als Wert zurück — Loxone konnte nicht erkennen, ob ein Befehl
gewirkt hat. Ergänzt sind Mindest-Ladestand, kleinster und höchster Ladestrom,
Preisschwelle, Battery Boost, eingestellte Phasen, Batteriemodus,
Residualleistung und Entladeregelung.

**Neue Lesewerte:** Zählerstände für Netzbezug, PV-Ertrag und je Ladepunkt;
Solarprognose für drei Tage; Preisvorschau mit Minimum, Maximum, Durchschnitt,
**Rang der laufenden Stunde** und günstigster Stunde; die Wartegründe
(PV-Überschuss, Phasenumschaltung) als Minutenwerte; Sitzungsdaten mit Energie,
Kosten, Preis je kWh und CO₂; Ladedauer, Restenergie, Ladestrom; Fahrzeugname
als Text; eine Fehlernummer und die letzte Fehlermeldung im Klartext.

**Neue Befehle:** Ladeplan setzen (Ziel-Ladestand und Vorlauf in Stunden — die
Zeit rechnet das Plugin, Loxone kann keine ISO-Zeit bilden) und löschen,
Ladeziel in kWh, Fahrzeug zuordnen und lösen, Netzladegrenze setzen und
abschalten.

**Und eine Warnung, die dazugehört:** die neuen Felder und Befehle stammen aus
der EVCC-Dokumentation und sind **an keiner Anlage gemessen**. Sie sind deshalb
überall als solche gekennzeichnet — im Reiter *Test* getrennt gezählt, in der
Befehlstabelle in der Spalte *Herkunft*, im Kommentar der erzeugten
Loxone-Vorlage und in der Antwort des Endpunkts, die bei einem unbekannten Pfad
ausdrücklich sagt, dass der Befehl aus der Dokumentation stammt. Kennt Ihre
EVCC-Fassung ein Feld nicht, bleibt es leer und der Reiter *Test* sagt welches
— das ist kein Fehler des Plugins.

Nicht behauptet wird die **Einheit der Solarprognose**: ob EVCC sie in Wh oder
kWh liefert, hat niemand gemessen. Die Felder heißen deshalb
`EVCC_PROGNOSE_HEUTE` ohne Einheit im Namen, und der Wert geht durch, wie er
kommt. Einmal gegen die EVCC-Oberfläche halten.

### Nach dem Update prüfen

```bash
sudo -u loxberry php "$LBHOMEDIR/bin/plugins/<ordner>/ev_abruf.php"; echo "Rueckgabewert: $?"
```

Danach im Reiter *Test* die erste Zeile ansehen — sie beantwortet die Frage,
an der 0.9.10 gescheitert ist.

## Neu in 0.9.9

**Der Abrufdienst konnte nie starten.** `bin/ev_abruf.php` suchte seine Programmbibliothek
ueber `dirname(__DIR__) . '/webfrontend/htmlauth/…'`. Im entpackten Archiv
liegen `bin/` und `webfrontend/` nebeneinander, auf dem installierten
LoxBerry in getrennten Baeumen — der Aufruf endete dort bei jedem Cron-Lauf
mit `Failed opening required`. Weil die Cron-Zeile nach `/dev/null` schreibt,
stand das nirgends. Damit wurden seit der Einfuehrung des Dienstes keine Werte geholt.

Die Bibliothek wird jetzt ueber eine Kandidatenliste gesucht; findet keiner
sie, schreibt der Dienst auf die Fehlerausgabe, **welche Datei er wo gesucht
hat**, und endet mit Rueckgabewert 1 statt stillschweigend.

Nach dem Update einmal von Hand pruefen:

```bash
sudo -u loxberry php "$LBHOMEDIR/bin/plugins/<ordner>/ev_abruf.php"; echo "Rueckgabewert: $?"
```

## Was es tut

- **Richtet EVCC ein.** Bei der Installation wird die Paketquelle von evcc.io
  eingetragen und EVCC per `apt` installiert — kein Docker, keine Handarbeit.
  Ist EVCC schon vorhanden, bleibt es unangetastet.
- **Holt die Werte** im einstellbaren Takt (5 bis 60 s) über die REST-Schnittstelle.
- **Rechnet um.** Watt zu Kilowatt, Dauern zu Minuten (Sekunden, bei alten EVCC-Fassungen Nanosekunden), Anteile zu Prozent.
  Die Vorzeichen passen bereits: EVCC zählt Netzbezug und Speicherentladung
  positiv, der Energiemanager auch.
- **Liefert nach Loxone** auf zwei Wegen: über MQTT (der Regelweg) und über
  einen Token-geschützten HTTP-Endpunkt.
- **Erzeugt die Importdateien** für Loxone Config — virtuelle Eingänge und,
  wenn freigegeben, virtuelle Ausgänge.
- **Nimmt Befehle entgegen**: Lademodus, Limit-SoC, Phasen, Ströme, Priorität,
  Preisschwelle, Battery Boost, Batteriemodus, Puffer- und Prioritäts-SoC.

## Die vier Größen des Energiemanagers

| Vom Plugin | Anschluss | Umrechnung |
|---|---|---|
| `EVCC_NETZ_KW` | `Gpwr` | W → kW, Vorzeichen unverändert |
| `EVCC_PV_KW` | `Ppwr` | W → kW |
| `EVCC_SPEICHER_KW` | `Spwr` | W → kW, Vorzeichen unverändert |
| `EVCC_SPEICHER_SOC` | `Soc` | unverändert |

Ein Hinweis, der in der Oberfläche wiederholt wird: Wer die Wallbox zusätzlich
als Last in den Energiemanager hängt, lässt zwei Systeme dieselbe Steckdose
regeln. Meist ist es besser, die Wallbox EVCC zu überlassen und die
Ladeleistung nur als *Statuseingang* in den Baustein zu geben.

## Voraussetzungen

- LoxBerry 3.0 oder neuer
- Raspberry Pi (arm64/armhf) oder x86 — für diese Architekturen gibt es
  EVCC-Pakete
- Das MQTT-Gateway von LoxBerry, eingeschaltet unter *System → MQTT Gateway*.
  Es ist Bestandteil des Systems und kein Plugin.

## Einrichten

1. **EVCC selbst konfigurieren** — Wallbox, Zähler und Fahrzeuge in der
   EVCC-Oberfläche unter Port 7070. Das Plugin liest nur, was dort steht.
2. Im Reiter *Einstellungen* Adresse prüfen, Umfang festlegen.
3. Im Reiter *MQTT* das Abo ins Gateway eintragen. **Ohne diesen Eintrag kommt
   am Miniserver nichts an** — das ist die häufigste Fehlerursache.
   Das gilt für **MQTT-Gateway V1**. Ab Fassung 2 erscheint die Themengruppe
   von selbst in den *Subscriptions*, und einzutragen ist dort nichts; der
   Reiter *MQTT* liest die Fassung aus `config/system/general.json` und zeigt
   den Satz, der zu Ihrem Gateway passt.
4. Im Reiter *Einbindung in Loxone* die Vorlage erzeugen und importieren.
5. Im Reiter *Test* die Selbstprüfung ansehen.

Die Bausteine der vier Baustein-Listen aus dem Reiter *Einbindung in Loxone* stehen fertig verbunden auf
den Seiten „EVCC“, „EVCC Ladepunkt 1“, „EVCC Steuerung“ und „EVCC Hausspeicher und Tarif“ im
[LoxBerry-Plugins Musterprojekt](https://github.com/timanders22/LoxBerry-Plugins-Musterprojekt),
einer gemeinsamen Projektdatei mit allen Plugin-Seiten und Vorlagen.

## Steuerung aus Loxone

Standardmäßig **aus**. EVCC regelt selbst; wer zusätzlich aus Loxone eingreift,
hat zwei Regler am selben Ventil. Die Freigabe ist für Fälle gedacht, in denen
Loxone bewusst die Führung übernimmt.

Der Endpunkt liegt im unangemeldeten Bereich, damit Loxone ihn ohne
Zugangsdaten erreicht, und ist durch ein Token geschützt. Verglichen wird mit
`hash_equals`. Unbekannte Aktionen und Werte außerhalb des erlaubten Bereichs
werden abgewiesen, nicht zurechtgebogen.

**Trockenlauf:** Mit `&probe=1` an einer Befehlsadresse prüft der Endpunkt
alles wie beim echten Befehl – Token, Freigabe, Befehl, Ladepunkt, Wert und
Befehlsbremse – und antwortet wie echt, mit `PROBE=1` hinter `OK`. An EVCC geht
nichts, und weder die Befehlsbremse noch der Ladeplan merken sich etwas (ein
halber Ladeplan antwortet deshalb mit `GEMERKT=0`). Nur `probe=1` gilt; ein
anderer Wert und `probe=1` an einer lesenden Aktion werden mit HTTP 400
abgewiesen. Beispiel:
`/plugins/<ordner>/index.php?token=<TOKEN>&aktion=modus&lp=1&wert=pv&probe=1`

**Befehlsbremse:** Derselbe Wert geht innerhalb von 60 s nicht noch einmal an EVCC (Antwort
`UNVERAENDERT=1`), ein anderer Wert frühestens nach 10 s (HTTP 429, `GRUND=BREMSE`). Seit 0.9.43 merkt
sich das Plugin einen so abgewiesenen Wert (`;NACHREICHEN=1`) und reicht ihn nach Ablauf der 10 s mit
dem nächsten Abruf selbst nach – je Befehl und Ladepunkt nur den letzten; ein später durchgegangener
oder gleicher Wert streicht ihn, nach 300 s verfällt er. Das Protokoll nennt jedes Nachreichen.

**Schreiber-Wache:** Jeder schaltende Befehl darf `&von=<kennung>` tragen
(1 bis 32 Zeichen aus Buchstaben, Ziffern, `_` und `-`); die Loxone-Vorlage setzt
`von=loxone`. Der Endpunkt merkt sich je Befehl Kennung und Absenderadresse.
Eine ungültige Kennung wird mit HTTP 400 `GRUND=VON` abgewiesen, eine Adresse
ohne `von` geht immer und erscheint als „ohne Kennung“.

* **Melden (ab Werk an):** Schicken innerhalb des Zeitfensters (ab Werk 15 min,
  einstellbar 1–120) mehrere Schreiber Befehle, steht das gebremst im Protokoll,
  im Reiter *Test* (Tabelle „Schreiber der letzten 24 Stunden“) und in jeder
  weiteren Antwort als `;SCHREIBER=n`. Abgewiesen wird nichts. Auf Wunsch kommt
  eine LoxBerry-Meldung dazu, sobald neue Schreiber hinzukommen (ab Werk aus).
* **Fremde Schreiber abweisen (ab Werk aus):** Befehle eines Schreibers, der nicht
  in der Liste der erlaubten Schreiber steht, bekommen HTTP 409
  `GRUND=FREMDSCHREIBER`, und an EVCC geht nichts. Die Liste nennt je Eintrag eine
  Kennung, eine Adresse oder Kennung@Adresse. Rücknahmen (Batteriemodus `normal`,
  `planaus`, `netzladenaus`) werden nie abgewiesen. Erst einschalten, wenn der
  Reiter *Test* eine Woche lang nur die erwarteten Schreiber zeigt.
* Lässt sich der Merker nicht schreiben, geht der Befehl trotzdem hinaus; die
  Antwort trägt dann `;WACHE=MERKER`. Der Trockenlauf merkt sich nichts, prüft
  die Sperre aber wie echt. Die Befehlsbremse bleibt, wie sie war. Ein neues
  MQTT-Thema gibt es nicht.
* Eine ältere Vorlage ohne `von=loxone` arbeitet weiter. Es genügt, an die
  bestehenden Befehle `&von=loxone` anzuhängen; ein zweiter Import legte die
  Bausteine doppelt an.
* Kennungen der Plugins in diesem Haus, die am Endpunkt auftreten können:
  `loxone` (Loxone-Vorlagen), `einspeisebremse` (Einspeisebremse an Stellgliedern
  mit Plugin-Adresse, dort ab Werk aus) und `awattar` (Spotpreis-Kopplung). Ein
  eigener Weg (Skript, zweiter Miniserver) bekommt am besten eine eigene Kennung;
  dann kann die Liste der erlaubten Schreiber Kennungen statt Adressen nennen.

## EVCC neben Hausspeichern

Führt Loxone die Hausspeicher und gilt der Vorrang „Hausspeicher vor Auto“,
bekommt EVCC nur den Rest. Das Plugin entscheidet dabei nichts; es reicht die
Befehle von Loxone weiter. Solange EVCC keinen Ladepunkt führt, ist nichts davon
nötig.

* **`residualleistung`** setzt Loxone auf die Leistung in Watt, die die
  vorrangigen Speicher gerade noch aufnehmen können (etwa Ladereserve der ersten
  Batterie plus Restaufnahme der zweiten). Einen positiven Wert lässt EVCC laut
  seiner Dokumentation als Reserve stehen und lädt nur mit dem, was darüber hinaus
  eingespeist wird.
* **Zwangsentladung eines Hausspeichers** (etwa in einer teuren Stunde): Die
  dabei entstehende Einspeisung hielte EVCC für PV-Überschuss und lüde das Auto aus
  dem Speicher. Deshalb kommt die Entladeleistung in dieser Zeit mit auf
  `residualleistung`.
* **`batterieboost`** bleibt aus (0). Eingeschaltet entlädt EVCC den Hausspeicher
  absichtlich ins Auto, und das ist genau der Fluss, den der Vorrang ausschließt.
* **`entladeregelung`** wirkt nur auf einen Speicher, den EVCC selbst kennt und
  steuert. Ein Speicher, den Loxone oder ein anderes Plugin führt, ist davon nicht
  erfasst.
* Die Befehlsbremse lässt einen geänderten Wert höchstens alle 10 Sekunden durch
  (sonst HTTP 429; den zuletzt abgewiesenen reicht das Plugin seit 0.9.43 nach Ablauf
  selbst nach). Loxone sendet die Residualleistung trotzdem gestuft (etwa auf
  100 W gerundet) und nur bei Änderung.
* Ob EVCC so regelt, wie es soll, zeigt die EVCC-Oberfläche (Reserve und
  Ladeleistung am Ladepunkt).
* **EVCC an einem Speicher-Plugin:** Steuert EVCC selbst einen Hausspeicher über
  den Endpunkt eines LoxBerry-Plugins (in `/etc/evcc.yaml`, etwa BatterieBMS mit
  `aktion=batteriemodus`), gehört `&von=evcc` an diese Adresse. Die
  Schreiber-Wache des Speicher-Plugins zeigt EVCC dann mit Namen statt als „ohne
  Kennung“, und BatterieBMS erkennt EVCC daran für die Einstellung „Führung“.
  Dieses Plugin ändert `/etc/evcc.yaml` nie; die Adresse trägt man in EVCC selbst
  ein.

## Laden nach Strompreis

Ist in EVCC ein Spottarif hinterlegt (Tibber, aWATTar, Octopus, EPEX Spot),
reicht das Plugin drei Werte durch: den aktuellen Arbeitspreis, die
Einspeisevergütung und den CO₂-Anteil — dazu je Ladepunkt die Meldung, ob
gerade *wegen des günstigen Preises* geladen wird. Die Preisgrenze
(`smartCostLimit`) lässt sich aus Loxone setzen.

Die Entscheidung trifft **EVCC**. In Loxone eine zweite Preisautomatik zu
bauen, führt dazu, dass beide gegeneinander schalten; im Reiter *Loxone* steht,
warum und was stattdessen sinnvoll ist.

## Was beim Entfernen passiert

Das Plugin entfernt **EVCC nicht mit**. Wer das Plugin deinstalliert, will
meistens nur die Loxone-Anbindung los — nicht seine eingerichtete
Wallbox-Steuerung samt Datenbank. Das Entfernen von EVCC steht im
Deinstallationsprotokoll.

Was **sehr wohl** mitgeht, sind Konfiguration und Daten des Plugins. In
`evcc.json` steht das EVCC-Passwort im Klartext und das Token des
unangemeldeten Endpunkts; beides bleibt nach dem Entfernen nicht liegen.

Bis 0.9.32 stimmte das nicht: die Zweitschrift neben dem Konfigurationsordner
blieb liegen (siehe „Neu in 0.9.33“). Seit 0.9.33 räumt die Deinstallation
außerdem die zurückbehaltenen MQTT-Themen der Linie im Broker ab.

## Bekannte Unschärfe

Die MQTT-Themen von EVCC sind dokumentiert, die genaue Form der
REST-Antwort `/api/state` ist es nicht — und sie hat sich zwischen
EVCC-Fassungen schon verschoben. Das Plugin nimmt deshalb je Feld mehrere
Kandidatenpfade an und zeigt im Reiter *Test*, welcher wirklich getroffen hat.
Fehlt ein Feld, das es geben müsste, zeigt der Knopf *Rohantwort* die
unveränderte Antwort von EVCC; die Zuordnung ist dann eine Zeile in
`ev_felder()`.

## Fassung 0.9.25 — der Stat-Zwischenspeicher
Die Protokollkappung (512 000 Byte) stand in
`webfrontend/htmlauth/ev_lib.php:134`. PHP merkt sich aber die Antworten von
`stat()`: innerhalb **eines** Prozesses sieht `filesize()` die erste Größe
und danach nie wieder eine neue — `file_put_contents(…, FILE_APPEND)` macht
den Eintrag nicht ungültig. Die Kappung fällt dann still aus.

Gemessen am 29.08.2026, 20 000 Zeilen im selben Prozess:

| | ohne `clearstatcache` | mit |
|---|---|---|
| PHP 7.4.33 | 1 220 000 Byte, **nicht gekappt** | 220 332 Byte, gekappt |
| PHP 8.4.24 | 220 332 Byte, gekappt | 220 332 Byte, gekappt |

Die beiden PHP-Fassungen verhalten sich also verschieden — und LoxBerry 3.x
fährt 7.4. Wer nur unter 8.4 misst, sieht den Fehler nie. Folgen hatte das
hier nicht: die Aufrufer sind kurzlebig, und ein **frischer** Prozess kappt
richtig. Eine Funktion darf aber nicht davon abhängen, wer sie wie oft ruft.

Abhilfe: `clearstatcache(true, …)` **vor** dem Tor; der zweite Parameter
beschränkt das Leeren auf diese eine Datei. Dasselbe Muster tragen Robonect,
Saugroboter, SignalBot, Octopus, Sprachsteuerung und WärmepumpeCloud schon
länger — es ist am 29.08.2026 im ganzen Bestand nachgezogen worden.

## Lizenz

Apache 2.0. EVCC selbst steht unter MIT und wird nicht mitgeliefert, sondern
aus der offiziellen Paketquelle installiert.

## Änderungen

Die Freigabenotiz zu jeder Fassung steht bei den Releases:
<https://github.com/timanders22/LoxBerry-Plugin-EVCC/releases>

Was hier noch steht, beschreibt einzelne Fassungen ausführlicher, als es auf
die Release-Seite passt. Maßgeblich ist die Release-Seite.

### 0.9.1

- **Zustand nach einem Ausfall.** Schlug der Abruf fehl, gab das Plugin den
  letzten guten Stand mit `ok=0` zurück, schrieb das aber nicht in den
  Zwischenspeicher. Die Datei behielt `ok=1`, und weil ihr Zeitstempel
  stehenblieb, galt sie bei jedem Loxone-Abruf als veraltet — jede Abfrage
  stellte eine eigene HTTP-Anfrage und lief in die Zeitgrenze. Gemessen an
  einem Takt von 10 s und sekündlicher Abfrage: 57 Versuche je Minute vorher,
  12 nachher. Das Alter (`ALTER_S`) wächst weiter wie bisher.
- **Token.** Der Rückfall auf `mt_rand` ist entfallen. Er war gefährlicher als
  gar keiner: aus wenigen Ausgaben eines Mersenne-Twisters lässt sich der
  innere Zustand bestimmen, und dieses Token schützt den einzigen schaltenden
  Endpunkt. Fehlt sichere Zufälligkeit, wird abgebrochen und gesagt, warum.
  Die erste Erzeugung läuft jetzt unter einer Sperre.
- **Sicherung beim Update** liegt nicht mehr unter `/tmp` (auf dem LoxBerry
  eine Ramdisk), sondern unter `data/plugins/`. Ein Neustart zwischen den
  beiden Update-Schritten hätte sonst die Zugangsdaten mitgenommen.
- **Deinstallation** entfernt Konfiguration und Daten mit — bis 0.9.0 blieb das
  Passwort im Klartext liegen.
- **MQTT.** Thema und Nutzlast werden vor dem Senden gesäubert. Das Gateway
  liest zeilenweise und trennt an Leerzeichen; ein Umbruch oder ein Leerzeichen
  im Thema hätte die Nachricht zerteilt. Fehlgeschlagene Sendungen zählen nicht
  mehr als erfolgreich.
- **Sperrdatei.** Ließ sie sich nicht öffnen, endete der zeitgesteuerte Abruf
  ohne einen Eintrag im Protokoll. Jetzt steht dort, was zu prüfen ist.
- **Kleinigkeiten.** `str_replace` bekommt seinen Wert als Zeichenkette
  (unter PHP 8.1 sonst eine Verwarnung, ab 9 ein Fehler); wiederholte Meldungen
  werden im Arbeitsspeicher gemerkt statt bei jedem Durchlauf aus einer Datei
  gelesen; `jq` und `mosquitto-clients` sind aus den Paketabhängigkeiten
  entfernt, weil sie nirgends benutzt wurden.
- **Neu im Reiter Loxone:** ein Abschnitt zum Laden nach Strompreis und einer
  zur Rückfallebene, in der Loxone EVCC ohne dieses Plugin anspricht — samt der
  Bedingung, unter der das überhaupt geht.
