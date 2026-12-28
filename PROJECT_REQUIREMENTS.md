# PROJECT_REQUIREMENTS.md

## Document Status

- **Document purpose:** Single source of truth for the initial Skumar-Tailor admin system.
- **Repository state:** `backend/` (Laravel) and `frontend/` (Vue) hold the application. Progress is in DEVELOPMENT_ROADMAP.md.
- **Authority:** This document records confirmed requests separately from recommendations and open decisions. It does not authorize implementation.
- **Prepared:** 2026-12-27

## 1. Project Overview

Skumar-Tailor is an internal web-based customer, clothing measurement, sales, and inventory management system for a clothing/uniform business. The first deliverable is a professional responsive admin panel. A separate mobile application is excluded; APIs must nevertheless be structured for future mobile clients.

The system must replace or support manual shop workflows involving:

- Customer identification and creation.
- Customer clothing measurements.
- Customer organisation/group membership.
- Jodi sales and balance tracking.
- Inventory quantities and stock movements.
- Internal administrator access.

## 2. Business Background

The shop receives customers who purchase clothing or uniforms. The shop identifies customers primarily by mobile number, records customer details and measurements, and may associate the customer with an organisation such as a petrol pump or another company.

A customer is a reusable profile across purchases. Jodi quantities and order information must not be duplicated into the customer record. A customer may have many orders and many historical measurement records.

## 3. Confirmed Business Workflow

1. A customer visits the shop.
2. Staff asks for the customer's mobile number.
3. The system searches for an existing customer.
4. If found, staff uses the existing profile.
5. If not found, staff creates a unique customer profile.
6. Staff records personal details and optional notes.
7. Staff records the customer's clothing measurements.
8. Staff records the number of jodi purchased.
9. Staff optionally assigns the customer to an organisation/group.
10. Staff creates and updates an order with amount and payment information.
11. Inventory staff separately records stock-in, stock-out, and adjustments when approved rules exist.

This workflow is confirmed only at process level. Data formats, payment rules, and organisation membership cardinality are open where noted.

## 4. Technical Stack

### 4.1 Proposed Backend

- Laravel 12
- PHP
- MySQL
- Laravel REST API
- Laravel Sanctum for cookie-based SPA authentication
- Laravel Policies and Gates
- Form Request classes for validation
- API Resources for JSON transformation
- PHPUnit or Pest for automated tests

### 4.2 Proposed Frontend

- Vue 3
- Composition API
- TypeScript
- Vite
- Vue Router
- Pinia
- Tailwind CSS
- PrimeVue
- Axios or the browser Fetch API

### 4.3 Architecture

- Separate `backend/` Laravel application and `frontend/` Vue application.
- REST/JSON communication.
- CSRF-protected Sanctum cookie authentication for the first-party SPA.
- Sanctum personal access tokens reserved for future explicit API/mobile use.
- Role and permission checks enforced in backend authorization, with frontend checks only for navigation and presentation.
- Resource-oriented `/api/v1` endpoints.
- No Filament or Blade-based admin pages.
- Reusable frontend components and composables.
- Database transactions and row locks for stock movements and order totals.

## 5. Technical Research and Decisions

### 5.1 Laravel 12 and Vue 3

**Decision:** Use Laravel 12 for the initial implementation because it is the stack specified by the project owner.

**Reason:** Laravel 12 provides REST API support, Sanctum, Form Requests, Policies, API Resources, migrations, queues, and testing conventions needed by the system.

**Risk:** Laravel's official documentation currently identifies Laravel 13 as the latest version and retains Laravel 12 as the previous major version. Package, PHP, and Node version requirements must be pinned and verified during setup.

**Alternative:** Upgrade to Laravel 13 in a deliberate later project decision if Laravel 12 support or package constraints become unsuitable.

### 5.2 Authentication

**Decision:** Use Sanctum SPA cookie authentication for the Vue admin.

**Reason:** Official Sanctum documentation recommends cookie/session authentication for first-party SPAs. It provides CSRF protection and avoids storing bearer tokens in browser JavaScript state.

**Configuration:**

- `/sanctum/csrf-cookie` bootstraps the session.
- Login and logout are state-changing authentication endpoints.
- API routes use `auth:sanctum`.
- Sanctum stateful domains, CORS, credentials, and the session cookie are configured consistently for local and deployed origins.
- No public registration route or registration UI is exposed.
- Personal access tokens are not the initial SPA mechanism.

**Initial Super Admin provisioning:**

- A secure Artisan command will create the first Super Admin.
- The command must require explicit command-line credentials or environment variables and must not accept a public web request.
- Before creation, the command must check whether a Super Admin already exists.
- If a Super Admin exists, the command must refuse by default and must not silently create or reassign duplicates.
- A documented force or reset option is not approved for initial implementation; any later privileged reset mechanism must require a separate authorization and audit decision.
- Recommended command shape: `php artisan admin:create-super-admin --name="..." --email="..."`, with the password collected securely through an interactive hidden prompt or supplied only through a protected deployment secret mechanism.
- The command must hash the password, assign the Super Admin role, set the admin active, and return a success or explicit conflict result.
- No public registration endpoint, public self-signup, or unauthenticated account creation endpoint exists.

**Alternatives:** Sanctum bearer tokens for future mobile clients; Passport only if OAuth grant flows are explicitly required. Passport is not recommended for this initial system.

**Risks:** Incorrect cookie, domain, CORS, or CSRF configuration can create difficult cross-origin failures. Deployment must use HTTPS and appropriate cookie security settings.

### 5.3 Roles and Permissions

**Decision:** Use Laravel Policies and Gates with a maintained RBAC package such as Spatie Laravel Permission.

**Reason:** Roles alone are coarse; permission strings allow future Staff role variants without changing policy code. Super Admin, Staff, and future roles can be administered centrally. Laravel Policy methods remain the natural place to express model authorization.

**Recommendation:** The package should use standard roles and permissions records, direct and role-assigned permissions, and package caching. Policies should call named permissions or central Gate definitions.

**Minimum roles:** Super Admin and Staff.

**Migration responsibility:** Phase 0 may install and configure an authorization package only for infrastructure compatibility, and may publish non-migrating configuration files, but it must not create or execute authorization table migrations. Phase 1 owns the roles, permissions, role-permission, and user-role migration responsibility, including the initial Super Admin role, permissions, and package migrations needed for the selected RBAC implementation.

**Minimum permission groups:**

- Customers: view, create, update, delete.
- Groups: view, create, update, delete, attach customer, detach customer.
- Measurements: view, create, update.
- Orders: view, create, update.
- Inventory: view, create, update, stock-in, stock-out, adjust.
- Admins: view, create, update, activate/deactivate.
- Settings: view, update.
- Dashboard: view.

Exact Staff permissions remain configurable and must be approved before implementation.

**Alternative:** Native `roles` and `role_permissions` tables with Laravel Policies. This avoids a third-party dependency but recreates package caching and permission-admin features.

**Risk:** Frontend route guards can improve UX but are never an authorization boundary.

### 5.4 Vue 3 Architecture

**Decision:** Use the official Vite scaffold, Vue 3 Composition API and `<script setup>`, Vue Router 4, and Pinia Setup or Option Stores consistently.

**Reason:** Official Vue tooling supports TypeScript and Composition API, and Vue Router/Pinia are the official integration points for routing and state.

**Frontend structure:** 

- `src/app` for application bootstrap and providers.
- `src/router` for routes and navigation guards.
- `src/layouts` for admin layout.
- `src/components` for reusable UI.
- `src/features/<module>` for module screens and APIs.
- `src/stores` for shared application state.
- `src/composables` for reusable behavior.
- `src/types` for shared API contracts.
- `src/utils` for formatting and small utilities.

**Risks:** Mixed architecture styles reduce maintainability. Prefer Pinia Setup Stores and module-owned API clients without putting server data into unnecessary global stores.

### 5.5 PrimeVue and Tailwind

**Decision:** Use Tailwind for layout and utility styling and PrimeVue for complex reusable controls.

**Reason:** This combines Tailwind's responsive styling with PrimeVue components such as DataTable, dialogs, menus, date fields, dropdowns, and toasts.

**Risk:** PrimeVue themes, Tailwind reset styles, and PrimeVue overlay styles can conflict. A theme preset and global CSS reset must be reviewed before building many screens.

**Required verification during Phase 0:** install the exact compatible Vue, PrimeVue, Vite, and Tailwind versions and run a smoke build. Any incompatible package must be reported before implementation.

### 5.6 API Versioning and Responses

**Decision:** Prefix endpoints with `/api/v1`.

**Conventions:**

- Laravel API Resources and Resource Collections.
- Paginated list responses use Laravel pagination metadata.
- `200 OK` for successful reads and updates.
- `201 Created` for resource creation.
- `204 No Content` only where an empty response is intentional.
- `422` for validation errors, with field-keyed error details.
- `401` for unauthenticated requests.
- `403` for authenticated but unauthorized requests.
- `404` for missing resources.
- `409` for conflicting operations such as duplicate mobile numbers or stock/version conflicts.
- Correlation or request IDs may be added for logging.

**Risk:** Raw Eloquent serialization may expose fields unintentionally. API Resources are mandatory for public response shapes.

### 5.7 Database Design

**Decision:** Use MySQL InnoDB tables with foreign keys, timestamps, soft deletes only where audit/history requirements justify them, unique constraints, and indexes for lookup and pagination fields.

**Core entities:**

| Entity | Purpose |
|---|---|
| `users` | Admin accounts and authentication |
| `roles` / `permissions` | Authorization metadata |
| `customers` | Reusable customer profiles |
| `groups` | Organisations/companies |
| `customer_group` | Customer-group membership |
| `measurement_records` | A dated snapshot container for a customer's measurements |
| `measurement_fields` | Configurable measurement schema |
| `measurement_values` | Stored values for a measurement record |
| `orders` | Customer purchase header |
| `order_measurements` | Snapshot association copied at order creation |
| `payments` | Optional payment history if split payments are added |
| `inventory_items` | Stock item master |
| `inventory_categories` | Optional item categorization |
| `inventory_movements` | Immutable stock transactions |

**Important relationships:**

- Customer `1:N` orders.
- Customer `1:N` measurement records.
- Customer/group membership is many-to-many (confirmed, section 14A).
- Order `N:1` customer.
- Order `N:1` optional group.
- Order `1:N` payments if payment history is implemented.
- Inventory item `1:N` stock movements.
- Movement `N:1` admin/responsible user.
- Historical order measurements use a snapshot of values, not a live reference to the customer's latest record.

### 5.8 Measurements

**Decision:** Do not hard-code measurement fields. Use a versioned/extensible normalized structure:

- `measurement_fields` stores field code, display label, data type, unit, required status, display order, active status, and version.
- `measurement_records` stores customer, measurement date, notes, creator, and lifecycle.
- `measurement_values` stores the field definition reference and typed value data.

**Snapshot design:** Order creation stores an order-specific copy of the selected measurement record as an immutable snapshot. Each snapshot value must preserve:

- field code;
- field label;
- value;
- unit; and
- data type.

The snapshot must not rely on a live `measurement_fields`, `measurement_records`, or `measurement_values` row for display or historical accuracy.

Changing a field label, code, unit, data type, required status, display order, or active status must not change existing order snapshots. Measurement field changes apply only to future/current measurement entry after any approved versioning policy. Historical snapshots remain point-in-time business records.

The order snapshot may be represented by `order_measurement_snapshots` and `order_measurement_values`, or an equivalent normalized structure. JSON is allowed only if the five immutable fields are stored atomically and remain auditable; normalized snapshot values are preferred for reporting.

**Alternatives:** A JSON column on each measurement record is simpler, but weakens field validation, querying, reporting, and unit consistency. A strict fixed schema is only suitable after final clothing field names are approved.

**Risks:** Overengineering unknown fields versus too little flexibility. The recommended design separates field definitions from values and preserves a snapshot.

### 5.9 Inventory

**Decision:** Use an append-only movement ledger in MySQL InnoDB and an intentionally denormalized `available_quantity` on each inventory item for fast dashboard reads.

**Movement types:** `stock_in`, `stock_out`, `adjustment_in`, `adjustment_out`.

**Movement record fields:** inventory item, type, signed or absolute quantity plus direction, unit, date/time, reason, optional reference, responsible admin, and balance-after quantity.

**Transaction model:**

- Validate item and quantity.
- Lock the inventory item row.
- Recalculate or apply the movement balance.
- Insert movement and update available quantity atomically.
- Reject negative stock unless an approved "allow negative" setting exists.
- Make movements immutable; correction is a new reversing or adjustment movement.

**Adjustment behavior:**

- Stock-in, stock-out, and adjustment are separate movement operations.
- Stock-in increases available quantity.
- Stock-out decreases available quantity and is rejected or handled according to the approved negative-stock policy.
- Adjustment reconciles the item to a verified physical or administrative quantity and records an increase or decrease delta.
- Every adjustment requires a reason/reference and responsible admin.
- Movements are append-only. No movement may be silently edited or deleted.
- Corrections must create a new reversing or adjustment movement that identifies the original movement and explains the change.
- The original movement and correction movement remain together in history.
- UI labels must distinguish "Adjust balance" from "Edit previous movement".

**No automatic order deductions:** Until the business supplies garment-to-inventory consumption rules, order creation must not change stock.

**Risks:** A cache/ledger mismatch can occur if updates are not transactional. Reconciliation reports or a rebuild command may later compare ledger balances against the item cache.

### 5.10 Testing and Security

**Minimum testing:** Feature tests for authorization and API behavior, database transaction tests for stock movements, model/unit tests for calculation or snapshot helpers, and Vue component/unit tests for reusable form and table behavior.

**Security controls:**

- CSRF protection for cookie-authenticated SPA requests.
- Rate limiting on login and sensitive endpoints.
- Password hashing and password confirmation for sensitive changes.
- Server-side validation in every mutation.
- Unique constraints in addition to application validation.
- Policies on all protected resource actions.
- No direct object access by manipulating IDs.
- Parameterized Eloquent queries.
- Escaping in all frontend rendering.
- Secure cookie configuration, secrets outside source control, and HTTPS in production.
- Audit fields for creator/updater and stock movement responsible user.
- Confirmation dialogs for destructive or financially significant actions.
- Logs that avoid passwords and sensitive fields.

### 5.11 Development and Testing Workflow

- Start with migrations and factories.
- Develop backend resource endpoints with feature tests.
- Develop frontend module screens against stable API response shapes.
- Run targeted tests during each phase.
- Run full backend and frontend test/build commands before each phase completion.
- Do not implement future features solely as a shortcut for current requirements.
- Review official docs after package installation rather than assuming package compatibility.

## 6. System Modules

## 6.1 Authentication and Admin Management

**Confirmed requirements:**

- Admin login.
- No public registration or signup.
- Super Admin can create admins.
- Admin CRUD.
- Activate/deactivate admins.
- Super Admin and Staff minimum roles.
- Authorization for every protected operation.

**Proposed behavior:**

- Staff cannot activate/deactivate themselves or elevate their own role.
- Super Admin is protected from accidental last-super-admin removal/deactivation.
- Password reset is only future implementation if business needs it; no public reset workflow is initially assumed.
- Admin list supports search, pagination, status filters, and role filters.

## 6.2 Dashboard

**Required figures:**

- Total customers.
- Total groups.
- Total orders.
- Total jodi sold.
- Available stock.
- Recent customers.
- Recent orders.
- Low-stock alerts.

**Progressive implementation:** Dashboard components may be implemented as their dependent modules become available. The layout and foundation may be created early, then customer, group, order, Jodi, and stock cards or lists may be enabled after their source modules exist. Intermediate development placeholders must not be presented as production metrics.

**Rules:**

- Every metric must come from database records.
- Jodi sold is the sum of approved order jodi quantities.
- Cancelled orders: see section 14A.
- Stock totals must use active inventory item quantities.
- Low-stock means quantity is at or below the item's minimum stock threshold.
- Final dashboard values must be actual database-derived values or clearly represented by a genuine empty state.
- Dashboard queries must use approved order and cancellation rules; they must not infer or fabricate values.

## 6.3 Customer Management

**Confirmed fields:**

- Unique customer ID.
- Full name.
- Mobile number.
- Alternate mobile number.
- Address.
- Notes.
- Group assignment.
- Created date.

**Requirements:**

- Create, view, update, and deactivate customers.
- Hard deletion is not the default and must not be available silently in normal UI/API workflows.
- Deactivate customers that have historical orders or measurement records.
- Deactivated customers remain available for historical order and measurement views and require an explicit reactivation action before reuse.
- A customer with no dependent business history may only be hard-deleted after a separate, clearly confirmed administrative rule and authorization check.
- Before any deletion or deactivation, the system must identify or prevent accidental destruction of historical records.
- Reactivation must preserve the original customer ID and all historical records.
- `DELETE /api/v1/customers/{customer}` performs deactivation only. It must not physically delete the customer row or historical records.
- Hard deletion is a separate privileged operation, not an alias or alternate behavior of the normal DELETE endpoint. It may use a separate explicitly named service/API action or administrative command only after approval.
- Hard deletion requires independent authorization, explicit confirmation, and proof that the customer has no dependent orders, measurements, payments, group memberships, or other historical business records.
- A hard-deletion operation must refuse if any historical dependency exists. Dependency checks must be enforced by the backend, not only by the UI.
- Identify an existing customer using normalized mobile number.
- Prevent duplicate mobile numbers at database and application levels.
- Search by mobile number, name, and customer ID.
- Paginated customer list.
- Customer detail/profile page.
- Purchase history.
- Measurement history.
- Group information.

**Rules:**

- Purchase quantities belong only to orders.
- A customer profile is reusable.
- Mobile numbers are 10-digit Indian numbers (see section 14A).
- Deletion must not destroy historical orders or measurements.
- Normal customer workflow semantics are deactivation for retained records and hard deletion only for a customer proven to have no dependent business history.
- The UI must distinguish "Deactivate customer" from "Delete customer" in confirmation dialogs.
- The normal customer Delete action must label and behave as deactivation.

## 6.4 Group Management

**Confirmed fields:**

- Group ID.
- Group name.
- Unique group code.
- Description.
- Contact person.
- Contact number.
- Address.
- Status.

**Requirements:**

- Group CRUD.
- Attach and detach existing customers.
- View customers in a group.
- Group customer count.
- Group purchase history.
- Search within a group.
- Prevent duplicate group codes.

**Cardinality (confirmed):** a customer may belong to more than one group. Membership uses an attach/detach pivot.

## 6.5 Measurement Management

**Confirmed requirements:**

- Multiple measurement records per customer.
- Measurement date.
- Measurement history.
- Edit/view previous measurements.
- Measurements associated with relevant orders.
- Historical order measurements remain unchanged after current measurements are updated.

**Unconfirmed:** Exact field names, units, accepted types, and required status.

**Rules:**

- Do not invent clothing measurement fields, except the provisional list in section 14A.
- A measurement record can be edited only according to audit policy.
- Any order measurement snapshot is immutable after order creation unless a new explicit correction creates a versioned snapshot.
- Field definitions must support text, decimal, integer, and optional unit needs without requiring migrations for each new field.
- Changing measurement field definitions must never alter historical order snapshot code, label, value, unit, or data type.

## 6.6 Sales and Order Management

**Confirmed fields:**

- Unique order number.
- Customer.
- Optional group.
- Order date.
- Number of jodi purchased.
- Total amount.
- Paid amount.
- Remaining amount.
- Payment status.
- Notes.

**Requirements:**

- Create and edit orders for existing customers.
- Customer-wise and optional group-wise order history.
- Search and pagination.
- Payment status derived or maintained consistently.
- Detailed order view.
- Extendable architecture for future inventory integration.
- Support order header and order-item entities even if the initial UI and confirmed business rules use a simple order/Jodi quantity.
- A future clothing type or garment type must be representable as an order item without redesigning customer, group, payment, or order header relationships.
- The initial order-item implementation may remain absent until line-item requirements are confirmed, but the order header must not be the sole location for any future purchased clothing types.

**Unconfirmed rules:**

- How remaining amount is calculated.
- Whether partial payments are permitted and stored as one payment or a payment history.
- Which statuses and transitions are valid.
- Whether orders can be cancelled, refunded, or edited after payment.
- Whether jodi is always an integer and whether fractional jodi is possible.
- Tax, discount, item/garment line structure, and price rules.

**Explicit exclusions:** No manufacturing, stitching, fabric-consumption, or automatic inventory deduction rules are invented or implemented.

## 6.7 Inventory and Stock Management

**Confirmed fields:**

- Item name.
- Item code.
- Category.
- Unit of measurement.
- Available quantity.
- Minimum stock threshold.
- Description.
- Status.

**Requirements:**

- Inventory item CRUD.
- Stock-in.
- Stock-out.
- Adjustments.
- Movement history.
- Low-stock alerts.
- Movement date.
- Reason/reference.
- Responsible admin.

**Rules:**

- Different units are supported at item level.
- Quantity precision must support both whole pieces and decimal meters.
- Movements are immutable and auditably attributable.
- Stock adjustments must record the reason, reference, direction, quantity, resulting balance, and responsible admin.
- Corrections must create new movements rather than modifying prior movement records.
- Negative stock is managed as described in section 14A.
- No automatic deduction from orders.

## 7. UI and UX Requirements

### 7.1 Navigation

The initial desktop sidebar and equivalent responsive navigation must contain:

1. Dashboard
2. Customers
3. Groups
4. Measurements
5. Orders
6. Inventory
7. Admin Management
8. Settings

### 7.2 Experience

- Professional, clean, and responsive.
- Optimized for frequent daily business operations.
- Search, filters, pagination, sorting, and empty states.
- Inline and server validation.
- Loading skeletons or progress states.
- Toast success notifications.
- Inline or modal error handling.
- Confirmation dialogs for destructive actions.
- Accessible labels, keyboard focus, and readable contrast.
- Mobile and tablet layouts.
- Avoid unnecessary animation and decorative complexity.

### 7.3 Component Standards

- Separate list, detail, and form views.
- Shared pagination and filter components.
- Shared confirmation dialog and toast service.
- Shared API error renderer.
- PrimeVue for stable reusable controls.
- Tailwind for layout and responsive behavior.

## 8. Security Requirements

The system must enforce security at the backend independently of frontend behavior:

- HTTPS in production.
- CSRF protection for first-party SPA authentication.
- Secure session configuration.
- Authenticated API route middleware.
- Policy/Gate authorization for all resources and actions.
- Admin account activation enforcement.
- Server-side validation.
- Unique database constraints.
- Password hashing.
- Protection against mass assignment.
- Protection against IDOR/BOLA.
- Rate limiting for login and sensitive mutations.
- Audit data for administrator actions and stock movements.
- Secrets in environment variables.
- Safe JSON Resources and no accidental Eloquent serialization.
- Logging and monitoring that exclude secrets and sensitive payloads.
- Dependency and framework updates reviewed during maintenance.

## 9. Database Entity Summary

```text
User
  1:N stock_movements (as responsible admin)
  1:N audit-related records

Customer
  1:N MeasurementRecord
  1:N Order
  M:N Group

Group
  M:N Customer
  1:N Order (optional)

MeasurementRecord
  1:N MeasurementValue
  M:1 Customer

MeasurementField
  1:N MeasurementValue

Order
  N:1 Customer
  N:1 optional Group
  1:N OrderItem (extensible clothing/order line)
  1:N Payment (if split payments are confirmed)
  1:1 or 1:N order measurement snapshot

InventoryCategory
  1:N InventoryItem

InventoryItem
  1:N InventoryMovement

InventoryMovement
  N:1 InventoryItem
  N:1 responsible User
```

## 10. API Scope

Initial API groups:

- Authentication and session.
- Dashboard.
- Customers.
- Groups and membership.
- Measurement fields and records.
- Orders.
- Payments if approved.
- Inventory items.
- Stock movements.
- Admin users.
- Settings.

All endpoints must be versioned and protected unless explicitly documented as public.

## 11. Future Expansion Possibilities

These are not implementation requirements in the initial scope:

- Mobile application using Sanctum personal access tokens.
- Advanced reporting.
- Excel export.
- PDF reports. (PDF invoices per order are built, see section 14A.)
- Additional admin roles and granular policies.
- Organisation-level reporting.
- Barcode or SKU support.
- Automatic stock deductions after consumption rules are confirmed.
- Fabric, garment, BOM, stitching, and manufacturing workflows.
- Supplier and purchase management.
- Audit log UI.
- Queue-backed notifications and scheduled reports.

## 12. Explicitly Excluded Features

- Public customer or admin registration.
- Mobile application implementation.
- Blade/Filament admin UI.
- Manufacturing or stitching workflow.
- Fabric consumption rules.
- Automatic inventory deduction from orders.
- Taxes and discounts unless separately approved.
- Refund, cancellation, and accounting rules unless separately specified.
- Excel export and PDF reports. (PDF invoices were approved on 2026-12-28.)
- Advanced analytics and forecasting.
- Barcode, supplier, purchase, or production modules.

## 13. Assumptions

These are not confirmed requirements:

- The initial deployment is a first-party browser SPA.
- MySQL is available for development and production.
- Staff operate in one shop/business context and multi-tenancy is not required.
- A customer mobile number is a unique identifier.
- Jodi quantities are numeric and should be shown in dashboard totals.
- Orders belong to one customer and optionally one group.
- One inventory item is represented as a single unit and has one base unit.
- Historical measurements can be copied or attached to an order.
- Deactivation is preferred for customers and master data with dependent historical records.
- Hard deletion is reserved for records proven to have no dependent business history.
- Customer reactivation preserves the original customer identity and history.
- Payments may initially be stored as header fields rather than a payment ledger unless split payment history is requested.
- Orders may later contain multiple clothing types through order items without changing the order header architecture.
- Inventory movements are append-only ledger records; corrections create new movements.

## 14. Open Business Questions

The following must be answered before or during the affected implementation phase. See section 14A for those answered on 2026-12-28:

1. Is a customer allowed to belong to multiple groups?
2. What is the exact mobile number format, normalization, and country-code rule?
3. What clothing measurement fields, units, types, and required statuses are needed?
4. Can measurement records be edited after use on an order?
5. Is a measurement record selected by a user for an order or automatically attached?
6. Are there one or multiple garment/jodi types on an order?
7. Is jodi an integer only?
8. How are order total, paid amount, and remaining amount calculated?
9. Are partial payments permitted, and must individual payment history be retained?
10. What order statuses are required, and what transitions are allowed?
11. Can an order be cancelled, refunded, or edited after payment?
12. Are discounts and taxes required now?
13. What should group deletion mean: deactivation, anonymization, or hard delete?
14. Which Staff permissions are approved?
15. What inventory units and precision are required for pieces and meters?
16. Is negative stock permitted, and by which roles?
17. Which reasons/references are allowed for inventory movements?
18. What reference format or correction reason should be required when a new movement reverses or adjusts an earlier stock movement?
19. Will users require password reset, session revocation, or MFA?
20. Is export, audit-log UI, or reporting required in a later phase?

## 14A. Confirmed Decisions (2026-12-28)

Items marked **Confirmed** come from the project owner. Items marked **Proposed** are defaults filling a gap, and need the owner's approval before the affected phase. Where this section conflicts with earlier text, this section applies.

### Mobile numbers (answers question 2)

- **Confirmed:** Indian mobile numbers of 10 digits.
- **Proposed:** remove spaces, dashes, a `+91` prefix or a leading `0` before saving; require the first digit to be 6 to 9; apply the same rule to the alternate number. A number belongs to one customer only, whether main or alternate (confirmed 2026-12-28).

### Measurements (question 3, provisional)

- **Confirmed:** the final list will be supplied later. Until then, common tailoring measurements may be used.
- **Proposed** starting fields, all optional, decimal values in inches:
  - Shirt sizes: length, shoulder, chest, stomach, waist, hip, sleeve length, bicep, elbow, cuff, neck, armhole, front width, back width.
  - Shirt style: fit, sleeve type, collar style, cuff style, front placket, pocket, back style, bottom cut.
  - Pant sizes: length, inseam, waist, hip, thigh, knee, calf, bottom, crotch.
  - Pant style: fit, pleats, side pockets, back pockets, waistband, bottom finish.
- **Confirmed:** shirt and pant are taken in one record, and a customer may have several named records.
- Fields are seeded data, not database columns, so they can be changed later without a migration. Existing order snapshots must not change.

### Editing measurements (answers question 4)

- **Confirmed:** a measurement is never locked. A saved measurement is read-only until the admin chooses to edit it.
- **Confirmed:** if an order has used it, the app says so and asks for confirmation before editing.
- **Confirmed:** every change keeps the previous version.
- Order snapshots stay unchanged, as before.

### Order items (answers questions 6 and 7)

- **Confirmed:** an order holds any number of items, each with its own garment, quantity and measurement. Quantities are not tied to jodi or pairs. Where this document says "jodi", read "item quantity".
- **Proposed:** each item has a whole-number quantity and a price each; the order total is calculated from the items.
- **Proposed:** a garment that has measurement fields needs a measurement. Other garments do not.
- **Proposed:** items can change only while the order is `received`. The order keeps its own copy of each measurement, and staff can ask for the latest values.
- **Proposed:** a group can be put on an order only if the customer belongs to it.

### Payments (answers questions 8 and 9)

- **Confirmed:** the app does not process payments. Staff only record them. Advance and partial payments are supported.
- **Proposed:** each payment is a separate entry with amount, type (`advance`, `partial`, `final`), date, method (`cash`, `UPI`, `card`, `other`), note and recording admin.
- **Proposed:** paid = sum of valid entries; remaining = total - paid; payment status is `unpaid`, `partially_paid` or `paid`.
- **Proposed:** reject payments above the remaining amount. A wrong entry is voided with a reason, not edited or deleted.

### Order status, cancellation and delivery (answers questions 10 and 11 in part)

- **Confirmed:** cancellation is an order status, including cancellation by the client. Delivery to the customer must be marked on the order.
- **Proposed** statuses: `received` -> `completed` -> `delivered`. `received` and `completed` can move to `cancelled`. `delivered` covers both collection by the customer and delivery to them.
- **Proposed:** cancellation records who cancelled (`client` or `shop`), reason, date and admin. Delivery records date and admin, with an optional expected delivery date on the order.
- **Proposed:** delivery with a balance due is allowed after a warning.
- **Confirmed:** orders move through `received` -> `cutting` -> `stitching` -> `completed` -> `delivered`, with who and when recorded.
- **Proposed:** the stage is for the whole order, not each garment. Staff can move back one stage to fix a mistake. Items and prices are fixed once cutting starts. An order can be completed without passing every stage.
- **Proposed:** cancelled orders are left out of order and item totals. Their payment entries stay in history.
- **Confirmed:** when an order with an advance or other payment is cancelled, the app asks whether the money was returned. If yes, it records the return; if no, the money is kept.
- **Proposed:** a return is a `refund` entry with amount (up to the amount paid), date, method and admin. A kept amount needs no extra entry. No money moves through the app.

### Groups (answers question 1)

- **Confirmed:** a customer may belong to more than one group.
- **Proposed:** a group is deactivated, not deleted, and keeps its members. Its contact number can be a mobile or a landline with STD code (confirmed 2026-12-28).

### Negative stock (answers question 16 in part)

- **Confirmed:** negative stock needs to be managed.
- **Proposed:** block it by default. A setting can allow it, only for Super Admin, with a mandatory reason. Items below zero are highlighted in low-stock alerts.

### Inventory (answers questions 15, 17 and 18 in part)

- **Confirmed:** cloth is counted in metres and each cloth has its own number.
- **Proposed:** the number can be typed by the shop or generated (`ITM-000001`). Other units are piece, box and roll. Metres allow 2 decimals; the rest are whole numbers.
- **Proposed:** stock out and adjustments need a reason; stock in does not. The reference is free text. A correction links to the entry it corrects.

### Cloth on an order

- **Confirmed:** staff may note which cloth each order item was made from. It is optional and can be done at any stage, including after delivery.
- **Proposed:** this is a record only. The amount used is optional and stock is not reduced.

### Staff roles and permissions (answers question 14)

- **Confirmed:** Staff access is based on roles with permissions.
- **Proposed:** Super Admin can create staff roles, choose each role's permissions and assign a role to each admin. Super Admin always has every permission and that role cannot be edited.
- **Proposed** default `Staff` role: dashboard view; view, create and update for customers, measurements and orders, including payment entry; view groups and attach or detach customers; view inventory, stock-in and stock-out.
- **Proposed** as not included by default: deactivating or deleting records, cancelling orders, voiding payments, stock adjustments, admins, roles and settings.

### Settings

- **Proposed** contents: shop details for invoices, the negative-stock setting, measurement field management, and role and permission management, for Super Admin only.

### Frontend libraries

- **Proposed:** PrimeVue, named in sections 4.2, 5.5 and 7.3, is not used. Shared components styled with Tailwind cover the same needs. Its packages are still installed until removal is approved.

### Passwords and group assignment (approved 2026-12-28)

- **Confirmed:** every admin can change their own password, which signs out their other sessions.
- **Confirmed:** a forgotten password is reset with `php artisan admin:reset-password {email}` on the server. It is audited. This is the separate approval that section 5.2 asks for; there is still no web reset.
- **Confirmed:** groups can be chosen while registering a customer and changed from the profile.
- **Proposed:** a role that creates or edits orders must also view orders, customers and measurements.
- **Confirmed:** sign-ins, refused sign-ins, sign-outs, wrong passwords, deactivations, cloth changes and admin, role and settings changes are kept in the audit log.
- **Confirmed:** every admin has a profile with name, email and phone, and Super Admin can open each user's profile from the admin list.

### Invoices (confirmed 2026-12-28)

- One PDF invoice for each order, showing the order as it is now. Voided payments are left out.
- SMS delivery of the invoice comes later.
- **Proposed:** the invoice number follows the order number (ORD-000001 gives INV-000001). No tax is calculated.


## 15. Acceptance Criteria

The project stage is acceptable when:

- A Super Admin can sign in and access the protected admin application.
- The first Super Admin is created only by a secure, duplicate-safe Artisan command.
- No public registration is present.
- Staff and Super Admin permissions are enforced in the backend.
- Admin users can be created, updated, and activated/deactivated.
- Customers can be created, found by mobile number/name/ID, viewed, and updated.
- Duplicate mobile numbers are blocked.
- Groups can be created and existing customers attached/detached.
- Measurement records can contain the configured flexible fields and retain history.
- Updating current measurements does not change historical order snapshots.
- Historical order snapshots retain field code, field label, value, unit, and data type.
- Changing field definitions does not alter an existing order snapshot.
- Customers with historical orders or measurements are deactivated rather than deleted.
- `DELETE /api/v1/customers/{customer}` deactivates a customer; hard deletion is a separate dependency-checked, separately authorized operation.
- Stock corrections create new movements and never edit or delete earlier movements.
- Orders have customer, optional group, jodi, amount, paid, remaining, status, date, and notes.
- Inventory items support category and unit types.
- Stock movements update balance atomically and retain responsible admin and audit reason.
- No order creates an automatic inventory deduction.
- Dashboard metrics are database-derived.
- Search, pagination, validation, loading, empty, error, and success states exist.
- Responsive layouts are usable on desktop and mobile.
- API endpoints use versioning, Resources, status conventions, and authorization.
- Automated tests cover protected actions and critical transactions.
- Both primary planning documents are consistent and approved before coding.

## 16. Research Sources

- Laravel 12 documentation: https://laravel.com/docs/12.x
- Laravel Sanctum 12: https://laravel.com/docs/12.x/sanctum
- Laravel Authorization 12: https://laravel.com/docs/12.x/authorization
- Laravel Validation 12: https://laravel.com/docs/12.x/validation
- Laravel Eloquent API Resources 12: https://laravel.com/docs/12.x/eloquent-resources
- Laravel Testing 12: https://laravel.com/docs/12.x/testing
- Vue 3 Quick Start: https://vuejs.org/guide/quick-start.html
- Vue Router: https://router.vuejs.org/guide/
- Pinia: https://pinia.vuejs.org/core-concepts/
- Tailwind CSS Vite installation: https://tailwindcss.com/docs/installation/using-vite
- PrimeVue installation: https://primevue.org/installation/
- Spatie Laravel Permission v6: https://spatie.be/docs/laravel-permission/v6/introduction

MySQL transaction documentation returned HTTP 403 from the documentation host during this planning stage. The database design recommendations are nevertheless based on standard InnoDB transactional behavior and should be rechecked against the selected MySQL version during Phase 0.
