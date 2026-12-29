@extends('layouts.master')

@section('content')
    @include('admin.users._style')

    @php
        $isNew = !$user->exists;
        $isSelf = $isSelf ?? false;
        $currentRole = old('role', $user->role ?: 'student');
        // hidden input ส่ง "0" มาเสมอ จึงใช้ old() ตรง ๆ ได้หลัง validation error
        $adminChecked = (bool) old('admin', $isNew ? 1 : (int) $user->admin === 1);
        $editorChecked = (bool) old('editor', (int) $user->editor === 1);
        $minLength = \App\Services\UserAccessPolicy::MIN_PASSWORD_LENGTH;
    @endphp

    <div class="container user-admin-page" style="max-width: 820px">
        <a href="{{ route('admin.users.index') }}" class="text-decoration-none small">&larr; กลับไปรายการผู้ใช้</a>
        <h1 class="mt-2 mb-1">{{ $title }}</h1>
        @unless ($isNew)
            <p class="text-muted">{{ $user->email }} · สร้างเมื่อ {{ optional($user->created_at)->format('d/m/Y') }}</p>
        @endunless

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($isNew)
            <section class="ua-card member-picker" aria-labelledby="member-picker-title">
                <h2 class="h5 mb-1" id="member-picker-title">เลือกจากสมาชิก (ไม่บังคับ)</h2>
                <p class="text-muted small mb-2">ค้นหาสมาชิกเพื่อดึงชื่อ นามสกุล และอีเมลมาใส่ในฟอร์มด้านล่าง</p>
                <input type="search" id="member-search" class="form-control" autocomplete="off"
                    placeholder="พิมพ์ชื่อ นามสกุล ชื่อเล่น อีเมล หรือเบอร์โทร (อย่างน้อย 2 ตัวอักษร)"
                    data-url="{{ route('admin.users.memberSearch') }}">
                <div id="member-status" class="small text-muted mt-2" aria-live="polite"></div>
                <ul id="member-results" class="list-unstyled mb-0 mt-2"></ul>
                <div id="member-selected" class="alert alert-warning d-flex justify-content-between align-items-center mt-3 mb-0"
                    hidden>
                    <span></span>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="member-clear">ล้าง</button>
                </div>
            </section>
        @endif

        <form method="POST"
            action="{{ $isNew ? route('admin.users.store') : route('admin.users.update', $user) }}"
            class="ua-card" autocomplete="off">
            @csrf
            @unless ($isNew)
                @method('PUT')
            @endunless

            <h2 class="h5 mb-3">ข้อมูลผู้ใช้</h2>
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="name" class="form-label">ชื่อ <span class="text-danger">*</span></label>
                    <input type="text" id="name" name="name" class="form-control" required maxlength="255"
                        value="{{ old('name', $user->name) }}">
                </div>
                <div class="col-md-6">
                    <label for="surname" class="form-label">นามสกุล</label>
                    <input type="text" id="surname" name="surname" class="form-control" maxlength="255"
                        value="{{ old('surname', $user->surname) }}">
                </div>
                <div class="col-12">
                    <label for="email" class="form-label">อีเมล (ใช้ล็อกอิน) <span class="text-danger">*</span></label>
                    <input type="email" id="email" name="email" class="form-control" required maxlength="255"
                        value="{{ old('email', $user->email) }}">
                </div>

                @if ($isNew)
                    <div class="col-12">
                        <label for="password" class="form-label">รหัสผ่าน <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" id="password" name="password" class="form-control font-monospace"
                                required minlength="{{ $minLength }}" maxlength="100"
                                value="{{ old('password', $suggestedPassword) }}">
                            <button type="button" class="btn btn-outline-secondary js-generate"
                                data-target="password">สุ่มใหม่</button>
                        </div>
                        <div class="form-text">อย่างน้อย {{ $minLength }} ตัวอักษร · จดไว้แจ้งผู้ใช้ก่อนกดบันทึก</div>
                    </div>
                @endif
            </div>

            <hr class="my-4">

            <h2 class="h5 mb-3">ระดับและสิทธิ์</h2>
            <div class="mb-3">
                <label for="role" class="form-label">ระดับผู้ใช้ (role)</label>
                <select id="role" name="role" class="form-select" {{ $isSelf ? 'disabled' : '' }}>
                    @foreach ($roles as $value => $label)
                        <option value="{{ $value }}" {{ $currentRole === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                @if ($isSelf)
                    {{-- ห้ามลดสิทธิ์ตัวเอง: ส่งค่าเดิมไปแทน select ที่ถูก disable --}}
                    <input type="hidden" name="role" value="{{ $user->role }}">
                    <div class="form-text">นี่คือบัญชีของคุณ — เปลี่ยนระดับของตัวเองไม่ได้</div>
                @endif
            </div>

            <div class="row g-3" id="perm-options">
                <div class="col-md-6">
                    <label class="form-check perm-option">
                        <input type="hidden" name="admin" value="0">
                        <input class="form-check-input" type="checkbox" name="admin" value="1" id="perm-admin"
                            {{ $adminChecked ? 'checked' : '' }}>
                        <span class="form-check-label fw-semibold">admin</span>
                        <span class="d-block small text-muted">เข้าเมนูแอดมินได้ (จัดการคอร์ส สมาชิก ใบสมัคร ฯลฯ)</span>
                    </label>
                </div>
                <div class="col-md-6">
                    <label class="form-check perm-option">
                        <input type="hidden" name="editor" value="0">
                        <input class="form-check-input" type="checkbox" name="editor" value="1" id="perm-editor"
                            {{ $editorChecked ? 'checked' : '' }}>
                        <span class="form-check-label fw-semibold">editor</span>
                        <span class="d-block small text-muted">แก้ไขข้อมูลคอร์ส / สมาชิก / สถานะใบสมัครได้</span>
                    </label>
                </div>
            </div>
            <div class="form-text mt-2" id="superadmin-note" hidden>
                superadmin ได้สิทธิ์ admin และ editor โดยอัตโนมัติ และเป็นผู้เดียวที่เข้าเมนูจัดการผู้ใช้ได้
            </div>

            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-gold">{{ $isNew ? 'เพิ่มผู้ใช้' : 'บันทึก' }}</button>
                <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">ยกเลิก</a>
            </div>
        </form>

        @unless ($isNew)
            <form method="POST" action="{{ route('admin.users.password', $user) }}" class="ua-card danger-zone"
                autocomplete="off">
                @csrf
                @method('PUT')
                <h2 class="h5 mb-1">ตั้งรหัสผ่านใหม่</h2>
                <p class="text-muted small">รหัสเดิมจะใช้ไม่ได้ทันที — แจ้งรหัสใหม่ให้ผู้ใช้ด้วยตัวเอง</p>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="new_password" class="form-label">รหัสผ่านใหม่</label>
                        <div class="input-group">
                            <input type="text" id="new_password" name="new_password"
                                class="form-control font-monospace" required minlength="{{ $minLength }}"
                                maxlength="100" value="{{ $suggestedPassword }}">
                            <button type="button" class="btn btn-outline-secondary js-generate"
                                data-target="new_password" data-confirm="new_password_confirmation">สุ่มใหม่</button>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label for="new_password_confirmation" class="form-label">ยืนยันรหัสผ่านใหม่</label>
                        <input type="text" id="new_password_confirmation" name="new_password_confirmation"
                            class="form-control font-monospace" required minlength="{{ $minLength }}"
                            maxlength="100" value="{{ $suggestedPassword }}">
                    </div>
                </div>
                <button type="submit" class="btn btn-danger mt-3"
                    data-confirm-title="ตั้งรหัสผ่านใหม่?"
                    data-confirm="{{ 'รหัสเดิมของ ' . $user->email . ' จะใช้ไม่ได้ทันที' }}" data-confirm-danger>
                    ตั้งรหัสผ่านใหม่
                </button>
            </form>
        @endunless

        @unless ($isNew)
            <section class="ua-card" aria-labelledby="move-members-title">
                <h2 class="h5 mb-1" id="move-members-title">ย้ายศิษย์ไปอีเมลอื่น</h2>
                <p class="text-muted small">
                    ใช้เมื่อศิษย์เข้าอีเมลเดิมไม่ได้ หรืออยากแยกไปสมัครเอง (ควรตรวจสอบตัวตนก่อน) ระบบเปลี่ยนอีเมลของศิษย์ที่เลือกให้ตรงกับบัญชีใหม่
                    — หากเลือกครบทุกคนและอีเมลใหม่ยังไม่มีบัญชี จะเปลี่ยนอีเมลของบัญชีนี้ (คงการผูก Google/LINE ไว้)
                    หากเลือกบางคน จะสร้างบัญชีใหม่ให้อีเมลนั้น
                </p>

                @error('move')
                    <div class="alert alert-danger small" role="alert">{{ $message }}</div>
                @enderror

                @if (($accountMembers ?? collect())->isEmpty())
                    <p class="text-muted mb-0">ไม่มีศิษย์ที่ใช้อีเมลนี้</p>
                @else
                    <form method="POST" action="{{ route('admin.users.moveMembers', $user) }}" autocomplete="off">
                        @csrf
                        <div class="mb-3">
                            @foreach ($accountMembers as $m)
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="member_ids[]"
                                        id="move_member_{{ $m->id }}" value="{{ $m->id }}"
                                        {{ in_array($m->id, (array) old('member_ids', [])) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="move_member_{{ $m->id }}">
                                        {{ trim($m->name . ' ' . $m->surname) }}
                                        @if ($m->nickname) ({{ $m->nickname }}) @endif
                                        <span class="text-muted small">· {{ $m->phone }}</span>
                                    </label>
                                </div>
                            @endforeach
                        </div>
                        <div class="mb-3">
                            <label for="new_email" class="form-label">อีเมลใหม่</label>
                            <input type="email" id="new_email" name="new_email" class="form-control" required
                                maxlength="255" value="{{ old('new_email') }}">
                            @error('new_email')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                        <button type="submit" class="btn btn-danger"
                            data-confirm-title="ย้ายศิษย์ไปอีเมลใหม่?"
                            data-confirm="ศิษย์ที่เลือกจะเห็นและสมัครคอร์สได้จากอีเมลใหม่เท่านั้น">
                            ย้ายศิษย์ที่เลือก
                        </button>
                    </form>
                @endif
            </section>
        @endunless
    </div>

    <script>
        (function() {
            var chars = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';

            function randomPassword(length) {
                var values = new Uint32Array(length);
                window.crypto.getRandomValues(values);
                var out = '';
                for (var i = 0; i < length; i++) {
                    out += chars[values[i] % chars.length];
                }
                return out;
            }

            document.querySelectorAll('.js-generate').forEach(function(button) {
                button.addEventListener('click', function() {
                    var password = randomPassword(10);
                    document.getElementById(button.dataset.target).value = password;
                    if (button.dataset.confirm) {
                        document.getElementById(button.dataset.confirm).value = password;
                    }
                });
            });

            var role = document.getElementById('role');
            var admin = document.getElementById('perm-admin');
            var editor = document.getElementById('perm-editor');
            var note = document.getElementById('superadmin-note');

            function syncSuperadmin() {
                var isSuper = role.value === 'superadmin';
                [admin, editor].forEach(function(box) {
                    if (isSuper) {
                        box.checked = true;
                    }
                    box.disabled = isSuper;
                });
                note.hidden = !isSuper;
            }

            // checkbox ที่ถูก disable จะไม่ถูกส่ง แต่ server บังคับ superadmin = admin + editor อยู่แล้ว
            role.addEventListener('change', syncSuperadmin);
            syncSuperadmin();

            setupMemberPicker();

            // ---- เลือกจากสมาชิก (เฉพาะหน้าเพิ่มผู้ใช้) ----
            function setupMemberPicker() {
                var input = document.getElementById('member-search');
                if (!input) {
                    return;
                }
                var status = document.getElementById('member-status');
                var list = document.getElementById('member-results');
                var selected = document.getElementById('member-selected');
                var timer = null;
                var lastQuery = '';

                function el(tag, className, text) {
                    var node = document.createElement(tag);
                    if (className) {
                        node.className = className;
                    }
                    if (text !== undefined && text !== null) {
                        node.textContent = text;
                    }
                    return node;
                }

                function fullName(member) {
                    var name = [member.name, member.surname].filter(Boolean).join(' ');
                    return member.nickname ? name + ' (' + member.nickname + ')' : name;
                }

                function fill(member, email) {
                    document.getElementById('name').value = member.name || '';
                    document.getElementById('surname').value = member.surname || '';
                    var emailInput = document.getElementById('email');
                    emailInput.value = email || '';
                    selected.querySelector('span').textContent = 'ใช้ข้อมูลสมาชิก #' + member.id + ': ' + fullName(member) +
                        (email ? '' : ' — สมาชิกไม่มีอีเมล กรุณากรอกอีเมลเอง');
                    selected.hidden = false;
                    list.replaceChildren();
                    status.textContent = '';
                    (email ? document.getElementById('password') : emailInput).focus();
                }

                function renderMember(member) {
                    var item = el('li', 'member-result');
                    var info = el('div', 'flex-grow-1');
                    info.appendChild(el('div', 'fw-semibold', fullName(member)));
                    var meta = [member.emails.length ? member.emails.join(', ') : 'ไม่มีอีเมล', member.phone]
                        .filter(Boolean).join(' · ');
                    info.appendChild(el('div', 'small text-muted text-break', meta));
                    item.appendChild(info);

                    var actions = el('div', 'd-flex flex-wrap gap-1 justify-content-end');
                    if (member.user) {
                        actions.appendChild(el('span', 'badge bg-secondary-subtle text-secondary-emphasis align-self-center',
                            'มีบัญชีแล้ว (' + (member.user.role || '-') + ')'));
                        var link = el('a', 'btn btn-sm btn-outline-gold', 'แก้ไขบัญชี');
                        link.href = member.user.edit_url;
                        actions.appendChild(link);
                    } else if (member.emails.length > 1) {
                        member.emails.forEach(function(email) {
                            var pick = el('button', 'btn btn-sm btn-outline-gold', 'ใช้ ' + email);
                            pick.type = 'button';
                            pick.addEventListener('click', function() {
                                fill(member, email);
                            });
                            actions.appendChild(pick);
                        });
                    } else {
                        var choose = el('button', 'btn btn-sm btn-gold', 'เลือก');
                        choose.type = 'button';
                        choose.addEventListener('click', function() {
                            fill(member, member.emails[0]);
                        });
                        actions.appendChild(choose);
                    }
                    item.appendChild(actions);
                    return item;
                }

                function search(query) {
                    lastQuery = query;
                    status.textContent = 'กำลังค้นหา...';
                    fetch(input.dataset.url + '?q=' + encodeURIComponent(query), {
                            headers: {'Accept': 'application/json'}
                        })
                        .then(function(response) {
                            if (!response.ok) {
                                throw new Error('HTTP ' + response.status);
                            }
                            return response.json();
                        })
                        .then(function(data) {
                            if (query !== lastQuery) {
                                return; // ผลของคำค้นเก่า
                            }
                            list.replaceChildren.apply(list, data.results.map(renderMember));
                            status.textContent = data.results.length ?
                                'พบ ' + data.results.length + ' รายการ' + (data.results.length >= {{ \App\Services\MemberAccount::MAX_RESULTS }} ? ' (แสดงสูงสุด — พิมพ์ให้เจาะจงขึ้น)' : '') :
                                'ไม่พบสมาชิก';
                        })
                        .catch(function() {
                            if (query === lastQuery) {
                                status.textContent = 'ค้นหาไม่สำเร็จ ลองใหม่อีกครั้ง';
                            }
                        });
                }

                input.addEventListener('input', function() {
                    clearTimeout(timer);
                    var query = input.value.trim();
                    if (query.length < {{ \App\Services\MemberAccount::MIN_SEARCH_LENGTH }}) {
                        lastQuery = '';
                        list.replaceChildren();
                        status.textContent = '';
                        return;
                    }
                    timer = setTimeout(function() {
                        search(query);
                    }, 300);
                });

                document.getElementById('member-clear').addEventListener('click', function() {
                    ['name', 'surname', 'email'].forEach(function(id) {
                        document.getElementById(id).value = '';
                    });
                    selected.hidden = true;
                    input.focus();
                });
            }
        })();
    </script>
@endsection
