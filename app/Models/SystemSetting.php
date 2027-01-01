<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

class SystemSetting extends Model
{
    /** Operator details for the legal notice and privacy policy (never in the repository) */
    public const LEGAL_KEYS = [
        'legal_name', 'legal_address', 'legal_email', 'legal_phone',
        'legal_additional', 'legal_hosting', 'legal_mail_provider',
    ];

    protected $fillable = [
        'key',
        'value',
    ];

    /**
     * Get a setting value by key
     */
    public static function get(string $key, $default = null)
    {
        $setting = static::where('key', $key)->first();
        return $setting ? $setting->value : $default;
    }

    /**
     * Set a setting value by key
     */
    public static function set(string $key, $value): void
    {
        static::updateOrCreate(
            ['key' => $key],
            ['value' => $value]
        );
    }

    /**
     * Check if registration is enabled
     */
    public static function isRegistrationEnabled(): bool
    {
        return static::get('registration_enabled', 'true') === 'true';
    }

    /**
     * Get registration mode
     */
    public static function getRegistrationMode(): string
    {
        return static::get('registration_mode', 'open');
    }

    /**
     * Accounts only with an invitation: visitors can request one, an admin decides
     */
    public static function isInvitationOnly(): bool
    {
        return static::isRegistrationEnabled() && static::getRegistrationMode() === 'invitation';
    }

    /**
     * Name for the question "How do you know …?" in the request form, empty when not set
     */
    public static function getInvitationContactName(): string
    {
        return (string) static::get('invitation_contact_name', '');
    }

    /**
     * Get allowed email domains
     */
    public static function getAllowedEmailDomains(): array
    {
        $domains = static::get('allowed_email_domains', '');
        return $domains ? array_map('trim', explode(',', $domains)) : [];
    }

    /**
     * Get registration code
     */
    public static function getRegistrationCode(): string
    {
        return static::get('registration_code', '');
    }

    /**
     * Check if email domain is allowed
     */
    public static function isEmailDomainAllowed(string $email): bool
    {
        $allowedDomains = static::getAllowedEmailDomains();

        if (empty($allowedDomains)) {
            return true;
        }

        $emailDomain = substr(strrchr($email, "@"), 1);

        return in_array($emailDomain, $allowedDomains);
    }

    /**
     * Geheime Werte (SMTP-Passwort, API-Keys) verschlüsselt mit APP_KEY speichern.
     */
    public static function setSecret(string $key, ?string $value): void
    {
        static::set($key, $value === null || $value === '' ? '' : Crypt::encryptString($value));
    }

    /**
     * Liest einen geheimen Wert. Ältere Klartext-Werte werden unverändert zurückgegeben.
     */
    public static function getSecret(string $key): ?string
    {
        $value = static::get($key);

        if ($value === null || $value === '') {
            return null;
        }

        try {
            return Crypt::decryptString($value);
        } catch (DecryptException) {
            return $value;
        }
    }

    /**
     * Check if SMTP is enabled
     */
    public static function isSmtpEnabled(): bool
    {
        return static::get('smtp_enabled', 'false') === 'true';
    }

    /**
     * Legal notice, privacy policy and terms of use are public only after an admin published them
     */
    public static function areLegalPagesPublished(): bool
    {
        return static::get('legal_published', 'false') === 'true';
    }

    /**
     * The privacy policy mentions Cloudflare Web Analytics only if the operator says it is active.
     * Leafmark itself cannot tell: Cloudflare injects the script outside the application.
     */
    public static function usesCloudflareAnalytics(): bool
    {
        return static::get('legal_cloudflare_analytics', 'false') === 'true';
    }

    /**
     * @return array<string, string> all LEGAL_KEYS, empty string when not set
     */
    public static function getLegalDetails(): array
    {
        $saved = static::whereIn('key', self::LEGAL_KEYS)->pluck('value', 'key');

        return collect(self::LEGAL_KEYS)->mapWithKeys(fn ($key) => [$key => (string) ($saved[$key] ?? '')])->all();
    }

    /**
     * Get SMTP configuration as array
     */
    public static function getSmtpConfig(): array
    {
        return [
            'host' => static::get('smtp_host', ''),
            'port' => (int) static::get('smtp_port', '587'),
            'encryption' => static::get('smtp_encryption', 'tls'),
            'username' => static::get('smtp_username', ''),
            'password' => static::getSecret('smtp_password') ?? '',
            'from_address' => static::get('smtp_from_address', ''),
            'from_name' => static::get('smtp_from_name', 'Leafmark'),
        ];
    }
}
