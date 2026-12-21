<?php

namespace App\Support;

/**
 * JazzCash hosted checkout (Page Redirection, API v1.1).
 * Set JAZZCASH_MERCHANT_ID, JAZZCASH_PASSWORD, JAZZCASH_INTEGRITY_SALT and JAZZCASH_ENV (sandbox|live). Test in the sandbox first.
 */
class JazzCash
{
    public static function configured(): bool
    {
        return (bool) (env('JAZZCASH_MERCHANT_ID') && env('JAZZCASH_PASSWORD') && env('JAZZCASH_INTEGRITY_SALT'));
    }

    public static function url(): string
    {
        return env('JAZZCASH_ENV') === 'live'
            ? 'https://payments.jazzcash.com.pk/CustomerPortal/transactionmanagement/merchantform/'
            : 'https://sandbox.jazzcash.com.pk/CustomerPortal/transactionmanagement/merchantform/';
    }

    /** JazzCash expects Pakistan local time. */
    private static function stamp(\Carbon\CarbonInterface $d): string { return $d->copy()->setTimezone('Asia/Karachi')->format('YmdHis'); }

    /** HMAC-SHA256(salt, salt & sorted non-empty pp_ values joined by &). */
    public static function hash(array $fields): string
    {
        $salt = env('JAZZCASH_INTEGRITY_SALT');
        $keys = array_filter(array_keys($fields), fn ($k) => str_starts_with($k, 'pp_') && $k !== 'pp_SecureHash' && $fields[$k] !== '');
        sort($keys);
        $values = array_map(fn ($k) => $fields[$k], $keys);
        return strtoupper(hash_hmac('sha256', implode('&', array_merge([$salt], $values)), $salt));
    }

    public static function fields(string $txnRef, int $amountPaisa, string $billRef, string $description, string $returnUrl): array
    {
        $now = now('UTC');
        $f = [
            'pp_Version' => '1.1', 'pp_TxnType' => 'MWALLET', 'pp_Language' => 'EN', 'pp_MerchantID' => env('JAZZCASH_MERCHANT_ID'),
            'pp_SubMerchantID' => '', 'pp_Password' => env('JAZZCASH_PASSWORD'), 'pp_BankID' => '', 'pp_ProductID' => '',
            'pp_TxnRefNo' => $txnRef, 'pp_Amount' => (string) $amountPaisa, 'pp_TxnCurrency' => 'PKR', 'pp_TxnDateTime' => self::stamp($now),
            'pp_BillReference' => $billRef, 'pp_Description' => mb_substr($description, 0, 100),
            'pp_TxnExpiryDateTime' => self::stamp($now->copy()->addDay()), 'pp_ReturnURL' => $returnUrl,
            'ppmpf_1' => '', 'ppmpf_2' => '', 'ppmpf_3' => '', 'ppmpf_4' => '', 'ppmpf_5' => '',
        ];
        $f['pp_SecureHash'] = self::hash($f);
        return $f;
    }
}
