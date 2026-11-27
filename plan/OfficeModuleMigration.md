# Office module migration todo (chaitanya -> cimh)

Source menus: Payment / Receive Voucher, Vehicle Voucher, Travelling Bill Form, Cash Denomination - Office.

Completed:
- Added Office parent + child menus to cimh menu_master (AclSeeder).
- Created Vue route pages for all four office features under `resources/js/pages/office/`.
- Seeded ACL roles/forms/buttons for the four pages.

Remaining:
1. Implement backend (models, migrations, API controllers, requests, routes) for each Office feature.
2. Implement Vue CRUD/form screens using existing platform components.
3. Add reports (Office Expense Report, Office Salary Vouchers) and PDF/Excel export where needed.
4. Register controllers/routes and run migrations/seeds.
5. Run tests/lint/typecheck for each completed feature.
