# Pending decisions and changes

Questions still open, and the defaults the app uses until they are answered.
To change one, write the answer in the last column, or say which number to change.
Confirmed answers are in PROJECT_REQUIREMENTS.md, section 14A.

## Questions waiting for an answer

| # | Question | What the app does now | Answer |
|---|---|---|---|
| 1 | Should cloth noted on an order be deducted from stock automatically? | No. It is a record only; stock out is entered in Inventory | |
| 2 | What is the final list of measurements and units? | Temporary shirt and trouser fields, in inches | |
| 3 | Is there a trial fitting or ironing step? Should progress be tracked per garment? | received, cutting, stitching, completed, delivered, for the whole order | |
| 4 | Do groups (companies) need landline numbers? | Yes. A group takes a mobile or a landline with STD code. Customers need a mobile | Done, 2026-12-28 |
| 5 | What should the theme, logo and colours be? | A new Skumar Tailors logo, with Emerald (default), Indigo, Maroon and Dark themes | To approve |

## Defaults to approve or change

| # | Area | Current behaviour | Change to |
|---|---|---|---|
| 6 | Staff access | Staff can view and record daily work. They cannot deactivate, cancel orders, void payments, create stock items or adjust stock | |
| 7 | Mobile numbers | Must start with 6 to 9. `+91`, a leading `0`, spaces and dashes are removed | |
| 8 | Order items | Items and prices change only while the order is `received`, so not after cutting starts | |
| 9 | Measurement on orders | Garments with measurement fields (shirt, trouser) need one. Others do not | |
| 10 | Group orders | A group can be chosen only if the customer is in it | |
| 11 | Payments | A payment above the balance is refused. Wrong entries are voided, not edited | |
| 12 | Delivery | Allowed with money still due, after a warning | |
| 13 | Deleting | Customers, groups and stock items are deactivated, never deleted | |
| 14 | Negative stock | Blocked. A setting allows it for Super Admin, with a reason | |
| 15 | Stock reasons | Needed for stock out and adjustments, optional for stock in. Free text | |
| 16 | Stock units | Metre (2 decimals), piece, box, roll (whole numbers) | |
| 17 | Password re-entry | Asked before changing admins, roles or settings, then remembered for 15 minutes | |
| 18 | Admin passwords | 12 or more characters with upper and lower case, a number and a symbol | |

## Not decided, and not built

- Discounts and taxes.
- Excel export and reports.
- GST calculation. The invoice shows the GSTIN if entered, but no tax lines.
- Sending the invoice to the customer by SMS. In India, business SMS needs DLT registration of the sender and message first.
- Forgotten-password reset by email, and two-step sign-in. A server command resets passwords.
- Permanent deletion of a customer who has no history.
- An audit log screen.
- Removing the unused PrimeVue packages.

## Known issues

- PHP 8.5 and 8.6 give an error with the installed Laravel version. Use PHP 8.2.
- `npm audit` reports 5 moderate issues in development tools only. The packages shipped to the browser have none.
- Customer, order and group numbers can skip a value if a save fails part way.
- Simultaneous stock withdrawals were checked by hand, not by an automated test.
- Speed has not been measured with large amounts of data.
- The app has not been run on a production server yet.
