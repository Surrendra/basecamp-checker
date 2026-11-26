# Relationships

The database has one shared tenant space. Basecamp ownership is enforced both by
foreign keys and future authorization policies. `forBasecamp()` is an explicit
query scope on entities with `basecamp_id`; it is **not** an authorization boundary
or a global scope. Never use a client-supplied tenant ID without resolving access.
For indirectly scoped entities, query through a previously authorized parent.

Core paths:

- Mountain → basecamps → trails → dated quotas and closure windows.
- Basecamp → gallery photos (`Basecamp.photos(): HasMany`, ordered by
  `sort_order`, then ID); `BasecampPhoto.basecamp(): BelongsTo` via `basecamp_id`.
- User ↔ roles ↔ permissions; user ↔ assigned basecamps.
- User → optional hiker profile; hiker → participant records across reservations.
- Basecamp/trail → reservation → participants, attendance logs, and status history.
- Basecamp → versioned regulations → per-participant acceptances.
- Reservation → item records and inspection headers → observed quantity details.
- Shared item record → one current assignment → append-only custody history.
- Participant → violations → explicitly issued sanctions with historical rule snapshots.
- Reservation → incidents; administrative actor/basecamp → audit events.

`user_roles`, `role_permissions`, and `user_basecamps` have their own BIGINT IDs,
timestamps, unique pairs, and explicit models for direct inspection. The convenience
many-to-many relations include pivot IDs and timestamps. IDs are not client authority.

## Every model's typed relationship API

### `User`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `userRoles()` | `HasMany` | `UserRole` via `user_id` |
| `basecampAssignments()` | `HasMany` | `UserBasecamp` via `user_id` |
| `staffAssignmentsMade()` | `HasMany` | `UserBasecamp` via `assigned_by` |
| `trailClosuresCreated()` | `HasMany` | `TrailClosure` via `created_by` |
| `hikerProfiles()` | `HasMany` | `Hiker` via `user_id` |
| `reservationsBooked()` | `HasMany` | `Reservation` via `booked_by` |
| `checkoutsVerified()` | `HasMany` | `ReservationDetail` via `checkout_verified_by` |
| `reservationStatusChanges()` | `HasMany` | `ReservationStatusLog` via `changed_by` |
| `hikerChecksRecorded()` | `HasMany` | `HikerCheckLog` via `recorded_by` |
| `regulationAcceptancesRecorded()` | `HasMany` | `RegulationAcceptance` via `recorded_by` |
| `wasteInspectionsPerformed()` | `HasMany` | `WasteInspection` via `inspected_by` |
| `inspectionEvidencesUploaded()` | `HasMany` | `InspectionEvidence` via `uploaded_by` |
| `sharedItemsAssigned()` | `HasMany` | `SharedItemAssignment` via `assigned_by` |
| `sharedItemsResolved()` | `HasMany` | `SharedItemAssignment` via `resolved_by` |
| `custodyTransfersRecorded()` | `HasMany` | `SharedItemCustodyLog` via `transferred_by` |
| `inspectionReconciliationsReviewed()` | `HasMany` | `InspectionReconciliation` via `reviewed_by` |
| `violationsReported()` | `HasMany` | `HikerViolation` via `reported_by` |
| `violationsVerified()` | `HasMany` | `HikerViolation` via `verified_by` |
| `sanctionsIssued()` | `HasMany` | `HikerSanction` via `issued_by` |
| `sanctionsResolved()` | `HasMany` | `HikerSanction` via `resolved_by` |
| `incidentsReported()` | `HasMany` | `IncidentReport` via `reported_by` |
| `incidentsResolved()` | `HasMany` | `IncidentReport` via `resolved_by` |
| `auditLogs()` | `HasMany` | `AuditLog` via `actor_id` |
| `hiker()` | `HasOne` | `Hiker` via `user_id` |
| `roles()` | `BelongsToMany` | `Role` via `user_roles, user_id, role_id` |
| `basecamps()` | `BelongsToMany` | `Basecamp` via `user_basecamps, user_id, basecamp_id` |

### `Role`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `userRoles()` | `HasMany` | `UserRole` via `role_id` |
| `rolePermissions()` | `HasMany` | `RolePermission` via `role_id` |
| `users()` | `BelongsToMany` | `User` via `user_roles, role_id, user_id` |
| `permissions()` | `BelongsToMany` | `Permission` via `role_permissions, role_id, permission_id` |

### `Permission`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `rolePermissions()` | `HasMany` | `RolePermission` via `permission_id` |
| `roles()` | `BelongsToMany` | `Role` via `role_permissions, permission_id, role_id` |

### `UserRole`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `user()` | `BelongsTo` | `User` via `user_id` |
| `role()` | `BelongsTo` | `Role` via `role_id` |

### `RolePermission`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `role()` | `BelongsTo` | `Role` via `role_id` |
| `permission()` | `BelongsTo` | `Permission` via `permission_id` |

### `Mountain`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `basecamps()` | `HasMany` | `Basecamp` via `mountain_id` |

### `Basecamp`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `mountain()` | `BelongsTo` | `Mountain` via `mountain_id` |
| `staffAssignments()` | `HasMany` | `UserBasecamp` via `basecamp_id` |
| `settingsRecords()` | `HasMany` | `BasecampSetting` via `basecamp_id` |
| `hikingTrails()` | `HasMany` | `HikingTrail` via `basecamp_id` |
| `reservations()` | `HasMany` | `Reservation` via `basecamp_id` |
| `regulations()` | `HasMany` | `BasecampRegulation` via `basecamp_id` |
| `regulationAcceptances()` | `HasMany` | `RegulationAcceptance` via `basecamp_id` |
| `inspectionItems()` | `HasMany` | `InspectionItem` via `basecamp_id` |
| `inspectionItemRecords()` | `HasMany` | `InspectionItemRecord` via `basecamp_id` |
| `auditLogs()` | `HasMany` | `AuditLog` via `basecamp_id` |
| `settings()` | `HasOne` | `BasecampSetting` via `basecamp_id` |
| `users()` | `BelongsToMany` | `User` via `user_basecamps, basecamp_id, user_id` |

### `UserBasecamp`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `user()` | `BelongsTo` | `User` via `user_id` |
| `basecamp()` | `BelongsTo` | `Basecamp` via `basecamp_id` |
| `assignedBy()` | `BelongsTo` | `User` via `assigned_by` |

### `BasecampSetting`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `basecamp()` | `BelongsTo` | `Basecamp` via `basecamp_id` |

### `HikingTrail`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `basecamp()` | `BelongsTo` | `Basecamp` via `basecamp_id` |
| `quotas()` | `HasMany` | `TrailQuota` via `hiking_trail_id` |
| `closures()` | `HasMany` | `TrailClosure` via `hiking_trail_id` |
| `reservations()` | `HasMany` | `Reservation` via `hiking_trail_id` |

### `TrailQuota`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `hikingTrail()` | `BelongsTo` | `HikingTrail` via `hiking_trail_id` |

### `TrailClosure`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `hikingTrail()` | `BelongsTo` | `HikingTrail` via `hiking_trail_id` |
| `createdBy()` | `BelongsTo` | `User` via `created_by` |

### `Hiker`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `user()` | `BelongsTo` | `User` via `user_id` |
| `emergencyContacts()` | `HasMany` | `HikerEmergencyContact` via `hiker_id` |
| `reservationDetails()` | `HasMany` | `ReservationDetail` via `hiker_id` |

### `HikerEmergencyContact`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `hiker()` | `BelongsTo` | `Hiker` via `hiker_id` |

### `Reservation`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `basecamp()` | `BelongsTo` | `Basecamp` via `basecamp_id` |
| `hikingTrail()` | `BelongsTo` | `HikingTrail` via `hiking_trail_id` |
| `bookedBy()` | `BelongsTo` | `User` via `booked_by` |
| `participants()` | `HasMany` | `ReservationDetail` via `reservation_id` |
| `statusLogs()` | `HasMany` | `ReservationStatusLog` via `reservation_id` |
| `regulationAcceptances()` | `HasMany` | `RegulationAcceptance` via `reservation_id` |
| `inspectionItemRecords()` | `HasMany` | `InspectionItemRecord` via `reservation_id` |
| `wasteInspections()` | `HasMany` | `WasteInspection` via `reservation_id` |
| `wasteInspectionDetails()` | `HasMany` | `WasteInspectionDetail` via `reservation_id` |
| `sharedItemAssignments()` | `HasMany` | `SharedItemAssignment` via `reservation_id` |
| `custodyLogs()` | `HasMany` | `SharedItemCustodyLog` via `reservation_id` |
| `violations()` | `HasMany` | `HikerViolation` via `reservation_id` |
| `incidentReports()` | `HasMany` | `IncidentReport` via `reservation_id` |

### `ReservationDetail`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `reservation()` | `BelongsTo` | `Reservation` via `reservation_id` |
| `hiker()` | `BelongsTo` | `Hiker` via `hiker_id` |
| `checkoutVerifiedBy()` | `BelongsTo` | `User` via `checkout_verified_by` |
| `checkLogs()` | `HasMany` | `HikerCheckLog` via `reservation_detail_id` |
| `regulationAcceptances()` | `HasMany` | `RegulationAcceptance` via `reservation_detail_id` |
| `personalItemRecords()` | `HasMany` | `InspectionItemRecord` via `reservation_detail_id` |
| `wasteInspections()` | `HasMany` | `WasteInspection` via `reservation_detail_id` |
| `sharedItemAssignments()` | `HasMany` | `SharedItemAssignment` via `reservation_detail_id` |
| `custodyTransfersOut()` | `HasMany` | `SharedItemCustodyLog` via `from_reservation_detail_id` |
| `custodyTransfersIn()` | `HasMany` | `SharedItemCustodyLog` via `to_reservation_detail_id` |
| `violations()` | `HasMany` | `HikerViolation` via `reservation_detail_id` |
| `sanctions()` | `HasMany` | `HikerSanction` via `reservation_detail_id` |
| `incidentReports()` | `HasMany` | `IncidentReport` via `reservation_detail_id` |

### `ReservationStatusLog`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `reservation()` | `BelongsTo` | `Reservation` via `reservation_id` |
| `changedBy()` | `BelongsTo` | `User` via `changed_by` |

### `HikerCheckLog`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `reservationDetail()` | `BelongsTo` | `ReservationDetail` via `reservation_detail_id` |
| `recordedBy()` | `BelongsTo` | `User` via `recorded_by` |

### `BasecampRegulation`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `basecamp()` | `BelongsTo` | `Basecamp` via `basecamp_id` |
| `acceptances()` | `HasMany` | `RegulationAcceptance` via `basecamp_regulation_id` |

### `RegulationAcceptance`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `basecamp()` | `BelongsTo` | `Basecamp` via `basecamp_id` |
| `reservation()` | `BelongsTo` | `Reservation` via `reservation_id` |
| `reservationDetail()` | `BelongsTo` | `ReservationDetail` via `reservation_detail_id` |
| `basecampRegulation()` | `BelongsTo` | `BasecampRegulation` via `basecamp_regulation_id` |
| `recordedBy()` | `BelongsTo` | `User` via `recorded_by` |

### `InspectionItem`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `basecamp()` | `BelongsTo` | `Basecamp` via `basecamp_id` |
| `records()` | `HasMany` | `InspectionItemRecord` via `inspection_item_id` |

### `InspectionItemRecord`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `basecamp()` | `BelongsTo` | `Basecamp` via `basecamp_id` |
| `reservation()` | `BelongsTo` | `Reservation` via `reservation_id` |
| `inspectionItem()` | `BelongsTo` | `InspectionItem` via `inspection_item_id` |
| `reservationDetail()` | `BelongsTo` | `ReservationDetail` via `reservation_detail_id` |
| `inspectionDetails()` | `HasMany` | `WasteInspectionDetail` via `inspection_item_record_id` |
| `assignments()` | `HasMany` | `SharedItemAssignment` via `inspection_item_record_id` |
| `sharedAssignment()` | `HasOne` | `SharedItemAssignment` via `inspection_item_record_id` |

### `WasteInspection`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `reservation()` | `BelongsTo` | `Reservation` via `reservation_id` |
| `reservationDetail()` | `BelongsTo` | `ReservationDetail` via `reservation_detail_id` |
| `inspectedBy()` | `BelongsTo` | `User` via `inspected_by` |
| `details()` | `HasMany` | `WasteInspectionDetail` via `waste_inspection_id` |
| `evidences()` | `HasMany` | `InspectionEvidence` via `waste_inspection_id` |
| `violations()` | `HasMany` | `HikerViolation` via `waste_inspection_id` |

### `WasteInspectionDetail`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `reservation()` | `BelongsTo` | `Reservation` via `reservation_id` |
| `wasteInspection()` | `BelongsTo` | `WasteInspection` via `waste_inspection_id` |
| `inspectionItemRecord()` | `BelongsTo` | `InspectionItemRecord` via `inspection_item_record_id` |
| `evidences()` | `HasMany` | `InspectionEvidence` via `waste_inspection_detail_id` |
| `reconciliations()` | `HasMany` | `InspectionReconciliation` via `waste_inspection_detail_id` |
| `reconciliation()` | `HasOne` | `InspectionReconciliation` via `waste_inspection_detail_id` |

### `InspectionEvidence`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `wasteInspection()` | `BelongsTo` | `WasteInspection` via `waste_inspection_id` |
| `wasteInspectionDetail()` | `BelongsTo` | `WasteInspectionDetail` via `waste_inspection_detail_id` |
| `uploadedBy()` | `BelongsTo` | `User` via `uploaded_by` |

### `SharedItemAssignment`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `reservation()` | `BelongsTo` | `Reservation` via `reservation_id` |
| `inspectionItemRecord()` | `BelongsTo` | `InspectionItemRecord` via `inspection_item_record_id` |
| `reservationDetail()` | `BelongsTo` | `ReservationDetail` via `reservation_detail_id` |
| `assignedBy()` | `BelongsTo` | `User` via `assigned_by` |
| `resolvedBy()` | `BelongsTo` | `User` via `resolved_by` |
| `custodyLogs()` | `HasMany` | `SharedItemCustodyLog` via `shared_item_assignment_id` |

### `SharedItemCustodyLog`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `reservation()` | `BelongsTo` | `Reservation` via `reservation_id` |
| `sharedItemAssignment()` | `BelongsTo` | `SharedItemAssignment` via `shared_item_assignment_id` |
| `fromParticipant()` | `BelongsTo` | `ReservationDetail` via `from_reservation_detail_id` |
| `toParticipant()` | `BelongsTo` | `ReservationDetail` via `to_reservation_detail_id` |
| `transferredBy()` | `BelongsTo` | `User` via `transferred_by` |

### `InspectionReconciliation`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `wasteInspectionDetail()` | `BelongsTo` | `WasteInspectionDetail` via `waste_inspection_detail_id` |
| `reviewedBy()` | `BelongsTo` | `User` via `reviewed_by` |

### `ViolationType`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `sanctionRules()` | `HasMany` | `SanctionRule` via `violation_type_id` |
| `hikerViolations()` | `HasMany` | `HikerViolation` via `violation_type_id` |

### `SanctionRule`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `violationType()` | `BelongsTo` | `ViolationType` via `violation_type_id` |
| `hikerSanctions()` | `HasMany` | `HikerSanction` via `sanction_rule_id` |

### `HikerViolation`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `reservation()` | `BelongsTo` | `Reservation` via `reservation_id` |
| `reservationDetail()` | `BelongsTo` | `ReservationDetail` via `reservation_detail_id` |
| `violationType()` | `BelongsTo` | `ViolationType` via `violation_type_id` |
| `wasteInspection()` | `BelongsTo` | `WasteInspection` via `waste_inspection_id` |
| `reportedBy()` | `BelongsTo` | `User` via `reported_by` |
| `verifiedBy()` | `BelongsTo` | `User` via `verified_by` |
| `sanctions()` | `HasMany` | `HikerSanction` via `hiker_violation_id` |

### `HikerSanction`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `hikerViolation()` | `BelongsTo` | `HikerViolation` via `hiker_violation_id` |
| `reservationDetail()` | `BelongsTo` | `ReservationDetail` via `reservation_detail_id` |
| `sanctionRule()` | `BelongsTo` | `SanctionRule` via `sanction_rule_id` |
| `issuedBy()` | `BelongsTo` | `User` via `issued_by` |
| `resolvedBy()` | `BelongsTo` | `User` via `resolved_by` |

### `IncidentReport`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `reservation()` | `BelongsTo` | `Reservation` via `reservation_id` |
| `reservationDetail()` | `BelongsTo` | `ReservationDetail` via `reservation_detail_id` |
| `reportedBy()` | `BelongsTo` | `User` via `reported_by` |
| `resolvedBy()` | `BelongsTo` | `User` via `resolved_by` |

### `AuditLog`

| Method | Relation | Related model / foreign key |
| --- | --- | --- |
| `actor()` | `BelongsTo` | `User` via `actor_id` |
| `basecamp()` | `BelongsTo` | `Basecamp` via `basecamp_id` |

## Integrity and deletion

Composite keys prevent a reservation using a trail in another basecamp; personal
owners, inspection observations, custody participants, acceptances, violations,
and incidents must share their parent reservation. Acceptances additionally bind
the regulation's basecamp. Evidence details must belong to the selected inspection.
Sanctions bind their explicit participant to their violation's participant.

The unique parent pairs `(id, basecamp_id)` and `(id, reservation_id)` exist to
support these foreign keys. The authoritative parent is still the BIGINT primary key.
Optional composite references use MariaDB's NULL semantics: the optional ID may be
NULL, while a non-null ID must match the required context. Required other references
ensure that a context cannot refer to a nonexistent reservation.

All entity relationships are restrictive on deletion. Status transitions and
append-only history replace routine deletion. Never disable foreign key checks to
remove referenced operational records. Audit subject_table/subject_id deliberately
have no polymorphic Eloquent relationship or FK: audits may describe deleted objects
and multiple entity kinds, while ownership uses explicit foreign keys everywhere.
