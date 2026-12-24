@php
    XeFrontend::html('welcome_message_widget_style')
        ->content('
<style>
    .xe-welcome-panel {
        border: none;
        border-radius: 5px;
        background: #345BD9;
        color: #ffffff;
        overflow: hidden;
        margin-bottom: 25px;
    }

    .xe-welcome-body {
        padding: 40px 32px;
        display: flex;
        flex-direction: column;
        position: relative;
    }

    .xe-welcome-blur {
        position: absolute;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.1);
        pointer-events: none;
    }

    .xe-welcome-blur-1 {
        top: -50px;
        left: -50px;
        width: 150px;
        height: 150px;
        filter: blur(30px);
    }

    .xe-welcome-blur-2 {
        bottom: -50px;
        right: -50px;
        width: 180px;
        height: 180px;
        filter: blur(35px);
    }

    .xe-welcome-title {
        margin: 0 0 12px 0;
        font-size: 26px;
        font-weight: 500;
        letter-spacing: -0.5px;
        line-height: 1.3;
        display: flex;
        align-items: center;
        gap: 3px;
        color: #ffffff;
    }

    .xe-welcome-icon {
        font-size: 40px;
    }

    .xe-welcome-desc {
        margin: 0 0 24px 0;
        font-size: 15px;
        color: rgba(255, 255, 255, 0.85);
        max-width: 520px;
        line-height: 1.6;
        font-weight: 400;
    }

    .xe-welcome-actions {
        display: flex;
        gap: 16px;
        flex-wrap: wrap;
        width: 100%;
        max-width: 500px;
    }

    .xe-btn.xe-welcome-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        text-decoration: none;
        font-size: 16px;
        font-weight: 700;
        padding: 10px 20px;
        transition: all 0.25s ease;
    }

    .xe-btn.xe-welcome-btn-primary {
        color: #4f46e5;
        background: #ffffff;
        border: none;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
    }

    .xe-btn.xe-welcome-btn-primary:hover,
    .xe-btn.xe-welcome-btn-primary:focus,
    .xe-btn.xe-welcome-btn-primary:active {
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.12);
        color: #4f46e5;
        background: #ffffff;
    }

    .xe-btn.xe-welcome-btn-secondary {
        color: #ffffff;
        border: 1px solid rgba(255, 255, 255, 0.8);
        background: rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(5px);
    }

    .xe-btn.xe-welcome-btn-secondary:hover,
    .xe-btn.xe-welcome-btn-secondary:focus,
    .xe-btn.xe-welcome-btn-secondary:active {
        transform: translateY(-2px);
        background: rgba(255, 255, 255, 0.25);
        color: #ffffff;
    }
</style>
')
        ->appendTo('head')
        ->load();
@endphp

<div class="panel xe-welcome-panel">
    <div class="panel-body xe-welcome-body">
        {{-- Background decorative blur shapes --}}
        <div class="xe-welcome-blur xe-welcome-blur-1"></div>
        <div class="xe-welcome-blur xe-welcome-blur-2"></div>

        {{-- Headline --}}
        <h2 class="xe-welcome-title">
            <i class="xi-xpressengine xe-welcome-icon"></i>
            <span>
                엑스프레스엔진 처음이신가요?
            </span>
        </h2>

        <p class="xe-welcome-desc">
            공식 교육자료와 기술지원 리소스를 통해 더 스마트하고 차별화된 환경을 경험해 보세요.
        </p>

        {{-- CTA Buttons --}}
        <div class="xe-welcome-actions">
            <a
                    href="https://www.xpressengine.com/guide/README"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="xe-btn xe-welcome-btn xe-welcome-btn-primary"
            >
                엑스프레스엔진 교육자료
            </a>

            <a
                    href="https://www.xpressengine.com/tech_service/getContact"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="xe-btn xe-welcome-btn xe-welcome-btn-secondary"
            >
                기술지원 받기
            </a>
        </div>
    </div>
</div>
