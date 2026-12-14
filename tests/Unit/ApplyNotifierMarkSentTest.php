<?php

namespace Tests\Unit;

use App\Models\Apply;
use App\Services\ApplyNotifier;
use Illuminate\Support\Facades\DB;
use Mockery;
use Tests\TestCase;

class ApplyNotifierMarkSentTest extends TestCase
{
    private function savedApply(): Apply
    {
        $apply = new Apply();
        $apply->id = 42;
        $apply->exists = true;
        $apply->state = 'ยืนยันแล้ว';
        $apply->syncOriginal();

        return $apply;
    }

    public function test_records_only_channels_that_were_sent(): void
    {
        $query = Mockery::mock();
        $query->shouldReceive('where')->once()->with('id', 42)->andReturnSelf();
        $query->shouldReceive('update')->once()->with(Mockery::on(
            fn($columns) => array_keys($columns) === ['sms_confirm_at']
        ))->andReturn(1);
        DB::shouldReceive('table')->once()->with('applies')->andReturn($query);

        $apply = $this->savedApply();
        app(ApplyNotifier::class)->markSent($apply, 'confirm', ['email' => false, 'sms' => true]);

        $this->assertNotNull($apply->sms_confirm_at);
        $this->assertNull($apply->email_confirm_at);
        $this->assertFalse($apply->isDirty('sms_confirm_at'), 'stamp is already saved, a later save() must not resend it');
    }

    public function test_keeps_other_unsaved_changes_dirty(): void
    {
        $query = Mockery::mock();
        $query->shouldReceive('where')->andReturnSelf();
        $query->shouldReceive('update')->andReturn(1);
        DB::shouldReceive('table')->andReturn($query);

        $apply = $this->savedApply();
        $apply->state = 'ยกเลิกสมัคร';
        app(ApplyNotifier::class)->markSent($apply, 'cancel', ['email' => true, 'sms' => true]);

        $this->assertTrue($apply->isDirty('state'));
    }

    public function test_ignores_nothing_sent_unknown_event_and_unsaved_apply(): void
    {
        DB::shouldReceive('table')->never();
        $notifier = app(ApplyNotifier::class);

        $notifier->markSent($this->savedApply(), 'confirm', ['email' => false, 'sms' => false]);
        $notifier->markSent($this->savedApply(), 'hacked', ['email' => true]);
        $notifier->markSent($this->savedApply(), 'apply', ['fax' => true]);
        $notifier->markSent(new Apply(), 'apply', ['email' => true]);

        $this->assertTrue(true);
    }

    public function test_database_error_does_not_break_the_notification(): void
    {
        $query = Mockery::mock();
        $query->shouldReceive('where')->andReturnSelf();
        $query->shouldReceive('update')->andThrow(new \RuntimeException("Unknown column 'email_apply_at'"));
        DB::shouldReceive('table')->andReturn($query);

        $apply = $this->savedApply();
        app(ApplyNotifier::class)->markSent($apply, 'apply', ['email' => true]);

        $this->assertNull($apply->email_apply_at);
    }
}
