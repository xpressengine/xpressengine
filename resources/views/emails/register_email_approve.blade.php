@extends('emails.common')

@php
    /**
     * @var \Xpressengine\User\EmailInterface $mail
     * @var object{id: int|string} $token
     */
    $approvalUrl = app(\App\Http\Middleware\AccountOrigin::class)->route('auth.approve_email', [
        'token' => $token->id,
        'code' => $mail->confirmation_code,
    ]);
@endphp

@section('content')
    <table
            role="presentation"
            width="100%"
            cellpadding="0"
            cellspacing="0"
            style="
                padding:0; margin:0 auto; border:0; width:100%; background:#fff;
                border-spacing:0; border-collapse:collapse; table-layout:fixed;
            "
    >
        <tr>
            <td style="padding:52px 0 0; border:0; text-align:center;">
                <h2 style="
                    padding:0; margin:0 0 20px; font-size:28px; line-height:36px;
                    font-weight:bold; letter-spacing:-0.01em; word-break:keep-all; color:#333;
                ">
                    {{ xe_trans('xe::emailConfirm') }}
                </h2>
            </td>
        </tr>

        <tr>
            <td style="padding:0; border:0; text-align:center;">
                <p style="margin:0;">
                    {!! xe_trans('xe::registerEmailConfirmMessage') !!}
                </p>
            </td>
        </tr>

        <tr>
            <td style="padding:40px 0 52px; border:0; text-align:center;">
                <a
                        href="{{ $approvalUrl }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        style="
                            display:inline-block; padding:9px 52px; margin:0; border:0;
                            border-radius:3px; font-size:15px; color:#fff; text-decoration:none;
                            text-align:center; background:#345bd9;
                        "
                >{{ xe_trans('xe::continueRegister') }}</a>
            </td>
        </tr>
    </table>
@endsection
