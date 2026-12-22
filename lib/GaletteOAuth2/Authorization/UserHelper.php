<?php

/**
 * This file is part of Galette OAuth2 plugin (https://galette-plugins.github.io/plugin-oauth2/).
 * SPDX-FileCopyrightText: Copyright © 2021-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteOAuth2\Authorization;

use Galette\Core\Db;
use Galette\Core\I18n;
use Galette\Core\ObjectFactory;
use Galette\Entity\Adherent;
use Galette\Entity\OAuthClient;
use Galette\Entity\Social;
use Galette\Entity\Status;
use Galette\OAuth\MemberAccess;
use Galette\OAuth\OpenIdProvider;

use function Safe\preg_match;
use function Safe\preg_split;

/**
 * Data of a member, as applications of the plugin know them
 *
 * Scopes are the ones of Galette.
 *
 * @author Manuel Hervouet <manuelh78dev@ik.me>
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
final readonly class UserHelper
{
    /**
     * Constructor
     */
    public function __construct(
        private Db $zdb,
        private I18n $i18n,
        private ObjectFactory $factory,
        private MemberAccess $access
    ) {
    }

    /**
     * Get the scopes to ask for an application
     *
     * There is no identity token: applications of the plugin do not know of it,
     * and it requires the address of Galette to be set.
     *
     * @param OAuthClient $client Application
     *
     * @return list<string> Empty when it is not meant to sign members in
     */
    public static function getScopes(OAuthClient $client): array
    {
        $scopes = array_intersect($client->getScopes(), OpenIdProvider::SCOPES);
        return in_array(OpenIdProvider::SCOPE_PROFILE, $scopes, strict: true)
            ? array_values(array_diff($scopes, [OpenIdProvider::SCOPE_OPENID]))
            : [];
    }

    /**
     * Get user data
     *
     * @param int          $id     User ID
     * @param OAuthClient  $client Application
     * @param list<string> $scopes Scopes
     * @param bool         $legacy Legacy mode for data
     *
     * @return array<string, mixed>
     * @throws UserAuthorizationException
     */
    public function getUserData(int $id, OAuthClient $client, array $scopes, bool $legacy = false): array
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
            $this->checkAccess($member, $client, $scopes);
            return $this->buildUserData(member: $member, scopes: $scopes, legacy: $legacy);
        } finally {
            if ($this->i18n->getID() !== $current_lang) {
                $this->i18n->changeLanguage($current_lang);
            }
        }
    }

    /**
     * Check a member can use an application
     *
     * @param Adherent     $member Member
     * @param OAuthClient  $client Application
     * @param list<string> $scopes Scopes
     *
     * @throws UserAuthorizationException
     */
    private function checkAccess(Adherent $member, OAuthClient $client, array $scopes): void
    {
        if (!$member->isActive()) {
            throw new UserAuthorizationException(_T("Sorry, you can't login because you are not an active member.", "oauth2"));
        }

        if (
            in_array(OpenIdProvider::SCOPE_EMAIL, $scopes, strict: true)
            && filter_var($member->email, FILTER_VALIDATE_EMAIL) === false
        ) {
            throw new UserAuthorizationException(_T("Sorry, you can't login. Please, add an email address to your account.", 'oauth2'));
        }

        if (!$this->access->isAllowed($client, (int)$member->id)) {
            throw new UserAuthorizationException(
                $client->getAccessLevel() === OAuthClient::ACCESS_UP_TO_DATE
                    ? _T("Sorry, you can't login because you are not an up-to-date member.", 'oauth2')
                    : _T("Sorry, you can't login because you are not a team member.", 'oauth2')
            );
        }

        if (!in_array(OpenIdProvider::SCOPE_PROFILE, $scopes, strict: true)) {
            throw new UserAuthorizationException(
                sprintf(
                    _T('Default scope (%s) has not been authorized.', 'oauth2'),
                    OpenIdProvider::SCOPE_PROFILE
                )
            );
        }
    }

    /**
     * Build user data, in current language
     *
     * @param Adherent     $member Member
     * @param list<string> $scopes Scopes
     * @param bool         $legacy Legacy mode for data
     *
     * @return array<string, mixed>
     */
    private function buildUserData(Adherent $member, array $scopes, bool $legacy): array
    {
        $login = $legacy ? self::getLegacyLogin($member) : $member->login;
        $data = [
            'id' => $member->id,
            'sub' => (string)$member->id, //drupal / OpenID-Connect
            'identifier' => $member->id, //nextcloud
            'name' => $member->sfullname, //OpenID-Connect
            'displayName' => $member->sname,
            'username' => $login,
            'userName' => $login,
        ];
        if (in_array(OpenIdProvider::SCOPE_EMAIL, $scopes, strict: true)) {
            $data += [
                'email' => $member->email,
                'mail' => $member->email,
                'email_verified' => $member->isEmailVerified() //wordpress authorizer
            ];
        }
        $data += [
            'locale' => $member->language, //OpenID-Connect
            'language' => $member->language,
            'status' => $member->status
        ];

        foreach ($scopes as $scope) {
            $data += match ($scope) {
                OpenIdProvider::SCOPE_PERSONAL => [
                    //raw value: formatted dates follow current language
                    'birthdate' => $member->rbirthdate,
                    'birthplace' => $member->birth_place,
                    'job' => $member->job,
                    'gender' => $member->sgender,
                    'gpgid' => $member->gnupgid
                ],
                OpenIdProvider::SCOPE_ADDRESS => ['address' => self::getAddress($member)],
                OpenIdProvider::SCOPE_PHONE => self::getPhones($member),
                OpenIdProvider::SCOPE_SOCIALS => $this->getSocials($member),
                OpenIdProvider::SCOPE_MEMBERSHIP => ['due_date' => $member->rdue_date],
                default => []
            };
        }

        $groups = $this->getUserGroups($member, $scopes, $legacy);
        return $groups === null ? $data : $data + ['groups' => $groups];
    }

    /**
     * Get login, as s.name
     *
     * @param Adherent $member Member
     */
    private static function getLegacyLogin(Adherent $member): string
    {
        //FIXME: I really doubt reworking names is a good idea outside a specific usage
        $parts = preg_split('/[\\s,-]+/', $member->name);
        $name = $parts[0];
        //too short?
        if (mb_strlen($name) < 4 && count($parts) > 1) {
            $name .= $parts[1];
        }

        return sprintf(
            '%s.%s',
            mb_substr(self::stripAccents($member->surname), 0, 1),
            self::stripAccents($name)
        );
    }

    /**
     * Get postal address
     *
     * @param Adherent $member Member
     *
     * @return array<string, string>
     */
    private static function getAddress(Adherent $member): array
    {
        $town = trim($member->getZipcode() . ' ' . $member->getTown());
        $formatted = $member->getAddress() . ($town !== '' ? "\r\n\r\n" . $town : '');
        foreach ([$member->getRegion(), $member->getCountry()] as $line) {
            if ($line !== '') {
                $formatted .= "\r\n" . $line;
            }
        }

        return [
            'formatted' => $formatted,
            'street_address' => $member->getAddress(),
            'locality' => $member->getTown(),
            'region' => $member->getRegion(),
            'postal_code' => $member->getZipcode(),
            'country' => $member->getCountry()
        ];
    }

    /**
     * Get phone numbers
     *
     * @param Adherent $member Member
     *
     * @return array<string, string>
     */
    private static function getPhones(Adherent $member): array
    {
        $phones = array_values(array_filter(
            [(string)$member->phone, (string)$member->gsm],
            static fn(string $phone): bool => $phone !== ''
        ));
        return match (count($phones)) {
            0 => [],
            1 => ['phone' => $phones[0]],
            default => ['phone' => $phones[0], 'mobile_phone' => $phones[1]]
        };
    }

    /**
     * Get social networks
     *
     * @param Adherent $member Member
     *
     * @return array<string, array<string, string>>
     */
    private function getSocials(Adherent $member): array
    {
        $socials = [];
        foreach (Social::getListForMember($this->zdb, (int)$member->id) as $social) {
            $socials[$social->type] = $social->url;
        }
        return $socials === [] ? [] : ['socials' => $socials];
    }

    /**
     * Get groups, along with roles: applications of the plugin look for them there
     *
     * @param Adherent     $member Member
     * @param list<string> $scopes Scopes
     * @param bool         $legacy Legacy mode for data
     *
     * @return ?list<string> null when the application has access to none of them
     */
    private function getUserGroups(Adherent $member, array $scopes, bool $legacy): ?array
    {
        $with_groups = in_array(OpenIdProvider::SCOPE_GROUPS, $scopes, strict: true);
        $with_roles = in_array(OpenIdProvider::SCOPE_ROLES, $scopes, strict: true);
        if (!$with_groups && !$with_roles) {
            return null;
        }

        $groups = [];
        if ($with_groups) {
            foreach ($member->getGroups() as $group) {
                $groups[] = (string)$group->getName();
            }
            //untranslated: groups are mapped by client applications, they must not depend on language
            $groups[] = (string)(new Status($this->zdb))->getLabel($member->status, translated: false);
        }
        if ($with_roles) {
            $groups = [...$groups, ...array_keys(array_filter([
                'admin' => $member->isAdmin(),
                'staff' => $member->isStaff(),
                'groupmanager' => $member->getManagedGroups() !== []
            ]))];
        }
        if ($with_groups && $member->isUp2Date()) {
            $groups[] = 'uptodate';
        }

        return $legacy ? self::getLegacyGroups($member, $groups, $with_groups) : $groups;
    }

    /**
     * Add groups written in member information, and rework names
     *
     * @param Adherent     $member      Member
     * @param list<string> $groups      Groups
     * @param bool         $with_groups Whether the application has access to groups
     *
     * @return list<string>
     */
    private static function getLegacyGroups(Adherent $member, array $groups, bool $with_groups): array
    {
        //Example #GROUPS:compta;accueil#
        $matches = [];
        if ($with_groups && preg_match('/#GROUPS:([^#]*)#/mui', (string)$member->others_infos_admin, $matches) === 1) {
            $groups = [...$groups, ...explode(';', $matches[1] ?? '')];
        }

        return array_map(
            static function (string $group): string {
                $group = str_replace([' ', '/', '(', ')'], ['_', '', '', ''], trim($group));
                return self::stripAccents(str_replace('__', '_', $group));
            },
            $groups
        );
    }

    /**
     * Strips accented characters, lower string
     */
    public static function stripAccents(string $str): string
    {
        return mb_strtolower(
            (string)transliterator_transliterate(
                "Any-Latin; Latin-ASCII; [^a-zA-Z0-9\.\ \-_] Remove;",
                $str
            )
        );
    }
}
