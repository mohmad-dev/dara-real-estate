<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PublicMapController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('public.map-explore', [
            'embed' => $request->boolean('embed'),
            'mini' => $request->boolean('mini'),
            'focusCode' => is_string($request->query('focus')) ? strtoupper(trim((string) $request->query('focus'))) : null,
            'initialOffer' => is_string($request->query('offer')) ? trim((string) $request->query('offer')) : 'all',
            'initialDistrict' => is_string($request->query('district')) ? trim((string) $request->query('district')) : 'all',
        ]);
    }
}
