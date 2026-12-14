@extends('errors.layout')

@section('code', '500')
@section('title', 'Internal Server Error')
@section('icon', 'fa-solid fa-server')
@section('icon-bg', 'bg-red-50 text-red-600')
@section('badge-class', 'bg-red-50 text-red-700')
@section('message', 'Something went wrong on our end. Our team has been notified and we are working to fix it. Please try again in a few moments.')
