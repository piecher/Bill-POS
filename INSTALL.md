# ☕ CAFE BILLING SYSTEM — INSTALLATION GUIDE
## Version 1.0.0 | PHP + MySQL | WAMP Server

---

## ✅ SYSTEM REQUIREMENTS
- Windows 10/11
- WAMP Server 3.x (https://www.wampserver.com)
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Browser: Chrome or Edge (recommended)

---

## 📁 STEP 1 — COPY FILES

1. Open your WAMP `www` folder: `C:\wamp64\www\`
2. Copy the entire `cafe_billing` folder into it
3. Final path: `C:\wamp64\www\cafe_billing\`

---

## 🗄️ STEP 2 — CREATE DATABASE

1. Start WAMP Server (all services must be green)
2. Open browser → go to: `http://localhost/phpmyadmin`
3. Login (username: `root`, password: leave blank for WAMP default)
4. Click **"New"** on the left sidebar
5. Database name: `cafe_billing` → click **Create**
6. Click the `cafe_billing` database → click **Import** tab
7. Click **Choose File** → select `C:\wamp64\www\cafe_billing\database.sql`
8. Click **Go** (import button)
9. ✅ You should see "Import has been successfully finished"

---

## ⚙️ STEP 3 — CONFIGURE DATABASE (if needed)

Edit: `C:\wamp64\www\cafe_billing\includes\config.php`

```php
define('DB_HOST', 'localhost');   // usually localhost
define('DB_USER', 'root');        // your MySQL username
define('DB_PASS', '');            // your MySQL password (blank for WAMP default)
define('DB_NAME', 'cafe_billing');
define('BASE_URL', 'http://localhost/cafe_billing/');
```

---

## 🚀 STEP 4 — LAUNCH THE SYSTEM

Open browser and go to: **http://localhost/cafe_billing/**

---

## 🔐 DEFAULT LOGIN CREDENTIALS

| Role      | Username  | Password  |
|-----------|-----------|-----------|
| Admin     | admin     | password  |
| Cashier   | cashier1  | password  |
| Kitchen   | kitchen1  | password  |
| Main View | display   | password  |

⚠️ **Change all passwords immediately after first login via Admin → Users**

---

## 🖥️ SCREEN SETUP (RECOMMENDED)

| Screen | URL | Role |
|--------|-----|------|
| Admin PC | http://localhost/cafe_billing/admin/dashboard.php | Admin |
| Cashier Counter | http://localhost/cafe_billing/cashier/billing.php | Cashier |
| Kitchen Screen | http://localhost/cafe_billing/kitchen/orders.php | Kitchen |
| Customer Display | http://localhost/cafe_billing/mainview/display.php | Main View |

---

## 🖨️ THERMAL PRINTER SETUP

1. Install your thermal printer driver on Windows
2. Log in as Cashier → click **🖨️ Printer** button (top right)
3. Type your printer name exactly as it appears in Windows
4. Click **Set as Default Printer**
5. Click **Print Test Page** to verify

**Compatible printers:** EPSON TM-T20, TM-T82, POS-58, POS-80, and any Windows thermal printer
**Paper width:** 3 inch / 72mm

---

## 🖼️ MENU SLIDESHOW IMAGES

1. Place `.jpg` / `.jpeg` / `.png` images in:
   `C:\wamp64\www\cafe_billing\uploads\menu_images\`

2. **Naming format:**
   - `Coffee_60.jpg` → Shows "Coffee — ₹60.00"
   - `Burger.jpg` → Shows "Burger" (no price)

3. Images auto-rotate on Main View display
4. Change interval: Admin → Settings → Slideshow Interval

---

## 💾 AUTO BACKUP SETUP (Windows Task Scheduler)

1. Open **Task Scheduler** (search in Windows)
2. Click **Create Basic Task**
3. Name: `Cafe Billing Auto Backup`
4. Trigger: **Daily** → set time to 23:00
5. Action: **Start a program**
6. Program: `C:\wamp64\bin\php\php8.x.x\php.exe`
7. Arguments: `C:\wamp64\www\cafe_billing\api\auto_backup.php`
8. Click Finish

Backups are saved to: `C:\wamp64\www\cafe_billing\backup\`
(Protected from web access via .htaccess)

---

## 📊 REPORTS

| Report | Location | Formats |
|--------|----------|---------|
| Sales Report | Admin → Sales Reports | PDF, Excel |
| Purchase Report | Admin → Purchase Report | PDF, Excel |
| Daily Thermal | Admin → Thermal Daily | Thermal Print |
| Cancelled Bills | Admin → Cancelled Bills | View only |

---

## 🧾 BILL NUMBER FORMAT

Bills are auto-numbered as: **DDMMYY + 0001**
Example: Bill on 26 Jun 2025 → `2606250001`, `2606250002`, etc.
Resets each day. Cancelled bills are permanently logged.

---

## 🔄 WORKFLOW

### Takeaway Order:
1. Cashier creates bill → adds items
2. Clicks COMPLETE & PRINT
3. **Kitchen copy** prints (items + order ID)
4. **Customer receipt** prints (full details)
5. Kitchen sees order → updates status

### Dine-In Order:
1. Cashier creates bill → selects DINE IN + Table No
2. Clicks COMPLETE & PRINT → **Kitchen copy only** prints first
3. Kitchen processes → marks Ready
4. Main View shows status
5. Cashier prints final customer receipt when payment collected

### Multiple Bills:
- Cashier can handle 2+ bills simultaneously using the **+** tab at top
- Switch between bills using the tabs
- Each bill has its own items, total, and order type

---

## ❌ CANCEL BILL

- Only **Cashier** can cancel bills (requires reason)
- Only **Admin** can view cancelled bills (Admin → Cancelled Bills)
- Cancelled bills are excluded from all sales reports
- Bill number is permanently logged for audit

---

## 🛠️ TROUBLESHOOTING

| Problem | Solution |
|---------|----------|
| White page / errors | Check WAMP is running (green icon) |
| Can't login | Verify database import was successful |
| Printer not printing | Set printer in Cashier → Printer Settings |
| Images not showing | Check file is in `uploads/menu_images/` with correct name |
| Kitchen not updating | Check browser auto-refresh (every 10 seconds) |
| Backup not running | Verify Task Scheduler path to PHP executable |

---

## 📞 SUPPORT

Report software issues: Admin → Error Logs
All errors are automatically captured and logged.

---

*Cafe Billing System v1.0.0 — Built for WAMP + PHP + MySQL*
