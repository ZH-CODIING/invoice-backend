<div align="center">

# 🧾 فوترة — نظام إدارة الفواتير

**نظام متكامل لإدارة الفواتير الضريبية وفق معايير هيئة الزكاة والضريبة والجمارك (زاتكا)**

[![Laravel](https://img.shields.io/badge/Laravel-11-FF2D20?style=for-the-badge&logo=laravel&logoColor=white)](https://laravel.com)
[![React](https://img.shields.io/badge/React-18-61DAFB?style=for-the-badge&logo=react&logoColor=black)](https://react.dev)
[![Vite](https://img.shields.io/badge/Vite-5-646CFF?style=for-the-badge&logo=vite&logoColor=white)](https://vitejs.dev)
[![License](https://img.shields.io/badge/License-MIT-gold?style=for-the-badge)](LICENSE)

[🚀 تجربة مباشرة](https://invoice-api.faz-an.com) • [📖 توثيق API](#-توثيق-api) • [🐛 الإبلاغ عن مشكلة](../../issues)

</div>

---

## 📋 جدول المحتويات

- [نظرة عامة](#-نظرة-عامة)
- [المميزات](#-المميزات)
- [المتطلبات](#-المتطلبات)
- [التثبيت](#-التثبيت)
- [هيكل المشروع](#-هيكل-المشروع)
- [توثيق API](#-توثيق-api)
- [لقطات الشاشة](#-لقطات-الشاشة)
- [التقنيات المستخدمة](#-التقنيات-المستخدمة)
- [المساهمة](#-المساهمة)

---

## 🌟 نظرة عامة

**فوترة** هو نظام متكامل لإدارة الفواتير الإلكترونية مبني وفق متطلبات المرحلة الثانية من نظام الفوترة الإلكترونية الصادر عن هيئة الزكاة والضريبة والجمارك (زاتكا) في المملكة العربية السعودية.

يتكون النظام من:
- **Backend**: Laravel REST API يتعامل مع المكلفين والفواتير
- **Frontend**: واجهة React عصرية وسريعة الاستجابة

---

## ✨ المميزات

### 🏢 إدارة المكلفين
- ✅ إضافة مكلفين جدد مع التحقق من الرقم الضريبي (15 خانة)
- ✅ عرض قائمة كاملة بجميع المكلفين
- ✅ تعديل بيانات المكلف
- ✅ حذف المكلف
- ✅ بحث فوري بالاسم / الرقم الضريبي / المدينة

### 📄 إدارة الفواتير
- ✅ إنشاء فواتير ضريبية بأنواع متعددة (388، 383، 381، 382)
- ✅ إضافة بنود متعددة مع حساب تلقائي للضريبة
- ✅ دعم نسب ضريبة القيمة المضافة (0%، 5%، 15%)
- ✅ إرسال الفاتورة لزاتكا
- ✅ إلغاء الفاتورة
- ✅ تصفية الفواتير حسب الحالة والتاريخ
- ✅ توليد Hash SHA-256 وكود QR لكل فاتورة
- ✅ تحميل صورة QR بجودة عالية

### 📊 لوحة التحكم
- ✅ إحصائيات لحظية للإيرادات
- ✅ عرض آخر الفواتير
- ✅ إجمالي الفواتير حسب الحالة

---

## 🔧 المتطلبات

### Backend
| المتطلب | الإصدار |
|---------|---------|
| PHP | >= 8.2 |
| Laravel | 11.x |
| MySQL | >= 8.0 |
| Composer | >= 2.0 |

### Frontend
| المتطلب | الإصدار |
|---------|---------|
| Node.js | >= 18.x |
| npm | >= 9.x |

---

## 🚀 التثبيت

### 1. استنساخ المشروع

```bash
git clone https://github.com/your-username/invoice-system.git
cd invoice-system
```

### 2. إعداد الـ Backend (Laravel)

```bash
# تثبيت الحزم
composer install

# نسخ ملف البيئة
cp .env.example .env

# توليد مفتاح التطبيق
php artisan key:generate

# إعداد قاعدة البيانات في .env
DB_DATABASE=invoice_db
DB_USERNAME=root
DB_PASSWORD=your_password

# تشغيل الـ Migrations
php artisan migrate

# تشغيل السيرفر
php artisan serve
```

### 3. إعداد الـ Frontend (React)

```bash
# الانتقال لمجلد الفرونت
cd frontend

# تثبيت الحزم
npm install

# تشغيل التطبيق
npm run dev
```

افتح المتصفح على: `http://localhost:5173`

### 4. إعداد CORS

في ملف `config/cors.php`:

```php
return [
    'paths' => ['api/*'],
    'allowed_methods' => ['*'],
    'allowed_origins' => ['http://localhost:5173'],
    'allowed_headers' => ['*'],
    'supports_credentials' => false,
];
```

ثم نظّف الـ Cache:

```bash
php artisan config:clear
php artisan cache:clear
```

---

## 📁 هيكل المشروع

```
invoice-system/
│
├── 📂 app/
│   ├── 📂 Http/Controllers/
│   │   ├── InvoiceController.php      # منطق الفواتير
│   │   └── TaxpayerController.php     # منطق المكلفين
│   └── 📂 Models/
│       ├── Invoice.php
│       ├── InvoiceItem.php
│       └── Taxpayer.php
│
├── 📂 database/migrations/            # جداول قاعدة البيانات
├── 📂 routes/
│   └── api.php                        # تعريف الـ Routes
│
└── 📂 frontend/
    └── 📂 src/
        └── App.jsx                    # الواجهة الأمامية كاملة
```

---

## 📡 توثيق API

**Base URL:** `https://invoice-api.faz-an.com/api/v1`

### 🏢 المكلفون

| الطريقة | المسار | الوصف |
|---------|--------|-------|
| `GET` | `/taxpayers` | جلب كل المكلفين |
| `POST` | `/taxpayers` | إنشاء مكلف جديد |
| `GET` | `/taxpayers/{id}` | جلب مكلف بالـ ID |
| `PUT` | `/taxpayers/{id}` | تعديل بيانات مكلف |
| `DELETE` | `/taxpayers/{id}` | حذف مكلف |

#### مثال — إنشاء مكلف

```json
POST /api/v1/taxpayers
{
  "vat_registration_number": "300524757800003",
  "establishment_name": "مؤسسة الأدلة العربية للمقاولات",
  "establishment_name_en": "Arabia Evidence Est.",
  "city": "مكة المكرمة",
  "street": "شارع الملك فهد",
  "building_number": "1234",
  "postal_code": "21955",
  "phone": "+966501234567",
  "email": "info@example.com",
  "industry_classification_code": "41001"
}
```

---

### 📄 الفواتير

| الطريقة | المسار | الوصف |
|---------|--------|-------|
| `GET` | `/invoices` | جلب كل الفواتير (مع pagination) |
| `POST` | `/invoices` | إنشاء فاتورة جديدة |
| `GET` | `/invoices/{id}` | جلب فاتورة بالـ ID |
| `PUT` | `/invoices/{id}` | تعديل فاتورة (مسودة فقط) |
| `POST` | `/invoices/{id}/submit` | إرسال الفاتورة لزاتكا |
| `POST` | `/invoices/{id}/cancel` | إلغاء الفاتورة |

#### أنواع الفواتير

| الكود | النوع |
|-------|-------|
| `388` | فاتورة ضريبية |
| `383` | إشعار دائن |
| `381` | إشعار مدين |
| `382` | فاتورة مبسطة |

#### حالات الفاتورة

```
draft ──► submitted ──► (مكتملة)
  │
  └──► cancelled
```

#### مثال — إنشاء فاتورة

```json
POST /api/v1/invoices
{
  "taxpayer_id": 1,
  "invoice_type": "388",
  "invoice_date": "2026-02-25 10:00:00",
  "customer_name": "شركة الخريجي للتجارة",
  "customer_vat_number": "300158359700003",
  "customer_city": "جدة",
  "items": [
    {
      "description": "جبس بورد سقف",
      "quantity": 1,
      "unit_price": 9243.00,
      "vat_rate": 15
    }
  ]
}
```

#### مثال — الاستجابة

```json
{
  "status": "success",
  "message": "تم إنشاء الفاتورة بنجاح",
  "data": {
    "id": 1,
    "invoice_number": "202600001000001",
    "uuid": "fb27493a-4658-4d57-...",
    "invoice_type": "388",
    "status": "draft",
    "totals": {
      "subtotal": 9243.00,
      "vat_amount": 1386.45,
      "total": 10629.45
    },
    "invoice_hash": "sha256...",
    "qr_code": "base64..."
  }
}
```

#### Pagination وفلاتر الفواتير

```
GET /api/v1/invoices?page=1&per_page=15&status=draft
GET /api/v1/invoices?taxpayer_id=1&from_date=2026-01-01&to_date=2026-12-31
```

---

## 🎨 لقطات الشاشة

| لوحة التحكم | الفواتير | المكلفون |
|-------------|---------|---------|
| إحصائيات وآخر الفواتير | قائمة + إنشاء + إرسال | قائمة + بحث + تعديل + حذف |

---

## 🛠 التقنيات المستخدمة

### Backend
- **[Laravel 11](https://laravel.com)** — إطار عمل PHP
- **[MySQL](https://www.mysql.com)** — قاعدة البيانات
- **SHA-256** — تشفير hash الفاتورة
- **Base64 QR** — توليد رمز QR

### Frontend
- **[React 18](https://react.dev)** — مكتبة واجهات المستخدم
- **[Vite 5](https://vitejs.dev)** — أداة البناء
- **[Tajawal Font](https://fonts.google.com/specimen/Tajawal)** — خط عربي احترافي
- **[IBM Plex Mono](https://fonts.google.com/specimen/IBM+Plex+Mono)** — خط للأرقام والكودات
- **[QR Server API](https://goqr.me/api)** — توليد صور QR

---

## 🤝 المساهمة

المساهمات مرحب بها! اتبع الخطوات التالية:

```bash
# 1. Fork المشروع
# 2. أنشئ branch جديد
git checkout -b feature/اسم-الميزة

# 3. Commit التغييرات
git commit -m "feat: إضافة ميزة جديدة"

# 4. Push وافتح Pull Request
git push origin feature/اسم-الميزة
```

### معايير الكود
- اتبع [PSR-12](https://www.php-fig.org/psr/psr-12/) في PHP
- استخدم Conventional Commits في رسائل الـ commit

---

## 📄 الرخصة

هذا المشروع مرخص تحت [MIT License](LICENSE).

---

<div align="center">

صُنع بـ ❤️ للمطورين في  Zh-Innovation

**[⬆ العودة للأعلى](#-فوترة--نظام-إدارة-الفواتير)**

</div>
