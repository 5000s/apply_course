/*
 * SweetAlert2 แทน confirm()/alert() ของเบราว์เซอร์
 * (popup ของเบราว์เซอร์ถูกบล็อกในบางเบราว์เซอร์/หน้าแบบฝัง และทดสอบอัตโนมัติไม่ได้)
 *
 *   swalConfirm('ยืนยันลบ?').then(function (ok) { if (ok) { ... } });
 *   swalAlert('บันทึกไม่สำเร็จ', 'error');
 *
 * แบบไม่ต้องเขียน JS: ใส่ data-confirm ที่ <form>, ปุ่ม submit หรือ <a>
 *   <form data-confirm="ยืนยันการลบ?"> ... </form>
 *   <button type="submit" data-confirm="ลบทีมนี้?" data-confirm-danger>Delete</button>
 *   ตัวเลือก: data-confirm-title, data-confirm-ok, data-confirm-cancel, data-confirm-danger
 *
 * ต้องโหลดหลัง sweetalert2 — ถ้าโหลด SweetAlert ไม่ได้ จะกลับไปใช้ confirm()/alert() เดิม
 */
(function (window, document) {
    'use strict';

    var COLORS = {primary: '#c9a750', danger: '#d33', cancel: '#6c757d'};
    var labels = {ok: 'ยืนยัน', cancel: 'ยกเลิก', alertOk: 'OK'};

    // ข้อความใน popup เป็นข้อความล้วน (กัน XSS) และให้ \n ขึ้นบรรทัดใหม่
    var style = document.createElement('style');
    // หน้าที่โหลด Tailwind (เช่นรายชื่อผู้สมัคร) ตั้งพื้นปุ่มทุกปุ่มเป็นโปร่งใส → ปุ่ม SweetAlert มองไม่เห็น จึงบังคับสีกลับ
    style.textContent = '.swal-plain-text{white-space:pre-line}'
        + '.swal2-styled.swal2-confirm{background-color:var(--swal2-confirm-button-background-color,#7066e0)!important}'
        + '.swal2-styled.swal2-deny{background-color:var(--swal2-deny-button-background-color,#dc3741)!important}'
        + '.swal2-styled.swal2-cancel{background-color:var(--swal2-cancel-button-background-color,#6e7881)!important}';
    document.head.appendChild(style);

    var CUSTOM_CLASS = {title: 'swal-plain-text', htmlContainer: 'swal-plain-text'};

    function hasSwal() {
        return typeof window.Swal !== 'undefined' && typeof window.Swal.fire === 'function';
    }

    function swalConfirm(message, options) {
        options = options || {};
        if (!hasSwal()) {
            return Promise.resolve(window.confirm(message));
        }

        return window.Swal.fire({
            titleText: options.title || message,
            text: options.title ? message : undefined,
            customClass: CUSTOM_CLASS,
            icon: options.icon || 'warning',
            showCancelButton: true,
            confirmButtonText: options.confirmText || labels.ok,
            cancelButtonText: options.cancelText || labels.cancel,
            confirmButtonColor: options.danger ? COLORS.danger : COLORS.primary,
            cancelButtonColor: COLORS.cancel,
            reverseButtons: true,
            focusCancel: !!options.danger
        }).then(function (result) {
            return result.isConfirmed === true;
        });
    }

    function swalAlert(message, icon, options) {
        options = options || {};
        if (!hasSwal()) {
            window.alert(message);
            return Promise.resolve();
        }

        return window.Swal.fire({
            titleText: options.title,
            customClass: CUSTOM_CLASS,
            text: String(message === undefined || message === null ? '' : message),
            icon: icon || 'info',
            confirmButtonText: options.confirmText || labels.alertOk,
            confirmButtonColor: COLORS.primary
        });
    }

    function setLabels(next) {
        Object.keys(next || {}).forEach(function (key) {
            if (next[key]) {
                labels[key] = next[key];
            }
        });
    }

    function optionsFrom(el) {
        return {
            title: el.getAttribute('data-confirm-title') || undefined,
            confirmText: el.getAttribute('data-confirm-ok') || undefined,
            cancelText: el.getAttribute('data-confirm-cancel') || undefined,
            danger: el.hasAttribute('data-confirm-danger')
        };
    }

    // ส่งฟอร์มต่อหลังยืนยัน โดยคงปุ่มที่กด (name/value) ไว้เหมือนการกดปกติ
    // (requestSubmit ยิง submit event ทันที จึงลบธงได้เลยหลังเรียก — ถ้าเบราว์เซอร์บล็อกเพราะกรอกไม่ครบ ธงจะไม่ค้าง)
    function submitConfirmed(form, submitter) {
        form.dataset.swalConfirmed = '1';
        try {
            if (typeof form.requestSubmit === 'function') {
                form.requestSubmit(submitter && submitter.form === form ? submitter : undefined);
            } else {
                form.submit();
            }
        } finally {
            delete form.dataset.swalConfirmed;
        }
    }

    // ปุ่ม/ลิงก์ที่มี data-confirm
    document.addEventListener('click', function (event) {
        var el = event.target.closest('[data-confirm]');
        if (!el || el.tagName === 'FORM' || el.dataset.swalConfirmed === '1') {
            if (el) {
                delete el.dataset.swalConfirmed;
            }
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        swalConfirm(el.getAttribute('data-confirm'), optionsFrom(el)).then(function (ok) {
            if (!ok) {
                return;
            }
            if (el.form && el.type === 'submit') {
                submitConfirmed(el.form, el);
            } else if (el.tagName === 'A' && el.href) {
                window.location.href = el.href;
            } else {
                el.dataset.swalConfirmed = '1';
                el.click();
            }
        });
    }, true);

    // ฟอร์มที่มี data-confirm (เดิมคือ onsubmit="return confirm(...)")
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (form.dataset.swalConfirmed === '1') {
            return;
        }
        if (!form.hasAttribute('data-confirm')) {
            return;
        }

        event.preventDefault();
        event.stopPropagation();

        var submitter = event.submitter;
        swalConfirm(form.getAttribute('data-confirm'), optionsFrom(form)).then(function (ok) {
            if (ok) {
                submitConfirmed(form, submitter);
            }
        });
    }, true);

    window.swalConfirm = swalConfirm;
    window.swalAlert = swalAlert;
    window.SwalHelpers = {confirm: swalConfirm, alert: swalAlert, setLabels: setLabels};
})(window, document);
