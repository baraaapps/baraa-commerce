<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $eliteId = $this->vendorIdBySlug('elite-store');       // «متجر النخبة»
        $eleganceId = $this->vendorIdBySlug('elegance-house'); // «دار الأناقة»

        $categories = [
            ['name' => 'إلكترونيات', 'slug' => 'electronics', 'sort_order' => 1,
                'children' => [['name' => 'هواتف وأجهزة ذكية', 'slug' => 'smart-devices']]],
            ['name' => 'أزياء', 'slug' => 'fashion', 'sort_order' => 2,
                'children' => [['name' => 'ملابس نسائية', 'slug' => 'womens-clothing']]],
            ['name' => 'المنزل والمطبخ', 'slug' => 'home-kitchen', 'sort_order' => 3,
                'children' => [['name' => 'أدوات المطبخ', 'slug' => 'kitchen-tools']]],
            ['name' => 'الجمال والعناية', 'slug' => 'beauty-care', 'sort_order' => 4,
                'children' => [['name' => 'العناية بالبشرة', 'slug' => 'skin-care']]],
        ];

        $categoryIds = [];
        foreach ($categories as $cat) {
            $parent = Category::updateOrCreate(
                ['slug' => $cat['slug']],
                ['name' => $cat['name'], 'sort_order' => $cat['sort_order'], 'is_active' => true]
            );
            $categoryIds[$cat['slug']] = $parent->id;
            foreach ($cat['children'] as $child) {
                Category::updateOrCreate(
                    ['slug' => $child['slug']],
                    ['name' => $child['name'], 'parent_id' => $parent->id, 'is_active' => true]
                );
            }
        }

        // Prices are VAT-exclusive SAR. Order matters: 1–6 → elite-store,
        // 7–10 → elegance-house, 11–16 store-owned (vendor_id null).
        $products = [
            // إلكترونيات — متجر النخبة
            ['name' => 'سماعات بلوتوث', 'slug' => 'bluetooth-headphones', 'category' => 'electronics',
                'price' => 249, 'compare_price' => 299, 'sku' => 'ELC-001', 'stock' => 0, 'is_featured' => true,
                'description' => 'سماعات بلوتوث لاسلكية بعزل ضوضاء وبطارية تدوم حتى 30 ساعة.',
                'variants' => [
                    ['name' => 'أسود', 'sku' => 'ELC-001-BLK', 'price' => 249, 'stock' => 25, 'attributes' => ['color' => 'أسود']],
                    ['name' => 'أبيض', 'sku' => 'ELC-001-WHT', 'price' => 249, 'stock' => 18, 'attributes' => ['color' => 'أبيض']],
                    ['name' => 'أزرق', 'sku' => 'ELC-001-BLU', 'price' => 269, 'stock' => 12, 'attributes' => ['color' => 'أزرق']],
                ]],
            ['name' => 'ساعة ذكية', 'slug' => 'smart-watch', 'category' => 'electronics',
                'price' => 399, 'compare_price' => 499, 'sku' => 'ELC-002', 'stock' => 0, 'is_featured' => true,
                'description' => 'ساعة ذكية بشاشة لمس وتتبع رياضي وصحي ومقاومة للماء.',
                'variants' => [
                    ['name' => 'أسود', 'sku' => 'ELC-002-BLK', 'price' => 399, 'stock' => 20, 'attributes' => ['color' => 'أسود']],
                    ['name' => 'وردي', 'sku' => 'ELC-002-PNK', 'price' => 419, 'stock' => 10, 'attributes' => ['color' => 'وردي']],
                ]],
            ['name' => 'لابتوب HP 250', 'slug' => 'hp-250-laptop', 'category' => 'electronics',
                'price' => 2999, 'compare_price' => 3499, 'sku' => 'ELC-003', 'stock' => 8, 'is_featured' => true,
                'description' => 'لابتوب HP 250 للأعمال والدراسة بمعالج سريع وذاكرة 8GB.'],
            ['name' => 'ثلاجة صغيرة', 'slug' => 'mini-fridge', 'category' => 'electronics',
                'price' => 1099, 'compare_price' => null, 'sku' => 'ELC-004', 'stock' => 6,
                'description' => 'ثلاجة صغيرة موفرة للطاقة مثالية للمكاتب وغرف النوم.'],
            ['name' => 'كرسي مكتب', 'slug' => 'office-chair', 'category' => 'electronics',
                'price' => 549, 'compare_price' => 649, 'sku' => 'ELC-005', 'stock' => 15,
                'description' => 'كرسي مكتب مريح بمسند ظهر قابل للتعديل ودعم قطني.'],
            ['name' => 'مصباح مكتب LED', 'slug' => 'led-desk-lamp', 'category' => 'electronics',
                'price' => 119, 'compare_price' => null, 'sku' => 'ELC-006', 'stock' => 40,
                'description' => 'مصباح مكتب LED بإضاءة قابلة للتعديل ومنفذ USB للشحن.'],
            // أزياء — دار الأناقة
            ['name' => 'قميص قطن', 'slug' => 'cotton-shirt', 'category' => 'fashion',
                'price' => 129, 'compare_price' => 179, 'sku' => 'FSH-001', 'stock' => 0, 'is_featured' => true,
                'description' => 'قميص قطن 100% بقصّة مريحة وألوان ثابتة.',
                'variants' => [
                    ['name' => 'أبيض / S', 'sku' => 'FSH-001-W-S', 'price' => 129, 'stock' => 12, 'attributes' => ['color' => 'أبيض', 'size' => 'S']],
                    ['name' => 'أبيض / M', 'sku' => 'FSH-001-W-M', 'price' => 129, 'stock' => 20, 'attributes' => ['color' => 'أبيض', 'size' => 'M']],
                    ['name' => 'أبيض / L', 'sku' => 'FSH-001-W-L', 'price' => 129, 'stock' => 15, 'attributes' => ['color' => 'أبيض', 'size' => 'L']],
                    ['name' => 'أبيض / XL', 'sku' => 'FSH-001-W-XL', 'price' => 139, 'stock' => 8, 'attributes' => ['color' => 'أبيض', 'size' => 'XL']],
                ]],
            ['name' => 'فستان صيفي', 'slug' => 'summer-dress', 'category' => 'fashion',
                'price' => 249, 'compare_price' => 329, 'sku' => 'FSH-002', 'stock' => 0,
                'description' => 'فستان صيفي خفيف بقماش ناعم وتصميم أنيق.',
                'variants' => [
                    ['name' => 'زهري / S', 'sku' => 'FSH-002-P-S', 'price' => 249, 'stock' => 10, 'attributes' => ['color' => 'زهري', 'size' => 'S']],
                    ['name' => 'زهري / M', 'sku' => 'FSH-002-P-M', 'price' => 249, 'stock' => 14, 'attributes' => ['color' => 'زهري', 'size' => 'M']],
                    ['name' => 'زهري / L', 'sku' => 'FSH-002-P-L', 'price' => 259, 'stock' => 9, 'attributes' => ['color' => 'زهري', 'size' => 'L']],
                ]],
            ['name' => 'حذاء رياضي', 'slug' => 'sports-shoes', 'category' => 'fashion',
                'price' => 349, 'compare_price' => 449, 'sku' => 'FSH-003', 'stock' => 0, 'is_featured' => true,
                'description' => 'حذاء رياضي خفيف بنعل مريح وثبات عالٍ للجري والاستخدام اليومي.',
                'variants' => [
                    ['name' => '41', 'sku' => 'FSH-003-41', 'price' => 349, 'stock' => 11, 'attributes' => ['size' => '41']],
                    ['name' => '42', 'sku' => 'FSH-003-42', 'price' => 349, 'stock' => 16, 'attributes' => ['size' => '42']],
                    ['name' => '43', 'sku' => 'FSH-003-43', 'price' => 349, 'stock' => 13, 'attributes' => ['size' => '43']],
                    ['name' => '44', 'sku' => 'FSH-003-44', 'price' => 359, 'stock' => 7, 'attributes' => ['size' => '44']],
                ]],
            ['name' => 'حقيبة جلد', 'slug' => 'leather-bag', 'category' => 'fashion',
                'price' => 459, 'compare_price' => null, 'sku' => 'FSH-004', 'stock' => 9,
                'description' => 'حقيبة جلد طبيعي فاخرة بتصميم عملي وأنيق.'],
            // المنزل والمطبخ — ملك المتجر
            ['name' => 'طقم أواني', 'slug' => 'cookware-set', 'category' => 'home-kitchen',
                'price' => 299, 'compare_price' => 399, 'sku' => 'HOM-001', 'stock' => 12,
                'description' => 'طقم أواني طهي متكامل بطبقة غير لاصقة ومقابض مقاومة للحرارة.'],
            ['name' => 'خلاط كهربائي', 'slug' => 'electric-blender', 'category' => 'home-kitchen',
                'price' => 179, 'compare_price' => 229, 'sku' => 'HOM-002', 'stock' => 22,
                'description' => 'خلاط كهربائي قوي بسرعات متعددة ووعاء زجاجي سعة 1.5 لتر.'],
            // الجمال والعناية — ملك المتجر
            ['name' => 'عطر عود', 'slug' => 'oud-perfume', 'category' => 'beauty-care',
                'price' => 349, 'compare_price' => 429, 'sku' => 'BTY-001', 'stock' => 0, 'is_featured' => true,
                'description' => 'عطر عود شرقي فاخر بثبات يدوم طوال اليوم.',
                'variants' => [
                    ['name' => '50 مل', 'sku' => 'BTY-001-50', 'price' => 349, 'stock' => 15, 'attributes' => ['size' => '50 مل']],
                    ['name' => '100 مل', 'sku' => 'BTY-001-100', 'price' => 499, 'stock' => 10, 'attributes' => ['size' => '100 مل']],
                ]],
            ['name' => 'كريم مرطب', 'slug' => 'moisturizing-cream', 'category' => 'beauty-care',
                'price' => 89, 'compare_price' => null, 'sku' => 'BTY-002', 'stock' => 50,
                'description' => 'كريم مرطب للبشرة بمكونات طبيعية وترطيب يدوم 24 ساعة.'],
            ['name' => 'شامبو طبيعي', 'slug' => 'natural-shampoo', 'category' => 'beauty-care',
                'price' => 59, 'compare_price' => 79, 'sku' => 'BTY-003', 'stock' => 60,
                'description' => 'شامبو طبيعي خالٍ من الكبريتات لشعر صحي ولامع.'],
            ['name' => 'نظارة شمسية', 'slug' => 'sunglasses', 'category' => 'beauty-care',
                'price' => 199, 'compare_price' => 259, 'sku' => 'BTY-004', 'stock' => 30,
                'description' => 'نظارة شمسية بعدسات مستقطبة وحماية كاملة من الأشعة فوق البنفسجية.'],
        ];

        foreach ($products as $index => $data) {
            $position = $index + 1;
            $vendorId = $position <= 6 ? $eliteId : ($position <= 10 ? $eleganceId : null);
            $variants = $data['variants'] ?? [];
            $categorySlug = $data['category'];
            unset($data['variants'], $data['category']);

            $product = Product::updateOrCreate(
                ['slug' => $data['slug']],
                array_merge($data, [
                    'category_id' => $categoryIds[$categorySlug],
                    'vendor_id' => $vendorId,
                ])
            );

            foreach ($variants as $variant) {
                ProductVariant::updateOrCreate(
                    ['sku' => $variant['sku']],
                    array_merge($variant, ['product_id' => $product->id, 'is_active' => true])
                );
            }
        }
    }

    /**
     * Look up a vendor id by slug. Returns null when the vendors table or the
     * vendor does not exist yet (worker 4 seeds vendors later); the coordinator
     * assigns vendor_id at integration in that case.
     */
    private function vendorIdBySlug(string $slug): ?int
    {
        if (! Schema::hasTable('vendors')) {
            return null;
        }

        $id = DB::table('vendors')->where('slug', $slug)->value('id');

        return $id !== null ? (int) $id : null;
    }
}
