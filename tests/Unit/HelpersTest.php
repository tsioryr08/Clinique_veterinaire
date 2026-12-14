<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class HelpersTest extends TestCase
{
    public function testEEscapesHtmlSpecialCharacters(): void
    {
        $this->assertSame('&lt;script&gt;alert(1)&lt;/script&gt;', e('<script>alert(1)</script>'));
        $this->assertSame('Tom &amp; Jerry', e('Tom & Jerry'));
        $this->assertSame('', e(null));
    }

    public function testMgaFormatsWithThousandsSeparator(): void
    {
        $this->assertSame('25 000 MGA', mga(25000));
        $this->assertSame('150 000 MGA', mga(150000));
        $this->assertSame('0 MGA', mga(0));
    }
}
