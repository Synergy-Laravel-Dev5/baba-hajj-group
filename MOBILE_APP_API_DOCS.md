# Baba Hajj & Umrah Mobile App — REST API Documentation

**Base URL:** `{{APP_URL}}/api/app` (e.g. `http://127.0.0.1:8000/api/app`)  
**Version:** `2.0`  
**Format:** `application/json` (use `multipart/form-data` for file uploads)

## Authentication Header (Protected Routes)
```http
Accept: application/json
Authorization: Bearer <token>
```

---

## 1. User Authentication Module

### 1.1 Register User
- **Endpoint:** `POST /api/app/auth/register`
- **Auth:** Public
- **Body (JSON):**
```json
{
  "name": "Muhammad Ali",
  "phone": "03001234567",
  "email": "ali@example.com",
  "password": "password123",
  "fcm_token": "optional_firebase_token",
  "device_name": "iPhone 15 Pro"
}
```
- **Response (201):**
```json
{
  "success": true,
  "message": "Registration successful. Welcome to Baba Hajj Group!",
  "data": {
    "token": "1|abc123token...",
    "token_type": "Bearer",
    "user": {
      "id": 1,
      "name": "Muhammad Ali",
      "phone": "03001234567",
      "email": "ali@example.com",
      "avatar_url": null,
      "status": "active"
    }
  }
}
```

### 1.2 Login User
- **Endpoint:** `POST /api/app/auth/login`
- **Auth:** Public
- **Body (JSON):**
```json
{
  "identifier": "03001234567",
  "password": "password123",
  "fcm_token": "optional_firebase_push_token",
  "device_name": "Samsung S24"
}
```
*(Note: `identifier` accepts either Phone Number or Email.)*

### 1.3 Get Profile
- **Endpoint:** `GET /api/app/auth/profile`
- **Auth:** Bearer Token Required
- **Response:** Returns user profile, unread chat count, and unread notifications count.

### 1.4 Update Profile
- **Endpoint:** `POST /api/app/auth/profile`
- **Auth:** Bearer Token Required
- **Body (`multipart/form-data` or JSON):** `name`, `email`, `city`, `fcm_token`, `avatar` (optional image file).

### 1.5 Change Password
- **Endpoint:** `POST /api/app/auth/change-password`
- **Auth:** Bearer Token Required
- **Body (JSON):**
```json
{
  "current_password": "password123",
  "new_password": "newpassword123",
  "new_password_confirmation": "newpassword123"
}
```

### 1.6 Logout
- **Endpoint:** `POST /api/app/auth/logout`
- **Auth:** Bearer Token Required

---

## 2. Hajj & Umrah Packages Module

### 2.1 List All Active Packages
- **Endpoint:** `GET /api/app/packages`
- **Auth:** Public
- **Query Params:**
  - `type`: `hajj` or `umrah`
  - `search`: keyword filter

### 2.2 Hajj Packages Only
- **Endpoint:** `GET /api/app/packages/hajj`
- **Auth:** Public

### 2.3 Umrah Packages Only
- **Endpoint:** `GET /api/app/packages/umrah`
- **Auth:** Public

### 2.4 Package Details
- **Endpoint:** `GET /api/app/packages/{id}`
- **Auth:** Public
- **Returns:** Full package info, `duration_pricing_options`, accommodations (Makkah, Madinah, Azizia, multi-city), flights, transport plan, inclusions, exclusions, requirements, and terms.

---

## 3. Booking Requests & My Bookings

### 3.1 Submit Booking Request
- **Endpoint:** `POST /api/app/bookings`
- **Auth:** Public or Authenticated (auto-links `app_user_id` if Bearer token is sent)
- **Body (`multipart/form-data` or JSON):**
```json
{
  "package_id": 1,
  "full_name": "Tariq Mahmood",
  "contact": "03009876543",
  "email": "tariq@example.com",
  "pax": 2,
  "room_type": "double",
  "passport_number": "AB1234567",
  "cnic_number": "42101-1234567-1",
  "special_request": "Near Haram view requested",
  "passport_document": "(optional file)",
  "nic_or_visa_document": "(optional file)"
}
```
*(Valid `room_type`: `sharing`, `quad`, `triple`, `double`.)*

### 3.2 My Bookings List
- **Endpoint:** `GET /api/app/bookings/my`
- **Auth:** Bearer Token Required

### 3.3 Single Booking Detail
- **Endpoint:** `GET /api/app/bookings/{id}`
- **Auth:** Bearer Token Required

---

## 4. Live In-App Support Chat

### 4.1 Get Chat Messages
- **Endpoint:** `GET /api/app/chat/messages`
- **Auth:** Bearer Token Required
- **Description:** Returns chat history between the user and Baba Hajj Group admin support desk.

### 4.2 Send Chat Message
- **Endpoint:** `POST /api/app/chat/send`
- **Auth:** Bearer Token Required
- **Body (`multipart/form-data` or JSON):**
```json
{
  "message": "Assalam-o-Alaikum, is ziyarat transport included?",
  "attachment": "(optional image or pdf)"
}
```

### 4.3 Mark Chat Messages as Read
- **Endpoint:** `POST /api/app/chat/read`
- **Auth:** Bearer Token Required

---

## 5. In-App Notifications

### 5.1 List Notifications
- **Endpoint:** `GET /api/app/notifications`
- **Auth:** Bearer Token Required

### 5.2 Mark Single Notification as Read
- **Endpoint:** `POST /api/app/notifications/{id}/read`
- **Auth:** Bearer Token Required

### 5.3 Mark All Notifications as Read
- **Endpoint:** `POST /api/app/notifications/read-all`
- **Auth:** Bearer Token Required

---

## 6. Pilgrim Resources, Guides, Videos, Books, Ziyarat & Duas

All endpoints below are **Public (`GET`)**:

| Resource | List Endpoint | Detail Endpoint |
|---|---|---|
| **Hajj Guidelines** | `GET /api/app/guides` | `GET /api/app/guides/{id}` |
| **Video Tutorials & Live** | `GET /api/app/videos` | `GET /api/app/videos/{id}` |
| **Hajj Books & PDFs** | `GET /api/app/books` | `GET /api/app/books/{id}` |
| **Ziyarat Places** | `GET /api/app/ziyarat` | `GET /api/app/ziyarat/{id}` |
| **Essential Duas** | `GET /api/app/duas` | — |
| **Emergency Contacts** | `GET /api/app/emergency-contacts` | — |
