# Basecamp photo gallery

Implemented 26 November 2026, extending the Phase 7 public portal.

## Usage

In Laravel administration, open **Basecamps → Detail or Edit → Photo gallery**.
Users with the existing scoped `basecamps.view` permission can view the gallery;
the existing scoped `basecamps.update` policy controls upload, caption/order edits
and deletion. No role grants or new implicit staff access were added.

Drag photos into the Dropzone area or choose them with the keyboard-accessible
file-picker button. Select up to 3 photos, review/remove queued previews, then
click Upload. AJAX sends the batch together, displays upload progress followed
by processing status, and refreshes the photo list without a page reload.
Validation failures retain the queue. If upload succeeds but list refresh fails,
use Refresh gallery; the committed files have already been removed from the
queue and will not be resent. Each photo must be
JPG/JPEG, PNG or WebP, at most 2 MiB, at most 4,000 pixels per side and at most
12 megapixels. Each basecamp can hold 20 photos. These batch/file limits fit the
existing PHP configuration (`upload_max_filesize=2M`, `post_max_size=8M`), without
editing PHP configuration or `.env` files.

Photos are published immediately on that basecamp's public homepage. Caption and
display order can be changed per photo; lower order values appear first, with ID
as a stable tie-breaker. Deletion asks for inline confirmation. The public gallery
has responsive tiles and a native-dialog lightbox, previous/next navigation,
arrow-key navigation, Escape to close, and focus restoration. Empty galleries show
an honest empty state. Both administration and public UI support Indonesian/English.

## Storage and processing

Laravel decodes uploads using existing PHP GD, applies camera orientation when
PHP EXIF is available, scales the longest side to at most 2,000 pixels, and
re-encodes JPEG at quality 85. Original filenames, location data and other EXIF
metadata are discarded. Transparent inputs are flattened onto white. Animated
input is represented as a still image. No original uploaded file is retained.
SVG, GIF, malformed data and oversized inputs are rejected.

Generated UUID JPEGs are stored on the existing private `local` disk under
`basecamp-gallery/{basecamp_id}/`. The new `basecamp_photos` table records private
path, caption, order and dimensions. File paths are hidden from serialization.
There are no public-storage symlinks. The requested AJAX uploader adds pinned
`dropzone@6.3.5` to the backend asset workspace and `pnpm-lock.yaml`; it is loaded
only when the editable gallery initializes. PHP GD is
required in environments that process uploads; GD and EXIF are available locally.

Batch uploads lock the authorized basecamp inside a database transaction, enforce
the gallery limit, and append audit events. If a file or database operation fails,
the batch rolls back and files already written by that batch are removed. Access
is rechecked after acquiring the existing authorization-mutation lock. Photo
deletion removes the database record transactionally, then deletes the private
file. A filesystem failure can leave an inaccessible private orphan; no cleanup
queue or automated retention job was introduced.

## Public delivery

The existing public profile now includes `gallery`, an ordered array of at most
20 objects containing only `id`, nullable `caption`, `width` and `height`.
`GET /api/public/basecamp/photos/{photo}` resolves the active basecamp and active
mountain from the validated hostname and selects the photo through that basecamp.
Unknown, deleted, foreign-tenant, missing-file and inactive records return 404.
Responses are `image/jpeg`, `private, no-store`, and `nosniff`.

Next.js serves `/media/gallery/{photo}` as a same-origin streaming proxy to that
fixed backend API origin, forwarding the validated host context and enforcing
no-store. The backend URL and storage paths stay server-only. Native image tags
deliberately avoid a shared image-optimization cache so a deleted or inaccessible
photo is revalidated on a fresh request. Existing public API throttling still
applies; reverse-proxy client-IP handling and aggregate traffic should be reviewed
before production deployment. A previously downloaded photo cannot be recalled.

No demonstration photos were added to development data. Existing 3 mountains,
5 basecamps, 5 real trail records and 2 login accounts were retained. Only the
reviewed additive migration `2026_11_26_000011_create_basecamp_photos_table.php`
was applied to development and the existing isolated MariaDB test database.

## Changed code

- Backend: gallery migration/model/factory, `Basecamp.photos()`, photo Form Request,
  `BasecampGallery` / `GalleryImage` services, admin gallery controller/routes/view,
  detail/edit links, Indonesian/English catalogs, and public profile/image route.
- AJAX update: `resources/js/admin/gallery-upload.js`, registration in `app.js`,
  dropzone/progress CSS, gallery upload view and `gallery-photos.blade.php` partial,
  JSON success/count response, and backend package manifest/workspace lockfile.
- Frontend: `PhotoGallery`, homepage/navigation integration, gallery CSS/types,
  and `/media/gallery/[photo]` route handler.
- Tests: image processing and full gallery lifecycle tests; existing schema and
  localization inventory assertions updated for the added entity/catalog.
- Docs: API contract and database schema/relationships/ERD, this report and README.

## Verification

- `pnpm build` and `pnpm check`: passed.
- Full opt-in isolated MariaDB suite: 182 passed, 3,394 assertions.
- `pnpm test:backend`: 47 passed, 135 opt-in database tests skipped.
- Added coverage: upload/update/delete, authorization and cross-tenant isolation,
  batch/gallery limits, invalid formats and dimensions, rollback file cleanup,
  private-path exclusion, inactive/missing media, metadata stripping, resizing and
  mirrored camera-orientation handling.
- Backend UI utilities: 32 passed, including 5 AJAX/Dropzone tests covering batch
  submission and CSRF, double-submit protection, retained validation failures,
  safe non-JSON errors, successful-upload/failed-refresh recovery, duplicates,
  capacity, malformed fragments, cross-origin blocking and late-import teardown.
  Frontend hostname tests: 2 passed in the preceding gallery implementation.
- `vendor/bin/pint --test` and Blade compilation: passed.
- Updated OpenAPI syntax lint: no issues.
- Live local HTTP checks rendered the real basecamp's gallery empty state.
  Five local Postman assertions passed against the real profile API and Next.js
  missing-photo proxy, verifying correct status, empty gallery and no-store.
  Profile CLI exit code was 0; the expected 404 proxy request returned CLI exit
  code 1 despite its two passing assertions (the request itself was non-2xx).
  Positive image delivery/lifecycle is covered through Laravel's HTTP test kernel.
- Browser host unavailable: visual tile layout, file-picker interaction and
  lightbox interaction were not verified in a live browser. No substitute browser
  automation or deployment was performed.

Temporary verification servers were stopped after checking. No user accounts,
assignments or reference data were modified during gallery tests.

The AJAX upload response is `{success: true, message, data: {photo_count}}` with
HTTP 201. The authenticated gallery GET accepts `X-Admin-Fragment: gallery` to
render only the photo list, with the same tenant scope and `view` policy as the
full page. Requests use same-origin session credentials and CSRF protection.
The controller accepts Dropzone's `photos[0]` multipart naming through the
existing array Form Request. Server limits and atomic image processing remain
authoritative. No new migrations, role grants or master-data writes accompany
this AJAX update. Caption/order and deletion forms retain their existing flow.

Dropzone batch configuration follows the
[official multipart guide](https://docs.dropzone.dev/configuration/tutorials/combine-form-data-with-files)
and was checked against the installed source. Live browser verification remains
unavailable in this session; the test doubles establish application event/state
behavior, not browser file-picker, drag-and-drop or visual rendering behavior.
