<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Storage;

#[Fillable(['name', 'organisation', 'phone', 'role', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    /**
     * A helper looks for work; an employer is a household looking for a helper.
     */
    public const ROLES = ['helper' => 'I am looking for work', 'employer' => 'I am looking for a helper'];

    protected static function booted(): void
    {
        // The database removes the profile with the account; its files go with it.
        static::deleting(function (User $user): void {
            if ($helper = $user->helper) {
                Storage::disk('local')->delete(array_filter([...array_values($helper->photos ?? []), $helper->letter]));
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_admin' => 'boolean', 'is_super' => 'boolean', 'suspended_at' => 'datetime'];
    }

    public function isHelper(): bool
    {
        return $this->role === 'helper';
    }

    public function isEmployer(): bool
    {
        return $this->role === 'employer';
    }

    /**
     * Store every phone number the same way, 0712345678, however it was typed.
     */
    public static function normalisePhone(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone);

        if (str_starts_with($digits, '255') && strlen($digits) === 12) {
            return '0'.substr($digits, 3);
        }

        return strlen($digits) === 9 ? '0'.$digits : $digits;
    }

    /**
     * 0712345678 becomes 255712345678, the form WhatsApp and SMS networks need.
     */
    public static function internationalPhone(?string $phone): string
    {
        $local = self::normalisePhone($phone);

        return str_starts_with($local, '0') ? '255'.substr($local, 1) : $local;
    }

    public static function whatsappLink(?string $phone, string $text = ''): string
    {
        return 'https://wa.me/'.(filled($phone) ? self::internationalPhone($phone) : '').'?text='.rawurlencode($text);
    }

    /** @return HasOne<Helper, $this> */
    public function helper(): HasOne
    {
        return $this->hasOne(Helper::class);
    }

    /**
     * The helpers whose number this household has opened.
     *
     * @return HasMany<Contact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }
}
