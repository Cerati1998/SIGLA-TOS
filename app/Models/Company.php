<?php

namespace App\Models;

use Database\Factories\CompanyFactory;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $ruc
 * @property string $business_name
 * @property string|null $trade_name
 * @property string $address
 * @property string $ubigeo
 * @property string|null $logo_path
 * @property string|null $detraction_account
 * @property string|null $invoice_header
 * @property string|null $invoice_footer
 * @property string|null $sol_user
 * @property string|null $sol_pass
 * @property string|null $client_id
 * @property string|null $client_secret
 * @property string|null $certificate
 * @property bool $production
 * @property int|null $photo_retention_days
 * @property int $certification_time_limit_minutes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'ruc',
    'business_name',
    'trade_name',
    'address',
    'ubigeo',
    'logo_path',
    'detraction_account',
    'invoice_header',
    'invoice_footer',
    'sol_user',
    'sol_pass',
    'client_id',
    'client_secret',
    'certificate',
    'production',
    'photo_retention_days',
    'certification_time_limit_minutes',
])]
#[Hidden(['sol_pass', 'client_secret', 'certificate'])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use HasFactory;

    /**
     * Days the photos of evidence are kept when the company leaves its retention empty: 2 years (H43).
     */
    public const int DEFAULT_PHOTO_RETENTION_DAYS = 730;

    /**
     * Fewest days the photos of evidence can be kept: 1 year (H43).
     */
    public const int MIN_PHOTO_RETENTION_DAYS = 360;

    /**
     * Most days the photos of evidence can be kept: 2 years (H43).
     */
    public const int MAX_PHOTO_RETENTION_DAYS = 730;

    /**
     * Minutes a certification should take at most, from its start to its last closing, when nothing else was set (H55).
     */
    public const int DEFAULT_CERTIFICATION_TIME_LIMIT_MINUTES = 45;

    /**
     * Fewest minutes the time limit of a certification can be (H55).
     */
    public const int MIN_CERTIFICATION_TIME_LIMIT_MINUTES = 10;

    /**
     * Most minutes the time limit of a certification can be (H55).
     */
    public const int MAX_CERTIFICATION_TIME_LIMIT_MINUTES = 240;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sol_pass' => 'encrypted',
            'client_secret' => 'encrypted',
            'certificate' => 'encrypted',
            'production' => 'boolean',
            'photo_retention_days' => 'integer',
            'certification_time_limit_minutes' => 'integer',
        ];
    }

    /**
     * Determine whether the given credential is stored, without decrypting it.
     */
    public function hasCredential(string $column): bool
    {
        return $this->getRawOriginal($column) !== null;
    }

    /**
     * Determine whether an attribute kept its value. A credential that can no longer be decrypted counts as changed, so that it can be replaced.
     *
     * @param  string  $key
     */
    public function originalIsEquivalent($key): bool
    {
        try {
            return parent::originalIsEquivalent($key);
        } catch (DecryptException) {
            return false;
        }
    }

    /**
     * Get the URL of the logo, if it has one.
     */
    public function logoUrl(): ?string
    {
        return $this->logo_path !== null ? asset('storage/'.$this->logo_path) : null;
    }

    /**
     * Get how many days the photos of evidence are kept: the retention of the company, or 730 days when it is empty
     * (H43).
     */
    public function photoRetentionDays(): int
    {
        return $this->photo_retention_days ?? self::DEFAULT_PHOTO_RETENTION_DAYS;
    }

    /**
     * Get the minutes a certification should take at most, for the company of the system, or 45 when there is no
     * company yet (H55).
     */
    public static function certificationTimeLimitMinutes(): int
    {
        return (int) (self::query()->value('certification_time_limit_minutes') ?? self::DEFAULT_CERTIFICATION_TIME_LIMIT_MINUTES);
    }
}
