# Property Booking Platform API

Backend API for a property booking platform built with Laravel, MySQL, and RESTful API.
Similar to Traveloka, Airbnb, or Tiket.com — focused on booking flow, discount/coupon logic,
property filtering, infinite scroll, and query performance.

---

## Tech Stack

- **Framework:** Laravel 13
- **Language:** PHP 8.3.10
- **Database:** MySQL
- **Tools:** Postman, Git, Laragon

---

## Setup Instructions

### 1. Clone Repository

```bash
git clone <repository-url>
cd property-booking-platform
```

### 2. Install Dependencies

```bash
composer install
```

### 3. Copy Environment File

```bash
cp .env.example .env
```

### 4. Configure `.env`

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=db_propertybookingplatform
DB_USERNAME=root
DB_PASSWORD=
```

### 5. Generate App Key

```bash
php artisan key:generate
```

### 6. Run Migration

```bash
php artisan migrate
```

### 7. Run Seeder

```bash
php artisan db:seed
```

Seeder akan mengisi data awal:

- 10 data property (Hotel, Villa, Apartment, Guest House)
- 20 data room (2 room per property)
- 9 data coupon

### 8. Run Server

```bash
php artisan serve
```

Server berjalan di `http://127.0.0.1:8000`

---

## Database Design

### Table Structure & Relations

```
properties
├── id (PK)
├── name
├── city (index)
├── address
├── type ENUM(HOTEL, VILLA, APARTMENT, GUEST_HOUSE) (index)
├── rating (index)
└── timestamps

rooms
├── id (PK)
├── property_id (FK → properties.id CASCADE DELETE) (index)
├── name
├── capacity (index)
├── price_per_night (index)
├── total_unit
├── available_unit (index)
└── timestamps

bookings
├── id (PK)
├── booking_code UNIQUE (index)
├── room_id (FK → rooms.id RESTRICT DELETE)
├── coupon_id nullable (FK → coupons.id NULL ON DELETE)
├── customer_name
├── customer_email (index)
├── check_in_date (index)
├── check_out_date (index)
├── composite index (check_in_date, check_out_date)
├── total_nights
├── price_per_night (snapshot harga saat booking)
├── subtotal
├── auto_discount_amount
├── coupon_discount_amount
├── final_price
├── status ENUM(PENDING, PAID, CANCELLED, EXPIRED) (index)
└── timestamps

coupons
├── id (PK)
├── code UNIQUE (index)
├── type ENUM(percentage, flat)
├── value
├── max_discount nullable
├── min_transaction
├── is_active (index)
└── timestamps

coupon_usages
├── id (PK)
├── coupon_id (FK → coupons.id CASCADE DELETE) (index)
├── booking_id (FK → bookings.id CASCADE DELETE)
├── customer_email (index)
├── UNIQUE(coupon_id, customer_email)
└── timestamps

payments
├── id (PK)
├── booking_id UNIQUE (FK → bookings.id CASCADE DELETE) (index)
├── amount
├── method ENUM(BANK_TRANSFER, CASH, CREDIT_CARD, E_WALLET)
├── status ENUM(SUCCESS, FAILED) (index)
├── reference_number nullable
├── paid_at
└── timestamps

booking_status_histories
├── id (PK)
├── booking_id (FK → bookings.id CASCADE DELETE) (index)
├── status ENUM(PENDING, PAID, CANCELLED, EXPIRED) (index)
├── note nullable
└── timestamps
```

### Design Decisions

**Mengapa ada tabel `coupon_usages`?**
Mencegah satu customer menggunakan kupon yang sama lebih dari sekali.
Pengecekan dilakukan berdasarkan `customer_email` + `coupon_id` dengan unique constraint.

**Mengapa `price_per_night` di-snapshot di tabel `bookings`?**
Supaya perubahan harga room di masa depan tidak mempengaruhi booking yang sudah ada.
Harga dikunci pada saat booking dibuat.

**Mengapa `restrictOnDelete` di `bookings → rooms`?**
Mencegah room dihapus selama masih ada data booking yang berelasi,
menjaga integritas data historis transaksi.

**Mengapa ada `booking_status_histories`?**
Untuk audit trail setiap perubahan status booking (PENDING → PAID, PENDING → CANCELLED, dll).
Memudahkan debugging dan monitoring transaksi.

---

## API Endpoints

### Property

| Method    | Endpoint               | Description                                     |
| --------- | ---------------------- | ----------------------------------------------- |
| GET       | `/api/properties`      | List property dengan filter & cursor pagination |
| POST      | `/api/properties`      | Buat property baru                              |
| GET       | `/api/properties/{id}` | Detail property beserta rooms                   |
| PUT/PATCH | `/api/properties/{id}` | Update property                                 |
| DELETE    | `/api/properties/{id}` | Hapus property                                  |

### Room

| Method    | Endpoint                                      | Description                                |
| --------- | --------------------------------------------- | ------------------------------------------ |
| GET       | `/api/rooms`                                  | List semua room                            |
| POST      | `/api/properties/{propertyId}/rooms`          | Buat room baru di property tertentu        |
| GET       | `/api/properties/{propertyId}/rooms/{roomId}` | Detail room berdasarkan property & room ID |
| PUT/PATCH | `/api/properties/{propertyId}/rooms/{roomId}` | Update room berdasarkan property & room ID |
| DELETE    | `/api/properties/{propertyId}/rooms/{roomId}` | Hapus room berdasarkan property & room ID  |
| GET       | `/api/rooms/properties/{propertyId}`          | List room berdasarkan property ID          |
| GET       | `/api/rooms/{roomId}`                         | Detail room berdasarkan room ID            |
| PUT/PATCH | `/api/rooms/update/{roomId}`                  | Update room berdasarkan room ID            |
| DELETE    | `/api/rooms/{roomId}`                         | Hapus room berdasarkan room ID             |

### Booking

| Method | Endpoint                    | Description                          |
| ------ | --------------------------- | ------------------------------------ |
| POST   | `/api/bookings`             | Buat booking baru                    |
| GET    | `/api/bookings/{id}`        | Detail booking                       |
| PATCH  | `/api/bookings/{id}/pay`    | Bayar booking (PENDING → PAID)       |
| PATCH  | `/api/bookings/{id}/cancel` | Cancel booking (PENDING → CANCELLED) |
| GET    | `/api/bookingsAll`          | List semua booking                   |
| GET    | `/api/bookingsPaid`         | List booking dengan status PAID      |
| GET    | `/api/bookingsPending`      | List booking dengan status PENDING   |
| GET    | `/api/bookingsCancelled`    | List booking dengan status CANCELLED |
| GET    | `/api/bookingsExpired`      | List booking dengan status EXPIRED   |

---

## Sample Request & Response

## PROPERTY

### 1. GET /api/properties (dengan filter & pagination)

**Request:**

```http
GET /api/properties?city=Bali&type=HOTEL&minRating=4&limit=5&cursor=3
Accept: application/json
Content-Type : application/json
```

**Response:**

```json
{
  "success": true,
  "message": "Data property berhasil diambil.",
  "data": [
    {
      "id": 5,
      "name": "Hotel Pantai Indah",
      "city": "Bali",
      "address": "Jl. Legian No. 99, Kuta, Bali",
      "type": "HOTEL",
      "rating": "4.7",
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "rooms": [
        {
          "id": 9,
          "property_id": 5,
          "name": "Superior Room",
          "capacity": 2,
          "price_per_night": "950000.00",
          "total_unit": 12,
          "available_unit": 10,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        },
        {
          "id": 10,
          "property_id": 5,
          "name": "Ocean View Suite",
          "capacity": 4,
          "price_per_night": "1800000.00",
          "total_unit": 4,
          "available_unit": 2,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        }
      ]
    }
  ],
  "nextCursor": null,
  "hasNextPage": false
}
```

### 2. GET /api/properties

**Request:**

```http
GET /api/properties
Accept: application/json
Content-Type : application/json
```

**Response:**

```json
{
  "success": true,
  "message": "Data property berhasil diambil.",
  "data": [
    {
      "id": 1,
      "name": "Hotel Bintang Nusantara",
      "city": "Jakarta",
      "address": "Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta",
      "type": "HOTEL",
      "rating": "4.5",
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "rooms": [
        {
          "id": 1,
          "property_id": 1,
          "name": "Deluxe Room",
          "capacity": 2,
          "price_per_night": "850000.00",
          "total_unit": 10,
          "available_unit": 7,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T04:19:56.000000Z"
        },
        {
          "id": 2,
          "property_id": 1,
          "name": "Suite Room",
          "capacity": 4,
          "price_per_night": "1500000.00",
          "total_unit": 5,
          "available_unit": 3,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T04:26:01.000000Z"
        }
      ]
    },
    {
      "id": 2,
      "name": "Villa Bukit Indah",
      "city": "Bandung",
      "address": "Jl. Dago Pakar No. 45, Bandung, Jawa Barat",
      "type": "VILLA",
      "rating": "4.8",
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "rooms": [
        {
          "id": 3,
          "property_id": 2,
          "name": "Villa Standard",
          "capacity": 4,
          "price_per_night": "1200000.00",
          "total_unit": 6,
          "available_unit": 5,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        },
        {
          "id": 4,
          "property_id": 2,
          "name": "Villa Premium",
          "capacity": 6,
          "price_per_night": "2000000.00",
          "total_unit": 3,
          "available_unit": 2,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        }
      ]
    },
    {
      "id": 3,
      "name": "Apartment Grand Residence",
      "city": "Surabaya",
      "address": "Jl. Pemuda No. 78, Surabaya, Jawa Timur",
      "type": "APARTMENT",
      "rating": "4.2",
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "rooms": [
        {
          "id": 5,
          "property_id": 3,
          "name": "Studio Unit",
          "capacity": 2,
          "price_per_night": "600000.00",
          "total_unit": 15,
          "available_unit": 12,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        },
        {
          "id": 6,
          "property_id": 3,
          "name": "2 Bedroom Unit",
          "capacity": 4,
          "price_per_night": "1100000.00",
          "total_unit": 8,
          "available_unit": 6,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        }
      ]
    },
    {
      "id": 4,
      "name": "Guest House Melati",
      "city": "Yogyakarta",
      "address": "Jl. Malioboro No. 56, Yogyakarta, DIY",
      "type": "GUEST_HOUSE",
      "rating": "4.0",
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "rooms": [
        {
          "id": 7,
          "property_id": 4,
          "name": "Kamar Standar",
          "capacity": 2,
          "price_per_night": "350000.00",
          "total_unit": 8,
          "available_unit": 7,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        },
        {
          "id": 8,
          "property_id": 4,
          "name": "Kamar Deluxe",
          "capacity": 3,
          "price_per_night": "500000.00",
          "total_unit": 4,
          "available_unit": 4,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        }
      ]
    },
    {
      "id": 5,
      "name": "Hotel Pantai Indah",
      "city": "Bali",
      "address": "Jl. Legian No. 99, Kuta, Bali",
      "type": "HOTEL",
      "rating": "4.7",
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "rooms": [
        {
          "id": 9,
          "property_id": 5,
          "name": "Superior Room",
          "capacity": 2,
          "price_per_night": "950000.00",
          "total_unit": 12,
          "available_unit": 10,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        },
        {
          "id": 10,
          "property_id": 5,
          "name": "Ocean View Suite",
          "capacity": 4,
          "price_per_night": "1800000.00",
          "total_unit": 4,
          "available_unit": 2,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        }
      ]
    },
    {
      "id": 6,
      "name": "Villa Sawah Ubud",
      "city": "Bali",
      "address": "Jl. Raya Ubud No. 12, Ubud, Bali",
      "type": "VILLA",
      "rating": "4.9",
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "rooms": [
        {
          "id": 11,
          "property_id": 6,
          "name": "Private Pool Villa",
          "capacity": 2,
          "price_per_night": "2500000.00",
          "total_unit": 4,
          "available_unit": 3,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        },
        {
          "id": 12,
          "property_id": 6,
          "name": "Family Villa",
          "capacity": 6,
          "price_per_night": "3500000.00",
          "total_unit": 2,
          "available_unit": 2,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        }
      ]
    },
    {
      "id": 7,
      "name": "Apartment City View",
      "city": "Jakarta",
      "address": "Jl. Thamrin No. 200, Jakarta Pusat, DKI Jakarta",
      "type": "APARTMENT",
      "rating": "4.3",
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "rooms": [
        {
          "id": 13,
          "property_id": 7,
          "name": "Studio Apartment",
          "capacity": 2,
          "price_per_night": "700000.00",
          "total_unit": 20,
          "available_unit": 15,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        },
        {
          "id": 14,
          "property_id": 7,
          "name": "Executive Apartment",
          "capacity": 3,
          "price_per_night": "1200000.00",
          "total_unit": 10,
          "available_unit": 8,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        }
      ]
    },
    {
      "id": 8,
      "name": "Hotel Gunung Mas",
      "city": "Malang",
      "address": "Jl. Ijen No. 34, Malang, Jawa Timur",
      "type": "HOTEL",
      "rating": "4.1",
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "rooms": [
        {
          "id": 15,
          "property_id": 8,
          "name": "Standard Room",
          "capacity": 2,
          "price_per_night": "450000.00",
          "total_unit": 10,
          "available_unit": 9,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        },
        {
          "id": 16,
          "property_id": 8,
          "name": "Mountain Suite",
          "capacity": 4,
          "price_per_night": "900000.00",
          "total_unit": 4,
          "available_unit": 3,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        }
      ]
    },
    {
      "id": 9,
      "name": "Guest House Cempaka",
      "city": "Bandung",
      "address": "Jl. Cihampelas No. 67, Bandung, Jawa Barat",
      "type": "GUEST_HOUSE",
      "rating": "3.9",
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "rooms": [
        {
          "id": 17,
          "property_id": 9,
          "name": "Kamar Single",
          "capacity": 1,
          "price_per_night": "250000.00",
          "total_unit": 6,
          "available_unit": 5,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        },
        {
          "id": 18,
          "property_id": 9,
          "name": "Kamar Double",
          "capacity": 2,
          "price_per_night": "400000.00",
          "total_unit": 6,
          "available_unit": 4,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        }
      ]
    },
    {
      "id": 10,
      "name": "Villa Tepi Danau",
      "city": "Medan",
      "address": "Jl. Samosir No. 8, Danau Toba, Sumatera Utara",
      "type": "VILLA",
      "rating": "4.6",
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "rooms": [
        {
          "id": 19,
          "property_id": 10,
          "name": "Lakeside Villa",
          "capacity": 4,
          "price_per_night": "1800000.00",
          "total_unit": 5,
          "available_unit": 4,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        },
        {
          "id": 20,
          "property_id": 10,
          "name": "Premium Lakeside Villa",
          "capacity": 6,
          "price_per_night": "2800000.00",
          "total_unit": 3,
          "available_unit": 2,
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        }
      ]
    }
  ],
  "nextCursor": null,
  "hasNextPage": false
}
```

### 3. GET /api/properties/{id}

**Request:**

```http
GET /api/properties/{id}
Accept: application/json
Content-Type : application/json
```

**Response:**

```json
{
  "success": true,
  "message": "Detail property berhasil diambil.",
  "data": {
    "id": 1,
    "name": "Hotel Bintang Nusantara",
    "city": "Jakarta",
    "address": "Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta",
    "type": "HOTEL",
    "rating": "4.5",
    "created_at": "2026-06-26T11:17:30.000000Z",
    "updated_at": "2026-06-26T11:17:30.000000Z",
    "rooms": [
      {
        "id": 1,
        "property_id": 1,
        "name": "Deluxe Room",
        "capacity": 2,
        "price_per_night": "850000.00",
        "total_unit": 10,
        "available_unit": 7,
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T04:19:56.000000Z"
      },
      {
        "id": 2,
        "property_id": 1,
        "name": "Suite Room",
        "capacity": 4,
        "price_per_night": "1500000.00",
        "total_unit": 5,
        "available_unit": 3,
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T04:26:01.000000Z"
      }
    ]
  }
}
```

### 4. POST /api/properties

**Request:**

```http
POST /api/properties
Accept: application/json
Content-Type: application/json

{
    "name": "Hotel Test 30",
    "city": "Jakarta",
    "address": "Jl. Test No. 1, Jakarta",
    "type": "HOTEL",
    "rating": 4.5
}
```

**Response:**

```json
{
  "success": true,
  "message": "Property berhasil dibuat.",
  "data": {
    "name": "Hotel Test 30",
    "city": "Jakarta",
    "address": "Jl. Test No. 1, Jakarta",
    "type": "HOTEL",
    "rating": 4.5,
    "updated_at": "2026-06-26T04:58:01.000000Z",
    "created_at": "2026-06-26T04:58:01.000000Z",
    "id": 11
  }
}
```

### 5. PUT /api/properties/{id}

**Request:**

```http
PUT /api/properties/{id}
Accept: application/json
Content-Type: application/json

{
	"name": "Villa Tepi Pantai",
    "city": "Jakarta"
}
```

**Response:**

```json
{
  "success": true,
  "message": "Property berhasil diupdate.",
  "data": {
    "id": 11,
    "name": "Villa Tepi Pantai",
    "city": "Jakarta",
    "address": "Jl. Test No. 1, Jakarta",
    "type": "HOTEL",
    "rating": "4.5",
    "created_at": "2026-06-26T04:58:01.000000Z",
    "updated_at": "2026-06-26T05:01:59.000000Z",
    "rooms": []
  }
}
```

### 6. PATCH /api/properties/{id}

**Request:**

```http
PATCH /api/properties/{id}
Accept: application/json
Content-Type: application/json

{
	"name": "Villa Jakarta Utara",
    "city": "Jakarta"
}
```

**Response:**

```json
{
  "success": true,
  "message": "Property berhasil diupdate.",
  "data": {
    "id": 11,
    "name": "Villa Jakarta Utara",
    "city": "Jakarta",
    "address": "Jl. Test No. 1, Jakarta",
    "type": "HOTEL",
    "rating": "4.5",
    "created_at": "2026-06-26T04:58:01.000000Z",
    "updated_at": "2026-06-26T05:03:45.000000Z",
    "rooms": []
  }
}
```

### 7. DELETE /api/properties/{id}

**Request:**

```http
DELETE /api/properties/{id}
Accept: application/json
Content-Type: application/json
```

**Response:**

```json
{
  "success": true,
  "message": "Property berhasil dihapus."
}
```

## ROOM

### 1. GET /api/rooms

**Request:**

```http
GET /api/rooms
Accept: application/json
Content-Type : application/json
```

**Response:**

```json
{
  "success": true,
  "message": "Data room berhasil diambil.",
  "data": [
    {
      "id": 1,
      "property_id": 1,
      "name": "Deluxe Room",
      "capacity": 2,
      "price_per_night": "850000.00",
      "total_unit": 10,
      "available_unit": 7,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T04:19:56.000000Z",
      "property": {
        "id": 1,
        "name": "Hotel Bintang Nusantara",
        "city": "Jakarta",
        "address": "Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta",
        "type": "HOTEL",
        "rating": "4.5",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    {
      "id": 2,
      "property_id": 1,
      "name": "Suite Room",
      "capacity": 4,
      "price_per_night": "1500000.00",
      "total_unit": 5,
      "available_unit": 3,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T04:26:01.000000Z",
      "property": {
        "id": 1,
        "name": "Hotel Bintang Nusantara",
        "city": "Jakarta",
        "address": "Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta",
        "type": "HOTEL",
        "rating": "4.5",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    {
      "id": 3,
      "property_id": 2,
      "name": "Villa Standard",
      "capacity": 4,
      "price_per_night": "1200000.00",
      "total_unit": 6,
      "available_unit": 5,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "property": {
        "id": 2,
        "name": "Villa Bukit Indah",
        "city": "Bandung",
        "address": "Jl. Dago Pakar No. 45, Bandung, Jawa Barat",
        "type": "VILLA",
        "rating": "4.8",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    {
      "id": 4,
      "property_id": 2,
      "name": "Villa Premium",
      "capacity": 6,
      "price_per_night": "2000000.00",
      "total_unit": 3,
      "available_unit": 2,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "property": {
        "id": 2,
        "name": "Villa Bukit Indah",
        "city": "Bandung",
        "address": "Jl. Dago Pakar No. 45, Bandung, Jawa Barat",
        "type": "VILLA",
        "rating": "4.8",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    {
      "id": 5,
      "property_id": 3,
      "name": "Studio Unit",
      "capacity": 2,
      "price_per_night": "600000.00",
      "total_unit": 15,
      "available_unit": 12,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "property": {
        "id": 3,
        "name": "Apartment Grand Residence",
        "city": "Surabaya",
        "address": "Jl. Pemuda No. 78, Surabaya, Jawa Timur",
        "type": "APARTMENT",
        "rating": "4.2",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    {
      "id": 6,
      "property_id": 3,
      "name": "2 Bedroom Unit",
      "capacity": 4,
      "price_per_night": "1100000.00",
      "total_unit": 8,
      "available_unit": 6,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "property": {
        "id": 3,
        "name": "Apartment Grand Residence",
        "city": "Surabaya",
        "address": "Jl. Pemuda No. 78, Surabaya, Jawa Timur",
        "type": "APARTMENT",
        "rating": "4.2",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    {
      "id": 7,
      "property_id": 4,
      "name": "Kamar Standar",
      "capacity": 2,
      "price_per_night": "350000.00",
      "total_unit": 8,
      "available_unit": 7,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "property": {
        "id": 4,
        "name": "Guest House Melati",
        "city": "Yogyakarta",
        "address": "Jl. Malioboro No. 56, Yogyakarta, DIY",
        "type": "GUEST_HOUSE",
        "rating": "4.0",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    {
      "id": 8,
      "property_id": 4,
      "name": "Kamar Deluxe",
      "capacity": 3,
      "price_per_night": "500000.00",
      "total_unit": 4,
      "available_unit": 4,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "property": {
        "id": 4,
        "name": "Guest House Melati",
        "city": "Yogyakarta",
        "address": "Jl. Malioboro No. 56, Yogyakarta, DIY",
        "type": "GUEST_HOUSE",
        "rating": "4.0",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    {
      "id": 9,
      "property_id": 5,
      "name": "Superior Room",
      "capacity": 2,
      "price_per_night": "950000.00",
      "total_unit": 12,
      "available_unit": 10,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "property": {
        "id": 5,
        "name": "Hotel Pantai Indah",
        "city": "Bali",
        "address": "Jl. Legian No. 99, Kuta, Bali",
        "type": "HOTEL",
        "rating": "4.7",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    {
      "id": 10,
      "property_id": 5,
      "name": "Ocean View Suite",
      "capacity": 4,
      "price_per_night": "1800000.00",
      "total_unit": 4,
      "available_unit": 2,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "property": {
        "id": 5,
        "name": "Hotel Pantai Indah",
        "city": "Bali",
        "address": "Jl. Legian No. 99, Kuta, Bali",
        "type": "HOTEL",
        "rating": "4.7",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    {
      "id": 11,
      "property_id": 6,
      "name": "Private Pool Villa",
      "capacity": 2,
      "price_per_night": "2500000.00",
      "total_unit": 4,
      "available_unit": 3,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "property": {
        "id": 6,
        "name": "Villa Sawah Ubud",
        "city": "Bali",
        "address": "Jl. Raya Ubud No. 12, Ubud, Bali",
        "type": "VILLA",
        "rating": "4.9",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    {
      "id": 12,
      "property_id": 6,
      "name": "Family Villa",
      "capacity": 6,
      "price_per_night": "3500000.00",
      "total_unit": 2,
      "available_unit": 2,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "property": {
        "id": 6,
        "name": "Villa Sawah Ubud",
        "city": "Bali",
        "address": "Jl. Raya Ubud No. 12, Ubud, Bali",
        "type": "VILLA",
        "rating": "4.9",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    {
      "id": 13,
      "property_id": 7,
      "name": "Studio Apartment",
      "capacity": 2,
      "price_per_night": "700000.00",
      "total_unit": 20,
      "available_unit": 15,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "property": {
        "id": 7,
        "name": "Apartment City View",
        "city": "Jakarta",
        "address": "Jl. Thamrin No. 200, Jakarta Pusat, DKI Jakarta",
        "type": "APARTMENT",
        "rating": "4.3",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    {
      "id": 14,
      "property_id": 7,
      "name": "Executive Apartment",
      "capacity": 3,
      "price_per_night": "1200000.00",
      "total_unit": 10,
      "available_unit": 8,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "property": {
        "id": 7,
        "name": "Apartment City View",
        "city": "Jakarta",
        "address": "Jl. Thamrin No. 200, Jakarta Pusat, DKI Jakarta",
        "type": "APARTMENT",
        "rating": "4.3",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    {
      "id": 15,
      "property_id": 8,
      "name": "Standard Room",
      "capacity": 2,
      "price_per_night": "450000.00",
      "total_unit": 10,
      "available_unit": 9,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "property": {
        "id": 8,
        "name": "Hotel Gunung Mas",
        "city": "Malang",
        "address": "Jl. Ijen No. 34, Malang, Jawa Timur",
        "type": "HOTEL",
        "rating": "4.1",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    {
      "id": 16,
      "property_id": 8,
      "name": "Mountain Suite",
      "capacity": 4,
      "price_per_night": "900000.00",
      "total_unit": 4,
      "available_unit": 3,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "property": {
        "id": 8,
        "name": "Hotel Gunung Mas",
        "city": "Malang",
        "address": "Jl. Ijen No. 34, Malang, Jawa Timur",
        "type": "HOTEL",
        "rating": "4.1",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    {
      "id": 17,
      "property_id": 9,
      "name": "Kamar Single",
      "capacity": 1,
      "price_per_night": "250000.00",
      "total_unit": 6,
      "available_unit": 5,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "property": {
        "id": 9,
        "name": "Guest House Cempaka",
        "city": "Bandung",
        "address": "Jl. Cihampelas No. 67, Bandung, Jawa Barat",
        "type": "GUEST_HOUSE",
        "rating": "3.9",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    {
      "id": 18,
      "property_id": 9,
      "name": "Kamar Double",
      "capacity": 2,
      "price_per_night": "400000.00",
      "total_unit": 6,
      "available_unit": 4,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "property": {
        "id": 9,
        "name": "Guest House Cempaka",
        "city": "Bandung",
        "address": "Jl. Cihampelas No. 67, Bandung, Jawa Barat",
        "type": "GUEST_HOUSE",
        "rating": "3.9",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    {
      "id": 19,
      "property_id": 10,
      "name": "Lakeside Villa",
      "capacity": 4,
      "price_per_night": "1800000.00",
      "total_unit": 5,
      "available_unit": 4,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "property": {
        "id": 10,
        "name": "Villa Tepi Danau",
        "city": "Medan",
        "address": "Jl. Samosir No. 8, Danau Toba, Sumatera Utara",
        "type": "VILLA",
        "rating": "4.6",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    {
      "id": 20,
      "property_id": 10,
      "name": "Premium Lakeside Villa",
      "capacity": 6,
      "price_per_night": "2800000.00",
      "total_unit": 3,
      "available_unit": 2,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z",
      "property": {
        "id": 10,
        "name": "Villa Tepi Danau",
        "city": "Medan",
        "address": "Jl. Samosir No. 8, Danau Toba, Sumatera Utara",
        "type": "VILLA",
        "rating": "4.6",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    }
  ]
}
```

### 2. POST /api/properties/{propertyId}/rooms

**Request:**

```http
POST /api/properties/{propertyId}/rooms
Accept: application/json
Content-Type: application/json

{
	"name": "Kamar ABC",
    "capacity": "3",
    "price_per_night": 6000000,
    "total_unit": 20,
    "available_unit": 10
}
```

**Response:**

```json
{
  "success": true,
  "message": "Room berhasil dibuat.",
  "data": {
    "name": "Kamar ABC",
    "capacity": "3",
    "price_per_night": 6000000,
    "total_unit": 20,
    "available_unit": 10,
    "property_id": 1,
    "updated_at": "2026-06-26T05:18:48.000000Z",
    "created_at": "2026-06-26T05:18:48.000000Z",
    "id": 21
  }
}
```

### 3. GET /api/properties/{propertyId}/rooms/{roomId}

**Request:**

```http
GET /api/properties/{propertyId}/rooms/{roomId}
Accept: application/json
Content-Type : application/json
```

**Response:**

```json
{
  "success": true,
  "message": "Data room berhasil diambil.",
  "data": {
    "id": 21,
    "property_id": 1,
    "name": "Kamar ABC",
    "capacity": 3,
    "price_per_night": "6000000.00",
    "total_unit": 20,
    "available_unit": 10,
    "created_at": "2026-06-26T05:18:48.000000Z",
    "updated_at": "2026-06-26T05:18:48.000000Z",
    "property": {
      "id": 1,
      "name": "Hotel Bintang Nusantara",
      "city": "Jakarta",
      "address": "Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta",
      "type": "HOTEL",
      "rating": "4.5",
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z"
    }
  }
}
```

### 4. PUT /api/properties/{propertyId}/rooms/{roomId}

**Request:**

```http
PUT /api/properties/{propertyId}/rooms/{roomId}
Accept: application/json
Content-Type: application/json

{
	"name": "Kamar ABCDEFGH",
    "capacity": "5"
}
```

**Response:**

```json
{
  "success": true,
  "message": "Room berhasil diupdate.",
  "data": {
    "id": 21,
    "property_id": 1,
    "name": "Kamar ABCDEFGH",
    "capacity": 5,
    "price_per_night": "6000000.00",
    "total_unit": 20,
    "available_unit": 10,
    "created_at": "2026-06-26T05:18:48.000000Z",
    "updated_at": "2026-06-26T05:24:45.000000Z"
  }
}
```

### 5. PATCH /api/properties/{propertyId}/rooms/{roomId}

**Request:**

```http
PATCH /api/properties/{propertyId}/rooms/{roomId}
Accept: application/json
Content-Type: application/json

{
	"name": "Kamar ABCDEFGHJKLMN",
    "capacity": "7"
}
```

**Response:**

```json
{
  "success": true,
  "message": "Room berhasil diupdate.",
  "data": {
    "id": 21,
    "property_id": 1,
    "name": "Kamar ABCDEFGHJKLMN",
    "capacity": 7,
    "price_per_night": "6000000.00",
    "total_unit": 20,
    "available_unit": 10,
    "created_at": "2026-06-26T05:18:48.000000Z",
    "updated_at": "2026-06-26T05:26:29.000000Z"
  }
}
```

### 6. DELETE /api/properties/{propertyId}/rooms/{roomId}

**Request:**

```http
DELETE /api/properties/{propertyId}/rooms/{roomId}
Accept: application/json
Content-Type: application/json
```

**Response:**

```json
{
  "success": true,
  "message": "Room berhasil dihapus."
}
```

### 7. DELETE /api/rooms/{roomId}

**Request:**

```http
DELETE /api/rooms/{roomId}
Accept: application/json
Content-Type: application/json
```

**Response:**

```json
{
  "success": true,
  "message": "Room berhasil dihapus."
}
```

### 8. GET /api/rooms/properties/{propertyId}

**Request:**

```http
GET /api/rooms/properties/{propertyId}
Accept: application/json
Content-Type: application/json
```

**Response:**

```json
{
  "success": true,
  "message": "Data room berhasil diambil.",
  "data": [
    {
      "id": 1,
      "property_id": 1,
      "name": "Deluxe Room",
      "capacity": 2,
      "price_per_night": "850000.00",
      "total_unit": 10,
      "available_unit": 7,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T04:19:56.000000Z",
      "property": {
        "id": 1,
        "name": "Hotel Bintang Nusantara",
        "city": "Jakarta",
        "address": "Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta",
        "type": "HOTEL",
        "rating": "4.5",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    {
      "id": 2,
      "property_id": 1,
      "name": "Suite Room",
      "capacity": 4,
      "price_per_night": "1500000.00",
      "total_unit": 5,
      "available_unit": 3,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T04:26:01.000000Z",
      "property": {
        "id": 1,
        "name": "Hotel Bintang Nusantara",
        "city": "Jakarta",
        "address": "Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta",
        "type": "HOTEL",
        "rating": "4.5",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    }
  ]
}
```

### 9. GET /api/rooms/{roomId}

**Request:**

```http
GET /api/rooms/{roomId}
Accept: application/json
Content-Type: application/json
```

**Response:**

```json
{
  "success": true,
  "message": "Data room berhasil diambil.",
  "data": {
    "id": 1,
    "property_id": 1,
    "name": "Deluxe Room",
    "capacity": 2,
    "price_per_night": "850000.00",
    "total_unit": 10,
    "available_unit": 7,
    "created_at": "2026-06-26T11:17:30.000000Z",
    "updated_at": "2026-06-26T04:19:56.000000Z",
    "property": {
      "id": 1,
      "name": "Hotel Bintang Nusantara",
      "city": "Jakarta",
      "address": "Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta",
      "type": "HOTEL",
      "rating": "4.5",
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z"
    }
  }
}
```

### 10. PUT /api/rooms/update/{roomId}

**Request:**

```http
PUT /api/rooms/update/{roomId}
Accept: application/json
Content-Type: application/json

{
	"name": "Kamar ABCDEFGHIJKLMNOPQRESTU",
    "capacity": "7"
}
```

**Response:**

```json
{
  "success": true,
  "message": "Room berhasil diupdate.",
  "data": {
    "id": 2,
    "property_id": 1,
    "name": "Kamar ABCDEFGHIJKLMNOPQRESTU",
    "capacity": 7,
    "price_per_night": "1500000.00",
    "total_unit": 5,
    "available_unit": 3,
    "created_at": "2026-06-26T11:17:30.000000Z",
    "updated_at": "2026-06-26T05:37:24.000000Z"
  }
}
```

### 11. PATCH /api/rooms/update/{roomId}

**Request:**

```http
PATCH /api/rooms/update/{roomId}
Accept: application/json
Content-Type: application/json

{
	"name": "Kamar 19A",
    "capacity": "10"
}
```

**Response:**

```json
{
  "success": true,
  "message": "Room berhasil diupdate.",
  "data": {
    "id": 2,
    "property_id": 1,
    "name": "Kamar 19A",
    "capacity": 10,
    "price_per_night": "1500000.00",
    "total_unit": 5,
    "available_unit": 3,
    "created_at": "2026-06-26T11:17:30.000000Z",
    "updated_at": "2026-06-26T05:39:01.000000Z"
  }
}
```

## BOOKING

### 1. POST /api/bookings

**Request:**

```http
POST /api/bookings
Accept: application/json
Content-Type: application/json

{
    "customer_name": "Herman",
    "customer_email": "herman@gmail.com",
    "room_id": 1,
    "check_in_date": "2026-06-26",
    "check_out_date": "2026-06-30",
    "coupon_code": "NEWUSER10"
}
```

**Response:**

```json
{
  "success": true,
  "message": "Booking berhasil dibuat.",
  "data": {
    "booking_code": "BK-T0YMV3RP-20260626054342",
    "room_id": 1,
    "coupon_id": 1,
    "customer_name": "Herman",
    "customer_email": "herman@gmail.com",
    "check_in_date": "2026-06-26T00:00:00.000000Z",
    "check_out_date": "2026-06-30T00:00:00.000000Z",
    "total_nights": 4,
    "price_per_night": "850000.00",
    "subtotal": "3400000.00",
    "auto_discount_amount": "340000.00",
    "coupon_discount_amount": "100000.00",
    "final_price": "2960000.00",
    "status": "PENDING",
    "updated_at": "2026-06-26T05:43:42.000000Z",
    "created_at": "2026-06-26T05:43:42.000000Z",
    "id": 3,
    "room": {
      "id": 1,
      "property_id": 1,
      "name": "Deluxe Room",
      "capacity": 2,
      "price_per_night": "850000.00",
      "total_unit": 10,
      "available_unit": 6,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T05:43:42.000000Z",
      "property": {
        "id": 1,
        "name": "Hotel Bintang Nusantara",
        "city": "Jakarta",
        "address": "Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta",
        "type": "HOTEL",
        "rating": "4.5",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    "coupon": {
      "id": 1,
      "code": "NEWUSER10",
      "type": "percentage",
      "value": "10.00",
      "max_discount": "100000.00",
      "min_transaction": "500000.00",
      "is_active": true,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z"
    }
  }
}
```

### 2. GET /api/bookings/{id}

**Request:**

```http
get /api/bookings/{id}
Accept: application/json
Content-Type: application/json
```

**Response:**

```json
{
  "success": true,
  "message": "Detail booking berhasil diambil.",
  "data": {
    "id": 1,
    "booking_code": "BK-PPYLOIWC-20260626041956",
    "room_id": 1,
    "coupon_id": 1,
    "customer_name": "Budiman",
    "customer_email": "budiman@gmail.com",
    "check_in_date": "2026-06-26T00:00:00.000000Z",
    "check_out_date": "2026-06-28T00:00:00.000000Z",
    "total_nights": 2,
    "price_per_night": "850000.00",
    "subtotal": "1700000.00",
    "auto_discount_amount": "0.00",
    "coupon_discount_amount": "100000.00",
    "final_price": "1600000.00",
    "status": "PAID",
    "created_at": "2026-06-26T04:19:56.000000Z",
    "updated_at": "2026-06-26T04:22:58.000000Z",
    "room": {
      "id": 1,
      "property_id": 1,
      "name": "Deluxe Room",
      "capacity": 2,
      "price_per_night": "850000.00",
      "total_unit": 10,
      "available_unit": 6,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T05:43:42.000000Z",
      "property": {
        "id": 1,
        "name": "Hotel Bintang Nusantara",
        "city": "Jakarta",
        "address": "Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta",
        "type": "HOTEL",
        "rating": "4.5",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    "coupon": {
      "id": 1,
      "code": "NEWUSER10",
      "type": "percentage",
      "value": "10.00",
      "max_discount": "100000.00",
      "min_transaction": "500000.00",
      "is_active": true,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z"
    },
    "payment": {
      "id": 1,
      "booking_id": 1,
      "amount": "1600000.00",
      "method": "BANK_TRANSFER",
      "status": "SUCCESS",
      "reference_number": null,
      "paid_at": "2026-06-26T04:22:58.000000Z",
      "created_at": "2026-06-26T04:22:58.000000Z",
      "updated_at": "2026-06-26T04:22:58.000000Z"
    },
    "status_histories": [
      {
        "id": 1,
        "booking_id": 1,
        "status": "PENDING",
        "note": "Booking berhasil dibuat.",
        "created_at": "2026-06-26T04:19:56.000000Z",
        "updated_at": "2026-06-26T04:19:56.000000Z"
      },
      {
        "id": 2,
        "booking_id": 1,
        "status": "PAID",
        "note": "Pembayaran berhasil dikonfirmasi.",
        "created_at": "2026-06-26T04:22:58.000000Z",
        "updated_at": "2026-06-26T04:22:58.000000Z"
      }
    ]
  }
}
```

### 3. PATCH /api/bookings/{id}/pay

**Request:**

```http
PATCH /api/bookings/{id}/pay
Accept: application/json
Content-Type: application/json
```

**Response:**

```json
{
  "success": true,
  "message": "Pembayaran berhasil dikonfirmasi.",
  "data": {
    "id": 3,
    "booking_code": "BK-T0YMV3RP-20260626054342",
    "room_id": 1,
    "coupon_id": 1,
    "customer_name": "Herman",
    "customer_email": "herman@gmail.com",
    "check_in_date": "2026-06-26T00:00:00.000000Z",
    "check_out_date": "2026-06-30T00:00:00.000000Z",
    "total_nights": 4,
    "price_per_night": "850000.00",
    "subtotal": "3400000.00",
    "auto_discount_amount": "340000.00",
    "coupon_discount_amount": "100000.00",
    "final_price": "2960000.00",
    "status": "PAID",
    "created_at": "2026-06-26T05:43:42.000000Z",
    "updated_at": "2026-06-26T05:50:13.000000Z",
    "room": {
      "id": 1,
      "property_id": 1,
      "name": "Deluxe Room",
      "capacity": 2,
      "price_per_night": "850000.00",
      "total_unit": 10,
      "available_unit": 6,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T05:43:42.000000Z",
      "property": {
        "id": 1,
        "name": "Hotel Bintang Nusantara",
        "city": "Jakarta",
        "address": "Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta",
        "type": "HOTEL",
        "rating": "4.5",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    "coupon": {
      "id": 1,
      "code": "NEWUSER10",
      "type": "percentage",
      "value": "10.00",
      "max_discount": "100000.00",
      "min_transaction": "500000.00",
      "is_active": true,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z"
    },
    "payment": {
      "id": 2,
      "booking_id": 3,
      "amount": "2960000.00",
      "method": "BANK_TRANSFER",
      "status": "SUCCESS",
      "reference_number": null,
      "paid_at": "2026-06-26T05:50:13.000000Z",
      "created_at": "2026-06-26T05:50:13.000000Z",
      "updated_at": "2026-06-26T05:50:13.000000Z"
    }
  }
}
```

### 4. PATCH /api/bookings/{id}/cancel

**Request:**

```http
PATCH /api/bookings/{id}/cancel
Accept: application/json
Content-Type: application/json
```

**Response:**

```json
{
  "success": true,
  "message": "Booking berhasil dibatalkan.",
  "data": {
    "id": 4,
    "booking_code": "BK-FJWBODM9-20260626055542",
    "room_id": 2,
    "coupon_id": 2,
    "customer_name": "Asep",
    "customer_email": "asep@gmail.com",
    "check_in_date": "2026-06-26T00:00:00.000000Z",
    "check_out_date": "2026-06-29T00:00:00.000000Z",
    "total_nights": 3,
    "price_per_night": "1500000.00",
    "subtotal": "4500000.00",
    "auto_discount_amount": "450000.00",
    "coupon_discount_amount": "50000.00",
    "final_price": "4000000.00",
    "status": "CANCELLED",
    "created_at": "2026-06-26T05:55:42.000000Z",
    "updated_at": "2026-06-26T05:57:08.000000Z",
    "room": {
      "id": 2,
      "property_id": 1,
      "name": "Kamar 19A",
      "capacity": 10,
      "price_per_night": "1500000.00",
      "total_unit": 5,
      "available_unit": 3,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T05:57:08.000000Z",
      "property": {
        "id": 1,
        "name": "Hotel Bintang Nusantara",
        "city": "Jakarta",
        "address": "Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta",
        "type": "HOTEL",
        "rating": "4.5",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    "coupon": {
      "id": 2,
      "code": "STAYCATION50",
      "type": "flat",
      "value": "50000.00",
      "max_discount": null,
      "min_transaction": "300000.00",
      "is_active": true,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T11:17:30.000000Z"
    }
  }
}
```

### 5. GET /api/bookingsAll

**Request:**

```http
GET /api/bookingsAll
Accept: application/json
Content-Type: application/json
```

**Response:**

```json
{
  "success": true,
  "message": "Data Booking Berhasil Diambil.",
  "data": [
    {
      "id": 1,
      "booking_code": "BK-PPYLOIWC-20260626041956",
      "room_id": 1,
      "coupon_id": 1,
      "customer_name": "Budiman",
      "customer_email": "budiman@gmail.com",
      "check_in_date": "2026-06-26T00:00:00.000000Z",
      "check_out_date": "2026-06-28T00:00:00.000000Z",
      "total_nights": 2,
      "price_per_night": "850000.00",
      "subtotal": "1700000.00",
      "auto_discount_amount": "0.00",
      "coupon_discount_amount": "100000.00",
      "final_price": "1600000.00",
      "status": "PAID",
      "created_at": "2026-06-26T04:19:56.000000Z",
      "updated_at": "2026-06-26T04:22:58.000000Z",
      "room": {
        "id": 1,
        "property_id": 1,
        "name": "Deluxe Room",
        "capacity": 2,
        "price_per_night": "850000.00",
        "total_unit": 10,
        "available_unit": 6,
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T05:43:42.000000Z",
        "property": {
          "id": 1,
          "name": "Hotel Bintang Nusantara",
          "city": "Jakarta",
          "address": "Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta",
          "type": "HOTEL",
          "rating": "4.5",
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        }
      },
      "coupon": {
        "id": 1,
        "code": "NEWUSER10",
        "type": "percentage",
        "value": "10.00",
        "max_discount": "100000.00",
        "min_transaction": "500000.00",
        "is_active": true,
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      },
      "payment": {
        "id": 1,
        "booking_id": 1,
        "amount": "1600000.00",
        "method": "BANK_TRANSFER",
        "status": "SUCCESS",
        "reference_number": null,
        "paid_at": "2026-06-26T04:22:58.000000Z",
        "created_at": "2026-06-26T04:22:58.000000Z",
        "updated_at": "2026-06-26T04:22:58.000000Z"
      },
      "status_histories": [
        {
          "id": 1,
          "booking_id": 1,
          "status": "PENDING",
          "note": "Booking berhasil dibuat.",
          "created_at": "2026-06-26T04:19:56.000000Z",
          "updated_at": "2026-06-26T04:19:56.000000Z"
        },
        {
          "id": 2,
          "booking_id": 1,
          "status": "PAID",
          "note": "Pembayaran berhasil dikonfirmasi.",
          "created_at": "2026-06-26T04:22:58.000000Z",
          "updated_at": "2026-06-26T04:22:58.000000Z"
        }
      ]
    },
    {
      "id": 2,
      "booking_code": "BK-WQJ1PMLV-20260626042549",
      "room_id": 2,
      "coupon_id": 4,
      "customer_name": "Heru",
      "customer_email": "heru@gmail.com",
      "check_in_date": "2026-06-26T00:00:00.000000Z",
      "check_out_date": "2026-06-30T00:00:00.000000Z",
      "total_nights": 4,
      "price_per_night": "1500000.00",
      "subtotal": "6000000.00",
      "auto_discount_amount": "600000.00",
      "coupon_discount_amount": "60000.00",
      "final_price": "5340000.00",
      "status": "CANCELLED",
      "created_at": "2026-06-26T04:25:49.000000Z",
      "updated_at": "2026-06-26T04:26:01.000000Z",
      "room": {
        "id": 2,
        "property_id": 1,
        "name": "Kamar 19A",
        "capacity": 10,
        "price_per_night": "1500000.00",
        "total_unit": 5,
        "available_unit": 3,
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T05:57:08.000000Z",
        "property": {
          "id": 1,
          "name": "Hotel Bintang Nusantara",
          "city": "Jakarta",
          "address": "Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta",
          "type": "HOTEL",
          "rating": "4.5",
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        }
      },
      "coupon": {
        "id": 4,
        "code": "UINBAGHT679",
        "type": "flat",
        "value": "60000.00",
        "max_discount": null,
        "min_transaction": "400000.00",
        "is_active": true,
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      },
      "payment": null,
      "status_histories": [
        {
          "id": 3,
          "booking_id": 2,
          "status": "PENDING",
          "note": "Booking berhasil dibuat.",
          "created_at": "2026-06-26T04:25:49.000000Z",
          "updated_at": "2026-06-26T04:25:49.000000Z"
        },
        {
          "id": 4,
          "booking_id": 2,
          "status": "CANCELLED",
          "note": "Booking dibatalkan oleh customer.",
          "created_at": "2026-06-26T04:26:01.000000Z",
          "updated_at": "2026-06-26T04:26:01.000000Z"
        }
      ]
    },
    {
      "id": 3,
      "booking_code": "BK-T0YMV3RP-20260626054342",
      "room_id": 1,
      "coupon_id": 1,
      "customer_name": "Herman",
      "customer_email": "herman@gmail.com",
      "check_in_date": "2026-06-26T00:00:00.000000Z",
      "check_out_date": "2026-06-30T00:00:00.000000Z",
      "total_nights": 4,
      "price_per_night": "850000.00",
      "subtotal": "3400000.00",
      "auto_discount_amount": "340000.00",
      "coupon_discount_amount": "100000.00",
      "final_price": "2960000.00",
      "status": "PAID",
      "created_at": "2026-06-26T05:43:42.000000Z",
      "updated_at": "2026-06-26T05:50:13.000000Z",
      "room": {
        "id": 1,
        "property_id": 1,
        "name": "Deluxe Room",
        "capacity": 2,
        "price_per_night": "850000.00",
        "total_unit": 10,
        "available_unit": 6,
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T05:43:42.000000Z",
        "property": {
          "id": 1,
          "name": "Hotel Bintang Nusantara",
          "city": "Jakarta",
          "address": "Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta",
          "type": "HOTEL",
          "rating": "4.5",
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        }
      },
      "coupon": {
        "id": 1,
        "code": "NEWUSER10",
        "type": "percentage",
        "value": "10.00",
        "max_discount": "100000.00",
        "min_transaction": "500000.00",
        "is_active": true,
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      },
      "payment": {
        "id": 2,
        "booking_id": 3,
        "amount": "2960000.00",
        "method": "BANK_TRANSFER",
        "status": "SUCCESS",
        "reference_number": null,
        "paid_at": "2026-06-26T05:50:13.000000Z",
        "created_at": "2026-06-26T05:50:13.000000Z",
        "updated_at": "2026-06-26T05:50:13.000000Z"
      },
      "status_histories": [
        {
          "id": 5,
          "booking_id": 3,
          "status": "PENDING",
          "note": "Booking berhasil dibuat.",
          "created_at": "2026-06-26T05:43:42.000000Z",
          "updated_at": "2026-06-26T05:43:42.000000Z"
        },
        {
          "id": 6,
          "booking_id": 3,
          "status": "PAID",
          "note": "Pembayaran berhasil dikonfirmasi.",
          "created_at": "2026-06-26T05:50:13.000000Z",
          "updated_at": "2026-06-26T05:50:13.000000Z"
        }
      ]
    },
    {
      "id": 4,
      "booking_code": "BK-FJWBODM9-20260626055542",
      "room_id": 2,
      "coupon_id": 2,
      "customer_name": "Asep",
      "customer_email": "asep@gmail.com",
      "check_in_date": "2026-06-26T00:00:00.000000Z",
      "check_out_date": "2026-06-29T00:00:00.000000Z",
      "total_nights": 3,
      "price_per_night": "1500000.00",
      "subtotal": "4500000.00",
      "auto_discount_amount": "450000.00",
      "coupon_discount_amount": "50000.00",
      "final_price": "4000000.00",
      "status": "CANCELLED",
      "created_at": "2026-06-26T05:55:42.000000Z",
      "updated_at": "2026-06-26T05:57:08.000000Z",
      "room": {
        "id": 2,
        "property_id": 1,
        "name": "Kamar 19A",
        "capacity": 10,
        "price_per_night": "1500000.00",
        "total_unit": 5,
        "available_unit": 3,
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T05:57:08.000000Z",
        "property": {
          "id": 1,
          "name": "Hotel Bintang Nusantara",
          "city": "Jakarta",
          "address": "Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta",
          "type": "HOTEL",
          "rating": "4.5",
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        }
      },
      "coupon": {
        "id": 2,
        "code": "STAYCATION50",
        "type": "flat",
        "value": "50000.00",
        "max_discount": null,
        "min_transaction": "300000.00",
        "is_active": true,
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      },
      "payment": null,
      "status_histories": [
        {
          "id": 7,
          "booking_id": 4,
          "status": "PENDING",
          "note": "Booking berhasil dibuat.",
          "created_at": "2026-06-26T05:55:42.000000Z",
          "updated_at": "2026-06-26T05:55:42.000000Z"
        },
        {
          "id": 8,
          "booking_id": 4,
          "status": "CANCELLED",
          "note": "Booking dibatalkan oleh customer.",
          "created_at": "2026-06-26T05:57:08.000000Z",
          "updated_at": "2026-06-26T05:57:08.000000Z"
        }
      ]
    }
  ]
}
```

### 6. GET /api/bookingsPaid

**Request:**

```http
GET /api/bookingsPaid
Accept: application/json
Content-Type: application/json
```

**Response:**

```json
{
  "success": true,
  "message": "Data Booking Dengan Status Paid Berhasil Diambil.",
  "data": [
    {
      "id": 1,
      "booking_code": "BK-PPYLOIWC-20260626041956",
      "room_id": 1,
      "coupon_id": 1,
      "customer_name": "Budiman",
      "customer_email": "budiman@gmail.com",
      "check_in_date": "2026-06-26T00:00:00.000000Z",
      "check_out_date": "2026-06-28T00:00:00.000000Z",
      "total_nights": 2,
      "price_per_night": "850000.00",
      "subtotal": "1700000.00",
      "auto_discount_amount": "0.00",
      "coupon_discount_amount": "100000.00",
      "final_price": "1600000.00",
      "status": "PAID",
      "created_at": "2026-06-26T04:19:56.000000Z",
      "updated_at": "2026-06-26T04:22:58.000000Z",
      "room": {
        "id": 1,
        "property_id": 1,
        "name": "Deluxe Room",
        "capacity": 2,
        "price_per_night": "850000.00",
        "total_unit": 10,
        "available_unit": 6,
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T05:43:42.000000Z",
        "property": {
          "id": 1,
          "name": "Hotel Bintang Nusantara",
          "city": "Jakarta",
          "address": "Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta",
          "type": "HOTEL",
          "rating": "4.5",
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        }
      },
      "coupon": {
        "id": 1,
        "code": "NEWUSER10",
        "type": "percentage",
        "value": "10.00",
        "max_discount": "100000.00",
        "min_transaction": "500000.00",
        "is_active": true,
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      },
      "payment": {
        "id": 1,
        "booking_id": 1,
        "amount": "1600000.00",
        "method": "BANK_TRANSFER",
        "status": "SUCCESS",
        "reference_number": null,
        "paid_at": "2026-06-26T04:22:58.000000Z",
        "created_at": "2026-06-26T04:22:58.000000Z",
        "updated_at": "2026-06-26T04:22:58.000000Z"
      },
      "status_histories": [
        {
          "id": 1,
          "booking_id": 1,
          "status": "PENDING",
          "note": "Booking berhasil dibuat.",
          "created_at": "2026-06-26T04:19:56.000000Z",
          "updated_at": "2026-06-26T04:19:56.000000Z"
        },
        {
          "id": 2,
          "booking_id": 1,
          "status": "PAID",
          "note": "Pembayaran berhasil dikonfirmasi.",
          "created_at": "2026-06-26T04:22:58.000000Z",
          "updated_at": "2026-06-26T04:22:58.000000Z"
        }
      ]
    },
    {
      "id": 3,
      "booking_code": "BK-T0YMV3RP-20260626054342",
      "room_id": 1,
      "coupon_id": 1,
      "customer_name": "Herman",
      "customer_email": "herman@gmail.com",
      "check_in_date": "2026-06-26T00:00:00.000000Z",
      "check_out_date": "2026-06-30T00:00:00.000000Z",
      "total_nights": 4,
      "price_per_night": "850000.00",
      "subtotal": "3400000.00",
      "auto_discount_amount": "340000.00",
      "coupon_discount_amount": "100000.00",
      "final_price": "2960000.00",
      "status": "PAID",
      "created_at": "2026-06-26T05:43:42.000000Z",
      "updated_at": "2026-06-26T05:50:13.000000Z",
      "room": {
        "id": 1,
        "property_id": 1,
        "name": "Deluxe Room",
        "capacity": 2,
        "price_per_night": "850000.00",
        "total_unit": 10,
        "available_unit": 6,
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T05:43:42.000000Z",
        "property": {
          "id": 1,
          "name": "Hotel Bintang Nusantara",
          "city": "Jakarta",
          "address": "Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta",
          "type": "HOTEL",
          "rating": "4.5",
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        }
      },
      "coupon": {
        "id": 1,
        "code": "NEWUSER10",
        "type": "percentage",
        "value": "10.00",
        "max_discount": "100000.00",
        "min_transaction": "500000.00",
        "is_active": true,
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      },
      "payment": {
        "id": 2,
        "booking_id": 3,
        "amount": "2960000.00",
        "method": "BANK_TRANSFER",
        "status": "SUCCESS",
        "reference_number": null,
        "paid_at": "2026-06-26T05:50:13.000000Z",
        "created_at": "2026-06-26T05:50:13.000000Z",
        "updated_at": "2026-06-26T05:50:13.000000Z"
      },
      "status_histories": [
        {
          "id": 5,
          "booking_id": 3,
          "status": "PENDING",
          "note": "Booking berhasil dibuat.",
          "created_at": "2026-06-26T05:43:42.000000Z",
          "updated_at": "2026-06-26T05:43:42.000000Z"
        },
        {
          "id": 6,
          "booking_id": 3,
          "status": "PAID",
          "note": "Pembayaran berhasil dikonfirmasi.",
          "created_at": "2026-06-26T05:50:13.000000Z",
          "updated_at": "2026-06-26T05:50:13.000000Z"
        }
      ]
    }
  ]
}
```

### 7. GET /api/bookingsPending

**Request:**

```http
GET /api/bookingsPending
Accept: application/json
Content-Type: application/json
```

**Response:**

```json
{
  "success": true,
  "message": "Data Booking Dengan Status Pending Berhasil Diambil.",
  "data": [
    {
      "id": 5,
      "booking_code": "BK-H1OCIYCX-20260626060442",
      "room_id": 2,
      "coupon_id": 4,
      "customer_name": "Abdillah",
      "customer_email": "abdillah@gmail.com",
      "check_in_date": "2026-06-26T00:00:00.000000Z",
      "check_out_date": "2026-06-27T00:00:00.000000Z",
      "total_nights": 1,
      "price_per_night": "1500000.00",
      "subtotal": "1500000.00",
      "auto_discount_amount": "0.00",
      "coupon_discount_amount": "60000.00",
      "final_price": "1440000.00",
      "status": "PENDING",
      "created_at": "2026-06-26T06:04:42.000000Z",
      "updated_at": "2026-06-26T06:04:42.000000Z",
      "room": {
        "id": 2,
        "property_id": 1,
        "name": "Kamar 19A",
        "capacity": 10,
        "price_per_night": "1500000.00",
        "total_unit": 5,
        "available_unit": 2,
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T06:04:42.000000Z",
        "property": {
          "id": 1,
          "name": "Hotel Bintang Nusantara",
          "city": "Jakarta",
          "address": "Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta",
          "type": "HOTEL",
          "rating": "4.5",
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        }
      },
      "coupon": {
        "id": 4,
        "code": "UINBAGHT679",
        "type": "flat",
        "value": "60000.00",
        "max_discount": null,
        "min_transaction": "400000.00",
        "is_active": true,
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      },
      "payment": null,
      "status_histories": [
        {
          "id": 9,
          "booking_id": 5,
          "status": "PENDING",
          "note": "Booking berhasil dibuat.",
          "created_at": "2026-06-26T06:04:42.000000Z",
          "updated_at": "2026-06-26T06:04:42.000000Z"
        }
      ]
    }
  ]
}
```

### 8. GET /api/bookingsCancelled

**Request:**

```http
GET /api/bookingsCancelled
Accept: application/json
Content-Type: application/json
```

**Response:**

```json
{
  "success": true,
  "message": "Data Booking Dengan Status Cancel Berhasil Diambil.",
  "data": [
    {
      "id": 2,
      "booking_code": "BK-WQJ1PMLV-20260626042549",
      "room_id": 2,
      "coupon_id": 4,
      "customer_name": "Heru",
      "customer_email": "heru@gmail.com",
      "check_in_date": "2026-06-26T00:00:00.000000Z",
      "check_out_date": "2026-06-30T00:00:00.000000Z",
      "total_nights": 4,
      "price_per_night": "1500000.00",
      "subtotal": "6000000.00",
      "auto_discount_amount": "600000.00",
      "coupon_discount_amount": "60000.00",
      "final_price": "5340000.00",
      "status": "CANCELLED",
      "created_at": "2026-06-26T04:25:49.000000Z",
      "updated_at": "2026-06-26T04:26:01.000000Z",
      "room": {
        "id": 2,
        "property_id": 1,
        "name": "Kamar 19A",
        "capacity": 10,
        "price_per_night": "1500000.00",
        "total_unit": 5,
        "available_unit": 2,
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T06:04:42.000000Z",
        "property": {
          "id": 1,
          "name": "Hotel Bintang Nusantara",
          "city": "Jakarta",
          "address": "Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta",
          "type": "HOTEL",
          "rating": "4.5",
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        }
      },
      "coupon": {
        "id": 4,
        "code": "UINBAGHT679",
        "type": "flat",
        "value": "60000.00",
        "max_discount": null,
        "min_transaction": "400000.00",
        "is_active": true,
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      },
      "payment": null,
      "status_histories": [
        {
          "id": 3,
          "booking_id": 2,
          "status": "PENDING",
          "note": "Booking berhasil dibuat.",
          "created_at": "2026-06-26T04:25:49.000000Z",
          "updated_at": "2026-06-26T04:25:49.000000Z"
        },
        {
          "id": 4,
          "booking_id": 2,
          "status": "CANCELLED",
          "note": "Booking dibatalkan oleh customer.",
          "created_at": "2026-06-26T04:26:01.000000Z",
          "updated_at": "2026-06-26T04:26:01.000000Z"
        }
      ]
    },
    {
      "id": 4,
      "booking_code": "BK-FJWBODM9-20260626055542",
      "room_id": 2,
      "coupon_id": 2,
      "customer_name": "Asep",
      "customer_email": "asep@gmail.com",
      "check_in_date": "2026-06-26T00:00:00.000000Z",
      "check_out_date": "2026-06-29T00:00:00.000000Z",
      "total_nights": 3,
      "price_per_night": "1500000.00",
      "subtotal": "4500000.00",
      "auto_discount_amount": "450000.00",
      "coupon_discount_amount": "50000.00",
      "final_price": "4000000.00",
      "status": "CANCELLED",
      "created_at": "2026-06-26T05:55:42.000000Z",
      "updated_at": "2026-06-26T05:57:08.000000Z",
      "room": {
        "id": 2,
        "property_id": 1,
        "name": "Kamar 19A",
        "capacity": 10,
        "price_per_night": "1500000.00",
        "total_unit": 5,
        "available_unit": 2,
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T06:04:42.000000Z",
        "property": {
          "id": 1,
          "name": "Hotel Bintang Nusantara",
          "city": "Jakarta",
          "address": "Jl. Sudirman No. 123, Jakarta Pusat, DKI Jakarta",
          "type": "HOTEL",
          "rating": "4.5",
          "created_at": "2026-06-26T11:17:30.000000Z",
          "updated_at": "2026-06-26T11:17:30.000000Z"
        }
      },
      "coupon": {
        "id": 2,
        "code": "STAYCATION50",
        "type": "flat",
        "value": "50000.00",
        "max_discount": null,
        "min_transaction": "300000.00",
        "is_active": true,
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      },
      "payment": null,
      "status_histories": [
        {
          "id": 7,
          "booking_id": 4,
          "status": "PENDING",
          "note": "Booking berhasil dibuat.",
          "created_at": "2026-06-26T05:55:42.000000Z",
          "updated_at": "2026-06-26T05:55:42.000000Z"
        },
        {
          "id": 8,
          "booking_id": 4,
          "status": "CANCELLED",
          "note": "Booking dibatalkan oleh customer.",
          "created_at": "2026-06-26T05:57:08.000000Z",
          "updated_at": "2026-06-26T05:57:08.000000Z"
        }
      ]
    }
  ]
}
```

### 9. GET /api/bookingsExpired

**Request:**

```http
GET /api/bookingsExpired
Accept: application/json
Content-Type: application/json
```

**Response:**

```json
{
  "success": true,
  "message": "Data Booking Dengan Status Expired Berhasil Diambil.",
  "data": []
}
```

### 10. POST /api/bookings (Tanpa Kupon)

**Request:**

```http
POST /api/bookings
Accept: application/json
Content-Type: application/json
```

**Response:**

```json
{
  "success": true,
  "message": "Booking berhasil dibuat.",
  "data": {
    "booking_code": "BK-PMPHFKKL-20260626061340",
    "room_id": 4,
    "coupon_id": null,
    "customer_name": "Cahya",
    "customer_email": "cahya@gmail.com",
    "check_in_date": "2026-06-26T00:00:00.000000Z",
    "check_out_date": "2026-06-30T00:00:00.000000Z",
    "total_nights": 4,
    "price_per_night": "2000000.00",
    "subtotal": "8000000.00",
    "auto_discount_amount": "800000.00",
    "coupon_discount_amount": "0.00",
    "final_price": "7200000.00",
    "status": "PENDING",
    "updated_at": "2026-06-26T06:13:40.000000Z",
    "created_at": "2026-06-26T06:13:40.000000Z",
    "id": 6,
    "room": {
      "id": 4,
      "property_id": 2,
      "name": "Villa Premium",
      "capacity": 6,
      "price_per_night": "2000000.00",
      "total_unit": 3,
      "available_unit": 1,
      "created_at": "2026-06-26T11:17:30.000000Z",
      "updated_at": "2026-06-26T06:13:40.000000Z",
      "property": {
        "id": 2,
        "name": "Villa Bukit Indah",
        "city": "Bandung",
        "address": "Jl. Dago Pakar No. 45, Bandung, Jawa Barat",
        "type": "VILLA",
        "rating": "4.8",
        "created_at": "2026-06-26T11:17:30.000000Z",
        "updated_at": "2026-06-26T11:17:30.000000Z"
      }
    },
    "coupon": null
  }
}
```

### 11. Error Response — Kupon tidak valid

**Response:**

```json
{
  "success": false,
  "message": "Kode kupon tidak valid atau tidak aktif."
}
```

### 12. Error Response — Room tidak tersedia

**Response:**

```json
{
  "success": false,
  "message": "Room tidak tersedia pada tanggal yang dipilih."
}
```

## Discount & Coupon Logic

### Auto Discount

Menginap **3 malam atau lebih** mendapatkan diskon **10% dari subtotal** secara otomatis.

### Coupon

| Code         | Type       | Value     | Max Discount | Min Transaction |
| ------------ | ---------- | --------- | ------------ | --------------- |
| NEWUSER10    | Percentage | 10%       | Rp 100.000   | Rp 500.000      |
| STAYCATION50 | Flat       | Rp 50.000 | -            | Rp 300.000      |

**Coupon Rules:**

- Kupon bersifat opsional
- Kupon tidak valid akan return error yang jelas
- Kupon harus memenuhi syarat minimum transaksi
- Kupon percentage mengikuti aturan maximum discount
- Satu kupon hanya bisa dipakai sekali per email customer (dicatat di tabel `coupon_usages`)

### Perhitungan Harga

```
subtotal             = total_nights × price_per_night
auto_discount        = subtotal × 10% (jika total_nights >= 3)
price_after_auto     = subtotal - auto_discount
coupon_discount      = sesuai aturan kupon (basis: price_after_auto)
final_price          = price_after_auto - coupon_discount
```

---

## Query Performance Notes

### Index Strategy

**Tabel `properties`:**

- Index pada `city` — untuk filter by kota
- Index pada `type` — untuk filter by tipe properti
- Index pada `rating` — untuk filter minRating

**Tabel `rooms`:**

- Index pada `property_id` — untuk join ke properties
- Index pada `price_per_night` — untuk filter maxPrice
- Index pada `capacity` — untuk filter minCapacity
- Index pada `available_unit` — untuk cek ketersediaan

**Tabel `bookings`:**

- Index pada `room_id` — untuk query booking per room
- Index pada `customer_email` — untuk cek coupon usage per email
- Index pada `status` — untuk filter by status
- Composite index `(check_in_date, check_out_date)` — untuk query overlap booking

### N+1 Query Prevention

Semua query menggunakan eager loading via `with()`:

```php
Property::with(['rooms'])->get();
Booking::with(['room.property', 'coupon', 'payment', 'statusHistories'])->get();
```

### Cursor Pagination vs Offset Pagination

**Cursor Pagination (digunakan):**

- Query menggunakan `WHERE id > cursor` — performa konsisten meski data jutaan
- Tidak ada masalah data skip/duplikat saat ada insert data baru
- Cocok untuk implementasi infinite scroll

**Offset Pagination (tidak digunakan):**

- Query menggunakan `OFFSET n` — semakin besar offset, semakin lambat
- Bisa terjadi data duplikat atau terlewat jika ada insert baru
- Tidak cocok untuk data yang terus bertambah

### Pessimistic Locking

Digunakan saat create booking untuk mencegah race condition:

```php
$room = Room::lockForUpdate()->find($data['room_id']);
```

Mencegah dua request booking bersamaan menghasilkan `available_unit` negatif.

### Overlap Booking Check

Sebelum booking dibuat, dilakukan pengecekan apakah jumlah booking aktif
pada tanggal yang dipilih sudah melebihi total unit room:

```php
$overlappingBookings = Booking::where('room_id', $room->id)
    ->whereIn('status', ['PENDING', 'PAID'])
    ->where('check_in_date', '<', $checkOutDate)
    ->where('check_out_date', '>', $checkInDate)
    ->count();

if ($overlappingBookings >= $room->total_unit) {
    throw new \Exception('Room tidak tersedia pada tanggal yang dipilih.');
}
```
