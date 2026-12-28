# Plan: Einbau des Hosters als Subunternehmer

## Ausgangssituation

**Hoster**: hostsharing.net
**Hosting-Art**: Shared Hosting
**Standort**: Deutschland (anzunehmen, da .net Domain und deutscher Anbieter)
**Zugriff**: Technischer Zugriff auf Datenbank möglich
**AVV**: Vorhanden zwischen Auftragnehmer und Hoster
**Backups**: Verschlüsselt auf Systemen des Auftragnehmers (nicht beim Hoster)

## Rechtliche Einordnung

✅ **Ja, der Hoster muss als Subunternehmer (weiterer Auftragsverarbeiter) genannt werden**, weil:

1. **Technischer Zugriff auf personenbezogene Daten**: Der Hoster hat technischen Zugriff auf die Datenbank
2. **Shared Hosting**: Potentieller Zugriff auf Daten durch Hosting-Infrastruktur
3. **DSGVO Art. 28 Abs. 2**: Auftragsverarbeiter darf ohne vorherige Genehmigung keinen weiteren Auftragsverarbeiter beauftragen
4. **DSGVO Art. 28 Abs. 4**: Auftragsverarbeiter muss sicherstellen, dass Subunternehmer dieselben Datenschutzpflichten erfüllen

## Positive Aspekte

✅ AVV mit Hoster bereits vorhanden (erfüllt DSGVO Art. 28 Abs. 4)
✅ Deutscher Anbieter (EU-Datenverarbeitung, kein Drittlandtransfer)
✅ Backups verschlüsselt beim Auftragnehmer (minimiert Risiko beim Hoster)

## Anpassungen in den Dokumenten

### 1. AVV.md - Abschnitt 10.2 aktualisieren

**Aktuell**:
> "Der Auftragnehmer setzt zum Zeitpunkt der Unterzeichnung keine weiteren Auftragsverarbeiter ein."

**Neu**:
> "Der Auftragnehmer setzt zum Zeitpunkt der Unterzeichnung folgende weitere Auftragsverarbeiter ein:
> 
> | Subunternehmer | Leistung | Standort | AVV vorhanden |
> |----------------|----------|----------|---------------|
> | hostsharing eG | Hosting (Webserver, Datenbank) | Deutschland | Ja |
> 
> Der Subunternehmer hat technischen Zugriff auf die Infrastruktur, auf der personenbezogene Daten verarbeitet werden. Backups werden verschlüsselt auf Systemen des Auftragnehmers gespeichert."

### 2. Leistungsbeschreibung.md - Abschnitt 3.2 präzisieren

**Aktuell**:
> "- Bereitstellung der Software auf Webservern des Auftragnehmers
> - Wartung und Updates durch den Auftragnehmer
> - Datensicherung durch den Auftragnehmer
> - Optionaler Einsatz von Subunternehmern durch den Auftragnehmer"

**Neu**:
> "- Bereitstellung der Software auf gehosteter Infrastruktur (hostsharing eG, Deutschland)
> - Wartung und Updates durch den Auftragnehmer
> - Datensicherung durch den Auftragnehmer (verschlüsselt auf eigenen Systemen)
> - Einsatz von Subunternehmern gemäß AVV (siehe dort für Details)"

### 3. Leistungsbeschreibung.md - Neuer Abschnitt 3.4 einfügen

**Neu einfügen nach 3.3**:

> "### 3.4 Subunternehmer (weitere Auftragsverarbeiter)
> 
> Der Auftragnehmer setzt für die technische Bereitstellung der Software folgenden Subunternehmer ein:
> 
> - **hostsharing eG** (Deutschland) für Hosting-Dienste (Webserver, Datenbank)
> 
> Mit dem Subunternehmer besteht eine Auftragsverarbeitungsvereinbarung gemäß Art. 28 DSGVO. Die Datenverarbeitung erfolgt ausschließlich in Deutschland (EU). Detaillierte Regelungen zu Subunternehmern finden sich in der Auftragsverarbeitungsvereinbarung (AVV)."

### 4. Konsistenzprüfung.md aktualisieren

Im Abschnitt "Übereinstimmungen" unter "Subunternehmer" ergänzen:

> "**Status**: Aktuell wird hostsharing eG (Deutschland) als Subunternehmer für Hosting-Dienste eingesetzt. AVV mit Subunternehmer vorhanden."

## Zusätzliche Empfehlungen

### Dokumentation der Hoster-AVV
- Kopie der AVV mit hostsharing.net im Vertragsordner ablegen
- Referenz in AVV.md auf diese Dokumentation

### Informationspflicht bei Änderungen
Wenn der Hoster gewechselt wird:
1. Auftraggeber 14 Tage vorher informieren (gemäß AVV 10.3)
2. Auftraggeber kann Einspruch erheben
3. Neue AVV mit neuem Hoster abschließen
4. Dokumente aktualisieren

### Technische Maßnahmen dokumentieren
Optional in AVV oder separatem Dokument:
- Verschlüsselung der Backups (Algorithmus, Schlüsselverwaltung)
- Zugriffsbeschränkungen auf Datenbankebene
- Monitoring und Logging von Zugriffen

## Umsetzungsreihenfolge

1. ✅ AVV.md Abschnitt 10.2 aktualisieren
2. ✅ Leistungsbeschreibung.md Abschnitt 3.2 präzisieren
3. ✅ Leistungsbeschreibung.md Abschnitt 3.4 neu einfügen
4. ✅ Konsistenzprüfung.md aktualisieren
5. Optional: Kopie der Hoster-AVV im Vertragsordner ablegen

## Rechtliche Absicherung

Mit diesen Anpassungen ist die Einbindung des Hosters DSGVO-konform dokumentiert:

✅ Transparenz gegenüber Auftraggeber (Art. 28 Abs. 3 DSGVO)
✅ Allgemeine Genehmigung für Subunternehmer (AVV 10.1)
✅ Informationspflicht bei Änderungen (AVV 10.3)
✅ AVV mit Subunternehmer vorhanden (Art. 28 Abs. 4 DSGVO)
✅ Datenverarbeitung in EU (kein Drittlandtransfer)
