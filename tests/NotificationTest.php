<?php

namespace App\Tests;

use App\Entity\PrefNotification;
use App\Entity\Utilisateur;
use PHPUnit\Framework\TestCase;

class NotificationTest extends TestCase
{
    // Test 1 :valeurs par defaut sont null
    public function testValeurParDefaut(): void
    {
        $pref = new PrefNotification();
        $this->assertNull($pref->isEmailActive());
        $this->assertNull($pref->isPushActive());

    }

    // Test 2 : activer les notifications email
    public function testActiverEmail(): void

    {
        $pref = new PrefNotification();
        $pref->setEmailActive(true);
        $this->assertTrue($pref->isEmailActive());

    }

    // Test 3 : activer les notifications push
    public function testActiverPush(): void
    {
        $pref = new PrefNotification();
        $pref->setPushActive(true);
        $this->assertTrue($pref->isPushActive());

    }

    // Test 4 : désactiver email
    public function testDesactiverEmail(): void
    {
        $pref = new PrefNotification();
        $pref->setEmailActive(true);
        $pref->setEmailActive(false);
        $this->assertFalse($pref->isEmailActive());

    }

    // Test 5 : désactiver push

    public function testDesactiverPush(): void
    {

        $pref = new PrefNotification();
        $pref->setPushActive(true);
        $pref->setPushActive(false);
        $this->assertFalse($pref->isPushActive());

    }

    // Test 6 : lier les préférences à un utilisateur
    public function testLienUtilisateur(): void
    {
        $utilisateur = new Utilisateur();
        $pref = new PrefNotification();
        $pref->setIdUtilisateur($utilisateur);
        $this->assertSame($utilisateur, $pref->getIdUtilisateur());

    }

    // Test 7 : setIdNotif fonctionne bien
    public function testIdNotif(): void
    {

        $pref = new PrefNotification();
        $pref->setIdNotif(42);
        $this->assertEquals(42, $pref->getIdNotif());

    }

    // Test 8 : email et push indépendants
    public function testEmailEtPushIndependants(): void
    {

        $pref = new PrefNotification();
        $pref->setEmailActive(true);
        $pref->setPushActive(false);
        $this->assertTrue($pref->isEmailActive());
        $this->assertFalse($pref->isPushActive());

    }




}
