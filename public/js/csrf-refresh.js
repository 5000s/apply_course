/*
 * กัน "CSRF token mismatch" เมื่อเปิดหน้าค้างไว้นาน (session หมดอายุ) หรือเข้าสู่ระบบใหม่จากแท็บอื่น
 *
 *   1. กลับมาที่หน้านี้จากแท็บ/หน้าต่างอื่น หรือไม่ได้ใช้เกิน STALE_MS → ขอ token ใหม่ใส่ <meta> และทุกฟอร์มบนหน้า
 *   2. AJAX (jQuery) ที่ถูกปฏิเสธด้วย 419 → ขอ token ใหม่แล้วส่งซ้ำให้ 1 ครั้ง
 *   3. ฟอร์มปกติที่กดส่งระหว่างรอ token ใหม่ → รอให้เสร็จก่อนแล้วค่อยส่ง
 *   4. ถ้าหลุดจากระบบแล้วจริง (401) → แจ้งให้เข้าสู่ระบบใหม่
 *
 * โค้ดที่ใช้ fetch() ส่ง POST ให้เรียก csrfFetch(url, options) แทน จะได้การส่งซ้ำแบบเดียวกับข้อ 2
 *
 * ต้องโหลดหลัง swal-helpers.js
 */
(function (window, document) {
    'use strict';

    var TOKEN_URL = '/csrf-token';
    var STALE_MS = 30 * 60 * 1000;
    var CSRF_EXPIRED = 419;
    var UNAUTHENTICATED = 401;
    var TEXT = document.currentScript.dataset.locale === 'en' ? {
        expired: 'Your session has expired. Please log in again. This change was not saved.',
        login: 'Log in again',
        close: 'Close'
    } : {
        expired: 'หมดเวลาการใช้งาน กรุณาเข้าสู่ระบบใหม่ (รายการนี้ยังไม่ถูกบันทึก)',
        login: 'เข้าสู่ระบบใหม่',
        close: 'ปิด'
    };

    var lastFreshAt = Date.now();
    var pending = null;

    function applyToken(token) {
        document.querySelectorAll('meta[name="csrf-token"]').forEach(function (meta) {
            meta.setAttribute('content', token);
        });
        document.querySelectorAll('input[name="_token"]').forEach(function (input) {
            input.value = token;
        });
    }

    // คำขอพร้อมกันหลายรายการใช้ผลลัพธ์เดียวกัน
    function refreshToken() {
        if (!pending) {
            pending = window.fetch(TOKEN_URL, {
                credentials: 'same-origin',
                cache: 'no-store',
                headers: {
                    Accept: 'application/json',
                    // ไม่ให้ Laravel จำ URL นี้เป็น "หน้าก่อนหน้า" ของ back()
                    'X-Requested-With': 'XMLHttpRequest'
                }
            }).then(function (response) {
                if (!response.ok) {
                    throw new Error('csrf-token: HTTP ' + response.status);
                }
                return response.json();
            }).then(function (data) {
                applyToken(data.token);
                lastFreshAt = Date.now();
                pending = null;
                return data.token;
            }, function (error) {
                pending = null;
                throw error;
            });
        }
        return pending;
    }

    function refreshIfStale() {
        if (Date.now() - lastFreshAt >= STALE_MS) {
            refreshQuietly();
        }
    }

    // อาจออกจากระบบ/เข้าระบบใหม่ในแท็บอื่น token จึงเปลี่ยนได้แม้เพิ่งเปิดหน้านี้
    function refreshOnReturn() {
        if (document.visibilityState !== 'hidden') {
            refreshQuietly();
        }
    }

    function refreshQuietly() {
        refreshToken().catch(function (error) {
            // ยังไม่ต้องรบกวนผู้ใช้: ถ้าบันทึกแล้วถูกปฏิเสธ จะลองใหม่และแจ้งในขั้นตอนนั้น
            console.warn('Could not refresh the CSRF token', error);
        });
    }

    function withToken(data, token) {
        if (window.FormData && data instanceof window.FormData) {
            data.set('_token', token);
            return data;
        }
        if (typeof data === 'string') {
            return data.replace(/(^|&)_token=[^&]*/, '$1_token=' + encodeURIComponent(token));
        }
        if (Array.isArray(data)) {
            return data.map(function (field) {
                return field.name === '_token' ? {name: '_token', value: token} : field;
            });
        }
        return data && data._token !== undefined ? Object.assign({}, data, {_token: token}) : data;
    }

    function askToLogin() {
        window.swalConfirm(TEXT.expired, {confirmText: TEXT.login, cancelText: TEXT.close}).then(function (ok) {
            if (ok) {
                window.location.reload();
            }
        });
    }

    // fetch() ที่ขอ token ใหม่แล้วส่งซ้ำ 1 ครั้งเมื่อได้ 419
    function csrfFetch(url, options) {
        return window.fetch(url, options).then(function (response) {
            if (response.status !== CSRF_EXPIRED) {
                return response;
            }
            return refreshToken().then(function (token) {
                return window.fetch(url, Object.assign({}, options, {
                    body: withToken(options.body, token),
                    headers: Object.assign({}, options.headers, {'X-CSRF-TOKEN': token})
                }));
            }, function () {
                return response;
            });
        });
    }

    // ฟอร์มปกติ: ถ้ากำลังขอ token ใหม่อยู่ ให้รอก่อน มิฉะนั้นจะส่ง token เก่าไปแล้วเจอหน้า 419
    function holdSubmitWhileRefreshing(event) {
        var form = event.target;
        var submitter = event.submitter;
        var isConfirmed = form.dataset.swalConfirmed === '1';
        if (!pending || event.defaultPrevented || form.method !== 'post' || typeof form.requestSubmit !== 'function') {
            return;
        }

        event.preventDefault();
        event.stopImmediatePropagation();

        function resubmit() {
            // คงสถานะ "ยืนยันแล้ว" ของ swal-helpers.js ไว้ ไม่ให้ถามยืนยันซ้ำ
            if (isConfirmed) {
                form.dataset.swalConfirmed = '1';
            }
            try {
                form.requestSubmit(submitter && submitter.form === form ? submitter : undefined);
            } finally {
                delete form.dataset.swalConfirmed;
            }
        }
        pending.then(resubmit, resubmit);
    }

    function installRetry($) {
        $.ajaxPrefilter(function (options, original, jqXHR) {
            var isRead = /^(GET|HEAD|OPTIONS)$/i.test(options.type || 'GET');
            if (isRead || options.crossDomain || options.csrfRetried) {
                return;
            }

            var result = $.Deferred();
            // complete ของหน้าที่เรียกต้องทำงานหลัง success/error ของผลลัพธ์สุดท้าย ไม่ใช่หลังครั้งแรกที่ได้ 419
            var complete = $.Callbacks().add(options.complete);
            options.complete = null;

            function resolve(context, args) {
                result.resolveWith(context, args);
                complete.fireWith(context, [args[2], args[1]]);
            }

            function reject(context, args) {
                result.rejectWith(context, args);
                complete.fireWith(context, [args[0], args[1]]);
            }

            function rejectOrAskToLogin(context, args) {
                var xhr = args[0];
                var isLoggedOut = xhr.status === UNAUTHENTICATED || xhr.status === CSRF_EXPIRED;
                if (isLoggedOut) {
                    // หน้าที่เรียกจะแสดงข้อความนี้แทนข้อความภาษาอังกฤษของระบบ
                    xhr.responseText = TEXT.expired;
                    xhr.responseJSON = {message: TEXT.expired};
                }
                reject(context, args);
                if (isLoggedOut) {
                    // แสดงหลัง .fail() ของหน้าที่เรียก เพื่อให้เหลือ popup เดียว (SweetAlert แทนที่อันเดิม)
                    window.setTimeout(askToLogin, 0);
                }
            }

            jqXHR.then(function () {
                resolve(this, arguments);
            }, function (xhr) {
                var context = this;
                var args = arguments;
                if (xhr.status !== CSRF_EXPIRED) {
                    reject(context, args);
                    return;
                }

                refreshToken().then(function (token) {
                    $.ajax($.extend({}, original, {
                        url: options.url,
                        data: withToken(original.data, token),
                        headers: $.extend({}, original.headers, {'X-CSRF-TOKEN': token}),
                        // null ไม่ใช่ undefined: $.extend ข้าม undefined แล้ว callback เดิมจะทำงานซ้ำ
                        success: null,
                        error: null,
                        complete: null,
                        csrfRetried: true
                    })).then(function () {
                        resolve(this, arguments);
                    }, function () {
                        rejectOrAskToLogin(this, arguments);
                    });
                }, function () {
                    reject(context, args);
                });
            });

            // success/error และ .done()/.fail() ของหน้าที่เรียก จะรอผลหลังส่งซ้ำ
            result.promise(jqXHR);
        });
    }

    ['pointerdown', 'keydown'].forEach(function (name) {
        document.addEventListener(name, refreshIfStale, true);
    });
    document.addEventListener('visibilitychange', refreshOnReturn);
    window.addEventListener('focus', refreshOnReturn);
    document.addEventListener('submit', holdSubmitWhileRefreshing, true);
    window.csrfFetch = csrfFetch;

    // บางหน้าโหลด jQuery ทีหลังไฟล์นี้
    document.addEventListener('DOMContentLoaded', function () {
        if (window.jQuery) {
            installRetry(window.jQuery);
        }
    });
})(window, document);
