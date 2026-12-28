<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>รับแจ้งเตือนทาง LINE</title>
    <style>
        body { font-family: sans-serif; margin: 0; padding: 32px 20px; text-align: center; color: #333; }
        #msg { font-size: 18px; margin-top: 12px; }
        .ok { color: #198754; } .err { color: #dc3545; } .note { color: #6c757d; font-size: 14px; margin-top: 16px; }
    </style>
</head>
<body>
    <h2>รับแจ้งเตือนการสมัครทาง LINE</h2>
    <div id="msg">กำลังดำเนินการ...</div>
    <div id="note" class="note"></div>

    <script src="https://static.line-scdn.net/liff/edge/2/sdk.js"></script>
    <script>
        (function () {
            var msg = document.getElementById('msg');
            var note = document.getElementById('note');
            var token = @json($token) || new URLSearchParams(location.search).get('t') || sessionStorage.getItem('line_link_token') || '';
            if (token) { sessionStorage.setItem('line_link_token', token); }

            function fail(text) { msg.className = 'err'; msg.textContent = text; }

            liff.init({ liffId: @json($liffId) }).then(function () {
                if (!liff.isLoggedIn()) { liff.login(); return; }
                if (!token) { fail('ลิงก์ไม่ถูกต้อง กรุณาเปิดจากลิงก์ในอีเมลหรือหน้าสรุปการสมัครอีกครั้ง'); return; }

                return fetch(@json(route('line.link.save')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({ token: token, id_token: liff.getIDToken() })
                }).then(function (r) { return r.json().then(function (j) { return { status: r.status, body: j }; }); })
                  .then(function (res) {
                    if (res.body && res.body.ok) {
                        sessionStorage.removeItem('line_link_token');
                        msg.className = 'ok';
                        msg.textContent = 'ผูกบัญชี LINE เรียบร้อยแล้ว จะได้รับแจ้งเตือนการสมัครทาง LINE';
                        return liff.getFriendship().then(function (f) {
                            if (!f.friendFlag) { note.textContent = 'กรุณาเพิ่มบัญชีทางการของมูลนิธิฯ เป็นเพื่อนด้วย จึงจะได้รับข้อความ'; }
                        }).catch(function () {});
                    }
                    fail(res.body && res.body.message === 'expired'
                        ? 'ลิงก์หมดอายุ กรุณาเปิดจากอีเมลหรือหน้าสรุปการสมัครล่าสุด'
                        : 'ผูกบัญชีไม่สำเร็จ กรุณาลองใหม่อีกครั้ง');
                });
            }).catch(function () { fail('เปิดหน้านี้ผ่านแอป LINE เท่านั้น'); });
        })();
    </script>
</body>
</html>
