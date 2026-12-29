<style>
.mould-store { color:#172b46; font-variant-numeric:tabular-nums; }
.mould-store .ms-head { padding:4px 0 8px; }
.mould-store .ms-head h1 { font-size:clamp(23px,3vw,30px); line-height:1.2; letter-spacing:-.035em; font-weight:800; }
.mould-store .ms-head p { color:#53657b; margin-top:6px; overflow-wrap:anywhere; }
.mould-store .ms-back { color:#126751; font-size:14px; font-weight:600; }
.mould-store .ms-back:hover { text-decoration:underline; }
.mould-store .ms-btn, .mould-store .ms-actions button {
    display:inline-flex; align-items:center; justify-content:center; gap:8px;
    min-height:42px; border-radius:9px; padding:9px 16px; font-weight:600; font-size:14px;
}
.mould-store .ms-primary { background:#047857; color:white; }
.mould-store .ms-blue { background:#2055c7; color:white; }
.mould-store .ms-light { background:white; border:1px solid #ced9e4; }
.mould-store :is(.ms-btn,button:not(:disabled)):hover { filter:brightness(.94); }
.mould-store button:disabled { opacity:.5; }
.mould-store .ms-tabs { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:10px; }
.mould-store .ms-tabs a {
    display:grid; grid-template-columns:1fr auto; align-items:center; gap:4px;
    border:1px solid #dae3ed; border-radius:13px; padding:16px; background:white; color:#53657b; font-size:14px;
}
.mould-store .ms-tabs strong { font-size:24px; color:#172b46; line-height:1.25; }
.mould-store .ms-tabs svg { grid-area:1/2/3/3; background:#eff4fa; padding:9px; border-radius:11px; width:40px; height:40px; }
.mould-store .ms-tabs a:hover { border-color:#70bca9; }
.mould-store .ms-tabs a[aria-current] { background:#ecfdf5; border-color:#059669; box-shadow:inset 0 0 0 1px #059669; }
.mould-store .ms-tabs a[aria-current] :is(span,strong) { color:#065f46; }
.mould-store .ms-tabs a[aria-current] svg { background:#047857; color:white; }
.mould-store h2 { font-weight:700; font-size:17px; letter-spacing:-.015em; }
.mould-store .ms-panel { border:1px solid #dce4ee; border-radius:14px; background:white; box-shadow:0 2px 4px #152f5106; }
.mould-store .ms-tools, .mould-store .ms-actions { display:flex; flex-wrap:wrap; align-items:center; gap:10px; padding:14px 18px; }
.mould-store .ms-tools { justify-content:space-between; }
.mould-store .ms-actions { position:sticky; bottom:8px; z-index:5; box-shadow:0 3px 18px #152f5112; }
.mould-store .ms-actions button:first-child { margin-right:auto; color:#1554b5; border:1px dashed #93b4e6; }
.mould-store .ms-scroll { overflow:auto; border-radius:12px; }
.mould-store table { min-width:640px; }
.mould-store table :is(th,td) { padding:13px 16px; border-bottom:1px solid #e7edf4; }
.mould-store th { color:#53657b; background:#f5f8fc; font-size:12px; white-space:nowrap; }
.mould-store tbody tr:hover { background:#f8fbff; }
.mould-store td:first-child { font-weight:600; }
.mould-store td[colspan] { padding:48px 12px; text-align:center; color:#64748b; font-weight:400; }
.mould-store .ms-balance :is(td,th):nth-child(n+3) { text-align:right; white-space:nowrap; }
.mould-store .ms-panel > nav { padding:14px; }
.mould-store label { font-size:13px; font-weight:600; color:#354961; min-width:0; }
.mould-store :is(input,select) { min-width:0; max-width:100%; height:42px; border-color:#cdd8e5; font-size:14px; font-weight:400; color:#142943; }
.mould-store :is(input,select):focus { border-color:#059669; box-shadow:0 0 0 3px #05966922; }
.mould-store .ms-line { border-top:3px solid #0c8874; }
.mould-store .ms-line h2 { color:#096750; }
.mould-store .ms-fields { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:16px; align-items:start; }
.mould-store .ms-wide { grid-column:span 2; }
.mould-store .ms-info { display:grid; grid-template-columns:repeat(auto-fit,minmax(130px,1fr)); padding:16px; gap:16px; font-size:14px; overflow-wrap:anywhere; }
.mould-store .ms-info dt { color:#60728a; font-size:12px; margin-bottom:4px; }
.mould-store .ms-info dd { font-weight:600; }
@media(min-width:901px) {
    .mould-store .ms-fields > label:last-child { grid-column:span 3; }
}
@media(max-width:900px) {
    .mould-store :is(.ms-tabs,.ms-fields) { grid-template-columns:repeat(2,minmax(0,1fr)); }
    .mould-store .ms-tabs a { padding:10px; font-size:13px; }
    .mould-store .ms-tabs svg { width:30px; height:30px; padding:6px; }
}
@media(max-width:550px) {
    .mould-store .ms-actions { position:static; }
    .mould-store .ms-actions button, .mould-store .ms-scan { flex:1 1 100%; }
    .mould-store .ms-tabs svg { display:none; }
    .mould-store .ms-tools form { width:100%; }
    .mould-store .ms-tools input { flex:1; }
}
</style>
