# Recommendations: Info & Features After User Logs In

This document outlines what to show and build after a user is logged in, aligned with Iterinary (shared travel & food itineraries).

**Status: Implemented.** All items below are in place.

---

## 1. **Dashboard (implemented)**

- **Welcome message:** "Welcome back, [First name]"
- **User info:** Email and name (from `userinfo`)
- **Quick actions:** Cards link to My itineraries, Create itinerary, Share (via My itineraries), Nearby (via itinerary view)
- **Account summary:** Email, name; link to Profile and sign-in (forgot password)
- **Sign out:** Clear session and redirect to Home.php

**File:** `dashboard.php` — requires login, fetches `fname`, `lname`, `email` from `userinfo`.

---

## 2. **Recommended info to show after login**

| Area | What to show | Priority |
|------|----------------|----------|
| **Identity** | First name (or "there" if missing), email | Done on dashboard |
| **My itineraries** | List of itineraries the user created or was invited to | High |
| **Recent / active** | Last viewed or active itinerary, quick link | Medium |
| **Share** | Personal code or QR for selected itinerary | High |
| **Account** | Email, name, change password, delete account | Medium |

---

## 3. **Recommended features to build next**

1. **My itineraries**
   - List itineraries (title, dates, share code if any).
   - Create / edit / delete.
   - DB: e.g. `itineraries` (id, user_id or owner_email, title, created_at, updated_at).

2. **Create / edit itinerary**
   - Title, optional dates, list of stops.
   - Per stop: name, address or lat/lng (map location), order.
   - DB: e.g. `itinerary_stops` (itinerary_id, name, lat, lng, sort_order).

3. **Share with code or QR**
   - Generate unique code (and optional short link) for an itinerary.
   - Generate QR that points to view-itinerary.php?code=XXX.
   - DB: store code (and optional short_url) on `itineraries` or a `share_codes` table.

4. **Map & routes**
   - Show pins for itinerary stops (e.g. Leaflet or Google Maps).
   - “Set map location” per stop (search or click on map).
   - “Get routes” between stops (directions API or link to Google Maps).

5. **Nearby restos & cafés**
   - For each stop (or center point), call a places API (e.g. Google Places, Foursquare) or use static data.
   - Show list + link to map/directions.

6. **Profile / account**
   - Page “Account” or “Profile”: show email, name (from `userinfo`).
   - Change password (reuse forgot-password flow or dedicated form).
   - Optional: edit name, email (with verification).

---

## 4. **Navigation after login**

- **Header when logged in:** Logo → Home | Dashboard | [Email or name] | Sign out.
- **Home:** If you convert `Home.html` to `Home.php`, show “Dashboard” and “Sign out” instead of “Sign In” and “Sign Up” when `$_SESSION['signed_in']` is set.
- **Protected pages:** Any page that needs login should check `$_SESSION['signed_in']` and redirect to `signIn/signInForm.php` if not set.

---

## 5. **Security**

- Always check `$_SESSION['signed_in']` and `$_SESSION['user_email']` on dashboard and any future protected pages.
- Use the same CSRF pattern as sign-up/sign-in for forms that change data.
- For “view by code”, validate the code and only expose public itinerary data (no account details).

---

## 6. **Current flow**

1. User signs in → redirect to `dashboard.php`.
2. Dashboard shows welcome, quick actions (placeholders), account summary, Sign out.
3. Sign out → `signOut.php` destroys session → redirect to `Home.html`.
