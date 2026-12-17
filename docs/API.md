# Fitness Tracking API Documentation

Base URL: `http://127.0.0.1:8000/api/v1`

All `/api/*` routes return JSON responses. Include the following headers on requests:

```http
Accept: application/json
Content-Type: application/json
```

Protected routes use **Laravel Sanctum** bearer token authentication:

```http
Authorization: Bearer <plain_text_token>
```

---

## Table of Contents

1. [Endpoint Overview](#endpoint-overview)
2. [Error Responses](#error-responses)
3. [Enums Reference](#enums-reference)
4. [Authentication](#authentication)
5. [User Accounts CRUD](#user-accounts-crud)
6. [User Info (Profile) CRUD](#user-info-profile-crud)
7. [User Goals CRUD](#user-goals-crud)

---

## Endpoint Overview

| Method | Endpoint | Auth | Access | Description |
| --- | --- | --- | --- | --- |
| `POST` | `/api/v1/auth/register` | Public | Anyone | Register a new user account and issue a token |
| `POST` | `/api/v1/auth/login` | Public | Anyone (rate-limited) | Authenticate and issue a token |
| `GET` | `/api/v1/auth/me` | Sanctum | Authenticated user | Get the authenticated user with profile |
| `POST` | `/api/v1/auth/logout` | Sanctum | Authenticated user | Revoke the current access token |
| `GET` | `/api/user` | Sanctum | Authenticated user | Legacy scaffold route returning authenticated user |
| `GET` | `/api/v1/users` | Sanctum | Admin | List paginated user accounts with profiles, goals, and optional role/search filters |
| `POST` | `/api/v1/users` | Sanctum | Admin | Create a user account |
| `GET` | `/api/v1/users/{user}` | Sanctum | Owner or Admin | Get a user account with profile and goals |
| `GET` | `/api/v1/users/{user}/profile` | Sanctum | Owner or Admin | Get a user's profile with computed fitness metrics |
| `GET` | `/api/v1/users/{user}/goals` | Sanctum | Owner or Admin | List a user's paginated goals with optional filters |
| `PUT` / `PATCH` | `/api/v1/users/{user}` | Sanctum | Owner or Admin | Update a user account |
| `DELETE` | `/api/v1/users/{user}` | Sanctum | Owner or Admin | Delete a user account (revokes tokens, cascades profile & goals) |
| `GET` | `/api/v1/profile` | Sanctum | Authenticated user | Get own profile with computed fitness metrics |
| `POST` | `/api/v1/profile` | Sanctum | Authenticated user | Create own profile (1 per user) |
| `PUT` / `PATCH` | `/api/v1/profile` | Sanctum | Authenticated user | Update own profile (syncs active weight goals on weight change) |
| `DELETE` | `/api/v1/profile` | Sanctum | Authenticated user | Delete own profile |
| `GET` | `/api/v1/goals` | Sanctum | Authenticated user | List own goals (or all members' goals for Admin, filterable by `user_id`) |
| `POST` | `/api/v1/goals` | Sanctum | Authenticated user | Create a weight or personal record goal |
| `GET` | `/api/v1/goals/{goal}` | Sanctum | Owner or Admin | Get a goal with progress summary |
| `PUT` / `PATCH` | `/api/v1/goals/{goal}` | Sanctum | Owner or Admin | Update a goal and re-evaluate achievement |
| `DELETE` | `/api/v1/goals/{goal}` | Sanctum | Owner or Admin | Delete a goal |

---

## Error Responses

| Status | Meaning | Example Body |
| --- | --- | --- |
| `401 Unauthorized` | Missing or invalid bearer token | `{ "message": "Unauthenticated." }` |
| `403 Forbidden` | Authenticated user lacks permission | `{ "message": "This action is unauthorized." }` |
| `404 Not Found` | Resource or profile does not exist | `{ "message": "User profile not found." }` |
| `409 Conflict` | Resource already exists (e.g., duplicate profile) | `{ "message": "User profile already exists." }` |
| `422 Unprocessable Entity` | Validation failed | `{ "message": "...", "errors": { "field": ["..."] } }` |
| `429 Too Many Requests` | Rate limit exceeded (login: 5 attempts/min per email + IP) | `{ "message": "Too Many Attempts." }` |

---

## Enums Reference

### `gender`
`male`, `female`, `non_binary`, `prefer_not_to_say`

### `activity_level` (with TDEE multiplier)
- `sedentary` (`1.2`)
- `lightly_active` (`1.375`)
- `moderately_active` (`1.55`)
- `very_active` (`1.725`)
- `extra_active` (`1.9`)

### `experience_level`
`beginner`, `intermediate`, `advanced`

### `type` (Goal Type)
- `weight` — Body weight target
- `personal_record` — Exercise personal record (PR) target

### `direction` (Goal Direction)
- `increase` — Achieved when `current_value >= target_value`
- `decrease` — Achieved when `current_value <= target_value`

### `status` (Goal Status)
`active`, `achieved`, `paused`, `abandoned`

### `unit` (Measurement Unit)
- Weight units (valid for both `weight` and `personal_record` goals): `kg`, `lb`
- Additional PR units (valid for `personal_record` goals only): `reps`, `seconds`, `minutes`, `meters`, `kilometers`

---

## Authentication

### Register Account

`POST /api/v1/auth/register`

Creates a new user account and returns a Sanctum personal access token.

#### Body Parameters

| Parameter | Type | Required | Rules / Notes |
| --- | --- | --- | --- |
| `name` | `string` | Yes | Max `255` characters |
| `email` | `string` | Yes | Valid email, max `255` characters, unique in `users` |
| `password` | `string` | Yes | Must be confirmed (`password_confirmation`), meets Laravel `Password::defaults()` (min 8 chars) |
| `password_confirmation` | `string` | Yes | Must match `password` |
| `device_name` | `string` | No | Nullable, max `100` characters (defaults to `api-token`) |

#### Example Request

```json
{
  "name": "Alex Rivera",
  "email": "alex@example.com",
  "password": "StrongPassword123!",
  "password_confirmation": "StrongPassword123!",
  "device_name": "ios-app"
}
```

#### Response `201 Created`

```json
{
  "data": {
    "id": 1,
    "name": "Alex Rivera",
    "email": "alex@example.com",
    "email_verified_at": null,
    "role": "member",
    "roles": ["member"],
    "created_at": "2026-12-17T10:30:00.000000Z",
    "updated_at": "2026-12-17T10:30:00.000000Z"
  },
  "token": "1|aBcDeFgHiJkLmNoPqRsTuVwXyZ..."
}
```

---

### Login

`POST /api/v1/auth/login`

Authenticates credentials and issues a Sanctum token. Rate-limited to **5 requests per minute** per `email` + client IP.

#### Body Parameters

| Parameter | Type | Required | Rules / Notes |
| --- | --- | --- | --- |
| `email` | `string` | Yes | Valid email address |
| `password` | `string` | Yes | Account password |
| `device_name` | `string` | No | Nullable, max `100` characters (defaults to `api-token`) |

#### Response `200 OK`

Returns `{ "data": <UserResource (with profile if present)>, "token": "<plain_text_token>" }`.

Returns `422 Unprocessable Entity` on invalid credentials, or `429 Too Many Requests` when rate-limited.

---

### Get Current Authenticated User

`GET /api/v1/auth/me` *(Requires Bearer Token)*

Returns the authenticated user account along with their `profile` (or `null` if not yet created).

#### Response `200 OK`

```json
{
  "data": {
    "id": 1,
    "name": "Alex Rivera",
    "email": "alex@example.com",
    "email_verified_at": null,
    "role": "member",
    "roles": ["member"],
    "profile": {
      "id": 1,
      "user_id": 1,
      "date_of_birth": "1996-06-15",
      "height_cm": 180,
      "weight_kg": 80,
      "body_fat_percentage": 16.5,
      "gender": "male",
      "activity_level": "moderately_active",
      "experience_level": "intermediate",
      "metrics": {
        "age": 30,
        "bmi": 24.69,
        "bmi_category": "normal",
        "bmr": 1780,
        "tdee": 2759
      },
      "created_at": "2026-12-17T10:31:00.000000Z",
      "updated_at": "2026-12-17T10:31:00.000000Z"
    },
    "created_at": "2026-12-17T10:30:00.000000Z",
    "updated_at": "2026-12-17T10:30:00.000000Z"
  }
}
```

---

### Logout

`POST /api/v1/auth/logout` *(Requires Bearer Token)*

Revokes the caller's current Sanctum personal access token.

#### Response

`204 No Content`

---

## User Accounts CRUD

All endpoints require `Authorization: Bearer <token>`. Authorization is enforced by `UserPolicy`.

### List User Accounts

`GET /api/v1/users` *(Admin only)*

Returns a paginated list of users ordered by `created_at DESC, id DESC`, eager-loading each user's `roles`, `profile`, `goals`, and `goals_count`.

#### Query Parameters

| Parameter | Type | Required | Rules / Notes |
| --- | --- | --- | --- |
| `role` | `string` | No | Filter by role name (e.g., `member`, `admin`) |
| `search` | `string` | No | Substring search on `name` or `email` |
| `page` | `integer` | No | Page number (default: `1`) |
| `per_page` | `integer` | No | Items per page, clamped to `1`–`100` (default: `15`) |

#### Response `200 OK`

Standard Laravel paginated resource collection (`data`, `links`, `meta`).

---

### Create User Account

`POST /api/v1/users` *(Admin only)*

#### Body Parameters

| Parameter | Type | Required | Rules / Notes |
| --- | --- | --- | --- |
| `name` | `string` | Yes | Max `255` characters |
| `email` | `string` | Yes | Valid email, max `255` characters, unique in `users` |
| `password` | `string` | Yes | Confirmed (`password_confirmation`), `Password::defaults()` |
| `password_confirmation` | `string` | Yes | Must match `password` |

#### Response `201 Created`

Returns `{ "data": <UserResource> }`.

---

### Show User Account

`GET /api/v1/users/{user}` *(Owner or Admin)*

#### Path Parameters

| Parameter | Type | Required | Description |
| --- | --- | --- | --- |
| `user` | `integer` | Yes | User ID |

#### Response `200 OK`

Returns `{ "data": <UserResource> }` with `roles`, `profile`, `goals`, and `goals_count` loaded.

---

### Show Member Profile

`GET /api/v1/users/{user}/profile` *(Owner or Admin)*

Returns the specified user's profile with computed fitness metrics (`age`, `bmi`, `bmi_category`, `bmr`, `tdee`), or `404 Not Found` if the user has not created a profile yet.

#### Path Parameters

| Parameter | Type | Required | Description |
| --- | --- | --- | --- |
| `user` | `integer` | Yes | User ID |

#### Response `200 OK`

Returns `{ "data": <UserProfileResource> }`.

---

### List Member Goals

`GET /api/v1/users/{user}/goals` *(Owner or Admin)*

Returns a paginated list of the specified user's goals ordered by `created_at DESC, id DESC`.

#### Path Parameters

| Parameter | Type | Required | Description |
| --- | --- | --- | --- |
| `user` | `integer` | Yes | User ID |

#### Query Parameters

| Parameter | Type | Required | Rules / Notes |
| --- | --- | --- | --- |
| `type` | `string` | No | Filter by `weight` or `personal_record` |
| `status` | `string` | No | Filter by `active`, `achieved`, `paused`, or `abandoned` |
| `exercise_name` | `string` | No | Substring search on `exercise_name` |
| `page` | `integer` | No | Page number (default: `1`) |
| `per_page` | `integer` | No | Items per page, clamped to `1`–`100` (default: `15`) |

#### Response `200 OK`

Standard Laravel paginated resource collection (`data`, `links`, `meta`).

---

### Update User Account

`PUT /api/v1/users/{user}` or `PATCH /api/v1/users/{user}` *(Owner or Admin)*

#### Path Parameters

| Parameter | Type | Required | Description |
| --- | --- | --- | --- |
| `user` | `integer` | Yes | User ID |

#### Body Parameters

All fields are optional (`sometimes`); include only the fields to update.

| Parameter | Type | Required | Rules / Notes |
| --- | --- | --- | --- |
| `name` | `string` | Optional | Required if present, max `255` characters |
| `email` | `string` | Optional | Required if present, valid email, max `255` characters, unique ignoring `{user}` |
| `password` | `string` | Optional | Required if present, confirmed, `Password::defaults()` |
| `password_confirmation` | `string` | Conditional | Required when `password` is provided |

#### Response `200 OK`

Returns `{ "data": <UserResource> }`.

---

### Delete User Account

`DELETE /api/v1/users/{user}` *(Owner or Admin)*

Revokes all Sanctum tokens for the user and deletes the user record inside a transaction (cascading deletion of `user_profiles` and `user_goals`).

#### Path Parameters

| Parameter | Type | Required | Description |
| --- | --- | --- | --- |
| `user` | `integer` | Yes | User ID |

#### Response

`204 No Content`

---

## User Info (Profile) CRUD

Each user has a single profile (`/api/v1/profile`). All endpoints require `Authorization: Bearer <token>`.

Every profile response includes a computed `metrics` object:
- `age` (`integer`): Calculated from `date_of_birth`
- `bmi` (`number`): $\text{weight\_kg} / (\text{height\_cm} / 100)^2$ rounded to 2 decimals
- `bmi_category` (`string`): `underweight` (`< 18.5`), `normal` (`18.5–24.99`), `overweight` (`25.0–29.99`), or `obese` (`>= 30.0`)
- `bmr` (`integer`): Mifflin-St Jeor Basal Metabolic Rate (kcal/day)
- `tdee` (`integer`): Total Daily Energy Expenditure (`bmr * activity_level multiplier`, kcal/day)

### Show Own Profile

`GET /api/v1/profile`

Returns the authenticated user's profile and computed `metrics`, or `404 Not Found` if no profile exists yet.

#### Response `200 OK`

```json
{
  "data": {
    "id": 1,
    "user_id": 1,
    "date_of_birth": "1996-06-15",
    "height_cm": 180,
    "weight_kg": 80,
    "body_fat_percentage": 16.5,
    "gender": "male",
    "activity_level": "moderately_active",
    "experience_level": "intermediate",
    "metrics": {
      "age": 30,
      "bmi": 24.69,
      "bmi_category": "normal",
      "bmr": 1780,
      "tdee": 2759
    },
    "created_at": "2026-12-17T10:31:00.000000Z",
    "updated_at": "2026-12-17T10:31:00.000000Z"
  }
}
```

---

### Create Own Profile

`POST /api/v1/profile`

Creates the authenticated user's profile and automatically syncs `current_value` on any existing active `weight` goals (converting `kg` to `lb` when needed).

Returns `409 Conflict` if the user already has a profile.

#### Body Parameters

| Parameter | Type | Required | Rules / Notes |
| --- | --- | --- | --- |
| `date_of_birth` | `string` | Yes | Valid date (`YYYY-MM-DD`), after `1900-01-01`, before today |
| `height_cm` | `number` | Yes | Between `50` and `300` |
| `weight_kg` | `number` | Yes | Between `20` and `500` |
| `body_fat_percentage` | `number` | No | Nullable, between `1` and `75` |
| `gender` | `string` | No | Nullable, `Gender` enum (`male`, `female`, `non_binary`, `prefer_not_to_say`) |
| `activity_level` | `string` | Yes | `ActivityLevel` enum (`sedentary`, `lightly_active`, `moderately_active`, `very_active`, `extra_active`) |
| `experience_level` | `string` | Yes | `ExperienceLevel` enum (`beginner`, `intermediate`, `advanced`) |

#### Example Request

```json
{
  "date_of_birth": "1995-03-10",
  "height_cm": 175.5,
  "weight_kg": 81.2,
  "body_fat_percentage": 18.0,
  "gender": "female",
  "activity_level": "very_active",
  "experience_level": "advanced"
}
```

#### Response

`201 Created` with `{ "data": <UserProfileResource> }`.

---

### Update Own Profile

`PUT /api/v1/profile` or `PATCH /api/v1/profile`

Updates the authenticated user's profile. When `weight_kg` changes, all `active` `weight` goals belonging to the user are automatically updated with the new weight (converting `kg` → `lb` for pound-based goals) and marked `achieved` if their target is reached.

Returns `404 Not Found` if the user has not created a profile yet.

#### Body Parameters

All fields are optional (`sometimes`).

| Parameter | Type | Required | Rules / Notes |
| --- | --- | --- | --- |
| `date_of_birth` | `string` | Optional | Required if present, valid date, after `1900-01-01`, before today |
| `height_cm` | `number` | Optional | Required if present, between `50` and `300` |
| `weight_kg` | `number` | Optional | Required if present, between `20` and `500` |
| `body_fat_percentage` | `number` | Optional | Nullable, between `1` and `75` |
| `gender` | `string` | Optional | Nullable, `Gender` enum |
| `activity_level` | `string` | Optional | Required if present, `ActivityLevel` enum |
| `experience_level` | `string` | Optional | Required if present, `ExperienceLevel` enum |

#### Example Request (Partial Weight Update)

```json
{
  "weight_kg": 75.0
}
```

#### Response

`200 OK` with `{ "data": <UserProfileResource> }`.

---

### Delete Own Profile

`DELETE /api/v1/profile`

Deletes the authenticated user's profile, or returns `404 Not Found` if none exists.

#### Response

`204 No Content`

---

## User Goals CRUD

Supports both **weight goals** (`type: "weight"`) and **personal record goals** (`type: "personal_record"`). All endpoints require `Authorization: Bearer <token>`. Authorization on individual goal records is enforced by `UserGoalPolicy` (owner or admin).

Every goal response includes a computed `progress` object:
- `progress_percentage` (`number`): Percentage completion clamped to `0`–`100`
- `remaining_value` (`number`): Non-negative distance remaining to reach `target_value`
- `is_achieved` (`boolean`): Whether `current_value` meets or surpasses `target_value` in `direction`

### List Goals

`GET /api/v1/goals`

Returns a paginated list of goals ordered by `created_at DESC, id DESC`.
- Regular members receive only their own goals.
- Admins receive goals across all members (with an embedded `user` summary `{ id, name, email }`) and can optionally filter by `user_id`.

#### Query Parameters

| Parameter | Type | Required | Rules / Notes |
| --- | --- | --- | --- |
| `user_id` | `integer` | No | *(Admin only)* Filter goals by a specific user ID |
| `type` | `string` | No | Filter by `weight` or `personal_record` |
| `status` | `string` | No | Filter by `active`, `achieved`, `paused`, or `abandoned` |
| `exercise_name` | `string` | No | Substring search on `exercise_name` |
| `page` | `integer` | No | Page number (default: `1`) |
| `per_page` | `integer` | No | Items per page, clamped to `1`–`100` (default: `15`) |

#### Response `200 OK`

Standard Laravel paginated resource collection (`data`, `links`, `meta`).

---

### Create Goal

`POST /api/v1/goals`

#### Body Parameters

| Parameter | Type | Required | Rules / Notes |
| --- | --- | --- | --- |
| `type` | `string` | Yes | `weight` or `personal_record` |
| `title` | `string` | Yes | Max `120` characters |
| `exercise_name` | `string` | Conditional | **Required** when `type=personal_record` (max `100` chars); **prohibited** when `type=weight` |
| `direction` | `string` | No | Nullable, `increase` or `decrease`. Auto-inferred (`decrease` if `target_value < start_value`, else `increase`) |
| `start_value` | `number` | Conditional | `> 0`, max `999999.99`. Optional for `type=weight` when user has a profile (defaults to profile `weight_kg`, converted to `lb` if `unit=lb`); required otherwise |
| `current_value` | `number` | No | Nullable, `> 0`, max `999999.99`. Defaults to `start_value` |
| `target_value` | `number` | Yes | `> 0`, max `999999.99` |
| `unit` | `string` | Yes | `MeasurementUnit` enum. For `type=weight`, must be `kg` or `lb` |
| `status` | `string` | No | Nullable, `GoalStatus` enum (default: `active`). Automatically transitions to `achieved` (stamping `achieved_at`) if `current_value` already meets `target_value` |
| `target_date` | `string` | No | Nullable, valid date (`YYYY-MM-DD`), today or later |
| `notes` | `string` | No | Nullable, max `1000` characters |

#### Example Request — Weight Goal

```json
{
  "type": "weight",
  "title": "Summer Cut",
  "target_value": 76.0,
  "unit": "kg",
  "target_date": "2027-03-01",
  "notes": "Steady 0.5 kg/week deficit"
}
```

#### Example Request — Personal Record Goal

```json
{
  "type": "personal_record",
  "title": "100kg Bench Press",
  "exercise_name": "Bench Press",
  "start_value": 80.0,
  "current_value": 90.0,
  "target_value": 100.0,
  "unit": "kg"
}
```

#### Response `201 Created`

```json
{
  "data": {
    "id": 2,
    "user_id": 1,
    "type": "personal_record",
    "title": "100kg Bench Press",
    "exercise_name": "Bench Press",
    "direction": "increase",
    "start_value": 80,
    "current_value": 90,
    "target_value": 100,
    "unit": "kg",
    "status": "active",
    "target_date": null,
    "achieved_at": null,
    "notes": null,
    "progress": {
      "progress_percentage": 50,
      "remaining_value": 10,
      "is_achieved": false
    },
    "created_at": "2026-12-17T10:35:00.000000Z",
    "updated_at": "2026-12-17T10:35:00.000000Z"
  }
}
```

---

### Show Goal

`GET /api/v1/goals/{goal}` *(Owner or Admin)*

#### Path Parameters

| Parameter | Type | Required | Description |
| --- | --- | --- | --- |
| `goal` | `integer` | Yes | Goal ID |

#### Response `200 OK`

Returns `{ "data": <UserGoalResource> }`.

---

### Update Goal

`PUT /api/v1/goals/{goal}` or `PATCH /api/v1/goals/{goal}` *(Owner or Admin)*

Updates goal attributes or logs new progress (`current_value`).
- If an `active` goal meets `target_value`, `status` automatically becomes `achieved` and `achieved_at` is stamped.
- If an `achieved` goal's `target_value` or `current_value` is updated so it is no longer achieved (and `status` was not explicitly passed), it automatically reverts to `active` and clears `achieved_at`.
- Explicitly setting `status` to `paused` or `abandoned` clears `achieved_at` and prevents automatic profile weight syncs from altering it.

#### Path Parameters

| Parameter | Type | Required | Description |
| --- | --- | --- | --- |
| `goal` | `integer` | Yes | Goal ID |

#### Body Parameters

All fields are optional (`sometimes`). Cross-field rules (`exercise_name` and `unit`) are validated against the effective `type`.

| Parameter | Type | Required | Rules / Notes |
| --- | --- | --- | --- |
| `type` | `string` | Optional | Required if present, `weight` or `personal_record` |
| `title` | `string` | Optional | Required if present, max `120` characters |
| `exercise_name` | `string` | Optional | Required when effective `type=personal_record` (max `100` chars); prohibited when effective `type=weight` |
| `direction` | `string` | Optional | Required if present, `increase` or `decrease` |
| `start_value` | `number` | Optional | Required if present, `> 0`, max `999999.99` |
| `current_value` | `number` | Optional | Required if present, `> 0`, max `999999.99` |
| `target_value` | `number` | Optional | Required if present, `> 0`, max `999999.99` |
| `unit` | `string` | Optional | Required if present, `MeasurementUnit` enum (`kg` or `lb` when effective `type=weight`) |
| `status` | `string` | Optional | Required if present, `GoalStatus` enum |
| `target_date` | `string` | Optional | Nullable, valid date (`YYYY-MM-DD`) |
| `notes` | `string` | Optional | Nullable, max `1000` characters |

#### Example Request (Log New PR Progress)

```json
{
  "current_value": 100.0
}
```

#### Response `200 OK`

Returns `{ "data": <UserGoalResource> }` with updated `status`, `achieved_at`, and `progress`.

---

### Delete Goal

`DELETE /api/v1/goals/{goal}` *(Owner or Admin)*

#### Path Parameters

| Parameter | Type | Required | Description |
| --- | --- | --- | --- |
| `goal` | `integer` | Yes | Goal ID |

#### Response

`204 No Content`
