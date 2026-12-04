<?php

/**
 * @SuppressWarnings(PHPMD.CamelCaseClassName)
 *
 * @method getValue($name)
 */
class Modules_SpamexpertsExtension_Form_Settings extends pm_Form_Simple
{
    public const OPTION_USE_CONFIG_FROM_LICENSE = 'use_config_from_license';
    public const OPTION_SPAMPANEL_URL = 'spampanel_url';
    public const OPTION_SPAMPANEL_API_HOST = 'apihost';
    public const OPTION_SPAMPANEL_API_USER = 'apiuser';
    public const OPTION_SPAMPANEL_API_PASS = 'apipass';
    public const OPTION_SPAMFILTER_MX1 = 'mx1';
    public const OPTION_SPAMFILTER_MX2 = 'mx2';
    public const OPTION_SPAMFILTER_MX3 = 'mx3';
    public const OPTION_SPAMFILTER_MX4 = 'mx4';
    public const OPTION_AUTO_ADD_DOMAINS = 'auto_add_domain';
    public const OPTION_AUTO_DEL_DOMAINS = 'auto_del_domain';
    public const OPTION_AUTO_PROVISION_DNS = 'provision_dns';
    public const OPTION_AUTO_SET_CONTACT = 'set_contact';
    public const OPTION_EXTRA_DOMAINS_HANDLING = 'handle_extra_domains';
    public const OPTION_SKIP_REMOTE_DOMAINS = 'handle_only_localdomains';
    public const OPTION_LOGOUT_REDIRECT = 'redirectback';
    public const OPTION_AUTO_ADD_DOMAIN_ON_LOGIN = 'add_domain_loginfail';
    public const OPTION_USE_IP_DESTINATION_ROUTES = 'use_ip_address_as_destination_routes';
    public const OPTION_SUPPORT_EMAIL = 'support_email';

    public const LICENSE_CONFIGURATION_ID = 'ext-spamexperts-extension';

    /**
     * Warnings about the API user from the last credentials check
     *
     * @var string[]
     */
    private $credentialWarnings = [];

    /**
     * Class constructor.
     *
     * @param array|mixed $options
     *
     * @SuppressWarnings(PHPMD.ExcessiveMethodLength)
     * @SuppressWarnings(PHPMD.CyclomaticComplexity)
     * @SuppressWarnings(PHPMD.NPathComplexity)
     */
    public function __construct($options)
    {
        parent::__construct($options);

        $configFromLicenseUsed = self::useSettingsFromLicense();

        if (! $configFromLicenseUsed) {
            $apiUrlFieldOptions = [
                'label' => 'AntiSpam API URL',
                'value' => $this->getSetting(self::OPTION_SPAMPANEL_URL),
                'required' => true,
                'validators' => [
                    ['NotEmpty', true],
                ],
                'style' => 'width: 100%; max-width: 450px;',
            ];
            $this->addElement('text', self::OPTION_SPAMPANEL_URL, $apiUrlFieldOptions);

            $apiHostFieldOptions = [
                'label' => 'SpamFilter API hostname',
                'value' => $this->getSetting(self::OPTION_SPAMPANEL_API_HOST),
                'required' => true,
                'validators' => [
                    ['NotEmpty', true],
                ],
                'style' => 'width: 100%; max-width: 450px;',
            ];
            $this->addElement('text', self::OPTION_SPAMPANEL_API_HOST, $apiHostFieldOptions);

            $apiuserOptions = [
                'label' => 'SpamFilter API username',
                'value' => $this->getSetting(self::OPTION_SPAMPANEL_API_USER),
                'required' => true,
                'validators' => [
                    ['NotEmpty', true],
                ],
                'style' => 'width: 100%; max-width: 450px;',
            ];

            $apiUserWasSetUp = !empty($this->getSetting(self::OPTION_SPAMPANEL_API_USER));
            if ($apiUserWasSetUp) {
                $apiuserOptions['disabled'] = true;
                unset($apiuserOptions['required']);
            }
            $this->addElement('text', self::OPTION_SPAMPANEL_API_USER, $apiuserOptions);

            $apipassOptions = [
                'label' => 'SpamFilter API password',
                'required' => true,
                'validators' => [
                    ['NotEmpty', true],
                ],
                'style' => 'width: 100%; max-width: 450px;',
                // Keep the browser from filling in the Plesk login password
                'autocomplete' => 'new-password',
            ];

            // The stored password is never rendered: once one is set, an
            // empty field keeps it and a new one replaces it. NotEmpty only
            // runs on a non-empty value then, and rejects one of only spaces
            $apiPassWasSetUp = !empty($this->getSetting(self::OPTION_SPAMPANEL_API_PASS));
            if ($apiPassWasSetUp) {
                unset($apipassOptions['required']);
                $apipassOptions['description'] = 'Leave empty to keep the current password.';
            }
            $this->addElement('password', self::OPTION_SPAMPANEL_API_PASS, $apipassOptions);

            $mx1FieldOptions = [
                'label' => 'Primary MX',
                'value' => $this->getSetting(self::OPTION_SPAMFILTER_MX1),
                'required' => true,
                'validators' => [
                    ['NotEmpty', true],
                ],
                'style' => 'width: 100%; max-width: 450px;',
            ];
            $this->addElement('text', self::OPTION_SPAMFILTER_MX1, $mx1FieldOptions);

            $mx2FieldOptions = [
                'label' => 'Secondary MX',
                'value' => $this->getSetting(self::OPTION_SPAMFILTER_MX2),
                'required' => true,
                'validators' => [
                    ['NotEmpty', true],
                ],
                'style' => 'width: 100%; max-width: 450px;',
            ];
            $this->addElement('text', self::OPTION_SPAMFILTER_MX2, $mx2FieldOptions);

            $mx3FieldOptions = [
                'label' => 'Tertiary MX',
                'value' => $this->getSetting(self::OPTION_SPAMFILTER_MX3),
                'validators' => [
                    ['NotEmpty', true],
                ],
                'style' => 'width: 100%; max-width: 450px;',
            ];
            $this->addElement('text', self::OPTION_SPAMFILTER_MX3, $mx3FieldOptions);

            $mx4FieldOptions = [
                'label' => 'Quaternary MX',
                'value' => $this->getSetting(self::OPTION_SPAMFILTER_MX4),
                'validators' => [
                    ['NotEmpty', true],
                ],
                'style' => 'width: 100%; max-width: 450px;',
            ];
            $this->addElement('text', self::OPTION_SPAMFILTER_MX4, $mx4FieldOptions);

            $supportEmailFieldOptions = [
                'label' => 'Support email',
                'value' => $this->getSetting(self::OPTION_SUPPORT_EMAIL),
                'required' => true,
                'validators' => [
                    ['EmailAddress', true],
                ],
                'style' => 'width: 100%; max-width: 450px;',
            ];
            $this->addElement('text', self::OPTION_SUPPORT_EMAIL, $supportEmailFieldOptions);
        } else {

            // Show current MX servers as users who use external DNS service and bought a license key and tried to
            // setup DNS records cannot know what MX records should be set.
            foreach (['1' => 'Primary MX', '2' => 'Secondary MX', '3' => 'Tertiary MX', '4' => 'Quaternary MX' ] as $idx => $label) {
                $fieldName = constant("self::OPTION_SPAMFILTER_MX{$idx}");
                $mxHostname = self::getRuntimeConfigOption($fieldName);
                if (!empty($mxHostname)) {
                    $this->addElement('SimpleText', $fieldName, [
                        'label' => $label,
                        'value' => $mxHostname,
                        'style' => 'width: 100%; max-width: 450px;',
                    ]);
                }
            }
        }

        $autoAddDomains = $this->getSetting(self::OPTION_AUTO_ADD_DOMAINS);
        $this->addElement('radio', self::OPTION_AUTO_ADD_DOMAINS, [
            'label' => 'Automatic action for a new domain when it is added to this server',
            'multiOptions' => ['1' => 'Protect', '0' => 'Skip'],
            'value' => null !== $autoAddDomains ? $autoAddDomains : 1,
        ]);

        $autoDelDomains = $this->getSetting(self::OPTION_AUTO_DEL_DOMAINS);
        $this->addElement('radio', self::OPTION_AUTO_DEL_DOMAINS, [
            'label' => 'Automatic action for a domain when it is deleted from this server',
            'multiOptions' => ['1' => 'Unprotect', '0' => 'Skip'],
            'value' => null !== $autoDelDomains ? $autoDelDomains : 1,
        ]);

        $autoProvisionDns = $this->getSetting(self::OPTION_AUTO_PROVISION_DNS);
        $this->addElement('radio', self::OPTION_AUTO_PROVISION_DNS, [
            'label' => 'Action on the MX records for protected/unprotected domains',
            'multiOptions' => ['1' => 'Update', '0' => 'Skip'],
            'value' => null !== $autoProvisionDns ? $autoProvisionDns : 1,
        ]);

        $autoSetContact = $this->getSetting(self::OPTION_AUTO_SET_CONTACT);
        $this->addElement('radio', self::OPTION_AUTO_SET_CONTACT, [
            'label' => 'Primary contact email for protected domains',
            'multiOptions' => ['1' => 'Set', '0' => 'Skip'],
            'value' => null !== $autoSetContact ? $autoSetContact : 0,
        ]);

        $extraDomainsHandling = $this->getSetting(self::OPTION_EXTRA_DOMAINS_HANDLING);
        $this->addElement('radio', self::OPTION_EXTRA_DOMAINS_HANDLING, [
            'label' => 'Action on secondary domains (domain aliases)',
            'multiOptions' => [
                Modules_SpamexpertsExtension_Plesk_Domain_Strategy_Abstract::SECONDARY_DOMAIN_ACTION_PROTECT_AS_DOMAIN
                    => 'Protect as Domains',
                Modules_SpamexpertsExtension_Plesk_Domain_Strategy_Abstract::SECONDARY_DOMAIN_ACTION_PROTECT_AS_ALIAS
                    => 'Protect as Aliases',
                Modules_SpamexpertsExtension_Plesk_Domain_Strategy_Abstract::SECONDARY_DOMAIN_ACTION_SKIP
                    => 'Skip'
            ],
            'value' => null !== $extraDomainsHandling ? $extraDomainsHandling : 0,
        ]);

        $skipRemoteDomains = $this->getSetting(self::OPTION_SKIP_REMOTE_DOMAINS);
        $this->addElement('radio', self::OPTION_SKIP_REMOTE_DOMAINS, [
            'label' => 'Action on "remote" domains (hosted on external DNS servers)',
            'multiOptions' => ['0' => 'Protect', '1' => 'Skip'],
            'value' => null !== $skipRemoteDomains ? $skipRemoteDomains : 1,
        ]);

        $logoutRedirect = $this->getSetting(self::OPTION_LOGOUT_REDIRECT);
        $this->addElement('radio', self::OPTION_LOGOUT_REDIRECT, [
            'label' => 'Redirect users upon logout',
            'multiOptions' => ['0' => 'To the SpamFilter panel logout page', '1' => 'Back to Plesk'],
            'value' => null !== $logoutRedirect ? $logoutRedirect : 0,
        ]);

        $addDomainsOnLogin = $this->getSetting(self::OPTION_AUTO_ADD_DOMAIN_ON_LOGIN);
        $this->addElement('radio', self::OPTION_AUTO_ADD_DOMAIN_ON_LOGIN, [
            'label' => 'Action upon SpamFilter panel login to not protected domain',
            'multiOptions' => ['0' => 'Protect the domain and make another login attempt', '1' => 'Report error'],
            'value' => null !== $addDomainsOnLogin ? $addDomainsOnLogin : 0,
        ]);

        $useRouteIps = $this->getSetting(self::OPTION_USE_IP_DESTINATION_ROUTES);
        $this->addElement('radio', self::OPTION_USE_IP_DESTINATION_ROUTES, [
            'label' => 'Use as destination routes for clean mail when protecting domains',
            'multiOptions' => ['0' => 'Hostnames', '1' => 'IP addresses'],
            'value' => null !== $useRouteIps ? $useRouteIps : 0,
        ]);

        $this->addControlButtons([
            'cancelHidden' => true,
            'sendTitle'    => 'Save',
        ]);
    }

    /**
     * Validates the form and, when the API hostname, username or password
     * changes, checks that the resulting credentials can log in to the API
     *
     * @param array $data
     *
     * @return bool
     *
     * @SuppressWarnings(PHPMD.StaticAccess)
     */
    public function isValid($data)
    {
        if (!parent::isValid($data)) {
            return false;
        }

        // The credential fields are not on the form in this mode
        if (self::useSettingsFromLicense()) {
            return true;
        }

        $storedHost = $this->getSetting(self::OPTION_SPAMPANEL_API_HOST);
        $storedUser = $this->getSetting(self::OPTION_SPAMPANEL_API_USER);
        $storedPass = $this->getSetting(self::OPTION_SPAMPANEL_API_PASS);

        $host = $this->getValue(self::OPTION_SPAMPANEL_API_HOST);
        // The username field is disabled, so not posted, once one is stored
        $user = !empty($storedUser) ? $storedUser : $this->getValue(self::OPTION_SPAMPANEL_API_USER);
        $newPass = (string) $this->getValue(self::OPTION_SPAMPANEL_API_PASS);
        $pass = '' !== $newPass ? $newPass : $storedPass;

        $credentialsChanged = $host !== $storedHost || $user !== $storedUser || $pass !== $storedPass;
        if (!$credentialsChanged) {
            return true;
        }

        $error = Modules_SpamexpertsExtension_SpamFilter_Api::checkCredentials(
            $host,
            $user,
            $pass,
            $this->credentialWarnings
        );
        if (null !== $error) {
            $credentialErrors = [
                Modules_SpamexpertsExtension_SpamFilter_Api::ERROR_INVALID_CREDENTIALS,
                Modules_SpamexpertsExtension_SpamFilter_Api::ERROR_LOCKED,
            ];
            $field = in_array($error, $credentialErrors, true)
                ? self::OPTION_SPAMPANEL_API_PASS
                : self::OPTION_SPAMPANEL_API_HOST;
            $this->getElement($field)->addError($error);

            return false;
        }

        return true;
    }

    /**
     * Warnings about an API user that can log in but not use the API yet,
     * from the credentials check of the last isValid() call
     *
     * @return string[]
     */
    public function getCredentialWarnings()
    {
        return $this->credentialWarnings;
    }

    /**
     * Checks whenever any settings have been provided or not
     *
     * @return bool
     *
     * @SuppressWarnings(PHPMD.StaticAccess)
     */
    final public static function areEmpty()
    {
        $manualConfigurationEmpty = (empty(pm_Settings::get(self::OPTION_SPAMPANEL_URL))
            || empty(pm_Settings::get(self::OPTION_SPAMPANEL_API_HOST))
            || empty(pm_Settings::get(self::OPTION_SPAMPANEL_API_USER))
            || empty(pm_Settings::get(self::OPTION_SPAMPANEL_API_PASS)));

        $licenseConfigurationValid = self::useSettingsFromLicense();

        return $manualConfigurationEmpty && ! $licenseConfigurationValid;
    }

    /**
     * Extracts values from Plesk key-value storage
     *
     * @param string $id
     *
     * @return string
     *
     * @SuppressWarnings(PHPMD.StaticAccess)
     * @SuppressWarnings(PHPMD.ShortVariable)
     */
    protected function getSetting($id)
    {
        return pm_Settings::get($id);
    }

    final public static function retrieveFromPleskLicense()
    {
        $keys = pm_License::getAdditionalKeysList(self::LICENSE_CONFIGURATION_ID);

        if (is_array($keys) && $licenseMeta = reset($keys)) {
            if (date('Ymd') > $licenseMeta['lim_date']) {
                pm_Log::debug("Do not use Plesk license data is the license seems to be expired");
            }

            if ($licenseData = json_decode($licenseMeta['key-body'], true)) {
                return $licenseData;
            }
        }

        return '';
    }

    /**
     * @return bool
     *
     * @SuppressWarnings(PHPMD.StaticAccess)
     */
    final public static function useSettingsFromLicense()
    {
        return self::settingsFromLicenseAvailable()
            && 1 == pm_Settings::get(self::OPTION_USE_CONFIG_FROM_LICENSE);
    }

    /**
     * @return bool
     *
     * @SuppressWarnings(PHPMD.StaticAccess)
     */
    final public static function settingsFromLicenseAvailable()
    {
        return ! empty(pm_License::getAdditionalKeysList(self::LICENSE_CONFIGURATION_ID));
    }

    final public static function getRuntimeConfigOption($key)
    {
        if (self::useSettingsFromLicense()) {
            $licenseConfig = self::retrieveFromPleskLicense();

            return isset($licenseConfig[$key]) ? $licenseConfig[$key] : null;
        }

        return \pm_Settings::get($key);
    }
}
