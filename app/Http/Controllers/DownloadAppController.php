<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class DownloadAppController extends Controller
{
    public function __invoke(): BinaryFileResponse|RedirectResponse
    {
        $apkPath = public_path('downloads/dara-app.apk');

        if (! is_file($apkPath)) {
            return redirect()
                ->route('public.home')
                ->with('download_unavailable', __('public.app_download.unavailable'));
        }

        return response()->download($apkPath, 'Dara-RealEstate.apk', [
            'Content-Type' => 'application/vnd.android.package-archive',
        ]);
    }
}
