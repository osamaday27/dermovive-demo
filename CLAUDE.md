# Project Rules & Context - Dermovive ERP

## 1. Tech Stack & Environment
- **Framework:** Laravel 12 + Livewire 3 + Alpine.js.
- **Styling:** Tailwind CSS v4 (`@tailwindcss/vite`) using custom utility classes in `resources/css/app.css` (`.card`, `.btn`, `.btn-primary`, `.tbl`, `.badge`, `.input`).
- **Database:** MySQL (Local / Offline-first environment via XAMPP).
- **Offline Constraint:** NEVER add external CDN links (Google Fonts, unpkg, jsdelivr). All assets must remain local.

## 2. Localization & UI Standards
- **Languages:** The system supports **Arabic (RTL), French, and English (LTR)**. Always use translation helpers `__()`, never hardcode UI text.
- **Design System:** Follow the strict 60-30-10 color palette defined in `app.css` (`#F8FAFC` page, `#FFFFFF` surface, `#0F172A` ink, `#2563EB` accent).
- **Typography:** Use `Readex Pro` for Arabic and `Geist` for English/numbers. Always apply `.num` or `tabular-nums` on financial figures and table numbers.

## 3. Core Business Logic
- **Priority Modules:** Invoices & Receipts (print & PDF/online share), Customer Account Statements, Inventory/Stock movements, and Expenses.
- **Taxes:** Default VAT rate is **18%**.
- **Expense Categories:** Fixed, Logistics, Marketing & Systems, Internal Transport.
- **Data Integrity:** Always wrap invoice creation, payments, and stock deductions inside `DB::transaction()` with proper locking.

## 4. Coding & Safety Rules (Strict)
- **Database Safety:** NEVER modify existing executed migrations; always create a new migration for schema updates.
- **File Protection:** NEVER read, edit, or expose `.env` files.
- **Security:** Always check user authorization (Policies/Gates) to prevent IDOR on invoices and customer records.
- **Conciseness:** Only modify the specific functions/files requested. Do not rewrite entire files unless necessary.
