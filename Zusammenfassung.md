# Zusammenfassung des Dolibarr Moduls: poreturn

**Autor:** Kim Wittkowski (2025)

## Zweck
Das Modul **POReturn** erweitert Dolibarr um die Verwaltung von Retouren zu Einkaufsbestellungen (Purchase Orders). Es ermöglicht die Erfassung, Bearbeitung und Nachverfolgung von Rücksendungen an Lieferanten inklusive Rücksendegründen, Typen und Status.

## Hauptfunktionen
- **Retourenverwaltung für Bestellungen:** Erstellen, Anzeigen, Bearbeiten und Löschen von Retouren zu Einkaufsbestellungen.
- **Verknüpfung mit Lieferanten und Bestellungen:** Jede Retoure ist einer Bestellung und einem Lieferanten zugeordnet.
- **Detailpositionen:** Verwaltung von einzelnen zurückgesendeten Produkten und deren Mengen.
- **Status und Typen:** Verwaltung von Status (Entwurf, Validiert, In Bearbeitung, Erledigt) und Rücksendetypen (Reparatur, Gutschrift, Ersatz).
- **Notizen und Tracking:** Erfassung von Notizen, Trackingnummern und Versandinformationen.
- **Dokumentenmanagement:** Verwaltung von Dokumenten zu Retouren.
- **Events/Agenda:** Integration in die Dolibarr-Agenda zur Nachverfolgung von Rücksendevorgängen.
- **Hooks:** Erweiterbarkeit durch Dolibarr-Hooks und Integration in Bestellkarten.
- **Mehrsprachigkeit:** Deutsch und Englisch unterstützt.

## Datenbankstruktur
- **llx_poreturn:** Haupttabelle für Retouren mit Feldern wie Referenz, Bestellung, Lieferant, Typ, Status, Tracking, Notizen, Beträge, Erstellungs-/Änderungsdatum.
- **llx_po_return:** Alternative/ältere Tabelle mit ähnlicher Struktur.
- **llx_poreturn_extrafields:** Zusatztabelle für Extrafelder.
- **llx_po_return_det:** Detailtabelle für zurückgesendete Produkte.

## Technische Details
- **Kernklasse:** `POReturn` (CRUD-Objekt für Einkaufs-Retouren)
- **Hooks:** `ActionsPoreturn` für die Integration in Dolibarr-Events und Bestellkarten
- **Adminbereich:** Setup und About-Seiten zur Modulkonfiguration
- **Sprachen:** Übersetzungen im Unterordner `langs`
- **Templates:** Anzeige und Eingabe über eigene TPL-Dateien
- **Nummerierung:** Automatische Referenzvergabe im Format POR2508-0001

## Lizenz
GNU General Public License v3 oder neuer

---
*Diese Zusammenfassung wurde automatisch aus den wichtigsten Dateien und der Datenbankstruktur des Moduls erstellt.*
