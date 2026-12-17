---
title: Modulinformationen aktualisieren
---

### Im Adminbereich

Wählen Sie unter **Erweiterungen → Module** das Modul **{$menutitle}** aus und klicken Sie auf **Aktivieren**.

### Auf der Kommandozeile

Alternativ führen Sie im Hauptverzeichnis Ihres Shops den folgenden Befehl aus.

```bash
./vendor/bin/oe-console oe:module:activate {$metadataident}
```

> [i] **Enterprise Edition** – Aktivieren Sie das Modul in jedem Shop, in dem Sie es verwenden möchten. Mit `--shop-id` wählen Sie den jeweiligen Mandanten aus.
