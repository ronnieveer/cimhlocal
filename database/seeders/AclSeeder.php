<?php

namespace Database\Seeders;

use App\Models\Form;
use App\Models\FormButtonAllocation;
use App\Models\Menu;
use App\Models\Role;
use App\Models\RoleAllocation;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Seeds the sidebar structure (mirror of resources/js/navigation/vertical)
 * into menu_master + form_master + form_button_allocation, and grants every
 * form's 5 buttons to the default (Admin) role - the same behavior as
 * chaitanya's FormMasterModel::FormMasterAdd (auto allocation + auto grant).
 */
class AclSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Each leaf becomes a menu child + a form (formName = hrefAction = the
     * Vue route name used as the CASL subject). Groups become parent menus.
     *
     * Mirrors the full template navigation (resources/js/navigation/vertical)
     * so the /myapp sidebar shows every feature. Leaf extras supported:
     *   - hrefAction = 'http(s)://...'  -> external link
     *   - hrefAction = '/path'          -> router path link (not a route name)
     *   - no hrefAction                 -> inert demo link (nav levels)
     */
    private array $tree = [
        [
            'menuName' => 'Dashboards',
            'iconClass' => 'tabler-smart-home',
            'children' => [
                ['menuName' => 'Analytics', 'hrefAction' => 'dashboards-analytics'],
                ['menuName' => 'CRM', 'hrefAction' => 'dashboards-crm'],
                ['menuName' => 'Ecommerce', 'hrefAction' => 'dashboards-ecommerce'],
                ['menuName' => 'Academy', 'hrefAction' => 'dashboards-academy'],
                ['menuName' => 'Logistics', 'hrefAction' => 'dashboards-logistics'],
            ],
        ],
        [
            'menuName' => 'Front Pages',
            'iconClass' => 'tabler-files',
            'children' => [
                ['menuName' => 'Landing', 'hrefAction' => 'front-pages-landing-page'],
                ['menuName' => 'Pricing', 'hrefAction' => 'front-pages-pricing'],
                ['menuName' => 'Payment', 'hrefAction' => 'front-pages-payment'],
                ['menuName' => 'Checkout', 'hrefAction' => 'front-pages-checkout'],
                ['menuName' => 'Help Center', 'hrefAction' => 'front-pages-help-center'],
            ],
        ],
        [
            'menuName' => 'Apps & Pages',
            'iconClass' => 'tabler-layout-grid',
            'children' => [
                [
                    'menuName' => 'Ecommerce',
                    'iconClass' => 'tabler-shopping-cart',
                    'children' => [
                        ['menuName' => 'Dashboard', 'hrefAction' => 'apps-ecommerce-dashboard'],
                        ['menuName' => 'Product List', 'hrefAction' => 'apps-ecommerce-product-list'],
                        ['menuName' => 'Product Add', 'hrefAction' => 'apps-ecommerce-product-add'],
                        ['menuName' => 'Product Category', 'hrefAction' => 'apps-ecommerce-product-category-list'],
                        ['menuName' => 'Order List', 'hrefAction' => 'apps-ecommerce-order-list'],
                        ['menuName' => 'Order Details', 'hrefAction' => 'apps-ecommerce-order-details-id'],
                        ['menuName' => 'Customer List', 'hrefAction' => 'apps-ecommerce-customer-list'],
                        ['menuName' => 'Customer Details', 'hrefAction' => 'apps-ecommerce-customer-details-id'],
                        ['menuName' => 'Manage Review', 'hrefAction' => 'apps-ecommerce-manage-review'],
                        ['menuName' => 'Referrals', 'hrefAction' => 'apps-ecommerce-referrals'],
                        ['menuName' => 'Settings', 'hrefAction' => 'apps-ecommerce-settings'],
                    ],
                ],
                [
                    'menuName' => 'Academy',
                    'iconClass' => 'tabler-school',
                    'children' => [
                        ['menuName' => 'Dashboard', 'hrefAction' => 'apps-academy-dashboard'],
                        ['menuName' => 'My Course', 'hrefAction' => 'apps-academy-my-course'],
                        ['menuName' => 'Course Details', 'hrefAction' => 'apps-academy-course-details'],
                    ],
                ],
                [
                    'menuName' => 'Logistics',
                    'iconClass' => 'tabler-truck',
                    'children' => [
                        ['menuName' => 'Dashboard', 'hrefAction' => 'apps-logistics-dashboard'],
                        ['menuName' => 'Fleet', 'hrefAction' => 'apps-logistics-fleet'],
                    ],
                ],
                ['menuName' => 'Email', 'iconClass' => 'tabler-mail', 'hrefAction' => 'apps-email'],
                ['menuName' => 'Chat', 'iconClass' => 'tabler-message-circle-2', 'hrefAction' => 'apps-chat'],
                ['menuName' => 'Calendar', 'iconClass' => 'tabler-calendar', 'hrefAction' => 'apps-calendar'],
                ['menuName' => 'Kanban', 'iconClass' => 'tabler-layout-kanban', 'hrefAction' => 'apps-kanban'],
                [
                    'menuName' => 'Invoice',
                    'iconClass' => 'tabler-file-invoice',
                    'children' => [
                        ['menuName' => 'List', 'hrefAction' => 'apps-invoice-list'],
                        ['menuName' => 'Preview', 'hrefAction' => 'apps-invoice-preview-id'],
                        ['menuName' => 'Edit', 'hrefAction' => 'apps-invoice-edit-id'],
                        ['menuName' => 'Add', 'hrefAction' => 'apps-invoice-add'],
                    ],
                ],
                [
                    'menuName' => 'User',
                    'iconClass' => 'tabler-user',
                    'children' => [
                        ['menuName' => 'List', 'hrefAction' => 'apps-user-list'],
                        ['menuName' => 'View', 'hrefAction' => 'apps-user-view-id'],
                    ],
                ],
                [
                    'menuName' => 'Roles & Permissions',
                    'iconClass' => 'tabler-lock',
                    'children' => [
                        ['menuName' => 'Roles', 'hrefAction' => 'apps-roles'],
                        ['menuName' => 'Permissions', 'hrefAction' => 'apps-permissions'],
                    ],
                ],
                [
                    'menuName' => 'Pages',
                    'iconClass' => 'tabler-file',
                    'children' => [
                        ['menuName' => 'User Profile', 'hrefAction' => 'pages-user-profile-tab'],
                        ['menuName' => 'Account Settings', 'hrefAction' => 'pages-account-settings-tab'],
                        ['menuName' => 'Pricing', 'hrefAction' => 'pages-pricing'],
                        ['menuName' => 'FAQ', 'hrefAction' => 'pages-faq'],
                    ],
                ],
                [
                    'menuName' => 'Authentication',
                    'iconClass' => 'tabler-shield-lock',
                    'children' => [
                        ['menuName' => 'Login V1', 'hrefAction' => 'pages-authentication-login-v1'],
                        ['menuName' => 'Login V2', 'hrefAction' => 'pages-authentication-login-v2'],
                        ['menuName' => 'Register V1', 'hrefAction' => 'pages-authentication-register-v1'],
                        ['menuName' => 'Register V2', 'hrefAction' => 'pages-authentication-register-v2'],
                        ['menuName' => 'Register Multi-Steps', 'hrefAction' => 'pages-authentication-register-multi-steps'],
                        ['menuName' => 'Verify Email V1', 'hrefAction' => 'pages-authentication-verify-email-v1'],
                        ['menuName' => 'Verify Email V2', 'hrefAction' => 'pages-authentication-verify-email-v2'],
                        ['menuName' => 'Forgot Password V1', 'hrefAction' => 'pages-authentication-forgot-password-v1'],
                        ['menuName' => 'Forgot Password V2', 'hrefAction' => 'pages-authentication-forgot-password-v2'],
                        ['menuName' => 'Reset Password V1', 'hrefAction' => 'pages-authentication-reset-password-v1'],
                        ['menuName' => 'Reset Password V2', 'hrefAction' => 'pages-authentication-reset-password-v2'],
                        ['menuName' => 'Two Steps V1', 'hrefAction' => 'pages-authentication-two-steps-v1'],
                        ['menuName' => 'Two Steps V2', 'hrefAction' => 'pages-authentication-two-steps-v2'],
                    ],
                ],
                [
                    'menuName' => 'Wizard Examples',
                    'iconClass' => 'tabler-dots',
                    'children' => [
                        ['menuName' => 'Checkout', 'hrefAction' => 'wizard-examples-checkout'],
                        ['menuName' => 'Property Listing', 'hrefAction' => 'wizard-examples-property-listing'],
                        ['menuName' => 'Create Deal', 'hrefAction' => 'wizard-examples-create-deal'],
                    ],
                ],
                ['menuName' => 'Dialog Examples', 'iconClass' => 'tabler-square', 'hrefAction' => 'pages-dialog-examples'],
            ],
        ],
        [
            'menuName' => 'Access Control',
            'iconClass' => 'tabler-shield-lock',
            'children' => [
                ['menuName' => 'Roles', 'hrefAction' => 'acl-roles'],
                ['menuName' => 'Users', 'hrefAction' => 'acl-users'],
                ['menuName' => 'Menus', 'hrefAction' => 'acl-menus'],
                ['menuName' => 'Forms', 'hrefAction' => 'acl-forms'],
                ['menuName' => 'Buttons', 'hrefAction' => 'acl-buttons'],
                ['menuName' => 'Access Control Demo', 'hrefAction' => 'access-control'],
            ],
        ],
        [
            'menuName' => 'Pages',
            'iconClass' => 'tabler-file',
            'children' => [
                ['menuName' => 'User Profile', 'hrefAction' => 'pages-user-profile-tab'],
                ['menuName' => 'Account Settings', 'hrefAction' => 'pages-account-settings-tab'],
                ['menuName' => 'Pricing', 'hrefAction' => 'pages-pricing'],
                ['menuName' => 'FAQ', 'hrefAction' => 'pages-faq'],
                [
                    'menuName' => 'Miscellaneous',
                    'iconClass' => 'tabler-menu-2',
                    'children' => [
                        ['menuName' => 'Coming Soon', 'hrefAction' => 'pages-misc-coming-soon'],
                        ['menuName' => 'Under Maintenance', 'hrefAction' => 'pages-misc-under-maintenance'],
                        ['menuName' => 'Not Found', 'hrefAction' => '/pages/misc/not-found'],
                        ['menuName' => 'Not Authorized', 'hrefAction' => '/pages/misc/not-authorized'],
                    ],
                ],
            ],
        ],
        [
            'menuName' => 'UI Elements',
            'iconClass' => 'tabler-atom',
            'children' => [
                ['menuName' => 'Typography', 'iconClass' => 'tabler-typography', 'hrefAction' => 'pages-typography'],
                ['menuName' => 'Icons', 'iconClass' => 'tabler-brand-tabler', 'hrefAction' => 'pages-icons'],
                [
                    'menuName' => 'Cards',
                    'iconClass' => 'tabler-id',
                    'children' => [
                        ['menuName' => 'Basic', 'hrefAction' => 'pages-cards-card-basic'],
                        ['menuName' => 'Advance', 'hrefAction' => 'pages-cards-card-advance'],
                        ['menuName' => 'Statistics', 'hrefAction' => 'pages-cards-card-statistics'],
                        ['menuName' => 'Widgets', 'hrefAction' => 'pages-cards-card-widgets'],
                        ['menuName' => 'Actions', 'hrefAction' => 'pages-cards-card-actions'],
                    ],
                ],
                [
                    'menuName' => 'Components',
                    'iconClass' => 'tabler-atom',
                    'children' => [
                        ['menuName' => 'Alert', 'hrefAction' => 'components-alert'],
                        ['menuName' => 'Avatar', 'hrefAction' => 'components-avatar'],
                        ['menuName' => 'Badge', 'hrefAction' => 'components-badge'],
                        ['menuName' => 'Button', 'hrefAction' => 'components-button'],
                        ['menuName' => 'Chip', 'hrefAction' => 'components-chip'],
                        ['menuName' => 'Dialog', 'hrefAction' => 'components-dialog'],
                        ['menuName' => 'Expansion Panel', 'hrefAction' => 'components-expansion-panel'],
                        ['menuName' => 'List', 'hrefAction' => 'components-list'],
                        ['menuName' => 'Menu', 'hrefAction' => 'components-menu'],
                        ['menuName' => 'Pagination', 'hrefAction' => 'components-pagination'],
                        ['menuName' => 'Progress Circular', 'hrefAction' => 'components-progress-circular'],
                        ['menuName' => 'Progress Linear', 'hrefAction' => 'components-progress-linear'],
                        ['menuName' => 'Snackbar', 'hrefAction' => 'components-snackbar'],
                        ['menuName' => 'Tabs', 'hrefAction' => 'components-tabs'],
                        ['menuName' => 'Timeline', 'hrefAction' => 'components-timeline'],
                        ['menuName' => 'Tooltip', 'hrefAction' => 'components-tooltip'],
                    ],
                ],
                [
                    'menuName' => 'Extensions',
                    'iconClass' => 'tabler-box',
                    'children' => [
                        ['menuName' => 'Tour', 'hrefAction' => 'extensions-tour'],
                        ['menuName' => 'Swiper', 'hrefAction' => 'extensions-swiper'],
                    ],
                ],
            ],
        ],
        [
            'menuName' => 'Forms & Tables',
            'iconClass' => 'tabler-checkbox',
            'children' => [
                [
                    'menuName' => 'Form Elements',
                    'iconClass' => 'tabler-checkbox',
                    'children' => [
                        ['menuName' => 'Autocomplete', 'hrefAction' => 'forms-autocomplete'],
                        ['menuName' => 'Checkbox', 'hrefAction' => 'forms-checkbox'],
                        ['menuName' => 'Combobox', 'hrefAction' => 'forms-combobox'],
                        ['menuName' => 'Date Time Picker', 'hrefAction' => 'forms-date-time-picker'],
                        ['menuName' => 'Editors', 'hrefAction' => 'forms-editors'],
                        ['menuName' => 'File Input', 'hrefAction' => 'forms-file-input'],
                        ['menuName' => 'Radio', 'hrefAction' => 'forms-radio'],
                        ['menuName' => 'Custom Input', 'hrefAction' => 'forms-custom-input'],
                        ['menuName' => 'Range Slider', 'hrefAction' => 'forms-range-slider'],
                        ['menuName' => 'Rating', 'hrefAction' => 'forms-rating'],
                        ['menuName' => 'Select', 'hrefAction' => 'forms-select'],
                        ['menuName' => 'Slider', 'hrefAction' => 'forms-slider'],
                        ['menuName' => 'Switch', 'hrefAction' => 'forms-switch'],
                        ['menuName' => 'Textarea', 'hrefAction' => 'forms-textarea'],
                        ['menuName' => 'Textfield', 'hrefAction' => 'forms-textfield'],
                    ],
                ],
                ['menuName' => 'Form Layouts', 'iconClass' => 'tabler-layout', 'hrefAction' => 'forms-form-layouts'],
                [
                    'menuName' => 'Form Wizard',
                    'iconClass' => 'tabler-git-merge',
                    'children' => [
                        ['menuName' => 'Numbered', 'hrefAction' => 'forms-form-wizard-numbered'],
                        ['menuName' => 'Icons', 'hrefAction' => 'forms-form-wizard-icons'],
                    ],
                ],
                ['menuName' => 'Form Validation', 'iconClass' => 'tabler-checkup-list', 'hrefAction' => 'forms-form-validation'],
                [
                    'menuName' => 'Tables',
                    'iconClass' => 'tabler-table',
                    'children' => [
                        ['menuName' => 'Simple Table', 'hrefAction' => 'tables-simple-table'],
                        ['menuName' => 'Data Table', 'hrefAction' => 'tables-data-table'],
                    ],
                ],
            ],
        ],
        [
            'menuName' => 'Charts',
            'iconClass' => 'tabler-chart-donut-2',
            'children' => [
                ['menuName' => 'Apex Chart', 'hrefAction' => 'charts-apex-chart'],
                ['menuName' => 'Chartjs', 'hrefAction' => 'charts-chartjs'],
            ],
        ],
        [
            'menuName' => 'Office',
            'iconClass' => 'tabler-building',
            'children' => [
                ['menuName' => 'Payment / Receive Voucher', 'hrefAction' => 'office-payment-receive'],
                ['menuName' => 'Vehicle Voucher', 'hrefAction' => 'office-vehicle-voucher'],
                ['menuName' => 'Travelling Bill Form', 'hrefAction' => 'office-travelling-bill'],
                ['menuName' => 'Cash Denomination - Office', 'hrefAction' => 'office-cash-denomination'],
            ],
        ],
        [
            'menuName' => 'Masters',
            'iconClass' => 'tabler-map-pin',
            'children' => [
                ['menuName' => 'Center Master', 'hrefAction' => 'masters-center'],
            ],
        ],
        [
            'menuName' => 'Patient Management',
            'iconClass' => 'tabler-users',
            'children' => [
                ['menuName' => 'Patient Details', 'hrefAction' => 'patients-details'],
            ],
        ],
        [
            'menuName' => 'Others',
            'iconClass' => 'tabler-menu-2',
            'children' => [
                [
                    'menuName' => 'Nav Levels',
                    'iconClass' => 'tabler-menu-2',
                    'children' => [
                        ['menuName' => 'Level 2.1'],
                        [
                            'menuName' => 'Level 2.2',
                            'children' => [
                                ['menuName' => 'Level 3.1'],
                                ['menuName' => 'Level 3.2'],
                            ],
                        ],
                    ],
                ],
                ['menuName' => 'Raise Support', 'iconClass' => 'tabler-headphones', 'hrefAction' => 'https://pixinvent.ticksy.com/'],
                ['menuName' => 'Documentation', 'iconClass' => 'tabler-file-text', 'hrefAction' => 'https://demos.pixinvent.com/vuexy-vuejs-admin-template/documentation/guide/laravel-integration/folder-structure.html'],
            ],
        ],
    ];

    public function run(): void
    {
        $defaultRole = Role::query()->where('ISDefault', 'Y')->firstOrFail();
        $doctorRole = Role::query()->where('userRoleName', 'Doctor')->first();

        DB::transaction(function () use ($defaultRole, $doctorRole) {
            $index = 1;

            foreach ($this->tree as $node) {
                $index = $this->insertNode($node, null, $defaultRole, $index);
            }

            if ($doctorRole !== null) {
                $index = 1;
                foreach ($this->tree as $node) {
                    $index = $this->insertNode($node, null, $doctorRole, $index);
                }
            }
        });
    }

    private function insertNode(array $node, ?int $parentMenuID, Role $defaultRole, int $index): int
    {
        $isGroup = isset($node['children']);

        // DB rule (menu_parent_href triggers): every CHILD row must carry a
        // non-empty route/action. Demo-tree nodes that are intentionally
        // inert (nested groups, nav levels) get a harmless router-path link
        // so they satisfy the rule without creating fake forms.
        $hrefAction = filled($node['hrefAction'] ?? null)
            ? $node['hrefAction']
            : ($parentMenuID !== null ? '/'.Str::slug($node['menuName']) : '');

        $menu = Menu::firstOrCreate(
            ['menuName' => $node['menuName'], 'parentMenuID' => $parentMenuID],
            [
                'iconClass' => $node['iconClass'] ?? null,
                'hrefAction' => $parentMenuID !== null ? $hrefAction : ($node['hrefAction'] ?? ''),
                'indexNo' => $index,
                'status' => 1,
            ],
        );

        if ($isGroup) {
            foreach ($node['children'] as $child) {
                $index = $this->insertNode($child, $menu->menuID, $defaultRole, $index + 1);
            }
        } elseif (! empty($node['hrefAction']) && ! str_starts_with($node['hrefAction'], 'http')) {
            $this->createFormWithAllocations($menu, $node['hrefAction'], $defaultRole);
        }

        return $index;
    }

    private function createFormWithAllocations(Menu $menu, string $hrefAction, Role $defaultRole): void
    {
        $form = Form::firstOrCreate(
            ['formName' => $hrefAction],
            ['menuID' => $menu->menuID, 'status' => 1],
        );

        foreach ([1, 2, 3, 4, 5] as $buttonId) {
            $allocation = FormButtonAllocation::firstOrCreate(
                ['formID' => $form->formID, 'formButtonID' => $buttonId],
                ['status' => 1],
            );

            RoleAllocation::firstOrCreate(
                ['userRoleID' => $defaultRole->userRoleID, 'formButtonAllocationID' => $allocation->formButtonAllocationID],
                ['status' => 1],
            );
        }
    }
}
