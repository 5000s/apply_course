<?php

namespace Tests\Unit;

use Tests\TestCase;

/** หน้าที่เปิดค้างไว้ขอ token ใหม่ได้ โดยไม่ต้องรีเฟรชหน้า (public/js/csrf-refresh.js) */
class CsrfTokenRouteTest extends TestCase
{
    public function test_returns_the_current_session_token_and_is_never_cached(): void
    {
        $response = $this->withSession(['_token' => 'token-of-this-session'])->getJson('/csrf-token');

        $response->assertOk()->assertExactJson(['token' => 'token-of-this-session']);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }
}
