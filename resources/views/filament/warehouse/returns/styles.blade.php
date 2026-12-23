<style>
.wr-card, .wr-hero, .wr-items-wrap { direction: rtl; font-family: 'Cairo', sans-serif; color: #0f172a; }
.wr-k { font-size: 11px; font-weight: 800; color: #64748b; }

.wr-card { border: 1px solid #e2e8f0; border-radius: 18px; overflow: hidden; background: #fff; }
.wr-card-head { display: flex; align-items: center; gap: 14px; padding: 16px 18px; color: #fff; }
.wr-approve .wr-card-head { background: linear-gradient(120deg, #064e3b 0%, #0f766e 55%, #059669 100%); }
.wr-reject .wr-card-head { background: linear-gradient(120deg, #7f1d1d 0%, #b91c1c 55%, #9a3412 100%); }
.wr-card-head .wr-k { color: rgba(255,255,255,.8); }
.wr-logos { display: flex; align-items: center; gap: 8px; background: #fff; border-radius: 14px; padding: 6px 10px; flex-shrink: 0; }
.wr-logo { height: 40px; width: auto; max-width: 96px; object-fit: contain; }
.wr-logo-store { border-radius: 8px; }
.wr-logo-sep { width: 1px; height: 28px; background: #e2e8f0; }
.wr-num { font-size: 20px; font-weight: 900; letter-spacing: .3px; line-height: 1.3; }
.wr-sub { font-size: 12px; font-weight: 700; opacity: .9; }

.wr-parties { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 10px; padding: 14px 18px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; }
.wr-party .wr-v { font-size: 14px; font-weight: 900; }
.wr-role { font-size: 11px; font-weight: 700; color: #0f766e; }
.wr-arrow { font-size: 20px; font-weight: 900; color: #94a3b8; }

.wr-items { width: 100%; border-collapse: collapse; font-size: 13px; }
.wr-items th { text-align: right; font-size: 11px; font-weight: 800; color: #64748b; padding: 10px 18px; background: #fff; border-bottom: 1px solid #e2e8f0; }
.wr-items td { padding: 9px 18px; font-weight: 700; border-bottom: 1px solid #f1f5f9; }
.wr-items th:not(:first-child), .wr-items td:not(:first-child) { text-align: center; width: 90px; }
.wr-items tfoot td { font-weight: 900; background: #f8fafc; border-bottom: 0; }

.wr-note { margin: 12px 18px 0; padding: 10px 12px; border-radius: 12px; background: #fffbeb; border: 1px solid #fde68a; font-size: 12px; font-weight: 700; color: #92400e; }
.wr-note span { font-weight: 900; }
.wr-effects { margin: 12px 18px 16px; padding: 0; list-style: none; display: grid; gap: 6px; }
.wr-effects li { position: relative; padding-right: 18px; font-size: 12px; font-weight: 700; color: #334155; line-height: 1.6; }
.wr-effects li::before { content: ''; position: absolute; right: 0; top: 7px; width: 8px; height: 8px; border-radius: 999px; }
.wr-approve .wr-effects li::before { background: #059669; }
.wr-reject .wr-effects li::before { background: #dc2626; }

.wr-hero { display: flex; flex-wrap: wrap; align-items: center; gap: 18px; padding: 20px 22px; border-radius: 20px; color: #fff; background: linear-gradient(120deg, #0f172a 0%, #134e4a 60%, #0f766e 100%); }
.wr-hero.is-approved { background: linear-gradient(120deg, #064e3b 0%, #047857 60%, #059669 100%); }
.wr-hero.is-rejected { background: linear-gradient(120deg, #450a0a 0%, #991b1b 60%, #b91c1c 100%); }
.wr-hero.is-pending { background: linear-gradient(120deg, #451a03 0%, #92400e 55%, #d97706 100%); }
.wr-hero .wr-k { color: rgba(255,255,255,.75); }
.wr-hero-main { flex: 1 1 220px; min-width: 0; }
.wr-hero-num { font-size: 24px; font-weight: 900; line-height: 1.25; }
.wr-hero-tags { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
.wr-tag { display: inline-flex; align-items: center; gap: 4px; padding: 4px 10px; border-radius: 999px; font-size: 11px; font-weight: 800; background: rgba(255,255,255,.14); border: 1px solid rgba(255,255,255,.25); }
.wr-tag-status { background: #fff; color: #0f172a; border-color: #fff; }
.wr-stats { display: grid; grid-template-columns: repeat(3, minmax(96px, 1fr)); gap: 8px; }
.wr-stat { padding: 10px 14px; border-radius: 14px; background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.2); text-align: center; }
.wr-stat .wr-v { font-size: 20px; font-weight: 900; line-height: 1.2; }
@media (max-width: 640px) {
    .wr-stats { grid-template-columns: repeat(3, 1fr); width: 100%; }
    .wr-parties { grid-template-columns: 1fr; }
    .wr-arrow { transform: rotate(-90deg); justify-self: center; }
}

.wr-items-wrap { border: 1px solid #e2e8f0; border-radius: 14px; overflow: hidden; }

.wr-list-hero { direction: rtl; font-family: 'Cairo', sans-serif; display: flex; flex-wrap: wrap; gap: 18px; align-items: stretch; justify-content: space-between; padding: 20px 22px; border-radius: 20px; color: #fff; background: linear-gradient(120deg, #0f172a 0%, #134e4a 58%, #0f766e 100%); box-shadow: 0 18px 40px -28px rgba(15, 118, 110, .7); }
.wr-list-hero .wr-k { color: rgba(255,255,255,.75); }
.wr-list-hero-brand { display: flex; align-items: center; gap: 14px; min-width: min(100%, 280px); flex: 1 1 280px; }
.wr-list-hero-title { font-size: 24px; font-weight: 900; line-height: 1.25; }
.wr-list-hero-sub { margin-top: 6px; font-size: 13px; font-weight: 700; color: rgba(255,255,255,.86); max-width: 36rem; line-height: 1.6; }
.wr-list-stats { display: grid; grid-template-columns: repeat(4, minmax(108px, 1fr)); gap: 8px; flex: 1 1 420px; }
.wr-list-stat { display: block; text-decoration: none; color: inherit; padding: 12px 14px; border-radius: 14px; background: rgba(255,255,255,.12); border: 1px solid rgba(255,255,255,.2); text-align: center; }
.wr-list-stat .wr-v { font-size: 22px; font-weight: 900; line-height: 1.2; }
.wr-list-stat.is-warn { background: rgba(251, 191, 36, .2); border-color: rgba(253, 230, 138, .45); }
.wr-list-stat.is-ok { background: rgba(16, 185, 129, .18); border-color: rgba(167, 243, 208, .4); }
.wr-list-stat.is-bad { background: rgba(248, 113, 113, .16); border-color: rgba(254, 202, 202, .35); }
a.wr-list-stat:hover { transform: translateY(-1px); }

.fi-ta-row.wr-row-needs-action,
.fi-ta-record.wr-row-needs-action { background: #fffbeb !important; }
.dark .fi-ta-row.wr-row-needs-action,
.dark .fi-ta-record.wr-row-needs-action { background: rgba(120, 53, 15, .28) !important; }

@media (max-width: 900px) {
    .wr-list-stats { grid-template-columns: repeat(2, minmax(0, 1fr)); width: 100%; }
}

.dark .wr-card, .dark .wr-items-wrap { background: #18181b; border-color: #27272a; color: #f4f4f5; }
.dark .wr-parties, .dark .wr-items tfoot td { background: #1f1f23; border-color: #27272a; }
.dark .wr-items th { background: #18181b; border-color: #27272a; }
.dark .wr-items td { border-color: #27272a; }
.dark .wr-effects li { color: #d4d4d8; }
.dark .wr-role { color: #5eead4; }
.dark .wr-note { background: #422006; border-color: #713f12; color: #fde68a; }
</style>
