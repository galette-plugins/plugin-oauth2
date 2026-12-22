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
use Galette\Controllers\AbstractPluginController;
use Galette\Controllers\Attributes\Route;
use Galette\Entity\OAuthClient;
use Galette\OAuth\Actions\Token;
use Galette\OAuth\OpenIdProvider;
use GaletteOAuth2\Authorization\UserHelper;
use Psr\Http\Message\ResponseInterface;
use Slim\Psr7\Request;
use Slim\Psr7\Response;

/**
 * Addresses applications already know, handled by the authorization server of Galette
 *
 * @author Manuel Hervouet <manuelh78dev@ik.me>
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
final class AuthorizationController extends AbstractPluginController
{
    /**
     * @var array<string, mixed>
     */
    #[Inject("Plugin Galette OAuth2")]
    protected array $module_info;
    #[Inject]
    protected OpenIdProvider $provider;

    /**
     * Send the member to the authorization page of Galette
     *
     * Scopes are the ones of the application, whatever it asks for: their names
     * have changed, and the plugin always added those of its configuration.
     */
    #[Route(name: 'oauth2_authorize', pattern: '/authorize', requiresAuth: false)]
    public function authorize(Request $request, Response $response): Response
    {
        if (!$this->provider->isEnabled()) {
            return $this->unavailable($response);
        }

        $params = $request->getQueryParams();
        $client = $this->findClient($params['client_id'] ?? null);
        $scopes = $client !== null ? UserHelper::getScopes($client) : [];
        if ($client === null || $scopes === []) {
            Analog::log(
                'OAuth2: unknown application; if it was declared in config.yml, import it from the applications page of Galette',
                Analog::WARNING
            );
            return $this->error(
                response: $response,
                message: _T('Unknown client application', 'oauth2'),
                hint: _T('Applications must be imported in Galette by an administrator.', 'oauth2'),
                status: 400
            );
        }

        //applications do not tell who they are when they log members out
        $this->session->oauth2_client_id = $client->getClientId();
        return $this->redirectTo($response, 'oauthAuthorize', ['scope' => implode(' ', $scopes)] + $params);
    }

    /**
     * Issue an access token
     */
    #[Route(name: 'oauth2_token', pattern: '/access_token', methods: 'POST', requiresAuth: false)]
    public function token(Request $request, Response $response, Token $token): ResponseInterface
    {
        $params = (array)$request->getParsedBody();
        //the ones the member agreed to are kept, names sent here are not known any more
        unset($params['scope']);

        return $token($request->withParsedBody($params), $response);
    }

    /**
     * Log out, then go back to the application
     *
     * Galette asks for a confirmation: any page can lead here.
     */
    #[Route(name: 'oauth2_logout', pattern: '/logout', methods: ['GET', 'POST'], requiresAuth: false)]
    public function logout(Request $request, Response $response): Response
    {
        if (!$this->provider->isEnabled()) {
            return $this->unavailable($response);
        }

        $client = $this->findClient(
            $request->getQueryParams()['client_id'] ?? $this->session->oauth2_client_id ?? null
        );
        $params = [];
        if ($client !== null) {
            $params['client_id'] = $client->getClientId();
            $uris = $client->getLogoutUris();
            if ($uris !== []) {
                $params['post_logout_redirect_uri'] = $uris[0];
            }
        }
        return $this->redirectTo($response, 'oauthLogout', $params);
    }

    /**
     * Find an application
     *
     * @param mixed $client_id Identifier, as received
     */
    private function findClient(mixed $client_id): ?OAuthClient
    {
        $client = is_string($client_id) ? OAuthClient::findByClientId($this->zdb, $client_id) : null;
        return $client?->isActive() === true ? $client : null;
    }

    /**
     * Go to a page of Galette
     *
     * @param Response             $response Response
     * @param string               $route    Route name
     * @param array<string, mixed> $params   Query parameters
     */
    private function redirectTo(Response $response, string $route, array $params): Response
    {
        return $response
            ->withStatus(302)
            ->withHeader('Location', $this->routeparser->urlFor($route, [], $params));
    }

    /**
     * Tell members cannot sign in on other sites
     *
     * Galette keeps that enabled while this plugin is active, unless the PHP
     * extension it needs is missing.
     */
    private function unavailable(Response $response): Response
    {
        Analog::log('OAuth2: the "openssl" PHP extension is missing, applications cannot be used', Analog::WARNING);
        return $this->error(
            response: $response,
            message: _T('Signing in on other sites is not available.', 'oauth2'),
            hint: _T('The "openssl" PHP extension must be installed on the server by an administrator.', 'oauth2'),
            status: 503
        );
    }

    /**
     * Display an error
     *
     * @param Response $response Response
     * @param string   $message  What is wrong
     * @param string   $hint     What can be done
     * @param int      $status   HTTP status
     */
    private function error(Response $response, string $message, string $hint, int $status): Response
    {
        $this->view->render(
            $response,
            $this->getTemplate(OAUTH2_PREFIX . '_error'),
            [
                'page_title' => _T('OAuth2 error', 'oauth2'),
                'error_message' => $message,
                'hint' => $hint
            ]
        );
        return $response->withStatus($status);
    }
}
