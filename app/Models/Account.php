<?php

namespace App\Models;

use App\Models\Scopes\BranchScope;
use DomainException;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Account extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'name_ar',
        'name_en',
        'type',
        'sub_account_type',
        'account_detail',
        'nature',
        'parent_id',
        'level',
        'is_parent',
        'is_header',
        'is_system',
        'description',
        'is_active',
    ];

    protected $casts = [
        'is_parent' => 'boolean',
        'is_header' => 'boolean',
        'is_system' => 'boolean',
        'is_active' => 'boolean',
        'level' => 'integer',
    ];

    protected static function booted(): void
    {
        static::saving(function ($account) {
            // Prevent self-parenting
            if ($account->id && $account->parent_id && (int) $account->parent_id === (int) $account->id) {
                throw new DomainException('لا يمكن أن يكون الحساب أباً لنفسه.');
            }

            // Prevent circular parenting (making a child account the parent)
            if ($account->id && $account->parent_id) {
                if (in_array((int) $account->parent_id, $account->getAllDescendantIds(), true)) {
                    throw new DomainException('لا يمكن تعيين حساب فرعي كأب للحساب الحالي لمنع الحلقات الدائرية.');
                }
            }

            // Unify is_header and is_parent flags
            if ($account->isDirty('is_header') && !$account->isDirty('is_parent')) {
                $account->is_parent = (bool) $account->is_header;
            } elseif ($account->isDirty('is_parent') && !$account->isDirty('is_header')) {
                $account->is_header = (bool) $account->is_parent;
            } else {
                $isSummary = (bool) ($account->is_header || $account->is_parent);
                $account->is_header = $isSummary;
                $account->is_parent = $isSummary;
            }

            // Prevent clearing summary flags when account already has children
            if ($account->id && !$account->is_header && $account->children()->exists()) {
                throw new DomainException('لا يمكن تحويل حساب يحتوي على حسابات فرعية إلى حساب فرعي غير تجميعي.');
            }

            // Prevent marking an account with journal lines as a summary/header account
            if ($account->id && $account->is_header && Schema::hasTable('journal_lines') && $account->journalLines()->exists()) {
                throw new DomainException('لا يمكن تحويل حساب مرتبط بقيود يومية إلى حساب تجميعي.');
            }

            // Prevent structural moves or type/nature reclassification if account or any descendant has journal lines
            if ($account->id && $account->isDirty('parent_id') && $account->hasSubtreeJournalLines()) {
                throw new DomainException('لا يمكن نقل حساب مرتبط بقيود يومية أو تندرج تحته حسابات مرتبطة بقيود يومية إلى أب جديد.');
            }

            if ($account->id && ($account->isDirty('type') || $account->isDirty('nature')) && $account->hasSubtreeJournalLines()) {
                throw new DomainException('لا يمكن تغيير نوع أو طبيعة حساب مرتبط بقيود يومية أو تندرج تحته حسابات مرتبطة بقيود يومية.');
            }

            // Sync level and type with parent (5-level max hierarchy)
            if ($account->parent_id) {
                $parent = static::find($account->parent_id);
                if ($parent) {
                    if ($parent->level >= 5) {
                        throw new DomainException('الحد الأقصى لمستويات دليل الحسابات هو 5 مستويات.');
                    }
                    $account->level = $parent->level + 1;
                    $account->type = $parent->type;
                    if ($account->id && $account->isDirty('type') && $account->hasSubtreeJournalLines()) {
                        throw new DomainException('لا يمكن تغيير نوع حساب مرتبط بقيود يومية أو تندرج تحته حسابات مرتبطة بقيود يومية.');
                    }
                    if (Schema::hasTable('journal_lines') && $parent->journalLines()->exists()) {
                        throw new DomainException('لا يمكن إضافة حساب فرعي تحت حساب مرتبط بقيود يومية.');
                    }
                    if (! $account->id && $account->is_active && ! $parent->is_active) {
                        throw new DomainException('لا يمكن إنشاء حساب فرعي نشط تحت حساب أب معطل.');
                    }
                }
            } else {
                $account->level = 1;
            }

            // Ensure existing descendants do not exceed level 5 when reparenting
            if ($account->id && $account->isDirty('parent_id')) {
                $maxDepthOffset = $account->getMaxDescendantDepth();
                if (($account->level + $maxDepthOffset) > 5) {
                    throw new DomainException('لا يمكن نقل الحساب لأن أحد الأبناء سيتجاوز الحد الأقصى (5 مستويات).');
                }
            }

            // Sync name and name_ar if one is missing
            if (empty($account->name) && !empty($account->name_ar)) {
                $account->name = $account->name_ar;
            } elseif (empty($account->name_ar) && !empty($account->name)) {
                $account->name_ar = $account->name;
            }
        });

        static::saved(function ($account) {
            if ($account->parent_id) {
                $parent = static::find($account->parent_id);
                if ($parent && (!$parent->is_header || !$parent->is_parent)) {
                    $parent->update([
                        'is_header' => true,
                        'is_parent' => true,
                    ]);
                }
            }

            // Propagate level/type to children only when subtree has NO journal lines
            if ($account->wasChanged(['level', 'type'])) {
                $children = static::where('parent_id', $account->id)->get();
                if ($children->isNotEmpty()) {
                    if ($account->hasSubtreeJournalLines()) {
                        throw new DomainException('لا يمكن إعادة تصنيف أو تغيير مستوى حسابات فرعية مرتبطة بقيود يومية.');
                    }
                    foreach ($children as $child) {
                        $child->level = $account->level + 1;
                        $child->type = $account->type;
                        $child->save();
                    }
                }
            }
        });

        static::updating(function ($account) {
            // Prevent changing code of system accounts
            if ($account->is_system && $account->isDirty('code')) {
                throw new DomainException('لا يمكن تغيير كود الحساب النظامي الأساسي.');
            }

            if ($account->isDirty('is_active')) {
                if (! $account->is_active) {
                    $account->ensureCanDeactivate();
                } elseif ($account->parent_id) {
                    $parent = static::find($account->parent_id);
                    if ($parent && ! $parent->is_active) {
                        throw new DomainException('لا يمكن تفعيل حساب فرعي قبل تفعيل الحساب الأب الخاص به.');
                    }
                }
            }
        });

        static::deleting(function ($account) {
            // Prevent deleting system accounts
            if ($account->is_system) {
                throw new DomainException('لا يمكن حذف الحساب النظامي الأساسي.');
            }

            // Prevent deleting account with children
            if ($account->children()->exists()) {
                throw new DomainException('لا يمكن حذف حساب تندرج تحته حسابات فرعية.');
            }

            // Prepared for future journal_lines check
            if (Schema::hasTable('journal_lines') && $account->journalLines()->exists()) {
                throw new DomainException('لا يمكن حذف حساب مرتبط بقيود يومية.');
            }

            $account->ensureNoOperationalLinks();
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Account::class, 'parent_id');
    }

    public function journalLines(): HasMany
    {
        // Reserved for Phase D
        return $this->hasMany(JournalLine::class, 'account_id');
    }

    /**
     * Recursively retrieve all descendant account IDs
     */
    public function getAllDescendantIds(): array
    {
        $descendantIds = [];
        $children = static::where('parent_id', $this->id)->get();

        foreach ($children as $child) {
            $descendantIds[] = (int) $child->id;
            $descendantIds = array_merge($descendantIds, $child->getAllDescendantIds());
        }

        return $descendantIds;
    }

    /**
     * أقصى عمق للأبناء أسفل هذا الحساب (0 إذا لم يكن له أبناء).
     */
    public function getMaxDescendantDepth(): int
    {
        $children = static::where('parent_id', $this->id)->get();
        if ($children->isEmpty()) {
            return 0;
        }

        $max = 0;
        foreach ($children as $child) {
            $max = max($max, 1 + $child->getMaxDescendantDepth());
        }

        return $max;
    }

    /**
     * التحقق مما إذا كان الحساب نفسه أو أي حساب تابع له يمتلك سطوراً في journal_lines.
     */
    public function hasSubtreeJournalLines(): bool
    {
        if (! Schema::hasTable('journal_lines')) {
            return false;
        }

        $ids = array_merge([(int) $this->id], $this->getAllDescendantIds());

        return JournalLine::whereIn('account_id', $ids)->exists();
    }

    /**
     * التحقق من إمكانية تعطيل الحساب دون التأثير على الحسابات أو الإعدادات المرتبطة.
     */
    public function ensureCanDeactivate(): void
    {
        if ($this->is_system) {
            throw new DomainException('لا يمكن تعطيل الحساب النظامي الأساسي.');
        }

        if ($this->children()->where('is_active', true)->exists()) {
            throw new DomainException('لا يمكن تعطيل حساب تندرج تحته حسابات فرعية نشطة.');
        }

        if (Schema::hasTable('treasuries') && Treasury::withoutGlobalScope(BranchScope::class)->where('account_id', $this->id)->where('is_active', true)->exists()) {
            throw new DomainException('لا يمكن تعطيل حساب مرتبط بخزينة نشطة.');
        }

        if (Schema::hasTable('bank_accounts') && BankAccount::withoutGlobalScope(BranchScope::class)->where('account_id', $this->id)->where('is_active', true)->exists()) {
            throw new DomainException('لا يمكن تعطيل حساب مرتبط بحساب بنكي نشط.');
        }

        if (Schema::hasTable('payment_methods') && PaymentMethod::where('account_id', $this->id)->where('is_active', true)->exists()) {
            throw new DomainException('لا يمكن تعطيل حساب مرتبط بوسيلة دفع نشطة.');
        }

        if (Schema::hasTable('taxes') && Tax::where('account_id', $this->id)->where('is_active', true)->exists()) {
            throw new DomainException('لا يمكن تعطيل حساب مرتبط بضريبة نشطة.');
        }

        if (Schema::hasTable('expense_categories') && ExpenseCategory::where('account_id', $this->id)->where('is_active', true)->exists()) {
            throw new DomainException('لا يمكن تعطيل حساب مرتبط بفئة مصاريف نشطة.');
        }

        if (Schema::hasTable('products') && Product::where('is_active', true)
            ->where(fn ($q) => $q
                ->where('income_account_id', $this->id)
                ->orWhere('cogs_account_id', $this->id)
                ->orWhere('inventory_account_id', $this->id)
            )->exists()) {
            throw new DomainException('لا يمكن تعطيل حساب مرتبط بمنتجات نشطة.');
        }
    }

    /**
     * منع حذف حساب مربوط بأي سجل تشغيلي أو إعدادي.
     */
    public function ensureNoOperationalLinks(): void
    {
        if (Schema::hasTable('treasuries') && Treasury::withoutGlobalScope(BranchScope::class)->where('account_id', $this->id)->exists()) {
            throw new DomainException('لا يمكن حذف حساب مرتبط بخزينة.');
        }

        if (Schema::hasTable('bank_accounts') && BankAccount::withoutGlobalScope(BranchScope::class)->where('account_id', $this->id)->exists()) {
            throw new DomainException('لا يمكن حذف حساب مرتبط بحساب بنكي.');
        }

        if (Schema::hasTable('payment_methods') && PaymentMethod::where('account_id', $this->id)->exists()) {
            throw new DomainException('لا يمكن حذف حساب مرتبط بوسيلة دفع.');
        }

        if (Schema::hasTable('taxes') && Tax::where('account_id', $this->id)->exists()) {
            throw new DomainException('لا يمكن حذف حساب مرتبط بضريبة.');
        }

        if (Schema::hasTable('expense_categories') && ExpenseCategory::where('account_id', $this->id)->exists()) {
            throw new DomainException('لا يمكن حذف حساب مرتبط بفئة مصاريف.');
        }

        if (Schema::hasTable('products') && Product::query()
            ->where(fn ($q) => $q
                ->where('income_account_id', $this->id)
                ->orWhere('cogs_account_id', $this->id)
                ->orWhere('inventory_account_id', $this->id)
            )->exists()) {
            throw new DomainException('لا يمكن حذف حساب مرتبط بمنتجات.');
        }
    }
}
