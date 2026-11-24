<style>
:root{color-scheme:light;--ink:#111827;--muted:#6b7280;--brand:#0f3d34;--green:#10b981;--line:#e5e7eb;--canvas:#f4f6f8;--surface:#fff;--soft-green:#e8f7f0;--amber:#f59e0b;--red:#ef4444;--radius:12px}
body{background:var(--canvas);color:var(--ink);font-family:Inter,"Plus Jakarta Sans",system-ui,-apple-system,"Segoe UI",sans-serif;font-size:13px;letter-spacing:0}
.sidebar{width:256px;padding:22px 14px 14px;background:var(--brand);border:0;color:#e5f4ed;box-shadow:4px 0 18px #0f3d3415}
.brand{gap:11px;padding:2px 10px 24px;color:#fff;font-size:17px;font-weight:750;letter-spacing:-.3px}
.brandmark{width:38px;height:38px;border-radius:11px;background:var(--green);color:#fff;font-size:18px}
.brand small{color:#aac9be!important;font-size:10px!important;letter-spacing:.15px!important;margin-top:1px}
.nav-label{padding:18px 12px 7px;color:#a6c1b6;font-size:9px;font-weight:750;letter-spacing:1px;text-transform:uppercase}
.side-link{position:relative;min-height:40px;gap:12px;margin:2px 0;padding:9px 12px;border-radius:9px;color:#d0e1da;font-size:12px;font-weight:550;transition:background .16s ease,color .16s ease}
.side-link i{width:17px;font-size:15px}
.side-link:hover{background:#ffffff12;color:#fff}
.side-link.active{background:var(--green);color:#fff;font-weight:700}
.side-link.active:before{position:absolute;top:8px;bottom:8px;left:-14px;width:3px;border-radius:0 3px 3px 0;background:#a7f3d0;content:""}
.nav-badge{margin-left:auto;min-width:22px;padding:2px 6px;border-radius:99px;background:#d1fae5;color:#065f46;text-align:center;font-size:10px;font-weight:750}
.nav-badge-amber{background:#fef3c7;color:#92400e}
.side-foot{margin:18px 0 0;padding:14px 8px 0;border-top:1px solid #ffffff25;background:transparent;color:#c3d6ce}
.side-foot .brandmark{background:#d1fae5;color:#065f46}
.side-foot strong{color:#fff!important;font-size:12px}
.side-foot span span{font-size:10px;color:#b1c8be}
.side-foot .btn-light{background:#ffffff15;border:0;color:white}
.main{margin-left:256px}
.topbar{position:sticky;top:0;z-index:900;height:68px;justify-content:space-between;gap:18px;padding:0 30px;background:var(--surface);border-bottom:1px solid var(--line);box-shadow:0 2px 8px #11182704}
.topbar-left,.topbar-actions,.header-actions,.breadcrumb{display:flex;align-items:center}
.topbar-left{gap:18px}
.breadcrumb{gap:9px;color:var(--muted);font-size:11px;white-space:nowrap}
.breadcrumb i{font-size:12px}
.breadcrumb .bi-chevron-right{color:#c4cbd2;font-size:9px}
.breadcrumb strong{color:var(--ink);font-weight:700}
.topbar-actions{justify-content:flex-end;gap:14px;flex:1}
.global-search{display:flex;align-items:center;gap:9px;width:min(36vw,360px);height:38px;padding:0 10px 0 13px;border:1px solid var(--line);border-radius:100px;background:var(--canvas)}
.global-search .search-icon{color:#758078;font-size:13px}
.global-search input{width:100%;min-width:0;border:0;outline:0;background:transparent;color:var(--ink);font:inherit}
.global-search kbd{padding:3px 6px;border:1px solid var(--line);border-radius:5px;background:var(--surface);color:var(--muted);font-family:inherit;font-size:10px;line-height:1.3;white-space:nowrap}
.header-actions{gap:9px}
.icon-button{position:relative;display:grid;width:36px;height:36px;place-items:center;border:1px solid transparent;border-radius:50%;background:transparent;color:#53615b;font-size:16px;text-decoration:none}
.icon-button:hover{background:var(--canvas);color:var(--brand)}
.notification-dot{position:absolute;top:-3px;right:-5px;min-width:16px;height:16px;padding:0 4px;border:2px solid var(--surface);border-radius:99px;background:var(--red);color:#fff;text-align:center;font-size:8px;font-weight:750;line-height:12px}
.profile-pill{display:flex;align-items:center;gap:9px;padding:4px 9px 4px 4px;border:1px solid var(--line);border-radius:99px;background:var(--surface);color:var(--ink);text-align:left}
.profile-pill:after{margin-left:2px;color:var(--muted);font-size:9px}
.profile-avatar{display:grid;width:30px;height:30px;place-items:center;border-radius:50%;background:#d1fae5;color:#065f46;font-size:12px;font-weight:750}
.profile-copy{display:grid;line-height:1.25}
.profile-copy strong{max-width:140px;overflow:hidden;font-size:10px;text-overflow:ellipsis;white-space:nowrap}
.profile-copy small{color:var(--muted);font-size:9px}
.profile-menu{min-width:200px;border:1px solid var(--line);border-radius:11px;box-shadow:0 12px 35px #11182718}
.content{max-width:1600px;padding:24px 30px 48px}
.heading{align-items:center;margin-bottom:20px}
.heading h1{font-size:24px;font-weight:750;letter-spacing:-.6px}
.heading p{color:var(--muted);font-size:12px}
.btn{min-height:36px;border-radius:8px;padding:8px 13px;font-size:11px;font-weight:700;letter-spacing:0}
.btn-primary{background:var(--green);border-color:var(--green);color:#fff}
.btn-primary:hover{background:#059669;border-color:#059669}
.btn-outline-primary,.btn-outline-secondary{border-color:#d4dbd7;color:#40534a;background:transparent}
.btn-outline-primary:hover,.btn-outline-secondary:hover{background:#edf6f1;color:var(--brand);border-color:#a8c6b7}
.btn-danger{background:var(--red);border-color:var(--red)}
.btn-light{background:#edf2ef;border-color:transparent;color:#40534a}
.card,.panel-card{background:var(--surface);border:1px solid var(--line);border-radius:var(--radius);box-shadow:0 3px 12px #11182706}
.metric{min-height:0;padding:0}
.section-title{font-size:15px;font-weight:750;letter-spacing:-.2px}
.section-sub{color:var(--muted);font-size:11px}
.card-head{padding:16px 18px 12px}
.card-body{padding:0 18px 16px}
.table thead th{background:#f8faf9;color:#727d77;font-size:9px;font-weight:750;letter-spacing:.5px}
.table tbody td{font-size:11px}
.form-control,.form-select{border-color:#d4dbd7;border-radius:8px;font-size:12px}
.status{padding:4px 9px;font-size:9px}
.status.Pending,.status.Partially{background:#fff5da;color:#9a6500}
.status.In-Production{background:#e2f6eb;color:#08734e}
.status.Ready-for-Delivery{background:#d9f3ea;color:#0f6655}
.status.Delivered,.status.Paid{background:#e1f5ea;color:#08734e}
.status.Cancelled{background:#fff0ee;color:#b42318}
.alert-success{background:#e8f7f0;color:#08734e}
.alert-danger{background:#fff0ee;color:#b42318}
.pill{background:#eef3f0;color:#59655f}
.skip-link{color:var(--brand);border-color:var(--green)}
.hero-banner{display:flex;align-items:center;justify-content:space-between;gap:24px;min-height:170px;margin-bottom:22px;padding:26px 30px;border-radius:16px;background:linear-gradient(112deg,#0e4d40 0%,#0f7660 58%,#10b981 100%);color:#fff;box-shadow:0 12px 24px #0f766026}
.hero-date{margin-bottom:10px;color:#cbf5e3;font-size:10px;font-weight:650;letter-spacing:.3px}
.hero-banner h1{margin:0 0 7px;font-size:24px;font-weight:760;letter-spacing:-.55px}
.hero-banner p{margin:0;color:#daf4e8;font-size:12px}
.hero-actions{display:flex;flex-wrap:wrap;justify-content:flex-end;gap:9px}
.hero-primary,.hero-primary:hover{background:#fff;border-color:#fff;color:#0f513f}
.hero-secondary{border:1px solid #ffffff75;background:#ffffff20;color:#fff}
.hero-secondary:hover{border-color:#fff;background:#ffffff2e;color:#fff}
.section-heading{display:flex;align-items:flex-end;justify-content:space-between;gap:12px;margin:20px 0 12px}
.section-heading h2{margin:2px 0 0;font-size:16px;font-weight:750;letter-spacing:-.25px}
.eyebrow{color:#0a8c60;font-size:9px;font-weight:750;letter-spacing:.8px;text-transform:uppercase}
.live-indicator{display:flex;align-items:center;gap:6px;color:var(--muted);font-size:10px}
.live-indicator i,.dot{display:inline-block;width:7px;height:7px;border-radius:50%;background:var(--green)}
.section-heading-spaced{margin-top:27px}
.dashboard-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:12px}
.dashboard-kpi{display:flex;min-width:0;flex-direction:column;padding:15px 16px 0;border:1px solid var(--line);border-radius:12px;background:var(--surface);color:inherit;text-decoration:none;box-shadow:0 3px 12px #11182705;transition:transform .15s ease,border-color .15s ease,box-shadow .15s ease}
.dashboard-kpi:hover{transform:translateY(-2px);border-color:#b5dec9;box-shadow:0 8px 20px #0f3d3410;color:inherit}
.dashboard-kpi:focus-visible{outline:3px solid #10b98170;outline-offset:2px}
.kpi-top{display:flex;align-items:center;justify-content:space-between}
.kpi-icon,.panel-icon{display:grid;width:34px;height:34px;place-items:center;border-radius:9px;font-size:15px}
.tint-green,.tint-teal{background:#e4f7ed;color:#078354}
.tint-amber{background:#fff4d8;color:#ad7000}
.tint-blue{background:#e7f2f0;color:#146a59}
.kpi-tag{padding:4px 8px;border-radius:99px;background:#e8f7f0;color:#08734e;font-size:9px;font-weight:750}
.tag-today{background:#edf6ff;color:#3171b9}
.tag-warning{background:#fff4d8;color:#9a6500}
.tag-live{background:#e7f7ee;color:#08734e}
.kpi-label{margin-top:12px;color:#4b5563;font-size:10px;font-weight:700}
.kpi-value{margin-top:3px;color:var(--ink);font-size:23px;font-weight:780;letter-spacing:-.65px;line-height:1.25;overflow-wrap:anywhere}
.kpi-note{min-height:18px;margin-top:2px;color:var(--muted);font-size:9px}
.kpi-breakdown{display:flex;justify-content:space-between;gap:8px;margin-top:12px;padding:9px 0;border-top:1px solid #edf0ee;color:#637069;font-size:9px}
.kpi-breakdown span{display:flex;align-items:center;gap:5px;min-width:0}
.kpi-breakdown .dot{flex:0 0 6px;width:6px;height:6px}
.dot-green{background:#10b981}
.dot-amber{background:#f59e0b}
.dot-red{background:#ef4444}
.queue-grid{display:grid;grid-template-columns:minmax(0,1.25fr) minmax(0,.95fr);gap:13px}
.panel-card{min-width:0;overflow:hidden}
.panel-heading{display:flex;align-items:center;justify-content:space-between;gap:12px;padding:16px 18px 12px}
.panel-heading h3{margin:0;font-size:12px;font-weight:750;letter-spacing:-.1px}
.panel-heading p{margin:3px 0 0;color:var(--muted);font-size:10px}
.panel-icon{flex:0 0 32px;width:32px;height:32px;background:#e7f5ef;color:#0b7655}
.panel-icon-danger{background:#fff0ee;color:#e0443e}
.invoice-list,.alert-list{padding:0 12px 10px}
.invoice-row{display:flex;align-items:center;gap:10px;padding:10px 6px;border-top:1px solid #f0f2f1;color:inherit;text-decoration:none}
.invoice-row:hover{background:#f9fbfa;color:inherit}
.queue-avatar{display:grid;flex:0 0 32px;width:32px;height:32px;place-items:center;border-radius:9px;background:#e2f5ee;color:#117456;font-size:9px;font-weight:750}
.avatar-amber{background:#fff3dc;color:#9b6804}
.invoice-info{display:flex;min-width:0;flex:1;flex-direction:column;gap:2px}
.invoice-info strong,.alert-copy strong{overflow:hidden;color:var(--ink);font-size:10px;text-overflow:ellipsis;white-space:nowrap}
.invoice-info small,.alert-copy small{color:var(--muted);font-size:9px}
.invoice-paid{display:flex;align-items:center;gap:5px;color:#69756f;font-size:8px}
.invoice-paid .dot{width:5px;height:5px}
.invoice-total{display:flex;align-items:flex-end;flex-direction:column;gap:5px;white-space:nowrap}
.invoice-total strong{font-size:10px}
.shipment-alert{display:flex;align-items:center;gap:9px;margin:0 0 8px;padding:10px;border:1px solid #ffe2df;border-radius:10px;background:#fff7f6}
.alert-icon{display:grid;flex:0 0 30px;width:30px;height:30px;place-items:center;border-radius:8px;background:#ffebe8;color:#e0443e}
.alert-copy{display:flex;min-width:0;flex:1;flex-direction:column;gap:3px}
.alert-tag{align-self:flex-start;padding:3px 7px;border-radius:99px;background:#fee9e6;color:#c23831;font-size:8px;font-weight:750}
.btn-resolve{min-height:29px;padding:6px 9px;border:1px solid #efaaa4;background:#fff;color:#c23831;font-size:9px}
.btn-resolve:hover{border-color:#ef4444;background:#fff0ee;color:#b42318}
.queue-empty{display:flex;min-height:92px;align-items:center;justify-content:center;gap:8px;color:var(--muted);font-size:10px}
.queue-empty i{color:#0c9b68;font-size:17px}
.text-link{color:#078354;font-size:10px;font-weight:700;text-decoration:none}
.text-link:hover{color:#065f46}
.analytics-grid{display:grid;grid-template-columns:minmax(0,1.2fr) minmax(0,.8fr);gap:13px}
.chart-panel{min-height:245px}
.period-switch{display:flex;gap:2px;padding:3px;border-radius:8px;background:#f1f5f2}
.period-toggle{padding:5px 8px;border-radius:6px;color:#647069;font-size:9px;font-weight:700;text-decoration:none}
.period-toggle.active{background:#fff;color:#08734e;box-shadow:0 1px 4px #11182712}
.bar-chart{display:flex;height:145px;align-items:flex-end;justify-content:space-around;gap:12px;padding:9px 20px 0}
.bar-column{display:flex;height:100%;min-width:24px;flex:1;align-items:center;flex-direction:column;justify-content:flex-end;gap:7px}
.bar-track{display:flex;width:min(34px,100%);height:100%;align-items:flex-end;justify-content:center;border-radius:7px 7px 2px 2px;background:#f2f6f3}
.bar-fill{width:100%;min-height:4px;border-radius:7px 7px 2px 2px;background:linear-gradient(180deg,#10b981,#0f7660)}
.bar-label{color:var(--muted);font-size:8px}
.chart-footnote{display:flex;justify-content:space-between;gap:8px;margin:13px 18px 14px;padding-top:10px;border-top:1px solid #edf0ee;color:var(--muted);font-size:9px}
.chart-footnote span,.chart-footnote a{display:flex;align-items:center;gap:6px}
.chart-footnote a{color:#08734e;font-weight:700;text-decoration:none}
.status-chart-wrap{display:flex;align-items:center;justify-content:center;gap:28px;min-height:190px;padding:8px 18px 18px}
.status-donut{display:grid;width:132px;height:132px;flex:0 0 132px;place-items:center;border-radius:50%}
.status-donut>div{display:flex;width:88px;height:88px;align-items:center;justify-content:center;flex-direction:column;border-radius:50%;background:var(--surface)}
.status-donut strong{font-size:21px;font-weight:780;line-height:1.1}
.status-donut span{color:var(--muted);font-size:9px}
.status-legend{display:grid;min-width:150px;gap:9px}
.status-legend>div{display:grid;grid-template-columns:8px 1fr auto;align-items:center;gap:7px;font-size:9px}
.status-legend i{width:7px;height:7px;border-radius:50%}
.status-legend span{color:#5f6b65}
.status-legend strong{font-size:9px}
.recent-orders-panel{margin-top:14px}
.recent-orders-panel .panel-heading{padding:14px 18px}
.recent-orders-panel .table-wrap{border-top:1px solid var(--line)}
.recent-orders-panel .table{min-width:0}
.dashboard-kpi .metric-icon,.dashboard-kpi .metric-value{display:none}
.quick-customer{border-color:var(--line);background:#f8faf9}
.quick-customer summary{color:#0b7655}
.modal-content{border:1px solid var(--line);border-radius:12px}
a:focus-visible,button:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible,summary:focus-visible{outline:3px solid #10b98180;outline-offset:2px}
body.dark-mode{--ink:#e5eee9;--muted:#9aaca3;--line:#2c4038;--canvas:#111d19;--surface:#172721;color-scheme:dark}
body.dark-mode .topbar,body.dark-mode .panel-card,body.dark-mode .dashboard-kpi,body.dark-mode .card,body.dark-mode .profile-pill{background:var(--surface);color:var(--ink)}
body.dark-mode .global-search,body.dark-mode .period-switch,body.dark-mode .bar-track,body.dark-mode .table thead th{background:#20332b}
body.dark-mode .global-search input,body.dark-mode .breadcrumb strong,body.dark-mode .kpi-value,body.dark-mode .invoice-info strong,body.dark-mode .alert-copy strong,body.dark-mode .invoice-total strong{color:var(--ink)}
body.dark-mode .invoice-row:hover{background:#1d3028}
body.dark-mode .shipment-alert{border-color:#6a3835;background:#342523}
body.dark-mode .alert-tag,body.dark-mode .btn-resolve{border-color:#70403c;background:#402a28;color:#ffaaa3}
body.dark-mode .status-donut>div{background:var(--surface)}
body.dark-mode .status-legend span,body.dark-mode .kpi-label{color:#b4c3bb}
body.dark-mode .kpi-breakdown,body.dark-mode .chart-footnote,.recent-orders-panel .table-wrap{border-color:var(--line)}
body.dark-mode .profile-menu{border-color:var(--line);background:var(--surface);color:var(--ink)}
body.dark-mode .btn-light{background:#283c33;color:#d9e8e0}
@media(max-width:1200px){.dashboard-grid{grid-template-columns:repeat(2,minmax(0,1fr))}.sidebar{width:240px}.main{margin-left:240px}.queue-grid{grid-template-columns:1fr 1fr}.content{padding-right:22px;padding-left:22px}.topbar{padding:0 22px}}
@media(max-width:900px){.sidebar{width:270px;transform:translateX(-105%);box-shadow:12px 0 30px #11182724;transition:transform .18s ease}.sidebar.show{transform:translateX(0)}.main{margin-left:0}.topbar{padding:0 16px}.content{padding:20px 16px 36px}.analytics-grid,.queue-grid{grid-template-columns:1fr 1fr}.breadcrumb{font-size:10px}.profile-copy{display:none}.profile-pill{padding-right:7px}.global-search{width:min(35vw,300px)}body:has(.sidebar.show):after{position:fixed;inset:0;z-index:1000;background:#11182766;content:""}}
@media(max-width:640px){.topbar{height:auto;min-height:62px;padding:9px 12px;gap:8px}.topbar-left{gap:8px}.breadcrumb{gap:5px}.breadcrumb span:first-of-type,.breadcrumb .bi-chevron-right:first-of-type{display:none}.breadcrumb strong{display:none}.mobile-toggle{display:inline-flex!important;width:34px;height:34px;align-items:center;justify-content:center;padding:0}.topbar-actions{gap:7px}.global-search{width:min(42vw,210px);height:35px;padding:0 8px}.global-search kbd{display:none}.header-actions{gap:3px}.icon-button{width:31px;height:31px;font-size:14px}.profile-copy{display:none}.profile-pill{padding:3px;border:0}.profile-pill:after{display:none}.profile-avatar{width:29px;height:29px}.content{padding:16px 12px 30px}.hero-banner{min-height:0;align-items:flex-start;flex-direction:column;gap:18px;padding:20px}.hero-banner h1{font-size:20px}.hero-actions{justify-content:flex-start}.hero-actions .btn{width:auto}.dashboard-grid{gap:8px}.dashboard-kpi{padding:12px 11px 0}.kpi-icon{width:30px;height:30px}.kpi-value{font-size:20px}.kpi-breakdown{flex-direction:column;gap:5px}.queue-grid,.analytics-grid{grid-template-columns:1fr}.section-heading h2{font-size:14px}.panel-heading{padding:14px 13px 10px}.invoice-list,.alert-list{padding-right:8px;padding-left:8px}.invoice-paid{font-size:7px}.invoice-total strong{font-size:9px}.status-chart-wrap{gap:15px}.status-legend{min-width:130px}.bar-chart{padding-right:10px;padding-left:10px}.recent-orders-panel .table{min-width:580px}.heading{align-items:flex-start}.heading .btn{width:auto}}
@media print{.sidebar,.topbar,.hero-actions,.section-heading .text-link,.period-switch,.recent-orders-panel .panel-heading .btn{display:none!important}.main{margin:0}.content{max-width:none;padding:0}.hero-banner{print-color-adjust:exact;-webkit-print-color-adjust:exact}.dashboard-grid,.queue-grid,.analytics-grid{break-inside:avoid}.dashboard-kpi,.panel-card{box-shadow:none}}
</style>
<script>
document.addEventListener('DOMContentLoaded',()=>{
    document.title=document.title.replace('Foldline','FactoryOS');
    const toggle=document.getElementById('themeToggle');
    const icon=toggle?.querySelector('i');
    const applyTheme=theme=>{
        document.body.classList.toggle('dark-mode',theme==='dark');
        if(icon)icon.className=theme==='dark'?'bi bi-sun':'bi bi-moon-stars';
        if(toggle)toggle.setAttribute('aria-label',theme==='dark'?'Switch to light mode':'Switch to dark mode');
    };
    const storedTheme=localStorage.getItem('factory-theme');
    applyTheme(storedTheme==='dark'?'dark':'light');
    toggle?.addEventListener('click',()=>{
        const theme=document.body.classList.contains('dark-mode')?'light':'dark';
        localStorage.setItem('factory-theme',theme);
        applyTheme(theme);
    });
});
</script>
