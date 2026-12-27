<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A house helper's profile. Households only see it after the admin has checked
 * the introduction letter from her street or village government.
 */
class Helper extends Model
{
    public const SKILLS = [
        'cooking' => 'Cooking',
        'cleaning' => 'Cleaning the house',
        'laundry' => 'Washing and ironing',
        'children' => 'Caring for children',
        'babies' => 'Caring for babies',
        'elderly' => 'Caring for the elderly or sick',
        'errands' => 'Shopping and errands',
        'garden' => 'Garden and animals',
    ];

    public const STAY = ['live_in' => 'Lives at the workplace', 'day' => 'Comes in the morning, goes home', 'either' => 'Either way'];

    public const EDUCATION = ['none' => 'Did not go to school', 'primary' => 'Primary school', 'secondary' => 'Secondary school', 'college' => 'College'];

    public const STATUSES = ['pending' => 'Waiting for checking', 'approved' => 'Checked', 'rejected' => 'Refused'];

    /**
     * The regions of Tanzania, mainland and Zanzibar. Names of places are the same in both languages.
     */
    public const REGIONS = [
        'Arusha', 'Dar es Salaam', 'Dodoma', 'Geita', 'Iringa', 'Kagera', 'Katavi', 'Kigoma', 'Kilimanjaro', 'Lindi', 'Manyara',
        'Mara', 'Mbeya', 'Mjini Magharibi', 'Morogoro', 'Mtwara', 'Mwanza', 'Njombe', 'Pemba Kaskazini', 'Pemba Kusini', 'Pwani',
        'Rukwa', 'Ruvuma', 'Shinyanga', 'Simiyu', 'Singida', 'Songwe', 'Tabora', 'Tanga', 'Unguja Kaskazini', 'Unguja Kusini',
    ];

    /**
     * Helpers must be adults: children are kept off the app.
     */
    public const MIN_AGE = 18;

    protected $fillable = ['birth_year', 'region', 'area', 'skills', 'experience', 'education', 'stay', 'salary', 'about'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['skills' => 'array', 'available' => 'boolean', 'checked_at' => 'datetime', 'salary' => 'integer', 'experience' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Contact, $this> */
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    /**
     * Profiles households can see: checked, still looking for work, and not blocked.
     *
     * @param  Builder<Helper>  $query
     */
    #[Scope]
    protected function listed(Builder $query): void
    {
        $query->where('letter_status', 'approved')
            ->where('available', true)
            ->whereHas('user', fn (Builder $user) => $user->whereNull('suspended_at'));
    }

    public function isListed(): bool
    {
        return $this->letter_status === 'approved' && $this->available && $this->user->suspended_at === null;
    }

    public function age(): int
    {
        return now()->year - $this->birth_year;
    }

    /**
     * Only the first name is shown until a household opens the number.
     */
    public function firstName(): string
    {
        return strtok(trim($this->user->name), ' ') ?: $this->user->name;
    }

    /**
     * @return list<string>
     */
    public function skillNames(): array
    {
        return array_values(array_map(fn (string $skill) => __(self::SKILLS[$skill] ?? $skill), $this->skills ?? []));
    }
}
