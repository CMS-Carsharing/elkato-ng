# Analyse: Software_Vertragsvorlage.md

## Prüfung auf Konsistenz mit Leistungsbeschreibung.md und AVV.md

Stand: 27.12.2026

---

## Zusammenfassung

Die Vertragsvorlage weist **erhebliche Inkonsistenzen** mit den anderen Vertragsdokumenten auf und muss in mehreren Bereichen angepasst werden, bevor sie von Auftraggeber und Auftragnehmer akzeptiert werden kann.

**Kritische Punkte:**
- ❌ Falsche Vertragspartei (CMS statt ELKATO-NG-Team)
- ❌ Fehlende Referenz auf hostsharing.net als Subunternehmer
- ❌ Inkonsistente Leistungsbeschreibung
- ❌ Anhänge nicht korrekt referenziert
- ⚠️ Preisstruktur unklar
- ⚠️ Data Act Regelungen müssen geprüft werden

---

## Detaillierte Inkonsistenzen

### 1. KRITISCH: Vertragsparteien (Präambel & gesamtes Dokument)

**Aktuell in Vertragsvorlage:**
```
zwischen
**[Carsharing Union Markt Schwaben e.V:]**,
[Anschrift], vertreten durch [Name, Funktion]
-- nachfolgend „CMS" --
```

**Sollte sein (gemäß Leistungsbeschreibung & AVV):**
```
zwischen
**ELKATO Betriebs- und Entwicklungsteam (ELKATO-NG-Team)**,
[Anschrift], vertreten durch [Name, Funktion]
-- nachfolgend „Auftragnehmer" --

und

**[Name des Vereins]**,
[Anschrift], vertreten durch [Name, Funktion]
-- nachfolgend „Auftraggeber" --
```

**Problem:** 
- CMS (Carsharing Union Markt Schwaben e.V.) ist ein spezifischer Verein, nicht der Auftragnehmer
- Die Begriffe "CMS" und "Verein B" sind inkonsistent mit "Auftragnehmer" und "Auftraggeber" aus AVV und Leistungsbeschreibung
- Im gesamten Dokument müssen "CMS" durch "Auftragnehmer" und "Verein B" durch "Auftraggeber" ersetzt werden

**Änderungsumfang:** Gesamtes Dokument (ca. 50+ Stellen)

---

### 2. KRITISCH: Präambel - Produktname

**Aktuell:**
```
CMS betreibt einen Online-Buchungsservice „Elkato"
```

**Sollte sein:**
```
Der Auftragnehmer betreibt einen Online-Buchungsservice „ELKATO-Buchung"
```

**Problem:** Inkonsistente Schreibweise (Elkato vs. ELKATO-Buchung)

---

### 3. KRITISCH: § 1 Abs. 2 - Leistungsumfang

**Aktuell:**
```
(2) Zum Leistungsumfang gehören:
- die Bereitstellung der Software einschließlich des Hostings
- die Speicherung der bei der Nutzung anfallenden Daten
- die einmalige Einrichtung für Verein B (§ 2)
- die Pflege und Weiterentwicklung der Software (§ 4)
```

**Sollte sein (gemäß Leistungsbeschreibung Abschnitt 2):**
```
(2) Zum Leistungsumfang gehören:
- Mandantenverwaltung mit 1-3 Administrator-Zugängen
- Administratorfunktionen (Stammdatenverwaltung, Buchungsunterstützung, Abrechnungsfunktionen)
- Mitgliederfunktionen (Buchungsverwaltung, Kalenderansichten)
- Systemfunktionen (Protokollierung, Suchfunktionen, Sicherheit)
- Bereitstellung auf gehosteter Infrastruktur (hostsharing eG, Deutschland)
- Wartung und Updates
- Datensicherung (verschlüsselt auf eigenen Systemen)
- Technischer Support

Detaillierte Beschreibung siehe Leistungsbeschreibung (Anhang 1).
```

**Problem:** Zu allgemein, deckt nicht den tatsächlichen Funktionsumfang ab

---

### 4. KRITISCH: § 1 Abs. 3 - Hosting und Subunternehmer

**Aktuell:**
```
(3) Übergabepunkt ist der Internetanschluss des Rechenzentrums, in dem
die Software betrieben wird.
```

**Sollte sein:**
```
(3) Die Software wird auf gehosteter Infrastruktur bei hostsharing eG (Deutschland) betrieben. Der Auftragnehmer setzt diesen Subunternehmer gemäß der Auftragsverarbeitungsvereinbarung (Anhang 2) ein. Übergabepunkt ist der Internetanschluss des Rechenzentrums.
```

**Problem:** Keine Erwähnung des Subunternehmers hostsharing.net

---

### 5. MITTEL: § 2 - Einrichtung

**Aktuell:**
```
(1) CMS richtet die Software für Verein B ein. Die Einrichtung umfasst
das Anlegen des Mandanten, die Grundkonfiguration, das Anlegen der
ersten Fahrzeuge und Ressourcen sowie der Administratorzugänge.
```

**Sollte sein:**
```
(1) Der Auftragnehmer richtet die Software für den Auftraggeber ein. Die Einrichtung umfasst:
- Anlegen des Mandanten
- Bereitstellung von 1-3 Administrator-Zugängen
- Grundkonfiguration
- Anlegen der ersten Bereiche, Fahrzeuge und Ressourcen
- Einweisung der Administratoren
```

**Problem:** Unvollständige Beschreibung, fehlt Anzahl der Admin-Zugänge

---

### 6. KRITISCH: § 3 Abs. 4 - Datenhoheit

**Aktuell:**
```
(4) Die von Verein B und ihren Mitgliedern eingegebenen Daten stehen
im Verhältnis der Parteien Verein B zu. CMS darf sie nur nutzen, soweit
dies zur Erfüllung dieses Vertrages erforderlich ist.
```

**Sollte sein (gemäß Leistungsbeschreibung Abschnitt 5):**
```
(4) Die vom Auftraggeber und seinen Mitgliedern eingegebenen Daten stehen im Verhältnis der Parteien dem Auftraggeber zu. Der Auftragnehmer darf sie nur nutzen, soweit dies zur Erfüllung dieses Vertrages erforderlich ist. Der Auftragnehmer ist berechtigt, personenbezogene Daten zu anonymisieren und die anonymisierten Daten zum Zweck der Produktverbesserung zu verwenden.
```

**Problem:** Fehlt Regelung zur Datennutzung für Produktverbesserung (siehe Leistungsbeschreibung 5 & AVV 12.6)

---

### 7. NIEDRIG: § 4 - Pflege und Weiterentwicklung

**Aktuell:** Grundsätzlich konsistent

**Verbesserung:**
```
(1) Die Weiterentwicklung der Software ist Bestandteil dieses
Vertrages und mit der monatlichen Vergütung abgegolten. Sie umfasst
Fehlerbehebungen, Sicherheitsaktualisierungen und Verbesserungen und
neue Funktionen, die der Auftragnehmer allgemein für die Software bereitstellt.
Die Software steht unter der GNU General Public License Version 2 (GPL v2).
```

**Problem:** Lizenzmodell fehlt (siehe Leistungsbeschreibung Abschnitt 7)

---

### 8. KRITISCH: § 5 - Verfügbarkeit

**Aktuell:**
```
(1) CMS garantiert keine bestimmte Verfügbarkeit der Software.
```

**Sollte sein (konsistent mit Leistungsbeschreibung):**
```
(1) Der Auftragnehmer garantiert keine bestimmte Verfügbarkeit der Software. Eine ununterbrochene oder jederzeit fehlerfreie Nutzbarkeit ist nicht geschuldet. Der Auftragnehmer bemüht sich um eine hohe Verfügbarkeit im Rahmen des wirtschaftlich und technisch Zumutbaren.
```

**Problem:** Zu negativ formuliert, sollte Bemühungen erwähnen

---

### 9. KRITISCH: § 6 Abs. 1 - Pflichten des Auftraggebers

**Aktuell:**
```
(1) Verein B verwaltet die Zugänge seiner Mitglieder und sperrt
Zugänge ausgeschiedener Mitglieder unverzüglich.
```

**Sollte sein:**
```
(1) Der Auftraggeber verwaltet über die Administrator-Zugänge die Zugänge seiner Mitglieder und sperrt Zugänge ausgeschiedener Mitglieder unverzüglich. Der Auftraggeber ist für die Stammdatenverwaltung (Mitglieder, Ressourcen, Bereiche) verantwortlich.
```

**Problem:** Unvollständig, fehlt Verweis auf Admin-Funktionen

---

### 10. KRITISCH: § 10 - Datenschutz und Vertraulichkeit

**Aktuell:**
```
(2) Die Parteien schließen hierzu gesondert einen Vertrag zur
Auftragsverarbeitung nach Art. 28 DSGVO. Vor dessen Abschluss
verarbeitet CMS keine personenbezogenen Daten der Mitglieder.
```

**Sollte sein:**
```
(2) Die Parteien schließen hierzu die Auftragsverarbeitungsvereinbarung (AVV) nach Art. 28 DSGVO (Anhang 2). Die AVV ist integraler Bestandteil dieses Vertrages und tritt mit diesem in Kraft.
```

**Problem:** 
- AVV sollte nicht "gesondert" geschlossen werden, sondern als Anhang Teil des Vertrages sein
- Formulierung "Vor dessen Abschluss verarbeitet CMS keine..." ist unpraktisch

---

### 11. KRITISCH: § 11 - Data Act Regelungen

**Aktuell:** Umfangreiche Data Act Regelungen vorhanden

**Problem:** 
- Data Act (EU) 2023/2854 ist sehr neu (2023)
- Regelungen sind sehr detailliert und komplex
- Müssen mit Leistungsbeschreibung und AVV abgestimmt werden
- Exportierbare Datenformate müssen spezifiziert werden

**Empfehlung:** 
- Grundsätzlich beibehalten (rechtlich wichtig)
- Datenformate präzisieren: "CSV für Buchungsdaten, JSON für Konfiguration"
- Nicht exportierbare Daten klarer definieren
- Mit § 8 Abs. 5 (Vertragsende) abstimmen

---

### 12. KRITISCH: § 12 Abs. 1 - Anhänge

**Aktuell:**
```
(1) Anhänge 1, 2 und 3 sind Bestandteil dieses Vertrages.
```

**Sollte sein:**
```
(1) Folgende Anhänge sind Bestandteil dieses Vertrages:
- Anhang 1: Leistungsbeschreibung
- Anhang 2: Auftragsverarbeitungsvereinbarung (AVV)
- Anhang 3: Preisliste
```

**Problem:** 
- Aktuelle Anhänge: "1: Preisliste, 2: AVV, 3: Datenschutzvereinbarung"
- Sollte sein: "1: Leistungsbeschreibung, 2: AVV, 3: Preisliste"
- "Datenschutzvereinbarung" ist redundant (AVV deckt das ab)

---

### 13. MITTEL: Anhang 1 - Preisliste

**Aktuell:** Template mit Platzhaltern

**Problem:**
- Preisstruktur muss definiert werden
- "je aktivem Mitgliedszugang" - was bedeutet "aktiv"?
- Konsistenz mit tatsächlichem Geschäftsmodell prüfen

**Empfehlung:**
- Preise mit Auftragnehmer klären
- Definition "aktives Mitglied" präzisieren
- Optional: Staffelpreise für größere Vereine

---

## Zusammenfassung der erforderlichen Änderungen

### Priorität KRITISCH (vor Vertragsabschluss erforderlich)

1. **Vertragsparteien**: CMS → Auftragnehmer, Verein B → Auftraggeber (gesamtes Dokument)
2. **Produktname**: Elkato → ELKATO-Buchung
3. **§ 1 Abs. 2**: Leistungsumfang detailliert beschreiben, Verweis auf Leistungsbeschreibung
4. **§ 1 Abs. 3**: hostsharing eG als Subunternehmer erwähnen
5. **§ 3 Abs. 4**: Datennutzung für Produktverbesserung ergänzen
6. **§ 10 Abs. 2**: AVV als Anhang, nicht "gesondert"
7. **§ 12 Abs. 1**: Anhänge korrekt benennen (Leistungsbeschreibung, AVV, Preisliste)
8. **Anhang 1**: Preisliste definieren

### Priorität MITTEL (sollte angepasst werden)

9. **§ 2**: Einrichtung detaillierter beschreiben (1-3 Admin-Zugänge)
10. **§ 4**: GPL v2 Lizenz erwähnen
11. **§ 5**: Verfügbarkeit positiver formulieren
12. **§ 6**: Admin-Funktionen erwähnen

### Priorität NIEDRIG (optional)

13. **§ 11**: Data Act Regelungen mit Leistungsbeschreibung abstimmen
14. **Gesamtdokument**: Konsistente Terminologie (z.B. "Ressourcen" statt manchmal "Fahrzeuge und Ressourcen")

---

## Empfohlenes Vorgehen

### Schritt 1: Kritische Änderungen umsetzen
Alle Änderungen mit Priorität KRITISCH müssen vor Vertragsabschluss umgesetzt werden.

### Schritt 2: Anhänge erstellen/anpassen
- **Anhang 1**: Leistungsbeschreibung.md (bereits vorhanden, ggf. als PDF)
- **Anhang 2**: AVV.md (bereits vorhanden, ggf. als PDF)
- **Anhang 3**: Preisliste erstellen (neue Datei)

### Schritt 3: Konsistenzprüfung
Nach Änderungen erneute Konsistenzprüfung aller drei Dokumente:
- Vertragsvorlage
- Leistungsbeschreibung
- AVV

### Schritt 4: Rechtliche Prüfung
- Data Act Regelungen von Rechtsanwalt prüfen lassen
- Haftungsregelungen prüfen
- Kündigungsfristen prüfen

---

## Offene Fragen an Auftragnehmer

1. **Preisstruktur**: Welche Preise sollen gelten?
2. **Definition "aktives Mitglied"**: Wie wird das gemessen?
3. **Einrichtungsgebühr**: Einmalig oder gestaffelt?
4. **Data Act**: Sind die Regelungen so gewollt/rechtlich geprüft?
5. **Exportformate**: CSV und JSON ausreichend?
6. **Nicht exportierbare Daten**: Welche Kategorien genau?
7. **Gerichtsstand München**: Ist das korrekt für ELKATO-NG-Team?

---

## Nächste Schritte

1. ✅ Diese Analyse erstellen
2. [ ] Kritische Änderungen in Vertragsvorlage einarbeiten
3. [ ] Preisliste als Anhang 3 erstellen
4. [ ] Offene Fragen mit Auftragnehmer klären
5. [ ] Konsistenzprüfung aktualisieren
6. [ ] Rechtliche Prüfung durchführen lassen
7. [ ] Finale Version für Unterschrift vorbereiten

---

## Fazit

Die Vertragsvorlage ist **nicht verwendbar** in der aktuellen Form. Sie enthält zu viele Inkonsistenzen mit den anderen Vertragsdokumenten und verwendet falsche Vertragsparteien.

**Geschätzter Aufwand für Anpassung:** 
- Kritische Änderungen: 2-3 Stunden
- Mittlere Änderungen: 1 Stunde
- Preisliste erstellen: 1 Stunde
- Konsistenzprüfung: 1 Stunde
- **Gesamt: 5-6 Stunden**

Nach Umsetzung der kritischen Änderungen kann die Vertragsvorlage verwendet werden.
