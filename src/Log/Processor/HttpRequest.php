<?php declare(strict_types=1);

namespace Log\Log\Processor;

use Laminas\Http\PhpEnvironment\Request;
use Laminas\Log\Processor\ProcessorInterface;

/**
 * Add HTTP request context (URL, IP, referer, user agent) to log
 * entries. Skipped automatically in CLI context (jobs, scripts).
 */
class HttpRequest implements ProcessorInterface
{
    const IP_FULL = 'full';
    const IP_TRUNCATED = 'truncated';
    const IP_NONE = 'none';

    /**
     * @var ?array
     */
    protected $httpContext;

    public function __construct(?Request $request, string $ipMode = self::IP_TRUNCATED)
    {
        if ($request) {
            $referer = $request->getHeader('Referer');
            $userAgent = $request->getHeader('User-Agent');
            $url = $request->getRequestUri();
            $this->httpContext = array_filter([
                'url' => $url && $url !== '/' ? $url : null,
                'ip' => $this->ip((string) $request->getServer('REMOTE_ADDR'), $ipMode),
                'referer' => $referer
                    ? $referer->getFieldValue() : null,
                'userAgent' => $userAgent
                    ? $userAgent->getFieldValue() : null,
            ]);
        }
    }

    /**
     * Truncate the ip like the anonymization of web analytics: last byte for
     * ipv4, last 80 bits for ipv6.
     */
    public static function ip(string $ip, string $mode): ?string
    {
        if ($ip === '' || $mode === self::IP_NONE) {
            return null;
        }
        if ($mode === self::IP_FULL) {
            return $ip;
        }
        $packed = @inet_pton($ip);
        if ($packed === false) {
            return null;
        }
        $keep = strlen($packed) === 4 ? 3 : 6;
        return inet_ntop(substr($packed, 0, $keep) . str_repeat("\0", strlen($packed) - $keep));
    }

    public function process(array $event)
    {
        if (!$this->httpContext) {
            return $event;
        }

        if (!isset($event['extra'])) {
            $event['extra'] = [];
        }

        $event['extra']['httpRequest'] = $this->httpContext;

        return $event;
    }
}
