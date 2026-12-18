@extends('layouts.master')

@section('content')
    @include('admin.users._style')

    <div class="container user-admin-page">
        <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
            <div>
                <h1 class="mb-1">{{ $title }}</h1>
                <p class="text-muted mb-0">กำหนดระดับผู้ใช้ สิทธิ์ admin / editor และตั้งรหัสผ่านใหม่ — เฉพาะ superadmin</p>
            </div>
            <a href="{{ route('admin.users.create') }}" class="btn btn-gold">+ เพิ่มผู้ใช้</a>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <form method="GET" action="{{ route('admin.users.index') }}" class="d-flex flex-wrap align-items-center gap-2 mb-3">
            <div class="btn-group" role="group" aria-label="ตัวกรองผู้ใช้">
                <input type="radio" class="btn-check" name="filter" id="filter-staff" value="staff"
                    {{ $filter === 'staff' ? 'checked' : '' }} onchange="this.form.submit()">
                <label class="btn btn-outline-gold" for="filter-staff">เฉพาะผู้มีสิทธิ์</label>
                <input type="radio" class="btn-check" name="filter" id="filter-all" value="all"
                    {{ $filter === 'all' ? 'checked' : '' }} onchange="this.form.submit()">
                <label class="btn btn-outline-gold" for="filter-all">ผู้ใช้ทั้งหมด</label>
            </div>
            <input type="search" name="q" value="{{ $search }}" class="form-control search-input"
                placeholder="ค้นหาอีเมล / ชื่อ / นามสกุล">
            <button type="submit" class="btn btn-outline-secondary">ค้นหา</button>
            @if ($search !== '')
                <a href="{{ route('admin.users.index', ['filter' => $filter]) }}" class="btn btn-link">ล้างคำค้น</a>
            @endif
        </form>

        <div class="table-responsive">
            <table class="table align-middle user-table">
                <thead>
                    <tr>
                        <th>ชื่อ - นามสกุล</th>
                        <th>อีเมล</th>
                        <th>ระดับ (role)</th>
                        <th class="text-center">admin</th>
                        <th class="text-center">editor</th>
                        <th>แก้ไขล่าสุด</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr @class(['is-self' => Auth::id() === $user->id])>
                            <td>
                                <strong>{{ $user->name ?: '-' }}</strong> {{ $user->surname }}
                                @if (Auth::id() === $user->id)
                                    <span class="badge bg-secondary-subtle text-secondary-emphasis ms-1">คุณ</span>
                                @endif
                            </td>
                            <td class="text-break">{{ $user->email ?: '-' }}</td>
                            <td><span class="role-badge role-{{ $user->role ?: 'none' }}">{{ $user->role ?: '-' }}</span></td>
                            <td class="text-center">
                                @if ((int) $user->admin === 1)
                                    <span class="flag flag-on" title="มีสิทธิ์ admin">✓</span>
                                @else
                                    <span class="flag" title="ไม่มีสิทธิ์">–</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ((int) $user->editor === 1)
                                    <span class="flag flag-on" title="มีสิทธิ์ editor">✓</span>
                                @else
                                    <span class="flag" title="ไม่มีสิทธิ์">–</span>
                                @endif
                            </td>
                            <td class="text-muted small">{{ optional($user->updated_at)->format('d/m/Y H:i') }}</td>
                            <td class="text-end">
                                <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-gold">
                                    แก้ไข / ตั้งรหัสผ่าน
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">ไม่พบผู้ใช้</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center">
            <small class="text-muted">ทั้งหมด {{ number_format($users->total()) }} รายการ</small>
            {{ $users->links('pagination::bootstrap-4') }}
        </div>
    </div>
@endsection
