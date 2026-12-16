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
use Galette\Core\AuthThrottle;
use Galette\Core\TwoFactorAuth;
use GaletteOAuth2\Authorization\UserAuthorizationException;
use GaletteOAuth2\Authorization\UserHelper;
use GaletteOAuth2\Repositories\ClientRepository;
use GaletteOAuth2\Tools\Config;
use GaletteOAuth2\Tools\Debug;
use RKA\Session;
use Slim\Psr7\Request;
use Slim\Psr7\Response;

/**
 * Controller for Login
 *
 * @author Manuel Hervouet <manuelh78dev@ik.me>
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
final class LoginController extends AbstractPluginController
{
    /**
     * @var array<string, mixed>
     */
    #[Inject("Plugin Galette OAuth2")]
    protected array $module_info;
    #[Inject]
    protected Config $config;
    #[Inject]
    protected ClientRepository $clientRepository;
    #[Inject]
    protected UserHelper $userHelper;
    #[Inject("oauth_session")]
    protected Session $session;

    /**
     * Display login form
     *
     * @param Request  $request  Received request
     * @param Response $response Response instance
     */
    #[Route(name: 'oauth2_login', pattern: '/login', requiresAuth: false)]
    public function login(Request $request, Response $response): Response
    {
        Debug::logRequest('login()', $request);

        $redirect_url = $request->getQueryParams()['redirect_url'] ?? false;

        //FIXME: redirect URL seems required: session request_args is considered as existing in self::prepareVarsForm()
        if ($redirect_url) {
            $url = urldecode($redirect_url);
            $url_query = parse_url($url, PHP_URL_QUERY);
            parse_str($url_query, $url_args);
            $this->session->request_args = $url_args;
        }

        /** @phpstan-ignore-next-line */
        if (OAUTH2_DEBUGSESSION) {
            Debug::log('GET _SESSION = ' . Debug::printVar($this->session));
        }

        // Validate client_id before displaying login form
        $vars = $this->prepareVarsForm($request);
        if ($vars === null) {
            return $response
                ->withStatus(302)
                ->withHeader(
                    'Location',
                    $this->routeparser->urlFor(
                        OAUTH2_PREFIX . '_error',
                        [],
                        ['message' => _T('Unknown client application', 'oauth2')]
                    )
                );
        }

        // display page
        $this->view->render(
            $response,
            $this->getTemplate(OAUTH2_PREFIX . '_login'),
            $vars
        );
        return $response;
    }

    /**
     * Do login
     *
     * @param Request      $request  Received request
     * @param Response     $response Response instance
     * @param AuthThrottle $throttle Authentication throttle
     */
    #[Route(name: 'oauth2_doLogin', pattern: '/login', methods: 'POST', requiresAuth: false)]
    public function doLogin(Request $request, Response $response, AuthThrottle $throttle): Response
    {
        /** @phpstan-ignore-next-line */
        if (OAUTH2_DEBUGSESSION) {
            Debug::log('POST _SESSION = ' . Debug::printVar($this->session));
        }

        // Get all POST parameters
        $params = (array)$request->getParsedBody();

        //Try login
        //FIXME: for both isLoggedIn and user_id, we can rely on login object stored in session
        $this->session->isLoggedIn = 'no';
        unset($this->session->client_id);
        $nick = (string)($params['login'] ?? '');
        $this->session->user_id = $uid = $this->userHelper->login(
            $nick,
            (string)($params['password'] ?? ''),
            $throttle
        );
        Debug::log("UserHelper::login({$nick}) return '{$uid}'");

        if (false === $uid) {
            return $response
                ->withStatus(302)
                ->withHeader(
                    'Location',
                    $this->routeparser->urlFor(
                        $this->userHelper->isTwoFactorPending()
                            ? OAUTH2_PREFIX . '_twoFactor'
                            : OAUTH2_PREFIX . '_login'
                    )
                );
        }

        return $this->completeLogin($response, $uid);
    }

    /**
     * Display second factor form
     *
     * @param Request  $request  Received request
     * @param Response $response Response instance
     */
    #[Route(name: 'oauth2_twoFactor', pattern: '/two-factor', requiresAuth: false)]
    public function twoFactor(Request $request, Response $response): Response
    {
        Debug::logRequest('twoFactor()', $request);

        if (!$this->userHelper->isTwoFactorPending()) {
            return $response
                ->withStatus(302)
                ->withHeader('Location', $this->routeparser->urlFor(OAUTH2_PREFIX . '_login'));
        }

        $this->view->render(
            $response,
            $this->getTemplate(OAUTH2_PREFIX . '_two_factor'),
            [
                'page_title' => _T("Two-factor authentication"),
                'prefix' => OAUTH2_PREFIX
            ]
        );
        return $response;
    }

    /**
     * Check second factor
     *
     * @param Request       $request  Received request
     * @param Response      $response Response instance
     * @param TwoFactorAuth $tfa      Second factor service
     * @param AuthThrottle  $throttle Authentication throttle
     */
    #[Route(name: 'oauth2_doTwoFactor', pattern: '/two-factor', methods: 'POST', requiresAuth: false)]
    public function doTwoFactor(
        Request $request,
        Response $response,
        TwoFactorAuth $tfa,
        AuthThrottle $throttle
    ): Response {
        $params = $request->getParsedBody();
        $code = is_array($params) ? ($params['code'] ?? '') : '';
        $code = is_scalar($code) ? trim((string)$code) : '';

        $this->session->isLoggedIn = 'no';
        unset($this->session->client_id);
        $this->session->user_id = $uid = $this->userHelper->verifySecondFactor($code, $tfa, $throttle);
        Debug::log("UserHelper::verifySecondFactor() return '{$uid}'");

        if (false === $uid) {
            return $response
                ->withStatus(302)
                ->withHeader(
                    'Location',
                    $this->routeparser->urlFor(
                        $this->userHelper->isTwoFactorPending()
                            ? OAUTH2_PREFIX . '_twoFactor'
                            : OAUTH2_PREFIX . '_login'
                    )
                );
        }

        return $this->completeLogin($response, $uid);
    }

    /**
     * Check rights of an authenticated member, then go on with authorization
     *
     * @param Response $response Response instance
     * @param int      $uid      Member ID
     */
    private function completeLogin(Response $response, int $uid): Response
    {
        try {
            $client_id = $this->session->request_args['client_id'];
            $this->userHelper->getUserData(
                id: $uid,
                acl: UserHelper::getAuthorization($this->config, $client_id),
                scopes: UserHelper::mergeScopes(
                    config: $this->config,
                    client_id: $client_id,
                    requested_scopes: $this->session->request_args['scope'] ?? [],
                    with_default: true
                ),
                legacy: (bool)$this->config->get($client_id . '.legacy_data', default: false)
            );
        } catch (UserAuthorizationException $e) {
            $this->userHelper->logout();
            Debug::log('login() check rights error ' . $e->getMessage());

            $this->flash->addMessage(
                'error_detected',
                $e->getMessage()
            );
            return $response
                ->withStatus(302)
                ->withHeader(
                    'Location',
                    $this->routeparser->urlFor(OAUTH2_PREFIX . '_login')
                );
        }

        //new session identifier once logged in
        Session::regenerate();
        //FIXME: for both isLoggedIn and user_id, we can rely on login object stored in session
        $this->session->isLoggedIn = 'yes';
        $this->session->client_id = $client_id;

        // User is logged in, redirect them to authorize
        $url_params = [
            'response_type' => $this->session->request_args['response_type'],
            'client_id' => $this->session->request_args['client_id'],
            'scope' => $this->session->request_args['scope'] ?? [],
            'redirect_uri' => $this->session->request_args['redirect_uri'],
        ];
        if (isset($this->session->request_args['state'])) {
            $url_params['state'] = $this->session->request_args['state'];
        }

        $url = $this->routeparser->urlFor(OAUTH2_PREFIX . '_authorize', [], $url_params);

        $response = new Response();

        return $response->withHeader('Location', $url)
            ->withStatus(302);
    }

    /**
     * Log the member out, then redirect to the client
     */
    #[Route(name: 'oauth2_logout', pattern: '/logout', methods: ['GET', 'POST'], requiresAuth: false)]
    public function logout(Request $request, Response $response): Response
    {
        Debug::logRequest('logout()', $request);
        $this->userHelper->logout();

        //read client before cleaning session
        $client_id = $this->session->client_id ?? $this->session->request_args['client_id'] ?? null;

        unset(
            $this->session->user_id,
            $this->session->isLoggedIn,
            $this->session->client_id,
            $this->session->request_args
        );
        session_destroy();

        $redirect_logout = $this->routeparser->urlFor('slash');
        if ($client_id !== null) {
            $redirect_logout = $this->config->get("{$client_id}.redirect_logout", $redirect_logout);
            Debug::log("logout():url_logout for client:'{$client_id}' = '{$redirect_logout}'");
        }

        //Add an url redirection in config.yml: $client_id:   redirect_logout:"https:\\xxx");
        return $response->withHeader('Location', $redirect_logout)->withStatus(302);
    }

    /**
     * Display error page
     *
     * @param Request  $request  Received request
     * @param Response $response Response instance
     */
    #[Route(name: 'oauth2_error', pattern: '/error', requiresAuth: false)]
    public function error(Request $request, Response $response): Response
    {
        Debug::logRequest('error()', $request);

        $error_message = $request->getQueryParams()['message'] ?? _T('An error occurred', 'oauth2');

        $this->view->render(
            $response,
            $this->getTemplate(OAUTH2_PREFIX . '_error'),
            [
                'page_title' => _T('OAuth2 error', 'oauth2'),
                'error_message' => $error_message
            ]
        );
        return $response;
    }

    /**
     * Prepare login form variables, null if client is invalid
     *
     * @param Request $request Received request
     *
     * @return ?array<string, string>
     */
    private function prepareVarsForm(Request $request): ?array
    {
        $client_id = $this->session->request_args['client_id'] ?? null;

        // Validate client_id exists
        if ($client_id === null || $client_id === '') {
            Analog::log(
                sprintf(
                    'OAuth2: Missing client_id in request from IP %s',
                    $request->getServerParams()['REMOTE_ADDR'] ?? 'unknown'
                ),
                Analog::WARNING
            );
            return null;
        }

        // Check if client exists in configuration
        if (!$this->clientRepository->clientExists($client_id)) {
            Analog::log(
                sprintf(
                    'OAuth2: Invalid client_id "%s" in request from IP %s',
                    $client_id,
                    $request->getServerParams()['REMOTE_ADDR'] ?? 'unknown'
                ),
                Analog::WARNING
            );
            return null;
        }

        $server_title = $this->config->get('global.title', 'Galette');
        $sign_in_with = sprintf(
            _T('Sign in with %s', 'oauth2'),
            $server_title
        );
        $application = $this->config->get("{$client_id}.title", '');
        $page_title = sprintf(
            _T('Sign in to %s', 'oauth2'),
            $application
        );

        return [
            'sign_in_with' => $sign_in_with,
            'page_title' => $page_title,
            'prefix' => OAUTH2_PREFIX
        ];
    }
}
