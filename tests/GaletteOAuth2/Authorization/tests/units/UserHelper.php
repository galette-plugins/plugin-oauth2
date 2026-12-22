<?php

/**
 * This file is part of Galette OAuth2 plugin (https://galette-plugins.github.io/plugin-oauth2/).
 * SPDX-FileCopyrightText: Copyright © 2021-2026 The Galette Team
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace GaletteOAuth2\Authorization\tests\units;

use Analog\Analog;
use Galette\Entity\Adherent;
use Galette\Entity\OAuthClient;
use Galette\Entity\Social;
use Galette\Tests\GaletteTestCase;
use GaletteOAuth2\Authorization\UserAuthorizationException;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * UserHelper tests
 *
 * @author Johan Cwiklinski <johan@x-tnd.be>
 */
class UserHelper extends GaletteTestCase
{
    protected int $seed = 20230324120838;
    protected bool $load_plugins = true;

    /**
     * Get data of a member
     *
     * @param int          $id     Member id
     * @param list<string> $scopes Scopes
     * @param string       $level  Who can use the application
     * @param bool         $legacy Legacy mode
     *
     * @return array<string, mixed>
     */
    private function getData(
        int $id,
        array $scopes = ['profile', 'email'],
        string $level = OAuthClient::ACCESS_ACTIVE,
        bool $legacy = false
    ): array {
        return $this->container->get(\GaletteOAuth2\Authorization\UserHelper::class)->getUserData(
            id: $id,
            client: (new OAuthClient($this->zdb))->setAccessLevel($level),
            scopes: $scopes,
            legacy: $legacy
        );
    }

    /**
     * Store a member
     *
     * @param array<string, mixed> $changes Data to change
     */
    private function storeMember(array $changes): Adherent
    {
        $this->logSuperAdmin();
        $member = $this->container->make(Adherent::class);
        $this->assertTrue($member->check($changes + $this->dataAdherentOne(), [], []));
        $this->assertTrue($member->store());
        $this->login->logout();
        return $member;
    }

    /**
     * Test stripAccents
     */
    public function testStripAccents(): void
    {
        $this->assertSame('cee-sso', \GaletteOAuth2\Authorization\UserHelper::stripAccents("çéè-ßØ"));
        //only letters, digits, dots, spaces, dashes and underscores are kept
        $this->assertSame('jean_pierre test', \GaletteOAuth2\Authorization\UserHelper::stripAccents('Jean_Pierre (test)!'));
    }

    /**
     * Data are the ones version 3 of the plugin sent, in the same order, along with email_verified
     */
    public function testGetUserData(): void
    {
        $member = $this->getMemberOne();
        $this->getAdminMember($member); //set admin
        $id = (int)$member->id;

        $base = [
            'id' => $id,
            'sub' => (string)$id,
            'identifier' => $id,
            'name' => $member->sfullname,
            'displayName' => $member->sname,
            'username' => $member->login,
            'userName' => $member->login,
            'email' => $member->email,
            'mail' => $member->email,
            'email_verified' => false,
            'locale' => $member->language,
            'language' => $member->language,
            'status' => $member->status,
        ];
        $this->assertSame($base, $this->getData($id));
        $this->assertSame(
            array_replace($base, ['username' => 'r.durand', 'userName' => 'r.durand']),
            $this->getData($id, legacy: true)
        );
        $this->assertTrue($member->storeVerifiedEmail((string)$member->email));
        $this->assertTrue($this->getData($id)['email_verified']);
        $this->zdb->dbal->update(PREFIX_DB . 'adherents', ['email_verified' => null], ['id_adh' => $id]);
        //an administrator may have left it out
        $this->assertSame(array_diff_key($base, ['email' => 1, 'mail' => 1, 'email_verified' => 1]), $this->getData($id, ['profile']));

        foreach (
            [
                'personal' => [
                    'birthdate' => $this->dataAdherentOne()['ddn_adh'],
                    'birthplace' => 'Gonzalez-sur-Meunier',
                    'job' => 'Chef de fabrication',
                    'gender' => 'Unspecified',
                    'gpgid' => ''
                ],
                'phone' => ['phone' => '0439153432'],
                'groups' => ['groups' => ['Non-member']],
                'roles' => ['groups' => ['admin']],
                'membership' => ['due_date' => null],
                'address' => [
                    'address' => [
                        'formatted' => "66, boulevard De Oliveira\r\n\r\n39 069 Martel\r\nCaribbean\r\nAntarctique",
                        'street_address' => '66, boulevard De Oliveira',
                        'locality' => 'Martel',
                        'region' => 'Caribbean',
                        'postal_code' => '39 069',
                        'country' => 'Antarctique'
                    ]
                ],
                'socials' => []
            ] as $scope => $expected
        ) {
            $this->assertSame($base + $expected, $this->getData($id, ['profile', 'email', $scope]), $scope);
        }
        $this->assertSame(
            $base + ['groups' => ['Non-member', 'admin']],
            $this->getData($id, ['profile', 'email', 'groups', 'roles'], OAuthClient::ACCESS_MANAGERS)
        );
        $this->assertSame(
            ['non-member', 'admin'],
            $this->getData($id, ['profile', 'email', 'groups', 'roles'], legacy: true)['groups']
        );

        $social = new Social($this->zdb);
        $this->assertTrue(
            $social->setType(Social::MASTODON)->setUrl('mastodon URL')->setLinkedMember($id)->store()
        );
        $this->assertSame(
            $base + ['socials' => [Social::MASTODON => 'mastodon URL']],
            $this->getData($id, ['profile', 'email', 'socials'])
        );

        $this->expectExceptionMessage('Default scope (profile) has not been authorized.');
        $this->getData($id, []);
    }

    /**
     * Both phone numbers, and groups written in the information of the member
     */
    public function testPhonesAndLegacyGroups(): void
    {
        $member = $this->storeMember([
            'tel_adh' => '0102030405',
            'gsm_adh' => '0605040302',
            'info_adh' => 'Some text #GROUPS:Comité (été);accueil# and more'
        ]);
        $data = $this->getData((int)$member->id, ['profile', 'phone', 'groups'], legacy: true);
        $this->assertSame('0102030405', $data['phone']);
        $this->assertSame('0605040302', $data['mobile_phone']);
        $this->assertSame(['non-member', 'comite_ete', 'accueil'], $data['groups']);
    }

    /**
     * Data are in the language of the member, whatever the current one is
     */
    public function testLanguage(): void
    {
        $member = $this->storeMember(['pref_lang' => 'fr_FR', 'sexe_adh' => Adherent::WOMAN]);
        $this->assertSame('en_US', $this->i18n->getID());

        $data = $this->getData((int)$member->id, ['profile', 'email', 'personal', 'groups']);
        $this->assertSame('fr_FR', $data['locale']);
        $this->assertSame('Femme', $data['gender']);
        //dates and statuses are not localized: applications rely on them
        $this->assertSame($this->dataAdherentOne()['ddn_adh'], $data['birthdate']);
        $this->assertSame(['Non-member'], $data['groups']);
        $this->assertSame('en_US', $this->i18n->getID());

        $this->i18n->changeLanguage('fr_FR');
        $expected = _T("Sorry, you can't login because you are not a team member.", 'oauth2');
        $this->i18n->changeLanguage('en_US');
        $message = null;
        try {
            $this->getData((int)$member->id, level: OAuthClient::ACCESS_MANAGERS);
        } catch (UserAuthorizationException $e) {
            $message = $e->getMessage();
        }
        $this->assertSame($expected, $message);
        $this->assertNotSame("Sorry, you can't login because you are not a team member.", $message);
        $this->assertSame('en_US', $this->i18n->getID());
    }

    /**
     * Members applications are refused for
     *
     * @return array<string, array{array<string, mixed>, string, string}>
     */
    public static function refusedProvider(): array
    {
        return [
            'team' => [[], OAuthClient::ACCESS_MANAGERS, "Sorry, you can't login because you are not a team member."],
            'dues' => [[], OAuthClient::ACCESS_UP_TO_DATE, "Sorry, you can't login because you are not an up-to-date member."],
            'inactive' => [
                ['activite_adh' => false],
                OAuthClient::ACCESS_ACTIVE,
                "Sorry, you can't login because you are not an active member."
            ],
            'email' => [
                ['email_adh' => ''],
                OAuthClient::ACCESS_ACTIVE,
                "Sorry, you can't login. Please, add an email address to your account."
            ]
        ];
    }

    /**
     * Test refusals
     *
     * @param array<string, mixed> $changes Data of the member to change
     * @param string               $level   Who can use the application
     * @param string               $message Expected message
     */
    #[DataProvider('refusedProvider')]
    public function testRefused(array $changes, string $level, string $message): void
    {
        $member = $this->storeMember($changes);
        $this->expectException(UserAuthorizationException::class);
        $this->expectExceptionMessage($message);
        $this->getData((int)$member->id, level: $level);
    }

    /**
     * Test with a member that does not exist
     */
    public function testMemberNotFound(): void
    {
        $message = null;
        try {
            $this->getData(42);
        } catch (UserAuthorizationException $e) {
            $message = $e->getMessage();
        }
        $this->assertSame('User not found.', $message);
        $this->expectLogEntry(Analog::ERROR, 'No member #42');
    }
}
