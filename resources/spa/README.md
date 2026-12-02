# Vue SPA (`resources/spa`)

The whole web UI is one Vue 3 app. Laravel serves the same HTML shell, `resources/views/spa.blade.php`,
for every page path, and the app talks to `/spa-api/*` with the Laravel session and XSRF cookie.
See the root `README.md` for the architecture.

```
main.js, App.vue           bootstrap, toasts, confirm dialog, navigation progress bar
router/index.js            loads router/modules/*.js; role guard (meta.roles), front-desk guard (meta.studioAdmin)
router/modules/<area>.js   each area's routes, under the keys admin | studio | account | auth | top
layouts/                   PanelLayout (sidebar, header search, bell), AuthLayout
components/ui              kit: Button, Field, Input, Select, DatePicker, OtpInput, Sheet, Modal, Badge, ...
components/data            DataTable, PageHeader, ListToolbar, Pagination, ExportMenu
components/shell           navigation, ⌘K search, notifications, impersonation banner, plan notices
pages/<area>, components/<area>, lib/<area>   one folder set per feature area
lib/api.js                 fetch wrapper: ApiError { status, code, message, fields, meta }
composables/               useList (URL-synced lists), useForm (422 → field errors), useRequest
styles/app.css, site.css   design tokens and the public website styles (Tailwind 4)
```

## Adding a page

1. **API:** add a controller in `app/Http/Controllers/Spa/<Area>` (thin: FormRequest → Policy → Action
   → Resource) and a route in `routes/spa/<area>.php` with `->middleware('spa.auth:ADMIN,ARTIST')`.
   Add `desk` to the list only if the front desk may use the route.
2. **Page:** add the component in `pages/<area>/` and its route in `router/modules/<area>.js`, with
   `meta: { title, roles }`.
3. **Menu:** add the item in `App\Spa\SpaNav`.
4. **UI:** build from the kit. Lists use `useList` + `DataTable`; forms use `useForm`; destructive
   actions use `confirmAction()`; every mutation shows a loading state and a toast.

## Commands

```bash
npm run dev     # Vite dev server with hot reload (run alongside `php artisan serve`)
npm run build   # production build into public/build
```
