<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('code') - @yield('title') | {{ config('app.name', 'Artiv') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Signika:wght@700&display=swap" rel="stylesheet">

    <style>
        *, *::before, *::after {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background-color: #ffffff;
            color: #222222;
            padding: 1rem;
            font-family: 'DM Sans', ui-sans-serif, system-ui, -apple-system, sans-serif;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        .err-container {
            text-align: center;
            max-width: 640px;
            width: 100%;
            animation: containerIn 0.7s cubic-bezier(0.43, 0.13, 0.23, 0.96) both;
        }

        .err-code-row {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 1rem;
            margin-bottom: 2rem;
        }

        @media (min-width: 768px) {
            .err-code-row {
                gap: 1.5rem;
                margin-bottom: 3rem;
            }
        }

        .err-digit {
            font-family: 'Signika', sans-serif;
            font-size: 80px;
            line-height: 1;
            font-weight: 700;
            color: #222222;
            opacity: 0.7;
            user-select: none;
        }

        .err-digit--left {
            animation: digitLeftIn 0.8s cubic-bezier(0.43, 0.13, 0.23, 0.96) 0.1s both;
        }

        .err-digit--right {
            animation: digitRightIn 0.8s cubic-bezier(0.43, 0.13, 0.23, 0.96) 0.1s both;
        }

        @media (min-width: 768px) {
            .err-digit {
                font-size: 120px;
            }
        }

        .err-ghost-wrap {
            animation:
                ghostIn 0.6s cubic-bezier(0.43, 0.13, 0.23, 0.96) 0.1s both,
                ghostFloat 2s ease-in-out 0.7s infinite alternate;
            cursor: pointer;
            transition: transform 0.35s cubic-bezier(0.43, 0.13, 0.23, 0.96);
        }

        .err-ghost-wrap:hover {
            animation: ghostWobble 0.9s ease-in-out infinite alternate;
        }

        .err-ghost-img {
            width: 80px;
            height: 80px;
            object-fit: contain;
            user-select: none;
            -webkit-user-drag: none;
            display: block;
        }

        @media (min-width: 768px) {
            .err-ghost-img {
                width: 120px;
                height: 120px;
            }
        }

        .err-heading {
            font-size: 1.875rem;
            line-height: 2.25rem;
            font-weight: 700;
            color: #222222;
            opacity: 0.7;
            margin-bottom: 1rem;
            user-select: none;
            animation: itemIn 0.6s cubic-bezier(0.43, 0.13, 0.23, 0.96) 0.2s both;
        }

        @media (min-width: 768px) {
            .err-heading {
                font-size: 3rem;
                line-height: 1.15;
                margin-bottom: 1.5rem;
            }
        }

        .err-message {
            font-size: 1.125rem;
            line-height: 1.75rem;
            color: #222222;
            opacity: 0.5;
            margin-bottom: 2rem;
            user-select: none;
            animation: itemIn 0.6s cubic-bezier(0.43, 0.13, 0.23, 0.96) 0.3s both;
        }

        @media (min-width: 768px) {
            .err-message {
                font-size: 1.25rem;
                margin-bottom: 3rem;
            }
        }

        .err-cta-wrap {
            display: flex;
            justify-content: center;
            animation: itemIn 0.6s cubic-bezier(0.43, 0.13, 0.23, 0.96) 0.4s both;
        }

        /* FlowButton */
        .flow-btn {
            position: relative;
            display: inline-flex;
            align-items: center;
            gap: 0.25rem;
            overflow: hidden;
            border-radius: 100px;
            border: 1.5px solid rgba(51, 51, 51, 0.4);
            background: transparent;
            padding: 0.75rem 2rem;
            font-family: inherit;
            font-size: 0.875rem;
            font-weight: 600;
            color: #111111;
            text-decoration: none;
            cursor: pointer;
            transition:
                border-color 600ms cubic-bezier(0.23, 1, 0.32, 1),
                border-radius 600ms cubic-bezier(0.23, 1, 0.32, 1),
                color 600ms cubic-bezier(0.23, 1, 0.32, 1),
                transform 300ms cubic-bezier(0.43, 0.13, 0.23, 0.96);
        }

        .flow-btn:hover {
            border-color: transparent;
            border-radius: 12px;
            color: #ffffff;
            transform: scale(1.05);
        }

        .flow-btn:active {
            transform: scale(0.95);
        }

        .flow-btn__arrow {
            position: absolute;
            width: 1rem;
            height: 1rem;
            stroke: #111111;
            fill: none;
            z-index: 9;
            transition:
                left 800ms cubic-bezier(0.34, 1.56, 0.64, 1),
                right 800ms cubic-bezier(0.34, 1.56, 0.64, 1),
                stroke 600ms ease;
        }

        .flow-btn__arrow--left {
            left: -25%;
        }

        .flow-btn:hover .flow-btn__arrow--left {
            left: 1rem;
            stroke: #ffffff;
        }

        .flow-btn__arrow--right {
            right: 1rem;
        }

        .flow-btn:hover .flow-btn__arrow--right {
            right: -25%;
            stroke: #ffffff;
        }

        .flow-btn__text {
            position: relative;
            z-index: 1;
            transform: translateX(-0.75rem);
            transition: transform 800ms ease-out;
        }

        .flow-btn:hover .flow-btn__text {
            transform: translateX(0.75rem);
        }

        .flow-btn__circle {
            position: absolute;
            top: 50%;
            left: 50%;
            width: 1rem;
            height: 1rem;
            background-color: #111111;
            border-radius: 50%;
            opacity: 0;
            transform: translate(-50%, -50%);
            transition:
                width 800ms cubic-bezier(0.19, 1, 0.22, 1),
                height 800ms cubic-bezier(0.19, 1, 0.22, 1),
                opacity 800ms cubic-bezier(0.19, 1, 0.22, 1);
        }

        .flow-btn:hover .flow-btn__circle {
            width: 240px;
            height: 240px;
            opacity: 1;
        }

        .err-footer {
            margin-top: 3rem;
            animation: itemIn 0.6s cubic-bezier(0.43, 0.13, 0.23, 0.96) 0.5s both;
        }

        .err-meaning-btn {
            background: none;
            border: none;
            font-family: inherit;
            font-size: 0.95rem;
            color: #222222;
            opacity: 0.5;
            text-decoration: underline;
            cursor: pointer;
            user-select: none;
            transition: opacity 0.2s ease;
        }

        .err-meaning-btn:hover {
            opacity: 0.75;
        }

        .err-meaning-box {
            display: none;
            margin: 1rem auto 0;
            max-width: 420px;
            padding: 0.875rem 1.125rem;
            border-radius: 12px;
            border: 1px solid rgba(34, 34, 34, 0.12);
            background-color: #fafafa;
            font-size: 0.875rem;
            line-height: 1.5;
            color: rgba(34, 34, 34, 0.7);
        }

        .err-meaning-box.is-open {
            display: block;
            animation: itemIn 0.25s ease-out both;
        }

        @keyframes containerIn {
            from { opacity: 0; transform: translateY(30px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        @keyframes itemIn {
            from { opacity: 0; transform: translateY(20px); }
            to   { opacity: 1; transform: translateY(0); }
        }

        @keyframes digitLeftIn {
            from { opacity: 0; transform: translate(-40px, 15px) rotate(-5deg); }
            to   { opacity: 0.7; transform: translate(0, 0) rotate(0deg); }
        }

        @keyframes digitRightIn {
            from { opacity: 0; transform: translate(40px, 15px) rotate(5deg); }
            to   { opacity: 0.7; transform: translate(0, 0) rotate(0deg); }
        }

        @keyframes ghostIn {
            from { opacity: 0; transform: scale(0.8) translateY(15px) rotate(-5deg); }
            to   { opacity: 1; transform: scale(1) translateY(0) rotate(0deg); }
        }

        @keyframes ghostFloat {
            from { transform: translateY(-5px); }
            to   { transform: translateY(5px); }
        }

        @keyframes ghostWobble {
            0%   { transform: scale(1.1) translateY(-10px) rotate(0deg); }
            25%  { transform: scale(1.1) translateY(-10px) rotate(-5deg); }
            50%  { transform: scale(1.1) translateY(-10px) rotate(5deg); }
            75%  { transform: scale(1.1) translateY(-10px) rotate(-5deg); }
            100% { transform: scale(1.1) translateY(-10px) rotate(0deg); }
        }
    </style>
</head>
<body>
    <main class="err-container">
        <div class="err-code-row">
            <span class="err-digit err-digit--left">@yield('digit_left')</span>

            <div class="err-ghost-wrap" aria-hidden="true">
                <img
                    src="https://cdn.21st.dev/assets/mirror/88/8848c4fd858052c49c5a5d7267489c02b021c6cf3e31bfec02787e16f1ab7d0e.png"
                    alt="Ghost"
                    class="err-ghost-img"
                    draggable="false"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='block';"
                >
                <svg class="err-ghost-img" style="display:none;" viewBox="0 0 120 120" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M60 14C36.8 14 22 31.2 22 54V98C22 101.5 26 103.5 28.8 101.4L39 93.8C41.2 92.2 44.3 92.4 46.2 94.3L55.5 103.4C58 105.8 62 105.8 64.5 103.4L73.8 94.3C75.7 92.4 78.8 92.2 81 93.8L91.2 101.4C94 103.5 98 101.5 98 98V54C98 31.2 83.2 14 60 14Z" fill="#222222" fill-opacity="0.12" stroke="#222222" stroke-opacity="0.7" stroke-width="4" stroke-linejoin="round"/>
                    <circle cx="47" cy="54" r="5" fill="#222222" fill-opacity="0.75"/>
                    <circle cx="73" cy="54" r="5" fill="#222222" fill-opacity="0.75"/>
                    <path d="M52 69C54.5 72 65.5 72 68 69" stroke="#222222" stroke-opacity="0.75" stroke-width="3.5" stroke-linecap="round"/>
                </svg>
            </div>

            <span class="err-digit err-digit--right">@yield('digit_right')</span>
        </div>

        <h1 class="err-heading">@yield('heading')</h1>
        <p class="err-message">@yield('message')</p>

        <div class="err-cta-wrap">
            <a href="@yield('cta_url', url('/'))" class="flow-btn">
                <svg class="flow-btn__arrow flow-btn__arrow--left" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                </svg>

                <span class="flow-btn__text">@yield('cta_text', 'Kembali ke Beranda')</span>
                <span class="flow-btn__circle"></span>

                <svg class="flow-btn__arrow flow-btn__arrow--right" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                </svg>
            </a>
        </div>

        <div class="err-footer">
            <button type="button" class="err-meaning-btn" onclick="document.getElementById('err-meaning').classList.toggle('is-open')">
                Apa arti @yield('code')?
            </button>
            <div id="err-meaning" class="err-meaning-box">
                @yield('meaning')
            </div>
        </div>
    </main>
</body>
</html>
