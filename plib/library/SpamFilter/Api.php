<?php

require_once __DIR__ . '/../vendor/autoload.php';

/**
 * @noinspection PhpUndefinedClassInspection
 *
 * @SuppressWarnings(PHPMD.CamelCaseClassName)
 */
class Modules_SpamexpertsExtension_SpamFilter_Api extends GuzzleHttp\Client
{
    // Errors of checkCredentials() about the credentials
    public const ERROR_INVALID_CREDENTIALS = 'The SpamFilter API credentials are not valid for this API hostname.';
    public const ERROR_LOCKED = 'The SpamFilter API user is temporarily locked after too many failed logins. Wait a few'
        . ' minutes and try again, or have the lock reset in the SpamFilter panel.';

    // Errors of checkCredentials() about the API hostname
    public const ERROR_UNREACHABLE = 'The SpamFilter API is unreachable at this API hostname.';
    public const ERROR_UNEXPECTED_RESPONSE = 'The SpamFilter API returned an unexpected response at this API hostname.';

    // Warnings of checkCredentials() about an API user that cannot use the API yet
    public const WARNING_INACTIVE = 'The SpamFilter API user is inactive. The extension cannot use the API until the'
        . ' user is activated in the SpamFilter panel.';
    public const WARNING_IP_NOT_ALLOWED = "The SpamFilter API user is not allowed to use the API from this server's IP"
        . ' address. The extension cannot use the API until the address is allowed in the SpamFilter panel.';

    /**
     * Class contstructor
     *
     * Uses the configured API host and credentials unless others are
     * given, so that new credentials can be checked before saving them.
     *
     * @param string|null $host
     * @param string|null $user
     * @param string|null $pass
     *
     * @return Modules_SpamexpertsExtension_SpamFilter_Api
     *
     * @SuppressWarnings(PHPMD.StaticAccess)
     */
    public function __construct($host = null, $user = null, $pass = null)
    {
        /** @noinspection PhpUndefinedClassInspection */
        parent::__construct(
            [
                'base_uri' => "https://" . ($host ?? \Modules_SpamexpertsExtension_Form_Settings::getRuntimeConfigOption(
                    \Modules_SpamexpertsExtension_Form_Settings::OPTION_SPAMPANEL_API_HOST
                )),
                'timeout' => 30,
                'allow_redirects' => false,
                'verify' => false,
                'headers' => [
                    'User-Agent' => "SpamExperts Email Security Plesk/1.2",
                ],
                'auth' => [
                    $user ?? \Modules_SpamexpertsExtension_Form_Settings::getRuntimeConfigOption(
                        \Modules_SpamexpertsExtension_Form_Settings::OPTION_SPAMPANEL_API_USER
                    ),
                    $pass ?? \Modules_SpamexpertsExtension_Form_Settings::getRuntimeConfigOption(
                        \Modules_SpamexpertsExtension_Form_Settings::OPTION_SPAMPANEL_API_PASS
                    ),
                ],
            ]
        );
    }

    /**
     * Checks that the given credentials can log in to the
     * SpamFilter API on the given host
     *
     * An API user that is inactive or not allowed from this server's IP
     * address still counts as valid, as the credentials are right. Either
     * case is returned in $warnings, to be fixed in the SpamFilter panel.
     *
     * @param string $host
     * @param string $user
     * @param string $pass
     * @param string[] $warnings Set to the API user's warnings when the login works
     *
     * @return string|null An error message, or null if the login works
     *
     * @SuppressWarnings(PHPMD.StaticAccess)
     */
    final public static function checkCredentials($host, $user, $pass, &$warnings = [])
    {
        $warnings = [];

        try {
            $response = (new self($host, $user, $pass))->get('/api/version/get/format/json/');
        } catch (GuzzleHttp\Exception\BadResponseException $e) {
            // The SpamFilter API answers even a failed login with 200,
            // so a 4xx or 5xx says nothing about the credentials
            pm_Log::err("SpamFilter API credentials check failed: " . $e->getResponse()->getStatusCode());

            return self::ERROR_UNEXPECTED_RESPONSE;
        } catch (\Exception $e) {
            pm_Log::err("SpamFilter API credentials check error: " . $e->getMessage());

            return self::ERROR_UNREACHABLE;
        }

        $body = trim((string) $response->getBody());
        if (200 !== $response->getStatusCode() || '' === $body) {
            pm_Log::err("SpamFilter API credentials check failed: " . $response->getStatusCode());

            return self::ERROR_UNEXPECTED_RESPONSE;
        }

        // Every SpamFilter API response carries messages and a result, so
        // anything else comes from another server at this hostname
        $data = json_decode($body, true);
        if (!is_array($data) || !array_key_exists('messages', $data) || !array_key_exists('result', $data)) {
            pm_Log::err("SpamFilter API credentials check failed: unexpected response");

            return self::ERROR_UNEXPECTED_RESPONSE;
        }

        // Accepted with warnings only when every error is an inactive status
        // or an IP restriction, both of which come after a successful login
        if (!empty($data['messages']['error'])) {
            $found = [];
            foreach ((array) $data['messages']['error'] as $error) {
                if (!is_scalar($error)) {
                    pm_Log::err("SpamFilter API credentials check failed: unexpected error format");

                    return self::ERROR_UNEXPECTED_RESPONSE;
                }

                $error = (string) $error;
                if (self::isLockedOut($error)) {
                    pm_Log::err("SpamFilter API credentials check failed: $error");

                    return self::ERROR_LOCKED;
                }

                if (false !== stripos($error, 'no access to this API, current IP address')) {
                    $found[self::WARNING_IP_NOT_ALLOWED] = true;
                } elseif (false !== stripos($error, "has status 'inactive'")) {
                    $found[self::WARNING_INACTIVE] = true;
                } else {
                    pm_Log::err("SpamFilter API credentials check failed: $error");

                    return self::ERROR_INVALID_CREDENTIALS;
                }
            }

            $warnings = array_keys($found);

            return null;
        }

        // The version can be decoded as a number, so any scalar is accepted
        if (!is_scalar($data['result']) || '' === trim((string) $data['result'])) {
            pm_Log::err("SpamFilter API credentials check failed: no version in the response");

            return self::ERROR_UNEXPECTED_RESPONSE;
        }

        return null;
    }

    /**
     * Whether the SpamFilter API refused the login because the user is locked
     * after too many failed logins from this server's IP address
     *
     * @param string $text
     *
     * @return bool
     */
    private static function isLockedOut($text)
    {
        return false !== stripos($text, 'temporarily locked due to multiple failed attempts');
    }

    public function addDomain($domain, array $destinations = [], array $aliases = [])
    {
        $this->logDebug(__METHOD__ . ": " . "Domain addition request");

        try {
            $domainAddResponseRaw = $this->call(
                "/api/domain/add/domain/$domain/format/json/" .
                (!empty($destinations) ? "destinations/" . json_encode($destinations) . '/' : "") .
                (!empty($aliases) ? "aliases/" . json_encode($aliases) . '/' : "")
            );
            $domainAddResponseData = json_decode($domainAddResponseRaw, true);
            $result = !empty($domainAddResponseData['messages']['success'])
                && in_array(
                    sprintf(
                        "Domain '%s' added",
                        function_exists('idn_to_utf8') ? idn_to_utf8($domain) : $domain
                    ),
                    $domainAddResponseData['messages']['success']
                );
        } catch (Exception $e) {
            $domainAddResponseRaw = "Error: " . $e->getMessage() . " | Code: " . $e->getCode();
            $result = false;
        }

        $this->logDebug(__METHOD__ . ": Result: " . var_export($result, true)
            . " Response: " . var_export($domainAddResponseRaw, true));

        return $result;
    }

    public function removeDomain($domain)
    {
        $this->logDebug(__METHOD__ . ": " . "Domain removal request");

        try {
            $response = $this->call("/api/domain/remove/domain/$domain/");
            $result = stripos($response, 'removed') !== false;
            if (!$result) {
                $error_message = empty($response) ? "Failed to unprotect domain '$domain'" : $response;
                throw new RuntimeException($error_message);
            }
        } catch (RuntimeException $e) {
            throw $e;
        } catch (Exception $e) {
            $response = "Error: " . $e->getMessage() . " | Code: " . $e->getCode();
            $result = false;
        }

        $this->logDebug(__METHOD__ . ": Result: " . var_export($result, true) . " Response: " . var_export($response, true));

        return $result;
    }

    public function checkDomain($domain)
    {
        $this->logDebug(__METHOD__ . ": " . "Domain protection check request");

        try {
            $response = $this->call("/api/domain/exists/domain/$domain");
            $decoded_response = json_decode($response, true);
            $result = $decoded_response && 1 === $decoded_response['present'];
        } catch (Exception $e) {
            $response = "Error: " . $e->getMessage() . " | Code: " . $e->getCode();
            $result = false;
        }

        $this->logDebug(__METHOD__ . ": Result: " . var_export($result, true) . " Response: " . var_export($response, true));

        return $result;
    }

    public function getRoutes($domain)
    {
        $this->logDebug(__METHOD__ . ": " . "Domain get routes request");

        try {
            $response = $this->call("/api/domain/getroute/domain/$domain");
            $result = json_decode($response, true);
            if (is_array($result)) {
                foreach ($result as &$route) {
                    list($route, ) = explode(':', $route);
                }
            }
        } catch (Exception $e) {
            $response = "Error: " . $e->getMessage() . " | Code: " . $e->getCode();
            $result = false;
        }

        $this->logDebug(__METHOD__ . ": Result: " . var_export($result, true) . " Response: " . var_export($response, true));

        return $result;
    }

    public function setContact($domain, $email)
    {
        $this->logDebug(__METHOD__ . ": " . "Domain admin contact set request");

        try {
            $response = $this->call("/api/domaincontact/set/domain/$domain/email/$email/");
            $result = stripos($response, 'changed to') !== false;
        } catch (Exception $e) {
            $response = "Error: " . $e->getMessage() . " | Code: " . $e->getCode();
            $result = false;
        }

        $this->logDebug(__METHOD__ . ": Result: " . var_export($result, true) . " Response: " . var_export($response, true));

        return $result;
    }

    ## Domain user

    public function addDomainUser($domain)
    {
        $this->logDebug(__METHOD__ . ": " . "Domain user addition request");

        $password = substr(str_shuffle(md5(microtime())), 0, 10);

        try {
            $response = $this->call("/api/domainuser/add/domain/$domain/password/$password/email/contact@$domain");
            $result = stripos($response, 'saved') !== false || stripos($response, 'already') !== false;
        } catch (Exception $e) {
            $response = "Error: " . $e->getMessage() . " | Code: " . $e->getCode();
            $result = false;
        }

        $this->logDebug(__METHOD__ . ": Result: " . var_export($result, true) . " Response: " . var_export($response, true));

        return $result;
    }

    public function removeDomainUser($domain)
    {
        $this->logDebug(__METHOD__ . ": " . "Domain user removal request");

        try {
            $response = $this->call("/api/domainuser/remove/username/$domain");
            $result = stripos($response, 'deleted') !== false || stripos($response, 'unable') !== false;
        } catch (Exception $e) {
            $response = "Error: " . $e->getMessage() . " | Code: " . $e->getCode();
            $result = false;
        }

        $this->logDebug(__METHOD__ . ": Result: " . var_export($result, true) . " Response: " . var_export($response, true));

        return $result;
    }

    /**
     * @param string $domain
     *
     * @return bool
     *
     * @SuppressWarnings(PHPMD.ElseExpression)
     */
    public function checkDomainUser($domain)
    {
        $this->logDebug(__METHOD__ . ": " . "Domain user protection check request");

        try {
            $response = $this->call("/api/user/get/username/$domain");
            if (!empty($response)) {
                $userData = json_decode($response, true);
                $result = !empty($userData['username'])
                    && strtolower($userData['username']) == strtolower($domain);
            } else {
                $result = false;
            }
        } catch (Exception $e) {
            $response = "Error: " . $e->getMessage() . " | Code: " . $e->getCode();
            $result = false;
        }

        $this->logDebug(__METHOD__ . ": Result: " . var_export($result, true) . " Response: " . var_export($response, true));

        return $result;
    }

    public function getAuthTicket($username, $logoutUrl = null)
    {
        $this->logDebug(__METHOD__ . ": " . "Authentication ticket request");

        try {
            $url = "/api/authticket/create/username/$username/format/json/";
            if (!empty($logoutUrl)) {
                $url .= 'logouturl/' . base64_encode($logoutUrl) . '/';
            }
            $result = $response = $this->call($url);
            if ($jsonDecoded = json_decode($result, true)) {
                $result = $jsonDecoded['result'];
            }
        } catch (Exception $e) {
            $response = "Error: " . $e->getMessage() . " | Code: " . $e->getCode();
            $result = null;
        }

        $this->logDebug(__METHOD__ . ": Result: " . var_export($result, true) . " Response: " . var_export($response, true));

        return $result;
    }

    static final public function getRevision()
    {
        $response = trim((new self)->call('/api/version/get'));
        list($date, $time) = explode('.', $response, 2);

        return is_numeric($date) && is_numeric($time) ? $response : 'UNKNOWN';
    }

    # Domain aliases

    public function addAlias($domain, $alias)
    {
        $this->logDebug(__METHOD__ . ": " . "Domain alias add request");

        try {
            $response = $this->call("/api/domainalias/add/domain/$domain/alias/$alias/");
            $result = stripos($response, 'has been added') !== false;
        } catch (Exception $e) {
            $response = "Error: " . $e->getMessage() . " | Code: " . $e->getCode();
            $result = false;
        }

        $this->logDebug(__METHOD__ . ": Result: " . var_export($result, true) . " Response: " . var_export($response, true));

        return $result;
    }

    public function removeAlias($domain, $alias)
    {
        $this->logDebug(__METHOD__ . ": " . "Domain alias remove request");

        try {
            $response = $this->call("/api/domainalias/remove/domain/$domain/alias/$alias/");
            $result = stripos($response, 'has been removed') !== false;
        } catch (Exception $e) {
            $response = "Error: " . $e->getMessage() . " | Code: " . $e->getCode();
            $result = false;
        }

        $this->logDebug(__METHOD__ . ": Result: " . var_export($result, true) . " Response: " . var_export($response, true));

        return $result;
    }

    public function aliasExists($domain, $alias)
    {
        $this->logDebug(__METHOD__ . ": " . "Domain alias presence check request");

        try {
            $response = $this->call("/api/domainalias/list/domain/$domain/");
            $allAliases = json_decode($response);
            $result = is_array($allAliases) && in_array($alias, $allAliases);
        } catch (Exception $e) {
            $response = "Error: " . $e->getMessage() . " | Code: " . $e->getCode();
            $result = false;
        }

        $this->logDebug(__METHOD__ . ": Result: " . var_export($result, true) . " Response: " . var_export($response, true));

        return $result;
    }

    /**
     * Method for sending requests to the SpamFilter API
     *
     * @param $url
     *
     * @return string
     *
     * @SuppressWarnings(PHPMD.StaticAccess)
     */
    protected function call($url)
    {
        pm_Log::info("Making SpamFilter API request: $url");

        try {
            $response = (string) $this->get($url)->getBody();
        } catch (\Exception $e) {
            pm_Log::err("SpamFilter API request error: " . $e->getMessage());
            $response = "";
        }

        pm_Log::info("SpamFilter API response: $response");

        return $response;
    }


    /**
     * @SuppressWarnings(PHPMD.StaticAccess)
     */
    protected function logDebug($msg)
    {
        pm_Log::debug($msg);
    }

}
