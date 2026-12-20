<?php

use Illuminate\Support\Carbon;

if (! function_exists('formatDate')) {
    function formatDate($value): string
    {
        if (! $value) {
            return '-';
        }
        try {
            return Carbon::parse($value)->locale(app()->getLocale())->translatedFormat('j M Y');
        } catch (\Throwable) {
            return '-';
        }
    }
}

if (! function_exists('formatDateTime')) {
    function formatDateTime($value): string
    {
        if (! $value) {
            return '-';
        }
        try {
            return Carbon::parse($value)->locale(app()->getLocale())->translatedFormat('j M Y H:i');
        } catch (\Throwable) {
            return '-';
        }
    }
}
