# Table System Audit — Bank Master Table

## Current Implementation Status

### ✅ Implemented on Bank Master
- Global search (via useCimhTable)
- Status filter (active/inactive/all)
- Bank Name text filter
- Applied filters chips with remove buttons
- Column show/hide menu
- Column sorting (ASC/DESC via header dropdown)
- Pagination (TablePagination)
- Loading indicators (CimhTableLoading)
- Empty states (CimhTableEmpty)
- Error states with retry
- Responsive layout
- Row actions (edit, delete)
- Bulk selection + bulk actions
- URL-driven table state (search, sort, status, bankName, page, perPage)
- Table header dropdown (ASC, DESC, HIDE, FIX)
- Fixed column (sticky left on horizontal scroll)
- Virtual scrolling (infinite scroll mode)
- Cursor-based pagination (server mode)

### 🔲 Not Yet Implemented on Bank Master
- Multi-select filters
- Date range filters (created/modified date)
- Numeric range filters (bankID range)
- Relationship-based filters (modifiedBy user)
- Multiple column sorting
- Column visibility persisted to URL
- Filter panel/drawer (currently using VMenu)

### Implementation Plan for Remaining Filters

#### 1. Multi-Select Status Filter
- Change status filter from single-select to multi-select
- Allow selecting multiple statuses simultaneously
- Update URL: `?status=1,0` (comma-separated)

#### 2. Date Range Filter
- Add created date range (from/to)
- Add modified date range (from/to)
- Use Vuetify date pickers
- Update URL: `?createdFrom=2026-01-01&createdTo=2026-12-31`

#### 3. Relationship-Based Filter (Modified By)
- Dropdown of users who have modified bank records
- Multi-select support
- Update URL: `?modifiedBy=1,2,3`

#### 4. Column Visibility in URL
- Persist hidden columns to URL
- Update URL: `?hidden=bankID,status`

#### 5. Filter Panel
- Replace VMenu with a filter drawer/panel
- Group filters logically
- Show active filter count badge

### Backend Changes Needed
- Add date range filters to BankMasterController
- Add modifiedBy filter to BankMasterController
- Support comma-separated multi-select values
- Add user list endpoint for relationship filter dropdown

### Frontend Changes Needed
- Add multi-select component (VSelect with multiple)
- Add date range pickers (VDatePicker or flatpickr)
- Add user select dropdown
- Update applied filters chips for multi-select
- Update URL sync for new filter params

### Files to Modify
- `app/Http/Controllers/Api/BankMasterController.php` — Add date range and modifiedBy filters
- `resources/js/pages/masters/bank.vue` — Add filter UI and URL sync
- `resources/js/composables/useCimhTable.js` — Already supports filters via serverParams

### Priority
1. Multi-select status filter (easy, high value)
2. Date range filter (medium, high value)
3. Relationship filter (medium, medium value)
4. Column visibility in URL (easy, medium value)