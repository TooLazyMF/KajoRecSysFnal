<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#09ba44" media="(prefers-color-scheme: light)">
    <meta name="theme-color" content="#20783e" media="(prefers-color-scheme: dark)">
    <link rel="icon" href="{{ asset('images/KajoRec-applogo.png') }}" type="image/png">
    <title>KAJOREC | Welcome</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            color-scheme: light dark;
            font-family: Arial, Helvetica, sans-serif;
            color: #292a25;
            background: #f6f5f1;
            --page-bg: #f6f5f1;
            --surface: #fff;
            --text: #292a25;
            --heading: #30392c;
            --muted: #777970;
            --label: #55574f;
            --border: #e1e3dc;
            --field-bg: #fff;
            --placeholder: #a0a198;
            --primary: #09ba44;
            --primary-hover: #079b38;
            --on-primary: #092010;
            --primary-soft: #dff7e6;
            --primary-ink: #28643a;
            --focus-ring: rgba(9, 186, 68, 0.18);
            --welcome-top: #3f5945;
            --welcome-copy: #394d3b;
            --welcome-muted: #485b48;
            --welcome-gradient:
                radial-gradient(ellipse at 84% 14%, rgba(226, 244, 218, 0.95), transparent 32%),
                linear-gradient(145deg, #e0ebdc 0%, #cfe0cb 53%, #b8d0b5 100%);
            --welcome-rings: rgba(255, 255, 255, 0.65);
            font-synthesis: none;
            text-rendering: optimizeLegibility;
            -webkit-font-smoothing: antialiased;
        }

        @media (prefers-color-scheme: dark) {
            :root {
                color-scheme: dark;
                color: #e8f0e9;
                background: #111712;
                --page-bg: #111712;
                --surface: #19231b;
                --text: #e8f0e9;
                --heading: #f2f8f3;
                --muted: #b3c1b5;
                --label: #d3dfd5;
                --border: #3d4d40;
                --field-bg: #111a13;
                --placeholder: #9aaa9c;
                --primary: #20783e;
                --primary-hover: #28894a;
                --on-primary: #fff;
                --primary-soft: #243d2b;
                --primary-ink: #91dfa6;
                --focus-ring: rgba(76, 185, 105, 0.24);
                --welcome-top: #d1e2d3;
                --welcome-copy: #f0f7f0;
                --welcome-muted: #d0dfd1;
                --welcome-gradient:
                    radial-gradient(ellipse at 84% 14%, rgba(50, 94, 59, 0.72), transparent 34%),
                    linear-gradient(145deg, #263d2c 0%, #1e3324 53%, #17271c 100%);
                --welcome-rings: rgba(220, 241, 223, 0.2);
            }
        }

        * {
            box-sizing: border-box;
        }

        body {
            min-width: 320px;
            min-height: 100vh;
            margin: 0;
            display: flex;
            flex-direction: column;
            background: var(--page-bg);
            color: var(--text);
        }

        body.welcome-shell > header {
            position: sticky;
            top: 0;
            z-index: 5;
            width: 100%;
            border-color: var(--border);
            background-color: var(--primary);
            color: var(--on-primary);
        }

        body.welcome-shell > header > div {
            min-height: 84px;
        }

        body.welcome-shell > header img {
            width: 68px !important;
            height: 68px !important;
        }

        body.welcome-shell > header nav a,
        body.welcome-shell > header span.whitespace-nowrap {
            color: var(--on-primary);
        }

        body.welcome-shell > header nav a:hover {
            color: var(--surface);
        }

        body.welcome-shell > header a.rounded-lg {
            border-color: var(--surface);
            background-color: var(--surface);
            color: var(--primary-ink);
        }

        body.welcome-shell > header a.rounded-lg.border {
            border-color: rgba(255, 255, 255, 0.7);
            background-color: transparent;
            color: var(--on-primary);
        }

        body.welcome-shell > header a.rounded-lg.border:hover {
            background-color: var(--surface);
            color: var(--primary-ink);
        }

        body.welcome-shell > header button[data-show-panel="login"] {
            border-color: #ffffff;
            background-color: #ffffff;
            color: #176b3a !important;
        }

        body.welcome-shell > header button[data-show-panel="login"]:hover {
            border-color: #f0f7f1;
            background-color: #f0f7f1;
            color: #12552e !important;
        }

        .auth-area {
            display: grid;
            flex: 1;
            place-items: center;
            width: 100%;
            padding: 8px 32px;
        }

        button,
        input,
        select {
            font: inherit;
        }

        .page {
            position: relative;
            display: grid;
            grid-template-columns: 1fr 1fr;
            width: min(1180px, 100%);
            min-height: min(560px, calc(100dvh - 105px));
            overflow: hidden;
            background: var(--surface);
            border: 1px solid rgba(41, 42, 37, 0.07);
            border-radius: 28px;
            box-shadow: 0 28px 80px rgba(46, 48, 39, 0.1);
        }

        @media (prefers-color-scheme: dark) {
            .page {
                border-color: rgba(220, 241, 223, 0.1);
                box-shadow: 0 28px 80px rgba(0, 0, 0, 0.32);
            }
        }

        .form-panel {
            position: relative;
            z-index: 2;
            left: 0;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 20px clamp(32px, 4vw, 52px);
            transition: left 700ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        .page[data-mode="register"] .form-panel,
        .page[data-mode="forgot"] .form-panel {
            left: 100%;
        }

        .brand {
            display: inline-flex;
            align-items: center;
            gap: 11px;
            margin-bottom: 16px;
            color: var(--heading);
            font-size: 14px;
            font-weight: 700;
            letter-spacing: 0.12em;
            text-transform: uppercase;
        }

        .brand-mark {
            display: grid;
            width: 34px;
            height: 34px;
            place-items: center;
            border-radius: 50%;
            background: var(--primary-soft);
            color: var(--primary-ink);
            font-family: Georgia, "Times New Roman", serif;
            font-size: 20px;
            letter-spacing: 0;
        }

        h1,
        h2,
        p {
            margin-top: 0;
        }

        .form-heading {
            margin-bottom: 9px;
            color: var(--heading);
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(34px, 4vw, 42px);
            font-weight: 500;
            letter-spacing: -0.04em;
        }

        .form-intro {
            margin-bottom: 28px;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.7;
        }

        .session-status {
            margin-bottom: 18px;
            color: var(--primary-ink);
            font-size: 14px;
        }

        .teacher-request-success {
            display: flex;
            align-items: flex-start;
            gap: 12px;
            margin: 0 0 20px;
            padding: 14px 16px;
            border: 1px solid var(--border);
            border-radius: 14px;
            background: var(--primary-soft);
            color: var(--primary-ink);
            font-size: 14px;
            line-height: 1.55;
        }

        .teacher-request-success svg {
            flex: 0 0 20px;
            margin-top: 1px;
        }

        .teacher-request-success strong {
            display: block;
            margin-bottom: 3px;
        }

        .mail-transport-alert {
            position: fixed;
            top: 24px;
            right: 24px;
            z-index: 1000;
            display: flex;
            align-items: flex-start;
            gap: 14px;
            width: min(420px, calc(100vw - 32px));
            padding: 16px 18px;
            border: 1px solid #f3b7b7;
            border-radius: 12px;
            background: #fff7f7;
            color: #8b1e1e;
            box-shadow: 0 12px 30px rgba(45, 20, 20, 0.18);
            font-size: 14px;
            line-height: 1.5;
        }

        .mail-transport-alert strong {
            display: block;
            margin-bottom: 2px;
            color: #6f1515;
        }

        .mail-transport-alert button {
            flex: 0 0 auto;
            margin-left: auto;
            border: 0;
            background: transparent;
            color: inherit;
            cursor: pointer;
            font-size: 20px;
            line-height: 1;
        }

        @media (prefers-color-scheme: dark) {
            .mail-transport-alert {
                border-color: #7f3030;
                background: #351818;
                color: #fecaca;
            }

            .mail-transport-alert strong {
                color: #fee2e2;
            }
        }

        .auth-form[hidden] {
            display: none;
        }

        .form-fields {
            display: grid;
            gap: 16px;
        }

        [data-auth-view="register"] .form-fields {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }

        [data-auth-view="register"] .name-fields,
        [data-auth-view="register"] .submit-button {
            grid-column: 1 / -1;
        }

        [data-auth-view="register"] .form-intro {
            margin-bottom: 6px;
        }

        [data-auth-view="register"] .field {
            gap: 5px;
        }

        [data-auth-view="register"] .field input,
        [data-auth-view="register"] .field select {
            min-height: 42px;
        }

        [data-auth-view="register"] .switch-copy {
            margin-top: 8px;
        }

        .name-fields {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        @media (max-width: 520px) {
            .name-fields { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        }

        .field {
            display: grid;
            gap: 8px;
            color: var(--label);
            font-size: 12px;
            font-weight: 600;
        }

        .field input,
        .field select {
            width: 100%;
            min-height: 48px;
            padding: 0 14px;
            border: 1px solid var(--border);
            border-radius: 10px;
            outline: none;
            background: var(--field-bg);
            color: var(--text);
            font-size: 14px;
            transition: border-color 160ms ease, box-shadow 160ms ease;
        }

        .field input::placeholder {
            color: var(--placeholder);
        }

        .field input:focus,
        .field select:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px var(--focus-ring);
        }

        .password-input-wrap {
            position: relative;
        }

        .password-input-wrap input {
            padding-right: 68px;
        }

        .password-toggle {
            position: absolute;
            top: 50%;
            right: 12px;
            padding: 4px 0;
            border: 0;
            background: transparent;
            color: var(--primary-ink);
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            transform: translateY(-50%);
        }

        .password-toggle:focus-visible {
            border-radius: 3px;
            outline: 2px solid var(--primary);
            outline-offset: 2px;
        }

        .field-error {
            color: #b42318;
            font-size: 12px;
            font-weight: 400;
        }

        .teacher-verification-dialog {
            position: fixed;
            inset: 0;
            width: min(36rem, calc(100vw - 2rem));
            max-height: calc(100dvh - 2rem);
            margin: auto;
            overflow-y: auto;
            padding: 0;
            border: 1px solid var(--border);
            border-radius: 22px;
            background: var(--surface);
            color: var(--text);
            box-shadow: 0 28px 80px rgba(0, 0, 0, 0.3);
        }

        .teacher-verification-dialog::backdrop {
            background: rgba(5, 12, 7, 0.72);
            backdrop-filter: blur(4px);
        }

        .teacher-verification-content {
            display: grid;
            gap: 20px;
            padding: clamp(20px, 5vw, 32px);
        }

        .teacher-verification-header {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .teacher-verification-icon {
            display: grid;
            flex: 0 0 48px;
            width: 48px;
            height: 48px;
            place-items: center;
            border-radius: 15px;
            background: var(--primary-soft);
            color: var(--primary-ink);
        }

        .teacher-verification-eyebrow {
            margin: 0 0 3px;
            color: var(--primary-ink);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .teacher-verification-title {
            margin: 0;
            color: var(--heading);
            font-size: clamp(21px, 4vw, 26px);
            line-height: 1.2;
        }

        .teacher-verification-description {
            margin: 0;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.65;
        }

        .teacher-verification-steps {
            padding: 14px 16px;
            border: 1px solid var(--border);
            border-radius: 14px;
            background: var(--field-bg);
        }

        .teacher-verification-steps strong {
            display: block;
            margin-bottom: 7px;
            color: var(--heading);
            font-size: 13px;
        }

        .teacher-verification-steps ol {
            display: grid;
            gap: 5px;
            margin: 0;
            padding-left: 20px;
            color: var(--muted);
            font-size: 13px;
            line-height: 1.5;
        }

        .teacher-verification-upload {
            display: grid;
            gap: 8px;
            color: var(--label);
            font-size: 13px;
            font-weight: 700;
        }

        .teacher-verification-upload input {
            width: 100%;
            min-height: 48px;
            padding: 7px;
            border: 1px solid var(--border);
            border-radius: 11px;
            background: var(--field-bg);
            color: var(--text);
            font-size: 13px;
        }

        .teacher-verification-upload input::file-selector-button {
            margin-right: 12px;
            padding: 9px 12px;
            border: 0;
            border-radius: 8px;
            background: var(--primary-soft);
            color: var(--primary-ink);
            cursor: pointer;
            font: inherit;
            font-weight: 700;
        }

        .teacher-verification-help {
            margin: -12px 0 0;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.5;
        }

        .teacher-verification-actions {
            display: flex;
            justify-content: flex-end;
            gap: 10px;
            padding-top: 4px;
        }

        .teacher-verification-button {
            display: inline-flex;
            min-height: 44px;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 0 18px;
            border: 1px solid transparent;
            border-radius: 11px;
            cursor: pointer;
            font-size: 14px;
            font-weight: 700;
            transition: background 160ms ease, border-color 160ms ease, transform 160ms ease;
        }

        .teacher-verification-button:hover:not(:disabled) {
            transform: translateY(-1px);
        }

        .teacher-verification-button:focus-visible,
        .teacher-verification-upload input:focus-visible {
            outline: 3px solid var(--focus-ring);
            outline-offset: 2px;
        }

        .teacher-verification-button:disabled {
            cursor: wait;
            opacity: 0.75;
        }

        .teacher-verification-cancel {
            border-color: var(--border);
            background: var(--surface);
            color: var(--text);
        }

        .teacher-verification-cancel:hover:not(:disabled) {
            background: var(--field-bg);
        }

        .teacher-verification-submit {
            background: var(--primary);
            color: var(--on-primary);
        }

        .teacher-verification-submit:hover:not(:disabled) {
            background: var(--primary-hover);
        }

        .teacher-verification-submit-status {
            margin: 0;
            color: var(--muted);
            font-size: 13px;
            text-align: right;
        }

        .teacher-verification-submit-status[hidden] {
            display: none;
        }

        .registration-verification-dialog {
            position: fixed;
            inset: 0;
            width: min(30rem, calc(100vw - 2rem));
            max-height: calc(100dvh - 2rem);
            margin: auto;
            overflow-y: auto;
            padding: 0;
            border: 1px solid var(--border);
            border-radius: 22px;
            background: var(--surface);
            color: var(--text);
            box-shadow: 0 28px 80px rgba(0, 0, 0, 0.3);
        }

        .registration-verification-dialog::backdrop {
            background: rgba(5, 12, 7, 0.72);
            backdrop-filter: blur(4px);
        }

        .registration-verification-content {
            display: grid;
            gap: 18px;
            padding: clamp(22px, 5vw, 32px);
        }

        .registration-verification-header {
            display: flex;
            align-items: center;
            gap: 14px;
        }

        .registration-verification-icon {
            display: grid;
            flex: 0 0 48px;
            width: 48px;
            height: 48px;
            place-items: center;
            border-radius: 15px;
            background: var(--primary-soft);
            color: var(--primary-ink);
        }

        .registration-verification-eyebrow {
            margin: 0 0 3px;
            color: var(--primary-ink);
            font-size: 12px;
            font-weight: 700;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .registration-verification-title {
            margin: 0;
            color: var(--heading);
            font-size: clamp(22px, 4vw, 26px);
            line-height: 1.2;
        }

        .registration-verification-description {
            margin: 0;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.65;
        }

        .registration-verification-description strong {
            color: var(--text);
            overflow-wrap: anywhere;
        }

        .registration-verification-status,
        .registration-verification-error {
            margin: 0;
            padding: 12px 14px;
            border: 1px solid var(--border);
            border-radius: 12px;
            font-size: 13px;
            line-height: 1.5;
        }

        .registration-verification-status {
            background: var(--primary-soft);
            color: var(--primary-ink);
        }

        .registration-verification-error {
            border-color: #efb4ae;
            background: #fff1f0;
            color: #842018;
        }

        .registration-verification-form {
            display: grid;
            gap: 12px;
            margin: 0;
        }

        .registration-verification-otp {
            min-height: 56px !important;
            font-size: 22px !important;
            font-weight: 700;
            letter-spacing: 0.35em;
            text-align: center;
        }

        .registration-verification-hint {
            margin: -4px 0 0;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.5;
        }

        .registration-verification-submit {
            width: 100%;
            min-height: 50px;
        }

        .registration-verification-actions {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            padding-top: 2px;
        }

        .registration-verification-actions form {
            margin: 0;
        }

        .registration-verification-secondary {
            min-height: 42px;
            padding: 0 14px;
            border: 1px solid var(--border);
            border-radius: 10px;
            background: transparent;
            color: var(--primary-ink);
            cursor: pointer;
            font-size: 13px;
            font-weight: 700;
        }

        .registration-verification-secondary:hover {
            background: var(--primary-soft);
        }

        .registration-verification-secondary:focus-visible {
            outline: 3px solid var(--focus-ring);
            outline-offset: 2px;
        }

        @media (prefers-color-scheme: dark) {
            .registration-verification-error {
                border-color: #713b36;
                background: #321d1b;
                color: #ffd5d1;
            }
        }

        @media (max-width: 480px) {
            .registration-verification-actions {
                align-items: stretch;
                flex-direction: column-reverse;
            }

            .registration-verification-actions form,
            .registration-verification-secondary {
                width: 100%;
            }
        }

        .form-options {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            margin: 2px 0 3px;
            color: var(--muted);
            font-size: 12px;
        }

        .remember {
            display: inline-flex;
            align-items: center;
            gap: 7px;
        }

        .remember input {
            accent-color: var(--primary);
        }

        .text-button {
            padding: 0;
            border: 0;
            background: none;
            color: var(--primary-ink);
            cursor: pointer;
            font-size: inherit;
            font-weight: 600;
            text-decoration: none;
        }

        .text-button:hover {
            color: var(--primary-ink);
            text-decoration: underline;
        }

        .submit-button {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            min-height: 50px;
            margin-top: 3px;
            border: 0;
            border-radius: 10px;
            background: var(--primary);
            color: var(--on-primary);
            cursor: pointer;
            font-size: 14px;
            font-weight: 600;
            transition: background 160ms ease, transform 160ms ease;
        }

        .submit-button:hover {
            transform: translateY(-1px);
            background: var(--primary-hover);
        }

        .submit-button:disabled {
            cursor: wait;
            opacity: 0.8;
            transform: none;
        }

        .switch-copy {
            margin: 22px 0 0;
            color: var(--muted);
            text-align: center;
            font-size: 13px;
        }

        .switch-copy .text-button {
            margin-left: 4px;
        }

        @media (max-width: 520px) {
            .teacher-verification-actions {
                flex-direction: column-reverse;
            }

            .teacher-verification-button {
                width: 100%;
            }

            .teacher-verification-submit-status {
                text-align: left;
            }
        }

        .welcome-panel {
            position: relative;
            z-index: 1;
            left: 0;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            overflow: hidden;
            padding: 48px clamp(32px, 5vw, 64px);
            background: var(--welcome-gradient);
            transition: left 700ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        .page[data-mode="register"] .welcome-panel,
        .page[data-mode="forgot"] .welcome-panel {
            left: -100%;
        }

        .welcome-panel::before,
        .welcome-panel::after {
            position: absolute;
            z-index: 0;
            border: 1px solid var(--welcome-rings);
            border-radius: 50%;
            content: "";
            pointer-events: none;
        }

        .welcome-panel::before {
            right: -175px;
            bottom: -220px;
            width: 590px;
            height: 590px;
        }

        .welcome-panel::after {
            right: -110px;
            bottom: -155px;
            width: 460px;
            height: 460px;
        }

        .welcome-top,
        .welcome-copy,
        .contact-content,
        .about-content,
        .welcome-footer {
            position: relative;
            z-index: 1;
        }

        .welcome-copy,
        .contact-content,
        .about-content {
            transition: opacity 240ms ease, transform 240ms ease, visibility 240ms;
        }

        .contact-content,
        .about-content {
            visibility: hidden;
            opacity: 0;
            transform: translateY(12px);
        }

        .page[data-mode="contact"] .welcome-copy,
        .page[data-mode="about"] .welcome-copy {
            visibility: hidden;
            opacity: 0;
            transform: translateY(-12px);
        }

        .page[data-mode="contact"] .contact-content {
            visibility: visible;
            opacity: 1;
            transform: translateY(-50%);
        }

        .page[data-mode="about"] .about-content {
            visibility: visible;
            opacity: 1;
            transform: translateY(-50%);
        }

        .contact-content {
            position: absolute;
            top: 50%;
            right: clamp(32px, 5vw, 64px);
            left: clamp(32px, 5vw, 64px);
            width: auto;
            margin: 0;
            transform: translateY(calc(-50% + 12px));
        }

        .about-content {
            position: absolute;
            top: 50%;
            right: clamp(32px, 5vw, 64px);
            left: clamp(32px, 5vw, 64px);
            max-height: calc(100% - 140px);
            overflow-y: auto;
            transform: translateY(calc(-50% + 12px));
            scrollbar-color: var(--primary-ink) transparent;
        }

        .about-content .welcome-title {
            margin-bottom: 14px;
            font-size: clamp(38px, 4vw, 52px);
        }

        .about-content .welcome-description {
            max-width: none;
        }

        .about-section {
            margin-top: 20px;
        }

        .about-section h3 {
            margin-bottom: 6px;
            color: var(--welcome-copy);
            font-family: Georgia, "Times New Roman", serif;
            font-size: 19px;
            font-weight: 600;
        }

        .about-section p,
        .about-section li,
        .about-section dd {
            color: var(--welcome-muted);
            font-size: 13px;
            line-height: 1.65;
        }

        .about-section p {
            margin-bottom: 8px;
        }

        .about-section ul {
            display: grid;
            gap: 4px;
            margin: 0;
            padding-left: 20px;
        }

        .about-roles {
            display: grid;
            gap: 10px;
            margin: 0;
        }

        .about-roles dt {
            color: var(--welcome-copy);
            font-size: 13px;
            font-weight: 700;
        }

        .about-roles dd {
            margin: 2px 0 0;
        }

        .contact-cards {
            display: grid;
            gap: 12px;
            margin-top: 28px;
        }

        .contact-card {
            padding: 16px 18px;
            border: 1px solid rgba(63, 89, 69, 0.18);
            border-radius: 12px;
            background: rgba(255, 255, 255, 0.34);
            color: var(--welcome-copy);
        }

        .contact-card-label {
            display: block;
            margin-bottom: 7px;
            color: var(--welcome-top);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
        }

        .contact-card a {
            color: var(--primary-ink);
            font-size: 16px;
            font-weight: 700;
            text-decoration: none;
        }

        .contact-card a:hover {
            text-decoration: underline;
        }

        .contact-back {
            margin-top: 22px;
            padding: 0;
            border: 0;
            background: transparent;
            color: var(--primary-ink);
            cursor: pointer;
            font: inherit;
            font-size: 13px;
            font-weight: 700;
        }

        .contact-back:hover {
            text-decoration: underline;
        }

        .welcome-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            color: var(--welcome-top);
            font-size: 11px;
            font-weight: 600;
            letter-spacing: 0.08em;
            text-transform: uppercase;
        }

        .online-indicator {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-transform: none;
            letter-spacing: 0;
        }

        .online-indicator::before {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: var(--primary);
            content: "";
        }

        .welcome-copy {
            max-width: 430px;
            margin: auto 0;
            padding: 56px 0 64px;
        }

        .eyebrow {
            margin-bottom: 19px;
            color: var(--welcome-top);
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.17em;
            text-transform: uppercase;
        }

        .welcome-title {
            margin-bottom: 22px;
            color: var(--welcome-copy);
            font-family: Georgia, "Times New Roman", serif;
            font-size: clamp(45px, 6vw, 68px);
            font-weight: 500;
            letter-spacing: -0.055em;
            line-height: 1.04;
        }

        .welcome-title span {
            color: var(--primary-ink);
            font-style: italic;
        }

        .welcome-description {
            max-width: 340px;
            margin-bottom: 0;
            color: var(--welcome-muted);
            font-size: 14px;
            line-height: 1.8;
        }

        .welcome-footer {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            color: var(--welcome-top);
            font-size: 10px;
        }

        .footer-line {
            width: 38px;
            height: 1px;
            flex: 0 0 auto;
            background: var(--primary);
        }

        @media (max-width: 760px) {
            .auth-area {
                padding: 16px 14px;
            }

            .page {
                grid-template-columns: 1fr;
                width: min(520px, 100%);
                min-height: auto;
                border-radius: 18px;
            }

            .form-panel {
                left: 0 !important;
                grid-row: 1;
                padding: 28px clamp(20px, 5vw, 36px) 32px;
                transition: none;
            }

            .brand {
                margin-bottom: 22px;
            }

            .welcome-panel {
                left: 0 !important;
                grid-row: 1;
                min-height: 220px;
                padding: 22px clamp(20px, 5vw, 36px);
                transition: none;
            }

            .page[data-mode="welcome"] {
                min-height: min(680px, calc(100dvh - 120px));
            }

            .page[data-mode="welcome"] .form-panel {
                display: none;
            }

            .page[data-mode="welcome"] .welcome-panel {
                grid-row: 1;
                min-height: min(680px, calc(100dvh - 120px));
            }

            .page[data-mode="login"] .welcome-panel,
            .page[data-mode="register"] .welcome-panel,
            .page[data-mode="forgot"] .welcome-panel {
                display: none;
            }

            .page[data-mode="login"] .form-panel,
            .page[data-mode="register"] .form-panel,
            .page[data-mode="forgot"] .form-panel {
                grid-row: 1;
            }

            .welcome-copy {
                padding: 24px 0;
            }

            .welcome-title {
                max-width: 360px;
                margin-bottom: 14px;
                font-size: clamp(36px, 9vw, 48px);
            }

            .page[data-mode="contact"],
            .page[data-mode="about"] {
                min-height: min(680px, calc(100dvh - 120px));
            }

            .page[data-mode="contact"] .form-panel,
            .page[data-mode="about"] .form-panel {
                display: none;
            }

            .page[data-mode="contact"] .welcome-panel,
            .page[data-mode="about"] .welcome-panel {
                grid-row: 1;
                min-height: min(680px, calc(100dvh - 120px));
                padding: 28px clamp(20px, 5vw, 36px);
            }

            .about-content {
                right: clamp(20px, 5vw, 36px);
                left: clamp(20px, 5vw, 36px);
                max-height: calc(100% - 105px);
            }

        }

        @media (max-width: 640px) {
            .form-intro {
                margin-bottom: 16px;
                line-height: 1.5;
            }

            .form-fields {
                gap: 12px;
            }

            .field input,
            .field select {
                min-height: 44px;
            }

            .submit-button {
                min-height: 46px;
            }

            .name-fields {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 10px;
            }

            .switch-copy {
                margin-top: 16px;
            }

            body.welcome-shell > header > div {
                min-height: 72px;
                padding-right: 16px;
                padding-left: 16px;
            }

            body.welcome-shell > header img {
                width: 52px !important;
                height: 52px !important;
            }

            body.welcome-shell > header > div > div {
                gap: 8px;
            }

            body.welcome-shell > header > div {
                flex-wrap: wrap;
                padding-top: 8px;
                padding-bottom: 8px;
            }

            body.welcome-shell > header > div > div {
                width: 100%;
                margin-left: 0;
                justify-content: space-between;
            }

            body.welcome-shell > header nav {
                gap: 12px;
            }

            body.welcome-shell > header nav a {
                font-size: 12px;
            }

            body.welcome-shell > header .rounded-lg {
                padding: 8px 10px;
                font-size: 12px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            *,
            *::before,
            *::after {
                scroll-behavior: auto !important;
                transition-duration: 0.01ms !important;
            }
        }
    </style>
</head>
<body class="welcome-shell">
    <x-kajorec-header />

    <div class="auth-area">
        <main
            class="page"
            data-auth-page
            data-mode="{{ old('_welcome_panel') === 'forgot' || request()->query('panel') === 'forgot' || session()->has('password_reset_email') ? 'forgot' : (old('_welcome_panel') === 'register' || request()->query('panel') === 'register' || session('registration_panel') || session('registration_cancelled') || session('show_account_request_modal') || session()->has(\App\Services\PendingRegistrationService::SESSION_KEY) ? 'register' : (old('_welcome_panel') === 'login' || request()->query('panel') === 'login' || $errors->any() || session('status') ? 'login' : 'welcome')) }}"
        >
            <section class="form-panel" aria-labelledby="form-heading">
            <div class="brand" aria-label="KAJOREC Guidance Office">
                <span class="brand-mark" aria-hidden="true">K</span>
                KAJOREC
            </div>

            <div data-auth-view="login" @if (old('_welcome_panel') === 'register' || old('_welcome_panel') === 'forgot' || request()->query('panel') === 'register' || request()->query('panel') === 'forgot' || session('show_account_request_modal')) hidden inert @endif>
                <h1 class="form-heading" id="form-heading" tabindex="-1">Welcome to KAJOREC</h1>
                <p class="form-intro">Enter your details to sign in to your KAJOREC account.</p>

                @if (session('status'))
                    <p class="session-status" role="status">{{ session('status') }}</p>
                @endif

                <x-passkey-verify />

                <form id="landing-login-form" method="POST" action="{{ route('login.root') }}" class="auth-form">
                    @csrf
                    <input type="hidden" name="_welcome_panel" value="login">

                    <div class="form-fields">
                        <label class="field" for="login-email">
                            Email
                            <input
                                id="login-email"
                                name="email"
                                type="text"
                                value="{{ old('email') }}"
                                placeholder="Email"
                                autocomplete="username"
                                required
                                autofocus
                            >
                            @error('email')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </label>

                        <div class="field">
                            <label for="login-password">Password</label>
                            <div class="password-input-wrap">
                                <input
                                    id="login-password"
                                    name="password"
                                    type="password"
                                    placeholder="Enter your password"
                                    autocomplete="current-password"
                                    required
                                >
                                <button
                                    class="password-toggle"
                                    type="button"
                                    data-password-toggle
                                    aria-controls="login-password"
                                    aria-label="Show password"
                                    aria-pressed="false"
                                >Show</button>
                            </div>
                            @error('password')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="form-options">
                            <label class="remember">
                                <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                                Remember me
                            </label>
                            @if (Route::has('password.request'))
                                <button class="text-button" type="button" data-show-panel="forgot">Forgot password?</button>
                            @endif
                        </div>

                        <button class="submit-button" type="submit" data-loading-button data-loading-label="Signing in...">
                            <span data-button-label>Sign in</span>
                            <span class="loading-spinner" data-loading-spinner aria-hidden="true" hidden></span>
                        </button>
                        <span class="loading-status" data-submit-status role="status" aria-live="polite" hidden></span>
                    </div>
                </form>

                <p class="switch-copy">
                    New to KAJOREC?
                    <button class="text-button" type="button" data-show-panel="register">Create an account</button>
                </p>
            </div>

            <div data-auth-view="forgot" @if (old('_welcome_panel') !== 'forgot' && request()->query('panel') !== 'forgot' && ! session()->has('password_reset_email')) hidden inert @endif>
                <h1 class="form-heading" tabindex="-1">Forgot password?</h1>
                <p class="form-intro">Recover your KAJOREC account using a one-time code sent to your registered email.</p>

                @if (session('status'))
                    <p class="session-status" role="status">{{ session('status') }}</p>
                @endif
                @if ($errors->any())
                    <p class="field-error" role="alert">{{ $errors->first() }}</p>
                @endif

                @if (session()->has('password_reset_email'))
                    <p class="form-intro">
                        If an active account uses this address, a reset OTP was sent to
                        <strong>{{ session('password_reset_email') }}</strong>.
                    </p>
                    <form method="POST" action="{{ route('password.email.change') }}" class="mb-3">
                        @csrf
                        <button class="text-button" type="submit">Wrong email? Change email address</button>
                    </form>
                    <form method="POST" action="{{ route('password.update') }}" class="auth-form">
                        @csrf
                        <input type="hidden" name="_welcome_panel" value="forgot">
                        <div class="form-fields">
                            <label class="field" for="forgot-password-otp">
                                6-digit code
                                <input id="forgot-password-otp" name="otp" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" data-digits-only autocomplete="one-time-code" required>
                            </label>
                            <div class="field">
                                <label for="forgot-password-new">New password</label>
                                <div class="password-input-wrap">
                                    <input id="forgot-password-new" name="password" type="password" autocomplete="new-password" required minlength="8" pattern="(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]+">
                                    <button class="password-toggle" type="button" data-password-toggle aria-controls="forgot-password-new" aria-label="Show password" aria-pressed="false">Show</button>
                                </div>
                            </div>
                            <div class="field">
                                <label for="forgot-password-confirmation">Confirm new password</label>
                                <div class="password-input-wrap">
                                    <input id="forgot-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" required minlength="8" pattern="(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]+">
                                    <button class="password-toggle" type="button" data-password-toggle aria-controls="forgot-password-confirmation" aria-label="Show password" aria-pressed="false">Show</button>
                                </div>
                                <span data-password-match-feedback class="hidden" aria-live="polite"></span>
                            </div>
                            <button class="submit-button" type="submit">Reset password</button>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('password.email') }}" class="mt-3">
                        @csrf
                        <input type="hidden" name="email" value="{{ session('password_reset_email') }}">
                        <input type="hidden" name="_welcome_panel" value="forgot">
                        <button class="text-button" type="submit">Send another code</button>
                    </form>
                    <form method="POST" action="{{ route('password.cancel') }}" class="mt-2">
                        @csrf
                        <button class="text-button" type="submit">Cancel</button>
                    </form>
                @else
                    <form method="POST" action="{{ route('password.email') }}" class="auth-form">
                        @csrf
                        <input type="hidden" name="_welcome_panel" value="forgot">
                        <div class="form-fields">
                            <label class="field" for="forgot-password-email">
                                Email address
                                <input id="forgot-password-email" name="email" type="email" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="email" required autofocus>
                            </label>
                            <button class="submit-button" type="submit">Send reset code</button>
                        </div>
                    </form>
                @endif

                <p class="switch-copy">
                    Remember your password?
                    <button class="text-button" type="button" data-show-panel="login">Sign in</button>
                </p>
            </div>

            <div data-auth-view="register" @if (old('_welcome_panel') !== 'register' && request()->query('panel') !== 'register' && ! session('show_account_request_modal')) hidden inert @endif>
                <h1 class="form-heading" tabindex="-1">Create your account</h1>
                <p class="form-intro">A few details and you’ll be ready to get started.</p>
                <p class="form-intro">Use an email address you can access. We will send a verification code; verify it to use your account.</p>
                @if (session('teacher_account_request_submitted'))
                    <div class="teacher-request-success" role="status" aria-live="polite">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m5 12 4 4L19 6" />
                            <circle cx="12" cy="12" r="10" />
                        </svg>
                        <div>
                            <strong>Request submitted</strong>
                            {{ session('status') }}
                        </div>
                    </div>
                @endif
                @error('registration')
                    <p class="field-error" role="alert">{{ $message }}</p>
                @enderror
                @if (session('registration_cancelled'))
                    <p class="session-status" role="status">{{ session('status') }}</p>
                @endif

                <form method="POST" action="{{ route('register.store') }}" enctype="multipart/form-data" class="auth-form">
                    @csrf
                    <input type="hidden" name="_welcome_panel" value="register">
                    <input type="hidden" name="account_request_confirmation" value="0" data-teacher-request-confirmation>

                    <div class="form-fields">
                        <div class="name-fields">
                            <label class="field" for="register-first-name">First name
                                <input id="register-first-name" name="first_name" type="text" value="{{ old('first_name') }}" autocomplete="given-name" required>
                                @error('first_name')<span class="field-error">{{ $message }}</span>@enderror
                            </label>
                            <label class="field" for="register-last-name">Last name
                                <input id="register-last-name" name="last_name" type="text" value="{{ old('last_name') }}" autocomplete="family-name" required>
                                @error('last_name')<span class="field-error">{{ $message }}</span>@enderror
                            </label>
                            <label class="field" for="register-middle-initial">M.I.
                                <input id="register-middle-initial" name="middle_initial" type="text" value="{{ old('middle_initial') }}" maxlength="10" autocomplete="additional-name" placeholder="e.g. A">
                                @error('middle_initial')<span class="field-error">{{ $message }}</span>@enderror
                            </label>
                            <label class="field" for="register-name-extension">Suffix
                                <input id="register-name-extension" name="name_extension" type="text" value="{{ old('name_extension') }}" maxlength="20" placeholder="e.g. Jr., III">
                                @error('name_extension')<span class="field-error">{{ $message }}</span>@enderror
                            </label>
                        </div>

                        <label class="field" for="register-id-number">
                            School ID number
                            <input
                                id="register-id-number"
                                name="id_number"
                                type="text"
                                value="{{ old('id_number') }}"
                                placeholder="Enter your ID number"
                                inputmode="numeric"
                                pattern="[0-9]*"
                                maxlength="255"
                                data-digits-only
                                autocomplete="off"
                                required
                            >
                            @error('id_number')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </label>

                        <label class="field" for="register-gender">
                            Gender
                            <select id="register-gender" name="gender" required>
                                <option value="">Select gender</option>
                                <option value="male" @selected(old('gender') === 'male')>Male</option>
                                <option value="female" @selected(old('gender') === 'female')>Female</option>
                            </select>
                            @error('gender')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </label>

                        <label class="field" for="register-email">
                            Email address
                            <input
                                id="register-email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                placeholder="you@example.com"
                                autocomplete="email"
                                required
                            >
                            @error('email')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </label>
                        <div class="field">
                            <label for="register-password">Password</label>
                            <div class="password-input-wrap">
                                <input
                                    id="register-password"
                                    name="password"
                                    type="password"
                                    placeholder="Create a password"
                                    autocomplete="new-password"
                                    minlength="8"
                                    pattern="(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]+"
                                    required
                                >
                                <button
                                    class="password-toggle"
                                    type="button"
                                    data-password-toggle
                                    aria-controls="register-password"
                                    aria-label="Show password"
                                    aria-pressed="false"
                                >Show</button>
                            </div>
                            @error('password')
                                <span class="field-error">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="field">
                            <label for="register-password-confirmation">Confirm password</label>
                            <div class="password-input-wrap">
                                <input
                                    id="register-password-confirmation"
                                    name="password_confirmation"
                                    type="password"
                                    placeholder="Enter your password again"
                                    autocomplete="new-password"
                                    minlength="8"
                                    pattern="(?=.*[A-Za-z])(?=.*[0-9])[A-Za-z0-9]+"
                                    required
                                >
                                <button
                                    class="password-toggle"
                                    type="button"
                                    data-password-toggle
                                    aria-controls="register-password-confirmation"
                                    aria-label="Show password"
                                    aria-pressed="false"
                                >Show</button>
                            </div>
                            <span data-password-match-feedback class="hidden" aria-live="polite"></span>
                        </div>

                        <button class="submit-button" type="submit" data-loading-button data-loading-label="Creating your account...">
                            <span data-button-label>Create account</span>
                            <span class="loading-spinner" data-loading-spinner aria-hidden="true" hidden></span>
                        </button>
                        <span class="loading-status" data-submit-status role="status" aria-live="polite" hidden></span>
                    </div>

                    @if (session('show_account_request_modal'))
                        <dialog
                            class="teacher-verification-dialog"
                            aria-labelledby="teacher-verification-heading"
                            aria-describedby="teacher-verification-description"
                            data-teacher-verification-modal
                        >
                            <div class="teacher-verification-content">
                                <div class="teacher-verification-header">
                                    <span class="teacher-verification-icon" aria-hidden="true">
                                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <rect x="3" y="5" width="18" height="14" rx="2" />
                                            <circle cx="9" cy="11" r="2" />
                                            <path stroke-linecap="round" d="M6.5 16c.6-1.3 1.4-2 2.5-2s1.9.7 2.5 2M14 10h4M14 14h4" />
                                        </svg>
                                    </span>
                                    <div>
                                        <p class="teacher-verification-eyebrow">Account request</p>
                                        <h2 id="teacher-verification-heading" class="teacher-verification-title">Account request review</h2>
                                    </div>
                                </div>

                                <p id="teacher-verification-description" class="teacher-verification-description">
                                    We could not match these details with the imported student list. You can still request an account; the guidance counselor will review your school ID photo and decide whether to approve it as a student or teacher account.
                                </p>

                                @if ($errors->any())
                                    <div class="field-error" role="alert">
                                        @foreach ($errors->getMessages() as $field => $messages)
                                            @if ($field !== 'verification_photo')
                                                @foreach ($messages as $message)
                                                    <p>{{ $message }}</p>
                                                @endforeach
                                            @endif
                                        @endforeach
                                    </div>
                                @endif

                                <div class="teacher-verification-steps">
                                    <strong>What happens next?</strong>
                                    <ol>
                                        <li>Upload a clear photo of your student or teacher ID.</li>
                                        <li>The counselor will review your photo and choose the account type.</li>
                                        <li>If approved, sign in and verify your email before using the app.</li>
                                    </ol>
                                </div>

                                <p class="teacher-verification-help">We’ll use the password and details you entered above. You only need to add a photo of your school ID.</p>

                                <label class="teacher-verification-upload" for="register-verification-photo">
                                    School ID photo
                                    <input id="register-verification-photo" name="verification_photo" type="file" accept="image/jpeg,image/png,image/webp" capture="user" required>
                                </label>
                                <p class="teacher-verification-help">Choose a JPG, PNG, or WebP image up to 5 MB. Your photo is stored securely and only used for counselor review.</p>

                                @error('verification_photo')
                                    <p class="field-error" role="alert">{{ $message }}</p>
                                @enderror

                                <p class="teacher-verification-submit-status" role="status" aria-live="polite" data-teacher-submit-status hidden></p>

                                <div class="teacher-verification-actions">
                                    <button type="button" class="teacher-verification-button teacher-verification-cancel" data-close-teacher-modal>
                                        Cancel
                                    </button>
                                    <button type="submit" class="teacher-verification-button teacher-verification-submit" data-confirm-teacher-request data-loading-label="Submitting request..." formnovalidate>
                                        <span data-button-label>Submit for review</span>
                                        <span class="loading-spinner" data-loading-spinner aria-hidden="true" hidden></span>
                                    </button>
                                </div>
                            </div>
                        </dialog>
                    @endif
                </form>

                <p class="switch-copy">
                    Already have an account?
                    <button class="text-button" type="button" data-show-panel="login">Sign in</button>
                </p>
                <p class="switch-copy">If your details do not match the imported student list, the counselor can review your account request.</p>
            </div>

            </section>

            <aside class="welcome-panel" aria-label="KAJOREC information">
            <div class="welcome-top">
                <span>Guidance Office Records</span>
                <span class="online-indicator">Here to support you</span>
            </div>

            <div class="welcome-copy" data-welcome-content>
                <p class="eyebrow">Benguet State University · Bokod Campus</p>
                <h2 class="welcome-title">A clearer path to <span>wellbeing.</span></h2>
                <p class="welcome-description">
                    Find the support you need with organized records, confidential guidance,
                    and appointments designed around your wellbeing.
                </p>
            </div>

            <section class="contact-content" data-contact-content inert aria-hidden="true" aria-labelledby="contact-heading">
                <p class="eyebrow">KAJOREC SUPPORT</p>
                <h2 class="welcome-title" id="contact-heading" tabindex="-1">Contact <span>Us</span></h2>
                <p class="welcome-description">We are the researchers behind KajoRec. Get in touch if you need help with your account or signing in.</p>

                <div class="contact-cards">
                    <article class="contact-card">
                        <span class="contact-card-label">Email</span>
                        <a href="mailto:kajorec@gmail.com">kajorec@gmail.com</a>
                    </article>
                    <article class="contact-card">
                        <span class="contact-card-label">Support hours</span>
                        <strong>8:00 AM–3:00 PM</strong>
                    </article>
                </div>

            </section>

            <section class="about-content" data-about-content inert aria-hidden="true" aria-labelledby="about-heading">
                <p class="eyebrow">BENGUET STATE UNIVERSITY · BOKOD CAMPUS</p>
                <h2 class="welcome-title" id="about-heading" tabindex="-1">About <span>Us</span></h2>

                <div class="about-section">
                    <h3>What is KajoRec?</h3>
                    <p>KajoRec is a web-based Guidance Office Record Management and Appointment System developed for Benguet State University – Bokod Campus. It is designed to help the Guidance Office manage student records, appointment requests, referrals, and guidance-related forms in an organized and accessible manner.</p>
                    <p>By providing a centralized platform for managing guidance-related information, KajoRec aims to reduce manual recordkeeping, simplify appointment management, and support the efficient delivery of guidance services.</p>
                </div>

                <div class="about-section">
                    <h3>Our Purpose</h3>
                    <p>To provide the Guidance Office with a reliable and organized system for handling student records and managing guidance-related transactions while maintaining the confidentiality and security of student information.</p>
                </div>

                <div class="about-section">
                    <h3>Our Goals</h3>
                    <ul>
                        <li>Improve the organization and management of student records.</li>
                        <li>Simplify appointment scheduling and management.</li>
                        <li>Provide an organized way to record and manage referrals.</li>
                        <li>Make guidance-related forms more accessible to authorized users.</li>
                        <li>Support secure and efficient Guidance Office operations.</li>
                    </ul>
                </div>

                <div class="about-section">
                    <h3>Who Can Use KajoRec?</h3>
                    <dl class="about-roles">
                        <div>
                            <dt>Guidance Counselors</dt>
                            <dd>Manage student records, appointments, referrals, and guidance-related activities.</dd>
                        </div>
                        <div>
                            <dt>Administrative Staff</dt>
                            <dd>Assist in managing and organizing Guidance Office information.</dd>
                        </div>
                        <div>
                            <dt>Students and Teachers</dt>
                            <dd>Access available system services, submit appointment requests, referrals, and guidance-related forms according to their assigned roles.</dd>
                        </div>
                    </dl>
                </div>

            </section>

            <div class="welcome-footer">
                <span>Guidance and support, made accessible</span>
                <span class="footer-line" aria-hidden="true"></span>
                <span>KAJOREC</span>
            </div>
            </aside>
        </main>
    </div>

    @if (session('mail_transport_error'))
        <div class="mail-transport-alert" role="alert" data-mail-transport-alert>
            <div>
                <strong>Unable to send verification email</strong>
                Email delivery is unavailable. Please try again later or contact the administrator.
            </div>
            <button type="button" aria-label="Close notification" data-dismiss-mail-alert>&times;</button>
        </div>
    @endif

    @if (session()->has(\App\Services\PendingRegistrationService::SESSION_KEY))
        <dialog
            id="registration-verification-modal"
            class="registration-verification-dialog"
            aria-labelledby="registration-verification-heading"
            aria-describedby="registration-verification-description"
        >
            <div class="registration-verification-content">
                <div class="registration-verification-header">
                    <span class="registration-verification-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="5" width="18" height="14" rx="2" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4 7 8 6 8-6" />
                        </svg>
                    </span>
                    <div>
                        <p class="registration-verification-eyebrow">Account verification</p>
                        <h2 id="registration-verification-heading" class="registration-verification-title">Verify your email</h2>
                    </div>
                </div>

                @php($pendingRegistrationInput = session(\App\Services\PendingRegistrationService::INPUT_SESSION_KEY, []))
                <p id="registration-verification-description" class="registration-verification-description">
                    Enter the 6-digit code sent to <strong>{{ data_get($pendingRegistrationInput, 'email', 'your email address') }}</strong> to activate your account.
                </p>

                @if (session('status'))
                    <p class="registration-verification-status" role="status">{{ session('status') }}</p>
                @endif

                @if ($errors->any())
                    <div role="alert" class="registration-verification-error">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form id="registration-verification-form" method="POST" action="{{ route('verification.otp.verify') }}" class="registration-verification-form">
                    @csrf
                    <label class="field" for="registration-verification-otp">
                        6-digit verification code
                        <input
                            id="registration-verification-otp"
                            class="registration-verification-otp"
                            name="otp"
                            type="text"
                            inputmode="numeric"
                            pattern="[0-9]{6}"
                            maxlength="6"
                            placeholder="000000"
                            aria-describedby="registration-verification-hint"
                            data-digits-only
                            autocomplete="one-time-code"
                            required
                        >
                    </label>
                    <p id="registration-verification-hint" class="registration-verification-hint">Check your inbox and spam folder. You can paste the code here.</p>
                    <button type="submit" class="submit-button registration-verification-submit" data-registration-loading-button>Verify email</button>
                    <span data-registration-submit-status class="loading-status" role="status" aria-live="polite" hidden></span>
                </form>

                <div class="registration-verification-actions">
                    <form method="POST" action="{{ route('verification.otp.send') }}">
                        @csrf
                        <button type="submit" class="registration-verification-secondary">Resend code</button>
                    </form>
                    <form method="POST" action="{{ route('registration.cancel') }}">
                        @csrf
                        <button type="submit" class="registration-verification-secondary">Cancel registration</button>
                    </form>
                </div>
            </div>
        </dialog>
    @endif

    @if (session('email_verification_modal') && auth()->check() && ! auth()->user()->hasVerifiedEmail())
        <dialog
            id="account-email-verification-modal"
            class="registration-verification-dialog"
            aria-labelledby="account-email-verification-heading"
            aria-describedby="account-email-verification-description"
        >
            <div class="registration-verification-content">
                <div class="registration-verification-header">
                    <span class="registration-verification-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="1.8">
                            <rect x="3" y="5" width="18" height="14" rx="2" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="m4 7 8 6 8-6" />
                        </svg>
                    </span>
                    <div>
                        <p class="registration-verification-eyebrow">Account verification</p>
                        <h2 id="account-email-verification-heading" class="registration-verification-title">Verify your email</h2>
                    </div>
                </div>

                <p id="account-email-verification-description" class="registration-verification-description">
                    Enter the 6-digit code sent to <strong>{{ auth()->user()->email }}</strong> to access your dashboard.
                </p>

                @if (session('status'))
                    <p class="registration-verification-status" role="status">{{ session('status') }}</p>
                @endif

                @if ($errors->any())
                    <div role="alert" class="registration-verification-error">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('verification.otp.verify') }}" class="registration-verification-form">
                    @csrf
                    <label class="field" for="account-verification-otp">
                        6-digit verification code
                        <input
                            id="account-verification-otp"
                            class="registration-verification-otp"
                            name="otp"
                            type="text"
                            inputmode="numeric"
                            pattern="[0-9]{6}"
                            maxlength="6"
                            placeholder="000000"
                            data-digits-only
                            autocomplete="one-time-code"
                            required
                            autofocus
                        >
                    </label>
                    <p class="registration-verification-hint">Check your inbox and spam folder. The code expires in 30 minutes.</p>
                    <button type="submit" class="submit-button registration-verification-submit">Verify email</button>
                </form>

                <div class="registration-verification-actions">
                    <form method="POST" action="{{ route('verification.otp.send') }}">
                        @csrf
                        <button type="submit" class="registration-verification-secondary">Resend code</button>
                    </form>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="registration-verification-secondary">Log out</button>
                    </form>
                </div>
            </div>
        </dialog>
    @endif

    @unless ($hasImportedStudentList)
        <dialog
            id="student-registration-unavailable-modal"
            class="fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[min(28rem,calc(100%-2rem))] overflow-y-auto rounded-2xl border border-neutral-200 bg-white p-0 text-neutral-900 shadow-2xl backdrop:bg-black/50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100"
            aria-labelledby="student-registration-unavailable-heading"
            aria-describedby="student-registration-unavailable-description"
        >
            <div class="space-y-5 p-6">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wide text-amber-700 dark:text-amber-300">Registration unavailable</p>
                    <h2 id="student-registration-unavailable-heading" class="mt-2 text-xl font-semibold">Student registration is not available yet</h2>
                    <p id="student-registration-unavailable-description" class="mt-3 text-sm text-neutral-600 dark:text-neutral-300">
                        The guidance counselor has not imported the student list yet. Student registration will be available after it is imported.
                    </p>
                </div>
                <button
                    type="button"
                    data-return-to-login
                    class="inline-flex w-full items-center justify-center rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600 focus-visible:ring-offset-2 dark:bg-emerald-600 dark:hover:bg-emerald-500"
                >
                    Return to sign in
                </button>
            </div>
        </dialog>
    @endunless

    <script>
        const authPage = document.querySelector('[data-auth-page]');
        const authViews = authPage.querySelectorAll('[data-auth-view]');
        const welcomeContent = authPage.querySelector('[data-welcome-content]');
        const contactContent = authPage.querySelector('[data-contact-content]');
        const aboutContent = authPage.querySelector('[data-about-content]');
        const registrationUnavailableModal = document.getElementById('student-registration-unavailable-modal');

        function showAuthView(viewName, moveFocus = true) {
            authPage.dataset.mode = viewName;
            welcomeContent.inert = false;
            welcomeContent.setAttribute('aria-hidden', 'false');
            contactContent.inert = true;
            contactContent.setAttribute('aria-hidden', 'true');
            aboutContent.inert = true;
            aboutContent.setAttribute('aria-hidden', 'true');

            authViews.forEach((view) => {
                const isActive = view.dataset.authView === viewName;
                view.hidden = !isActive;
                view.inert = !isActive;
            });

            if (moveFocus) {
                authPage.querySelector(`[data-auth-view="${viewName}"] h1`).focus();
            }

            if (viewName === 'register' && registrationUnavailableModal && !registrationUnavailableModal.open) {
                registrationUnavailableModal.showModal();
            }
        }

        if (registrationUnavailableModal) {
            const returnToLogin = () => {
                registrationUnavailableModal.close();
                showAuthView('login');
            };

            registrationUnavailableModal.querySelector('[data-return-to-login]').addEventListener('click', returnToLogin);
            registrationUnavailableModal.addEventListener('cancel', (event) => {
                event.preventDefault();
                returnToLogin();
            });
        }

        function showWelcomeView() {
            authPage.dataset.mode = 'welcome';
            welcomeContent.inert = false;
            welcomeContent.setAttribute('aria-hidden', 'false');
            contactContent.inert = true;
            contactContent.setAttribute('aria-hidden', 'true');
            aboutContent.inert = true;
            aboutContent.setAttribute('aria-hidden', 'true');

            authViews.forEach((view) => {
                view.hidden = true;
                view.inert = true;
            });
        }

        function showInfoPanel(panelName) {
            const activeContent = panelName === 'about' ? aboutContent : contactContent;
            authPage.dataset.mode = panelName;
            activeContent.inert = false;
            activeContent.setAttribute('aria-hidden', 'false');
            welcomeContent.inert = true;
            welcomeContent.setAttribute('aria-hidden', 'true');

            [contactContent, aboutContent]
                .filter((content) => content !== activeContent)
                .forEach((content) => {
                    content.inert = true;
                    content.setAttribute('aria-hidden', 'true');
                });

            authViews.forEach((view) => {
                const isActive = view.dataset.authView === 'login';
                view.hidden = !isActive;
                view.inert = !isActive;
            });

            window.setTimeout(() => {
                if (!activeContent.inert) {
                    activeContent.querySelector('h2').focus({ preventScroll: true });
                }
            }, 250);
        }

        document.querySelectorAll('[data-show-panel]').forEach((button) => {
            button.addEventListener('click', (event) => {
                event.preventDefault();
                if (button.dataset.showPanel === 'contact' || button.dataset.showPanel === 'about') {
                    showInfoPanel(button.dataset.showPanel);
                } else {
                    showAuthView(button.dataset.showPanel);
                }
            });
        });

        authPage.querySelectorAll('[data-password-toggle]').forEach((button) => {
            const passwordInput = document.getElementById(button.getAttribute('aria-controls'));

            button.addEventListener('click', () => {
                const isVisible = passwordInput.type === 'text';
                passwordInput.type = isVisible ? 'password' : 'text';
                button.textContent = isVisible ? 'Show' : 'Hide';
                button.setAttribute('aria-label', `${isVisible ? 'Show' : 'Hide'} password`);
                button.setAttribute('aria-pressed', String(!isVisible));
            });
        });

        const registrationForm = authPage.querySelector('[data-auth-view="register"] form');

        registrationForm.addEventListener('submit', (event) => {
            const form = event.currentTarget;
            const verificationModal = form.querySelector('[data-teacher-verification-modal]');
            const confirmation = form.querySelector('[data-teacher-request-confirmation]');

            if (verificationModal?.open) {
                confirmation.value = '1';
                showFormLoading(form, form.querySelector('[data-confirm-teacher-request]'));
                return;
            }

            const confirmed = window.confirm('Please confirm that all the information you entered is correct before creating your account.');

            if (!confirmed) {
                event.preventDefault();
                return;
            }

            showFormLoading(form, event.submitter instanceof HTMLButtonElement ? event.submitter : undefined);
        });

        const loginForm = authPage.querySelector('#landing-login-form');
        let loginSubmitted = false;

        loginForm.addEventListener('submit', (event) => {
            if (loginSubmitted) {
                event.preventDefault();
                return;
            }

            loginSubmitted = true;
            showFormLoading(loginForm);
        });

        function showFormLoading(form, button = form.querySelector('[data-loading-button]')) {
            if (!button) return;

            form.setAttribute('aria-busy', 'true');
            button.disabled = true;
            const label = button.querySelector('[data-button-label]');
            if (label) label.textContent = button.dataset.loadingLabel;
            const spinner = button.querySelector('[data-loading-spinner]');
            if (spinner) spinner.hidden = false;

            const status = button.matches('[data-confirm-teacher-request]')
                ? form.querySelector('[data-teacher-submit-status]')
                : form.querySelector('[data-submit-status]');
            if (status) {
                status.textContent = button.dataset.loadingLabel;
                status.hidden = false;
            }
        }

        const mobileLayout = window.matchMedia('(max-width: 760px)');
        if (authPage.dataset.mode === 'welcome' && mobileLayout.matches) {
            showWelcomeView();
        } else {
            showAuthView(authPage.dataset.mode === 'welcome' ? 'login' : authPage.dataset.mode, false);
        }

        mobileLayout.addEventListener('change', (event) => {
            if (!event.matches && authPage.dataset.mode === 'welcome') {
                showAuthView('login', false);
            }
        });

        const teacherVerificationModal = authPage.querySelector('[data-teacher-verification-modal]');
        const teacherRequestConfirmation = authPage.querySelector('[data-teacher-request-confirmation]');

        if (teacherVerificationModal && teacherRequestConfirmation) {
            teacherVerificationModal.showModal();

            const closeTeacherVerificationModal = () => {
                teacherVerificationModal.close();
                teacherRequestConfirmation.value = '0';
            };

            teacherVerificationModal.addEventListener('cancel', (event) => {
                event.preventDefault();
                closeTeacherVerificationModal();
            });
            teacherVerificationModal.querySelector('[data-close-teacher-modal]')?.addEventListener('click', closeTeacherVerificationModal);
        }

        const verificationModal = document.getElementById('registration-verification-modal');
        if (verificationModal) {
            verificationModal.addEventListener('cancel', (event) => event.preventDefault());
            verificationModal.showModal();
            verificationModal.querySelector('input[name="otp"]').focus();
        }

        const accountEmailVerificationModal = document.getElementById('account-email-verification-modal');
        if (accountEmailVerificationModal) {
            accountEmailVerificationModal.addEventListener('cancel', (event) => event.preventDefault());
            accountEmailVerificationModal.showModal();
            accountEmailVerificationModal.querySelector('input[name="otp"]')?.focus();
        }

        const registrationVerificationForm = document.getElementById('registration-verification-form');
        let registrationVerificationSubmitted = false;

        registrationVerificationForm?.addEventListener('submit', (event) => {
            if (registrationVerificationSubmitted) {
                event.preventDefault();
                return;
            }

            registrationVerificationSubmitted = true;
            const button = registrationVerificationForm.querySelector('[data-registration-loading-button]');
            const status = registrationVerificationForm.querySelector('[data-registration-submit-status]');
            button.disabled = true;
            button.textContent = 'Verifying email...';
            status.textContent = 'Verifying email...';
            status.hidden = false;
        });

        const mailTransportAlert = document.querySelector('[data-mail-transport-alert]');
        const dismissMailAlert = mailTransportAlert?.querySelector('[data-dismiss-mail-alert]');
        const hideMailAlert = () => mailTransportAlert?.remove();

        dismissMailAlert?.addEventListener('click', hideMailAlert);
        if (mailTransportAlert) {
            window.setTimeout(hideMailAlert, 9000);
        }
    </script>

    @include('partials.password-match-checker')
</body>
</html>
