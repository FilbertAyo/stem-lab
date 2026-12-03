@extends('emails.layout')

@section('title', 'Your idea was returned to draft')

@section('body')
    <p style="margin: 0 0 20px 0;">Hi {{ $teacherName }},</p>
    <p style="margin: 0 0 16px 0;">
        The idea submitted by <strong>{{ $schoolName }}</strong> for <strong>{{ $competitionName }}</strong>
        has been returned to <strong>draft</strong> by the organisers so you can edit it.
    </p>
    <p style="margin: 0 0 16px 0;">
        Idea: <strong>{{ $ideaTitle }}</strong>
    </p>
    <p style="margin: 0 0 8px 0;"><strong>Reason from the organisers:</strong></p>
    <div style="margin: 0 0 24px 0; padding: 12px 16px; background-color: #f5f7f8; border-left: 4px solid {{ config('mail-branding.primary_color') }}; border-radius: 4px;">
        {!! nl2br(e($reason)) !!}
    </div>
    <p style="margin: 0 0 24px 0;">
        Please update your idea and submit it again before the idea submission phase closes.
    </p>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
        <tr>
            <td align="center" style="padding-bottom: 24px;">
                <a href="{{ $competitionUrl }}" style="display: inline-block; padding: 14px 32px; background-color: {{ config('mail-branding.primary_color') }}; color: #ffffff !important; text-decoration: none; font-weight: 600; font-size: 16px; border-radius: 9999px;">Edit idea</a>
            </td>
        </tr>
    </table>
    <p style="margin: 0; font-size: 14px; color: rgba(31, 42, 46, 0.8);">
        If you have questions, reply to this email or contact us at {{ config('mail.from.address') }}.
    </p>
@endsection
