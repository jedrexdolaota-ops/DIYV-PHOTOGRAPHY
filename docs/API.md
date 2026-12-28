# FastAPI endpoint reference

Base URL: `http://127.0.0.1:8000`. Interactive OpenAPI docs are available at
`/docs`; all protected endpoints require `Authorization: Bearer <access_token>`.
Client and admin login responses contain `access_token` and `token_type: bearer`.
Tokens expire after eight hours.

## Authentication and public endpoints

| Method | Path | Access | Purpose |
| --- | --- | --- | --- |
| `GET` | `/health` | Public | API and MySQL health |
| `POST` | `/auth/register` | Public | Create a client account (`name`, `email`, `password`) |
| `POST` | `/auth/client/login` | Public | Authenticate a client |
| `POST` | `/auth/admin/login` | Public | Authenticate an administrator |
| `GET` | `/auth/me` | Bearer | Return the authenticated account |
| `GET` | `/public/logo` | Public | Current site logo path |
| `GET` | `/public/services` | Public | Active service list |
| `GET` | `/public/photos` | Public | Active portfolio photos |
| `GET` | `/services/names` | Public | Service keys and names |
| `GET` | `/availability?month=YYYY-MM` | Public | Available/booked/closed/past days for a month |
| `GET` | `/availability?date=YYYY-MM-DD` | Public | Availability for one date |
| `POST` | `/contact` | Public or client Bearer | Save a contact message; an optional client token links it to the account |

## Client endpoints

| Method | Path | Purpose |
| --- | --- | --- |
| `POST` | `/bookings` | Create a booking for the authenticated client. Body: `service`, `session_date`, optional `phone` and `vision`, and `location`. Name, email, and owner are taken from the authenticated account. |
| `GET` | `/users/me/bookings` | List the authenticated client's bookings |
| `DELETE` | `/bookings/{booking_id}` | Cancel the client's own pending or confirmed booking |
| `PUT` | `/users/me/profile` | Update the authenticated client's name, phone, bio, and optional password |
| `GET` | `/users/{user_id}/bookings` | Compatibility route; only the authenticated user's ID is accepted |
| `PUT` | `/users/{user_id}/profile` | Compatibility route; only the authenticated user's ID is accepted |

## Admin endpoints

| Method | Path | Purpose |
| --- | --- | --- |
| `GET` | `/admin/dashboard` | Booking, client, message, calendar, and report data. Optional query fields: `booking_month`, `report_month`, `report_status`, `report_service`, `booking_date`, and `month`. |
| `PATCH` | `/admin/bookings/{booking_id}` | Change a booking status |
| `PUT` | `/admin/availability/{date}` | Set body `{"unavailable": true}` to block a future date or `false` to reopen it |
| `GET` | `/admin/content` | Read all services, portfolio photos, and site logo |
| `POST` | `/admin/services` | Add a service; its stable service key is derived from its name |
| `PUT` | `/admin/services/{service_id}` | Update a service |
| `DELETE` | `/admin/services/{service_id}` | Delete a service |
| `POST` | `/admin/photos` | Add portfolio metadata for an uploaded image |
| `PUT` | `/admin/photos/{photo_id}` | Update portfolio metadata/image path |
| `DELETE` | `/admin/photos/{photo_id}` | Delete portfolio metadata |
| `PUT` | `/admin/logo` | Set body `{"path": "../uploads/logos/<32-hex>.<jpg|png|webp>"}` |
| `DELETE` | `/admin/logo` | Restore the default logo |

## Error responses

Errors use FastAPI's JSON `detail` response. `401` means missing, invalid, or
expired credentials; `403` means a valid account lacks the required role or
ownership; `404` means the target record does not exist; `409` means a duplicate
or booking/availability conflict; `422` means request validation failed; and
`503` means MySQL is not available. Other unexpected server errors remain
`500` responses.

All data queries use MySQL Connector/Python parameter binding. Authenticated
account IDs and roles come from validated JWT claims and are rechecked against
the database; callers cannot choose another client as a booking/profile owner.
