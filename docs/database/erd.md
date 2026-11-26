# Entity relationship diagram

The diagram includes every entity and the standard sessions FK. See
[schema](schema.md) for columns, optionality, unique constraints, and composite keys.
Labels name the child foreign key. All entity IDs are BIGINT; authentication
infrastructure retains Laravel's normal key types.

```mermaid
erDiagram
    users {
        bigint id PK
    }
    roles {
        bigint id PK
    }
    permissions {
        bigint id PK
    }
    user_roles {
        bigint id PK
        bigint user_id FK
        bigint role_id FK
    }
    role_permissions {
        bigint id PK
        bigint role_id FK
        bigint permission_id FK
    }
    mountains {
        bigint id PK
    }
    basecamps {
        bigint id PK
        bigint mountain_id FK
    }
    basecamp_photos {
        bigint id PK
        bigint basecamp_id FK
        string path UK
        string caption
        smallint sort_order
        smallint width
        smallint height
    }
    user_basecamps {
        bigint id PK
        bigint user_id FK
        bigint basecamp_id FK
        bigint assigned_by FK
    }
    basecamp_settings {
        bigint id PK
        bigint basecamp_id FK
    }
    hiking_trails {
        bigint id PK
        bigint basecamp_id FK
    }
    trail_quotas {
        bigint id PK
        bigint hiking_trail_id FK
    }
    trail_closures {
        bigint id PK
        bigint hiking_trail_id FK
        bigint created_by FK
    }
    hikers {
        bigint id PK
        bigint user_id FK
    }
    hiker_emergency_contacts {
        bigint id PK
        bigint hiker_id FK
    }
    reservations {
        bigint id PK
        bigint basecamp_id FK
        bigint hiking_trail_id FK
        bigint booked_by FK
    }
    reservation_details {
        bigint id PK
        bigint reservation_id FK
        bigint hiker_id FK
        bigint checkout_verified_by FK
    }
    reservation_status_logs {
        bigint id PK
        bigint reservation_id FK
        bigint changed_by FK
    }
    hiker_check_logs {
        bigint id PK
        bigint reservation_detail_id FK
        bigint recorded_by FK
    }
    basecamp_regulations {
        bigint id PK
        bigint basecamp_id FK
    }
    regulation_acceptances {
        bigint id PK
        bigint basecamp_id FK
        bigint reservation_id FK
        bigint reservation_detail_id FK
        bigint basecamp_regulation_id FK
        bigint recorded_by FK
    }
    inspection_items {
        bigint id PK
        bigint basecamp_id FK
    }
    inspection_item_records {
        bigint id PK
        bigint basecamp_id FK
        bigint reservation_id FK
        bigint inspection_item_id FK
        bigint reservation_detail_id FK
    }
    waste_inspections {
        bigint id PK
        bigint reservation_id FK
        bigint reservation_detail_id FK
        bigint inspected_by FK
    }
    waste_inspection_details {
        bigint id PK
        bigint reservation_id FK
        bigint waste_inspection_id FK
        bigint inspection_item_record_id FK
    }
    inspection_evidences {
        bigint id PK
        bigint waste_inspection_id FK
        bigint waste_inspection_detail_id FK
        bigint uploaded_by FK
    }
    shared_item_assignments {
        bigint id PK
        bigint reservation_id FK
        bigint inspection_item_record_id FK
        bigint reservation_detail_id FK
        bigint assigned_by FK
        bigint resolved_by FK
    }
    shared_item_custody_logs {
        bigint id PK
        bigint reservation_id FK
        bigint shared_item_assignment_id FK
        bigint from_reservation_detail_id FK
        bigint to_reservation_detail_id FK
        bigint transferred_by FK
    }
    inspection_reconciliations {
        bigint id PK
        bigint waste_inspection_detail_id FK
        bigint reviewed_by FK
    }
    violation_types {
        bigint id PK
    }
    sanction_rules {
        bigint id PK
        bigint violation_type_id FK
    }
    hiker_violations {
        bigint id PK
        bigint reservation_id FK
        bigint reservation_detail_id FK
        bigint violation_type_id FK
        bigint waste_inspection_id FK
        bigint reported_by FK
        bigint verified_by FK
    }
    hiker_sanctions {
        bigint id PK
        bigint hiker_violation_id FK
        bigint reservation_detail_id FK
        bigint sanction_rule_id FK
        bigint issued_by FK
        bigint resolved_by FK
    }
    incident_reports {
        bigint id PK
        bigint reservation_id FK
        bigint reservation_detail_id FK
        bigint reported_by FK
        bigint resolved_by FK
    }
    audit_logs {
        bigint id PK
        bigint actor_id FK
        bigint basecamp_id FK
        bigint subject_id FK
    }
    users ||--o{ user_roles : "user_id"
    roles ||--o{ user_roles : "role_id"
    roles ||--o{ role_permissions : "role_id"
    permissions ||--o{ role_permissions : "permission_id"
    mountains ||--o{ basecamps : "mountain_id"
    users ||--o{ user_basecamps : "user_id"
    basecamps ||--o{ user_basecamps : "basecamp_id"
    users |o--o{ user_basecamps : "assigned_by"
    basecamps ||--o{ basecamp_settings : "basecamp_id"
    basecamps ||--o{ hiking_trails : "basecamp_id"
    basecamps ||--o{ basecamp_photos : "basecamp_id"
    hiking_trails ||--o{ trail_quotas : "hiking_trail_id"
    hiking_trails ||--o{ trail_closures : "hiking_trail_id"
    users |o--o{ trail_closures : "created_by"
    users |o--o{ hikers : "user_id"
    hikers ||--o{ hiker_emergency_contacts : "hiker_id"
    basecamps ||--o{ reservations : "basecamp_id"
    hiking_trails ||--o{ reservations : "hiking_trail_id"
    users |o--o{ reservations : "booked_by"
    reservations ||--o{ reservation_details : "reservation_id"
    hikers ||--o{ reservation_details : "hiker_id"
    users |o--o{ reservation_details : "checkout_verified_by"
    reservations ||--o{ reservation_status_logs : "reservation_id"
    users |o--o{ reservation_status_logs : "changed_by"
    reservation_details ||--o{ hiker_check_logs : "reservation_detail_id"
    users |o--o{ hiker_check_logs : "recorded_by"
    basecamps ||--o{ basecamp_regulations : "basecamp_id"
    basecamps ||--o{ regulation_acceptances : "basecamp_id"
    reservations ||--o{ regulation_acceptances : "reservation_id"
    reservation_details ||--o{ regulation_acceptances : "reservation_detail_id"
    basecamp_regulations ||--o{ regulation_acceptances : "basecamp_regulation_id"
    users |o--o{ regulation_acceptances : "recorded_by"
    basecamps ||--o{ inspection_items : "basecamp_id"
    basecamps ||--o{ inspection_item_records : "basecamp_id"
    reservations ||--o{ inspection_item_records : "reservation_id"
    inspection_items ||--o{ inspection_item_records : "inspection_item_id"
    reservation_details |o--o{ inspection_item_records : "reservation_detail_id"
    reservations ||--o{ waste_inspections : "reservation_id"
    reservation_details |o--o{ waste_inspections : "reservation_detail_id"
    users |o--o{ waste_inspections : "inspected_by"
    reservations ||--o{ waste_inspection_details : "reservation_id"
    waste_inspections ||--o{ waste_inspection_details : "waste_inspection_id"
    inspection_item_records ||--o{ waste_inspection_details : "inspection_item_record_id"
    waste_inspections ||--o{ inspection_evidences : "waste_inspection_id"
    waste_inspection_details |o--o{ inspection_evidences : "waste_inspection_detail_id"
    users |o--o{ inspection_evidences : "uploaded_by"
    reservations ||--o{ shared_item_assignments : "reservation_id"
    inspection_item_records ||--o{ shared_item_assignments : "inspection_item_record_id"
    reservation_details ||--o{ shared_item_assignments : "reservation_detail_id"
    users |o--o{ shared_item_assignments : "assigned_by"
    users |o--o{ shared_item_assignments : "resolved_by"
    reservations ||--o{ shared_item_custody_logs : "reservation_id"
    shared_item_assignments ||--o{ shared_item_custody_logs : "shared_item_assignment_id"
    reservation_details |o--o{ shared_item_custody_logs : "from_reservation_detail_id"
    reservation_details ||--o{ shared_item_custody_logs : "to_reservation_detail_id"
    users |o--o{ shared_item_custody_logs : "transferred_by"
    waste_inspection_details ||--o{ inspection_reconciliations : "waste_inspection_detail_id"
    users |o--o{ inspection_reconciliations : "reviewed_by"
    violation_types ||--o{ sanction_rules : "violation_type_id"
    reservations ||--o{ hiker_violations : "reservation_id"
    reservation_details ||--o{ hiker_violations : "reservation_detail_id"
    violation_types ||--o{ hiker_violations : "violation_type_id"
    waste_inspections |o--o{ hiker_violations : "waste_inspection_id"
    users |o--o{ hiker_violations : "reported_by"
    users |o--o{ hiker_violations : "verified_by"
    hiker_violations ||--o{ hiker_sanctions : "hiker_violation_id"
    reservation_details ||--o{ hiker_sanctions : "reservation_detail_id"
    sanction_rules ||--o{ hiker_sanctions : "sanction_rule_id"
    users ||--o{ hiker_sanctions : "issued_by"
    users |o--o{ hiker_sanctions : "resolved_by"
    reservations ||--o{ incident_reports : "reservation_id"
    reservation_details |o--o{ incident_reports : "reservation_detail_id"
    users |o--o{ incident_reports : "reported_by"
    users |o--o{ incident_reports : "resolved_by"
    users |o--o{ audit_logs : "actor_id"
    basecamps |o--o{ audit_logs : "basecamp_id"
    users |o--o{ sessions : user_id
    sessions {
        string id PK
        bigint user_id FK
    }
    password_reset_tokens {
        string email PK
        string token
    }
```

`Basecamp.settings`, `User.hiker`, item-record assignment, and detail reconciliation
are one-to-zero-or-one relationships, enforced by unique child keys. The diagram's
many-side notation keeps FK labels readable; the schema lists these uniqueness
constraints explicitly. Composite context columns have additional integrity foreign
keys beyond the single-ID associations drawn here.
