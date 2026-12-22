<?php

/**
 * This file is part of Galette OAuth2 plugin (https://galette-plugins.github.io/plugin-oauth2/).
 * SPDX-FileCopyrightText: Copyright © 2021-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteOAuth2\Controllers\tests\units;

use Analog\Analog;
use Galette\Api\Middleware\TokenAuthentication;
use Galette\Entity\Adherent;
use Galette\Entity\ApiToken;
use Galette\Entity\OAuthClient;
use Galette\OAuth\PluginImport;
use Galette\Tests\GaletteRoutingTestCase;
use Psr\Http\Message\ResponseInterface;

use function Safe\json_decode;
use function Safe\parse_url;

/**
 * An application set up for version 3 of the plugin, left as it is, once imported in Galette
 *
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
class AuthorizationCodeFlow extends GaletteRoutingTestCase
{
    protected int $seed = 20260926233000;
    protected bool $load_plugins = true;

    private const string CLIENT_ID = 'galette_cli';
    private const string CLIENT_SECRET = 'cli-secret-for-tests';
    private const string REDIRECT_URI = 'http://127.0.0.1:8888/callback';

    /**
     * Set up tests
     */
    public function setUp(): void
    {
        parent::setUp();
        //always set by web servers, failures are counted by address
        $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
        //nothing to enable: Galette does it while the plugin is active
        $this->assertFalse($this->preferences->pref_openid_enabled);
        $import = $this->container->get(PluginImport::class);
        $this->assertSame(3, $import->import($import->read(OAUTH2_CONFIGPATH . '/config.yml')));
    }

    /**
     * Tear down tests
     */
    public function tearDown(): void
    {
        unset($_SERVER['REMOTE_ADDR'], $this->session->oauth2_client_id);
        parent::tearDown();
    }

    /**
     * Log an administrator in
     */
    private function logAdmin(): Adherent
    {
        $member = $this->getAdminMember($this->getMemberOne());
        $data = $this->dataAdherentOne();
        $this->assertTrue($this->login->login($data['login_adh'], $data['mdp_adh']));
        return $member;
    }

    /**
     * Send an authorization request to the address of the plugin
     *
     * @param array<string, string> $params Parameters to change
     */
    private function authorize(array $params = []): ResponseInterface
    {
        return $this->app->handle($this->createRequest(
            route_name: 'oauth2_authorize',
            query_params: $params + [
                'response_type' => 'code',
                'client_id' => self::CLIENT_ID,
                'redirect_uri' => self::REDIRECT_URI,
                'scope' => 'member member:localization',
                'state' => 'flow-state',
            ]
        ));
    }

    /**
     * Get query parameters of the address a response leads to
     *
     * @param ResponseInterface $response Response
     * @param string            $address  Expected address
     *
     * @return array<mixed>
     */
    private function follow(ResponseInterface $response, string $address): array
    {
        $this->assertSame(302, $response->getStatusCode(), (string)$response->getBody());
        $location = $response->getHeaderLine('Location');
        $this->assertSame($address, explode('?', $location)[0]);
        parse_str((string)parse_url($location, PHP_URL_QUERY), $params);
        return $params;
    }

    /**
     * Get an authorization code: the member agrees on the page of Galette
     */
    private function getAuthorizationCode(): string
    {
        $params = $this->follow($this->authorize(), $this->routeparser->urlFor('oauthAuthorize'));
        $request = $this->createRequest(route_name: 'doOauthAuthorize', method: 'POST', query_params: $params);
        $args = $this->follow($this->app->handle($request->withParsedBody(['authorize' => '1', 'member_id' => (string)$this->login->id])), self::REDIRECT_URI);
        $this->assertSame('flow-state', $args['state']);
        $this->assertIsString($args['code']);
        return $args['code'];
    }

    /**
     * Send a token request
     *
     * @param array<string, string> $params Request parameters
     */
    private function requestToken(array $params): ResponseInterface
    {
        $request = $this->createRequest(
            route_name: 'oauth2_token',
            method: 'POST',
            content_type: 'application/x-www-form-urlencoded'
        );
        return $this->app->handle($request->withParsedBody(
            $params + ['client_id' => self::CLIENT_ID, 'client_secret' => self::CLIENT_SECRET]
        ));
    }

    /**
     * Exchange an authorization code for tokens
     *
     * @param string $code Authorization code
     *
     * @return array<string, mixed>
     */
    private function exchangeCode(string $code): array
    {
        $response = $this->requestToken([
            'grant_type' => 'authorization_code',
            'code' => $code,
            'redirect_uri' => self::REDIRECT_URI,
            //sent by some applications, with names Galette does not know
            'scope' => 'member'
        ]);
        $this->assertSame(200, $response->getStatusCode(), (string)$response->getBody());
        return $this->decode($response);
    }

    /**
     * Get user data
     *
     * @param ?string $token Access token
     */
    private function requestUser(?string $token): ResponseInterface
    {
        $request = $this->createRequest(route_name: 'oauth2_user');
        return $this->app->handle($token === null ? $request : $request->withHeader('Authorization', 'Bearer ' . $token));
    }

    /**
     * Decode a JSON answer
     *
     * @param ResponseInterface $response Response
     *
     * @return array<string, mixed>
     */
    private function decode(ResponseInterface $response): array
    {
        $data = json_decode((string)$response->getBody(), associative: true);
        $this->assertIsArray($data);
        return $data;
    }

    /**
     * Get the application
     */
    private function getClient(): OAuthClient
    {
        return self::notNull(OAuthClient::findByClientId($this->zdb, self::CLIENT_ID));
    }

    /**
     * Sign in, read user data, then refresh tokens
     */
    public function testFlow(): void
    {
        $member = $this->logAdmin();
        $data = $this->dataAdherentOne();

        $tokens = $this->exchangeCode($this->getAuthorizationCode());
        $this->assertSame('Bearer', $tokens['token_type']);
        $this->assertEqualsWithDelta(3600, $tokens['expires_in'], 5);
        //needs the address of Galette to be set, and applications do not know of it
        $this->assertArrayNotHasKey('id_token', $tokens);

        //the application has no session, and must not be given the one of the member
        $this->login->logOut();
        $response = $this->requestUser($tokens['access_token']);
        $this->assertFalse($this->login->isLogged());
        $this->assertSame(200, $response->getStatusCode(), (string)$response->getBody());
        $this->assertSame('application/json', $response->getHeaderLine('Content-Type'));
        $user = $this->decode($response);
        $this->assertSame($member->id, $user['id']);
        $this->assertSame((string)$member->id, $user['sub']);
        $this->assertSame($data['login_adh'], $user['username']);
        $this->assertSame($data['email_adh'], $user['email']);
        $this->assertArrayHasKey('due_date', $user);
        foreach (['birthdate', 'address', 'phone', 'socials', 'groups'] as $key) {
            $this->assertArrayNotHasKey($key, $user);
        }

        $response = $this->requestToken([
            'grant_type' => 'refresh_token',
            'refresh_token' => $tokens['refresh_token'],
            'scope' => 'member member:due_date'
        ]);
        $this->assertSame(200, $response->getStatusCode(), (string)$response->getBody());
        $refreshed = $this->decode($response);
        $this->assertNotSame($tokens['access_token'], $refreshed['access_token']);
        $this->assertSame($user, $this->decode($this->requestUser($refreshed['access_token'])));
        $this->assertSame(401, $this->requestUser($tokens['access_token'])->getStatusCode());
    }

    /**
     * Scopes are the ones of the application, and nothing that gives access to the API
     */
    public function testScopes(): void
    {
        $this->assertTrue($this->getClient()->setScopes(['openid', 'profile', 'groups', 'read'])->save());
        $params = $this->follow($this->authorize(['scope' => 'anything']), $this->routeparser->urlFor('oauthAuthorize'));
        $this->assertSame('profile groups', $params['scope']);
        $this->assertSame('flow-state', $params['state']);
        $this->assertSame(self::REDIRECT_URI, $params['redirect_uri']);
    }

    /**
     * Wrong secrets and addresses are refused
     */
    public function testTokenRequiresClientSecretAndRedirectUri(): void
    {
        $this->logAdmin();
        $params = [
            'grant_type' => 'authorization_code',
            'code' => $this->getAuthorizationCode(),
            'redirect_uri' => self::REDIRECT_URI
        ];

        $response = $this->requestToken(['client_secret' => 'wrong-secret'] + $params);
        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame('invalid_client', $this->decode($response)['error']);

        $response = $this->requestToken(['redirect_uri' => 'http://127.0.0.1/other'] + $params);
        $this->assertSame(400, $response->getStatusCode());
    }

    /**
     * User data require a token given to an application
     */
    public function testUserWithoutValidToken(): void
    {
        $member = $this->getMemberOne();
        $personal = (new ApiToken($this->zdb))
            ->setMemberId((int)$member->id)
            ->setName('Tests')
            ->setScopes([ApiToken::SCOPE_READ]);
        $this->assertTrue($personal->save());

        foreach ([null, 'not-a-valid-token', $personal->getToken()] as $token) {
            $response = $this->requestUser($token);
            $this->assertSame(401, $response->getStatusCode());
            $this->assertSame('access_denied', $this->decode($response)['error']);
        }

        //one has been counted already
        for ($i = 1; $i < TokenAuthentication::MAX_FAILURES; ++$i) {
            $this->assertSame(401, $this->requestUser('not-a-valid-token')->getStatusCode());
        }
        $response = $this->requestUser('not-a-valid-token');
        $this->assertSame(429, $response->getStatusCode());
        $this->assertGreaterThan(0, (int)$response->getHeaderLine('Retry-After'));
    }

    /**
     * All members of a site come from its address: wrong tokens must not stop the others
     */
    public function testWrongTokensDoNotStopOthers(): void
    {
        $this->logAdmin();
        $tokens = $this->exchangeCode($this->getAuthorizationCode());
        for ($i = 0; $i < TokenAuthentication::MAX_FAILURES; ++$i) {
            $this->requestUser('not-a-valid-token');
        }
        $this->assertSame(429, $this->requestUser('not-a-valid-token')->getStatusCode());
        $this->assertSame(200, $this->requestUser($tokens['access_token'])->getStatusCode());
    }

    /**
     * Expired tokens are not guesses
     */
    public function testExpiredTokens(): void
    {
        $this->logAdmin();
        $tokens = $this->exchangeCode($this->getAuthorizationCode());
        $this->zdb->dbal->executeStatement(
            'UPDATE ' . PREFIX_DB . ApiToken::TABLE . " SET expiration_date = '2020-01-01 00:00:00'"
        );
        for ($i = 0; $i <= TokenAuthentication::MAX_FAILURES; ++$i) {
            $this->assertSame(401, $this->requestUser($tokens['access_token'])->getStatusCode());
        }
        $this->assertSame(401, $this->requestUser('not-a-valid-token')->getStatusCode());
    }

    /**
     * What has changed since the member signed in is taken into account
     */
    public function testAccessEnds(): void
    {
        $this->logAdmin();
        $tokens = $this->exchangeCode($this->getAuthorizationCode());

        $this->assertTrue($this->getClient()->setAccessLevel(OAuthClient::ACCESS_UP_TO_DATE)->save());
        $response = $this->requestUser($tokens['access_token']);
        $this->assertSame(401, $response->getStatusCode());
        $message = "Sorry, you can't login because you are not an up-to-date member.";
        $this->assertSame(['message' => $message], $this->decode($response));
        $this->expectLogEntry(Analog::WARNING, 'OAuth2: user data refused: ' . $message);

        $this->assertTrue($this->getClient()->setActive(active: false)->save());
        $this->assertSame(401, $this->requestUser($tokens['access_token'])->getStatusCode());
    }

    /**
     * Applications that have not been imported are told what to do
     */
    public function testUnknownApplication(): void
    {
        $response = $this->authorize(['client_id' => 'galette_noredirect']);
        $this->assertSame(400, $response->getStatusCode());
        $this->assertStringContainsString('Applications must be imported in Galette', (string)$response->getBody());
        $this->expectLogEntry(Analog::WARNING, 'OAuth2: unknown application');
    }

    /**
     * Send a log out request, and get what Galette is asked for
     *
     * @param string $method HTTP method
     *
     * @return array<mixed>
     *
     * @phpstan-impure
     */
    private function logOutFromSite(string $method = 'GET'): array
    {
        return $this->follow(
            $this->app->handle($this->createRequest(route_name: 'oauth2_logout', method: $method)),
            $this->routeparser->urlFor('oauthLogout')
        );
    }

    /**
     * Applications do not tell who they are when they log members out
     */
    public function testLogout(): void
    {
        $this->assertSame([], $this->logOutFromSite());

        $this->authorize();
        $expected = ['client_id' => self::CLIENT_ID, 'post_logout_redirect_uri' => 'http://127.0.0.1/bye'];
        $this->assertSame($expected, $this->logOutFromSite());
        $this->assertSame($expected, $this->logOutFromSite('POST'));
    }
}
