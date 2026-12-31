# LifeSync project status

Last updated: 30 December 2026

## Summary

| Part | Status |
| --- | --- |
| Main admin panel (React) | Built, runs on demo data |
| User web panel (React) | Started: registration, login, dashboard, medicines, to-do, plans and billing |
| Backend (Laravel API and MySQL) | **Not started** |
| Mobile app (Flutter) | **Not started** |

**APIs: 64 are defined and work in demo mode. 0 exist on a real server.**
The demo server runs inside the browser, so data is saved only in that browser. No email is sent and no money moves.
The main work left is the Laravel backend.

## What is built

### Main admin panel

Address: `/login`. There is one super admin login, with a password and a code.

| Screen | What it does |
| --- | --- |
| Forgot password (`/forgot-password`, `/reset-password`) | Ask for a link, set a new password |
| Dashboard | Sign-ups, active and paid users, income, items that need attention, graphs |
| Customers | Search, filter by status and plan, open a customer |
| Customer details | Suspend, restore, delete on request, send reset or verification email |
| Support requests | Read, reply, close and reopen |
| Customer plans | Trials, renewals, unpaid and cancelled plans, extend a trial |
| Payments and refunds | See payments, issue full or part refunds |
| Plans and limits | Set price, limits and modules for each plan |
| Coupons | Create and end discount codes |
| Business reports | Monthly figures and CSV download |
| Announcements | Send a notice to all customers or one plan |
| Master lists | Expense categories, document types, exercise names |
| App settings | Switch modules on or off, set the minimum app version |

System health and Audit log are also built, but hidden for now as requested. Admin actions are still logged.

### User web panel

Address: `/app/login`. The customer login is separate from the admin login.

| Screen | What it does |
| --- | --- |
| Registration (`/register`) | Creates an account, records consent, starts a 14-day Personal trial |
| Customer login | Email and password, locks for 15 minutes after 5 wrong tries |
| Forgot password (`/app/forgot-password`, `/app/reset-password`) | Ask for a link, set a new password |
| Dashboard | Today's medicines, to-do list, current plan, modules in the plan |
| Medicines | Schedule, taken or skip, undo, stock, refill warning, 14-day history |
| Plans and billing | Compare plans, buy, change, cancel, see payments |

### Modules for customers

**3 of 36 modules can be used on the web: Personal Dashboard, Medicine Reminder and Daily To-Do List.**
The dashboard and to-do list are basic versions. The other 33 are not built.

| Release | Modules | Usable now | Left |
| --- | --- | --- | --- |
| R1 Private beta | 12 | 3 | 9 |
| R2 Public launch | 13 | 0 | 13 |
| R3 Life and reports | 10 | 0 | 10 |
| R4 Assistant | 1 | 0 | 1 |
| **Total** | **36** | **3** | **33** |

Left in R1: Bills, EMI and Loan, Calendar, Important Reminders, Notifications, Profile and Settings, Backup and Sync,
Meetings, App Lock.

## APIs

All paths come after `/api/v1`. Every one below must be built in Laravel.
The parameters and the data to return are in [API details](#api-details).

| Group | Count |
| --- | --- |
| Main admin panel | 38 |
| User web panel | 26 |
| **Total** | **64** |

### Main admin panel: 38

| No. | Method | Path | Purpose |
| --- | --- | --- | --- |
| 1 | POST | `/admin/auth/login` | Check email and password |
| 2 | POST | `/admin/auth/verify` | Check the code and sign in |
| 3 | GET | `/admin/auth/me` | Who is signed in |
| 4 | POST | `/admin/auth/logout` | Sign out |
| 5 | GET | `/admin/overview` | Dashboard figures |
| 6 | GET | `/admin/users` | List and search customers |
| 7 | GET | `/admin/users/{id}` | One customer |
| 8 | PUT | `/admin/users/{id}/status` | Suspend or restore |
| 9 | POST | `/admin/users/{id}/emails` | Send reset or verification email |
| 10 | DELETE | `/admin/users/{id}` | Delete, only when the customer asked |
| 11 | GET | `/admin/support-requests` | List requests |
| 12 | GET | `/admin/support-requests/{id}` | One request |
| 13 | POST | `/admin/support-requests/{id}/replies` | Reply |
| 14 | PUT | `/admin/support-requests/{id}/status` | Close or reopen |
| 15 | GET | `/admin/account-plans` | Customers' plans |
| 16 | POST | `/admin/account-plans/{id}/extend-trial` | Extend a trial |
| 17 | GET | `/admin/payments` | List payments |
| 18 | GET | `/admin/payments/{id}` | One payment |
| 19 | POST | `/admin/payments/{id}/refund` | Refund |
| 20 | GET | `/admin/plans` | List plans |
| 21 | POST | `/admin/plans` | Create or change a plan |
| 22 | GET | `/admin/coupons` | List coupons |
| 23 | POST | `/admin/coupons` | Create a coupon |
| 24 | PUT | `/admin/coupons/{id}/end` | End a coupon |
| 25 | GET | `/admin/reports/income` | Monthly business figures |
| 26 | GET | `/admin/announcements` | List announcements |
| 27 | GET | `/admin/announcements/audiences` | Who can receive one |
| 28 | POST | `/admin/announcements` | Send an announcement |
| 29 | GET | `/admin/master-lists` | List items |
| 30 | POST | `/admin/master-lists` | Add an item |
| 31 | PUT | `/admin/master-lists/{id}` | Rename, hide or show an item |
| 32 | GET | `/admin/settings` | App settings |
| 33 | PUT | `/admin/settings/modules/{no}` | Switch a module on or off |
| 34 | PUT | `/admin/settings/min-version` | Set the minimum app version |
| 35 | GET | `/admin/health` | System health (screen hidden) |
| 36 | GET | `/admin/audit-logs` | Audit log (screen hidden) |
| 37 | POST | `/admin/auth/forgot-password` | Email a link to set a new password |
| 38 | POST | `/admin/auth/reset-password` | Set the new password |

### User web panel: 26

| No. | Method | Path | Purpose |
| --- | --- | --- | --- |
| 1 | POST | `/auth/register` | Create an account |
| 2 | POST | `/auth/login` | Sign in |
| 3 | POST | `/auth/logout` | Sign out |
| 4 | POST | `/auth/verify-email` | Verify the email. Demo version only: the real one must check a link sent by email |
| 5 | GET | `/account` | Who is signed in |
| 6 | GET | `/plan` | Current plan, limits and modules |
| 7 | GET | `/plans` | Plans on sale |
| 8 | GET | `/billing/quote` | Cost of a plan change before confirming |
| 9 | POST | `/billing/checkout` | Start a payment |
| 10 | POST | `/billing/change` | Change the plan at the end of the paid period, or keep the current one |
| 11 | POST | `/billing/cancel` | Cancel at the end of the paid period |
| 12 | GET | `/billing/invoices` | Payments and invoice numbers |
| 13 | GET | `/tasks` | List tasks |
| 14 | POST | `/tasks` | Add a task |
| 15 | PUT | `/tasks/{id}` | Edit or tick a task |
| 16 | DELETE | `/tasks/{id}` | Delete a task |
| 17 | GET | `/medicines` | List and search medicines |
| 18 | POST | `/medicines` | Add a medicine |
| 19 | PUT | `/medicines/{id}` | Edit a medicine |
| 20 | DELETE | `/medicines/{id}` | Delete a medicine |
| 21 | GET | `/medicines/doses` | Today's doses |
| 22 | GET | `/medicines/{id}/doses` | Dose history, last 14 days |
| 23 | POST | `/medicines/{id}/logs` | Mark a dose taken or skipped, or undo |
| 24 | POST | `/medicines/{id}/refill` | Add stock |
| 25 | POST | `/auth/forgot-password` | Email a link to set a new password |
| 26 | POST | `/auth/reset-password` | Set the new password |

### More APIs needed later

These are not part of the 64, and nothing is built for them yet.

- **Account:** `POST /account/export`, `DELETE /account`
- **Payments:** `POST /webhooks/payments`, for signed messages from the payment provider
- **Support:** an API for customers to send a request. The admin can already reply, but customers have no way to write in
- **Announcements:** an API for customers to read them
- **Modules:** bills, loans, meetings, reminders and every other module. The PRD names `POST /bills/{id}/pay`,
  `GET /loans/{id}/schedule` and `GET /calendar`
- **Mobile sync:** `POST /sync/push`, `GET /sync/pull`
- **Others in the PRD:** `GET /dashboard`, `GET /tasks/{id}`, `POST /documents`, `GET /documents/{id}/link`,
  `GET /search`, `GET /reports/{period}`

## API details

This part lists what each API receives and what it must send back. "Admin 6" means number 6 in the admin list above, and
"User 6" means number 6 in the user list. The shapes come from the demo server, which the screens already use.

### Rules for every API

- **Format:** send and receive JSON. Field names are in camelCase, exactly as written here.
- **`{id}` in the path** is the `id` of the record. It is always required.
- **Login:** cookies from Laravel Sanctum. The panel calls `/sanctum/csrf-cookie` first and sends the `X-XSRF-TOKEN` header.
  Admin and customer logins are separate. Only Admin 1, 2, 37 and 38 and User 1, 2, 7, 25 and 26 work without a login.
- **Owner check:** a customer can only reach their own records. For any other record the API answers 404.
- **Money** is a whole number in paise. ₹199 is `19900`. Field names end in `Paise`.
- **Dates with time** are ISO text in UTC, such as `2026-12-30T09:30:00.000Z`. A month is `2026-12`.
- **`null`** means there is no value. Send the field with `null`, do not leave it out.
- **Nothing to return:** answer with status 204 and no body.
- **`reason`**, where listed, is text of 5 to 300 characters. It is saved in the audit log.

**Lists in pages.** APIs marked "Page of" accept these query parameters:

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `page` | number | No | Starts at 1. Default 1 |
| `per_page` | number | No | 1 to 100. Default 25 |

They answer:

```json
{ "data": [], "page": 1, "perPage": 25, "total": 180 }
```

**Errors.** `message` is shown to the person. `field` is sent only when one input is wrong.

```json
{ "code": "invalid", "message": "Enter a valid phone number.", "field": "phone" }
```

| Status | Code | When |
| --- | --- | --- |
| 401 | `signed_out` | Not signed in |
| 403 | `not_in_plan` | The module is not in the customer's plan |
| 404 | `not_found` | No such record |
| 422 | `invalid` | An input is missing or wrong |

Other errors are listed with their API.

### Admin GET APIs

A dash means there are no query parameters. The records in the last column are explained under "Data in each record".

| API | Path | Query parameters (all optional) | Returns |
| --- | --- | --- | --- |
| Admin 3 | `/admin/auth/me` | - | Admin |
| Admin 5 | `/admin/overview` | - | Overview |
| Admin 6 | `/admin/users` | `q`: part of an email, or 3 or more digits of a phone number. `status`: `all`, `active`, `suspended`, `deletion`, `deleted`. `plan`: plan id. `page`, `per_page` | Page of Customer, newest first, plus `counts` |
| Admin 7 | `/admin/users/{id}` | - | Customer |
| Admin 11 | `/admin/support-requests` | `status`: `open`, `answered`, `closed`. `page`, `per_page` | Page of Support request, latest update first |
| Admin 12 | `/admin/support-requests/{id}` | - | Support request |
| Admin 15 | `/admin/account-plans` | `view`: `trials` (default), `renewals`, `past_due`, `cancellations`. `page`, `per_page` | Page of Customer plan, plus `customerName` and `customerEmail` in each row |
| Admin 17 | `/admin/payments` | `view`: `paid`, `failed`, `refunded`. `q`: part of an email, payment id, provider reference or invoice number. `page`, `per_page` | Page of Payment, newest first |
| Admin 18 | `/admin/payments/{id}` | - | Payment |
| Admin 20 | `/admin/plans` | - | List of Plan |
| Admin 22 | `/admin/coupons` | - | List of Coupon |
| Admin 25 | `/admin/reports/income` | `months`: 1 to 24. Default 12 | Business report |
| Admin 26 | `/admin/announcements` | - | List of Announcement, newest first |
| Admin 27 | `/admin/announcements/audiences` | - | List of `{ planId, name, recipients }`. The first has `planId` as `null`, for all customers |
| Admin 29 | `/admin/master-lists` | - | List of Master list item, all three lists together |
| Admin 32 | `/admin/settings` | - | App settings |
| Admin 35 | `/admin/health` | - | System health |
| Admin 36 | `/admin/audit-logs` | `q`: text in the action, target or reason. `from`, `to`: dates such as `2026-12-30`, both days included. `page`, `per_page` | Page of Audit entry, newest first |

`counts` in Admin 6 has the number of customers for each status: `all`, `active`, `suspended`, `deletion`, `deleted`.
The counts follow `q` and `plan`, but not `status`.

### Admin POST, PUT and DELETE APIs

#### Admin 1. POST `/admin/auth/login`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `email` | text | Yes | The admin's email |
| `password` | text | Yes | |

Returns `{ "challengeId": "..." }`, used in the code step.
Errors: 401 `wrong_login`, 423 `locked` (15 minutes after 5 wrong tries).

#### Admin 2. POST `/admin/auth/verify`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `challengeId` | text | Yes | From Admin 1 |
| `code` | text | Yes | The code from the authenticator app |

Returns Admin, and the login starts.
Errors: 401 `wrong_code`, 410 `expired`, 423 `locked`.

#### Admin 4. POST `/admin/auth/logout`

No parameters. Returns nothing.

#### Admin 8. PUT `/admin/users/{id}/status`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `status` | text | Yes | `active` or `suspended` |
| `reason` | text | Yes | 5 to 300 characters |

Returns Customer.
Errors: 409 `deleted`, 409 `no_change`.

#### Admin 9. POST `/admin/users/{id}/emails`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `type` | text | Yes | `reset` for a password link, `verify` for email verification |

Returns nothing.
Errors: 409 `deleted`, 409 `verified`.

#### Admin 10. DELETE `/admin/users/{id}`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `reason` | text | Yes | 5 to 300 characters. Sent in the JSON body |

Returns Customer, with `status` as `deleted` and `eraseOn` 30 days later.
Errors: 409 `deleted`, 409 `no_request` when the customer has not asked for deletion.

#### Admin 13. POST `/admin/support-requests/{id}/replies`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `body` | text | Yes | Up to 4,000 characters |

Returns Support request, with `status` as `answered`.
Errors: 409 `closed`.

#### Admin 14. PUT `/admin/support-requests/{id}/status`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `status` | text | Yes | `open` or `closed` |

Returns Support request.

#### Admin 16. POST `/admin/account-plans/{id}/extend-trial`

`{id}` is the id of the customer plan, not of the customer.

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `days` | number | Yes | 1 to 30 |
| `reason` | text | Yes | 5 to 300 characters |

Returns Customer plan.
Errors: 409 `not_on_trial`.

#### Admin 19. POST `/admin/payments/{id}/refund`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `amountPaise` | number | Yes | At least 1, and no more than the amount not yet refunded |
| `reason` | text | Yes | 5 to 300 characters |

Returns Payment.
Errors: 409 `not_paid`, 409 `refunded`.

#### Admin 21. POST `/admin/plans`

Creates a plan when there is no `id`, and changes a plan when there is one. Always send every field.

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `id` | text | Only to change a plan | |
| `name` | text | Yes | Up to 40 characters. No other plan can have it |
| `monthlyPaise` | number or null | Yes | 0 to 10000000. `null` only for a hidden plan |
| `yearlyPaise` | number or null | Yes | Same rule |
| `modules` | list of numbers | Yes | Module numbers. The API always adds 2, 22, 26, 27, 28 and 33 |
| `status` | text | Yes | `active` or `hidden` |
| `limits.records` | number or null | Yes | 0 to 10,000. `null` means no limit |
| `limits.familyProfiles` | number | Yes | 0 to 50 |
| `limits.storageGb` | number | Yes | 0 to 1,000 |
| `limits.phones` | number | Yes | 1 to 50 |
| `limits.aiRequests` | number | Yes | 0 to 100,000 |
| `reason` | text | Yes | 5 to 300 characters |

Returns Plan. The plan with id `free` must keep both prices at 0 and stay `active`.
A new price does not change what current customers pay.

#### Admin 23. POST `/admin/coupons`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `code` | text | Yes | 4 to 20 letters and numbers. Never used before |
| `kind` | text | Yes | `percent` or `amount` |
| `value` | number | Yes | 1 to 100 for `percent`. 1 to 10000000 paise for `amount` |
| `useLimit` | number | Yes | 1 to 1,000,000 |
| `endsAt` | date and time | Yes | In the future |

Returns Coupon.

#### Admin 24. PUT `/admin/coupons/{id}/end`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `reason` | text | Yes | 5 to 300 characters |

Returns Coupon.
Errors: 409 `ended`.

#### Admin 28. POST `/admin/announcements`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `title` | text | Yes | Up to 80 characters |
| `message` | text | Yes | Up to 500 characters |
| `planId` | text or null | No | Plan id. `null` sends it to all customers |

Returns Announcement. Gives a 422 error when no active customer would receive it.

#### Admin 30. POST `/admin/master-lists`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `kind` | text | Yes | `expense_categories`, `document_types` or `exercises` |
| `name` | text | Yes | Up to 60 characters. Not already in that list |

Returns Master list item.

#### Admin 31. PUT `/admin/master-lists/{id}`

Send one or both.

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `name` | text | No | Up to 60 characters. Not already in that list |
| `hidden` | true or false | No | `true` hides the item |

Returns Master list item.

#### Admin 33. PUT `/admin/settings/modules/{no}`

`{no}` is the module number, such as 15.

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `enabled` | true or false | Yes | `false` switches the module off for every customer |
| `reason` | text | Yes | 5 to 300 characters |

Returns App settings.

#### Admin 34. PUT `/admin/settings/min-version`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `version` | text | Yes | Three numbers, such as `1.4.0` |
| `reason` | text | Yes | 5 to 300 characters |

Returns App settings.

#### Admin 37. POST `/admin/auth/forgot-password`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `email` | text | Yes | Up to 254 characters |

Returns nothing, and gives the same answer for every email, so nobody can find out which one is the admin's.
For the admin's email, the API sends a link to `/reset-password?token=...` on the admin panel. The link works once, for
60 minutes, and a new link replaces the last one. Limit repeated calls.
The demo sends no email. It answers with `demoToken`, which the real API must never do.

#### Admin 38. POST `/admin/auth/reset-password`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `token` | text | Yes | From the link in the email |
| `password` | text | Yes | 8 to 128 characters. The API stores only a hash |

Returns nothing. The API must end every admin session. The admin then signs in with the new password and the code.
A login locked by failed tries stays locked until its 15 minutes are over.
Errors: 410 `expired` when the link is old, used or wrong.

### User GET APIs

| API | Path | Query parameters | Returns |
| --- | --- | --- | --- |
| User 5 | `/account` | - | Account |
| User 6 | `/plan` | - | My plan |
| User 7 | `/plans` | - | List of Plan on sale. Hidden plans are left out |
| User 8 | `/billing/quote` | `plan`: plan id, **required**. `cycle`: `monthly` or `yearly`, **required** | Quote. Error 409 `no_change` when the customer already has this plan |
| User 12 | `/billing/invoices` | `page`, `per_page` | Page of Invoice, newest first |
| User 13 | `/tasks` | `page`, `per_page` | Page of Task: open tasks first, then those finished today. Older finished tasks are left out |
| User 17 | `/medicines` | `q`: part of the name or note. `page`, `per_page` | Page of Medicine, by name |
| User 21 | `/medicines/doses` | - | List of Dose for today, earliest first. Also has doses from late last night that are still due |
| User 22 | `/medicines/{id}/doses` | - | List of Dose for the last 14 days and today so far, newest first |

### User POST, PUT and DELETE APIs

#### User 1. POST `/auth/register`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `name` | text | Yes | Up to 80 characters |
| `email` | text | Yes | A valid email, up to 254 characters. Not already registered |
| `phone` | text | Yes | A 10-digit Indian mobile number, or `+` and the country code for other countries |
| `password` | text | Yes | 8 to 128 characters. The API stores only a hash |
| `consent` | true | Yes | Must be `true`. Save the date and time |

Returns `{ "email": "...", "trialEndsAt": "..." }`. It does not sign the customer in.
The API also starts the 14-day Personal trial.

#### User 2. POST `/auth/login`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `email` | text | Yes | |
| `password` | text | Yes | |

Returns Account, and the login starts.
Errors: 401 `wrong_login`, 403 `suspended`, 423 `locked` (15 minutes after 5 wrong tries).

#### User 3. POST `/auth/logout`

No parameters. Returns nothing.

#### User 4. POST `/auth/verify-email`

No parameters in the demo. Returns nothing. The real API must receive the token from the link in the email.

#### User 9. POST `/billing/checkout`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `planId` | text | Yes | A plan on sale, not `free` |
| `cycle` | text | Yes | `monthly` or `yearly` |

Returns `{ "checkoutUrl": "..." }`, the address of the payment page. In the demo it is `null` and the plan starts at once.
The real API must start the plan only after the payment provider confirms the payment.
Errors: 409 `no_payment` when the quote is not `now`, 409 `no_change`.

#### User 10. POST `/billing/change`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `planId` | text | Yes | The new plan, or the current plan to keep it |
| `cycle` | text | Yes | `monthly` or `yearly` |

Returns nothing.
Errors: 409 `pay_first` when the quote is `now`, 409 `no_change`.

#### User 11. POST `/billing/cancel`

No parameters. Returns nothing.
Errors: 409 `not_paid` when there is no paid plan.

#### User 14. POST `/tasks`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `id` | UUID | Yes | Made by the browser. Sending the same id again must not add a second task |
| `title` | text | Yes | Up to 120 characters |

Returns Task.

#### User 15. PUT `/tasks/{id}`

Send one or both.

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `title` | text | No | Up to 120 characters |
| `done` | true or false | No | |

Returns Task.

#### User 16. DELETE `/tasks/{id}`

No parameters. Returns nothing.

#### User 18. POST `/medicines`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `id` | UUID | Yes | Made by the browser. Sending the same id again must not add a second medicine |
| `name` | text | Yes | Up to 80 characters |
| `amount` | number | Yes | For each dose. 0.5 to 100, in steps of 0.5 |
| `unit` | text | Yes | `tablet`, `capsule`, `ml`, `drop`, `puff` or `injection` |
| `note` | text | No | Up to 120 characters |
| `repeat` | text | Yes | `daily`, `weekly` or `monthly` |
| `weekdays` | list of numbers | Only for weekly | 0 is Sunday, 6 is Saturday. At least one |
| `monthDay` | number | Only for monthly | 1 to 31. In a shorter month, 31 means the last day |
| `times` | list of text | Yes | 1 to 6 times, such as `["08:00", "20:00"]` |
| `stock` | number or null | No | 0 to 10,000, in steps of 0.5. `null` means not tracked |

Returns Medicine.
Errors: 403 `plan_limit` when the plan's `limits.records` is reached.

#### User 19. PUT `/medicines/{id}`

The same parameters as User 18, without `id`. Always send every field. A missing `note` or `stock` is cleared.
Returns Medicine.

#### User 20. DELETE `/medicines/{id}`

No parameters. Returns nothing.

#### User 23. POST `/medicines/{id}/logs`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `dueAt` | date and time | Yes | The dose's `dueAt`, exactly as received. Today or the last 14 days |
| `status` | text | Yes | `taken`, `skipped` or `undone` |

Returns Dose. `taken` lowers the stock, and `undone` puts it back. The same answer sent twice counts once.

#### User 24. POST `/medicines/{id}/refill`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `amount` | number | Yes | Units to add. 0.5 to 10,000, in steps of 0.5 |

Returns Medicine.

#### User 25. POST `/auth/forgot-password`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `email` | text | Yes | Up to 254 characters |

Returns nothing, and gives the same answer for every email, so nobody can find out who has an account.
When the email has an account, the API sends a link to `/app/reset-password?token=...`. The link works once, for 60
minutes, and a new link replaces the last one. Limit repeated calls. Admin 9 with `type` as `reset` sends the same email.
The demo sends no email. It answers with `demoToken`, which the real API must never do.

#### User 26. POST `/auth/reset-password`

| Parameter | Type | Required | Rule |
| --- | --- | --- | --- |
| `token` | text | Yes | From the link in the email |
| `password` | text | Yes | 8 to 128 characters. The API stores only a hash |

Returns nothing. The API must end every session of this customer and open a login locked by failed tries. A suspended
account stays suspended. The customer then signs in with the new password.
Errors: 410 `expired` when the link is old, used or wrong.

### Data in each record

The GET APIs must send every field listed here.

**Admin:** `id`, `name`, `email`

**Account:** `id`, `name`, `email`, `emailVerified` (true or false)

**Customer**

| Field | Type | Meaning |
| --- | --- | --- |
| `id`, `name`, `email`, `phone`, `language` | text | |
| `status` | text | `active`, `suspended` or `deleted` |
| `emailVerified` | true or false | |
| `joinedAt` | date and time | |
| `lastActiveAt` | date and time or null | |
| `devices` | number | Phones in use |
| `deletionRequestedAt` | date and time or null | When the customer asked for deletion |
| `eraseOn` | date and time or null | When the data will be erased |
| `consentAt` | date and time or null | When the customer agreed to the privacy notice |
| `plan` | Customer plan | |

Never send medicines, tasks or other private records in an admin API.

**Customer plan**

| Field | Type | Meaning |
| --- | --- | --- |
| `id`, `userId`, `planId`, `planName` | text | |
| `status` | text | `free`, `trialing`, `active`, `past_due` or `cancelling` |
| `cycle` | text or null | `monthly` or `yearly` |
| `pricePaise` | number | What this customer pays |
| `startedAt` | date and time | |
| `renewsAt`, `trialEndsAt`, `graceEndsAt` | date and time or null | Next renewal, end of the trial, last day to pay |
| `upgradedAt`, `cancelledAt` | date and time or null | First paid plan, cancellation |
| `next` | object or null | A change waiting for the end of the paid period: `planId`, `planName`, `cycle`, `pricePaise` |

**Plan**

| Field | Type | Meaning |
| --- | --- | --- |
| `id`, `name` | text | |
| `monthlyPaise`, `yearlyPaise` | number or null | |
| `modules` | list of numbers | Modules in the plan |
| `limits` | object | `records` (null means no limit), `familyProfiles`, `storageGb`, `phones`, `aiRequests` |
| `status` | text | `active` or `hidden` |
| `customers` | number | Customers on this plan |
| `onOlderPrice` | number | Paying customers who still have an older price |

**Plan on sale:** `id`, `name`, `monthlyPaise`, `yearlyPaise`, `limits`, `modules`. Modules switched off in App settings are left out.

**My plan:** `plan` (Customer plan), `limits` (as in Plan), `modules` (numbers of the modules the customer can use now)

**Payment**

| Field | Type | Meaning |
| --- | --- | --- |
| `id`, `userId`, `customerName`, `customerEmail`, `planName` | text | |
| `amountPaise` | number | Total, with tax |
| `taxPaise` | number | Tax inside the total |
| `status` | text | `paid` or `failed` |
| `providerRef` | text | The payment provider's reference |
| `createdAt` | date and time | |
| `failureReason`, `invoiceNumber` | text or null | |
| `refundedPaise` | number | Total refunded so far |
| `refunds` | list | Each has `id`, `paymentId`, `amountPaise`, `reason`, `staffName`, `createdAt` |

**Invoice:** `id`, `createdAt`, `planName`, `amountPaise`, `refundedPaise`, `status`, `failureReason`, `invoiceNumber`, as in Payment

**Quote**

| Field | Type | Meaning |
| --- | --- | --- |
| `planId`, `planName`, `cycle` | text | The chosen plan |
| `when` | text | `now` needs a payment. `later` starts after the paid period. `keep` stays on the current plan |
| `startsAt` | date and time | |
| `amountPaise` | number | To pay now |
| `creditPaise` | number | Value of unused days, already taken off |
| `renewalPaise` | number | Price at each renewal |

**Support request**

| Field | Type | Meaning |
| --- | --- | --- |
| `id`, `userId`, `customerName`, `customerEmail`, `subject` | text | |
| `status` | text | `open`, `answered` or `closed` |
| `shared` | list of text | Only what the customer chose to attach |
| `messages` | list | Each has `from` (`customer` or `staff`), `author`, `body`, `at` |
| `createdAt`, `updatedAt` | date and time | |

**Coupon:** `id`, `code`, `kind`, `value`, `endsAt`, `useLimit`, `used` (times used), `status` (`active`, `ended` or `used_up`)

**Announcement:** `id`, `title`, `message`, `planId` (or null), `audience` (such as "All customers"), `recipients` (number),
`staffName`, `sentAt`

**Master list item:** `id`, `kind`, `name`, `hidden` (true or false)

**App settings:** `modules` (list of `no` and `enabled`), `minVersion`

**Overview**

| Field | Type | Meaning |
| --- | --- | --- |
| `signUps30`, `signUpsPrevious30` | number | Last 30 days, and the 30 days before |
| `activeUsers30` | number | Active in the last 30 days |
| `customers`, `paidUsers` | number | Deleted customers are left out |
| `planMix` | list | Each has `name`, `count`. "On trial" is a separate row |
| `signUpsByMonth`, `incomeByMonth` | list | 12 months, oldest first. Each has `month`, `value`. Income is in paise |
| `incomeThisMonthPaise`, `incomeLastMonthPaise` | number | Payments minus refunds |
| `failedPayments30`, `pastDue`, `openSupport`, `deletionRequests`, `failedJobs` | number | For "Needs attention" |
| `lastBackup` | object or null | `id`, `at`, `sizeMb`, `status` (`ok` or `failed`) |

**Business report**

| Field | Type | Meaning |
| --- | --- | --- |
| `rows` | list | One for each month, oldest first: `month`, `signUps`, `upgrades`, `cancellations`, `receivedPaise`, `refundedPaise`, `incomePaise` |
| `upgradeRate60` | number or null | Share who upgraded within 60 days, from 0 to 1 |
| `cancelRateLastMonth` | number or null | Share of paid customers who cancelled last month, from 0 to 1 |

**System health**

| Field | Type | Meaning |
| --- | --- | --- |
| `failedJobs` | list | Each has `id`, `name`, `queue`, `error`, `attempts`, `failedAt` |
| `syncErrors` | list | Each has `id`, `code`, `platform`, `count`, `lastAt` |
| `backups` | list | Newest first. Each has `id`, `at`, `sizeMb`, `status` |
| `lastRestoreTestAt` | date and time | |

**Audit entry:** `id`, `staffName`, `action`, `target`, `reason`, `at`

**Task:** `id`, `title`, `done` (true or false), `createdAt`, `doneAt` (or null)

**Medicine:** all the fields of User 18, plus:

| Field | Type | Meaning |
| --- | --- | --- |
| `createdAt` | date and time | |
| `refill` | object or null | `low` (true when the stock ends within 5 days), `by` (the last dose the stock covers, or null). `null` when stock is not tracked |

`weekdays` is an empty list when not weekly, and `monthDay` is `null` when not monthly.

**Dose**

| Field | Type | Meaning |
| --- | --- | --- |
| `medicineId`, `name`, `unit`, `note` | text | |
| `amount` | number | |
| `dueAt` | date and time | |
| `status` | text | `upcoming`, `due`, `missed`, `taken` or `skipped`. A dose is `due` for 60 minutes, then `missed` |
| `answeredAt` | date and time or null | When it was marked |

### To decide before building the medicine and task APIs

Medicine times such as `08:00`, and "today" in both APIs, follow the customer's own clock. The demo reads it from the browser.
No API sends a time zone yet, so the backend needs one. Either save a time zone for each customer, or use India time for everyone.

## What is required

### To make the current screens work for real

1. **Laravel 13 API** on PHP 8.3 or later, with the 64 APIs above.
2. **MySQL database.** It must store admins, customers, consents, plans and limits, customer plans, payments, refunds,
   coupons, support requests, announcements, master lists, app settings, audit logs, tasks, medicines and medicine logs.
3. **Login security:** Laravel Sanctum cookies, hashed passwords, a real authenticator code for the admin, and login limits.
4. **Payment provider account.** The PRD proposes Razorpay Subscriptions. It needs a registered business.
5. **Email service** for verification, password reset, invoices and payment notices.
6. **Scheduled jobs** for trial endings, renewals, failed payments and backups.
7. **Hosting, domain and HTTPS.** The PRD wants a separate address for each panel.

After that, set `VITE_API_URL` as shown in `.env.example`. The panels then use the real API, and the demo data and demo
logins are left out of the build. No screen has been tested with a real API yet.

### Still to build in the web panels

- 9 more R1 modules, then R2, R3 and R4
- Invoice PDF download
- Coupon code at checkout
- Hindi and other languages. All text is in English now

### Needs the mobile app

Medicine alarms ring from the phone. The web panel only shows whether a dose is due, taken, skipped or missed.

### Decisions needed

| Decision | Used for now |
| --- | --- |
| Personal and Family prices | Samples: ₹199 and ₹399 a month, ₹1,990 and ₹3,990 a year |
| Upgrade during a paid period | Unused days are taken off the new price |
| GST | Shown as 18%, included in the price. An accountant should confirm |
| Privacy notice wording | A draft. A lawyer should confirm |
| Password rule | At least 8 characters |
| Payment provider and hosting | Not chosen |

## Where things are

| Item | Place |
| --- | --- |
| Admin screens | `src/features/` |
| User web panel | `src/customer/` |
| Admin APIs (demo) | `src/api/mock/server.ts` |
| Customer APIs (demo) | `src/api/mock/customer.ts` and `medicines.ts` |
| Data shapes for the backend | `src/api/types.ts` |
| Automated tests | `src/api/mock/server.test.ts`, 55 tests |
| Setup and technical notes | `README.md` |

To run the project: `npm install`, then `npm run dev`, then open `http://localhost:5173`.
