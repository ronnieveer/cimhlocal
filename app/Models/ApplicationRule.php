<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A display-only rule shown by the reusable Rules button.
 *
 * Rules are never used for enforcement - they are help text an administrator
 * writes for a page/tab. What actually authorises access stays in the ACL tables
 * (form_master / form_button_allocation / user_role_details); see
 * PermissionService. formButtonID is only a trace back to the button that
 * surfaces the rule, never a permission of its own.
 */
class ApplicationRule extends Model
{
    use Auditable;

    public const STATUS_INACTIVE = 0;

    public const STATUS_ACTIVE = 1;

    public const STATUS_DELETED = 2;

    /** Mirrors application_rules.ruleTitle. */
    public const TITLE_MAX = 100;

    /** Mirrors application_rules.pageKey - also a CASL subject, so keep it tight. */
    public const PAGE_KEY_MAX = 100;

    /** Mirrors application_rules.tabKey. */
    public const TAB_KEY_MAX = 60;

    /** A rules document is help text, not a data field; keeps the modal responsive. */
    public const CONTENT_MAX = 20000;

    public const CREATED_AT = 'createdDateTime';

    public const UPDATED_AT = 'modifiedDateTime';

    protected $table = 'application_rules';

    protected $primaryKey = 'ruleID';

    protected $fillable = [
        'ruleTitle',
        'pageKey',
        'tabKey',
        'ruleContent',
        'formButtonID',
        'status',
        'createdUser',
        'createdDateTime',
        'modifiedUser',
        'modifiedDateTime',
    ];

    protected function casts(): array
    {
        return [
            'status' => 'integer',
            'formButtonID' => 'integer',
            'createdDateTime' => 'datetime',
            'modifiedDateTime' => 'datetime',
        ];
    }

    public function button(): BelongsTo
    {
        return $this->belongsTo(FormButton::class, 'formButtonID', 'formButtonID');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'createdUser', 'id');
    }

    public function modifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modifiedUser', 'id');
    }

    /**
     * Active rules addressed to a page, optionally narrowed to one tab.
     *
     * A rule saved against a tab is included only for that tab. A rule saved
     * against the page as a whole (tabKey NULL) is included for every tab, so a
     * page-wide note still reaches a tab-level Rules button.
     */
    public function scopeForPage($query, string $pageKey, ?string $tabKey = null)
    {
        return $query->where('pageKey', $pageKey)
            ->where('status', self::STATUS_ACTIVE)
            ->where(function ($q) use ($tabKey) {
                $q->whereNull('tabKey');

                if ($tabKey !== null && $tabKey !== '') {
                    $q->orWhere('tabKey', $tabKey);
                }
            })
            ->orderBy('ruleTitle')
            ->orderBy('ruleID');
    }
}
