<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Essential configuration only (roles, admin user, settings, numbering, master data).
 * No fake transactions. Demo catalogue data lives in DemoDataSeeder and is optional.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->roles();
        $this->adminUser();
        $this->settings();
        $this->sequences();
        $this->masterData();
    }

    private function roles(): void
    {
        $roles = [
            'admin' => ['Administrateur', 'Administrator', 'مدير النظام', ['*']],
            'manager' => ['Directeur', 'Manager', 'مدير', [
                'dashboard.view', 'customers.view', 'customers.manage', 'suppliers.view', 'suppliers.manage', 'products.view', 'products.manage',
                'inventory.view', 'inventory.adjust', 'sales.create', 'sales.view_all', 'sales.cancel', 'discount.override', 'credit.override',
                'receipts.view', 'receipts.create', 'receipts.reverse', 'purchases.view', 'purchases.manage', 'returns.sales', 'returns.purchases',
                'statements.customers', 'statements.suppliers', 'expenses.view', 'expenses.manage', 'expenses.reverse', 'treasury.view',
                'reports.sales', 'reports.inventory', 'reports.financial',
            ]],
            'accountant' => ['Comptable', 'Accountant', 'محاسب', [
                'dashboard.view', 'customers.view', 'suppliers.view', 'sales.view_all', 'receipts.view', 'receipts.create', 'receipts.reverse',
                'statements.customers', 'statements.suppliers', 'ledger.adjust', 'expenses.view', 'expenses.manage', 'expenses.reverse',
                'treasury.view', 'treasury.manage', 'purchases.view', 'reports.financial', 'reports.sales',
            ]],
            'salesperson' => ['Commercial', 'Salesperson', 'مندوب مبيعات', [
                'customers.view', 'customers.manage', 'products.view', 'sales.create', 'receipts.view', 'receipts.create', 'statements.customers',
            ]],
            'inventory' => ['Magasinier', 'Inventory Officer', 'مسؤول المخزون', [
                'products.view', 'products.manage', 'inventory.view', 'inventory.adjust', 'reports.inventory', 'suppliers.view',
            ]],
        ];
        foreach ($roles as $key => [$fr, $en, $ar, $perms]) {
            DB::table('roles')->updateOrInsert(['key' => $key], [
                'name_fr' => $fr, 'name_en' => $en, 'name_ar' => $ar, 'permissions' => json_encode($perms),
                'is_system' => $key === 'admin', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    private function adminUser(): void
    {
        if (DB::table('users')->where('username', 'admin')->exists()) {
            return;
        }
        DB::table('users')->insert([
            'name' => 'Administrateur',
            'username' => 'admin',
            'email' => null,
            'password' => Hash::make('admin123'),
            'role_id' => DB::table('roles')->where('key', 'admin')->value('id'),
            'is_active' => true,
            'locale' => 'fr',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function settings(): void
    {
        $defaults = [
            'company_name' => 'DERMOVIVE PHARMA',
            'company_name_ar' => 'ديرموفيف فارما',
            'company_name_en' => 'Dermovive Pharma',
            'company_name_fr' => 'Dermovive Pharma',
            'company_legal_ar' => 'للصناعات الدوائية والتجميلية ش.ذ.م.م',
            'company_activity' => 'Pharmaceutical and Cosmetic Industries',
            'company_address' => 'Dakar, Sénégal',
            'company_address_2' => 'AlFagala, ElZakazik, Egypt',
            'company_phone' => '+221 77 486 22 47',
            'company_phone_2' => '+201117873445 - +201014043614',
            'company_fax' => '',
            'company_email' => 'info@dermovive-pharma.com',
            'company_website' => 'www.dermovive-pharma.com',
            'tax_number' => '012318334 2Y2',          // NINEA
            'rc_number' => 'SN DKR 2025 B 26975',     // RC / RCCM
            'bank_name' => 'CBAO BANQUE',
            'bank_account' => 'SN 012- 01201 – 036214744801 - 58',
            'bank_swift' => '',
            'director_title' => 'Directeur Général',
            'director_name' => 'Abdullah Fayyad',
            'currency_code' => 'XOF',
            'currency_symbol' => 'FCFA',
            'currency_words' => 'Francs CFA',
            'money_decimals' => '0',
            'thousands_separator' => ',',
            'decimal_separator' => '.',
            'vat_enabled' => '1',
            'vat_rate' => '18',
            'vat_effective_date' => '2026-01-01',
            'document_locale' => 'fr',
            'invoice_title' => 'Facture définitive',
            'invoice_footer' => '',
            'receipt_footer' => 'Merci pour votre confiance.',
            'show_logo_on_documents' => '1',
            'default_print_format' => 'a4',
            'expiry_alert_days' => '90',
            'max_discount_percent' => '10',
            'mysqldump_path' => 'C:\\laragon\\bin\\mysql\\mysql-8.0.30-winx64\\bin\\mysqldump.exe',
            'mysql_path' => 'C:\\laragon\\bin\\mysql\\mysql-8.0.30-winx64\\bin\\mysql.exe',
            'backup_local_path' => '',
            'backup_external_path' => '',
            'backup_cloud_sync_path' => '',
            'backup_retention' => '30',
            'backup_time' => '20:00',
            'backup_enabled' => '1',
            'public_links_days' => '30',
        ];
        foreach ($defaults as $key => $value) {
            DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value, 'created_at' => now(), 'updated_at' => now()]);
        }
        Setting::flush();
    }

    private function sequences(): void
    {
        $sequences = [
            'sales_invoice' => ['', 4], 'purchase_invoice' => ['ACH-', 5], 'customer_receipt' => ['REC-', 5],
            'supplier_payment' => ['PAY-', 5], 'expense' => ['DEP-', 5], 'sales_return' => ['AV-', 5],
            'purchase_return' => ['RF-', 5], 'stock_adjustment' => ['AJ-', 5], 'treasury_transfer' => ['VIR-', 5],
            'treasury_entry' => ['CAI-', 5], 'ledger_adjustment' => ['ND-', 5],
        ];
        foreach ($sequences as $type => [$prefix, $padding]) {
            if (! DB::table('document_sequences')->where('type', $type)->exists()) {
                DB::table('document_sequences')->insert([
                    'type' => $type, 'prefix' => $prefix, 'padding' => $padding, 'next_number' => 1,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
    }

    private function masterData(): void
    {
        $lookup = function (string $table, array $rows) {
            if (DB::table($table)->exists()) {
                return;
            }
            foreach ($rows as $i => [$fr, $en, $ar]) {
                DB::table($table)->insert(['name_fr' => $fr, 'name_en' => $en, 'name_ar' => $ar, 'sort_order' => $i,
                    'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        };

        $lookup('customer_categories', [
            ['Pharmacie', 'Pharmacy', 'صيدلية'], ['Institut de beauté', 'Beauty Center', 'مركز تجميل'],
            ['Grossiste', 'Wholesale', 'جملة'], ['Détail', 'Retail', 'تجزئة'], ['Distributeur', 'Distributor', 'موزع'], ['Autre', 'Other', 'أخرى'],
        ]);
        $lookup('supplier_categories', [['Fabricant', 'Manufacturer', 'مصنع'], ['Importateur', 'Importer', 'مستورد'], ['Autre', 'Other', 'أخرى']]);
        $lookup('product_categories', [
            ['Soins de la peau', 'Skincare', 'العناية بالبشرة'], ['Soins capillaires', 'Hair Care', 'العناية بالشعر'],
            ['Soins personnels', 'Personal Care', 'العناية الشخصية'], ['Cosmétiques', 'Cosmetics', 'مستحضرات تجميل'],
            ['Produits médicaux', 'Medical Products', 'منتجات طبية'], ['Compléments', 'Supplements', 'مكملات غذائية'], ['Autre', 'Other', 'أخرى'],
        ]);
        $lookup('brands', [['Dermovive', 'Dermovive', 'ديرموفيف']]);
        $lookup('units', [['Pièce', 'Piece', 'قطعة'], ['Boîte', 'Box', 'علبة'], ['Tube', 'Tube', 'أنبوب'], ['Flacon', 'Bottle', 'زجاجة'], ['Carton', 'Carton', 'كرتونة']]);
        $lookup('return_reasons', [
            ['Produit endommagé', 'Damaged product', 'منتج تالف'], ['Produit expiré', 'Expired product', 'منتهي الصلاحية'],
            ['Erreur de commande', 'Order error', 'خطأ في الطلب'], ['Invendu', 'Unsold', 'غير مباع'], ['Autre', 'Other', 'أخرى'],
        ]);
        $lookup('adjustment_reasons', [
            ['Inventaire physique', 'Physical count', 'جرد فعلي'], ['Casse', 'Breakage', 'كسر'], ['Expiré', 'Expired', 'انتهاء صلاحية'],
            ['Échantillons / Bonus', 'Samples / Bonus', 'عينات / بونص'], ['Perte / Vol', 'Loss / Theft', 'فقد / سرقة'], ['Correction', 'Correction', 'تصحيح'],
        ]);

        if (! DB::table('expense_categories')->exists()) {
            $categories = [
                [['Charges fixes', 'Fixed Expenses', 'مصروفات ثابتة'], [
                    ['Loyer', 'Rent', 'إيجار'], ['Salaires', 'Salaries', 'رواتب'], ['Électricité', 'Electricity', 'كهرباء'], ['Eau', 'Water', 'مياه'],
                    ['Internet', 'Internet', 'إنترنت'], ['Abonnements', 'Recurring subscriptions', 'اشتراكات دورية'], ['Autres charges fixes', 'Other fixed costs', 'مصروفات ثابتة أخرى'],
                ]],
                [['Logistique', 'Logistics Expenses', 'مصروفات لوجستية'], [
                    ['Expédition', 'Shipping', 'شحن'], ['Transport de marchandises', 'Goods transportation', 'نقل بضائع'], ['Dédouanement', 'Customs clearance', 'تخليص جمركي'],
                    ['Livraison', 'Delivery services', 'توصيل'], ['Fret', 'Freight', 'شحن دولي'], ['Autres logistique', 'Other logistics', 'لوجستيات أخرى'],
                ]],
                [['Publicité & Systèmes', 'Advertising & Systems', 'إعلانات وأنظمة'], [
                    ['Campagnes publicitaires', 'Advertising campaigns', 'حملات إعلانية'], ['Marketing', 'Marketing', 'تسويق'], ['Logiciels', 'Software subscriptions', 'اشتراكات برامج'],
                    ['Abonnements système', 'System subscriptions', 'اشتراكات أنظمة'], ['Hébergement', 'Hosting', 'استضافة'], ['Noms de domaine', 'Domain renewals', 'تجديد نطاقات'],
                    ['Autres technologie', 'Other technology', 'تقنية أخرى'],
                ]],
                [['Transport interne', 'Internal Transportation', 'انتقالات داخلية'], [
                    ['Transport interne', 'Internal transportation', 'مواصلات داخلية'], ['Transport du personnel', 'Employee transportation', 'انتقالات الموظفين'],
                    ['Déplacements professionnels', 'Business trips', 'رحلات عمل'], ['Missions internes', 'Internal missions', 'مأموريات داخلية'], ['Frais de déplacement local', 'Local travel', 'سفر محلي'],
                ]],
            ];
            foreach ($categories as $i => [[$fr, $en, $ar], $subs]) {
                $catId = DB::table('expense_categories')->insertGetId(['name_fr' => $fr, 'name_en' => $en, 'name_ar' => $ar, 'sort_order' => $i,
                    'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
                foreach ($subs as $j => [$sfr, $sen, $sar]) {
                    DB::table('expense_subcategories')->insert(['expense_category_id' => $catId, 'name_fr' => $sfr, 'name_en' => $sen,
                        'name_ar' => $sar, 'sort_order' => $j, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        }

        if (! DB::table('treasury_accounts')->exists()) {
            $accounts = [
                ['CASH', 'Caisse principale', 'Main Cashbox', 'الخزينة الرئيسية', 'cash'],
                ['BANK', 'Compte bancaire', 'Bank Account', 'الحساب البنكي', 'bank'],
                ['WAVE', 'Wave', 'Wave', 'ويف', 'mobile'],
                ['OM', 'Orange Money', 'Orange Money', 'أورانج موني', 'mobile'],
                ['VCASH', 'Vodafone Cash', 'Vodafone Cash', 'فودافون كاش', 'mobile'],
                ['INSTAPAY', 'InstaPay', 'InstaPay', 'إنستاباي', 'mobile'],
            ];
            foreach ($accounts as $i => [$code, $fr, $en, $ar, $type]) {
                DB::table('treasury_accounts')->insert(['code' => $code, 'name_fr' => $fr, 'name_en' => $en, 'name_ar' => $ar, 'type' => $type,
                    'sort_order' => $i, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        }

        if (! DB::table('customers')->where('code', 'C0000')->exists()) {
            $walkIn = DB::table('customers')->insertGetId(['code' => 'C0000', 'name' => 'Client comptant', 'name_ar' => 'عميل نقدي',
                'name_en' => 'Walk-in customer', 'price_tier' => 'selling', 'credit_limit' => 0, 'is_active' => true,
                'created_at' => now(), 'updated_at' => now()]);
            DB::table('settings')->updateOrInsert(['key' => 'default_customer_id'], ['value' => (string) $walkIn, 'created_at' => now(), 'updated_at' => now()]);
            Setting::flush();
        }

        if (! DB::table('payment_methods')->exists()) {
            $acc = fn ($code) => DB::table('treasury_accounts')->where('code', $code)->value('id');
            $methods = [
                ['CASH', 'Espèces', 'Cash', 'نقدي', 'CASH'],
                ['TRANSFER', 'Virement bancaire', 'Bank Transfer', 'تحويل بنكي', 'BANK'],
                ['CHEQUE', 'Chèque', 'Cheque', 'شيك', 'BANK'],
                ['WAVE', 'Wave', 'Wave', 'ويف', 'WAVE'],
                ['OM', 'Orange Money', 'Orange Money', 'أورانج موني', 'OM'],
                ['VCASH', 'Vodafone Cash', 'Vodafone Cash', 'فودافون كاش', 'VCASH'],
                ['INSTAPAY', 'InstaPay', 'InstaPay', 'إنستاباي', 'INSTAPAY'],
            ];
            foreach ($methods as $i => [$code, $fr, $en, $ar, $account]) {
                DB::table('payment_methods')->insert(['code' => $code, 'name_fr' => $fr, 'name_en' => $en, 'name_ar' => $ar,
                    'treasury_account_id' => $acc($account), 'sort_order' => $i, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }
}
