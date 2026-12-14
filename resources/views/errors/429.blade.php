@extends('errors.layout')

@section('code', '429')
@section('title', 'Too Many Requests')
@section('icon', 'fa-solid fa-gauge-high')
@section('icon-bg', 'bg-amber-50 text-amber-600')
@section('badge-class', 'bg-amber-50 text-amber-700')
@section('message', 'You have made too many requests in a short period. Please wait a moment and try again.')
