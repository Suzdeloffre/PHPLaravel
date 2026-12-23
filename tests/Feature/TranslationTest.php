<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class TranslationTest extends TestCase
{
    public function test_la_locale_de_l_application_est_le_francais(): void
    {
        $this->assertSame('fr', app()->getLocale());
    }

    public function test_les_messages_de_validation_et_les_noms_de_champs_sont_en_francais(): void
    {
        $validator = Validator::make(
            ['name' => '', 'email' => 'pas-un-email', 'password' => 'abc', 'max_players' => 1],
            ['name' => 'required', 'email' => 'email', 'password' => 'min:8', 'max_players' => 'integer|min:2'],
        );

        $erreurs = $validator->errors();

        $this->assertSame('Le champ nom est obligatoire.', $erreurs->first('name'));
        $this->assertSame('Le champ adresse email doit être une adresse email valide.', $erreurs->first('email'));
        $this->assertSame('Le champ mot de passe doit contenir au moins 8 caractères.', $erreurs->first('password'));
        $this->assertSame('Le champ nombre maximum de joueurs doit être au moins égal à 2.', $erreurs->first('max_players'));
    }

    public function test_le_message_d_envoi_du_lien_de_reinitialisation_est_en_francais(): void
    {
        $this->assertNotSame('passwords.sent', __('passwords.sent'));
        $this->assertStringContainsString('réinitialisation', __('passwords.sent'));
    }

    public function test_les_textes_des_emails_de_notification_sont_traduits(): void
    {
        $this->assertSame('Bonjour !', __('Hello!'));
        $this->assertSame('Vérifier l\'adresse email', __('Verify Email Address'));
    }
}
