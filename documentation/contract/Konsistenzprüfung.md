# Konsistenzprüfung der Vertragsdokumente

## Geprüfte Dokumente
1. **Leistungsbeschreibung.md** - Beschreibung der SaaS-Leistung
2. **AVV.md** - Auftragsverarbeitungsvereinbarung nach Art. 28 DSGVO
3. **ELKATO-Vertraulichkeitserklärung.odt** - Vertraulichkeitserklärung (nicht lesbar, ODT-Format)

Stand: 25.12.2026

---

## Zusammenfassung

Die Dokumente **Leistungsbeschreibung.md** und **AVV.md** sind **weitgehend konsistent** und aufeinander abgestimmt. Es gibt einige kleinere Abweichungen und Ergänzungen, die nachfolgend dokumentiert sind.

---

## Übereinstimmungen

### ✅ Vertragsparteien
- **Auftragnehmer**: ELKATO Betriebs- und Entwicklungsteam (ELKATO-NG-Team)
- **Auftraggeber**: Verein, der ELKATO nutzt
- Beide Dokumente verwenden konsistent diese Begriffe

### ✅ Personenbezogene Daten
Beide Dokumente nennen übereinstimmend:
- **Mitgliederdaten**: E-Mail-Adresse, Name, Mitgliedsnummer, ELKATO-ID
- **Buchungsdaten**: Zeitpunkt der Buchung, Zeitraum, ELKATO-ID des Buchenden/Nutzenden, Änderungs- und Stornierungszeitpunkte

### ✅ Leistungsumfang
- Mandantenverwaltung mit 1-3 Administrator-Zugängen
- Stammdatenverwaltung (Mitglieder, Ressourcen, Bereiche)
- Buchungsfunktionen für Mitglieder
- CSV-Export für Abrechnung
- Vollständige Protokollierung aller Aktionen

### ✅ Technische Bereitstellung
- Webbasierter Zugriff
- SaaS-Modell
- Datenspeicherung auf Servern des Auftragnehmers
- DSGVO-Konformität

### ✅ Lizenzmodell
- GNU General Public License Version 2 (GPL v2)
- Nicht-exklusives Nutzungsrecht

---

## Abweichungen und Ergänzungen

### 🔸 Namensschreibweise
- **Leistungsbeschreibung**: "ELKATO-Buchung" (durchgehend Großschreibung)
- **AVV**: "ELKATO" (ohne "-Buchung" Suffix in den meisten Fällen)
- **Bewertung**: Unkritisch, beide Schreibweisen beziehen sich auf dasselbe System

### 🔸 Zusätzliche Datenfelder (AVV)
**AVV Abschnitt 3.1** erwähnt:
> "Ergänzungen durch den Auftraggeber pro Mitglied"

**Leistungsbeschreibung**: Erwähnt keine individuellen Ergänzungsfelder
- **Bewertung**: AVV ist hier präziser und berücksichtigt, dass Auftraggeber eigene Felder hinzufügen können
- **Empfehlung**: In Leistungsbeschreibung ergänzen oder als optionale Funktion kennzeichnen

### 🔸 Zielgruppe
**Leistungsbeschreibung Abschnitt 1**:
> "für kleine, stationsbasierte Carsharing-Organisationen"

**AVV**: Keine Einschränkung auf "kleine" Organisationen
- **Bewertung**: Unkritisch, beschreibt nur die typische Zielgruppe
- **Empfehlung**: Keine Änderung erforderlich

### 🔸 Datennutzung für Produktverbesserung (nur in AVV)
**AVV Abschnitt 12.6**:
> "Der Auftraggeber erlaubt dem Auftragnehmer, personenbezogene Daten, die im Auftrag verarbeitet wurden, zu anonymisieren und die anonymisierten Daten anschließend zum Zweck der Produktverbesserung zu verwenden."

**Leistungsbeschreibung**: Keine Erwähnung dieser Datennutzung
- **Bewertung**: Wichtige Ergänzung in AVV, die in der Leistungsbeschreibung fehlt
- **Empfehlung**: In Leistungsbeschreibung unter Abschnitt 5 (Datenschutz) ergänzen

### 🔸 Subunternehmer/weitere Auftragsverarbeiter
**AVV Abschnitt 10**: Detaillierte Regelungen zu Subunternehmern
- Allgemeine Genehmigung für weitere Auftragsverarbeiter
- Aktuell keine Subunternehmer im Einsatz
- Informationspflicht bei Änderungen

**Leistungsbeschreibung**: Keine Erwähnung von Subunternehmern
- **Bewertung**: AVV ist hier spezifischer (rechtlich erforderlich)
- **Empfehlung**: Optional in Leistungsbeschreibung unter Abschnitt 3.2 erwähnen

### 🔸 Kostenpflichtige Zusatzleistungen (nur in AVV)
**AVV** nennt mehrfach kostenpflichtige Zusatzleistungen:
- Unterstützung bei Betroffenenrechten (5.2)
- Unterstützung bei DSGVO-Pflichten Art. 32-36 (5.3)
- Datenrückgabe (5.7)
- Schadensersatzabwehr (5.8)
- Informationen und Überprüfungen (9.2)

**Leistungsbeschreibung**: Keine Erwähnung kostenpflichtiger Zusatzleistungen
- **Bewertung**: AVV regelt rechtliche Sonderfälle, die über Standardleistung hinausgehen
- **Empfehlung**: Optional in Leistungsbeschreibung Abschnitt 6 (Nicht im Leistungsumfang) ergänzen

### 🔸 Datenlöschung nach Vertragsende
**AVV Abschnitt 5.7**: Wahlrecht des Auftraggebers zwischen Löschung und Rückgabe
**Leistungsbeschreibung**: Keine explizite Regelung
- **Bewertung**: AVV ist hier präziser (rechtlich erforderlich)
- **Empfehlung**: In Leistungsbeschreibung unter Abschnitt 5 ergänzen

---

## Fehlende Informationen

### ❓ Vertraulichkeitserklärung (ODT)
Die Datei **ELKATO-Vertraulichkeitserklärung.odt** konnte nicht gelesen werden (binäres Format).
- **Empfehlung**: Dokument in Markdown-Format konvertieren für bessere Versionskontrolle und Lesbarkeit
- **Prüfung erforderlich**: Konsistenz mit den anderen beiden Dokumenten manuell prüfen

---

## Empfehlungen zur Verbesserung der Konsistenz

### Priorität HOCH
1. **Datennutzung für Produktverbesserung** in Leistungsbeschreibung ergänzen (AVV 12.6)
2. **Datenlöschung/Rückgabe** nach Vertragsende in Leistungsbeschreibung präzisieren

### Priorität MITTEL
3. **Ergänzungsfelder** für Mitgliederdaten in Leistungsbeschreibung erwähnen
4. **Kostenpflichtige Zusatzleistungen** in Leistungsbeschreibung Abschnitt 6 aufnehmen
5. **Vertraulichkeitserklärung** in Markdown konvertieren und auf Konsistenz prüfen

### Priorität NIEDRIG
6. Namensschreibweise vereinheitlichen (optional)
7. Subunternehmer-Thematik in Leistungsbeschreibung erwähnen (optional)

---

## Fazit

Die Dokumente **Leistungsbeschreibung.md** und **AVV.md** sind **grundsätzlich konsistent** und bilden eine solide vertragliche Grundlage. Die AVV enthält erwartungsgemäß detailliertere rechtliche Regelungen gemäß DSGVO Art. 28, die über die allgemeine Leistungsbeschreibung hinausgehen.

Die identifizierten Abweichungen sind größtenteils **unkritisch** und ergeben sich aus den unterschiedlichen Zwecken der Dokumente:
- **Leistungsbeschreibung**: Beschreibt die funktionalen Leistungen
- **AVV**: Regelt die rechtlichen Aspekte der Datenverarbeitung

**Handlungsbedarf**: Mittel - Die Dokumente können so verwendet werden, sollten aber um die unter "Priorität HOCH" genannten Punkte ergänzt werden, um vollständige Transparenz zu gewährleisten.
