<?php

namespace Tests\Unit;

use App\Models\Member;
use App\Services\LineMessenger;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LineMessengerTest extends TestCase
{
    private function full(): LineMessenger
    {
        return new LineMessenger(['channel_access_token' => 'tok', 'login_channel_id' => '123', 'liff_id' => '123-abc']);
    }

    public function test_feature_is_off_without_config(): void
    {
        Http::fake();
        $line = new LineMessenger([]);

        $this->assertFalse($line->canPush());
        $this->assertFalse($line->canLink());
        $this->assertFalse($line->push('U1', 'hi'));
        $this->assertNull($line->verifyIdToken('x'));
        Http::assertNothingSent();
    }

    public function test_link_needs_token_login_channel_and_liff(): void
    {
        $this->assertFalse((new LineMessenger(['channel_access_token' => 'tok']))->canLink());
        $this->assertTrue($this->full()->canLink());
    }

    public function test_link_url_points_to_liff_with_a_token(): void
    {
        $member = new Member();
        $member->id = 55;

        $url = $this->full()->linkUrl($member);

        $this->assertStringStartsWith('https://liff.line.me/123-abc?t=', $url);
        $this->assertNull($this->full()->linkUrl(new Member()));
        $this->assertNull((new LineMessenger([]))->linkUrl($member));
    }

    public function test_push_sends_text_with_bearer_token(): void
    {
        Http::fake(['api.line.me/*' => Http::response([], 200)]);

        $this->assertTrue($this->full()->push('U123', 'ยืนยันแล้ว'));

        Http::assertSent(fn($request) => $request->url() === LineMessenger::PUSH_URL
            && $request->hasHeader('Authorization', 'Bearer tok')
            && $request['to'] === 'U123'
            && $request['messages'][0]['text'] === 'ยืนยันแล้ว');
    }

    public function test_push_failure_returns_false(): void
    {
        Http::fake(['api.line.me/*' => Http::response(['message' => 'blocked'], 400)]);

        $this->assertFalse($this->full()->push('U123', 'hi'));
    }

    public function test_verify_id_token_returns_the_line_user_id(): void
    {
        Http::fake(['api.line.me/*' => Http::response(['sub' => 'U999', 'aud' => '123'], 200)]);

        $this->assertSame('U999', $this->full()->verifyIdToken('idtok'));
        Http::assertSent(fn($request) => $request['client_id'] === '123' && $request['id_token'] === 'idtok');
    }

    public function test_verify_id_token_rejects_invalid(): void
    {
        Http::fake(['api.line.me/*' => Http::response(['error' => 'invalid_request'], 400)]);

        $this->assertNull($this->full()->verifyIdToken('bad'));
    }
}
