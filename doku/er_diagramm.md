# Entity-Relationship-Modell (ERM)

## Beziehungen (Kardinalitäten)
- **gruppen (1) ——— (n) geraete**: Eine Gruppe umfasst 0 bis n Geräte; jedes Gerät gehört zu genau einer Gruppe (`ON DELETE RESTRICT`).
- **standorte (1) ——— (n) geraete**: Ein Standort beherbergt 0 bis n Geräte; jedes Gerät befindet sich an genau einem Standort (`ON DELETE RESTRICT`).

## Mermaid-Diagramm
```mermaid
erDiagram
    GRUPPEN ||--o{ GERAETE : "umfasst (1:n)"
    STANDORTE ||--o{ GERAETE : "beherbergt (1:n)"

    GRUPPEN {
        INTEGER gruppe_id PK
        TEXT name UK "NOT NULL"
    }

    STANDORTE {
        INTEGER standort_id PK
        TEXT bezeichnung UK "NOT NULL"
    }

    GERAETE {
        INTEGER geraet_id PK
        INTEGER gruppe_id FK "NOT NULL"
        INTEGER standort_id FK "NOT NULL"
        TEXT bezeichnung "NOT NULL"
        INTEGER bestand "NOT NULL, CHECK >= 0"
    }
```
