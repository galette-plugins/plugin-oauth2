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
use Exception;
use Galette\Controllers\AbstractPluginController;
use Galette\Controllers\Attributes\Route;
use Galette\Core\Csp;
use GaletteOAuth2\Authorization\UserHelper;
use GaletteOAuth2\Entities\UserEntity;
use GaletteOAuth2\Middleware\Authentication;
use GaletteOAuth2\Repositories\ScopeRepository;
use GaletteOAuth2\Tools\Config;
use GaletteOAuth2\Tools\Debug;
use League\OAuth2\Server\AuthorizationServer;
use League\OAuth2\Server\Exception\OAuthServerException;
use League\OAuth2\Server\RequestTypes\AuthorizationRequestInterface;
use Psr\Http\Message\ResponseInterface;
use RKA\Session;
use Slim\Psr7\Request;
use Slim\Psr7\Response;

/**
 * Controller for authorization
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
    protected Config $config;
    #[Inject("oauth_session")]
    protected Session $session;
    #[Inject]
    protected AuthorizationServer $server;
    #[Inject]
    protected ScopeRepository $scopeRepository;
    #[Inject]
    protected Csp $csp;

    /**
     * Display authorization form
     */
    #[Route(name: 'oauth2_authorize', pattern: '/authorize', requiresAuth: false, middleware: [Authentication::class])]
    public function authorize(Request $request, Response $response): Response|ResponseInterface
    {
        Debug::logRequest('authorization/authorize()', $request);


        try {
            $queryParams = $request->getQueryParams();
            $client_id = $queryParams['client_id'];

            // Validate the HTTP request and return an AuthorizationRequest object.
            // The auth request object can be serialized into a user's session
            $authRequest = $this->server->validateAuthorizationRequest($request);
            $this->allowClientFormTarget($authRequest);

            $user = new UserEntity();
            //FIXME: for both isLoggedIn and user_id, we can rely on login object stored in session
            $user->setIdentifier((string)$this->session->user_id);
            $authRequest->setUser($user);

            $server_title = $this->config->get('global.title', 'Galette');
            $sign_in_with = sprintf(
                _T('Sign in with %s', 'oauth2'),
                $server_title
            );
            $application = $this->config->get("{$client_id}.title", 'noname');
            $page_title = sprintf(
                _T('%s is requesting access to the following details', 'oauth2'),
                $application
            );
            $scopes = UserHelper::mergeScopes(
                config: $this->config,
                client_id: $client_id,
                requested_scopes: $queryParams['scope'] ?? [],
                with_default: true
            );
            //unknown scopes, from a configuration typo for example, cannot be granted
            $scopes = array_values(array_intersect($scopes, array_keys(ScopeRepository::knownScopes())));

            $this->view->render(
                $response,
                $this->getTemplate(OAUTH2_PREFIX . '_authorize'),
                [
                    'sign_in_with' => $sign_in_with,
                    'page_title' => $page_title,
                    'requested_scopes' => $scopes,
                    'known_scopes' => ScopeRepository::knownScopes(),
                    'queryParams' => $queryParams,
                    'querystring' => $request->getUri()->getQuery()
                ]
            );
            return $response;
        } catch (OAuthServerException $exception) {
            return $exception->generateHttpResponse($response);
        } catch (Exception $exception) {
            return $this->errorResponse($response, $exception);
        }
    }

    /**
     * Proceed authorization
     */
    #[Route(name: 'oauth2_doAuthorize', pattern: '/authorize', methods: 'POST', requiresAuth: false, middleware: [Authentication::class])]
    public function doAuthorize(Request $request, Response $response): Response|ResponseInterface
    {
        Debug::logRequest('authorization/doAuthorize()', $request);


        try {
            $params = (array)$request->getParsedBody();
            $queryParams = $request->getQueryParams();

            // Validate the HTTP request and return an AuthorizationRequest object.
            // The auth request object can be serialized into a user's session
            $authRequest = $this->server->validateAuthorizationRequest($request);
            $user = new UserEntity();
            //FIXME: for both isLoggedIn and user_id, we can rely on login object stored in session
            $user->setIdentifier((string)$this->session->user_id);
            $authRequest->setUser($user);

            // Once the user has approved or denied the client update the status
            // (true = approved, false = denied)
            if (isset($params['approve'])) {
                $authRequest->setAuthorizationApproved(true);
                $scopes = UserHelper::mergeScopes(
                    config: null,
                    client_id: $queryParams['client_id'],
                    requested_scopes: $params['scopes'] ?? [],
                    with_default: true
                );
                $req_scopes = [];
                foreach ($scopes as $scope) {
                    $scope_entity = $this->scopeRepository->getScopeEntityByIdentifier($scope);
                    if ($scope_entity !== null) {
                        $req_scopes[] = $scope_entity;
                    }
                }
                $authRequest->setScopes($req_scopes);
            } else {
                //refused: client will be redirected with an access_denied error
                $authRequest->setAuthorizationApproved(false);
            }

            // Return the HTTP redirect response
            $r = $this->server->completeAuthorizationRequest($authRequest, $response);
            Analog::log(
                'authorization/doAuthorize() exit ok',
                Analog::DEBUG
            );

            return $r;
        } catch (OAuthServerException $exception) {
            return $exception->generateHttpResponse($response);
        } catch (Exception $exception) {
            return $this->errorResponse($response, $exception);
        } finally {
            $this->login->logout();
        }
    }

    /**
     * Issue an access token
     */
    #[Route(name: 'oauth2_token', pattern: '/access_token', methods: 'POST', requiresAuth: false)]
    public function token(Request $request, Response $response): Response|ResponseInterface
    {
        Debug::logRequest('authorization/token()', $request);

        try {
            // Try to respond to the access token request
            $r = $this->server->respondToAccessTokenRequest($request, $response);
            Debug::log('authorization/token() exit ok');

            return $r;
        } catch (OAuthServerException $exception) {
            Debug::log('authorization/OAuthServerException: ' . $exception->getMessage());
            // All instances of OAuthServerException can be converted to a PSR-7 response
            return $exception->generateHttpResponse($response);
        } catch (Exception $exception) {
            // Catch unexpected exceptions
            return $this->errorResponse($response, $exception);
        }
    }

    /**
     * Allow the consent form to redirect to the client
     *
     * Browsers apply the form-action directive to redirections that follow a form submission;
     * only the origin of the redirect URI the authorization server validated is allowed, on this page.
     */
    private function allowClientFormTarget(AuthorizationRequestInterface $authRequest): void
    {
        $redirect_uri = $authRequest->getRedirectUri();
        if ($redirect_uri === null) {
            $client_uris = $authRequest->getClient()->getRedirectUri();
            $redirect_uri = is_array($client_uris) ? ($client_uris[0] ?? '') : $client_uris;
        }

        $parts = parse_url($redirect_uri);
        if (!is_array($parts) || !isset($parts['scheme'], $parts['host'])) {
            return;
        }
        $this->csp->addSource(
            'form-action',
            strtolower($parts['scheme']) . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '')
        );
    }

    /**
     * Log an unexpected error, without disclosing its details
     */
    private function errorResponse(Response $response, Exception $exception): ResponseInterface
    {
        Analog::log(
            'OAuth2 error: ' . $exception->getMessage() . "\n" . $exception->getTraceAsString(),
            Analog::ERROR
        );
        $response->getBody()->write(_T('An error occurred', 'oauth2'));

        return $response->withStatus(500);
    }
}
