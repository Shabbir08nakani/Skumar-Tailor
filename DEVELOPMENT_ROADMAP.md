# DEVELOPMENT_ROADMAP.md

## Document Status

- **Basis:** `PROJECT_REQUIREMENTS.md`
- **Repository state:** `backend/` and `frontend/` hold the built application. The phases below record how it was planned.
- **Implementation status:** Phases 0 to 8 completed. Open questions and known issues are in PENDING_DECISIONS.md.
- **Authorization:** Implementation may proceed only one approved phase at a time.
- **Change rule:** If an approved business requirement changes, stop and explain the architecture impact before implementation.

## 1. Overall Dependency Map

```text
Repository inspection
  -> Base project setup
  -> Authentication + RBAC
  -> Dashboard foundation
  -> Customer management
  -> Group management
  -> Measurement management
  -> Order management
  -> Inventory management
  -> Integration, exports-adjacent polish, security, and testing
```

Business decisions dated 2026-12-28 are in section 14A of `PROJECT_REQUIREMENTS.md`. Items marked Proposed there need approval before the affected phase.

## 2. Recommended Phase Sequence

The sequence follows actual dependencies:

1. A shared data foundation and verified toolchain must precede module implementation.
2. Authentication and authorization must precede protected module endpoints and UI.
3. Customers precede orders and measurements.
4. Groups precede group-scoped customer/order features.
5. Measurements precede order measurement snapshots.
6. Orders precede meaningful purchase history and dashboard metrics.
7. Inventory is isolated until a separate stock ledger is validated.
8. Final integration should test cross-module behavior rather than create new modules.

This roadmap also separates database implementation, API implementation, and UI implementation within each phase. One phase should remain in progress until its backend and frontend behavior are complete and tested.

## 3. Database Implementation Order

1. Users and authorization.
2. Customer and group tables plus membership pivot.
3. Measurement field, record, value, and order snapshot tables.
4. Order and optional payment tables.
5. Inventory item, category, and movement tables.
6. Cross-module indexes and dashboard views/query optimization only after correctness is established.

## 4. API Implementation Order

1. Session authentication and current-admin response.
2. Admin management.
3. Dashboard read endpoints.
4. Customer CRUD and lookup.
5. Group CRUD and membership.
6. Measurement field/record management.
7. Order CRUD and history.
8. Inventory item and movement endpoints.

## 5. Testing Strategy

### Backend

- Pest or PHPUnit feature tests.
- Database refresh/truncate strategy per test.
- Sanctum authentication helpers.
- Policy and permission feature tests.
- Validation tests for each mutation.
- Database transaction tests for stock movements.
- Concurrency tests for stock and duplicate mobile number protection where practical.
- API Resource shape tests.

### Frontend

- Vitest for utility and reusable component tests.
- Vue Test Utils for forms, tables, guards, and dialogs.
- Route guard tests.
- API contract mocks only at the boundary.
- Playwright optional for a critical end-to-end path in later phases.

### Quality Gates

- Targeted tests pass.
- Full relevant backend suite passes.
- Frontend type-check/build passes.
- No known authorization or validation gap remains.
- Database migrations can run on a clean test database.
- Phase completion is reported and waiting for explicit approval.

## 6. Definition of Done for Every Phase

- Phase database changes are migrated and reversible.
- Backend endpoints are implemented and authorized.
- Frontend screens are responsive and use shared states.
- Server validation and frontend validation are consistent.
- Search/filter/pagination are implemented where applicable.
- Loading, empty, error, and success states exist.
- Confirmations protect destructive actions.
- Tests cover success, validation, duplicate/conflict, unauthorized, and missing-resource behavior.
- API response shapes are documented through code or resource classes.
- No implementation of excluded/future features is introduced.
- A completion summary identifies files changed and known issues.
- The next phase does not begin without explicit approval.

---

# Phase 0: Repository Inspection and Project Setup

## Objective

Establish a verified Laravel 12 and Vue 3 workspace and confirm package compatibility before feature implementation.

## Scope

- Repository structure.
- Toolchain and environment.
- Backend/frontend separation.
- Shared development conventions.
- Test and lint setup.
- Authentication infrastructure only, with no functional login/logout/admin CRUD implementation.
- No business module implementation.

## Features to Implement

- Local environment configuration.
- Basic API health and frontend shell.
- Authentication package and session/CSRF infrastructure configuration.
- Naming conventions and folder structure.
- Role/permission package and database infrastructure readiness.
- No public registration flow or test-admin provisioning endpoint.

## Backend Tasks

- Verify PHP, Composer, Node, npm/pnpm, and MySQL versions.
- Create the Laravel application under `backend/`.
- Enable Sanctum infrastructure and API session/CSRF configuration.
- Configure `/api/v1` routing conventions.
- Configure CORS and stateful domains for the local frontend origin.
- Configure API Resources and exception response conventions.
- Install and configure the authorization package if compatibility is confirmed.
- Configure testing database and PHPUnit/Pest.
- Add Form Request, Policy, and resource conventions.
- Create framework infrastructure migrations only; do not create authorization package role/permission migrations in Phase 0.
- Do not implement login, admin CRUD, role assignment, or seeded functional RBAC records in Phase 0.

## Frontend Tasks

- Create the Vue 3 TypeScript Vite application under `frontend/`.
- Add Vue Router and Pinia.
- Add Tailwind and PrimeVue.
- Create a minimal app shell and route map.
- Configure API base URL and authenticated request credentials.
- Add global error, loading, toast, and confirmation patterns.
- Configure ESLint and type checking.
- Prepare an auth store/route guard architecture without implementing the functional login screen or admin screens.

## Database Migrations and Relationships

- Initial framework migrations.
- Sanctum-related framework migrations only if required by the selected setup.
- No authorization package role/permission migrations.
- The authorization package may be installed and configured for compatibility, but all role/permission table migrations are deferred to Phase 1.
- No business-module migrations yet.

## API Endpoints

- Health endpoint.
- `/sanctum/csrf-cookie` infrastructure endpoint.
- No authentication mutation endpoints in Phase 0.

## Validation and Authorization

- API/session middleware infrastructure.
- CSRF and cookie configuration.
- Rate-limiter infrastructure may be configured.
- No public registration.
- No functional authentication endpoint or protected business route.

## Dependencies

- None.
- Package versions must be resolved before later module work.

## Testing Requirements

- Backend smoke test.
- Frontend build and type-check.
- Clean database migration test.
- Sanctum CSRF/session configuration smoke test.
- Authorization package migration/cache smoke test.
- No login/logout test is required as functional implementation belongs to Phase 1.

## Acceptance Criteria

- Both applications start successfully.
- Frontend can request the configured CSRF/session infrastructure.
- Test databases run from clean migrations.
- Package versions and compatibility are recorded.
- Authentication infrastructure is ready but login/logout/admin CRUD are not implemented.
- No business module or public registration code is created.

## Files or Folders Expected

- `backend/`
- `frontend/`
- `PROJECT_REQUIREMENTS.md`
- `DEVELOPMENT_ROADMAP.md`

## Potential Risks

- Laravel 12 package compatibility.
- Node version requirements.
- Cross-origin cookie configuration.
- PrimeVue/Tailwind theme conflicts.
- Package cache configuration in authorization package.

## Completion Checklist

- [x] Toolchain versions recorded.
- [x] Laravel application created.
- [x] Vue application created.
- [x] Sanctum configured.
- [x] Test runner works.
- [x] Frontend build works.
- [x] CSRF/session infrastructure smoke test passes.
- [x] Login/logout/admin implementation completed in Phase 1.
- [x] No business module source was added.

---

# Phase 1: Authentication and Admin Management

## Objective

Create the protected admin shell and the minimum Super Admin/Staff authorization system.

## Scope

- Session login/logout.
- Current admin.
- Admin CRUD.
- Role assignment.
- Activate/deactivate.
- Protected sidebar/navigation.
- Secure first-Super-Admin provisioning.

## Features to Implement

- Login screen.
- Admin layout and sidebar.
- Admin list/search/pagination.
- Create/edit admin forms.
- Status and role filters.
- Activate/deactivate confirmation.
- Route guards and permission-based navigation.
- Secure initial Super Admin creation through a CLI-only Artisan command.

## Backend Tasks

- Add admin status and role relationships.
- Configure role/permission seed data.
- Create Policies for admin actions.
- Implement login and logout endpoints.
- Implement current-admin endpoint.
- Implement admin Resource and list collection.
- Implement `admin:create-super-admin` as an interactive CLI command.
- Require explicit name/email plus a securely collected or protected-secret password.
- Refuse duplicate initial Super Admin creation unless a separately designed administrative rule is approved.
- Never implement public registration or unauthenticated admin creation.
- Prevent final Super Admin removal or deactivation.
- Prevent self-role escalation or deactivation unless explicitly allowed.

## Frontend Tasks

- Add auth Pinia store.
- Add login view.
- Add protected route layout.
- Add admin list and form screens.
- Hide unauthorized controls while continuing backend enforcement.
- Add status/role UI.

## Database Migrations and Relationships

- Implement or run the authorization package migrations responsible for its role/permission schema.
- Add the functional RBAC migrations or package migrations only where not already provided.
- Add users status fields.
- Seed Super Admin and Staff roles and approved initial permissions.
- Create user-role and role-permission relationships.
- Add unique constraints and indexes.
- Do not repeat or create duplicate role/permission tables in Phase 1.

## API Endpoints

- `POST /api/v1/auth/login`
- `POST /api/v1/auth/logout`
- `GET /api/v1/auth/me`
- `GET /api/v1/admins`
- `POST /api/v1/admins`
- `GET /api/v1/admins/{admin}`
- `PUT/PATCH /api/v1/admins/{admin}`
- `POST /api/v1/admins/{admin}/activate`
- `POST /api/v1/admins/{admin}/deactivate`
- `GET /api/v1/admins/roles`

## Validation and Authorization

- Login credential and status checks.
- Unique email/mobile where applicable.
- Password rules.
- Permission checks on each endpoint.
- CSRF/session middleware.

## Dependencies

- Phase 0.
- Super Admin and Staff permissions must be seeded.

## Testing Requirements

- Provisioning succeeds once and creates the active Super Admin/role.
- Provisioning refuses a duplicate when a Super Admin already exists.
- Provisioning is not reachable as an HTTP endpoint.
- Login/logout success and failure.
- Inactive admin rejected.
- Super Admin can manage admins.
- Staff cannot manage admins if denied.
- Final Super Admin protection.
- Duplicate data rejection.
- Route guard behavior.

## Acceptance Criteria

- No public registration route.
- The first Super Admin can be provisioned only through the secure Artisan command.
- Duplicate initial Super Admin provisioning is prevented.
- Protected admin routes return 401/403 correctly.
- Super Admin and Staff can be seeded and assigned.
- Admin activation/deactivation works.
- Sidebar reflects authorization.

## Potential Risks

- Overly broad Staff permissions.
- Permission cache stale after role changes.
- Frontend-only authorization mistaken for security.

## Completion Checklist

- [x] Authentication tests pass.
- [x] RBAC tests pass.
- [x] Admin CRUD UI works.
- [x] Deactivation works.
- [x] Protected routes work.

---

## Follow-ups Found on 2026-12-28

- [x] Edit admin form.
- [x] Admin search, status and role filters, pagination and sorting.
- [x] Confirmation before deactivating.
- [x] Role list for the admin form (`GET /api/v1/roles` replaces `GET /api/v1/admins/roles`).
- [x] Permission-based staff roles: screen and APIs to create roles and choose permissions (`GET/POST/PATCH /api/v1/roles`), Super Admin only.
- [x] Menu and buttons shown according to permissions, not role name. The backend enforces the same permissions.
- [x] Each later phase adds its permissions and the default Staff access to the seeder, without overwriting changes made to roles.
- [x] Password confirmation for sensitive changes.
- [x] Backend tests runnable (`phpunit.xml.dist`).

---

# Phase 2: Dashboard Foundation

## Objective

Create the dashboard shell and database-backed metric services.

## Scope

- Navigation shell.
- Dashboard cards.
- Recent records.
- Low-stock data integration after inventory exists.
- Components may be enabled progressively as their dependent modules become available.

## Features to Implement

- Total customer card.
- Total group card.
- Total order card.
- Total jodi sold card.
- Available stock card.
- Recent customers.
- Recent orders.
- Low-stock alert list.
- Customer/group cards after their modules exist.
- Order/Jodi cards after the order module exists.
- Available-stock/low-stock cards after inventory exists.

## Backend Tasks

- Implement dashboard summary queries.
- Define low-stock threshold query.
- Use query scopes or read services.
- Defer unavailable inventory metrics until inventory migration is complete.
- Return explicit availability and reason metadata when a dependent module/table/field does not yet exist.
- Withhold order count and Jodi totals when order status rules make cancelled-order treatment ambiguous.

## Frontend Tasks

- Add dashboard layout and cards.
- Add tables for recent activity.
- Add loading and empty states.
- Add route-level permission.
- Do not implement hardcoded or placeholder production metrics.

## Database Migrations and Relationships

- No new core migrations.
- Index customer, order, and inventory tables as they are introduced in later phases.

## API Endpoints

- `GET /api/v1/dashboard/summary`
- `GET /api/v1/dashboard/recent-customers`
- `GET /api/v1/dashboard/recent-orders`
- `GET /api/v1/dashboard/low-stock`

## Validation and Authorization

- `dashboard.view` permission.
- Read-only endpoints.

## Dependencies

- Phase 1.
- Phase 3 for customer metrics.
- Phase 6 for order metrics.
- Phase 7 for inventory metrics.

## Testing Requirements

- Summary values use test database records.
- Low-stock boundary test: threshold equals quantity.
- No placeholder or hardcoded figures.

## Acceptance Criteria

- Cards show only database values.
- Unavailable components may be withheld until their module exists, but are not silently treated as zero with fake values.
- Final customer, group, order, Jodi, stock, and low-stock metrics are database-derived.
- All dashboard entries support empty/loading/error states.

## Potential Risks

- N+1 queries.
- Dashboards running expensive scans.
- Metrics with ambiguous cancelled statuses.

## Completion Checklist

- [x] Dashboard shell complete.
- [x] Summary endpoint tested.
- [x] Available metric definitions and unresolved order-status handling are explicit.
- [x] Low-stock integration endpoint and threshold behavior tested; it becomes data-backed when inventory exists.

---

# Phase 3: Customer Management

## Objective

Implement reusable customer profiles and mobile/name/ID lookup.

## Scope

- Customer CRUD.
- Mobile duplicate prevention.
- Profile view and histories.
- Foundation for later measurement and order modules.

## Prerequisites (shared UI, not yet in the code)

- Shared admin layout with sidebar, used by every protected page.
- Toast messages, confirmation dialog and common API error display.
- Shared pagination, filter and sortable table components.

## Features

- Reactivate a deactivated customer, keeping the same ID and history.
- Sort the customer list.
- 10-digit Indian mobile number validation and normalization.
- Create/edit customer.
- Search and filters.
- Customer detail.
- Purchase history placeholder or actual integration in later phase.
- Measurement history placeholder or actual integration in Phase 5.
- Group information placeholder or actual integration in Phase 4.

## Backend Tasks

- Create customer migration/model/factory.
- Normalize mobile number according to approved rule.
- Add unique constraints.
- Implement lookup endpoint.
- Add Resources and Form Requests.
- Implement deactivation as the normal customer offboarding behavior.
- Add hard deletion only for a customer with no dependent orders or measurements, after explicit authorization and a separate confirmation rule.
- Prevent accidental deletion through foreign-key/dependency checks.
- Implement `DELETE /api/v1/customers/{customer}` as deactivation, not physical deletion.
- Handle hard deletion only through a separate privileged service/action or administrative command with explicit authorization and dependency checks.

## Frontend Tasks

- Customer list/detail/create/edit views.
- Mobile lookup used by order entry.
- Shared search/filter/pagination components.
- Duplicate error rendering.
- Separate "Deactivate" and "Delete" confirmations; deletion confirmation must explain dependent-history restrictions.

## Database Migrations and Relationships

- `customers`.
- Customer unique mobile constraint.
- Optional alternate mobile.
- Index name and public customer ID.
- Customer timestamps and audit fields.

## API Endpoints

- `GET /api/v1/customers`
- `GET /api/v1/customers/{customer}`
- `POST /api/v1/customers`
- `PATCH /api/v1/customers/{customer}`
- `DELETE /api/v1/customers/{customer}` - deactivates the customer; never hard-deletes
- `GET /api/v1/customers/lookup?mobile=...`
- `POST /api/v1/customers/{customer}/reactivate`

## Validation and Authorization

- Customer view/create/update/delete permissions.
- Mobile format, required name/address, duplicate lookup.
- Public customer ID uniqueness.
- Deactivation permission for DELETE.
- Hard deletion requires a separate permission/action, confirmation, and zero historical dependencies.

## Dependencies

- Phase 1.
- Mobile format: 10-digit Indian numbers.
- Permission-based roles (Phase 1 follow-ups).

## Testing Requirements

- Duplicate mobile rejection.
- Normalized lookup.
- Search by name/mobile/customer ID.
- Pagination.
- Unauthorized access.
- Customer deactivation behavior.
- DELETE performs deactivation and preserves customer history.
- Hard deletion is rejected when dependent records exist.
- Reactivation preserves ID and history.
- Mobile numbers that are not valid 10-digit Indian numbers are rejected.
- Sensitive mutations are rate limited.
- Admin actions record who did them and when.

## Acceptance Criteria

- Existing customer is identified before a profile is created.
- No purchase quantity is stored on customer.
- Customer detail is reusable across orders.
- Customers with historical orders or measurements are deactivated rather than deleted.

## Potential Risks

- Multiple mobile formats.
- Soft delete/historical references.
- Customer ID generation concurrency.

## Completion Checklist

- [x] Shared layout and UI patterns complete.
- [x] Reactivation works.
- [x] Customer migration complete.
- [x] CRUD and lookup work.
- [x] Duplicate prevention tested.
- [x] Profile view complete.

Hard deletion is not implemented: it needs separate approval. Purchase, measurement and group sections on the profile are filled by Phases 4 to 6.

---

# Phase 4: Group Management

## Objective

Manage organisation groups and customer membership.

## Scope

- Group CRUD.
- Membership attach/detach.
- Group customer list and count.
- Group purchase history foundation.

## Features

- Group list/detail/create/edit.
- Unique group code.
- Search by group.
- Attach existing customers.
- Detach customers.
- Display customer count and member search.
- Group purchase history after Phase 6.

## Backend Tasks

- Create group and membership migrations.
- Add unique code constraint.
- Implement pivot attach/detach with authorization.
- Prevent duplicate membership.
- Add group-scoped queries.

## Frontend Tasks

- Group screens.
- Customer picker.
- Membership table.
- Confirmation dialogs.

## Database Migrations and Relationships

- `groups`.
- `customer_group` pivot.
- Group status and contact fields.
- Unique group code.

## API Endpoints

- `GET /api/v1/groups`
- `GET /api/v1/groups/{group}`
- `POST /api/v1/groups`
- `PATCH /api/v1/groups/{group}`
- `DELETE /api/v1/groups/{group}`
- `POST /api/v1/groups/{group}/customers`
- `DELETE /api/v1/groups/{group}/customers/{customer}`
- `GET /api/v1/groups/{group}/customers`

## Validation and Authorization

- Group view/create/update/delete permissions.
- Attach/detach permissions.
- Duplicate code/membership validation.

## Dependencies

- Phase 3.
- Open group cardinality decision.

## Testing Requirements

- Many-to-many membership behavior.
- Duplicate attach prevented.
- Detach leaves customer profile intact.
- Group customer count.

## Acceptance Criteria

- No customer record is duplicated.
- Group membership can be updated independently of customer/profile updates.

## Potential Risks

- Cardinality assumption.
- Orphaned membership or deleted customer behavior.

## Completion Checklist

- [x] Group CRUD complete.
- [x] Membership tested.
- [x] Group customer view complete.

Deleting a group deactivates it and keeps its members. Purchase history is added after Phase 6.

---

# Phase 5: Measurement Management

## Objective

Implement flexible, historical customer measurements without inventing measurement fields.

## Scope

- Configurable measurement field definitions.
- Customer measurement records.
- Measurement history.
- Order snapshot support.

## Features

- Seeder with the provisional shirt and pant fields.
- Main Measurements page listing records across customers, with search and sorting.
- Measurement field management under Settings (Proposed).
- Create measurement record.
- Edit/view previous records according to policy.
- Record date and notes.

## Backend Tasks

- Create measurement field/record/value migrations.
- Implement typed validation service.
- Add field type/unit support.
- Implement record snapshot resource.
- Field definition updates must create or alter future/current records only and must not mutate snapshots.

## Frontend Tasks

- Dynamic measurement form renderer.
- Measurement record list/detail.
- Field unit display.
- Value validation by field type.
- Historical measurement view.

## Database Migrations and Relationships

- `measurement_fields`.
- `measurement_records`.
- `measurement_values`.
- Customer and field foreign keys.

## API Endpoints

- `GET /api/v1/measurements`
- `GET /api/v1/customers/{customer}/measurements`
- `POST /api/v1/customers/{customer}/measurements`
- `GET /api/v1/measurements/{measurement}`
- `PATCH /api/v1/measurements/{measurement}`
- `GET /api/v1/measurement-fields`
- `POST/PATCH/DELETE /api/v1/measurement-fields` only if field administration is approved

## Validation and Authorization

- Measurement view/create/update permissions.
- Field code/type/unit validation.
- Required field validation.

## Dependencies

- Phase 3.
- Provisional fields until the business supplies the final list.

## Testing Requirements

- Dynamic field validation.
- Multiple records per customer.
- Unsupported types rejected.

## Acceptance Criteria

- Only the provisional or business-supplied fields exist.
- Measurement history remains traceable.

## Potential Risks

- JSON versus normalized tradeoff.
- Field definitions changed after snapshots.
- Editing semantics and auditability.

## Completion Checklist

- [x] Flexible schema implemented.
- [x] History tested.
- [x] Field seeder complete.

Phase 6 must call `MeasurementRecord::markUsed()` when an order takes a measurement, and copy it into the order snapshot.

---

# Phase 6: Sales and Order Management

## Objective

Implement customer/group purchase history and payment status tracking.

## Scope

- Order CRUD.
- Jodi and amount fields.
- Optional group and measurement snapshot.
- Payment status calculation or ledger.
- Customer/group history.
- Extensible order-item architecture for future clothing types.

## Features

- Create order for existing customer.
- Optional group selection.
- Jodi quantity.
- Total, paid, remaining amounts.
- Record advance, partial and final payments (entry only, no payment processing).
- Order statuses: received, completed, delivered, cancelled.
- Cancellation by client or shop, with reason.
- On cancelling a paid order, ask whether the money was returned; if yes, record a refund entry.
- Mark an order as delivered, with a warning if a balance is due.
- Order search, filters and sorting.
- Status and notes.
- Order detail/edit.
- Customer and group purchase history.

## Backend Tasks

- Create order migration/model/factory.
- Generate unique order number safely.
- Implement payment-status domain logic after rules are approved.
- Attach measurement snapshot; store field code, label, value, unit and data type.
- Prevent snapshot changes, and never read history from live field definitions.
- Implement status transitions, delivery and cancellation.
- Add payment entries and voiding; calculate paid, remaining and payment status.
- Prevent inventory side effects.
- Implement customer/group history queries.

## Frontend Tasks

- Order list/detail/create/edit.
- Customer lookup.
- Optional group selection.
- Payment fields/status.
- Measurement selection.
- Totals and validation.
- If confirmed later, order items can be added through the existing order header relationships without manufacturing or stock-consumption logic.

## Database Migrations and Relationships

- `orders`.
- `order_items` for future or approved clothing type/line support.
- Order header jodi/amount fields remain unless the confirmed item model supersedes or supplements them.
- `payments`.
- `order_measurement_snapshots` and `order_measurement_values` (moved from Phase 5).
- Expected delivery date, delivery and cancellation fields on orders.
- Customer and optional group foreign keys.
- Order measurement snapshot relationships.
- Decimal and integer precision rules.
- Unique order number.

## API Endpoints

- `GET /api/v1/orders`
- `GET /api/v1/orders/{order}`
- `POST /api/v1/orders`
- `PATCH /api/v1/orders/{order}`
- `POST /api/v1/orders/{order}/payments`
- `POST /api/v1/orders/{order}/payments/{payment}/void`
- `POST /api/v1/orders/{order}/complete`
- `POST /api/v1/orders/{order}/deliver`
- `POST /api/v1/orders/{order}/cancel` (orders are cancelled, never deleted)
- `GET /api/v1/customers/{customer}/orders`
- `GET /api/v1/groups/{group}/orders`

## Validation and Authorization

- Order view/create/update permissions.
- Customer existence.
- Jodi validity.
- Amount and remaining consistency.
- Status transitions.
- No inventory deduction.

## Dependencies

- Phase 3.
- Phase 4.
- Phase 5.
- Approval of the proposed payment, status and cancellation rules; line-item rules.

## Testing Requirements

- Order and unique number generation.
- Customer/group history.
- Advance and partial payments; overpayment rejected; voided entries excluded.
- Cancellation and delivery.
- Cancellation with money returned and with money kept; refund cannot exceed the amount paid.
- Editing a current measurement, or a field definition, leaves order snapshots unchanged.
- Snapshot use.
- Status transitions.
- Unauthorized edits.
- Confirm no inventory movement is created.

## Acceptance Criteria

- Orders use existing customer/group records.
- Jodi and payment values are consistent.
- Historical measurement snapshot is preserved.
- No manufacturing or stock deduction logic is invented.

## Potential Risks

- Ambiguous payment, refund, tax, and cancellation rules.
- Financial decimal precision.
- Editing settled orders.

## Completion Checklist

- [x] Order CRUD complete.
- [x] Payment/status rules tested.
- [x] Delivery and cancellation work.
- [x] Snapshot behavior tested.
- [x] Customer/group histories complete.
- [x] No inventory side effects.

Orders are built from items (garment, quantity, price, measurement) in place of a jodi count. See PROJECT_REQUIREMENTS.md section 14A.

---

# Phase 7: Inventory and Stock Management

## Objective

Implement auditable inventory items and stock movements with transactional balances.

## Scope

- Inventory CRUD.
- Categories.
- Stock-in/out/adjustment.
- Movement history.
- Low-stock alerts.

## Features

- Inventory item list/detail/create/edit.
- Category and unit support.
- Minimum stock threshold.
- Item status.
- Stock movement form.
- Immutable movement history.
- Low-stock alert.

## Backend Tasks

- Create item/category/movement migrations.
- Configure per-item decimal precision.
- Implement transactional movement service.
- Lock item row before update.
- Generate movement reference and audit fields.
- Implement adjustment movements as explicit increase/decrease corrections with mandatory reason/reference.
- Add a required correction linkage/reference to movements that reverse or correct an earlier posting.
- Never expose an endpoint that updates or deletes an existing movement.
- Implement reconciliation command only if needed after ledger design approval.
- Exclude order integration until consumption rules are approved.

## Frontend Tasks

- Inventory item screens.
- Unit-aware quantity inputs.
- Stock movement dialog.
- Movement history table.
- Low-stock filter.
- Settings page with the negative-stock option and role management (Super Admin only).

## Database Migrations and Relationships

- `inventory_categories`.
- `inventory_items`.
- `inventory_movements`.
- Item-category and movement-user relationships.
- Balance-after field.
- `settings` storage for the negative-stock option.

## API Endpoints

- `GET /api/v1/inventory-items`
- `GET /api/v1/inventory-items/{item}`
- `POST /api/v1/inventory-items`
- `PATCH /api/v1/inventory-items/{item}`
- `DELETE /api/v1/inventory-items/{item}`
- `POST /api/v1/inventory-items/{item}/stock-in`
- `POST /api/v1/inventory-items/{item}/stock-out`
- `POST /api/v1/inventory-items/{item}/adjust`
- `GET /api/v1/inventory-items/{item}/movements`
- `GET /api/v1/inventory/low-stock`
- `GET /api/v1/settings` and `PATCH /api/v1/settings`

## Validation and Authorization

- Separate stock-in, stock-out, and adjustment permissions.
- Positive quantity validation.
- Unit validation.
- Negative stock blocked by default; if enabled, Super Admin only with a reason.
- Items below zero highlighted.
- Movement reason/reference.
- Transaction/row lock.

## Dependencies

- Phase 1.
- Phase 2 dashboard low-stock data.
- Inventory unit rules and approval of the negative-stock proposal.

## Testing Requirements

- Stock-in increases balance.
- Stock-out decreases balance.
- Adjustment behavior.
- Insufficient stock rejection or approved negative behavior.
- Ledger and balance-after consistency.
- Concurrent stock update test.
- Movement audit user.
- Movement immutability.
- Correction creates a new movement and leaves the original unchanged.

## Acceptance Criteria

- Every quantity change creates an immutable movement.
- Balance and movement ledger remain synchronized.
- No order automatically changes stock.
- Dashboard low-stock calculation is database-derived.

## Potential Risks

- Decimal precision mismatch.
- Concurrent updates.
- Balance cache divergence.
- Unit conversion assumptions.

## Completion Checklist

- [x] Inventory CRUD complete.
- [x] Movements transactional.
- [x] Low-stock alerts complete.
- [x] Concurrency tests pass.

Simultaneous withdrawals were checked by hand with parallel processes; the automated tests do not cover it.

---

# Phase 8: Integration, Security, Testing, and UI Polishing

## Objective

Validate the complete system and remove cross-module defects.

## Scope

- End-to-end flows.
- Security review.
- Performance.
- UI consistency.
- Operational configuration.
- Documentation updates.

## Features to Integrate

- Dashboard customer, group, order, jodi, and inventory values.
- Customer profile order and measurement history.
- Group customer and order views.
- Shared UI states and notifications.
- Search/filter/pagination consistency.

## Backend Tasks

- Remove N+1 and excessive queries.
- Add indexes and query result limits.
- Complete Policies and permission tests.
- Add audit fields.
- Verify rate limits, audit data for admin actions and password confirmation for sensitive changes.
- Verify CORS, CSRF, session, and secure cookie settings.
- Verify API 401/403/404/422/409 conventions.
- Review dependency and framework updates.
- Ensure no future/export features leak into scope.

## Frontend Tasks

- Audit responsive layouts.
- Verify the Settings page and all main menu items.
- Verify list sorting.
- Audit keyboard and screen-reader basics.
- Add route loading and empty states.
- Verify confirmation dialogs.
- Verify one common API error renderer.
- Remove debug routes and mock data.

## Database Migrations and Relationships

- Add indexes based on measured query plans.
- Verify foreign keys and unique constraints.
- Add no speculative tables for future modules.

## API Endpoints

- Run contract consistency pass across all `/api/v1` endpoints.
- Verify all endpoints are protected or explicitly public.
- Verify Resources do not expose secrets.

## Validation and Authorization

- Full role matrix test.
- IDOR/BOLA test.
- Duplicate and conflict tests.
- Login rate-limit test.
- Confirmation for destructive UI actions.

## Dependencies

- Completion and approval of Phases 0-7.

## Testing Requirements

- Full backend suite.
- Frontend type-check and build.
- Critical end-to-end flows.
- Clean migration from zero.
- Test seeders/fixtures.
- Security/authorization review.
- Smoke test against production-like MySQL.

## Acceptance Criteria

- All confirmed acceptance criteria pass.
- Open confirmed business questions have not remained silently assumed.
- Known issues are documented.
- One complete customer-to-order-to-history flow works.
- No automatic inventory deduction exists.
- Dashboard metrics are database-derived.
- System is ready for approval before any future phase.

## Potential Risks

- Scope creep.
- Security gaps across newly integrated screens.
- Unverified package compatibility.
- Performance under larger datasets.

## Completion Checklist

- [x] Full tests pass.
- [x] Build passes.
- [x] Security review complete.
- [x] UI flows consistent.
- [x] Known issues reported.
- [x] Future features excluded.

The security review was done by the development side, with automated checks of every route. It is not an independent audit. No indexes were added beyond those on keys and filtered columns, because speed has not been measured with real data.

## To do after all phases

- [x] PDF invoice for each order, with shop details from Settings.
- [ ] Send the invoice by SMS: choose a provider, complete DLT registration, and add an expiring link the customer can open without signing in.

Start only after Phase 8, with separate approval.

### Theme

- [x] Minimalist base theme, with colours, font and corner sizes in `frontend/src/assets/main.css`.
- [x] Add a logo, colour themes and a redesigned layout. Theme values are in `frontend/src/assets/main.css`, logo files in `frontend/public/brand/`.
- [ ] Adjust colours, font, logo and layout to the shop's requirements.
- [ ] Decide whether to remove the unused PrimeVue packages. The app no longer loads them.

### Order progress tracking

- [ ] Confirm the real stages with the shop.
- [x] Track each order through: received -> cutting -> stitching -> completed -> delivered.
- [ ] Decide whether to add a trial fitting and alterations step between stitching and completed. Many tailors have one.
- [ ] Decide whether finishing and ironing needs its own step.
- [x] Record who moved each stage and when.
- [ ] Decide whether progress is per order or per garment, for orders with several jodi.
- [ ] Show progress on the order, and filter the order list by stage.

Phase 6 already uses `received`, `completed`, `delivered` and `cancelled`, so the new stages fit between them without changing existing orders.

## 7. API Response Standards

All resources use:

- Consistent snake_case or a documented camelCase data contract.
- `data` for single resources.
- Paginated `data` plus Laravel pagination metadata for lists.
- Field-keyed validation under `errors`.
- Error `message` and stable `code` where useful.
- No internal stack traces or SQL details in responses.

## 8. Repository and Folder Targets

Proposed structure:

```text
backend/
  app/
    Http/
      Controllers/Api/V1/
      Requests/
      Resources/
    Models/
    Policies/
    Services/
  database/
    migrations/
    factories/
    seeders/
  routes/
  tests/
    Feature/
    Unit/

frontend/
  src/
    app/
    components/
    composables/
    features/
      auth/
      dashboard/
      customers/
      groups/
      measurements/
      orders/
      inventory/
      admins/
      settings/
    layouts/
    router/
    stores/
    types/
    utils/
```

This structure may be refined during Phase 0, but module boundaries and separation of concerns should remain.
