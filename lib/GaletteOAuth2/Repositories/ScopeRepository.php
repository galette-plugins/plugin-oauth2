<?php

/**
 * This file is part of Galette OAuth2 plugin (https://galette-plugins.github.io/plugin-oauth2/).
 * SPDX-FileCopyrightText: Copyright © 2021-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteOAuth2\Repositories;

use Analog\Analog;
use GaletteOAuth2\Entities\ScopeEntity;
use League\OAuth2\Server\Entities\ClientEntityInterface;
use League\OAuth2\Server\Entities\ScopeEntityInterface;
use League\OAuth2\Server\Repositories\ScopeRepositoryInterface;

use function array_key_exists;

/**
 * Scope repository
 *
 * @author Manuel Hervouet <manuelh78dev@ik.me>
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
final class ScopeRepository implements ScopeRepositoryInterface
{
    /**
     * Known scopes, with their description
     *
     * @return array<string, array{description: string}>
     */
    public static function knownScopes(): array
    {
        return [
            'member' => [
                'description' => _T('Access to your member basic information: name, login, email, language, status', 'oauth2'),
            ],
            'member:personal' => [
                'description' => _T('Access to more precise personal data: birth date, job, gender, birth place, GnuPG ID', 'oauth2'),
            ],
            'member:localization' => [
                'description' => _T('Access to your localization data: zipcode, town, region, country', 'oauth2'),
            ],
            'member:localization:precise' => [
                'description' => _T('Access to your precise localization data: full address', 'oauth2'),
            ],
            'member:phones' => [
                'description' => _T('Access to your phone numbers', 'oauth2'),
            ],
            'member:socials' => [
                'description' => _T('Access to your social networks data', 'oauth2'),
            ],
            'member:groups' => [
                'description' => _T('Access to the groups you belong to', 'oauth2'),
            ],
            'member:due_date' => [
                'description' => _T('Access to your due date', 'oauth2'),
            ]
        ];
    }

    /**
     * Get a known scope from its identifier
     */
    public function getScopeEntityByIdentifier(string $scopeIdentifier): ?ScopeEntityInterface
    {
        $scopes = static::knownScopes();
        if (array_key_exists($scopeIdentifier, $scopes) === false) {
            Analog::log(
                'Unknown scope identifier: ' . $scopeIdentifier,
                Analog::ERROR
            );
            return null;
        }

        $scope = new ScopeEntity();
        $scope->setIdentifier($scopeIdentifier);

        return $scope;
    }

    /**
     * Keep the requested scopes, whatever the grant and the client
     */
    public function finalizeScopes(
        array $scopes,
        string $grantType,
        ClientEntityInterface $clientEntity,
        ?string $userIdentifier = null,
        ?string $authCodeId = null
    ): array {
        return $scopes;
    }
}
