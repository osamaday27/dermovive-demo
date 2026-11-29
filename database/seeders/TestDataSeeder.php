<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\PurchaseInvoice;
use App\Models\Supplier;
use App\Services\ExpenseService;
use App\Services\LedgerService;
use App\Services\PartyService;
use App\Services\PurchaseService;
use App\Services\ReceiptService;
use App\Services\ReturnService;
use App\Services\SalesInvoiceService;
use App\Services\StockAdjustmentService;
use App\Services\TreasuryService;
use App\Support\Money;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * TEST data: ~10 records per module, posted through the real business services so stock,
 * customer/supplier ledgers and treasury all reconcile.
 *
 *   php artisan db:seed --class=TestDataSeeder
 *
 * Runs only once (skips if invoices already exist). Never run on production.
 */
class TestDataSeeder extends Seeder
{
    private array $acc = [];
    private array $pm = [];

    public function run(): void
    {
        if (Invoice::query()->exists()) {
            $this->command?->warn('Invoices already exist — TestDataSeeder skipped.');

            return;
        }

        Auth::loginUsingId(DB::table('users')->where('username', 'admin')->value('id'));
        $this->acc = DB::table('treasury_accounts')->pluck('id', 'code')->all();
        $this->pm = DB::table('payment_methods')->pluck('id', 'code')->all();

        $this->users();
        $products = $this->products();
        $customers = $this->customers();
        $suppliers = $this->suppliers();
        $this->treasuryEntries();
        $this->openingStock($products);
        $purchases = $this->purchases($products, $suppliers);
        $invoices = $this->invoices($products, $customers);
        $this->collections($customers);
        $this->supplierPayments($suppliers);
        $this->salesReturns($invoices);
        $this->purchaseReturns($purchases);
        $this->expenses($suppliers);
        $this->stockAdjustments();
        $this->transfers();
        $this->ledgerAdjustments($customers, $suppliers);

        $this->command?->info('Test data seeded (10 records per module).');
    }

    private function day(int $daysAgo): string
    {
        return today()->subDays($daysAgo)->toDateString();
    }

    private function users(): void
    {
        $role = DB::table('roles')->pluck('id', 'key');
        $rows = [
            ['Moussa Diop', 'manager1', 'manager'], ['Awa Ndiaye', 'compta1', 'accountant'], ['Fatou Sarr', 'compta2', 'accountant'],
            ['Ibrahima Fall', 'vendeur1', 'salesperson'], ['Aminata Ba', 'vendeur2', 'salesperson'], ['Cheikh Gueye', 'vendeur3', 'salesperson'],
            ['Ousmane Sy', 'stock1', 'inventory'], ['Mariama Diallo', 'stock2', 'inventory'], ['Ahmed Salem', 'manager2', 'manager'],
            ['Khadija Mbaye', 'vendeur4', 'salesperson'],
        ];
        foreach ($rows as [$name, $username, $key]) {
            DB::table('users')->updateOrInsert(['username' => $username], [
                'name' => $name, 'password' => Hash::make('password'), 'role_id' => $role[$key],
                'is_active' => true, 'locale' => 'fr', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    /** @return array<int, Product> */
    private function products(): array
    {
        $cat = DB::table('product_categories')->pluck('id', 'name_en');
        $unit = DB::table('units')->pluck('id', 'name_en');
        $brand = DB::table('brands')->value('id');

        // CIP | name | designation (fr) | arabic | category | unit | cost | price
        $rows = [
            ['795697347087', 'DERMOWHIT Cr. Jour 50gm', 'Crème clarifiante anti-taches', 'كريم تفتيح نهاري مضاد للتصبغات', 'Skincare', 'Tube', 3300, 5500],
            ['795697347056', 'DERMOWHIT Cr. Nuit 50gm', 'Crème clarifiante anti-taches', 'كريم تفتيح ليلي مضاد للتصبغات', 'Skincare', 'Tube', 3300, 5500],
            ['795697347063', 'DERMOWHITE Lait corps', 'Lait corps clarifiant hydratant 200ML', 'لوشن جسم مفتح ومرطب 200 مل', 'Personal Care', 'Bottle', 3900, 6500],
            ['762497360608', 'DERMANTHENOL Cr. Hydratante', 'Crème hydratante – Réparatrice 100ml', 'كريم مرطب ومرمم 100 مل', 'Skincare', 'Tube', 2700, 4500],
            ['795697347094', 'DERMOPROTECT Cr. solaire SPF 50+', 'Cr. solaire hydratante anti UVA/UVB 50ml', 'واقي شمس مرطب SPF 50+ 50 مل', 'Skincare', 'Tube', 4300, 7200],
            ['795697347070', 'DERMO GLOW', 'Gel nettoyant 200 ml', 'جل غسول 200 مل', 'Skincare', 'Bottle', 2400, 4000],
            ['762497360615', 'DERMO CICA', 'Crème cicatrisante', 'كريم ملئم للجروح', 'Medical Products', 'Tube', 3000, 4950],
            ['795697347100', 'DERMO ACNE Gel', 'Gel anti-acné 50ml', 'جل مضاد لحب الشباب 50 مل', 'Skincare', 'Tube', 2900, 4800],
            ['795697347117', 'DERMO HAIR Sérum', 'Sérum anti-chute 100ml', 'سيروم ضد تساقط الشعر 100 مل', 'Hair Care', 'Bottle', 4500, 7500],
            ['795697347124', 'DERMO LIP Baume', 'Baume à lèvres réparateur 15ml', 'مرطب شفاه مرمم 15 مل', 'Cosmetics', 'Piece', 900, 1500],
        ];

        $out = [];
        foreach ($rows as [$cip, $name, $designation, $ar, $category, $u, $cost, $price]) {
            $out[] = Product::query()->firstOrCreate(['sku' => $cip], [
                'name' => $name, 'name_fr' => $name, 'name_en' => $name, 'name_ar' => $ar, 'description' => $designation,
                'product_category_id' => $cat[$category] ?? null, 'brand_id' => $brand, 'unit_id' => $unit[$u] ?? null,
                'purchase_price' => $cost, 'selling_price' => $price, 'wholesale_price' => round($price * 0.9), 'retail_price' => $price,
                'min_stock' => 20, 'reorder_level' => 30, 'max_stock' => 1000, 'is_active' => true, 'created_by' => Auth::id(),
            ]);
        }

        return $out;
    }

    /** @return array<int, Customer> */
    private function customers(): array
    {
        $cat = DB::table('customer_categories')->pluck('id', 'name_en');
        $parties = app(PartyService::class);
        // name | city | category | tier | credit limit | opening balance
        $rows = [
            ['DUO PHARM', 'Dakar', 'Pharmacy', 'selling', 2000000, 150000],
            ['Pharmacie Guigon', 'Dakar', 'Pharmacy', 'selling', 1500000, 0],
            ['Pharmacie de la Medina', 'Dakar', 'Pharmacy', 'selling', 1000000, 85000],
            ['Laborex Sénégal', 'Dakar', 'Distributor', 'wholesale', 10000000, 0],
            ['Sodipharm', 'Dakar', 'Distributor', 'wholesale', 8000000, 420000],
            ['Pharmacie Thiès Centre', 'Thiès', 'Pharmacy', 'selling', 1200000, 0],
            ['Institut Beauté Divine', 'Saint-Louis', 'Beauty Center', 'retail', 600000, 0],
            ['Pharmacie Touba Darou', 'Touba', 'Pharmacy', 'selling', 1000000, 60000],
            ['Grossiste Kaolack Santé', 'Kaolack', 'Wholesale', 'wholesale', 5000000, 0],
            ['Pharmacie Ziguinchor', 'Ziguinchor', 'Pharmacy', 'selling', 900000, 0],
        ];

        $out = [];
        foreach ($rows as $i => [$name, $city, $category, $tier, $limit, $opening]) {
            $code = 'C'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT);
            $c = Customer::query()->firstOrCreate(['code' => $code], [
                'name' => $name, 'city' => $city, 'address' => $city.', Sénégal',
                'phone' => '+221 77 '.(100 + $i * 37).' '.str_pad((string) (10 + $i * 7), 2, '0').' '.str_pad((string) (20 + $i * 5), 2, '0'),
                'email' => 'contact'.($i + 1).'@client.test', 'customer_category_id' => $cat[$category] ?? null,
                'price_tier' => $tier, 'credit_limit' => $limit, 'tax_number' => sprintf('0%08d 2Y%d', 12000000 + $i * 4321, $i),
                'is_active' => true, 'created_by' => Auth::id(),
            ]);
            if ($opening > 0) {
                $parties->setCustomerOpening($c, $opening, $this->day(90));
            }
            $out[] = $c;
        }

        return $out;
    }

    /** @return array<int, Supplier> */
    private function suppliers(): array
    {
        $cat = DB::table('supplier_categories')->pluck('id', 'name_en');
        $parties = app(PartyService::class);
        // name | contact | category | terms | opening
        $rows = [
            ['Dermovive Egypt Factory', 'Abdullah Fayyad', 'Manufacturer', '60 jours', 1500000],
            ['Pharco Cosmetics', 'Hany Adel', 'Manufacturer', '45 jours', 0],
            ['Eva Pharma Supply', 'Mona Samir', 'Manufacturer', '30 jours', 0],
            ['Emballages Dakar SARL', 'Modou Faye', 'Other', 'Comptant', 0],
            ['Senegal Import Services', 'Pape Ndiaye', 'Importer', '30 jours', 250000],
            ['Africa Logistics Transit', 'Lamine Kane', 'Other', '15 jours', 0],
            ['Cosmo Ingredients Cairo', 'Tarek Hassan', 'Importer', '60 jours', 0],
            ['Imprimerie Moderne', 'Babacar Diouf', 'Other', 'Comptant', 0],
            ['West Africa Pharma Dist.', 'Kofi Mensah', 'Importer', '30 jours', 0],
            ['Labo Tubes & Flacons', 'Rania Youssef', 'Manufacturer', '45 jours', 0],
        ];

        $out = [];
        foreach ($rows as $i => [$name, $contact, $category, $terms, $opening]) {
            $code = 'S'.str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT);
            $s = Supplier::query()->firstOrCreate(['code' => $code], [
                'name' => $name, 'contact_person' => $contact, 'phone' => '+20 10 '.(1000 + $i * 913).' '.(2000 + $i * 47),
                'email' => 'sales'.($i + 1).'@supplier.test', 'address' => $i % 2 ? 'Dakar, Sénégal' : 'Cairo, Egypt',
                'supplier_category_id' => $cat[$category] ?? null, 'payment_terms' => $terms, 'is_active' => true, 'created_by' => Auth::id(),
            ]);
            if ($opening > 0) {
                $parties->setSupplierOpening($s, $opening, $this->day(90));
            }
            $out[] = $s;
        }

        return $out;
    }

    private function treasuryEntries(): void
    {
        $t = app(TreasuryService::class);
        $rows = [
            ['CASH', 'opening', 2000000, 90, 'Solde d\'ouverture caisse'],
            ['BANK', 'opening', 15000000, 90, 'Solde d\'ouverture banque'],
            ['WAVE', 'opening', 500000, 90, 'Solde d\'ouverture Wave'],
            ['OM', 'opening', 300000, 90, 'Solde d\'ouverture Orange Money'],
            ['BANK', 'cash_in', 5000000, 80, 'Apport en capital'],
            ['CASH', 'cash_in', 150000, 45, 'Vente échantillons divers'],
            ['CASH', 'cash_out', 75000, 40, 'Avance sur salaire'],
            ['BANK', 'cash_in', 220000, 30, 'Remboursement assurance'],
            ['CASH', 'cash_out', 40000, 20, 'Fournitures de bureau'],
            ['BANK', 'cash_out', 35000, 10, 'Frais bancaires'],
        ];
        foreach ($rows as [$code, $kind, $amount, $d, $desc]) {
            $t->entry($this->acc[$code], $kind, $amount, $this->day($d), $desc);
        }
    }

    private function openingStock(array $products): void
    {
        $items = [];
        foreach ($products as $i => $p) {
            $items[] = ['product_id' => $p->id, 'batch_number' => 'LOT-OUV-'.str_pad((string) ($i + 1), 2, '0', STR_PAD_LEFT),
                'quantity' => 150, 'unit_cost' => $p->purchase_price, 'expiry_date' => today()->addMonths(6 + $i * 2)->toDateString()];
        }
        app(StockAdjustmentService::class)->opening($this->day(90), 'Stock d\'ouverture (test)', $items);
    }

    /** @return array<int, PurchaseInvoice> */
    private function purchases(array $products, array $suppliers): array
    {
        $svc = app(PurchaseService::class);
        $out = [];
        for ($i = 0; $i < 10; $i++) {
            $supplier = $suppliers[$i < 4 ? 0 : $i % 3];  // most stock comes from the factory
            $items = [];
            foreach ([$i, ($i + 3) % 10] as $k => $pi) {
                $p = $products[$pi];
                $items[] = ['product_id' => $p->id, 'quantity' => 100 + $k * 50, 'unit_cost' => $p->purchase_price,
                    'batch_number' => sprintf('LOT-%s-%02d%s', today()->format('ym'), $i + 1, chr(65 + $k)),
                    'manufacture_date' => today()->subMonths(2)->toDateString(),
                    'expiry_date' => today()->addMonths(18 + $i)->toDateString()];
            }
            $draft = $svc->saveDraft([
                'supplier_id' => $supplier->id, 'date' => $this->day(75 - $i * 3), 'supplier_invoice_number' => 'FAB-2026-'.(301 + $i),
                'discount' => $i % 4 === 0 ? 10000 : 0, 'notes' => null, 'items' => $items,
            ]);
            // 0: unpaid, 1: half paid by bank, 2: fully paid by bank
            $payment = match ($i % 3) {
                1 => ['amount' => Money::round(Money::mul($draft->grand_total, '0.5')), 'payment_method_id' => $this->pm['TRANSFER'], 'treasury_account_id' => $this->acc['BANK']],
                2 => ['amount' => $draft->grand_total, 'payment_method_id' => $this->pm['TRANSFER'], 'treasury_account_id' => $this->acc['BANK']],
                default => null,
            };
            $out[] = $svc->post($draft, $payment);
        }

        return $out;
    }

    /** @return array<int, Invoice> */
    private function invoices(array $products, array $customers): array
    {
        $svc = app(SalesInvoiceService::class);
        $sellers = DB::table('users')->whereIn('username', ['vendeur1', 'vendeur2', 'vendeur3', 'vendeur4'])->pluck('id')->all();
        $out = [];
        for ($i = 0; $i < 10; $i++) {
            $c = $customers[$i];
            $bulk = $c->price_tier === 'wholesale';
            $items = [];
            foreach ([$i, ($i + 2) % 10, ($i + 5) % 10] as $k => $pi) {
                $p = $products[$pi];
                $qty = ($bulk ? 30 : 6) + $k * 2;
                $price = $bulk ? $p->wholesale_price : $p->selling_price;
                $items[] = ['product_id' => $p->id, 'quantity' => $qty, 'unit_price' => $price,
                    'discount_amount' => $k === 0 && $i % 3 === 0 ? round($qty * $price * 0.05) : 0];
            }
            $total = '0';
            foreach ($items as $it) {
                $total = Money::add($total, Money::mul($it['quantity'], $it['unit_price']));
            }
            // payment scenarios: cash full / wave partial / credit
            $estimate = Money::mul($total, '1.18');
            $payments = match ($i % 3) {
                0 => [],
                1 => [['amount' => Money::round(Money::mul($estimate, '0.4')), 'payment_method_id' => $this->pm['WAVE'], 'treasury_account_id' => $this->acc['WAVE']]],
                default => null,
            };
            $data = [
                'customer_id' => $c->id, 'date' => $this->day(55 - $i * 4), 'order_reference' => 'Commande '.(1001 + $i),
                'salesperson_id' => $sellers[$i % count($sellers)] ?? null, 'invoice_discount' => $bulk ? 5000 : 0,
                'notes' => null, 'items' => $items,
            ];
            $draft = $svc->saveDraft($data);
            if ($payments === null) {   // fully paid in cash
                $payments = [['amount' => $draft->grand_total, 'payment_method_id' => $this->pm['CASH'], 'treasury_account_id' => $this->acc['CASH']]];
            }
            $out[] = $svc->post($draft, $payments);
        }

        return $out;
    }

    private function collections(array $customers): void
    {
        $ledger = app(LedgerService::class);
        $receipts = app(ReceiptService::class);
        $methods = [['CASH', 'CASH'], ['TRANSFER', 'BANK'], ['WAVE', 'WAVE'], ['OM', 'OM'], ['CHEQUE', 'BANK']];
        $n = 0;
        foreach (array_merge($customers, $customers) as $k => $c) {
            if ($n >= 10) {
                break;
            }
            $balance = $ledger->customerBalance($c->id);
            if (Money::cmp($balance, 1000) <= 0) {
                continue;
            }
            [$m, $a] = $methods[$n % 5];
            $receipts->record([
                'type' => 'collection', 'customer_id' => $c->id, 'date' => $this->day(max(1, 18 - $n)),
                'amount' => Money::round(Money::mul($balance, $k < 10 ? '0.5' : '0.3')),
                'payment_method_id' => $this->pm[$m], 'treasury_account_id' => $this->acc[$a],
                'reference' => $m === 'CHEQUE' ? 'CHQ-'.(552100 + $n) : null, 'auto_allocate' => true,
                'description' => __('Payment received'),
            ], 'test-col-'.$n);
            $n++;
        }
    }

    private function supplierPayments(array $suppliers): void
    {
        $ledger = app(LedgerService::class);
        $receipts = app(ReceiptService::class);
        $n = 0;
        foreach (array_merge($suppliers, $suppliers, $suppliers) as $s) {
            if ($n >= 10) {
                break;
            }
            $balance = $ledger->supplierBalance($s->id);
            if (Money::cmp($balance, 1000) <= 0) {
                continue;
            }
            $receipts->record([
                'type' => 'supplier_payment', 'supplier_id' => $s->id, 'date' => $this->day(max(1, 25 - $n * 2)),
                'amount' => Money::round(Money::mul($balance, '0.25')),
                'payment_method_id' => $this->pm['TRANSFER'], 'treasury_account_id' => $this->acc['BANK'],
                'reference' => 'VIR-FRN-'.(800 + $n), 'auto_allocate' => true,
            ], 'test-pay-'.$n);
            $n++;
        }
    }

    private function salesReturns(array $invoices): void
    {
        $svc = app(ReturnService::class);
        $reasons = DB::table('return_reasons')->orderBy('id')->pluck('id')->all();
        foreach ($invoices as $i => $inv) {
            $item = $inv->items()->orderBy('id')->first();
            $svc->salesReturn([
                'invoice_id' => $inv->id, 'date' => $this->day(max(1, 50 - $i * 4)), 'return_reason_id' => $reasons[$i % count($reasons)],
                'notes' => 'Retour test', 'refund_amount' => 0,
                'items' => [['invoice_item_id' => $item->id, 'quantity' => 2, 'condition' => $i % 4 === 1 ? 'damaged' : 'resaleable']],
            ], 'test-sr-'.$i);
        }
    }

    private function purchaseReturns(array $purchases): void
    {
        $svc = app(ReturnService::class);
        $reasons = DB::table('return_reasons')->orderBy('id')->pluck('id')->all();
        foreach ($purchases as $i => $pur) {
            $item = $pur->items()->orderBy('id')->first();
            $svc->purchaseReturn([
                'purchase_invoice_id' => $pur->id, 'date' => $this->day(70 - $i * 3), 'return_reason_id' => $reasons[$i % count($reasons)],
                'notes' => 'Retour fournisseur test', 'refund_amount' => 0,
                'items' => [['purchase_invoice_item_id' => $item->id, 'quantity' => 5]],
            ], 'test-pr-'.$i);
        }
    }

    private function expenses(array $suppliers): void
    {
        $svc = app(ExpenseService::class);
        $sub = DB::table('expense_subcategories')->get(['id', 'expense_category_id', 'name_en'])->keyBy('name_en');
        // subcategory | description | amount HT | vat | method | days ago | payee
        $rows = [
            ['Rent', 'Loyer bureau & dépôt - mois courant', 450000, 0, 'TRANSFER', 60, 'SCI Almadies'],
            ['Salaries', 'Salaires équipe commerciale', 1200000, 0, 'TRANSFER', 58, null],
            ['Electricity', 'Facture SENELEC', 85000, 15300, 'CASH', 50, 'SENELEC'],
            ['Internet', 'Abonnement fibre Orange', 30000, 5400, 'OM', 45, 'Sonatel'],
            ['Customs clearance', 'Dédouanement conteneur Égypte', 650000, 0, 'TRANSFER', 70, 'Africa Logistics Transit'],
            ['Delivery services', 'Livraisons pharmacies Dakar', 45000, 0, 'CASH', 35, null],
            ['Advertising campaigns', 'Campagne Facebook / Instagram', 150000, 27000, 'WAVE', 28, 'Meta'],
            ['Hosting', 'Hébergement site web', 60000, 10800, 'TRANSFER', 22, null],
            ['Internal transportation', 'Taxi visites pharmacies', 25000, 0, 'CASH', 12, null],
            ['Business trips', 'Mission commerciale Thiès / Touba', 120000, 0, 'CASH', 6, null],
        ];
        foreach ($rows as $i => [$subName, $desc, $amount, $vat, $method, $d, $payee]) {
            $s = $sub[$subName];
            $accCode = match ($method) { 'TRANSFER' => 'BANK', default => $method };
            $draft = $svc->saveDraft([
                'date' => $this->day($d), 'expense_category_id' => $s->expense_category_id, 'expense_subcategory_id' => $s->id,
                'description' => $desc, 'amount' => $amount, 'vat_amount' => $vat,
                'payment_method_id' => $this->pm[$method], 'treasury_account_id' => $this->acc[$accCode],
                'supplier_id' => $subName === 'Customs clearance' ? $suppliers[5]->id : null, 'payee' => $payee, 'notes' => null,
            ]);
            if ($i < 9) {      // keep one as a draft
                $svc->post($draft);
            }
        }
    }

    private function stockAdjustments(): void
    {
        $svc = app(StockAdjustmentService::class);
        $reasons = DB::table('adjustment_reasons')->pluck('id', 'name_en');
        $keys = ['Physical count', 'Breakage', 'Expired', 'Samples / Bonus', 'Loss / Theft', 'Correction'];
        $batches = ProductBatch::query()->where('batch_number', 'like', 'LOT-OUV-%')->orderBy('id')->get();
        foreach ($batches->take(10) as $i => $b) {
            $b->refresh();
            $key = $keys[$i % count($keys)];
            $diff = $key === 'Physical count' || $key === 'Correction' ? ($i % 2 ? 3 : -2) : -($i % 3 + 1);
            $new = max(0, (float) $b->qty_on_hand + $diff);
            $svc->adjust($this->day(max(1, 15 - $i)), $reasons[$key], 'Ajustement test : '.$key, [['product_batch_id' => $b->id, 'new_qty' => $new]]);
        }
    }

    private function transfers(): void
    {
        $t = app(TreasuryService::class);
        $rows = [
            ['CASH', 'BANK', 500000, 52, 'Versement espèces en banque'], ['WAVE', 'BANK', 300000, 48, 'Transfert Wave vers banque'],
            ['BANK', 'CASH', 200000, 44, 'Retrait pour caisse'], ['OM', 'BANK', 100000, 40, 'Transfert Orange Money'],
            ['CASH', 'BANK', 400000, 33, 'Versement espèces en banque'], ['BANK', 'WAVE', 50000, 29, 'Alimentation Wave'],
            ['CASH', 'OM', 30000, 21, 'Alimentation Orange Money'], ['WAVE', 'CASH', 80000, 14, 'Retrait Wave'],
            ['CASH', 'BANK', 350000, 7, 'Versement espèces en banque'], ['BANK', 'CASH', 150000, 3, 'Retrait pour caisse'],
        ];
        foreach ($rows as [$from, $to, $amount, $d, $notes]) {
            $t->transfer($this->acc[$from], $this->acc[$to], $amount, $this->day($d), $notes);
        }
    }

    private function ledgerAdjustments(array $customers, array $suppliers): void
    {
        $svc = app(PartyService::class);
        $rows = [
            ['customer', $customers[0]->id, 'credit', 15000, 'Remise commerciale fin de mois'],
            ['customer', $customers[1]->id, 'debit', 5000, 'Frais de livraison refacturés'],
            ['customer', $customers[3]->id, 'credit', 50000, 'Bonus volume trimestriel'],
            ['customer', $customers[4]->id, 'credit', 20000, 'Écart de prix corrigé'],
            ['customer', $customers[6]->id, 'debit', 3500, 'Frais chèque impayé'],
            ['customer', $customers[8]->id, 'credit', 25000, 'Avoir promotionnel'],
            ['supplier', $suppliers[0]->id, 'debit', 100000, 'Remise fournisseur sur volume'],
            ['supplier', $suppliers[1]->id, 'credit', 12000, 'Frais d\'emballage supplémentaires'],
            ['supplier', $suppliers[2]->id, 'debit', 8000, 'Produits manquants à la livraison'],
            ['supplier', $suppliers[4]->id, 'debit', 20000, 'Correction de facture'],
        ];
        foreach ($rows as $i => [$type, $id, $dir, $amount, $reason]) {
            $svc->adjust($type, $id, $dir, $amount, $this->day(max(1, 9 - $i)), $reason);
        }
    }
}
