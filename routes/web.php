<?php

use App\Modules\LMS\Http\Controllers\Web\CertificateController;
use Illuminate\Support\Facades\Route;

Route::get('/certificates/verify/{verificationCode}', [CertificateController::class, 'verify'])->name('web.certificates.verify');

require __DIR__.'/web_core.php';

Route::middleware('auth')->group(function (): void {
    require __DIR__.'/web_core_authenticated.php';
    require __DIR__.'/web_acl_global.php';

    Route::get('/', fn () => redirect()->route('web.dashboard'))->name('web.home');



    require __DIR__.'/billing_web.php';

    // Platform-level subscription payment review is restricted to SUPERADMIN.

    require __DIR__.'/web_lms.php';
});

require __DIR__.'/web_sosmed.php';
