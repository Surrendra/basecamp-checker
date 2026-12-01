# Database schema — Phase 2

Later addition (26 November 2026): migration `2026_11_26_000011` adds
`basecamp_photos` / `BasecampPhoto` for the public gallery. It has BIGINT `id`,
required `basecamp_id` with RESTRICT foreign key, unique VARCHAR(255) private
`path`, nullable VARCHAR(255) `caption`, unsigned SMALLINT `sort_order` (default
0), `width` and `height`, plus timestamps. The listing index is
`(basecamp_id, sort_order, id)`. Paths are hidden from serialization; the API
selects only ID, caption and dimensions. There is no original-filename or EXIF
column. See [gallery report](../basecamp-gallery-report.md) for lifecycle rules.

Later addition (1 December 2026): migration `2026_12_01_000012` adds
`basecamp_carousel_images` / `BasecampCarouselImage`, independently from gallery
photos. Columns: BIGINT `id`, required `basecamp_id` (RESTRICT foreign key),
unique VARCHAR(255) private `path`, nullable VARCHAR(255) `caption`, BOOLEAN
`is_active` (default true), unsigned SMALLINT `sort_order` (default 0), `width`,
`height`, and timestamps. Index: `(basecamp_id, sort_order, id)`. Public profiles
expose only active slides ordered by sort order and ID, limited to 20. Inactive
images cannot be fetched through the public image endpoint.

## Conventions and migration safety

MariaDB is the only database target. The developer's existing DBngin connection
is authoritative; `.env`, credentials, and the database server are not changed.
Phase 1 Docker configuration is retained as historical infrastructure, not used
as a substitute for DBngin. No migration has been executed during Phase 2 because
the configured hostname does not resolve. See [verification](verification.md).

Eight ordered migrations create 34 entity tables plus Laravel's standard
`password_reset_tokens` and `sessions`. Every entity has an unsigned BIGINT `id`
and `created_at` / `updated_at`. Authentication infrastructure retains Laravel's
string primary keys as an intentional compatibility exception. User name/email,
email verification, password, and remember token retain their standard shape.
There was no pre-existing migration, notifications table, or schema to alter in
the checkout. No custom notifications, cache, queue, or Sanctum tables are added.

All foreign keys use RESTRICT on deletion; no cascade can erase historical data.
No soft deletes are introduced: status fields deactivate reference data, and event
history is retained. Legal retention/anonymization needs a later dedicated design.
Status fields are VARCHAR, with CHECK constraints for core lifecycle vocabularies.
All quantities are DECIMAL(12,3), coordinates DECIMAL(10,7). JSON is explicitly
cast. Datetimes are stored in UTC; interpret and display dates in local basecamp
time only after a timezone policy is defined. Date quotas use the intended local
calendar date. All nullable columns below are marked; unspecified columns are required.

Composite foreign keys contain deliberately repeated context IDs. These IDs are
integrity keys, not separate sources of business truth. Eloquent relates by the
parent primary ID; MariaDB additionally verifies the reservation/basecamp context.

## `users` — `User`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `name` | `string('name', 255)` |
| `email` | `string('email', 255)` |
| `email_verified_at` | `timestamp('email_verified_at') → nullable()`; cast: `datetime` |
| `password` | `string('password', 255)`; cast: `hashed` |
| `remember_token` | VARCHAR(100), nullable; hidden |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique('email');
```

Hidden from Eloquent array/JSON serialization: `password`, `remember_token`.

## `roles` — `Role`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `name` | `string('name', 80)` |
| `label` | `string('label', 120)` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique('name');
```

## `permissions` — `Permission`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `name` | `string('name', 120)` |
| `description` | `string('description', 255) → nullable()` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique('name');
```

## `user_roles` — `UserRole`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `user_id` | `foreignId('user_id') → constrained('users') → restrictOnDelete()` |
| `role_id` | `foreignId('role_id') → constrained('roles') → restrictOnDelete()` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique(['user_id', 'role_id'], 'user_roles_pair_unique');
```

## `role_permissions` — `RolePermission`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `role_id` | `foreignId('role_id') → constrained('roles') → restrictOnDelete()` |
| `permission_id` | `foreignId('permission_id') → constrained('permissions') → restrictOnDelete()` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique(['role_id', 'permission_id'], 'role_permissions_pair_unique');
```

## `mountains` — `Mountain`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `code` | `string('code', 40)` |
| `name` | `string('name', 255)` |
| `description` | `text('description') → nullable()` |
| `elevation_meters` | `decimal('elevation_meters', 8, 2) → nullable()`; cast: `decimal:2` |
| `status` | `string('status', 40) → default('active')` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique('code');
```

## `basecamps` — `Basecamp`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `mountain_id` | `foreignId('mountain_id') → constrained('mountains') → restrictOnDelete()` |
| `code` | `string('code', 40)` |
| `name` | `string('name', 255)` |
| `subdomain` | `string('subdomain', 63)` |
| `address` | `text('address') → nullable()` |
| `latitude` | `decimal('latitude', 10, 7) → nullable()`; cast: `decimal:7` |
| `longitude` | `decimal('longitude', 10, 7) → nullable()`; cast: `decimal:7` |
| `contact_phone` | `string('contact_phone', 40) → nullable()` |
| `daily_capacity` | `unsignedInteger('daily_capacity') → default(0)`; cast: `integer` |
| `status` | `string('status', 40) → default('active')` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique('code');
$table->unique('subdomain');
$table->index(['mountain_id', 'status'], 'basecamps_mountain_status');
```

Local CHECK constraints:

- `basecamp_coordinates`: `(latitude IS NULL OR latitude BETWEEN -90 AND 90) AND (longitude IS NULL OR longitude BETWEEN -180 AND 180)`.
- `basecamp_subdomain`: `subdomain REGEXP '^[a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?$' AND subdomain = LOWER(subdomain) COLLATE utf8mb4_bin AND subdomain NOT IN ('admin','api','www','mail','static')`.

## `user_basecamps` — `UserBasecamp`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `user_id` | `foreignId('user_id') → constrained('users') → restrictOnDelete()` |
| `basecamp_id` | `foreignId('basecamp_id') → constrained('basecamps') → restrictOnDelete()` |
| `assigned_by` | `foreignId('assigned_by') → nullable() → constrained('users') → restrictOnDelete()` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique(['user_id', 'basecamp_id'], 'user_basecamps_pair_unique');
```

## `basecamp_settings` — `BasecampSetting`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `basecamp_id` | `foreignId('basecamp_id') → constrained('basecamps') → restrictOnDelete()` |
| `public_name` | `string('public_name', 255) → nullable()` |
| `logo_path` | `string('logo_path', 1024) → nullable()` |
| `primary_color` | `string('primary_color', 20) → nullable()` |
| `public_description` | `text('public_description') → nullable()` |
| `reservations_enabled` | `boolean('reservations_enabled') → default(false)`; cast: `boolean` |
| `branding` | `json('branding') → nullable()`; cast: `array` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique('basecamp_id');
```

## `hiking_trails` — `HikingTrail`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `basecamp_id` | `foreignId('basecamp_id') → constrained('basecamps') → restrictOnDelete()` |
| `code` | `string('code', 40)` |
| `name` | `string('name', 255)` |
| `description` | `text('description') → nullable()` |
| `gpx_path` | Nullable VARCHAR(255), private server-generated GPX storage path; added by `2026_11_25_000010_add_gpx_path_to_hiking_trails` |
| `distance_km` | `decimal('distance_km', 8, 3) → nullable()`; cast: `decimal:3` |
| `status` | `string('status', 40) → default('active')` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique(['basecamp_id', 'code'], 'trails_code_unique');
$table->unique(['id', 'basecamp_id'], 'trails_id_basecamp_unique');
```

Local CHECK constraints:

- `trail_distance`: `distance_km IS NULL OR distance_km >= 0`.

## `trail_quotas` — `TrailQuota`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `hiking_trail_id` | `foreignId('hiking_trail_id') → constrained('hiking_trails') → restrictOnDelete()` |
| `quota_date` | `date('quota_date')`; cast: `date` |
| `capacity` | `unsignedInteger('capacity')`; cast: `integer` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique(['hiking_trail_id', 'quota_date'], 'trail_quotas_date_unique');
```

## `trail_closures` — `TrailClosure`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `hiking_trail_id` | `foreignId('hiking_trail_id') → constrained('hiking_trails') → restrictOnDelete()` |
| `starts_at` | `dateTime('starts_at')`; cast: `datetime` |
| `ends_at` | `dateTime('ends_at')`; cast: `datetime` |
| `reason` | `text('reason')` |
| `created_by` | `foreignId('created_by') → nullable() → constrained('users') → restrictOnDelete()` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->index(['hiking_trail_id', 'starts_at', 'ends_at'], 'trail_closures_window');
```

Local CHECK constraints:

- `closure_window`: `ends_at > starts_at`.

## `hikers` — `Hiker`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `user_id` | `foreignId('user_id') → nullable() → constrained('users') → restrictOnDelete()` |
| `full_name` | `string('full_name', 255)` |
| `birth_date` | `date('birth_date') → nullable()`; cast: `date` |
| `phone` | `string('phone', 40) → nullable()` |
| `email` | `string('email', 255) → nullable()` |
| `identity_type` | `string('identity_type', 40) → nullable()` |
| `identity_number` | `text('identity_number') → nullable()`; cast: `encrypted` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique('user_id');
```

Hidden from Eloquent array/JSON serialization: `identity_number`.

## `hiker_emergency_contacts` — `HikerEmergencyContact`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `hiker_id` | `foreignId('hiker_id') → constrained('hikers') → restrictOnDelete()` |
| `name` | `string('name', 255)` |
| `relationship` | `string('relationship', 80)` |
| `phone` | `string('phone', 40)` |
| `is_primary` | `boolean('is_primary') → default(false)`; cast: `boolean` |
| `created_at`, `updated_at` | Laravel timestamps |

## `reservations` — `Reservation`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `basecamp_id` | `foreignId('basecamp_id') → constrained('basecamps') → restrictOnDelete()` |
| `hiking_trail_id` | `unsignedBigInteger('hiking_trail_id')` |
| `booked_by` | `foreignId('booked_by') → nullable() → constrained('users') → restrictOnDelete()` |
| `code` | `string('code', 64)` |
| `type` | `string('type', 40) → default('individual')` |
| `status` | `string('status', 40) → default('draft')` |
| `starts_at` | `dateTime('starts_at')`; cast: `datetime` |
| `expected_return_at` | `dateTime('expected_return_at')`; cast: `datetime` |
| `notes` | `text('notes') → nullable()` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique('code');
$table->unique(['id', 'basecamp_id'], 'reservations_id_basecamp_unique');
$table->foreign(['hiking_trail_id', 'basecamp_id'], 'reservations_trail_basecamp_fk')->references(['id', 'basecamp_id'])->on('hiking_trails')->restrictOnDelete();
$table->index(['basecamp_id', 'status', 'starts_at'], 'reservations_basecamp_status');
```

Local CHECK constraints:

- `reservation_window`: `expected_return_at > starts_at`.
- `reservation_type`: `type IN ('individual','group')`.
- `reservation_status`: `status IN ('draft','confirmed','in_progress','completed','cancelled')`.

## `reservation_details` — `ReservationDetail`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `reservation_id` | `foreignId('reservation_id') → constrained('reservations') → restrictOnDelete()` |
| `hiker_id` | `foreignId('hiker_id') → constrained('hikers') → restrictOnDelete()` |
| `attendance_status` | `string('attendance_status', 40) → default('registered')` |
| `is_leader` | `boolean('is_leader') → default(false)`; cast: `boolean` |
| `expected_return_at` | `dateTime('expected_return_at') → nullable()`; cast: `datetime` |
| `self_checkout_requested_at` | `dateTime('self_checkout_requested_at') → nullable()`; cast: `datetime` |
| `checkout_verified_by` | `foreignId('checkout_verified_by') → nullable() → constrained('users') → restrictOnDelete()` |
| `checkout_verified_at` | `dateTime('checkout_verified_at') → nullable()`; cast: `datetime` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique(['reservation_id', 'hiker_id'], 'reservation_hiker_unique');
$table->unique(['id', 'reservation_id'], 'participants_id_reservation_unique');
$table->index(['reservation_id', 'attendance_status'], 'participants_reservation_status');
```

Local CHECK constraints:

- `attendance_status`: `attendance_status IN ('registered','checked_in','checkout_pending','checked_out','cancelled')`.
- `checkout_verification`: `attendance_status <> 'checked_out' OR (checkout_verified_by IS NOT NULL AND checkout_verified_at IS NOT NULL)`.

## `reservation_status_logs` — `ReservationStatusLog`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `reservation_id` | `foreignId('reservation_id') → constrained('reservations') → restrictOnDelete()` |
| `from_status` | `string('from_status', 40) → nullable()` |
| `to_status` | `string('to_status', 40)` |
| `changed_by` | `foreignId('changed_by') → nullable() → constrained('users') → restrictOnDelete()` |
| `reason` | `text('reason') → nullable()` |
| `occurred_at` | `dateTime('occurred_at')`; cast: `datetime` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->index(['reservation_id', 'occurred_at'], 'reservation_status_history');
```

## `hiker_check_logs` — `HikerCheckLog`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `reservation_detail_id` | `foreignId('reservation_detail_id') → constrained('reservation_details') → restrictOnDelete()` |
| `event` | `string('event', 40)` |
| `group_operation_id` | `string('group_operation_id', 36) → nullable()` |
| `recorded_by` | `foreignId('recorded_by') → nullable() → constrained('users') → restrictOnDelete()` |
| `occurred_at` | `dateTime('occurred_at')`; cast: `datetime` |
| `notes` | `text('notes') → nullable()` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->index(['reservation_detail_id', 'occurred_at'], 'hiker_check_history');
$table->index(['group_operation_id'], 'hiker_check_group');
```

Local CHECK constraints:

- `check_event`: `event IN ('check_in','checkout_requested','check_out','checkout_rejected')`.

## `basecamp_regulations` — `BasecampRegulation`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `basecamp_id` | `foreignId('basecamp_id') → constrained('basecamps') → restrictOnDelete()` |
| `code` | `string('code', 80)` |
| `version` | `unsignedInteger('version')`; cast: `integer` |
| `title` | `string('title', 255)` |
| `content` | `text('content')` |
| `effective_from` | `dateTime('effective_from')`; cast: `datetime` |
| `effective_until` | `dateTime('effective_until') → nullable()`; cast: `datetime` |
| `is_required` | `boolean('is_required') → default(true)`; cast: `boolean` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique(['basecamp_id', 'code', 'version'], 'regulation_version_unique');
$table->unique(['id', 'basecamp_id'], 'regulation_id_basecamp_unique');
```

Local CHECK constraints:

- `regulation_window`: `effective_until IS NULL OR effective_until > effective_from`.
- `regulation_version`: `version > 0`.

## `regulation_acceptances` — `RegulationAcceptance`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `basecamp_id` | `unsignedBigInteger('basecamp_id')` |
| `reservation_id` | `unsignedBigInteger('reservation_id')` |
| `reservation_detail_id` | `unsignedBigInteger('reservation_detail_id')` |
| `basecamp_regulation_id` | `unsignedBigInteger('basecamp_regulation_id')` |
| `accepted_at` | `dateTime('accepted_at')`; cast: `datetime` |
| `recorded_by` | `foreignId('recorded_by') → nullable() → constrained('users') → restrictOnDelete()` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique(['reservation_detail_id', 'basecamp_regulation_id'], 'participant_regulation_unique');
$table->foreign(['reservation_id', 'basecamp_id'], 'acceptances_reservation_basecamp_fk')->references(['id', 'basecamp_id'])->on('reservations')->restrictOnDelete();
$table->foreign(['reservation_detail_id', 'reservation_id'], 'acceptances_participant_fk')->references(['id', 'reservation_id'])->on('reservation_details')->restrictOnDelete();
$table->foreign(['basecamp_regulation_id', 'basecamp_id'], 'acceptances_regulation_basecamp_fk')->references(['id', 'basecamp_id'])->on('basecamp_regulations')->restrictOnDelete();
```

## `inspection_items` — `InspectionItem`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `basecamp_id` | `foreignId('basecamp_id') → constrained('basecamps') → restrictOnDelete()` |
| `code` | `string('code', 80)` |
| `name` | `string('name', 255)` |
| `category` | `string('category', 80)` |
| `unit` | `string('unit', 40)` |
| `is_active` | `boolean('is_active') → default(true)`; cast: `boolean` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique(['basecamp_id', 'code'], 'inspection_items_code_unique');
$table->unique(['id', 'basecamp_id'], 'items_id_basecamp_unique');
```

## `inspection_item_records` — `InspectionItemRecord`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `basecamp_id` | `unsignedBigInteger('basecamp_id')` |
| `reservation_id` | `unsignedBigInteger('reservation_id')` |
| `inspection_item_id` | `unsignedBigInteger('inspection_item_id')` |
| `reservation_detail_id` | `unsignedBigInteger('reservation_detail_id') → nullable()` |
| `ownership` | `string('ownership', 40)` |
| `unit` | `string('unit', 40)` |
| `item_name` | `string('item_name', 255)` |
| `item_category` | `string('item_category', 80)` |
| `notes` | `text('notes') → nullable()` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique(['id', 'reservation_id'], 'records_id_reservation_unique');
$table->foreign(['reservation_id', 'basecamp_id'], 'records_reservation_basecamp_fk')->references(['id', 'basecamp_id'])->on('reservations')->restrictOnDelete();
$table->foreign(['inspection_item_id', 'basecamp_id'], 'records_item_basecamp_fk')->references(['id', 'basecamp_id'])->on('inspection_items')->restrictOnDelete();
$table->foreign(['reservation_detail_id', 'reservation_id'], 'records_personal_owner_fk')->references(['id', 'reservation_id'])->on('reservation_details')->restrictOnDelete();
```

Local CHECK constraints:

- `record_ownership`: `(ownership = 'personal' AND reservation_detail_id IS NOT NULL) OR (ownership = 'shared' AND reservation_detail_id IS NULL)`.

## `waste_inspections` — `WasteInspection`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `reservation_id` | `foreignId('reservation_id') → constrained('reservations') → restrictOnDelete()` |
| `reservation_detail_id` | `unsignedBigInteger('reservation_detail_id') → nullable()` |
| `stage` | `string('stage', 40)` |
| `status` | `string('status', 40) → default('pending')` |
| `inspected_by` | `foreignId('inspected_by') → nullable() → constrained('users') → restrictOnDelete()` |
| `inspected_at` | `dateTime('inspected_at') → nullable()`; cast: `datetime` |
| `notes` | `text('notes') → nullable()` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique(['id', 'reservation_id'], 'inspections_id_reservation_unique');
$table->foreign(['reservation_detail_id', 'reservation_id'], 'inspections_participant_fk')->references(['id', 'reservation_id'])->on('reservation_details')->restrictOnDelete();
$table->index(['reservation_id', 'stage', 'status'], 'inspections_stage_status');
```

Local CHECK constraints:

- `inspection_stage`: `stage IN ('check_in','check_out')`.
- `inspection_status`: `status IN ('pending','completed','voided')`.
- `inspection_completion`: `status <> 'completed' OR (inspected_by IS NOT NULL AND inspected_at IS NOT NULL)`.

## `waste_inspection_details` — `WasteInspectionDetail`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `reservation_id` | `unsignedBigInteger('reservation_id')` |
| `waste_inspection_id` | `unsignedBigInteger('waste_inspection_id')` |
| `inspection_item_record_id` | `unsignedBigInteger('inspection_item_record_id')` |
| `quantity` | `decimal('quantity', 12, 3)`; cast: `decimal:3` |
| `condition_notes` | `text('condition_notes') → nullable()` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique(['waste_inspection_id', 'inspection_item_record_id'], 'inspection_record_unique');
$table->unique(['id', 'waste_inspection_id'], 'inspection_details_id_header_unique');
$table->foreign(['waste_inspection_id', 'reservation_id'], 'details_inspection_reservation_fk')->references(['id', 'reservation_id'])->on('waste_inspections')->restrictOnDelete();
$table->foreign(['inspection_item_record_id', 'reservation_id'], 'details_record_reservation_fk')->references(['id', 'reservation_id'])->on('inspection_item_records')->restrictOnDelete();
```

Local CHECK constraints:

- `inspection_quantity`: `quantity >= 0`.

## `inspection_evidences` — `InspectionEvidence`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `waste_inspection_id` | `foreignId('waste_inspection_id') → constrained('waste_inspections') → restrictOnDelete()` |
| `waste_inspection_detail_id` | `unsignedBigInteger('waste_inspection_detail_id') → nullable()` |
| `disk` | `string('disk', 80)` |
| `path` | `string('path', 1024)` |
| `mime_type` | `string('mime_type', 120) → nullable()` |
| `sha256` | `string('sha256', 64) → nullable()` |
| `uploaded_by` | `foreignId('uploaded_by') → nullable() → constrained('users') → restrictOnDelete()` |
| `captured_at` | `dateTime('captured_at') → nullable()`; cast: `datetime` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->foreign(['waste_inspection_detail_id', 'waste_inspection_id'], 'evidence_detail_header_fk')->references(['id', 'waste_inspection_id'])->on('waste_inspection_details')->restrictOnDelete();
```

## `shared_item_assignments` — `SharedItemAssignment`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `reservation_id` | `unsignedBigInteger('reservation_id')` |
| `inspection_item_record_id` | `unsignedBigInteger('inspection_item_record_id')` |
| `reservation_detail_id` | `unsignedBigInteger('reservation_detail_id')` |
| `assigned_by` | `foreignId('assigned_by') → nullable() → constrained('users') → restrictOnDelete()` |
| `assigned_at` | `dateTime('assigned_at')`; cast: `datetime` |
| `status` | `string('status', 40) → default('unresolved')` |
| `resolved_at` | `dateTime('resolved_at') → nullable()`; cast: `datetime` |
| `resolved_by` | `foreignId('resolved_by') → nullable() → constrained('users') → restrictOnDelete()` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique('inspection_item_record_id', 'shared_assignment_record_unique');
$table->unique(['id', 'reservation_id'], 'assignments_id_reservation_unique');
$table->foreign(['inspection_item_record_id', 'reservation_id'], 'assignment_record_reservation_fk')->references(['id', 'reservation_id'])->on('inspection_item_records')->restrictOnDelete();
$table->foreign(['reservation_detail_id', 'reservation_id'], 'assignment_custodian_reservation_fk')->references(['id', 'reservation_id'])->on('reservation_details')->restrictOnDelete();
```

Local CHECK constraints:

- `assignment_resolution`: `(status = 'unresolved' AND resolved_at IS NULL AND resolved_by IS NULL) OR (status = 'resolved' AND resolved_at IS NOT NULL AND resolved_by IS NOT NULL)`.

## `shared_item_custody_logs` — `SharedItemCustodyLog`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `reservation_id` | `unsignedBigInteger('reservation_id')` |
| `shared_item_assignment_id` | `unsignedBigInteger('shared_item_assignment_id')` |
| `from_reservation_detail_id` | `unsignedBigInteger('from_reservation_detail_id') → nullable()` |
| `to_reservation_detail_id` | `unsignedBigInteger('to_reservation_detail_id')` |
| `transferred_by` | `foreignId('transferred_by') → nullable() → constrained('users') → restrictOnDelete()` |
| `transferred_at` | `dateTime('transferred_at')`; cast: `datetime` |
| `reason` | `text('reason') → nullable()` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->foreign(['shared_item_assignment_id', 'reservation_id'], 'custody_assignment_reservation_fk')->references(['id', 'reservation_id'])->on('shared_item_assignments')->restrictOnDelete();
$table->foreign(['from_reservation_detail_id', 'reservation_id'], 'custody_from_reservation_fk')->references(['id', 'reservation_id'])->on('reservation_details')->restrictOnDelete();
$table->foreign(['to_reservation_detail_id', 'reservation_id'], 'custody_to_reservation_fk')->references(['id', 'reservation_id'])->on('reservation_details')->restrictOnDelete();
$table->index(['shared_item_assignment_id', 'transferred_at'], 'custody_history');
```

Local CHECK constraints:

- `custody_different`: `from_reservation_detail_id IS NULL OR from_reservation_detail_id <> to_reservation_detail_id`.

## `inspection_reconciliations` — `InspectionReconciliation`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `waste_inspection_detail_id` | `foreignId('waste_inspection_detail_id') → constrained('waste_inspection_details') → restrictOnDelete()` |
| `status` | `string('status', 40) → default('pending')` |
| `discrepancy_description` | `text('discrepancy_description')` |
| `resolution_notes` | `text('resolution_notes') → nullable()` |
| `reviewed_by` | `foreignId('reviewed_by') → nullable() → constrained('users') → restrictOnDelete()` |
| `reviewed_at` | `dateTime('reviewed_at') → nullable()`; cast: `datetime` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique('waste_inspection_detail_id', 'reconciliation_detail_unique');
```

Local CHECK constraints:

- `reconciliation_review`: `(status = 'pending' AND reviewed_by IS NULL AND reviewed_at IS NULL) OR (status = 'resolved' AND reviewed_by IS NOT NULL AND reviewed_at IS NOT NULL AND resolution_notes IS NOT NULL)`.

## `violation_types` — `ViolationType`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `code` | `string('code', 80)` |
| `name` | `string('name', 255)` |
| `description` | `text('description') → nullable()` |
| `is_active` | `boolean('is_active') → default(true)`; cast: `boolean` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique('code');
```

## `sanction_rules` — `SanctionRule`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `violation_type_id` | `foreignId('violation_type_id') → constrained('violation_types') → restrictOnDelete()` |
| `code` | `string('code', 80)` |
| `version` | `unsignedInteger('version')`; cast: `integer` |
| `name` | `string('name', 255)` |
| `description` | `text('description')` |
| `terms` | `json('terms') → nullable()`; cast: `array` |
| `effective_from` | `dateTime('effective_from')`; cast: `datetime` |
| `effective_until` | `dateTime('effective_until') → nullable()`; cast: `datetime` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique(['code', 'version'], 'sanction_rule_version_unique');
```

Local CHECK constraints:

- `sanction_rule_window`: `effective_until IS NULL OR effective_until > effective_from`.
- `sanction_rule_version`: `version > 0`.

## `hiker_violations` — `HikerViolation`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `reservation_id` | `unsignedBigInteger('reservation_id')` |
| `reservation_detail_id` | `unsignedBigInteger('reservation_detail_id')` |
| `violation_type_id` | `foreignId('violation_type_id') → constrained('violation_types') → restrictOnDelete()` |
| `waste_inspection_id` | `unsignedBigInteger('waste_inspection_id') → nullable()` |
| `description` | `text('description')` |
| `status` | `string('status', 40) → default('pending_review')` |
| `reported_by` | `foreignId('reported_by') → nullable() → constrained('users') → restrictOnDelete()` |
| `reported_at` | `dateTime('reported_at')`; cast: `datetime` |
| `verified_by` | `foreignId('verified_by') → nullable() → constrained('users') → restrictOnDelete()` |
| `verified_at` | `dateTime('verified_at') → nullable()`; cast: `datetime` |
| `review_notes` | `text('review_notes') → nullable()` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->unique(['id', 'reservation_detail_id'], 'violations_id_participant_unique');
$table->foreign(['reservation_detail_id', 'reservation_id'], 'violation_participant_reservation_fk')->references(['id', 'reservation_id'])->on('reservation_details')->restrictOnDelete();
$table->foreign(['waste_inspection_id', 'reservation_id'], 'violation_inspection_reservation_fk')->references(['id', 'reservation_id'])->on('waste_inspections')->restrictOnDelete();
```

Local CHECK constraints:

- `violation_verification`: `status IN ('pending_review','verified','dismissed') AND (status = 'pending_review' OR (verified_by IS NOT NULL AND verified_at IS NOT NULL))`.

## `hiker_sanctions` — `HikerSanction`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `hiker_violation_id` | `unsignedBigInteger('hiker_violation_id')` |
| `reservation_detail_id` | `unsignedBigInteger('reservation_detail_id')` |
| `sanction_rule_id` | `foreignId('sanction_rule_id') → constrained('sanction_rules') → restrictOnDelete()` |
| `rule_snapshot` | `json('rule_snapshot')`; cast: `array` |
| `status` | `string('status', 40) → default('active')` |
| `issued_by` | `foreignId('issued_by') → constrained('users') → restrictOnDelete()` |
| `issued_at` | `dateTime('issued_at')`; cast: `datetime` |
| `expires_at` | `dateTime('expires_at') → nullable()`; cast: `datetime` |
| `resolved_at` | `dateTime('resolved_at') → nullable()`; cast: `datetime` |
| `resolved_by` | `foreignId('resolved_by') → nullable() → constrained('users') → restrictOnDelete()` |
| `resolution_notes` | `text('resolution_notes') → nullable()` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->foreign(['hiker_violation_id', 'reservation_detail_id'], 'sanction_violation_participant_fk')->references(['id', 'reservation_detail_id'])->on('hiker_violations')->restrictOnDelete();
$table->index(['reservation_detail_id', 'status'], 'sanctions_participant_status');
```

Local CHECK constraints:

- `sanction_status`: `status IN ('active','resolved','revoked','expired')`.
- `sanction_resolution`: `status NOT IN ('resolved','revoked') OR (resolved_at IS NOT NULL AND resolved_by IS NOT NULL AND resolution_notes IS NOT NULL)`.
- `sanction_expiry`: `expires_at IS NULL OR expires_at > issued_at`.

## `incident_reports` — `IncidentReport`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `reservation_id` | `foreignId('reservation_id') → constrained('reservations') → restrictOnDelete()` |
| `reservation_detail_id` | `unsignedBigInteger('reservation_detail_id') → nullable()` |
| `severity` | `string('severity', 40) → default('low')` |
| `status` | `string('status', 40) → default('open')` |
| `description` | `text('description')` |
| `reported_by` | `foreignId('reported_by') → nullable() → constrained('users') → restrictOnDelete()` |
| `reported_at` | `dateTime('reported_at')`; cast: `datetime` |
| `resolution_notes` | `text('resolution_notes') → nullable()` |
| `resolved_by` | `foreignId('resolved_by') → nullable() → constrained('users') → restrictOnDelete()` |
| `resolved_at` | `dateTime('resolved_at') → nullable()`; cast: `datetime` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->foreign(['reservation_detail_id', 'reservation_id'], 'incident_participant_reservation_fk')->references(['id', 'reservation_id'])->on('reservation_details')->restrictOnDelete();
$table->index(['reservation_id', 'status'], 'incidents_reservation_status');
```

Local CHECK constraints:

- `incident_severity`: `severity IN ('low','moderate','high','critical')`.
- `incident_status`: `status IN ('open','investigating','resolved')`.
- `incident_resolution`: `status <> 'resolved' OR (resolved_by IS NOT NULL AND resolved_at IS NOT NULL AND resolution_notes IS NOT NULL)`.

## `audit_logs` — `AuditLog`

| Column | Definition |
| --- | --- |
| `id` | BIGINT UNSIGNED primary key |
| `actor_id` | `foreignId('actor_id') → nullable() → constrained('users') → restrictOnDelete()` |
| `basecamp_id` | `foreignId('basecamp_id') → nullable() → constrained('basecamps') → restrictOnDelete()` |
| `action` | `string('action', 120)` |
| `subject_table` | `string('subject_table', 80)` |
| `subject_id` | `unsignedBigInteger('subject_id') → nullable()` |
| `old_values` | `json('old_values') → nullable()`; cast: `AuditValues scalar allowlist` |
| `new_values` | `json('new_values') → nullable()`; cast: `AuditValues scalar allowlist` |
| `occurred_at` | `dateTime('occurred_at')`; cast: `datetime` |
| `created_at`, `updated_at` | Laravel timestamps |

Indexes and composite foreign keys (foreignId columns above also have their declared parent FK):

```php
$table->index(['subject_table', 'subject_id', 'occurred_at'], 'audit_subject_history');
$table->index(['basecamp_id', 'occurred_at'], 'audit_basecamp_history');
```

## Standard Laravel authentication infrastructure

- `password_reset_tokens`: email VARCHAR primary key, token VARCHAR, nullable created_at.
  Laravel hashes reset tokens through its standard broker. No custom model is needed.
- `sessions`: string id primary key, nullable user_id FK, nullable ip_address/user_agent,
  payload LONGTEXT, indexed integer last_activity. Session infrastructure uses
  Laravel's handler rather than a custom entity model. File sessions remain configured.

## Migration files

- `2026_11_23_000001_create_authentication_tables.php`
- `2026_11_23_000002_create_mountains_and_basecamps_tables.php`
- `2026_11_23_000003_create_hikers_tables.php`
- `2026_11_23_000004_create_reservations_tables.php`
- `2026_11_23_000005_create_regulations_tables.php`
- `2026_11_23_000006_create_hybrid_inspections_tables.php`
- `2026_11_23_000007_create_violations_and_sanctions_tables.php`
- `2026_11_23_000008_create_incidents_and_audit_tables.php`

## Factories and seeders

Every entity model has its matching `Database\Factories\<Model>Factory` (34 total).
Related graphs use the same reservation/basecamp. `InspectionItemRecordFactory::shared()`
creates a reservation-owned shared record; `HikerViolationFactory::verified()` is
an explicit test fixture state, not a runtime verification workflow. User factories
produce random passwords; none are seeded. Hiker names and emergency contacts are
clearly fictional, with no generated identity numbers. Evidence paths are references
only; factories do not upload files.

`DatabaseSeeder` calls:

- `AuthorizationSeeder`: five roles, 15 permissions and additive baseline grants.
  Uses unique natural keys and `syncWithoutDetaching`; custom grants are preserved.
- `ReferenceDataSeeder`: two violation types, no sanctions or sanction rules.
- `DevelopmentSeeder`: local/testing only; one fictional mountain, two fictional
  basecamps, two trails, two settings rows, and six inspection items across three
  categories (`personal_container`, `personal_packaging`, `shared_container`).

Categories are strings on `inspection_items`, avoiding an unrequested taxonomy table.
The seeding strategy uses `firstOrCreate` and does not overwrite administrator edits.
Each seeder wraps writes in a transaction. Reruns add missing baseline records without
creating duplicates. No users, reservations, sanctions, or personal data are seeded.
Schema uniqueness handles concurrent insertion conflicts; seeders should run once
per deployment rather than concurrently. See the gated integration test for reruns.
