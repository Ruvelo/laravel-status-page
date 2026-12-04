{{-- The Ruvelo design tokens as --status-* variables, scoped to $scope. Light, dark (following the system), and data-theme="light|dark" to pin one. --}}
    {{ $scope }} {
        --status-bg: #ffffff;
        --status-subtle: #f8f8fc;
        --status-muted: #f0f0f7;
        --status-line: #e4e4ef;
        --status-ink: #16162a;
        --status-text-2: #4b4b63;
        --status-text-3: #74748b;
        --status-accent: #3d4eff;
        --status-accent-2: #a78bfa;
        --status-accent-ink: #2b38d6;
        --status-accent-soft: #eef0ff;
        --status-on-accent: #ffffff;
        --status-success: #167a4a;
        --status-success-soft: #e8f8ef;
        --status-warning: #a86400;
        --status-warning-soft: #fff4e0;
        --status-orange: #c2410c;
        --status-orange-soft: #fff0e6;
        --status-danger: #d12d44;
        --status-danger-soft: #fdecef;
        --status-radius: 8px;
        --status-radius-lg: 14px;
        --status-sans: "Geist", ui-sans-serif, system-ui, -apple-system, "Segoe UI", Roboto, sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Noto Color Emoji";
        color-scheme: light;
    }
    @media (prefers-color-scheme: dark) {
        {{ $scope }}:not([data-theme="light"]) {
            --status-bg: #11111c;
            --status-subtle: #171725;
            --status-muted: #1f1f30;
            --status-line: #2a2a3f;
            --status-ink: #f1f1f8;
            --status-text-2: #b6b6cc;
            --status-text-3: #8787a3;
            --status-accent: #8f9bff;
            --status-accent-2: #c4b5fd;
            --status-accent-ink: #b3bbff;
            --status-accent-soft: #1e2150;
            --status-on-accent: #0b0b1a;
            --status-success: #74d6a2;
            --status-success-soft: #0f2b1f;
            --status-warning: #ffc266;
            --status-warning-soft: #2e2210;
            --status-orange: #ff9f66;
            --status-orange-soft: #33190d;
            --status-danger: #ff6b80;
            --status-danger-soft: #331520;
            color-scheme: dark;
        }
    }
    {{ $scope }}[data-theme="dark"], [data-theme="dark"] {{ $scope }}, .dark {{ $scope }} {
        --status-bg: #11111c;
        --status-subtle: #171725;
        --status-muted: #1f1f30;
        --status-line: #2a2a3f;
        --status-ink: #f1f1f8;
        --status-text-2: #b6b6cc;
        --status-text-3: #8787a3;
        --status-accent: #8f9bff;
        --status-accent-2: #c4b5fd;
        --status-accent-ink: #b3bbff;
        --status-accent-soft: #1e2150;
        --status-on-accent: #0b0b1a;
        --status-success: #74d6a2;
        --status-success-soft: #0f2b1f;
        --status-warning: #ffc266;
        --status-warning-soft: #2e2210;
        --status-orange: #ff9f66;
        --status-orange-soft: #33190d;
        --status-danger: #ff6b80;
        --status-danger-soft: #331520;
        color-scheme: dark;
    }
