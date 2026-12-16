<?php

/**
 * This file is part of Galette OAuth2 plugin (https://galette-plugins.github.io/plugin-oauth2/).
 * SPDX-FileCopyrightText: Copyright © 2021-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteOAuth2\Authorization;

use Analog\Analog;
use DI\Attribute\Inject;
use Galette\Core\AuthThrottle;
use Galette\Core\Db;
use Galette\Core\History;
use Galette\Core\I18n;
use Galette\Core\Login;
use Galette\Core\ObjectFactory;
use Galette\Core\Preferences;
use Galette\Core\TwoFactorAuth;
use Galette\Core\TwoFactorSecret;
use Galette\Entity\Adherent;
use Galette\Entity\Social;
use Galette\Entity\Status;
use GaletteOAuth2\Tools\Config;
use GaletteOAuth2\Tools\Debug;
use RKA\Session;
use Slim\Flash\Messages;

/**
 * Helpers for user authorization
 *
 * @author Manuel Hervouet <manuelh78dev@ik.me>
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
final readonly class UserHelper
{
    public const string AUTH_TEAMONLY = 'teamonly';
    public const string AUTH_UPTODATE = 'uptodate';
    public const string AUTH_ACTIVE = 'active';

    /**
     * Constructor
     */
    public function __construct(
        private Db $zdb,
        private Login $login,
        private History $history,
        private Preferences $preferences,
        private I18n $i18n,
        private Messages $flash,
        private ObjectFactory $factory,
        #[Inject('oauth_session')]
        private Session $session
    ) {
    }

    /**
     * Log in a member
     *
     * @param string       $nick     Login
     * @param string       $password Password
     * @param AuthThrottle $throttle Authentication throttle
     *
     * @return int|false Member ID, false on failure
     */
    public function login(string $nick, string $password, AuthThrottle $throttle): int|false
    {
        //a second factor owed by a previous attempt must not outlive it
        unset($this->session->login);

        if (trim($nick) === '' || trim($password) === '') {
            return false;
        }

        //evaluated before any credential check, so that a locked out caller
        //costs nothing but a lookup
        $delay = $throttle->getRetryDelay($nick);
        if ($delay > 0) {
            //no countdown on the page: how long is left measures what has been
            //tried, and it belongs in the log
            $this->flash->addMessage(
                'error_detected',
                _T("Too many failed attempts. Please try again later.")
            );
            $this->history->add(_T("Authentication throttled"), $nick);
            Analog::log(
                'Authentication throttled for `' . $nick . '`, ' . $delay . ' seconds left.',
                Analog::INFO
            );
            return false;
        }

        if ($nick === $this->preferences->pref_admin_login) {
            $pw_superadmin = password_verify(
                $password,
                $this->preferences->pref_admin_pass,
            );

            if (!$pw_superadmin) {
                $pw_superadmin = (
                    md5($password) === $this->preferences->pref_admin_pass
                );
            }

            if ($pw_superadmin) {
                Analog::log(
                    'OAuth login attempt from superadmin account',
                    Analog::WARNING
                );
                $this->flash->addMessage(
                    'error_detected',
                    _T('Cannot OAuth login from superadmin account!', 'oauth2')
                );
                return false;
            }
        } else {
            $this->login->logIn($nick, $password);
        }

        if ($this->login->isTwoFactorPending()) {
            //credentials are accepted, but isLogged() stays false until the
            //second factor is produced. The session is kept for the next step,
            //so that the password is not carried over.
            $this->session->login = $this->login;
            return false;
        }

        if ($this->login->isLogged()) {
            $throttle->recordSuccess($nick);
            $this->session->login = $this->login;
            $this->history->add(_T('Login'));

            return $this->login->id;
        }
        $throttle->recordFailure($nick);
        $this->history->add(_T('Authentication failed'), $nick);

        $this->flash->addMessage(
            'error_detected',
            _T('Check your login / email or password.', 'oauth2')
        );

        return false;
    }

    /**
     * Are credentials accepted, but a second factor still owed?
     */
    public function isTwoFactorPending(): bool
    {
        $login = $this->session->login ?? null;
        return $login instanceof Login && $login->isTwoFactorPending();
    }

    /**
     * Check the second factor of a pending login
     *
     * Same checks as the core challenge: throttled, and a recovery code is
     * accepted as well. When the second factor cannot be checked any more, the
     * pending login is dropped and isTwoFactorPending() turns false.
     *
     * @param string        $code     Submitted code
     * @param TwoFactorAuth $tfa      Second factor service
     * @param AuthThrottle  $throttle Authentication throttle
     *
     * @return int|false Member ID, false on failure
     */
    public function verifySecondFactor(string $code, TwoFactorAuth $tfa, AuthThrottle $throttle): int|false
    {
        if (!$this->isTwoFactorPending()) {
            return false;
        }

        /** @var Login $login */
        $login = $this->session->login;
        $nick = (string)$login->login;

        //evaluated before any verification: reaching this stage means holding
        //the password, so an attacker gets no free tries at the code
        $delay = $throttle->getSecondFactorDelay($nick);
        if ($delay > 0) {
            Analog::log(
                'Second factor throttled for `' . $nick . '`, ' . $delay . ' seconds left.',
                Analog::INFO
            );
            $this->flash->addMessage(
                'error_detected',
                _T("Too many failed attempts. Please try again later.")
            );
            return false;
        }

        $secret = $tfa->storeFor($login);
        if (!$secret->isEnabled()) {
            //removed while this session was mid-challenge
            Analog::log(
                'No enabled second factor for ' . $secret->getOwner() . ' during challenge',
                Analog::WARNING
            );
            $throttle->recordSecondFactorFailure($nick);
            $login->logOut();
            unset($this->session->login);
            $this->flash->addMessage('error_detected', _T("Two-factor authentication failed."));
            return false;
        }

        $accepted = $tfa->verify($secret, $code)
            || ($secret instanceof TwoFactorSecret && $secret->consumeRecoveryCode($code));

        if (!$accepted) {
            $throttle->recordSecondFactorFailure($nick);
            $this->history->add(_T("Second factor failed"), $nick);
            $this->flash->addMessage('error_detected', _T("Two-factor authentication failed."));
            return false;
        }

        //the authentication is only complete now, so this is where the counters
        //of both stages are cleared
        $throttle->recordSuccess($nick);
        $login->validateTwoFactor();
        $this->session->login = $login;
        $this->history->add(_T('Login'));

        return $login->id;
    }

    /**
     * Log out current member
     */
    public function logout(): void
    {
        $this->login->logout();
        $this->session->login = $this->login;
        $this->history->add(_T('Logout'));
    }

    /**
     * Get user data
     *
     * @param int      $id     User ID
     * @param string   $acl    Requested authorization
     * @param string[] $scopes Scopes
     * @param bool     $legacy Legacy mode for data
     *
     * @return array<string, mixed>
     * @throws UserAuthorizationException
     * @throws \Throwable
     */
    public function getUserData(int $id, string $acl, array $scopes, bool $legacy = false): array
    {
        $member = $this->factory->make(Adherent::class);
        if (!$member->load($id)) {
            throw new UserAuthorizationException(_T('User not found.', 'oauth2'));
        }

        //data are sent to client applications, that do not share member's session
        $current_lang = $this->i18n->getID();
        if ($member->language && $member->language !== $current_lang) {
            $this->i18n->changeLanguage($member->language);
        }
        try {
            return $this->buildUserData(member: $member, acl: $acl, scopes: $scopes, legacy: $legacy);
        } finally {
            if ($this->i18n->getID() !== $current_lang) {
                $this->i18n->changeLanguage($current_lang);
            }
        }
    }

    /**
     * Build user data, in current language
     *
     * @param Adherent $member Member
     * @param string   $acl    Requested authorization
     * @param string[] $scopes Scopes
     * @param bool     $legacy Legacy mode for data
     *
     * @return array<string, mixed>
     * @throws UserAuthorizationException
     * @throws \Throwable
     */
    private function buildUserData(Adherent $member, string $acl, array $scopes, bool $legacy): array
    {
        //check active member? Covers $acl === self::AUTH_ACTIVE
        if (!$member->isActive()) {
            throw new UserAuthorizationException(_T("Sorry, you can't login because you are not an active member.", "oauth2"));
        }

        //check email
        if (!filter_var($member->email, FILTER_VALIDATE_EMAIL)) {
            throw new UserAuthorizationException(_T("Sorry, you can't login. Please, add an email address to your account.", 'oauth2'));
        }

        if ($acl === self::AUTH_TEAMONLY) {
            if (!$member->isAdmin() && !$member->isStaff() && !$member->isGroupManager(group_name: null)) {
                throw new UserAuthorizationException(
                    _T("Sorry, you can't login because you are not a team member.", 'oauth2')
                );
            }
        }

        if ($acl === self::AUTH_UPTODATE) {
            if (!$member->isUp2Date()) {
                throw new UserAuthorizationException(
                    _T("Sorry, you can't login because you are not an up-to-date member.", 'oauth2')
                );
            }
        }

        $default_scope = array_search('member', $scopes, strict: true);
        if ($default_scope !== false) {
            unset($scopes[$default_scope]);
        } else {
            throw new UserAuthorizationException(
                sprintf(
                    _T('Default scope (%s) has not been authorized.', 'oauth2'),
                    'member'
                )
            );
        }

        $login = $member->login;

        if ($legacy === true) {
            //FIXME: I really doubt reworking names is a good idea outside a specific usage
            $nameExplode = preg_split('/[\\s,-]+/', $member->name);
            if (count($nameExplode) > 0) {
                $nameFPart = $nameExplode[0];
                //too short?
                if (mb_strlen($nameFPart) < 4 && count($nameExplode) > 1) {
                    $nameFPart .= $nameExplode[1];
                }
            } else {
                $nameFPart = $member->name;
            }

            //Normalized format s.name (example mail usage : s.name@xxxx.xx )
            //FIXME: why don't use email directly?
            $login = sprintf(
                '%s.%s',
                mb_substr(self::stripAccents($member->surname), 0, 1),
                self::stripAccents($nameFPart)
            );
        }

        //FIXME: be compliant with OpenID-Connect (see https://openid.net/specs/openid-connect-core-1_0.html#StandardClaims)
        $oauth_data = [
            'id' => $member->id,
            'sub' => (string)$member->id, //drupal / OpenID-Connect
            'identifier' => $member->id, //nextcloud
            'name' => $member->sfullname, //OpenID-Connect
            'displayName' => $member->sname,
            'username' => $login,
            'userName' => $login,
            'email' => $member->email,
            'mail' => $member->email,
            'locale' => $member->language, //OpenID-Connect
            'language' => $member->language,
            'status' => $member->status
        ];

        //member:personal
        if (in_array('member:personal', $scopes)) {
            //raw value: formatted dates follow current language
            $oauth_data['birthdate'] = $member->rbirthdate;
            $oauth_data['birthplace'] = $member->birth_place;
            $oauth_data['job'] = $member->job;
            $oauth_data['gender'] = $member->sgender;
            $oauth_data['gpgid'] = $member->gnupgid;
        }

        //member:localization
        if (in_array('member:localization', $scopes) || in_array('member:localization:precise', $scopes)) {
            $address = new \stdClass();

            if (in_array('member:localization:precise', $scopes)) {
                $formatted = $member->getAddress();
                if ($member->getZipcode() || $member->getTown()) {
                    $formatted .= "\r\n\r\n";
                    if ($member->getZipcode()) {
                        $formatted .= $member->getZipcode() . ' ';
                    }
                    if ($member->getTown()) {
                        $formatted .= $member->getTown();
                    }
                }
                if ($member->getRegion()) {
                    $formatted .= "\r\n" . $member->getRegion();
                }
                if ($member->getCountry()) {
                    $formatted .= "\r\n" . $member->getCountry();
                }

                $address->formatted = $formatted;
                $address->street_address = $member->getAddress();
            }
            $address->locality = $member->getTown();
            $address->region = $member->getRegion();
            $address->postal_code = $member->getZipcode();
            $address->country = $member->getCountry();
            $oauth_data['address'] = $address;
        }

        //member:phones
        if (in_array('member:phones', $scopes)) {
            if ($member->phone) {
                $oauth_data['phone'] = $member->phone;
            }
            if ($member->gsm) {
                if ($member->phone) {
                    $oauth_data['mobile_phone'] = $member->gsm;
                } else {
                    $oauth_data['phone'] = $member->gsm;
                }
            }
        }

        //member:socials
        if (in_array('member:socials', $scopes)) {
            $socials = Social::getListForMember($this->zdb, $member->id);
            foreach ($socials as $social) {
                $oauth_data['socials'][$social->type] = $social->url;
            }
        }

        //member:groups
        if (in_array('member:groups', $scopes)) {
            $oauth_data['groups'] = $this->getUserGroups($member, $legacy);
        }

        //member:due_date
        if (in_array('member:due_date', $scopes)) {
            $oauth_data['due_date'] = $member->rdue_date;
        }

        return $oauth_data;
    }

    /**
     * Comma separated groups names
     *
     * @param Adherent $member Member
     * @param bool     $legacy Legacy mode for data
     *
     * @return string[]
     */
    private function getUserGroups(Adherent $member, bool $legacy = false): array
    {
        $groups = array_map(
            fn($group) => $group->getName(),
            array_values($member->getGroups())
        );

        //untranslated: groups are mapped by client applications, they must not depend on language
        $status = new Status($this->zdb);
        $groups[] = (string)$status->getLabel($member->status, translated: false);

        if ($member->isAdmin()) {
            $groups[] = 'admin';
        }

        if ($member->isStaff()) {
            $groups[] = 'staff';
        }

        if (count($member->getManagedGroups()) > 0) {
            $groups[] = 'groupmanager';
        }

        if ($member->isUp2Date()) {
            $groups[] = 'uptodate';
        }

        if ($legacy === true) {
            //Add externals groups (free text in info_adh)
            //Example #GROUPS:compta;accueil#
            if (
                preg_match(
                    pattern: '/#GROUPS:([^#]*([^#]*))#/mui',
                    subject: $member->others_infos_admin,
                    matches: $matches,
                    flags: PREG_OFFSET_CAPTURE
                )
            ) {
                $g = $matches[1][0];
                $groups = array_merge($groups, explode(';', $g));
            }

            //Reformat group with strtolower, remove whites & slashs
            foreach ($groups as &$group) {
                $group = trim($group);
                $group = str_replace([' ', '/', '(', ')'], ['_', '', '', ''], $group);
                $group = str_replace('__', '_', $group);
                $group = self::stripAccents($group);
            }
            unset($group);
        }

        return $groups;
    }

    /**
     * Get required authorizations
     *
     * @param Config $config Config instance
     */
    public static function getAuthorization(Config $config, string $client_id): string
    {
        $acl = self::AUTH_TEAMONLY;
        $conf_acls = $config->get($client_id . '.authorize');

        if ($conf_acls === null) {
            //not set: use default
            return $acl;
        }

        if (!in_array($conf_acls, self::getKnownAuthorizations(), strict: true)) {
            Analog::log(
                sprintf(
                    'Invalid authorization "%1$s" for client "%2$s"',
                    $conf_acls,
                    $client_id
                ),
                Analog::ERROR
            );
        } else {
            $acl = $conf_acls;
        }

        return $acl;
    }

    /**
     * Merge requested and configured scopes
     *
     * @param ?Config         $config           Config instance
     * @param string          $client_id        Client app identifier
     * @param string[]|string $requested_scopes Requested scopes from query string
     * @param bool            $with_default     Add default scope
     *
     * @return string[]
     */
    public static function mergeScopes(
        ?Config $config,
        string $client_id,
        array|string $requested_scopes,
        bool $with_default = false
    ): array {
        $scopes = [];

        //add default scope if requested
        if ($with_default === true) {
            $scopes[] = 'member';
        }

        //handle requested scopes
        if (!is_array($requested_scopes)) {
            $requested_scopes = str_replace([';', ','], ' ', $requested_scopes);
            $requested_scopes = preg_split(pattern: '/ /', subject: $requested_scopes, limit: -1, flags: PREG_SPLIT_NO_EMPTY);
        }
        $scopes = array_merge($scopes, $requested_scopes);

        if ($config !== null) {
            //handle config scopes
            $conf_scopes = $config->get($client_id . '.scopes');
            if ($conf_scopes) {
                if (!is_array($conf_scopes)) {
                    $conf_scopes = str_replace([';', ','], ' ', $conf_scopes);
                    $conf_scopes = explode(' ', $conf_scopes);
                }
                $scopes = array_merge($scopes, $conf_scopes);
            }
        }

        $scopes = array_map(strtolower(...), $scopes);
        $scopes = array_values(array_unique($scopes));
        Debug::log('Scopes: ' . implode(' ', $scopes));

        return $scopes;
    }

    /**
     * Strips accented characters, lower string
     */
    public static function stripAccents(string $str): string
    {
        return mb_strtolower(
            transliterator_transliterate(
                "Any-Latin; Latin-ASCII; [^a-zA-Z0-9\.\ \-_] Remove;",
                $str
            )
        );
    }

    /**
     * Know authorizations
     *
     * @return string[]
     */
    public static function getKnownAuthorizations(): array
    {
        return [
            static::AUTH_TEAMONLY,
            static::AUTH_UPTODATE,
            static::AUTH_ACTIVE
        ];
    }
}
