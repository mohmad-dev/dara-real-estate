<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

class PublicLegalController extends Controller
{
    public function privacy(): View
    {
        return view('public.legal-page', [
            'title' => __('public.seo.privacy_title'),
            'metaDescription' => __('public.legal.privacy_intro'),
            'canonicalUrl' => route('public.privacy'),
            'heading' => __('public.legal.privacy_title'),
            'intro' => __('public.legal.privacy_intro'),
            'sections' => __('public.legal.privacy_sections'),
        ]);
    }

    public function terms(): View
    {
        return view('public.legal-page', [
            'title' => __('public.seo.terms_title'),
            'metaDescription' => __('public.legal.terms_intro'),
            'canonicalUrl' => route('public.terms'),
            'heading' => __('public.legal.terms_title'),
            'intro' => __('public.legal.terms_intro'),
            'sections' => __('public.legal.terms_sections'),
        ]);
    }
}
