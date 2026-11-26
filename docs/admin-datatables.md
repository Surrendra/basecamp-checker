# Server-side administrative DataTables

The implementation uses the [official DataTables server-side protocol](https://datatables.net/manual/core/server-side),
with native DataTables 3.1.5 and Laravel query builders. It does not use Yajra.

## Endpoints and authorization

All reads are GET requests under `auth`, `auth.session` and active-administrator middleware,
with a 120-request/minute throttle. `TableRequest::authorize()` checks the relevant Gate
before validation/query execution; `AdminTables` repeats the permission boundary.

| Endpoint | Permission | Data scope |
| --- | --- | --- |
| `/admin/data/users` | users.view | Existing fully contained manageable-user query |
| `/admin/data/roles` | roles.view | Global role definitions; no users/credentials |
| `/admin/data/permissions` | permissions.view | Read-only permission definitions |
| `/admin/data/role-matrix` | roles.view | Permission definitions for up to 10 selected roles |
| `/admin/data/mountain-assignments` | basecamp_staff.view | Manageable users and active mountain-admin scope |
| `/admin/data/basecamp-assignments` | basecamp_staff.view | Manageable users and accessible basecamps |

The generic route is named `admin.data`, with a resource parameter from this list. Unknown
resources are denied. A role alone or an unrelated assignment cannot expand scope. Both
`recordsTotal` and `recordsFiltered` are counted after the authorization/resource boundary;
unrelated and partially shared user accounts do not affect the counts.

## Protocol

Parameters: integer `draw`, `start`, `length`, `search[value]`, `order[n][column]`, and
`order[n][dir]`. Supported page lengths are 10, 20, 25, 50 and 100 (default 20). `-1`/all
records is rejected. Search text is limited to 255 characters; order lists to three fields.
Regex searching is not executed: searches use bound SQL LIKE values.

```json
{
  "draw": 2,
  "recordsTotal": 41,
  "recordsFiltered": 12,
  "data": [{"id": 7, "name": "Example", "email": "example@example.test"}]
}
```

Draw is validated/cast to an integer. Paging is performed in SQL. Client column names
are never interpolated into SQL. Unsupported column indexes/directions produce HTTP 422.
All stable order clauses end with the entity ID as a deterministic tie-breaker.

| Resource | Sortable column indexes |
| --- | --- |
| users | 0 name, 1 email, 4 active status; filter-toolbar sort also supports created_at |
| roles | 0 name, 1 label, 3 permission count, 4 active status |
| permissions | 0 name, 1 module via machine name, 2 stored description |
| role-matrix | Name column; grant columns are not orderable in the UI |
| assignments | 3 assigned_at, 4 active state |

Text/relationship columns without a supported SQL ordering are marked non-orderable.
Sorting uses underlying machine/stored fields rather than locale-specific collation of
computed display labels. Global searches use names/emails, role definitions, permission
names/descriptions, or assignment user/resource names as appropriate.

Filters use `filters[status]`, `filters[role]`, `filters[module]` and, for the matrix,
`filters[role_ids][]`. User toolbar sorting additionally uses `filters[sort]` and
`filters[direction]`. The existing name/email/status/role/sort controls remain available.
A custom filter form marked `data-table-filters="users"` submits and debounces search
through the table rather than reloading the page. Assignment filters target both tables.
Matrix role selection rebuilds only its bounded comparison columns and reloads server data.

## Rendering and reuse

`<x-admin.remote-table resource="users" :label="__('navigation.users')">` supplies a
semantic header, real endpoint and initial authorized fallback rows. The shared JS module
uses `serverSide: true`, localized labels, bounded page lengths and source-defined columns.
DataTables' text renderer escapes all record text. Status badge text is escaped too.
Only the actions column accepts HTML, produced by controlled Blade partials with Policy/
Gate checks and escaped URLs/labels. JSON rows explicitly enumerate safe fields and never
serialize a User model, password, remember token or hidden attributes.

`data-refresh-table` provides manual reload. Successful writes emit `admin-saved` and
`refreshTable()` invokes `ajax.reload(callback, false)`, retaining paging and correcting an
empty final page. Search requests abort older in-flight reads. Errors clear processing
state, show a persistent localized toast and do not display server exception content.

Table layouts wrap into rows and retain an overflow region for wide data. Scoped
`.admin-datatable` CSS reuses Tailwind's form/button/table tokens rather than importing
Bootstrap or another CSS framework. Select2 is separately styled within `.admin-ui`.
Full-page fallback tables retain ordinary server pagination. Permissions remain read-only;
the role/permission comparison is still available through selected role columns.

For a future module, add a scoped base query and explicit sort map to the query service,
its permission to TableRequest, source-defined columns to the JS module, and a remote-table
view. Test counts against an actor with unrelated records before enabling its navigation.
