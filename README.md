# Baraa Commerce — متجر براعة

منصة تجارة إلكترونية مفتوحة المصدر، عربية أولًا (RTL)، مبنية بـ Laravel 13.45.0.
**بدون أي API خارجي.** المدفوعات محلية تجريبية (Mock drivers) فقط.

Open-source Arabic-first e-commerce platform built with Laravel 13.45.0.
No external APIs. Payments are local mock drivers only.

- الهوية: كحلي `#0F2A43` + تركوازي `#14B8A6`
- المتجر: «متجر براعة» — الرياض — الرقم الضريبي `300000000000003` — العملة SAR

## المميزات

- واجهة متجر عربية RTL: تصفح، بحث، سلة، مفضلة
- إتمام الطلب: عناوين سعودية، شحن حسب المدينة، دفع (مدى / Apple Pay / الدفع عند الاستلام)
- ضريبة القيمة المضافة 15% + رمز QR متوافق مع هيئة الزكاة والضريبة والجمارك (ZATCA)
- بائعون متعددون مع عمولات ودفعات
- كوبونات: نسبة مئوية / مبلغ ثابت / شحن مجاني
- لوحة تحكم إدارية: مؤشرات، منتجات، طلبات، عملاء، بائعون، كوبونات، إعدادات

## التثبيت — Installation

```bash
# PHP + Composer الخاصان ببيئة العمل
~/workspace/php8/php ~/workspace/php8/composer install

cp .env.example .env
~/workspace/php8/php artisan key:generate

# قاعدة البيانات SQLite
touch database/database.sqlite
~/workspace/php8/php artisan migrate:fresh --seed

# التشغيل (لا تستخدم php artisan serve)
~/workspace/php8/php -S 127.0.0.1:8002 -t public
```

## حسابات تجريبية — Demo logins

| الدور | البريد | كلمة المرور |
|---|---|---|
| مدير (admin) | admin@baraaapps.com | admin123 |
| بائع (vendor) | vendor@baraaapps.com | vendor123 |
| عميل (customer) | customer@baraaapps.com | customer123 |

## المسارات — Routes

| المسار | الاسم | الوصف |
|---|---|---|
| `GET /` | `store.home` | الصفحة الرئيسية |
| `GET /products/{slug}` | `store.product` | صفحة المنتج |
| `GET /category/{slug}` | `store.category` | صفحة التصنيف |
| `GET /search` | `store.search` | البحث |
| `GET /cart` | `store.cart` | السلة |
| `GET /checkout` | `checkout.show` | إتمام الطلب |
| `POST /checkout` | `checkout.place` | تأكيد الطلب |
| `GET /orders/{order}` | `orders.show` | تفاصيل الطلب |
| `GET /account/orders` | `account.orders` | طلباتي |
| `GET /vendor` | `vendor.dashboard` | لوحة البائع |
| `GET /admin` | `admin.dashboard` | لوحة التحكم |
| `GET /admin/customers` | `admin.customers` | العملاء |
| `GET /admin/vendors` | `admin.vendors` | البائعون |
| `GET /admin/coupons` | `admin.coupons` | الكوبونات |
| `GET /admin/settings` | `admin.settings` | الإعدادات |
| `GET /login` | `login` | تسجيل الدخول |
| `GET /register` | `register` | إنشاء حساب |

## قواعد المال — Money rules

- الأسعار في قاعدة البيانات **بدون ضريبة** (VAT-exclusive). العرض في الواجهة **شامل الضريبة** (×1.15) مع عبارة «شامل الضريبة».
- نسبة الضريبة 15%: `vat = round(net × 0.15, 2)`، `gross = net + vat`. التقريب نصف لأعلى، منزلتان عشريتان، في كل مكان.
- الشحن مجاني عندما يكون صافي المجموع الفرعي (بعد الخصم) ≥ 300 ر.س.
- أسعار الشحن الثابتة حسب المدينة (ر.س، صافي): الرياض 20، جدة 25، مكة 25، المدينة 25، الدمام 30، الخبر 30، أبها 35، تبوك 35، بريدة 30، الطائف 30، أي مدينة أخرى 35.
- كوبون واحد كحد أقصى لكل طلب. كوبون النسبة يُطبَّق على الصافي؛ كوبون المبلغ الثابت يُخصم من الصافي (ولا ينزل عن صفر)؛ كوبون الشحن المجاني يصفّر الشحن.
- المخزون: يُخصم عند إنشاء الطلب (الحالة `pending`)، ويُستعاد عند الإلغاء أو الإرجاع. لا يُسمح أبدًا بكمية أقل من صفر.

## الاختبارات — Tests

```bash
~/workspace/php8/php vendor/bin/phpunit
```

## الرخصة — License

MIT — see [LICENSE](LICENSE).
