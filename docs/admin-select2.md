# Searchable administrative selects

Select2 4.1.1 uses jQuery 3.7.1 exclusively for dropdown integration. Its
[documented remote data and pagination contract](https://select2.org/data-sources/ajax/)
is implemented with the shared fetch helper, not a separate credential/error mechanism.

## Endpoint contract

`GET /admin/options/{resource}` is named `admin.options`. It accepts `q` (at most 255
characters), `page` (one-based) and `context` (assignment, filter or matrix). Results are
limited to 20 per request and use Select2's normal shape:

```json
{
  "results": [{"id": "7", "text": "Example basecamp · Example mountain"}],
  "pagination": {"more": false}
}
```

| Resource/context | Authorization and scope |
| --- | --- |
| users | basecamp_staff.assign, with existing manageable-user containment/authority rules |
| roles / assignment | users.create/update or assignment permission, then assignable-role subset |
| roles / filter | users.view; role definitions for the existing user filter |
| roles / matrix | roles.view; global definitions for permission comparison |
| mountains | Relevant management permission plus active mountain-admin assignment, or super admin |
| basecamps | Relevant management permission plus existing accessible-basecamp query |

All endpoints also require active authenticated administrative sessions and are throttled
at 120 requests/minute. The selected context never bypasses write authorization: IDs
submitted later still pass existing Form Requests, Policies and AccessManager checks.
No credential/contact payloads are returned. Multiple remote searches cannot expand an
actor's resource scope, and new child basecamps automatically follow mountain inheritance.

## Component pattern

```blade
<x-admin.select name="user_id" :label="__('users.user')" required data-admin-select
    :data-options-url="route('admin.options', ['resource' => 'users'])">
    <option value="">{{ __('assignments.choose_user') }}</option>
</x-admin.select>
```

A multiple select keeps normal HTML names such as `roles[]`, `mountains[]` or `basecamps[]`.
Controllers pre-render authorized selected options for editing and merge bounded native
defaults (20), rather than dumping full databases into HTML. The existing role-permission
checkbox picker is retained because that catalog is code-owned and supports module selection.

`initializeSelects(root)` skips already initialized elements. Inside a native dialog, the dropdown parent is the field’s positioned, non-scrolling
wrapper, keeping searches inside the focus/inert boundary while avoiding dialog-scroll
offset errors.
Remote searches debounce by 300ms, abort obsolete requests, and use shared session/CSRF
headers and safe error messages. Local fixed options are supported without an AJAX URL.
No custom unsafe HTML template or escapeMarkup override is used.

Select2 updates actual selected options. Its change handler emits native input and a
small application event so Alpine/matrix controls remain synchronized; x-model is not
the sole source of state. Disabled/required attributes remain on the original controls.
The normal FormData submission sends selected values and the server performs authoritative
validation. Inline errors are associated with native and visible Select2 controls.

`destroySelects(root)` aborts searches, unbinds application events and calls the
[documented destroy method](https://select2.org/programmatic-control/methods/).
Modal close/removal and page teardown invoke cleanup; browser back-cache restoration
reinitializes table/select widgets without rebinding global handlers. Successful explicit
form resets synchronize the widget and its underlying options.

## Localization, styling and checks

Messages for searching, no results, load errors, paging, selection limits, clear and remove
come from `ajax.php` in the active Indonesian/English locale. Styles use existing forest,
sage, border, focus and validation tokens, with overrides scoped to the admin surface.
Select2's structural CSS is imported through Vite; there is no Bootstrap dependency/CDN.

Laravel tests cover remote search bounds, authorization, cross-basecamp exclusions,
mountain inheritance, invalid page parameters, initial values and successful/rejected
multiple selections. Actual keyboard/dropdown positioning, browser console and mobile
visual checks remain unverified because browser access is unavailable. Utility tests do
not substitute for running Select2 in a real browser.

## Modal regression fixed during integration

Use `data-admin-select`, never `data-select2`, as the application's widget marker.
Select2 reserves jQuery's `data('select2')` for its instance. A similarly named HTML
attribute is read as a string and can cause the plugin to call `.destroy()` on that
string. This was the cause of the reported native multiple-select display.

Modal cleanup also preserves the element that owns `x-ref="content"`. Only its child
subtrees are destroyed and removed; destroying the container removes Alpine's ref and
breaks subsequent openings. After inserting the escaped Blade fragment, initialization
awaits Alpine's next tick and then mounts Select2 against the stable content reference.
Closing still disposes plugin instances and aborts their searches.

Regression coverage now asserts the non-conflicting marker in actual form responses and
checks create/edit/reopen lifecycle behavior in the frontend suite. An additional temporary
Happy DOM 21.0.4 integration check ran the actual production Alpine/jQuery/Select2 bundle
against real rendered Blade fixtures: all three selects initialized, dropdowns stayed in
the dialog, and repeated create/edit openings produced neither duplicate widgets nor
captured runtime errors. That DOM simulator needed a standard Option-constructor shim;
it is not a real-browser visual, layout, or keyboard test. No DOM test dependency was
added to the application manifest.


## Scrolled-dialog dropdown positioning

A second reported regression showed basecamp results next to the role field. The options
belonged to the correct control; their absolute coordinates were computed against the
scrolling dialog. Select2 subtracts the parent's document offset, but that does not account
for a scrolling dialog's content coordinate system.

`select2-position.js` chooses the field wrapper as dropdownParent inside dialogs and adds
Tailwind's `relative` positioning. Each popup therefore moves with its own field. It stays
inside the native dialog's top layer and focus boundary. Nonmodal selects retain body as
the parent. No manual scroll offsets, global z-index changes, or backend changes are used.

The frontend suite includes a regression for field-local parent selection. A temporary
actual-bundle DOM geometry test additionally checked each of the three fields at dialog
scroll offsets 0, 450 and 800 across create/edit/reopen cycles. Each popup aligned below
its own field without duplication. This uses mocked layout rectangles in a DOM simulator;
it does not claim a real-browser screenshot/visual test. The backend asset build and all
10 frontend tests passed after this positioning correction.
