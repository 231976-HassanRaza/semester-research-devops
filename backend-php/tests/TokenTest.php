<?php

declare(strict_types=1);

namespace Tests;

use App\Token;
use PHPUnit\Framework\TestCase;

final class TokenTest extends TestCase
{
    public function testRoundTrip(): void
    {
        $t = new Token('s', 60);
        $this->assertSame(7, $t->verify($t->issue(7, 1000), 1010));
    }

    public function testExpiredTokenRejected(): void
    {
        $t = new Token('s', 60);
        $this->assertNull($t->verify($t->issue(7, 1000), 2000));
    }

    public function testForgedTokenRejected(): void
    {
        $good = (new Token('s'))->issue(1);
        $this->assertNull((new Token('other'))->verify($good));
        $this->assertNull((new Token('s'))->verify('garbage'));
    }
}
