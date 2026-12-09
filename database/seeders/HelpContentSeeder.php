<?php

namespace Database\Seeders;

use App\Models\HelpArticle;
use App\Models\HelpTopic;
use App\Support\HelpCenter;
use Illuminate\Database\Seeder;

/**
 * The help chat's first questions. Topics and questions are matched by slug and only added
 * when missing, so running this again never overwrites what the super admin has edited.
 */
class HelpContentSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->topics() as $topicSort => $topic) {
            $model = HelpTopic::firstOrCreate(['slug' => $topic['slug']], [
                'name' => $topic['name'],
                'name_ur' => $topic['name_ur'],
                'icon' => $topic['icon'],
                'module' => $topic['module'] ?? null,
                'sort_order' => ($topicSort + 1) * 10,
                'is_active' => true,
            ]);

            foreach ($topic['articles'] as $articleSort => $article) {
                HelpArticle::firstOrCreate(['slug' => $article['slug']], [
                    'help_topic_id' => $model->id,
                    'question' => $article['q'],
                    'question_ur' => $article['q_ur'],
                    'answer' => implode("\n", $article['steps']),
                    'answer_ur' => implode("\n", $article['steps_ur']),
                    'keywords' => $article['keywords'] ?? null,
                    'route_name' => $article['route'] ?? null,
                    'route_params' => $article['params'] ?? null,
                    'page_routes' => $article['pages'] ?? null,
                    'module' => $article['module'] ?? null,
                    'permission' => $article['permission'] ?? null,
                    'owner_only' => $article['owner_only'] ?? false,
                    'sort_order' => ($articleSort + 1) * 10,
                    'is_active' => true,
                ]);
            }
        }

        HelpCenter::flush();
    }

    private function topics(): array
    {
        return [
            [
                'slug' => 'orders', 'name' => 'Orders', 'name_ur' => 'آرڈرز', 'icon' => 'fa-cash-register',
                'articles' => [
                    [
                        'slug' => 'start-new-order',
                        'q' => 'How do I start a new order?',
                        'q_ur' => 'نیا آرڈر کیسے شروع کریں؟',
                        'steps' => [
                            'Open "New order" in the menu.',
                            'In "Customer", type the name or mobile number and pick the customer.',
                            'For a new customer, press "New customer", enter the name and mobile number, then press "Save and select".',
                            'If the customer already has open orders, check whether to add the items to one of those instead.',
                            'Add an opening note if needed, then press "Start order". Without a customer, press "Continue as walk-in".',
                            'In the order, add the cloth or stitching items.',
                        ],
                        'steps_ur' => [
                            'مینو میں «نیا آرڈر» کھولیں۔',
                            '«گاہک» میں نام یا موبائل نمبر لکھیں اور گاہک منتخب کریں۔',
                            'نیا گاہک ہو تو «نیا گاہک» دبائیں، نام اور موبائل نمبر لکھیں اور «محفوظ اور منتخب کریں» دبائیں۔',
                            'اگر گاہک کے پہلے سے کھلے آرڈرز ہوں تو دیکھ لیں کہ آئٹم انہی میں سے کسی میں شامل کرنا بہتر تو نہیں۔',
                            'ضرورت ہو تو «ابتدائی نوٹ» لکھیں، پھر «آرڈر شروع کریں» دبائیں۔ بغیر گاہک کے «واک اِن کے طور پر جاری رکھیں» دبائیں۔',
                            'آرڈر کھلنے پر اس میں کپڑا یا سلائی کے آئٹم شامل کریں۔',
                        ],
                        'keywords' => 'order banana naya order new sale bill counter walk-in sale karna aarder',
                        'route' => 'admin.counter-orders.start',
                        'pages' => ['admin.counter-orders.*', 'admin.home', 'admin.dashboard.*'],
                        'permission' => 'tailoring.orders|clothing.sales',
                    ],
                    [
                        'slug' => 'see-all-sales',
                        'q' => 'Where can I see all my sales?',
                        'q_ur' => 'تمام فروخت کہاں دیکھیں؟',
                        'steps' => [
                            'Open "All sales" in the menu.',
                            'The list shows every sale; open any one to see its items and payment.',
                        ],
                        'steps_ur' => [
                            'مینو میں «تمام فروخت» کھولیں۔',
                            'فہرست میں تمام فروخت نظر آئے گی؛ کسی بھی فروخت کو کھول کر اس کے آئٹم اور ادائیگی دیکھیں۔',
                        ],
                        'keywords' => 'sales list bikri farokht report receipt raseed history',
                        'route' => 'admin.sales.all',
                        'pages' => ['admin.sales.*'],
                        'module' => 'clothing',
                        'permission' => 'clothing.sales',
                    ],
                ],
            ],
            [
                'slug' => 'customers', 'name' => 'Customers', 'name_ur' => 'گاہک', 'icon' => 'fa-user-friends',
                'articles' => [
                    [
                        'slug' => 'add-customer-with-measurements',
                        'q' => 'How do I add a new customer with measurements?',
                        'q_ur' => 'نیا گاہک ناپ کے ساتھ کیسے شامل کریں؟',
                        'steps' => [
                            'Open "Add new customer" in the menu.',
                            'Under "Customer details", enter the name and contact number.',
                            'To save only the customer for now, press "Save customer only".',
                            'To take measurements too, press "Enter measurements and choices".',
                            'Fill in the garment measurements, then pick the stitching choices such as collar, cuff and pockets.',
                            'Press "Save measurements".',
                        ],
                        'steps_ur' => [
                            'مینو میں «نیا گاہک شامل کریں» کھولیں۔',
                            '«گاہک کی بنیادی معلومات» میں نام اور رابطہ نمبر لکھیں۔',
                            'ابھی صرف گاہک محفوظ کرنا ہو تو «صرف گاہک محفوظ کریں» دبائیں۔',
                            'ناپ بھی لینا ہو تو «پیمائش اور پسند درج کریں» دبائیں۔',
                            '«لباس کی پیمائش» میں ناپ لکھیں، پھر «سلائی کی پسند» میں گلہ، کف، جیب وغیرہ منتخب کریں۔',
                            '«پیمائش محفوظ کریں» دبائیں۔',
                        ],
                        'keywords' => 'customer add naya customer grahak gahak client naap measurement size register',
                        'route' => 'admin.Customers.create',
                        'pages' => ['admin.Customers.*'],
                        'module' => 'tailoring',
                        'permission' => 'tailoring.customers',
                    ],
                    [
                        'slug' => 'add-customer-from-order',
                        'q' => 'How do I add a customer while making an order?',
                        'q_ur' => 'آرڈر بناتے ہوئے نیا گاہک کیسے شامل کریں؟',
                        'steps' => [
                            'Open "New order" in the menu.',
                            'Press "New customer".',
                            'Enter the name and mobile number.',
                            'Press "Save and select". The customer is saved and picked for this order.',
                        ],
                        'steps_ur' => [
                            'مینو میں «نیا آرڈر» کھولیں۔',
                            '«نیا گاہک» دبائیں۔',
                            'نام اور موبائل نمبر لکھیں۔',
                            '«محفوظ اور منتخب کریں» دبائیں۔ گاہک محفوظ ہو کر اسی آرڈر کے لیے منتخب ہو جائے گا۔',
                        ],
                        'keywords' => 'customer add quick naya gahak grahak order sale walk-in',
                        'route' => 'admin.counter-orders.start',
                        'pages' => ['admin.counter-orders.*'],
                        'permission' => 'tailoring.orders|clothing.sales',
                    ],
                    [
                        'slug' => 'find-customer',
                        'q' => 'How do I find a customer?',
                        'q_ur' => 'گاہک کیسے تلاش کریں؟',
                        'steps' => [
                            'Open "Customers" in the menu.',
                            'Search the list by name or mobile number.',
                            'Open the customer to see their details, measurements and orders.',
                        ],
                        'steps_ur' => [
                            'مینو میں «گاہک» کھولیں۔',
                            'فہرست میں نام یا موبائل نمبر سے تلاش کریں۔',
                            'گاہک کھول کر اس کی معلومات، ناپ اور آرڈرز دیکھیں۔',
                        ],
                        'keywords' => 'customer search dhoondna talash list gahak grahak find number',
                        'route' => 'admin.Customers.index',
                        'pages' => ['admin.Customers.*'],
                        'permission' => 'tailoring.customers|clothing.sales',
                    ],
                ],
            ],
            [
                'slug' => 'tailoring-settings', 'name' => 'Tailoring settings', 'name_ur' => 'ٹیلرنگ ترتیب',
                'icon' => 'fa-sliders-h', 'module' => 'tailoring',
                'articles' => [
                    [
                        'slug' => 'measurement-templates',
                        'q' => 'How do I set up garments and their measurements?',
                        'q_ur' => 'لباس اور ان کی پیمائش کیسے ترتیب دیں؟',
                        'steps' => [
                            'In the menu open "Tailoring settings", then "Garment and measurement templates".',
                            'For a new garment such as shalwar kameez or waistcoat, press "New template".',
                            'Give it a name and add the measurement fields it needs.',
                            'Save it. To change a template later, press "Open template".',
                        ],
                        'steps_ur' => [
                            'مینو میں «ٹیلرنگ ترتیب» کھولیں، پھر «لباس اور پیمائش ٹیمپلیٹس»۔',
                            'نئے لباس جیسے شلوار قمیض یا واسکٹ کے لیے «نیا ٹیمپلیٹ» دبائیں۔',
                            'نام لکھیں اور اس لباس کے ناپ کے خانے شامل کریں۔',
                            'محفوظ کریں۔ بعد میں تبدیلی کے لیے «ٹیمپلیٹ کھولیں» دبائیں۔',
                        ],
                        'keywords' => 'template measurement naap size garment libas shalwar kameez waistcoat fields tailoring settings',
                        'route' => 'admin.measurement-templates.index',
                        'pages' => ['admin.measurement-templates.*', 'admin.measurement-fields.*'],
                        'module' => 'tailoring',
                        'permission' => 'tailoring.configuration',
                    ],
                    [
                        'slug' => 'stitching-options',
                        'q' => 'How do I add stitching choices like collar, cuff or pocket?',
                        'q_ur' => 'گلہ، کف یا جیب جیسے سلائی کے انتخاب کیسے شامل کریں؟',
                        'steps' => [
                            'In the menu open "Tailoring settings", then "Stitching choices".',
                            'Pick the garment.',
                            'Pick the part to set up, such as collar, cuff or pocket.',
                            'Add a new name or change an existing one, then save.',
                        ],
                        'steps_ur' => [
                            'مینو میں «ٹیلرنگ ترتیب» کھولیں، پھر «سلائی کے انتخاب»۔',
                            'لباس منتخب کریں۔',
                            'جس حصے کو ترتیب دینا ہے وہ منتخب کریں، جیسے گلہ، کف یا جیب۔',
                            'نیا نام شامل کریں یا موجودہ نام تبدیل کریں، پھر محفوظ کریں۔',
                        ],
                        'keywords' => 'options choices design gala galla collar cuff kaf jeb pocket daaman plate teera silai',
                        'route' => 'admin.OptionType.index',
                        'pages' => ['admin.OptionType.*', 'admin.Options.*', 'admin.options.*'],
                        'module' => 'tailoring',
                        'permission' => 'tailoring.configuration',
                    ],
                    [
                        'slug' => 'work-statuses',
                        'q' => 'How do I set the stages an order goes through?',
                        'q_ur' => 'آرڈر کے کام کی حالتیں کیسے ترتیب دیں؟',
                        'steps' => [
                            'In the menu open "Tailoring settings", then "Work statuses".',
                            'Choose a simple or detailed set of stages to match how your shop works.',
                            'Save.',
                        ],
                        'steps_ur' => [
                            'مینو میں «ٹیلرنگ ترتیب» کھولیں، پھر «کام کی حالتیں»۔',
                            'اپنی دکان کے طریقۂ کار کے مطابق سادہ یا تفصیلی حالتیں منتخب کریں۔',
                            'محفوظ کریں۔',
                        ],
                        'keywords' => 'status stages workflow cutting stitching ready halat kaam',
                        'route' => 'admin.tailoring-workflow.edit',
                        'pages' => ['admin.tailoring-workflow.*'],
                        'module' => 'tailoring',
                        'permission' => 'tailoring.configuration',
                    ],
                ],
            ],
            [
                'slug' => 'tailoring-work', 'name' => 'Tailoring work', 'name_ur' => 'سلائی کا کام',
                'icon' => 'fa-route', 'module' => 'tailoring',
                'articles' => [
                    [
                        'slug' => 'see-tailoring-orders',
                        'q' => 'Where do I see orders due today or running late?',
                        'q_ur' => 'آج دینے والے یا لیٹ آرڈرز کہاں دیکھیں؟',
                        'steps' => [
                            'Open "Tailoring workflow" in the menu.',
                            'Use the filters at the top to see orders due today, late orders or ready orders.',
                            'Open an order to see its details and change its stage.',
                        ],
                        'steps_ur' => [
                            'مینو میں «ٹیلرنگ ورک فلو» کھولیں۔',
                            'اوپر کے فلٹرز سے آج دینے والے، لیٹ یا تیار آرڈرز دیکھیں۔',
                            'آرڈر کھول کر تفصیل دیکھیں اور اس کی حالت تبدیل کریں۔',
                        ],
                        'keywords' => 'orders due today late overdue ready delivery tailoring workflow pending',
                        'route' => 'admin.order.total',
                        'pages' => ['admin.order.*', 'admin.dashboard.tailoring'],
                        'module' => 'tailoring',
                        'permission' => 'tailoring.orders|tailoring.workshop',
                    ],
                    [
                        'slug' => 'add-tailor',
                        'q' => 'How do I add a tailor (karigar)?',
                        'q_ur' => 'نیا درزی (کاریگر) کیسے شامل کریں؟',
                        'steps' => [
                            'Open "Team and workers" in the menu.',
                            'Press "Add new person" and choose "Tailor".',
                            'Enter the name, phone number and pay per suit.',
                            'Save.',
                        ],
                        'steps_ur' => [
                            'مینو میں «ٹیم اور کاریگر» کھولیں۔',
                            '«نیا فرد شامل کریں» دبائیں اور «درزی» منتخب کریں۔',
                            'نام، فون نمبر اور فی سوٹ اجرت لکھیں۔',
                            'محفوظ کریں۔',
                        ],
                        'keywords' => 'tailor darzi karigar worker add rate ujrat',
                        'route' => 'admin.team.index',
                        'pages' => ['admin.team.*', 'admin.Tailor.*'],
                        'module' => 'tailoring',
                        'permission' => 'team.manage',
                    ],
                ],
            ],
            [
                'slug' => 'suppliers', 'name' => 'Suppliers', 'name_ur' => 'سپلائرز', 'icon' => 'fa-truck', 'module' => 'clothing',
                'articles' => [
                    [
                        'slug' => 'add-supplier',
                        'q' => 'How do I add a new supplier?',
                        'q_ur' => 'نیا سپلائر کیسے شامل کریں؟',
                        'steps' => [
                            'Open "Suppliers" in the menu.',
                            'Press "New supplier".',
                            'Enter the name, phone, contact person and address.',
                            'If you already owe this supplier money, enter it in "Opening balance".',
                            'Press "Save".',
                        ],
                        'steps_ur' => [
                            'مینو میں «سپلائرز» کھولیں۔',
                            '«نیا سپلائر» دبائیں۔',
                            'نام، فون، رابطہ شخص اور پتہ لکھیں۔',
                            'اگر اس سپلائر کے پہلے سے پیسے دینے ہیں تو «ابتدائی بقایا» میں لکھیں۔',
                            '«محفوظ کریں» دبائیں۔',
                        ],
                        'keywords' => 'supplier add naya supplier vendor wholesaler dealer party',
                        'route' => 'admin.suppliers.index',
                        'params' => ['create' => 1],
                        'pages' => ['admin.suppliers.*'],
                        'module' => 'clothing',
                        'permission' => 'clothing.suppliers',
                    ],
                    [
                        'slug' => 'pay-supplier',
                        'q' => 'How do I record a payment to a supplier?',
                        'q_ur' => 'سپلائر کو ادائیگی کیسے درج کریں؟',
                        'steps' => [
                            'Open "Suppliers" in the menu.',
                            'Next to the supplier, press the "Make payment" button.',
                            'Enter the amount and date. Pick the purchase order if the payment is for one.',
                            'Press "Save". The supplier\'s balance goes down.',
                        ],
                        'steps_ur' => [
                            'مینو میں «سپلائرز» کھولیں۔',
                            'سپلائر کے سامنے «ادائیگی کریں» کا بٹن دبائیں۔',
                            'رقم اور تاریخ لکھیں۔ اگر ادائیگی کسی خریداری کی ہے تو «خریداری آرڈر» منتخب کریں۔',
                            '«محفوظ کریں» دبائیں۔ سپلائر کا بقایا کم ہو جائے گا۔',
                        ],
                        'keywords' => 'supplier payment pay paise dena adaigi baqaya balance due',
                        'route' => 'admin.suppliers.index',
                        'pages' => ['admin.suppliers.*'],
                        'module' => 'clothing',
                        'permission' => 'clothing.suppliers',
                    ],
                ],
            ],
            [
                'slug' => 'purchases', 'name' => 'Purchases', 'name_ur' => 'خریداریاں', 'icon' => 'fa-shopping-cart', 'module' => 'clothing',
                'articles' => [
                    [
                        'slug' => 'new-purchase',
                        'q' => 'How do I enter a new purchase from a supplier?',
                        'q_ur' => 'سپلائر سے نئی خریداری کیسے درج کریں؟',
                        'steps' => [
                            'In the menu open "Purchases", then "New purchase".',
                            'Pick the supplier. If they are not in the list, press "New supplier".',
                            'Enter the bill date and the supplier\'s bill number.',
                            'Under "Purchased sets", press "Add new row". In each row choose "New set" or "Existing set".',
                            'For a new set, fill in the category, brand, cloth type, colours, quantity and price.',
                            'Under "Payment to supplier", enter how much you paid now.',
                            'If the goods have arrived, press "Save and add to inventory". Otherwise press "Save for later".',
                        ],
                        'steps_ur' => [
                            'مینو میں «خریداریاں» کھولیں، پھر «نئی خریداری»۔',
                            'سپلائر منتخب کریں۔ فہرست میں نہ ہو تو «نیا سپلائر» دبائیں۔',
                            'بل کی تاریخ اور سپلائر بل نمبر لکھیں۔',
                            '«خریدے گئے سیٹ» میں «نئی قطار شامل کریں» دبائیں۔ ہر قطار میں «نیا سیٹ» یا «موجودہ سیٹ» منتخب کریں۔',
                            'نئے سیٹ کے لیے کیٹیگری، برانڈ، کپڑے کی قسم، رنگ، مقدار اور قیمت لکھیں۔',
                            '«سپلائر کو ادائیگی» میں لکھیں کہ ابھی کتنے پیسے دیے۔',
                            'مال آ گیا ہو تو «محفوظ اور انوینٹری میں شامل کریں» دبائیں، ورنہ «بعد کے لیے محفوظ کریں»۔',
                        ],
                        'keywords' => 'purchase kharidari khareedari buy stock maal bill new purchase entry',
                        'route' => 'admin.purchases.create',
                        'pages' => ['admin.purchases.*'],
                        'module' => 'clothing',
                        'permission' => 'clothing.purchases',
                    ],
                    [
                        'slug' => 'rebuy-with-qr',
                        'q' => 'How do I buy more of a set I already have?',
                        'q_ur' => 'پہلے سے موجود سیٹ دوبارہ کیسے خریدیں؟',
                        'steps' => [
                            'In the menu open "Purchases", then "New purchase".',
                            'Add a row and choose "Existing set", then pick the set.',
                            'Or open "Add existing set by QR" and scan the set\'s QR code.',
                            'Enter the new quantity and price, then save.',
                        ],
                        'steps_ur' => [
                            'مینو میں «خریداریاں» کھولیں، پھر «نئی خریداری»۔',
                            'نئی قطار شامل کریں، «موجودہ سیٹ» منتخب کریں اور سیٹ چنیں۔',
                            'یا «موجودہ سیٹ QR سے شامل کریں» کھول کر سیٹ کا QR کوڈ اسکین کریں۔',
                            'نئی مقدار اور قیمت لکھیں، پھر محفوظ کریں۔',
                        ],
                        'keywords' => 'existing set qr scan rebuy dobara kharidna restock same cloth',
                        'route' => 'admin.purchases.create',
                        'pages' => ['admin.purchases.*'],
                        'module' => 'clothing',
                        'permission' => 'clothing.purchases',
                    ],
                    [
                        'slug' => 'cloth-categories-brands',
                        'q' => 'How do I add cloth categories, brands or types?',
                        'q_ur' => 'کپڑے کی کیٹیگری، برانڈ یا قسم کیسے شامل کریں؟',
                        'steps' => [
                            'In the menu open "Purchases".',
                            'Open "Cloth categories", "Cloth brands" or "Cloth types".',
                            'Add the new name and save. It will then show in the purchase form.',
                        ],
                        'steps_ur' => [
                            'مینو میں «خریداریاں» کھولیں۔',
                            '«کپڑے کی کیٹیگریز»، «کپڑے کے برانڈز» یا «کپڑے کی اقسام» کھولیں۔',
                            'نیا نام شامل کر کے محفوظ کریں۔ یہ خریداری کے فارم میں نظر آنے لگے گا۔',
                        ],
                        'keywords' => 'category brand type kism cloth kapra lawn cotton add',
                        'route' => 'admin.clothcategory.index',
                        'pages' => ['admin.clothcategory.*', 'admin.clothbrand.*', 'admin.clothtype.*'],
                        'module' => 'clothing',
                        'permission' => 'clothing.purchases',
                    ],
                ],
            ],
            [
                'slug' => 'inventory', 'name' => 'Stock', 'name_ur' => 'اسٹاک', 'icon' => 'fa-layer-group', 'module' => 'clothing',
                'articles' => [
                    [
                        'slug' => 'see-stock',
                        'q' => 'How do I see how much cloth I have in stock?',
                        'q_ur' => 'دکان میں کتنا کپڑا موجود ہے کیسے دیکھیں؟',
                        'steps' => [
                            'In the menu open "Inventory", then "Cloth list".',
                            'Each set shows how much is left.',
                            'To see every stock change, open "Stock ledger".',
                        ],
                        'steps_ur' => [
                            'مینو میں «انوینٹری» کھولیں، پھر «کپڑوں کی فہرست»۔',
                            'ہر سیٹ کے سامنے باقی مقدار نظر آئے گی۔',
                            'اسٹاک کی ہر آمد و رفت دیکھنے کے لیے «اسٹاک کھاتہ» کھولیں۔',
                        ],
                        'keywords' => 'stock inventory kapra cloth baqi remaining meter ledger khata',
                        'route' => 'admin.cloth.index',
                        'pages' => ['admin.cloth.*', 'admin.inventory-ledger.*', 'admin.inventory-valuation.*'],
                        'module' => 'clothing',
                        'permission' => 'clothing.inventory',
                    ],
                    [
                        'slug' => 'print-qr-labels',
                        'q' => 'How do I print QR labels for my cloth?',
                        'q_ur' => 'کپڑے کے QR لیبل کیسے پرنٹ کریں؟',
                        'steps' => [
                            'In the menu open "Inventory", then "Print QR for all sets".',
                            'The labels open in a new tab; print them from there.',
                        ],
                        'steps_ur' => [
                            'مینو میں «انوینٹری» کھولیں، پھر «تمام سیٹ QR پرنٹ»۔',
                            'لیبل نئے ٹیب میں کھلیں گے؛ وہیں سے پرنٹ کریں۔',
                        ],
                        'keywords' => 'qr label print barcode sticker code',
                        'route' => 'admin.cloth.qr-labels',
                        'pages' => ['admin.cloth.*'],
                        'module' => 'clothing',
                        'permission' => 'clothing.inventory',
                    ],
                ],
            ],
            [
                'slug' => 'expenses', 'name' => 'Expenses', 'name_ur' => 'اخراجات', 'icon' => 'fa-receipt',
                'articles' => [
                    [
                        'slug' => 'add-expense',
                        'q' => 'How do I enter shop expenses?',
                        'q_ur' => 'دکان کے اخراجات کیسے درج کریں؟',
                        'steps' => [
                            'In the menu open "Expenses".',
                            'For everyday spending such as tea or transport, open "Daily expenses".',
                            'For rent, salaries and bills, open "Monthly expenses".',
                            'Add the expense with its amount and save.',
                        ],
                        'steps_ur' => [
                            'مینو میں «اخراجات» کھولیں۔',
                            'روز کے خرچ جیسے چائے یا کرایہ گاڑی کے لیے «روزانہ اخراجات» کھولیں۔',
                            'دکان کا کرایہ، تنخواہیں اور بل «ماہانہ اخراجات» میں درج کریں۔',
                            'خرچ اور رقم لکھ کر محفوظ کریں۔',
                        ],
                        'keywords' => 'expense kharcha kharch rent kiraya salary tankhwah bill daily monthly',
                        'route' => 'admin.dailyexpense.index',
                        'pages' => ['admin.dailyexpense.*', 'admin.expense.*'],
                        'permission' => 'expenses.manage',
                    ],
                ],
            ],
            [
                'slug' => 'team', 'name' => 'Team', 'name_ur' => 'ٹیم', 'icon' => 'fa-users-cog',
                'articles' => [
                    [
                        'slug' => 'add-employee',
                        'q' => 'How do I give an employee their own login?',
                        'q_ur' => 'ملازم کو الگ لاگ اِن کیسے دیں؟',
                        'steps' => [
                            'Open "Team and workers" in the menu.',
                            'Press "Add new person".',
                            'Enter the name, phone and email, and pick their role.',
                            'Set a temporary password and save. They change it the first time they log in.',
                        ],
                        'steps_ur' => [
                            'مینو میں «ٹیم اور کاریگر» کھولیں۔',
                            '«نیا فرد شامل کریں» دبائیں۔',
                            'نام، فون نمبر اور ای میل لکھیں اور «رول / اجازت» منتخب کریں۔',
                            '«عارضی پاس ورڈ» لکھ کر محفوظ کریں۔ ملازم پہلی بار لاگ اِن پر اسے تبدیل کرے گا۔',
                        ],
                        'keywords' => 'employee staff mulazim login user account salesman worker add password',
                        'route' => 'admin.team.index',
                        'pages' => ['admin.team.*'],
                        'permission' => 'team.manage',
                    ],
                    [
                        'slug' => 'roles-permissions',
                        'q' => 'How do I choose what an employee can open?',
                        'q_ur' => 'ملازم کیا کیا کھول سکے، یہ کیسے طے کریں؟',
                        'steps' => [
                            'Open "Team and workers" in the menu.',
                            'Press "Roles and permissions".',
                            'Create a role or change one, tick what it may open, and save.',
                            'Give that role to the employee.',
                        ],
                        'steps_ur' => [
                            'مینو میں «ٹیم اور کاریگر» کھولیں۔',
                            '«رولز اور اجازتیں» دبائیں۔',
                            'نیا رول بنائیں یا موجودہ تبدیل کریں، جو کھولنے کی اجازت دینی ہے اس پر نشان لگائیں اور محفوظ کریں۔',
                            'یہ رول ملازم کو دے دیں۔',
                        ],
                        'keywords' => 'role permission ijazat access rights employee limit',
                        'route' => 'admin.team.roles.index',
                        'pages' => ['admin.team.*'],
                        'permission' => 'team.manage',
                    ],
                ],
            ],
            [
                'slug' => 'shop-settings', 'name' => 'Settings and plan', 'name_ur' => 'سیٹنگز اور پلان', 'icon' => 'fa-cog',
                'articles' => [
                    [
                        'slug' => 'shop-details-print',
                        'q' => 'How do I change my shop name, logo or receipt print?',
                        'q_ur' => 'دکان کا نام، لوگو یا رسید کی پرنٹنگ کیسے تبدیل کریں؟',
                        'steps' => [
                            'Open "Settings" in the menu.',
                            'Change the shop details, logo and print options.',
                            'Save.',
                        ],
                        'steps_ur' => [
                            'مینو میں «سیٹنگز» کھولیں۔',
                            'دکان کی معلومات، لوگو اور پرنٹ کی ترتیب تبدیل کریں۔',
                            'محفوظ کریں۔',
                        ],
                        'keywords' => 'settings shop name logo address phone print receipt raseed setting',
                        'route' => 'admin.setting.index',
                        'pages' => ['admin.setting.*', 'admin.order-screen.*'],
                        'owner_only' => true,
                    ],
                    [
                        'slug' => 'renew-plan',
                        'q' => 'How do I buy or renew my plan?',
                        'q_ur' => 'پلان کیسے خریدیں یا تجدید کریں؟',
                        'steps' => [
                            'Open "My plan" in the menu.',
                            'Choose monthly or yearly billing, then pick a plan.',
                            'Press "Send plan request" and pay the amount shown.',
                            'Enter the payment details and press "Confirm payment".',
                            'The plan starts once the payment is checked.',
                        ],
                        'steps_ur' => [
                            'مینو میں «میرا پلان» کھولیں۔',
                            '«بلنگ کا دورانیہ منتخب کریں» میں ماہانہ یا سالانہ منتخب کریں، پھر پلان چنیں۔',
                            '«پلان کی درخواست بھیجیں» دبائیں اور دکھائی گئی رقم ادا کریں۔',
                            'ادائیگی کی تفصیل لکھ کر «ادائیگی کی تصدیق کریں» دبائیں۔',
                            'ادائیگی کی جانچ کے بعد پلان فعال ہو جائے گا۔',
                        ],
                        'keywords' => 'plan subscription renew tajdeed payment easypaisa expire khatam trial package',
                        'route' => 'admin.subscription.index',
                        'pages' => ['admin.subscription.*'],
                        'owner_only' => true,
                    ],
                    [
                        'slug' => 'change-language',
                        'q' => 'How do I switch between Urdu and English?',
                        'q_ur' => 'اردو اور انگریزی میں کیسے تبدیل کریں؟',
                        'steps' => [
                            'At the top of the page, press "اردو" or "English".',
                            'The whole app switches to that language.',
                        ],
                        'steps_ur' => [
                            'صفحے کے اوپر «اردو» یا «English» دبائیں۔',
                            'پوری ایپ اسی زبان میں ہو جائے گی۔',
                        ],
                        'keywords' => 'language zaban urdu english angrezi switch change',
                    ],
                ],
            ],
        ];
    }
}
