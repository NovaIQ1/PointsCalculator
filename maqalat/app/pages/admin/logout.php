<?php
/** تسجيل الخروج (POST فقط) */
if (is_post()) {
    csrf_verify();
    logout();
}
redirect(admin_url('login'));
