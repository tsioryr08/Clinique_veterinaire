<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Utils\Translator;
use PHPUnit\Framework\TestCase;

class TranslatorTest extends TestCase
{
    public function testNormalizeKeepsSupportedLocale(): void
    {
        $this->assertSame('en', Translator::normalize('en'));
    }

    public function testNormalizeFallsBackToDefaultForUnsupportedLocale(): void
    {
        $this->assertSame(Translator::DEFAULT_LOCALE, Translator::normalize('zz'));
    }

    public function testActivateThenGetReturnsLabelInThatLanguage(): void
    {
        Translator::activate('fr');
        $this->assertSame('Accueil', Translator::get('nav.home'));

        Translator::activate('en');
        $this->assertSame('Home', Translator::get('nav.home'));
    }

    public function testActivatingUnsupportedLocaleFallsBackToDefault(): void
    {
        Translator::activate('zz');
        $this->assertSame('Accueil', Translator::get('nav.home'));
    }

    public function testUnknownKeyReturnsTheKeyItselfRatherThanErroring(): void
    {
        Translator::activate('fr');
        $this->assertSame('cle.inexistante', Translator::get('cle.inexistante'));
    }

    public function testBothLocalesShareTheSameKeySet(): void
    {
        $fr = require __DIR__ . '/../../app/lang/fr.php';
        $en = require __DIR__ . '/../../app/lang/en.php';
        $this->assertSame(array_keys($fr), array_keys($en));
    }
}
