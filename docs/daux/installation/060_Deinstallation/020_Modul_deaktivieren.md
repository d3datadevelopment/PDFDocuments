---
title: Modul deaktivieren
---

### Im Adminbereich

Wählen Sie unter **Erweiterungen → Module** das Modul **{$menutitle}** aus und klicken Sie auf **Deaktivieren**.

### Auf der Kommandozeile

Alternativ führen Sie im Hauptverzeichnis Ihres Shops den folgenden Befehl aus.

```bash
./vendor/bin/oe-console oe:module:deactivate {$metadataident}
```

> [i] **Enterprise Edition** – Deaktivieren Sie das Modul in allen Shops, in denen es aktiv ist. Mit `--shop-id` wählen Sie den jeweiligen Mandanten aus.

