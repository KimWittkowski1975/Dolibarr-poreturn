# POReturn Module - Notes und Events Integration

## Neue Features hinzugefügt:

### 📝 **Notes Integration**
- **Public Notes**: Für alle Benutzer sichtbare Notizen
- **Private Notes**: Nur für interne Benutzer sichtbare Notizen  
- **Separate Notes Tab**: Eigene Registerkarte für einfache Verwaltung
- **WYSIWYG Editor**: Rich-Text Editor für formatierte Notizen

### 📅 **Events/Agenda Integration**
- **Events Tab**: Vollständige Ereignisverfolgung
- **Action Logging**: Automatische Protokollierung aller Aktionen
- **Calendar Integration**: Verknüpfung mit Dolibarr Kalender
- **History Tracking**: Komplette Audit-Trail

### 🗃️ **Datenbankänderungen**
- Zwei neue Felder in `llx_poreturn`:
  - `note_private` (text): Private Notizen
  - `note_public` (text): Öffentliche Notizen

### 🌐 **Navigation**
Neue Tabs im POReturn-Modul:
1. **Card** - Hauptansicht
2. **Notes** - Notizen-Verwaltung (NEU)
3. **Documents** - Dateien
4. **Events** - Ereignisse (bereits vorhanden, jetzt vollständig integriert)

### 🔧 **Installation**
- Bestehende Installationen: SQL-Update wird automatisch bei der nächsten Modulaktualisierung ausgeführt
- Neue Installationen: Alle Felder werden automatisch angelegt

### 💡 **Verwendung**
1. POReturn öffnen → **Notes** Tab
2. Public/Private Notes bearbeiten
3. Rich-Text Formatting verwenden
4. **Events** Tab für Aktivitätenhistorie

---
*Erstellt: ${new Date().toLocaleDateString('de-DE')}*
*Version: POReturn Module v1.2*
