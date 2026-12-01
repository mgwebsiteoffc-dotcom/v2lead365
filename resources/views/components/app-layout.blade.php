@php
    $pageTitle = isset($title) ? trim((string) $title) : 'Dashboard';
@endphp

@include('layouts.app', ['title' => $pageTitle])
