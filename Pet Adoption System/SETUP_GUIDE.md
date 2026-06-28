# 🐾 PetAdopt Setup Guide

## ✅ Requirements
- XAMPP or WAMP with Apache + MySQL running
- PHP 7.4+

---

## Step 1: Place Files
Copy the "Pet Adoption System" folder to:
```
C:\xampp\htdocs\Pet Adoption System\
```

---

## Step 2: Import Database (ONE TIME ONLY)
1. Open: http://localhost/phpmyadmin
2. Click the "Import" tab at the top
3. Click "Choose File" → select "database.sql"
4. Scroll down → click "Go"
5. ✅ Done! Database "pet_adoption_db" is created.

---

## Step 3: Open Website
```
http://localhost/Pet Adoption System/index.php
```

---

## Admin Login Credentials
| Field    | Value                  |
|----------|------------------------|
| Email    | admin@petadopt.com     |
| Password | password               |

---

## Unlock Fee: ₹1 Per Pet Contact
- Adopters pay just ₹1 to unlock a pet owner's phone number
- Each unlock also opens a chat window with that owner
- Fee is deducted automatically from the adopter's wallet

---

## How to Check Data in phpMyAdmin
```
1. Open: http://localhost/phpmyadmin
2. Left panel → click "pet_adoption_db"
3. Browse any table:

   tbl_users              → All users (role, email, wallet balance)
   tbl_pets               → All pet listings (name, breed, city, status)
   tbl_wallet_transactions→ Money added/spent records
   tbl_contact_unlocks    → ₹1 unlock records (who paid for which pet)
   tbl_chats              → All chat messages between adopters & owners

4. Click any table → "Browse" tab to see all rows
```

---

## Test the Full Flow (No Demo Data — Add Manually)

### As Pet Owner:
1. Register → Select "List My Pet"
2. Login → Owner Dashboard → Add New Pet
3. Fill: name, breed, age, city, upload photo → Submit

### As Adopter:
1. Register → Select "Adopt a Pet"
2. Login → Wallet → Add ₹10 (enough for 10 unlocks at ₹1 each)
3. Browse home page → Click a pet
4. Click "Pay ₹1 & Unlock Contact" → Phone revealed!
5. Chat box opens on the same page

### As Admin:
1. Login: admin@petadopt.com / password
2. Go to: http://localhost/Pet Adoption System/admin/dashboard.php
3. See stats: users, pets, unlocks, total earnings
4. Go to Earnings Report → See all ₹1 transactions

---

## Troubleshooting

### Database connection error?
Edit `config/db.php`:
```php
define('DB_USER', 'root');   // XAMPP default
define('DB_PASS', '');       // XAMPP default (empty)
```

### Image upload not working?
Right-click the `uploads/` folder → Properties → Security → Allow write access

### See PHP errors?
Add at top of config/db.php:
```php
ini_set('display_errors', 1);
error_reporting(E_ALL);
```

### Page not found?
Make sure Apache is running in XAMPP Control Panel
