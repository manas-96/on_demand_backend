# On-Demand Service Platform API Documentation (v1)

Welcome to the official RESTful API documentation for the On-Demand Service Platform. All endpoints process requests and responses using standard JSON. Protected endpoints require a Laravel Sanctum Bearer Token.

---

## Table of Contents
1. [General Setup & Headers](#1-general-setup--headers)
2. [Authentication APIs](#2-authentication-apis)
   - [POST /api/v1/auth/register](#post-apiv1authregister)
   - [POST /api/v1/auth/login](#post-apiv1authlogin)
   - [GET /api/v1/auth/me](#get-apiv1authme)
   - [POST /api/v1/auth/logout](#post-apiv1authlogout)
   - [POST /api/v1/firebase/token](#post-apiv1firebasetoken)
3. [Customer APIs](#3-customer-apis)
   - [Public catalog (no login)](#public-catalog-no-login)
   - [GET /api/v1/customer/providers](#get-apiv1customerproviders)
   - [GET /api/v1/customer/requests](#get-apiv1customerrequests)
   - [POST /api/v1/customer/requests](#post-apiv1customerrequests)
   - [GET /api/v1/customer/requests/{id}](#get-apiv1customerrequestsid)
   - [GET /api/v1/customer/requests/{id}/bids](#get-apiv1customerrequestsidbids)
   - [POST /api/v1/customer/bids/{bidId}/negotiate](#post-apiv1customerbidsbididnegotiate)
   - [POST /api/v1/customer/bids/{bidId}/select](#post-apiv1customerbidsbididselect)
   - [POST /api/v1/customer/requests/{id}/reschedule](#post-apiv1customerrequestsidreschedule)
   - [POST /api/v1/customer/quotes/{quoteId}/approve](#post-apiv1customerquotesquoteidapprove)
   - [Two-phase payments (Stripe)](#two-phase-payments-stripe)
   - [POST /api/v1/customer/requests/{id}/payment-intent](#post-apiv1customerrequestsidpayment-intent)
   - [POST /api/v1/customer/requests/{id}/payment-confirm](#post-apiv1customerrequestsidpayment-confirm)
   - [GET /api/v1/customer/requests/{id}/payment-summary](#get-apiv1customerrequestsidpayment-summary)
   - [POST /api/v1/stripe/webhook](#post-apiv1stripewebhook)
4. [Service Provider APIs](#4-service-provider-apis)
   - [Access, ids and errors](#access-ids-and-errors)
   - [GET /api/v1/provider/dashboard](#get-apiv1providerdashboard)
   - [GET /api/v1/provider/requests](#get-apiv1providerrequests)
   - [GET /api/v1/provider/requests/{id}](#get-apiv1providerrequestsid)
   - [POST /api/v1/provider/requests/{id}/accept](#post-apiv1providerrequestsidaccept)
   - [POST /api/v1/provider/requests/{id}/assign-technician](#post-apiv1providerrequestsidassign-technician)
   - [GET /api/v1/provider/requests/{id}/technician-location](#get-apiv1providerrequestsidtechnician-location)
   - [GET /api/v1/provider/requests/{id}/invoice/download](#get-apiv1providerrequestsidinvoicedownload)
   - [POST /api/v1/provider/requests/{id}/bid](#post-apiv1providerrequestsidbid)
   - [POST /api/v1/provider/quotes/{quoteId}/approve](#post-apiv1providerquotesquoteidapprove)
   - [PUT /api/v1/provider/quotes/{quoteId}](#put-apiv1providerquotesquoteid)
   - [Technicians](#technicians)
   - [GET /api/v1/provider/earnings](#get-apiv1providerearnings)
   - [Profile](#profile)
   - [GET /api/v1/provider/support/bookings](#get-apiv1providersupportbookings)
   - ["I also do jobs" (self technician)](#i-also-do-jobs-self-technician)
5. [Field Technician APIs](#5-field-technician-apis)
   - [GET /api/v1/technician/jobs](#get-apiv1technicianjobs)
   - [GET /api/v1/technician/jobs/{assignmentId}](#get-apiv1technicianjobsassignmentid)
   - [POST /api/v1/technician/jobs/{assignmentId}/accept](#post-apiv1technicianjobsassignmentidaccept)
   - [POST /api/v1/technician/jobs/{assignmentId}/arrive](#post-apiv1technicianjobsassignmentidarrive)
   - [POST /api/v1/technician/jobs/{assignmentId}/inspection](#post-apiv1technicianjobsassignmentidinspection)
   - [POST /api/v1/technician/jobs/{assignmentId}/progress](#post-apiv1technicianjobsassignmentidprogress)
   - [POST /api/v1/technician/jobs/{assignmentId}/complete](#post-apiv1technicianjobsassignmentidcomplete)

---

## 1. General Setup & Headers

### Base URL
`http://localhost:8000/api/v1`

### Required Headers
For **Unprotected Endpoints**:
```http
Content-Type: application/json
Accept: application/json
```

For **Protected Endpoints** (requires Bearer Token):
```http
Authorization: Bearer <YOUR_SANCTUM_TOKEN>
Content-Type: application/json
Accept: application/json
```

---


### Timezones
- All timestamps in responses are **UTC**, ISO 8601 (e.g. `2026-11-04T23:00:00+00:00`). Apps convert them to the device zone for display.
- `preferred_date` (`YYYY-MM-DD`) and `preferred_start_time` / `preferred_end_time` (`HH:MM`) are the customer's **local wall-clock** values and are never converted.
- Apps send `X-Timezone: <IANA zone>` (e.g. `America/Chicago`) on every request. The backend uses it for "today" / "this week" filters and saves it as the booking's `timezone` when a request is created (an explicit `timezone` field in `POST /customer/requests` wins). Unknown values are ignored.
- Business rules for a booking (e.g. technician assignment unlocking on `preferred_date`) use the booking's `timezone`. Web panels, emails and PDFs use `DISPLAY_TIMEZONE` (default `America/New_York`).

### Accounts and roles
- One email (or phone) can own **one account per role**: e.g. `x@x.com` can be a customer and a provider at the same time, but never two customers. These are separate accounts with separate passwords, OTP codes and tokens.
- Send `role` (`customer` | `provider` | `technician` | `admin`) with **every** auth call — `register` (only `customer` is accepted), `login`, `verify-email-otp`, `resend-email-otp`, `forgot-password`, `reset-password` — so the backend picks the right account. If `role` is omitted and the email has several accounts, the customer account is used (for older app builds).
- Login with the right password for a *different* role returns `403` "Access denied. Account is not registered as a {role}."
- The provider web panel signs in admin/provider accounts only (admin first if an email has both).
- A customer's request is never offered to a provider company owned by the same email, and a direct request to it is rejected with `422` "You cannot book your own company."

## 2. Authentication APIs

### POST `/api/v1/auth/register`
- **Scenario**: Customer sign-up (customer app). Customers only: providers use [`POST /api/v1/provider/register`](#post-apiv1providerregister) and technicians are added by their provider.
- **Payload**: `name` *(required)*, `email` *(required, unique among customers)*, `phone` *(optional, unique among customers)*, `password` + `password_confirmation`, `role` *(optional, only `customer`)*.
- **Success (`201`)**: `{ "success": true, "message": "Registration successful. A verification code has been sent to your email address.", "data": { "email": "john@example.com", "requires_verification": true } }`. Then `POST /api/v1/auth/verify-email-otp` returns the token.
- **Errors**: `422`; `role` other than `customer` fails with `errors.role`. `429` with `success: false` and a `message` when 5 accounts were already created from the same network in the last hour (shared with the web sign-up; mistakes don't count), or after 30 requests in a minute.

---

### POST `/api/v1/auth/login`
- **Scenario**: User (Customer, Provider, or Technician) logs in with email and password to obtain a Sanctum access token.
- **Headers**: `Content-Type: application/json`, `Accept: application/json`
- **Payload Schema**:
  - `email` *(string, required)*: Registered user email address.
  - `password` *(string, required)*: User account password.
- **Request Example**:
```json
{
  "email": "customer@example.com",
  "password": "password123"
}
```
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Login successful.",
  "data": {
    "token": "1|Q8K9zXwY0M1a2b3c4d5e6f7g8h9i0j1k2l3m4n5o",
    "user": {
      "id": 5,
      "name": "Jane Doe",
      "email": "customer@example.com",
      "role": "customer",
      "phone": "+15551234567",
      "avatar": null,
      "is_active": true,
      "created_at": "2026-09-04T12:00:00.000000Z"
    }
  }
}
```
- **Error Response (`401 Unauthorized`)**:
```json
{
  "success": false,
  "message": "Invalid email or password credentials."
}
```

---

### GET `/api/v1/auth/me`
- **Scenario**: App startup check to verify active Bearer token and retrieve the logged-in user profile.
- **Headers**: `Authorization: Bearer <TOKEN>`, `Accept: application/json`
- **Payload**: *None*
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "User profile retrieved.",
  "data": {
    "id": 5,
    "name": "Jane Doe",
    "email": "customer@example.com",
    "role": "customer",
    "phone": "+15551234567",
    "avatar": null,
    "is_active": true,
    "created_at": "2026-09-04T12:00:00.000000Z"
  }
}
```
- **Provider accounts** also carry a `provider` block (absent for other roles). The app shows the provider screens only when `can_use_panel` is true; otherwise a "verify email" or "awaiting approval" screen. `can_do_jobs` is true when the provider has "I also do jobs" on, and the app then offers the technician (work-mode) screens with the same token:
```json
"provider": {
  "company_name": "Acme Repairs",
  "email_verified": true,
  "is_approved": true,
  "can_use_panel": true,
  "can_do_jobs": false
}
```

---

### POST `/api/v1/auth/logout`
- **Scenario**: Revokes the user's current Sanctum access token upon logging out.
- **Headers**: `Authorization: Bearer <TOKEN>`, `Accept: application/json`
- **Payload**: *None*
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Logged out successfully."
}
```

### POST `/api/v1/firebase/token`
- **Scenario**: Sign in to Firebase as the logged-in user before using Firestore (chat, support tickets, technician location). Call it after login and when the app starts with a saved login, then pass the token to `FirebaseAuth.instance.signInWithCustomToken(token)`. Sign out of Firebase on logout.
- **Headers**: `Authorization: Bearer <TOKEN>`, `Accept: application/json`
- **Payload**: *None*
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Firebase token issued.",
  "data": {
    "token": "eyJhbGciOiJSUzI1NiIsInR5cCI6IkpXVCJ9...",
    "uid": "45",
    "role": "customer",
    "project_id": "on-demand-3834d",
    "expires_in": 3600
  }
}
```
- `uid` is the backend user id as text, the same value stored in Firestore as `customer_id` / `sender_id`. Each role account (same email, different role) has its own id. In Firestore rules: `request.auth.uid`, `request.auth.token.role`, `request.auth.token.user_id`.
- `token` must be exchanged within `expires_in` seconds. After sign-in the Firebase SDK keeps the session and refreshes it; request a new custom token only when signing in again.
- **Errors**: `401` without a valid login; `403` `Your account is deactivated.`; `503` `Firebase sign-in is not available right now.` (service account missing on the server). Rate limit: 30 per minute.
- **Web panels** use the same endpoint at `POST /firebase/token` with the browser session (send the CSRF token as `X-CSRF-TOKEN`).

---

## 3. Customer APIs

### Public catalog (no login)
Guests can browse before signing in, so these read-only endpoints need **no token** (a token is accepted and ignored). Rate limit: 300 requests per minute per IP.

| Endpoint | Returns |
|---|---|
| `GET /api/v1/customer/categories` | Active parent categories (`?search=`) |
| `GET /api/v1/customer/categories/{id}` | One category with its subcategories |
| `GET /api/v1/customer/categories/{id}/subcategories` | Active subcategories (`?search=`) |
| `GET /api/v1/customer/banners` | Active home banners |
| `GET /api/v1/customer/videos` | Active promotional videos |
| `GET /api/v1/customer/providers` | Approved providers near a location for a category; see [below](#get-apiv1customerproviders) |

Every other `/customer/*` endpoint (bookings, addresses, payments, reviews) still requires `Authorization: Bearer <TOKEN>` and returns `401` without it.

### GET `/api/v1/customer/providers`
- **Scenario**: The request form lists the pros who can take the job at the chosen address, so the customer can book one directly (`request_type: "direct"`) or send the request to all of them (`broadcast`).
- **Auth**: Public. When a customer token is sent, that customer's own provider company (same email) is left out, as it can't be booked.
- **Query parameters** (all optional):
  - `latitude`, `longitude`: with both, only providers whose service radius covers the point are returned, nearest first, with `distance` / `distance_km` / `eta`. Without them, `distance`, `distance_km` and `eta` are `null`.
  - `category_id`, `sub_category_id`: only providers offering that category (its parent and sibling services count too). Send the ids, not the name.
  - `service_id`: only providers offering that service (used when no category is sent).
  - `radius` (km, 0.1–500): use this radius instead of each provider's own service radius.
- Only approved providers that accept jobs and whose account is active are listed.
- **Response `200`**:
```json
{
  "success": true,
  "message": "Active providers retrieved successfully.",
  "data": [
    {
      "id": "PRV-3",
      "provider_id": 3,
      "user_id": 43,
      "name": "Tarak Banerjee",
      "company_name": "Ycrainx",
      "provider_type": "company",
      "is_independent": false,
      "address": "12 Park Street",
      "rating": "4.5",
      "reviews_count": 2,
      "jobs_count": 2,
      "distance": "Under 1 km away",
      "distance_km": 0.4,
      "eta": "~11 mins arrival",
      "category": "Plumbing",
      "latitude": 23.5047213,
      "longitude": 87.3534635,
      "service_radius_km": 25
    }
  ]
}
```
- `is_independent: true` marks an independent pro (one person, `company_name` is their own name): show an "Independent pro" badge.
- `user_id` is the provider's account id: send it as `target_provider_id` to book this provider directly. (`provider_id` is the provider profile id and is **not** accepted there.)
- `rating` is the average review score with one decimal, or `null` when the provider has no reviews yet (show "New"). `reviews_count` counts reviews; `jobs_count` counts completed jobs.

### GET `/api/v1/customer/requests`
- **Scenario**: Customer retrieves a paginated list of their own service requests.
- **Headers**: `Authorization: Bearer <TOKEN>`, `Accept: application/json`
- **Query Parameters**: `page` *(integer, optional, default: 1)*
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Service requests retrieved successfully.",
  "data": [
    {
      "id": 12,
      "request_number": "SR-20260905-8812",
      "customer_id": 5,
      "service_category_id": 1,
      "category": {
        "id": 1,
        "name": "Plumbing",
        "slug": "plumbing",
        "icon": "plumbing",
        "image": null
      },
      "service_id": null,
      "service": null,
      "request_type": "broadcast",
      "description": "Kitchen sink pipe dripping heavily under the counter.",
      "address_line": "742 Evergreen Terrace, Sector 4",
      "latitude": 28.6139,
      "longitude": 77.209,
      "preferred_date": "2026-09-06",
      "priority": "normal",
      "status": "submitted",
      "created_at": "2026-09-05T00:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "last_page": 1,
    "total": 1
  }
}
```

---

### POST `/api/v1/customer/requests`
- **Scenario**: Customer selects a service category and specifies job requirements (address, description, date/time) to broadcast a job request or target a specific provider directly.
- **Deposit**: The request is created with status `pending_payment` and a server-computed `deposit_amount` (the sub-category / category minimum booking charge). It is **not** sent to providers until the deposit is paid via [`payment-intent`](#post-apiv1customerrequestsidpayment-intent) with `type: "deposit"`.
- **Headers**: `Authorization: Bearer <TOKEN>`, `Accept: application/json`
- **Payload Schema**:
  - `service_category_id` *(integer, required)*: Valid category ID from `service_categories` table.
  - `service_id` *(integer, optional)*: Optional specific service ID.
  - `request_type` *(string, required)*: Must be `'broadcast'` or `'direct'`.
  - `target_provider_id` *(integer, required_if: request_type=direct)*: The chosen provider's `user_id` from [`GET /customer/providers`](#get-apiv1customerproviders). After the deposit is paid only that provider is invited; if they can no longer take jobs (e.g. no longer approved), the request goes to all matching providers instead.
  - `description` *(string, required, max: 2000)*: Detailed job requirements.
  - `address_line` *(string, required, max: 500)*: Customer location address line.
  - `latitude` *(number, required, between -90 and 90)*: Location latitude.
  - `longitude` *(number, required, between -180 and 180)*: Location longitude.
  - `preferred_date` *(string, required, format: YYYY-MM-DD, after_or_equal: today)*: Preferred service date.
  - `preferred_start_time` *(string, optional, format: HH:MM)*: Window start time.
  - `preferred_end_time` *(string, optional, format: HH:MM)*: Window end time.
  - `priority` *(string, optional, in: low, normal, high, urgent)*: Priority level.
  - `timezone` *(string, optional, IANA zone e.g. `America/Chicago`)*: Customer's zone. Defaults to the `X-Timezone` header, then `DISPLAY_TIMEZONE`.
  - `is_for_other` *(boolean, optional, default false)*: Booking for someone else. The caller stays the owner: they approve quotes and extra charges, pay, chat and review.
  - `contact_name` *(string, required if `is_for_other` is true, max: 120)*: Name of the person the technician meets on site.
  - `contact_phone` *(string, required if `is_for_other` is true, 7-20 chars of digits, spaces, `+`, `-`, `()`)*: Their phone number.
  - When `is_for_other` is false or missing, `contact_name` / `contact_phone` sent by the client are ignored and the booker's own name and phone are stored instead, so the on-site contact is always filled.
- **Request Example**:
```json
{
  "service_category_id": 1,
  "request_type": "broadcast",
  "target_provider_id": null,
  "description": "Kitchen sink pipe dripping heavily under the counter.",
  "address_line": "742 Evergreen Terrace, Sector 4",
  "latitude": 28.6139,
  "longitude": 77.2090,
  "preferred_date": "2026-09-06",
  "preferred_start_time": "10:00",
  "preferred_end_time": "12:00",
  "priority": "normal",
  "is_for_other": true,
  "contact_name": "Anita Sharma",
  "contact_phone": "+1 555 010 0099"
}
```
- **Success Response (`201 Created`)**:
```json
{
  "success": true,
  "message": "Service request created. Pay the booking deposit to confirm it.",
  "data": {
    "id": 12,
    "request_number": "SR-20260905-8812",
    "customer_id": 5,
    "service_category_id": 1,
    "category": {
      "id": 1,
      "name": "Plumbing",
      "slug": "plumbing",
      "icon": "plumbing",
      "image": null
    },
    "service_id": null,
    "service": null,
    "request_type": "broadcast",
    "description": "Kitchen sink pipe dripping heavily under the counter.",
    "address_line": "742 Evergreen Terrace, Sector 4",
    "latitude": 28.6139,
    "longitude": 77.209,
    "is_for_other": true,
    "contact_name": "Anita Sharma",
    "contact_phone": "+1 555 010 0099",
    "preferred_date": "2026-09-06",
    "priority": "normal",
    "status": "pending_payment",
    "payment_status": "deposit_pending",
    "deposit_amount": 50.0,
    "deposit_paid": false,
    "deposit_paid_at": null,
    "upfront_deposit_paid": 0.0,
    "invoice_id": null,
    "invoice_total": null,
    "balance_due": 0.0,
    "created_at": "2026-09-05T00:00:00.000000Z"
  }
}
```
- **Payment fields on every ServiceRequest resource**: `payment_status` is `deposit_pending` → `deposit_paid` → `paid`. `upfront_deposit_paid` is the deposit actually collected (0 until paid). `balance_due` is invoice total (excluding tip) minus the paid deposit.
- **Validation Error Response (`422 Unprocessable Content`)**:
```json
{
  "message": "The service category id field is required.",
  "errors": {
    "service_category_id": ["The service category id field is required."]
  }
}
```

---

### GET `/api/v1/customer/requests/{id}`
- **Scenario**: Customer views detailed information for a single service request.
- **Headers**: `Authorization: Bearer <TOKEN>`, `Accept: application/json`
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Request details retrieved.",
  "data": {
    "id": 12,
    "request_number": "SR-20260905-8812",
    "customer_id": 5,
    "service_category_id": 1,
    "category": {
      "id": 1,
      "name": "Plumbing",
      "slug": "plumbing",
      "icon": "plumbing",
      "image": null
    },
    "service_id": null,
    "service": null,
    "request_type": "broadcast",
    "description": "Kitchen sink pipe dripping heavily under the counter.",
    "address_line": "742 Evergreen Terrace, Sector 4",
    "latitude": 28.6139,
    "longitude": 77.209,
    "preferred_date": "2026-09-06",
    "priority": "normal",
    "status": "submitted",
    "created_at": "2026-09-05T00:00:00.000000Z"
  }
}
```

---

### GET `/api/v1/customer/requests/{id}/bids`
- **Scenario**: Customer inspects bids and price proposals submitted by service providers.
- **Headers**: `Authorization: Bearer <TOKEN>`, `Accept: application/json`
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Bids retrieved.",
  "data": [
    {
      "id": 4,
      "service_request_id": 12,
      "provider_id": 8,
      "provider": {
        "id": 8,
        "name": "Apex Plumbing Services",
        "email": "apex@example.com",
        "role": "provider",
        "phone": "+15559876543",
        "avatar": null,
        "is_active": true,
        "created_at": "2026-09-01T10:00:00.000000Z"
      },
      "amount": 140.0,
      "estimated_duration": "2 hours",
      "availability_date": "2026-09-06",
      "message": "We can dispatch a plumber tomorrow morning.",
      "status": "submitted",
      "expires_at": null,
      "created_at": "2026-09-05T00:01:00.000000Z"
    }
  ]
}
```

---

### POST `/api/v1/customer/bids/{bidId}/negotiate`
- **Scenario**: Customer submits a price counter-offer on a provider's bid.
- **Headers**: `Authorization: Bearer <TOKEN>`, `Accept: application/json`
- **Payload Schema**:
  - `amount` *(number, required, min: 1)*: Counter-offer price amount.
  - `message` *(string, optional)*: Counter-offer note.
- **Request Example**:
```json
{
  "amount": 125.00,
  "message": "Can you do $125 if we schedule for 10:00 AM?"
}
```
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Counter offer submitted successfully.",
  "data": {
    "id": 9,
    "provider_bid_id": 4,
    "sender_type": "customer",
    "sender_id": 5,
    "amount": 125.0,
    "message": "Can you do $125 if we schedule for 10:00 AM?",
    "status": "pending",
    "updated_at": "2026-09-05T00:02:00.000000Z",
    "created_at": "2026-09-05T00:02:00.000000Z"
  }
}
```

---

### POST `/api/v1/customer/bids/{bidId}/select`
- **Scenario**: Customer accepts a provider's bid. Automatically marks the winning bid as `'accepted'`, sets request status to `'awarded'`, and marks competitor bids as `'rejected'`.
- **Headers**: `Authorization: Bearer <TOKEN>`, `Accept: application/json`
- **Payload**: *None*
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Provider bid selected successfully."
}
```

---

### POST `/api/v1/customer/requests/{id}/reschedule`
- **Scenario**: Customer moves their booking to a new date/time from the booking details page.
- **Headers**: `Authorization: Bearer <TOKEN>`, `Accept: application/json`
- **Payload**:
```json
{ "preferred_date": "2026-12-02", "preferred_start_time": "14:00", "preferred_end_time": "16:00" }
```
  - `preferred_date` *(required, `YYYY-MM-DD`)*, `preferred_start_time` / `preferred_end_time` *(optional, `HH:MM`)*: customer's local wall-clock values, like when creating the request.
- **Rules**:
  - Allowed until **24 hours before the current scheduled start**, worked out in the booking's `timezone` (no start time → start of that day). E.g. booked for Nov 30, 10:00 PM → can change until Nov 29, 10:00 PM.
  - Not allowed once the booking is `in_progress`, `completed` or `cancelled`.
  - The new slot must be in the future and differ from the current one.
- **Effect**: Updates the schedule, then emails **and push-notifies** the booking's provider (assigned provider, or the one chosen for a direct request) and the assigned technician, if any (push title "Booking Rescheduled", payload `screen: booking_details`). A broadcast request no provider has taken yet notifies no one.
- **Success Response (`200 OK`)**: `{ "success": true, "message": "Booking rescheduled. Your provider has been notified.", "data": { ...service request... } }`
- **Errors (`422`)**, in `message`:
  - "Bookings can only be rescheduled up to 24 hours before the scheduled time."
  - "This booking can no longer be rescheduled."
  - "Please choose a date and time in the future."
  - "Your booking is already scheduled for that date and time."
- `404` if the booking isn't the caller's.
- **Related fields on every service request**: `can_reschedule` *(bool)* and `reschedule_deadline` *(ISO 8601 UTC, or null)*. Apps show the "Change date & time" action from `can_reschedule` instead of computing the rule themselves.

---

### POST `/api/v1/customer/quotes/{quoteId}/approve`
- **Scenario**: Customer approves a post-inspection commercial quote generated by provider/technician.
- **Headers**: `Authorization: Bearer <TOKEN>`, `Accept: application/json`
- **Payload**: *None*
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Commercial quote approved successfully.",
  "data": {
    "id": 3,
    "service_request_id": 12,
    "provider_id": 8,
    "technician_id": 15,
    "labor_subtotal": 100.0,
    "material_subtotal": 25.0,
    "tax": "6.25",
    "discount": 0.0,
    "total": 131.25,
    "notes": "P-trap replacement labor and parts.",
    "status": "approved",
    "created_at": "2026-09-05T00:03:00.000000Z"
  }
}
```
- **`{quoteId}`**: the quote id, or the booking's id / `request_number` (approves that booking's latest quote). Only the signed-in customer's own bookings are matched.
- **Errors**:
  - `404` "Quotation not found." — no matching quote on one of your bookings.
  - `422` "Quote must be approved by provider before customer approval." — the provider has not signed off the quote yet.
  - `422` "This quotation is no longer awaiting your approval." — the quote is already approved or rejected.

---

### Two-phase payments (Stripe)
Customers pay online only (no cash). Every amount is computed by the backend; the app never sends an amount.

| Phase | When | Amount |
|---|---|---|
| `deposit` | Right after `POST /customer/requests` | `deposit_amount` (category minimum booking charge) |
| `balance` | After the technician completes the job (invoice issued) | invoice total − deposit paid + optional tip |

Flow for each phase:
1. `POST /customer/requests/{id}/payment-intent` → returns a Stripe `client_secret` and `publishable_key`.
2. App presents the Stripe PaymentSheet with that `client_secret`.
3. `POST /customer/requests/{id}/payment-confirm` with the `payment_intent_id`. The backend re-fetches the PaymentIntent from Stripe and applies it. The Stripe webhook applies the same result independently; both are idempotent.

On deposit success the request moves `pending_payment` → `submitted` and is sent to providers. On balance success the invoice becomes `paid` and provider earnings / tip are recorded.

The old `POST /customer/requests/{id}/pay`, `POST /customer/invoices/{invoiceId}/pay` and technician `POST /technician/jobs/{id}/settle` endpoints were removed.

---

### POST `/api/v1/customer/requests/{id}/payment-intent`
- **Headers**: `Authorization: Bearer <TOKEN>`, `Accept: application/json`
- **Payload Schema**:
  - `type` *(string, required, in: `deposit`, `balance`)*
  - `tip_amount` *(number, optional, min: 0; balance only)*
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Payment intent ready.",
  "data": {
    "requires_payment": true,
    "gateway": "stripe",
    "payment_type": "balance",
    "payment_id": 14,
    "payment_intent_id": "pi_3QabcXYZ",
    "client_secret": "pi_3QabcXYZ_secret_123",
    "publishable_key": "pk_live_...",
    "amount": 160.0,
    "currency": "usd",
    "breakdown": { "invoice_id": 9, "balance_due": 150.0, "tip_amount": 10.0 },
    "service_request_id": 12
  }
}
```
- Calling it again for the same amount reuses the open PaymentIntent; a different tip cancels the old one and creates a new one.
- If the deposit already covers the invoice and no tip is added, `requires_payment` is `false`, the invoice is marked paid, and the payment summary fields are returned instead.
- **Errors (`422`)**: deposit already paid, request not in `pending_payment`, balance requested before the job is completed, or already paid in full.

---

### POST `/api/v1/customer/requests/{id}/payment-confirm`
- **Payload Schema**: `payment_intent_id` *(string, required)*
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Deposit received. Your request has been sent to providers.",
  "data": {
    "payment_id": 13,
    "payment_type": "deposit",
    "amount": 50.0,
    "summary": { "...": "same shape as payment-summary" }
  }
}
```
- **`409 Conflict`**: the PaymentIntent has not succeeded yet (e.g. the sheet was closed or 3-D Secure is still pending). Retry or poll `payment-summary`.

---

### GET `/api/v1/customer/requests/{id}/payment-summary`
```json
{
  "success": true,
  "data": {
    "service_request_id": 12,
    "currency": "usd",
    "deposit_amount": 50.0,
    "deposit_paid": true,
    "deposit_paid_at": "2026-11-24T10:00:00+00:00",
    "invoice_id": 9,
    "invoice_total": 200.0,
    "balance_due": 150.0,
    "can_pay_balance": true,
    "is_paid": false,
    "payment_status": "deposit_paid"
  }
}
```

---

### POST `/api/v1/stripe/webhook`
- Public endpoint for Stripe, verified with the `Stripe-Signature` header (`STRIPE_WEBHOOK_SECRET`). Handles `payment_intent.succeeded`, `payment_intent.payment_failed`, `payment_intent.canceled`. Responds `400` for an invalid signature.
- Backend env: `STRIPE_KEY`, `STRIPE_SECRET`, `STRIPE_WEBHOOK_SECRET`, `STRIPE_CURRENCY` (default `usd`).

#### Fake payment mode (development, before a Stripe account exists)
- `PAYMENT_DRIVER=fake` makes every PaymentIntent succeed instantly with no Stripe keys. `payment-intent` returns `"gateway": "fake"` and `publishable_key: null`; the app skips the payment sheet and calls `payment-confirm` directly. Payment rows are stored with `payment_gateway = "fake"`.
- Refused when `APP_ENV=production` unless `PAYMENT_ALLOW_FAKE_IN_PRODUCTION=true` (only for a non-public test server).
- Switch to real payments with `PAYMENT_DRIVER=stripe` plus the `STRIPE_*` keys; no app changes needed.

---

## 4. Service Provider APIs

The provider mobile app (inside the technician app) uses these; they mirror the provider web panel and share its services.

### Access, ids and errors
- **Login**: `POST /api/v1/auth/login` with `"role": "provider"`.
- **Sign-up**: [`POST /api/v1/provider/register`](#post-apiv1providerregister), then `POST /api/v1/auth/verify-email-otp` with `"role": "provider"` (returns the token and notifies admins). Until an admin approves the account, provider calls answer `provider_pending_approval`.
- **Provider types**: `company` (has technicians) or `individual` ("Independent pro": one person who does every job). `provider_type` is in `auth/login`/`auth/me` (`user.provider.provider_type`) and in `GET /provider/profile`. An individual's own technician profile is switched on at approval and stays on; they cannot add technicians (`403`, `code: individual_provider`) until they [switch to a company](#post-apiv1providerprofileupgrade-to-company). A technician on a company's team cannot register as an individual, and a company cannot add someone registered as an individual.
- **Headers**: `Authorization: Bearer <TOKEN>`, `Accept: application/json` on every call.
- **Who may call**: active provider accounts with a verified email and an admin-approved company. Otherwise `403` with a `code`:

| `code` | Meaning | App behaviour |
|---|---|---|
| `not_provider` | Token belongs to another role | Sign out |
| `account_deactivated` | Account switched off by admin | Sign out |
| `provider_email_unverified` | Email not verified | Show "verify email on the web" screen |
| `provider_pending_approval` | Awaiting admin approval | Show "awaiting approval" screen |

```json
{ "success": false, "code": "provider_pending_approval", "message": "Your provider account is awaiting admin approval." }
```
- **`{id}` in `/requests/{id}/...`** is the **service request id** or its **request number** (e.g. `SR-20260905-8812`, as sent in push `booking_id`). It is never the invitation id. Bookings the provider is not invited to, targeted by, or assigned to return `404`.
- **Business refusals** return `422` (or `403`) with `success: false` and a `message`; validation errors use Laravel's standard `422` `errors` object.
- **Lists** return `data` plus `meta: { current_page, last_page, total }`; pass `page` and optionally `per_page` (max 50).

---

### POST `/api/v1/provider/register`
- **Scenario**: A company or an independent pro signs up from the technician app (the web form at `/register/provider` takes the same fields).
- **Auth**: Public. Throttled to 5 per 10 minutes. Send as `multipart/form-data`.
- **Payload**:
  - `provider_type` *(`company` | `individual`, default `company`)*
  - `company_name` *(string, required for `company`)*; individuals are listed under `name`.
  - `business_registration` *(string, optional, companies: registration / EIN number)*
  - `name` *(required)*, `email` *(required, unique among providers)*, `phone` *(required for `individual`, unique among providers)*, `password` + `password_confirmation`
  - `address` *(required)*, `latitude`, `longitude` *(required: the business / home base pin)*, `service_radius_km` *(1–500)*
  - `categories[]` *(required, top-level service category ids; their sub-category services are included)*
  - Documents (files, max 10 MB; jpg/png/webp, or pdf except the photo):

| Field | `company` | `individual` |
|---|---|---|
| `documents_government_id` (government-issued photo ID) | required | required |
| `documents_photo` (a photo of the person, image only) | — | required |
| `documents_liability_insurance` (general liability insurance certificate, COI) | required | — |
| `documents_business_registration` (business registration / EIN proof) | required | — |

- **Success (`201`)**:
```json
{ "success": true, "message": "Registration received. Enter the code we emailed you; our team will then review your documents.", "data": { "email": "sam@example.com", "role": "provider", "provider_type": "individual", "requires_verification": true } }
```
- **Errors**: `422` validation (`errors` keyed by field, e.g. `documents_photo`). `email`/`phone` is refused for an individual when it belongs to a technician on a company's team.

---

### GET `/api/v1/provider/dashboard`
- **Scenario**: Home screen figures.
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Provider dashboard retrieved.",
  "data": {
    "summary": {
      "total_technicians": 3,
      "active_bids": 0,
      "won_jobs": 0,
      "assigned_jobs": 1,
      "completed_jobs": 12,
      "total_net_earnings": 1840.5
    },
    "job_status_distribution": { "Assigned": 1, "Accepted": 0, "In Progress": 2, "Completed": 12 },
    "earnings_trend": [ { "month": "Nov 2026", "gross": 2100.0, "fee": 210.0, "net": 1890.0 } ],
    "incoming_requests": [ "…booking objects (see below), up to 6" ],
    "recent_assignments": [ "…booking objects with `assignment`, up to 5" ]
  }
}
```

---

### GET `/api/v1/provider/requests`
- **Scenario**: Requests tabs.
- **Query Parameters**:
  - `tab` *(optional, `incoming` | `accepted`, default `incoming`)*: `incoming` = invitations not yet acted on; `accepted` = selected/accepted or assigned.
  - `status` *(optional, accepted tab)*: service request status filter (`selected`/`accepted` group awarded-like states).
  - `search` *(optional)*: request number, description, address, customer name/phone/email, category or service name.
- **Booking object** (used in lists and as the base of the detail):
```json
{
  "id": 12,
  "request_number": "SR-20260905-8812",
  "status": "invited",
  "request_type": "broadcast",
  "description": "Kitchen sink pipe dripping heavily under the counter.",
  "address_line": "12 Market St",
  "latitude": 12.9716,
  "longitude": 77.5946,
  "is_for_other": true,
  "contact_name": "Anita Sharma",
  "contact_phone": "+1 555 010 0099",
  "preferred_date": "2026-09-06",
  "preferred_start_time": "09:00:00",
  "preferred_end_time": "12:00:00",
  "timezone": "Asia/Kolkata",
  "category": { "id": 1, "name": "Plumbing" },
  "sub_category": { "id": 4, "name": "Leaks" },
  "service": { "id": 9, "name": "Pipe repair" },
  "customer": { "id": 5, "name": "Jane Doe", "phone": "+15551234567", "email": "jane@example.com" },
  "invitation": { "id": 18, "status": "sent", "sent_at": "2026-09-05T00:00:00+00:00", "expires_at": "2026-09-06T00:00:00+00:00" },
  "assignment": { "id": 8, "status": "assigned", "assigned_at": "…", "technician": { "id": 15, "name": "Tom Tech", "phone": "…" } },
  "can_assign_technician": false,
  "assignment_unlock_date": "2026-09-06",
  "created_at": "2026-09-05T00:00:00+00:00"
}
```
`invitation` / `assignment` are `null` when there is none (`assignment` is only included on the accepted tab and detail). `can_assign_technician` is false until the booking's local date; `assignment_unlock_date` then says when it opens.

---

### GET `/api/v1/provider/requests/{id}`
- **Scenario**: Request detail screen. Returns the booking object plus:
```json
{
  "photos": ["https://…/storage/requests/a.jpg"],
  "is_accepted": false,
  "can_accept": true,
  "assignable_technicians": [ "…technician objects (active + approved)" ],
  "quote": { "id": 3, "labor_subtotal": 120.0, "material_subtotal": 0.0, "tax": 6.0, "discount": 0.0, "total": 126.0, "is_approved_by_provider": false, "items": [ … ] },
  "inspections": [ { "id": 1, "technician": { "id": 15, "name": "Tom Tech" }, "technical_notes": "…", "estimated_labor_hours": 2.0, "estimated_material_cost": 30.0, "photos": [ "…" ], "created_at": "…" } ],
  "progress_updates": [ { "id": 2, "technician": { … }, "progress_percentage": 100, "description": "Done", "photos": [ "…" ], "created_at": "…" } ],
  "payment": {
    "deposit_paid": 25.0,
    "is_paid": true,
    "invoice": { "id": 2, "invoice_number": "INV-000012", "status": "paid", "subtotal": 120.0, "tax": 6.0, "discount": 0.0, "tip_amount": 5.0, "total": 131.0 },
    "settlement": { "gross_amount": 131.0, "platform_fee": 12.0, "net_amount": 119.0 }
  }
}
```
`settlement` is the provider's earnings row for this booking (`null` until paid).

---

### POST `/api/v1/provider/requests/{id}/accept`
- **Scenario**: Accept the invitation; the booking becomes `awarded` to this provider and the customer is notified (push + email).
- **Payload**: *None*
- **Success Response (`200 OK`)**: the request detail (as above) with `is_accepted: true`.
- **Repeat calls** on an invitation already accepted are harmless (no repeat notifications).
- **Errors**:
  - `403`: the provider has no invitation on the booking.
  - `422`: the invitation is closed (declined / expired / rejected), or the booking is cancelled or completed.
  - `409`: another provider already has the booking (accepted it, was assigned it, or it was booked directly with them).
- The detail's `can_accept` applies the same rules, so the app can hide the button instead of hitting these errors.

---

### POST `/api/v1/provider/requests/{id}/assign-technician`
- **Scenario**: Assign (or change) the **primary** technician: the one who leads the job (inspection, quote, completion). The booking becomes `assigned`; customer and technician are notified. Promoting a crew helper takes them off the helper list.
- **Payload**: `technician_id` *(integer, required)*: the technician's **user id** (`user_id` in the technician object).
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Technician assigned successfully.",
  "data": { "id": 8, "service_request_id": 12, "provider_id": 8, "technician_id": 15, "assigned_at": "…", "status": "assigned" }
}
```
- **Errors** (`422`): assignment still locked (`unlock_date` included), or the technician is inactive / not in the provider's fleet:
```json
{ "success": false, "message": "Technician assignment is locked until the scheduled booking date (Sep 06, 2026).", "unlock_date": "2026-09-06" }
```

---

### GET `/api/v1/provider/requests/{id}/technician-location`
- **Scenario**: Live map of the assigned technician (poll while en route).
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Technician location retrieved.",
  "data": {
    "assigned": true,
    "technician_id": 15,
    "technician_name": "Tom Tech",
    "technician_email": "tom@example.com",
    "technician_phone": "+15550001111",
    "duty_status": "online",
    "assignment_status": "Accepted",
    "latitude": 12.95,
    "longitude": 77.58,
    "destination_latitude": 12.9716,
    "destination_longitude": 77.5946,
    "destination_address": "12 Market St",
    "last_updated": "2 minutes ago"
  }
}
```
With no technician assigned: `"data": { "assigned": false }`.
Until the technician shares a location, `latitude`, `longitude` and `last_updated` are `null`: show "location not shared yet" instead of a marker.

---

### GET `/api/v1/provider/requests/{id}/invoice/download`
- **Scenario**: Invoice PDF. Returns `application/pdf` as an attachment; add `?inline=1` to display it.

---

### POST `/api/v1/provider/requests/{id}/bid`
- **Scenario**: Marketplace bid (bidding is postponed in the current booking flow).
- **Payload Schema**: `amount` *(number, required, min 1)*, `estimated_duration` *(string, optional)*, `availability_date` *(YYYY-MM-DD, optional, today or later)*, `message` *(string, optional, max 1000)*.
- **Success Response (`201 Created`)**: the bid (`id`, `service_request_id`, `provider_id`, `amount`, `estimated_duration`, `availability_date`, `message`, `status`, `created_at`).

---

### POST `/api/v1/provider/quotes/{quoteId}/approve`
- **Scenario**: Approve a technician's quotation so the customer can see and approve it. Only the quote's provider can approve (`404` otherwise).
- **Success Response (`200 OK`)**: the quote (`QuoteResource`, with `items`) and `is_approved_by_provider: true`.

---

### PUT `/api/v1/provider/quotes/{quoteId}`
- **Scenario**: Edit a quotation's lines, optionally approving it in the same step.
- **Payload Schema**:
  - `items` *(array, required, min 1)*: each `description` *(string)*, `type` *(`labor` | `material` | `additional_service`)*, `quantity` *(number ≥ 0.01)*, `unit_price` *(number ≥ 0)*.
  - `tax_rate` *(number 0–1, optional, default 0.05)*, `discount` *(number, optional)*, `notes` *(string, optional)*, `approve` *(boolean, optional)*.
- **Success Response (`200 OK`)**: the updated quote.

---

### Technicians
`id` is the technician **profile** id (used by toggle-status); `user_id` is what assign-technician takes. `is_self` marks the provider's own profile ("I also do jobs"); show it as "You".
```json
{ "id": 4, "user_id": 15, "is_self": false, "name": "Tom Tech", "email": "tom@example.com", "phone": "+15550001111", "qualification": "Plumber", "is_active": true, "is_approved": true, "duty_status": "off_duty", "last_location_at": null, "created_at": "…" }
```
- **GET `/api/v1/provider/technicians`**: the provider's fleet, paginated; `search` filters by name, email or phone.
- **POST `/api/v1/provider/technicians`**: add a technician login. Payload: `name` *(required)*, `email` *(required, unique among technicians)*, `phone` *(optional, unique among technicians)*, `password` *(required, min 8)*, `qualification` *(optional)*. Returns `201` with the technician.
- **POST `/api/v1/provider/technicians/{id}/toggle-status`**: switch the technician between active and inactive. Returns the technician.

---

### Payouts
Customers pay Grab A Hand. Each paid job adds its net earnings to the provider's balance, **pending** for 7 days, then **available**. The provider requests the whole available balance; an admin sends it outside the app and marks it paid (or rejects it, returning the money to available).

- **GET `/api/v1/provider/payouts`**: balance, payout account (masked) and recent payout requests.
```json
{
  "success": true,
  "message": "Payouts retrieved.",
  "data": {
    "balance": { "pending": 95.0, "available": 180.0, "requested": 0.0, "paid": 420.0, "minimum": 25.0, "hold_days": 7, "next_release_at": "2026-12-19T10:00:00+00:00", "can_request": true, "blocked_reason": null },
    "payout_account": { "method": "bank_account", "method_label": "Bank account", "details": [ { "label": "Account holder name", "value": "Acme Repairs LLC" }, { "label": "Account number", "value": "•••• 9012" } ], "changed_at": null },
    "payouts": [ { "id": 14, "amount": 100.0, "status": "paid", "status_label": "Paid", "method": "bank_account", "method_label": "Bank account", "requested_at": "…", "paid_on": "2026-12-12", "reference": "ACH-7781", "rejection_reason": null } ]
  }
}
```
  `can_request` is false with a `blocked_reason` to show (no payout account, a request already open, payout account changed in the last 48 hours, or available below `minimum`).
- **GET `/api/v1/provider/payouts/history`**: money history, newest first, paginated (`per_page` ≤ 50). Each item: `{ id, type: "job_earning"|"adjustment", type_label, description, amount (signed), status: "pending"|"available"|"requested"|"paid_out", available_at, payout_id, request_number, created_at }`.
- **POST `/api/v1/provider/payouts`**: request the whole available balance. `201` with the same `data` as GET. `422` with `message` when not allowed (the `blocked_reason`).
- **PUT `/api/v1/provider/payout-account`**: `method` (`bank_account` | `paypal` | `zelle`) and `details`:
  - `bank_account`: `account_holder`, `bank_name`, `routing_number` (9 digits), `account_number` (4–17 digits)
  - `paypal`: `email`
  - `zelle`: `account_holder`, `email_or_phone`

  Returns the same `data` as GET. Changing an existing account pauses payout requests for 48 hours and emails the provider.

---

### GET `/api/v1/provider/earnings`
- **Scenario**: Earnings statement. Paid invoices of the provider's bookings are synced into the ledger on each call.
- **Query Parameters**: `preset` *(`all` | `today` | `this_week` | `this_month` | `last_month`, default `all`)*; with `all`, optional `from_date` / `to_date` *(YYYY-MM-DD, provider-local dates)*; `search` *(request number or customer name)*.
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Earnings statement retrieved.",
  "data": [
    { "id": 2, "service_request_id": 12, "request_number": "SR-20260905-8812", "customer_name": "Jane Doe", "invoice_id": 2, "invoice_number": "INV-000012", "gross_amount": 131.0, "platform_fee": 12.0, "net_amount": 119.0, "created_at": "…" }
  ],
  "summary": { "preset": "all", "total_gross": 131.0, "total_platform_fee": 12.0, "total_net": 119.0, "total_paid_jobs": 1, "average_net_per_job": 119.0 },
  "meta": { "current_page": 1, "last_page": 1, "total": 1 }
}
```

---

### Profile
- **GET `/api/v1/provider/profile`**:
```json
{
  "success": true,
  "message": "Provider profile retrieved.",
  "data": {
    "id": 8, "name": "Ann Owner", "email": "ann@acme.test", "phone": "+15550002222", "avatar": null, "email_verified": true, "does_jobs": false,
    "provider_type": "company", "can_manage_team": true,
    "company": { "company_name": "Acme Repairs", "business_registration": "REG-1", "address": "1 Main St", "service_radius_km": 25.0, "commission_percent": 10.0, "is_approved": true, "is_accepting_jobs": true }
  }
}
```
- **PUT `/api/v1/provider/profile`**: `name`, `email` *(unique among providers)*, `phone` *(optional)*, `company_name` *(companies only; an individual's listing name follows `name`)*, `business_registration` *(optional)*, `address`, `service_radius_km` *(1–500)*. Returns the profile.

### POST `/api/v1/provider/profile/upgrade-to-company`
- **Scenario**: An independent pro starts hiring. Only for `provider_type: individual` (otherwise `403`). Multipart: `company_name` *(required)*, `business_registration` *(optional)*, `documents_liability_insurance` and `documents_business_registration` *(required files; their photo ID is already on file)*.
- **Success (`200`)**: the profile, now `provider_type: "company"`, `can_manage_team: true`. Jobs, earnings and reviews are kept; their own technician profile stays on (they may switch it off like any company).
- **PUT `/api/v1/provider/profile/password`**: `current_password`, `password`, `password_confirmation`.

---

### "I also do jobs" (self technician)
A provider who works jobs themselves switches this on. They then appear in their own fleet (`is_self: true`), can be assigned with `technician_id` = their own user id, and use every `/api/v1/technician/*` endpoint with their provider token. Quotes they submit for their own jobs are approved by them on creation.
- **GET `/api/v1/provider/self-technician`**:
```json
{ "success": true, "message": "\"I also do jobs\" status retrieved.", "data": { "enabled": true, "technician": { "id": 7, "user_id": 8, "is_self": true, "…": "technician object" } } }
```
- **PUT `/api/v1/provider/self-technician`**: payload `enabled` *(boolean, required)*. Returns the same shape. Turning it back on restores the earlier profile.
- **Errors**: `422` when switching off while jobs are still assigned to the provider (finish or reassign them first); `403` `code: individual_provider` when an independent pro tries to switch it off.

---

### GET `/api/v1/provider/support/bookings`
- **Scenario**: Bookings to link from a support ticket (support chats themselves are Firestore documents).
- **Success Response (`200 OK`)**: `data` is up to 25 `{ id, request_number, status, category, service, created_at }`.

---

## 5. Field Technician APIs

Callable by technicians and by providers with "I also do jobs" on (see section 4). Others get `403` with `code: "cannot_work_jobs"`; a deactivated account gets `code: "account_deactivated"`.

### GET `/api/v1/technician/jobs`
- **Scenario**: Field technician retrieves a paginated list of jobs assigned to them.
- **Headers**: `Authorization: Bearer <TOKEN>`, `Accept: application/json`
- **Query Parameters**: `page` *(integer, optional, default: 1)*
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Assigned jobs retrieved.",
  "data": {
    "current_page": 1,
    "data": [
      {
        "id": 8,
        "service_request_id": 12,
        "provider_id": 8,
        "technician_id": 15,
        "assigned_at": "2026-09-05T00:06:00.000000Z",
        "status": "assigned",
        "service_request": {
          "id": 12,
          "request_number": "SR-20260905-8812",
          "address_line": "742 Evergreen Terrace, Sector 4",
          "description": "Kitchen sink pipe dripping heavily under the counter.",
          "category": {
            "id": 1,
            "name": "Plumbing"
          },
          "customer": {
            "id": 5,
            "name": "Jane Doe",
            "phone": "+15551234567"
          }
        }
      }
    ],
    "last_page": 1,
    "total": 1
  }
}
```

---

### Crew helpers
A booking has one primary technician and optional helpers from the same provider. Helpers see the job, accept, check in (`arrive`) and post `progress`; `inspection`, `quote` and `complete` answer helpers with `403` and `code: "crew_helper"`. Completing the job completes the helpers' assignments; cancelling takes the whole crew off.

- **PUT `/api/v1/provider/requests/{id}/crew`**: sets the whole crew in one call. `primary_id` *(integer, required)* and `helper_ids` *(array of integers, optional)*, all technician **user ids** from `assignable_technicians`. Returns the booking detail (`message: "Crew saved."`).
  - Technicians who keep their role keep their status. An old primary listed in `helper_ids` becomes a helper and keeps their check-in; if not listed, they come off the job.
  - Own active technicians left out of `helper_ids` are removed. Partner pros and deactivated helpers stay; remove them with DELETE. The current primary may stay as `primary_id` even if they are one of those.
  - `422`: closed job, a technician who is inactive / not in the fleet, or assignment still locked (`unlock_date` included). Nothing is saved on an error.
- **POST `/api/v1/provider/requests/{id}/crew`** (older app versions; prefer PUT): `technician_id` (user id). Needs a primary first; not on a completed or cancelled job. Returns the booking detail (`message: "Helper added to the crew."`).
- **DELETE `/api/v1/provider/requests/{id}/crew/{technicianUserId}`**: takes a helper off. Returns the booking detail.
- Provider booking detail (`GET /api/v1/provider/requests/{id}`) adds `crew: [{ assignment_id, technician_id, name, phone, status }]` (helpers only; the primary is `assignment`) and `can_manage_crew`.
- Technician job list and detail add `is_primary` and `crew: [{ technician_id, name, phone, is_primary, is_me, status }]` (primary first).
- Customer booking resource adds `crew: [{ id, name }]` (helpers); `technician_*` fields are always the primary.

---

### Partner offers (company → independent pro)
A company offers one of its jobs to independent pros for a fixed fee, always as a `helper`: the primary technician must be one of the company's own. Offers sent together share a slot: the first pro to accept joins the crew at once (no fleet check, no date lock) and the others become `superseded`. The company stays the customer's provider.

Money: when the customer pays (the company's earning is recorded), the platform moves the fee from the company's balance to the pro's (`partner_fee` entries, held 7 days like earnings), tips stay with the company (`partner_tip` entries exist only for pros who led a job on an older `primary` offer). No second commission. A pro taken off the job after arriving (replaced, removed, or the booking cancelled) gets the call-out fee instead (`callout_fee`).

Offer object: `{ id, role, role_label, fee, callout_fee, message, status: sent|accepted|declined|withdrawn|superseded|released|expired, status_label, can_respond, can_withdraw, expires_at, responded_at, created_at, pro?: {id, name}, company?: {id, name}, job: { id, request_number, category, service, description, preferred_date, preferred_start_time, address_line (null for the pro until accepted), status } }`.

Company (provider_type `company` only; `403` + `code: individual_provider` otherwise):
- **GET `/api/v1/provider/requests/{id}/partner-candidates`** `?search=`: `[{ id, name, offers_this_service }]` (approved independent pros with "I also do jobs" on, not already on the job or holding an open offer; matching category first; max 50).
- **POST `/api/v1/provider/requests/{id}/partner-offers`**: `pro_ids[]` (1–10), `fee` (≥ 1), `callout_fee` (optional, ≤ fee), `expires_in_hours` (1–72), `message` (optional). `201` with the booking detail. `422` when the job has no primary technician yet, or when an older app sends `role: "primary"` (`role` is optional; only `helper` is accepted).
- **POST `/api/v1/provider/partner-offers/{offerId}/withdraw`**: open offers only. Returns the booking detail.
- Booking detail adds `partner_offers` (offers this company sent) and `can_offer_partners`.

Pro (inbox):
- **GET `/api/v1/provider/job-offers`**: paginated offers, newest first; `meta.open_count`.
- **POST `/api/v1/provider/job-offers/{offerId}/accept`**: `422` with `message` when expired, taken by another pro, the job closed, or an older offer to lead the job; `code: self_technician_required` when "I also do jobs" is off. On success the job is in `GET /api/v1/technician/jobs`.
- **POST `/api/v1/provider/job-offers/{offerId}/decline`**.

Push: pros get `data.type = partner_offer`, `screen = job_offers`; companies get a `booking` push when a pro accepts or declines.

---

### GET `/api/v1/technician/jobs/{assignmentId}`
- **Scenario**: Field technician retrieves complete specifications for a single assigned job, including customer contact, location address, job site photos, and current assignment status.
- **On-site contact**: `service_request.contact_name` / `contact_phone` is who the technician meets and calls on the day. When `service_request.is_for_other` is true the customer booked for someone else; `service_request.customer` is still the account that approves quotes and pays.
- **Headers**: `Authorization: Bearer <TOKEN>`, `Accept: application/json`
- **Payload**: *None*
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Job assignment details retrieved.",
  "data": {
    "id": 8,
    "service_request_id": 12,
    "provider_id": 8,
    "technician_id": 15,
    "assigned_at": "2026-09-05T00:06:00.000000Z",
    "accepted_at": "2026-09-05T00:07:00.000000Z",
    "arrived_at": null,
    "started_at": null,
    "completed_at": null,
    "status": "accepted",
    "service_request": {
      "id": 12,
      "request_number": "SR-20260905-8812",
      "description": "Kitchen sink pipe dripping heavily under the counter.",
      "address_line": "742 Evergreen Terrace, Sector 4",
      "latitude": 28.6139,
      "longitude": 77.209,
      "preferred_date": "2026-09-06",
      "category": {
        "id": 1,
        "name": "Plumbing",
        "slug": "plumbing",
        "icon": "plumbing",
        "image": null
      },
      "customer": {
        "id": 5,
        "name": "Jane Doe",
        "phone": "+15551234567"
      },
      "photos": []
    }
  }
}
```

---

### POST `/api/v1/technician/jobs/{assignmentId}/accept`
- **Scenario**: Field technician accepts the assigned job dispatch.
- **Headers**: `Authorization: Bearer <TOKEN>`, `Accept: application/json`
- **Payload**: *None*
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Job assignment accepted.",
  "data": {
    "id": 8,
    "service_request_id": 12,
    "status": "accepted",
    "accepted_at": "2026-09-05T00:07:00.000000Z"
  }
}
```

---

### POST `/api/v1/technician/jobs/{assignmentId}/arrive`
- **Scenario**: Field technician arrives at job location and logs arrival timestamp.
- **Headers**: `Authorization: Bearer <TOKEN>`, `Accept: application/json`
- **Payload**: *None*
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Arrived on site logged.",
  "data": {
    "id": 8,
    "service_request_id": 12,
    "status": "arrived",
    "arrived_at": "2026-09-05T00:08:00.000000Z"
  }
}
```

---

### POST `/api/v1/technician/jobs/{assignmentId}/inspection`
- **Scenario**: Technician performs physical site inspection, records technical notes, estimated labor hours, and material costs.
- **Headers**: `Authorization: Bearer <TOKEN>`, `Accept: application/json`
- **Payload Schema**:
  - `technical_notes` *(string, required)*: Detailed inspection findings.
  - `estimated_labor_hours` *(number, required, min: 0)*: Estimated labor hours needed.
  - `estimated_material_cost` *(number, required, min: 0)*: Estimated parts/material cost.
  - `photos` *(array of strings, optional)*: Image URLs of inspected site.
- **Request Example**:
```json
{
  "technical_notes": "Main P-trap joint cracked. Requires PVC joint replacement.",
  "estimated_labor_hours": 1.5,
  "estimated_material_cost": 25.00,
  "photos": [
    "https://storage.example.com/inspections/photo1.jpg"
  ]
}
```
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Inspection findings submitted successfully.",
  "data": {
    "id": 1,
    "service_request_id": 12,
    "job_assignment_id": 8,
    "technician_id": 15,
    "technical_notes": "Main P-trap joint cracked. Requires PVC joint replacement.",
    "estimated_labor_hours": 1.5,
    "estimated_material_cost": 25.0,
    "photos": [
      "https://storage.example.com/inspections/photo1.jpg"
    ],
    "created_at": "2026-09-05T00:08:30.000000Z"
  }
}
```

---

### POST `/api/v1/technician/jobs/{assignmentId}/progress`
- **Scenario**: Technician updates execution progress percentage and work log.
- **Headers**: `Authorization: Bearer <TOKEN>`, `Accept: application/json`
- **Payload Schema**:
  - `progress_percentage` *(integer, required, between 0 and 100)*: Progress percentage.
  - `description` *(string, optional)*: Work log progress notes.
  - `photos` *(array of strings, optional)*: Work-in-progress photo URLs.
- **Request Example**:
```json
{
  "progress_percentage": 75,
  "description": "Replaced damaged pipe section. Currently testing water pressure.",
  "photos": [
    "https://storage.example.com/progress/photo2.jpg"
  ]
}
```
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Progress updated.",
  "data": {
    "id": 5,
    "service_request_id": 12,
    "technician_id": 15,
    "progress_percentage": 75,
    "description": "Replaced damaged pipe section. Currently testing water pressure.",
    "photos": [
      "https://storage.example.com/progress/photo2.jpg"
    ],
    "created_at": "2026-09-05T00:08:45.000000Z"
  }
}
```

---

### POST `/api/v1/technician/jobs/{assignmentId}/complete`
- **Scenario**: Technician completes job execution on-site and marks assignment as completed. The final invoice is issued at this point so the customer can pay the remaining balance in the app. `GET /technician/jobs/{assignmentId}/invoice` now also returns `deposit_paid`, `balance_due`, `is_paid` and `payment_status` (`awaiting_customer_payment` | `paid`); technicians do not collect payment.
- **Headers**: `Authorization: Bearer <TOKEN>`, `Accept: application/json`
- **Payload**: *None*
- **Success Response (`200 OK`)**:
```json
{
  "success": true,
  "message": "Job marked as completed.",
  "data": {
    "id": 8,
    "service_request_id": 12,
    "status": "completed",
    "completed_at": "2026-09-05T00:09:00.000000Z"
  }
}
```
