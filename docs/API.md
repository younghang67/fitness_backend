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
8. [Weight Training Sets CRUD](#weight-training-sets-crud)
9. [Weight Loss Plan Generator](#weight-loss-plan-generator)
10. [Admin Panel Frontend Notes (Next.js)](#admin-panel-frontend-notes-nextjs)

---

## Endpoint Overview

| Method | Endpoint | Auth | Access | Description |
| --- | --- | --- | --- | --- |
| `POST` | `/api/v1/auth/register` | Public | Anyone | Register a new user account and issue a token |
| `POST` | `/api/v1/auth/login` | Public | Anyone (rate-limited) | Authenticate and issue a token |
| `GET` | `/api/v1/auth/me` | Sanctum | Authenticated user | Get the authenticated user with profile |
| `POST` | `/api/v1/auth/logout` | Sanctum | Authenticated user | Revoke the current access token |
| `GET` | `/api/user` | Sanctum | Authenticated user | Legacy scaffold route returning authenticated user |
| `GET` | `/api/v1/users` | Sanctum | Admin | List paginated user accounts with profiles, goals, and optional role/search/status filters |
| `GET` | `/api/v1/users/autocomplete` | Sanctum | Admin | Lightweight user name/email autocomplete lookup for admin filters |
| `POST` | `/api/v1/users` | Sanctum | Admin | Create a user account |
| `GET` | `/api/v1/users/{user}` | Sanctum | Owner or Admin | Get a user account with profile and goals |
| `GET` | `/api/v1/users/{user}/profile` | Sanctum | Owner or Admin | Get a user's profile with computed fitness metrics |
| `GET` | `/api/v1/users/{user}/goals` | Sanctum | Owner or Admin | List a user's paginated goals with optional filters |
| `GET` | `/api/v1/users/{user}/weight-training-sets` | Sanctum | Owner or Admin | List a user's paginated weight training sets with optional filters |
| `PUT` / `PATCH` | `/api/v1/users/{user}` | Sanctum | Owner only | Update own user account info (admins cannot edit other users' info) |
| `PATCH` | `/api/v1/users/{user}/deactivate` | Sanctum | Admin (other users) | Deactivate a user account and revoke all tokens |
| `PATCH` | `/api/v1/users/{user}/activate` | Sanctum | Admin (other users) | Reactivate a deactivated user account |
| `DELETE` | `/api/v1/users/{user}` | Sanctum | Owner or Admin | Delete a user account (revokes tokens, cascades profile, goals, weight training sets & fitness plans) |
| `GET` | `/api/v1/profile` | Sanctum | Authenticated user | Get own profile with computed fitness metrics |
| `POST` | `/api/v1/profile` | Sanctum | Authenticated user | Create own profile (1 per user) |
| `PUT` / `PATCH` | `/api/v1/profile` | Sanctum | Authenticated user | Update own profile (syncs active weight goals on weight change) |
| `DELETE` | `/api/v1/profile` | Sanctum | Authenticated user | Delete own profile |
| `GET` | `/api/v1/goals` | Sanctum | Authenticated user | List own goals (or all members' goals for Admin, filterable by `user_id` or `user_name`) |
| `POST` | `/api/v1/goals` | Sanctum | Authenticated user | Create a weight or personal record goal |
| `GET` | `/api/v1/goals/{goal}` | Sanctum | Owner or Admin | Get a goal with progress summary |
| `PUT` / `PATCH` | `/api/v1/goals/{goal}` | Sanctum | Owner only | Update own goal/PR and re-evaluate achievement (admins cannot alter other users' goals or PRs) |
| `DELETE` | `/api/v1/goals/{goal}` | Sanctum | Owner only | Delete own goal/PR (admins cannot delete other users' goals or PRs) |
| `GET` | `/api/v1/weight-training-sets` | Sanctum | Authenticated user | List own recorded weight training sets (or all members' sets for Admin, filterable by `user_id` or `user_name`) |
| `POST` | `/api/v1/weight-training-sets` | Sanctum | Authenticated user | Record a weight training set (reps, weight, RPE, rest) and sync matching active PR goals |
| `GET` | `/api/v1/weight-training-sets/{weight_training_set}` | Sanctum | Owner or Admin | Get a recorded weight training set with computed metrics |
| `PUT` / `PATCH` | `/api/v1/weight-training-sets/{weight_training_set}` | Sanctum | Owner only | Update own recorded weight training set and sync matching active PR goals |
| `DELETE` | `/api/v1/weight-training-sets/{weight_training_set}` | Sanctum | Owner only | Delete own recorded weight training set |
| `POST` | `/api/plans/generate` | Sanctum | Authenticated user | Generate and persist a rule-based weight loss workout and calorie plan |
| `POST` | `/api/v1/plans/generate` | Sanctum | Authenticated user | Versioned alias of `POST /api/plans/generate` |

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

### Plan Generator Enums
- **`equipment`:** `none`, `basic_home`, `gym`
- **`free_time`:** `15_min`, `30_min`, `45_min`
- **`days_per_week`:** `3`, `4`, `5`
- **`impact_level`:** `low`, `medium`, `high`
- **Plan generator `activity_level` (TDEE multiplier):** `sedentary` (`1.2`), `light` (`1.375`, default), `moderate` (`1.55`)
- **Plan generator `gender`:** `male`, `female`
- **Plan generator `experience_level`:** `beginner`, `intermediate`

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
| `search` | `string` | No | Case-insensitive substring search on `name` or `email` |
| `status` | `string` | No | Filter by account status: `active` or `deactivated` |
| `page` | `integer` | No | Page number (default: `1`) |
| `per_page` | `integer` | No | Items per page, clamped to `1`–`100` (default: `15`) |

#### Response `200 OK`

Standard Laravel paginated resource collection (`data`, `links`, `meta`). Each `UserResource` includes `is_active` (`boolean`) and `deactivated_at` (`ISO-8601 string | null`).

---

### Autocomplete User Names

`GET /api/v1/users/autocomplete` *(Admin only)*

Lightweight search endpoint designed for autocomplete user inputs (such as the user name filter on `/admin/goals`).

#### Query Parameters

| Parameter | Type | Required | Rules / Notes |
| --- | --- | --- | --- |
| `search` (or `q`) | `string` | No | Case-insensitive substring match on `name` or `email` |
| `role` | `string` | No | Optional role filter (e.g., `member`) |
| `limit` | `integer` | No | Max suggestions returned, clamped to `1`–`25` (default: `10`) |

#### Response `200 OK`

```json
{
  "data": [
    {
      "id": 2,
      "name": "Alex Rivera",
      "email": "alex@example.com",
      "is_active": true
    }
  ]
}
```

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

`PUT /api/v1/users/{user}` or `PATCH /api/v1/users/{user}` *(Owner only)*

Users may only update their own account details. Admins cannot edit another user's account info (returns `403 Forbidden`); admins can only deactivate/activate or delete another user's account.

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

### Deactivate User Account

`PATCH /api/v1/users/{user}/deactivate` *(Admin only; cannot deactivate own account)*

Marks the target user account as deactivated (`deactivated_at` timestamp set, `is_active: false`) and revokes all active Sanctum tokens. Deactivated users receive `403 Forbidden` on login and on all protected API endpoints.

#### Response `200 OK`

Returns `{ "data": <UserResource> }`.

---

### Activate User Account

`PATCH /api/v1/users/{user}/activate` *(Admin only; cannot target own account)*

Clears `deactivated_at` (`is_active: true`) so the user can sign in again.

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

Supports both **weight goals** (`type: "weight"`) and **personal record goals** (`type: "personal_record"`). All endpoints require `Authorization: Bearer <token>`. Authorization on individual goal records is enforced by `UserGoalPolicy`: admins can view all users' goals and personal records, while only the goal owner can update or delete them.

Every goal response includes a computed `progress` object:
- `progress_percentage` (`number`): Percentage completion clamped to `0`–`100`
- `remaining_value` (`number`): Non-negative distance remaining to reach `target_value`
- `is_achieved` (`boolean`): Whether `current_value` meets or surpasses `target_value` in `direction`

### List Goals

`GET /api/v1/goals`

Returns a paginated list of goals ordered by `created_at DESC, id DESC`.
- Regular members receive only their own goals.
- Admins receive goals across all members (with an embedded `user` summary `{ id, name, email }`) and can optionally filter by `user_id` or `user_name`.

#### Query Parameters

| Parameter | Type | Required | Rules / Notes |
| --- | --- | --- | --- |
| `user_id` | `integer` | No | *(Admin only)* Filter goals by a specific user ID |
| `user_name` | `string` | No | *(Admin only)* Case-insensitive substring filter on the goal owner's name |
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

`PUT /api/v1/goals/{goal}` or `PATCH /api/v1/goals/{goal}` *(Owner only)*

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

`DELETE /api/v1/goals/{goal}` *(Owner only)*

#### Path Parameters

| Parameter | Type | Required | Description |
| --- | --- | --- | --- |
| `goal` | `integer` | Yes | Goal ID |

#### Response

`204 No Content`

---

## Weight Training Sets CRUD

Records individual weight training sets with repetitions, optional load, set number, RPE, rest period, and performance timestamp. All endpoints require `Authorization: Bearer <token>`. Authorization on individual records is enforced by `WeightTrainingSetPolicy`: admins can view all users' recorded sets, while only the set owner can update or delete them.

Every response includes a computed `metrics` object:
- `volume` (`number`): `weight * reps` rounded to 2 decimals (in the set's `weight_unit`)
- `estimated_one_rep_max` (`number | null`): Epley formula (`weight * (1 + reps / 30)` for `reps > 1`, or `weight` for `reps = 1`; `null` when `weight = 0`)

Recording or updating a set automatically advances matching active `personal_record` goals (`direction: "increase"`) for the same exercise (case-insensitive) when the recorded reps (for `reps` goals) or converted weight (for `kg`/`lb` goals) surpasses the goal's `current_value`.

### List Weight Training Sets

`GET /api/v1/weight-training-sets`

Returns a paginated list of recorded sets ordered by `performed_at DESC, id DESC`.
- Regular members receive only their own sets.
- Admins receive sets across all members (with an embedded `user` summary `{ id, name, email }`) and can optionally filter by `user_id` or `user_name`.

#### Query Parameters

| Parameter | Type | Required | Rules / Notes |
| --- | --- | --- | --- |
| `user_id` | `integer` | No | *(Admin only)* Filter sets by a specific user ID |
| `user_name` | `string` | No | *(Admin only)* Case-insensitive substring filter on the set owner's name |
| `exercise_name` | `string` | No | Substring search on `exercise_name` |
| `weight_unit` | `string` | No | Filter by `kg` or `lb` |
| `min_reps` | `integer` | No | Minimum reps performed (`>=`) |
| `performed_from` | `string` | No | Lower date/datetime bound on `performed_at` |
| `performed_to` | `string` | No | Upper date/datetime bound on `performed_at` |
| `page` | `integer` | No | Page number (default: `1`) |
| `per_page` | `integer` | No | Items per page, clamped to `1`–`100` (default: `15`) |

Also available per user via `GET /api/v1/users/{user}/weight-training-sets` *(Owner or Admin)* with the same query filters (excluding `user_id`).

---

### Record Weight Training Set

`POST /api/v1/weight-training-sets`

#### Body Parameters

| Parameter | Type | Required | Rules / Notes |
| --- | --- | --- | --- |
| `exercise_name` | `string` | Yes | Max `100` characters |
| `reps` | `integer` | Yes | Between `1` and `1000` |
| `set_number` | `integer` | No | Nullable, between `1` and `100` (default: `1`) |
| `weight` | `number` | No | Nullable, between `0` and `999999.99` (default: `0`) |
| `weight_unit` | `string` | No | Nullable, `kg` or `lb` (default: `kg`) |
| `rpe` | `number` | No | Nullable, between `1` and `10` |
| `rest_seconds` | `integer` | No | Nullable, between `0` and `3600` |
| `performed_at` | `string` | No | Nullable, valid date/datetime (default: current timestamp) |
| `notes` | `string` | No | Nullable, max `1000` characters |

#### Example Request

```json
{
  "exercise_name": "Bench Press",
  "set_number": 1,
  "reps": 10,
  "weight": 80.0,
  "weight_unit": "kg",
  "rpe": 8.5,
  "rest_seconds": 90,
  "notes": "Controlled tempo"
}
```

#### Response `201 Created`

```json
{
  "data": {
    "id": 1,
    "user_id": 1,
    "exercise_name": "Bench Press",
    "set_number": 1,
    "reps": 10,
    "weight": 80,
    "weight_unit": "kg",
    "rpe": 8.5,
    "rest_seconds": 90,
    "performed_at": "2026-12-20T17:30:00.000000Z",
    "notes": "Controlled tempo",
    "metrics": {
      "volume": 800,
      "estimated_one_rep_max": 106.67
    },
    "created_at": "2026-12-20T17:30:00.000000Z",
    "updated_at": "2026-12-20T17:30:00.000000Z"
  }
}
```

---

### Show Weight Training Set

`GET /api/v1/weight-training-sets/{weight_training_set}` *(Owner or Admin)*

Returns `200 OK` with `{ "data": <WeightTrainingSetResource> }`.

---

### Update Weight Training Set

`PUT /api/v1/weight-training-sets/{weight_training_set}` or `PATCH /api/v1/weight-training-sets/{weight_training_set}` *(Owner only)*

All fields are optional (`sometimes`). Updates the recorded set, recalculates `metrics`, and syncs matching active `personal_record` goals belonging to the set's owner.

Returns `200 OK` with `{ "data": <WeightTrainingSetResource> }`.

---

### Delete Weight Training Set

`DELETE /api/v1/weight-training-sets/{weight_training_set}` *(Owner only)*

Returns `204 No Content`.

---

## Weight Loss Plan Generator

Generates a deterministic workout plan matched from seeded `plan_templates` along with Mifflin-St Jeor calorie and protein targets:
- **Target Calories:** `max(floor, tdee - 500)` where `floor` is `1500` kcal (male) or `1200` kcal (female)
- **Protein Target:** `round(weight_kg * 1.2)` grams/day
- **Low-Impact Safety Swap:** When `bmi >= 30`, `needs_low_impact` is `true` and any `high`-impact template exercise with a `safe_alternative_id` is automatically replaced with its low-impact alternative
- **Circuit Scaling:** `15_min` (`2` rounds, `30s` work / `20s` rest), `30_min` (`3` rounds, `40s` work / `20s` rest), `45_min` (`4` rounds, `45s` work / `15s` rest)

### Generate Weight Loss Plan

`POST /api/plans/generate` (also available at `POST /api/v1/plans/generate`) *(Requires Bearer Token)*

#### Body Parameters

| Parameter | Type | Required | Rules / Notes |
| --- | --- | --- | --- |
| `gender` | `string` | Yes | `male` or `female` |
| `age` | `integer` | Yes | Between `16` and `85` |
| `height_cm` | `number` | Yes | Between `120` and `230` |
| `weight_kg` | `number` | Yes | Between `35` and `250` |
| `experience_level` | `string` | Yes | `beginner` or `intermediate` |
| `equipment` | `string` | Yes | `none`, `basic_home`, or `gym` |
| `free_time` | `string` | Yes | `15_min` (`2`×`30s/20s`), `30_min` (`3`×`40s/20s`), or `45_min` (`4`×`45s/15s`) |
| `days_per_week` | `integer` | Yes | `3`, `4`, or `5` |
| `activity_level` | `string` | No | `sedentary`, `light` (default), or `moderate` |

#### Example Request

```json
{
  "gender": "male",
  "age": 30,
  "height_cm": 180,
  "weight_kg": 80,
  "experience_level": "beginner",
  "equipment": "none",
  "free_time": "30_min",
  "days_per_week": 3,
  "activity_level": "light"
}
```

#### Response `201 Created`

```json
{
  "calorie_summary": {
    "bmi": 24.69,
    "needs_low_impact": false,
    "bmr": 1780,
    "tdee": 2448,
    "target_calories": 1948,
    "protein_grams": 96
  },
  "plan": {
    "id": 1,
    "user_id": 1,
    "plan_template_id": 1,
    "name": "Beginner Bodyweight 3-Day Weight Loss",
    "experience_level": "beginner",
    "equipment": "none",
    "free_time": "30_min",
    "days_per_week": 3,
    "bmi": 24.69,
    "needs_low_impact": false,
    "bmr": 1780,
    "tdee": 2448,
    "target_calories": 1948,
    "protein_grams": 96,
    "created_at": "2026-12-21T12:00:00.000000Z",
    "updated_at": "2026-12-21T12:00:00.000000Z",
    "days": [
      {
        "id": 1,
        "fitness_plan_id": 1,
        "day_number": 1,
        "name": "Day 1",
        "created_at": "2026-12-21T12:00:00.000000Z",
        "updated_at": "2026-12-21T12:00:00.000000Z",
        "exercises": [
          {
            "id": 1,
            "plan_day_id": 1,
            "exercise_id": 14,
            "sort_order": 1,
            "rounds": 3,
            "work_sec": 40,
            "rest_sec": 20,
            "created_at": "2026-12-21T12:00:00.000000Z",
            "updated_at": "2026-12-21T12:00:00.000000Z",
            "exercise": {
              "id": 14,
              "name": "Jumping Jacks",
              "description": "Full-body plyometric cardio jump spreading legs and raising arms overhead.",
              "muscle_group": "cardio",
              "equipment": "none",
              "impact_level": "high",
              "safe_alternative_id": 1,
              "created_at": "2026-12-21T12:00:00.000000Z",
              "updated_at": "2026-12-21T12:00:00.000000Z"
            }
          }
        ]
      }
    ]
  }
}
```

Returns `422 Unprocessable Entity` on invalid input or when no template matches `(experience_level, equipment, days_per_week)`.

---

## Admin Panel Frontend Notes (Next.js)

These requirements apply to the Next.js admin UI consuming this API:

### All Goals Tab (`siteurl/admin/goals`)

- **User Name Autocomplete Filter (No Static Dropdown):**
  - Replace any `<select>` user dropdown in the filter bar with a text `<input>` paired with an autocomplete suggestion popover/listbox.
  - Debounce input changes (e.g., `250–300ms`) and query `GET /api/v1/users/autocomplete?search=<query>&limit=10`.
  - Render matching suggestions from `data` (`{ id, name, email, is_active }`).
  - When an admin selects a suggestion from the autocomplete list, filter goals with `GET /api/v1/goals?user_id=<selected.id>`.
  - If the admin types a partial name and filters without picking a specific suggestion, filter with `GET /api/v1/goals?user_name=<typed_name>`.
  - Clearing the input clears both `user_id` and `user_name` query parameters.
- **Read-Only Access for Other Users' Goals & PRs:**
  - Admins can view all users' weight goals, personal record (PR) goals, and weight training sets, but **cannot** update or delete another user's goals, PRs, or sets (`403 Forbidden` is enforced by the API).
  - Hide or omit Edit / Update Progress / Delete action buttons on `/admin/goals` for any goal where `goal.user_id !== currentUser.id`.

### Users Management (`siteurl/admin/users`)

- **No Edit User Info Action for Admins:**
  - Do **not** render an Edit User form/button for other users on `/admin/users`. Calling `PUT`/`PATCH /api/v1/users/{user}` for another user returns `403 Forbidden`.
- **Allowed Admin Actions on User Rows:**
  - **Deactivate:** `PATCH /api/v1/users/{user}/deactivate` (when `user.is_active === true` and `user.id !== currentUser.id`). Revokes all of that user's tokens immediately.
  - **Reactivate (optional toggle):** `PATCH /api/v1/users/{user}/activate` (when `user.is_active === false` and `user.id !== currentUser.id`).
  - **Delete:** `DELETE /api/v1/users/{user}` (permanently deletes the user and cascades profile, goals, and weight training sets).
