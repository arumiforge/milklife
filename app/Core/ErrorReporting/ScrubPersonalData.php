<?php

declare(strict_types=1);

namespace App\Core\ErrorReporting;

use Sentry\Breadcrumb;
use Sentry\Event;
use Sentry\EventHint;
use Sentry\ExceptionDataBag;
use Sentry\UserDataBag;

/**
 * Removes personal data from an error event before it leaves the server (config/sentry.php `before_send`,
 * K466): names, ID numbers (NIK, NISN), email, phone, IP addresses, cookies, tokens and form contents.
 *
 * Fields whose key names personal data are dropped; every other string is scanned for patterns. A name
 * written into free text (an exception message) cannot be recognised, so code never puts one there.
 */
final class ScrubPersonalData
{
    public const string FILTERED = '[Filtered]';

    /** Keys whose value is always personal or secret, compared lower case without `-` and `_`. */
    private const array SENSITIVE_KEYS = [
        'name', 'nama', 'fullname', 'namalengkap', 'firstname', 'lastname', 'username', 'parentname', 'namaortu',
        'email', 'phone', 'telepon', 'hp', 'nohp', 'whatsapp', 'wa', 'mobile',
        'nik', 'nisn', 'nip', 'nkk', 'npsn', 'kk', 'passport', 'birthdate', 'tanggallahir', 'tempatlahir',
        'address', 'alamat', 'ip', 'ipaddress', 'remoteaddr', 'clientip',
        'password', 'passwordconfirmation', 'currentpassword', 'secret', 'token', 'accesstoken', 'refreshtoken',
        'apikey', 'csrftoken', 'xsrftoken', 'xcsrftoken', 'xxsrftoken', 'authorization', 'cookie', 'cookies',
        'setcookie', 'session', 'remembertoken', 'twofactorsecret', 'twofactorrecoverycodes', 'otp',
        'cfconnectingip', 'xforwardedfor', 'xrealip', 'trueclientip', 'forwarded',
    ];

    /** Patterns replaced inside any string: email, Indonesian phone numbers, NIK/NISN-like digit runs, IPs. */
    private const array PATTERNS = [
        '/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i',
        '/(?<![\d.])(?:\+?62|0)8[\d \-]{7,13}\d(?!\d)/',
        '/(?<![\d.])\d{10,}(?!\d)/',
        '/\b(?:\d{1,3}\.){3}\d{1,3}\b/',
        '/\b[0-9a-f]{1,4}(?::[0-9a-f]{0,4}){3,7}\b/i',
    ];

    public static function beforeSend(Event $event, ?EventHint $hint = null): Event
    {
        $user = $event->getUser();
        $event->setUser($user instanceof UserDataBag && $user->getId() !== null
            ? new UserDataBag($user->getId())
            : null);

        $event->setRequest(self::request($event->getRequest()));
        $event->setExtra(self::clean($event->getExtra()));
        $event->setTags(array_map(self::text(...), $event->getTags()));

        $message = $event->getMessage();
        if ($message !== null) {
            $event->setMessage(self::text($message), [], null);
        }

        $event->setExceptions(array_map(
            static fn (ExceptionDataBag $exception): ExceptionDataBag => $exception->setValue(self::text($exception->getValue())),
            $event->getExceptions(),
        ));

        $event->setBreadcrumb(array_map(
            static fn (Breadcrumb $crumb): Breadcrumb => new Breadcrumb(
                $crumb->getLevel(),
                $crumb->getType(),
                $crumb->getCategory(),
                $crumb->getMessage() === null ? null : self::text($crumb->getMessage()),
                self::clean($crumb->getMetadata()),
                $crumb->getTimestamp(),
            ),
            $event->getBreadcrumbs(),
        ));

        return $event;
    }

    /**
     * Keeps the method, the URL without personal data, and the headers that are not personal; drops form
     * contents, cookies and the server environment.
     *
     * @param  array<string, mixed>  $request
     * @return array<string, mixed>
     */
    private static function request(array $request): array
    {
        unset($request['data'], $request['cookies'], $request['env']);

        if (isset($request['url']) && is_string($request['url'])) {
            $request['url'] = self::text($request['url']);
        }

        if (isset($request['query_string'])) {
            $request['query_string'] = self::FILTERED;
        }

        if (isset($request['headers']) && is_array($request['headers'])) {
            $request['headers'] = self::clean($request['headers']);
        }

        return $request;
    }

    /**
     * @template TKey of array-key
     *
     * @param  array<TKey, mixed>  $data
     * @return array<TKey, mixed>
     */
    public static function clean(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_string($key) && self::isSensitive($key)) {
                $data[$key] = self::FILTERED;
            } elseif (is_array($value)) {
                $data[$key] = self::clean($value);
            } elseif (is_string($value)) {
                $data[$key] = self::text($value);
            }
        }

        return $data;
    }

    public static function text(string $value): string
    {
        return (string) preg_replace(self::PATTERNS, self::FILTERED, $value);
    }

    private static function isSensitive(string $key): bool
    {
        return in_array(str_replace(['-', '_', ' '], '', strtolower($key)), self::SENSITIVE_KEYS, true);
    }
}
