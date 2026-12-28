<?php

namespace App\Http\Controllers;

use App\Models\LineAccount;
use App\Models\Member;
use App\Services\LineLinkToken;
use App\Services\LineMessenger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * ผูกบัญชี LINE กับสมาชิก: ผู้สมัครกดลิงก์ในอีเมล/หน้าสรุปการสมัคร → เปิด LIFF (หน้านี้) ใน LINE
 * → LIFF ส่ง ID token มาให้ตรวจ → บันทึก LINE user id คู่กับสมาชิกในโทเคนของลิงก์
 */
class LineLinkController extends Controller
{
    // หน้า LIFF (ตั้ง Endpoint URL ของ LIFF app เป็น {APP_URL}/line/link)
    public function show(Request $request, LineMessenger $line)
    {
        abort_unless($line->canLink(), 404);

        return view('line.link', [
            'liffId' => config('services.line.liff_id'),
            'token' => (string) $request->query('t', ''),
        ]);
    }

    public function link(Request $request, LineMessenger $line, LineLinkToken $tokens)
    {
        abort_unless($line->canLink(), 404);

        $data = $request->validate([
            'token' => 'required|string|max:2000',
            'id_token' => 'required|string|max:4000',
        ]);

        $memberId = $tokens->decode($data['token']);
        if (!$memberId || !Member::where('id', $memberId)->exists()) {
            return response()->json(['ok' => false, 'message' => 'expired'], 422);
        }

        $lineUserId = $line->verifyIdToken($data['id_token']);
        if (!$lineUserId) {
            return response()->json(['ok' => false, 'message' => 'invalid_line_token'], 422);
        }

        LineAccount::firstOrCreate(['member_id' => $memberId, 'line_user_id' => $lineUserId]);
        Log::info("LINE linked: member {$memberId}");

        return response()->json(['ok' => true]);
    }
}
