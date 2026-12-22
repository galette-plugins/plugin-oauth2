<?php

/**
 * This file is part of Galette OAuth2 plugin (https://galette-plugins.github.io/plugin-oauth2/).
 * SPDX-FileCopyrightText: Copyright © 2021-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteOAuth2\Controllers;

use Analog\Analog;
use DI\Attribute\Inject;
use Galette\Api\Middleware\TokenAuthentication;
use Galette\Controllers\AbstractPluginController;
use Galette\Controllers\Attributes\Route;
use Galette\Core\AuthThrottle;
use Galette\Core\History;
use Galette\Entity\ApiToken;
use Galette\Entity\OAuthClient;
use Galette\OAuth\OpenIdProvider;
use GaletteOAuth2\Authorization\UserAuthorizationException;
use GaletteOAuth2\Authorization\UserHelper;
use GaletteOAuth2\Tools\Config;
use League\OAuth2\Server\Exception\OAuthServerException;
use Psr\Http\Message\ResponseInterface;
use Slim\Psr7\Request;
use Slim\Psr7\Response;

use function Safe\preg_match;

/**
 * Controller for API
 *
 * @author Manuel Hervouet <manuelh78dev@ik.me>
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
final class ApiController extends AbstractPluginController
{
    /**
     * @var array<string, mixed>
     */
    #[Inject("Plugin Galette OAuth2")]
    protected array $module_info;
    #[Inject]
    protected Config $config;
    #[Inject]
    protected UserHelper $userHelper;
    #[Inject]
    protected AuthThrottle $throttle;
    #[Inject]
    protected OpenIdProvider $provider;

    /**
     * Get authenticated member information
     */
    #[Route(name: 'oauth2_user', pattern: '/user', requiresAuth: false)]
    public function user(Request $request, Response $response): ResponseInterface
    {
        try {
            $token = $this->getToken($request);
            $client = new OAuthClient($this->zdb, (int)$token->getApplicationId());
            if (!$client->isActive()) {
                throw OAuthServerException::accessDenied('Application has been turned off');
            }
            $data = $this->userHelper->getUserData(
                id: $token->getMemberId(),
                client: $client,
                //only what the member has agreed to
                scopes: array_values($token->getScopes()),
                legacy: $this->config->hasLegacyData($client->getClientId())
            );
        } catch (OAuthServerException $e) {
            // no log: answered to the application
            $answer = $e->generateHttpResponse($response);
            return $e->getHttpStatusCode() === 429
                ? $answer->withHeader('Retry-After', (string)$this->getDelay())
                : $answer;
        } catch (UserAuthorizationException $e) {
            Analog::log('OAuth2: user data refused: ' . $e->getMessage(), Analog::WARNING);
            return $this->withJson($response, ['message' => $e->getMessage()], 401);
        }

        $token->touch();
        return $this->withJson($response, $data)->withHeader('Cache-Control', 'no-store');
    }

    /**
     * Get the token of a request
     *
     * Nobody is logged in: this is a web page for Galette, with a session, that
     * a token must not open.
     *
     * @param Request $request Request
     *
     * @throws OAuthServerException
     */
    private function getToken(Request $request): ApiToken
    {
        $matches = [];
        if (
            !$this->provider->isEnabled()
            || preg_match('/^Bearer\s+(\S+)$/i', $request->getHeaderLine('Authorization'), $matches) !== 1
        ) {
            throw OAuthServerException::accessDenied('Missing "Authorization" header');
        }

        $token = ApiToken::findByTokenEvenExpired($this->zdb, $matches[1] ?? '');
        if ($token === null) {
            $this->countUnknownToken();
        }
        //expired ones are not guesses: the application has to renew them
        if ($token === null || $token->isExpired() || !$token->isFromApplication()) {
            throw OAuthServerException::accessDenied('Access token is not valid');
        }
        return $token;
    }

    /**
     * Count an unknown token, as the API of Galette does
     *
     * Only such tokens are delayed: all members of a site come from its
     * address, and must not be stopped by the token of another one.
     *
     * @throws OAuthServerException When there are too many of them
     */
    private function countUnknownToken(): void
    {
        if ($this->getDelay() > 0) {
            throw new OAuthServerException(
                message: 'Too many invalid tokens, retry later.',
                code: 0,
                errorType: 'temporarily_unavailable',
                httpStatusCode: 429
            );
        }
        $this->throttle->recordEvent(
            scope: AuthThrottle::SCOPE_API_TOKEN_IP,
            identifier: $this->getAddress(),
            attempts: TokenAuthentication::MAX_FAILURES,
            window: TokenAuthentication::WINDOW
        );
    }

    /**
     * Get the time unknown tokens are refused for, in seconds
     */
    private function getDelay(): int
    {
        return $this->throttle->getDelayForEvent(AuthThrottle::SCOPE_API_TOKEN_IP, $this->getAddress());
    }

    /**
     * Get the address unknown tokens are counted for
     */
    private function getAddress(): string
    {
        $address = AuthThrottle::normalizeAddress(History::findUserIPAddress($this->preferences));
        return $address !== '' ? $address : 'unknown';
    }
}
