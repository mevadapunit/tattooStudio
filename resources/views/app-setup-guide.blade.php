@extends('artists.front-layouts.app')
@section('title', 'TattooMe | App Setup Guide')
@section('content')
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Instagram–Facebook Auto-Publish · Setup Tour — TattooMe</title>
<meta name="description" content="A step-by-step setup tour: link your Instagram business account to a Facebook Page and create the Meta app that auto-publishes your artwork.">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Yeseva+One&family=Josefin+Sans:wght@300;400;500;600&family=Mulish:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
  /* ============ Design tokens ============ */
  :root{
    --blue:#ffffff; --blue-dark:#1A5FD9; --blue-soft:#EEF4FF;
    --orange:#F17C20; --orange-dark:#c75f0e; --orange-soft:#FFF5EB;
    --teal:#12A97A; --teal-soft:#EFFAF6;
    --ink:#111827; --muted:#5B6472; --faint:#9AA3B2;
    --border:#E6E9EF; --surface:#F7F8FA; --white:#fff;
    --nav-h:66px; --radius:8px;
    --shadow-sm:0 1px 2px rgba(17,24,39,.05);
    --shadow:0 10px 28px -14px rgba(17,24,39,.16);
  }
  *{box-sizing:border-box; margin:0; padding:0}
  html{scroll-behavior:smooth; scroll-padding-top:88px}
  body{font-family:'Josefin Sans',sans-serif; font-weight:400; font-size:17px; line-height:1.65; color:var(--muted); background:var(--white); -webkit-font-smoothing:antialiased}
  a{color:var(--blue); text-decoration:none}
  img{max-width:100%; display:block; height:auto}
  ::selection{background:var(--blue-soft)}

  .wrap{max-width:1140px; margin:0 auto; padding:0 24px}

  /* ============ Orange highlights (labels / capsules / urls) ============ */
  .hl{display:inline-block; font-family:'Mulish',sans-serif; font-weight:700; font-size:12.5px; letter-spacing:.2px; line-height:1.7; background:var(--orange); color:#fff; padding:0 11px; border-radius:999px; white-space:normal; vertical-align:middle; -webkit-box-decoration-break:clone; box-decoration-break:clone}
  code{background:var(--orange); color:#fff; font-family:'Mulish',Consolas,monospace; padding:1px 9px; border-radius:999px; font-size:.8em; font-weight:700; white-space:normal; vertical-align:middle; overflow-wrap:anywhere}
  pre code{background:none; color:inherit; padding:0; border-radius:0; font-weight:400; white-space:pre}
  a.url{display:inline-flex; align-items:center; gap:6px; background:var(--orange); color:#fff; font-family:'Mulish',Consolas,monospace; font-weight:700; font-size:12px; padding:4px 13px; border-radius:999px; text-decoration:none; vertical-align:middle; white-space:nowrap; transition:background .2s}
  a.url:hover{background:var(--orange-dark)}
  a.url svg{width:11px; height:11px; fill:#fff; flex:none}
  .url-row{display:flex; gap:10px; flex-wrap:wrap; align-items:center; margin:18px 0 4px}
  .url-row .lbl{font-family:'Mulish',sans-serif; font-size:13px; font-weight:700; color:var(--ink); text-transform:uppercase; letter-spacing:1px}

  /* ============ Top bar ============ */
  .topbar{background:#0B0D12; color:rgba(255,255,255,.78); font-family:'Mulish',sans-serif; font-size:13px}
  .topbar .wrap{display:flex; align-items:center; justify-content:space-between; gap:18px; min-height:38px}
  .topbar a{color:inherit}
  .topbar .contacts{display:flex; gap:22px; flex-wrap:wrap; align-items:center}
  .topbar .contacts span{display:inline-flex; align-items:center; gap:7px}
  .topbar .contacts svg{width:14px; height:14px; fill:var(--orange); flex:none}
  .topbar .socials{display:flex; gap:16px; align-items:center}
  .topbar .socials svg{width:16px; height:16px; fill:rgba(255,255,255,.55); transition:fill .2s}
  .topbar .socials a:hover svg{fill:#fff}
  @media (max-width:760px){.topbar{display:none}}

  /* ============ Sticky nav ============ */
  nav.sitenav{position:sticky; top:0; z-index:50; height:var(--nav-h); background:transparent; border-bottom:1px solid transparent; transition:background .25s,border-color .25s,box-shadow .25s}
  nav.sitenav .wrap{height:100%; display:flex; align-items:center; justify-content:space-between; gap:24px}
  nav.sitenav.scrolled{background:var(--white); border-bottom-color:var(--border); box-shadow:var(--shadow-sm)}
  .logo{display:flex; align-items:center; gap:10px; font-family:'Mulish',sans-serif; font-weight:700; font-size:20px; color:#fff; transition:color .25s; white-space:nowrap}
  .logo .mark{width:34px; height:34px; border-radius:8px; background:linear-gradient(135deg,var(--orange),var(--blue)); display:grid; place-items:center; color:#fff; font-size:17px; flex:none; font-weight:800}
  nav.sitenav.scrolled .logo{color:var(--ink)}
  .menu{display:flex; gap:30px; align-items:center; list-style:none}
  .menu a{font-family:'Mulish',sans-serif; font-size:14.5px; color:rgba(255,255,255,.85); transition:color .2s}
  .menu a:hover{color:#fff}
  nav.sitenav.scrolled .menu a{color:var(--muted)}
  nav.sitenav.scrolled .menu a:hover{color:var(--blue)}
  .menu .btn{border:1.5px solid rgba(255,255,255,.55); border-radius:6px; padding:7px 18px; color:#fff; font-weight:600}
  .menu .btn:hover{border-color:#fff; color:#fff}
  nav.sitenav.scrolled .menu .btn{border-color:var(--blue); color:var(--blue)}
  nav.sitenav.scrolled .menu .btn:hover{background:var(--blue); color:#fff}
  .burger{display:none; background:none; border:0; cursor:pointer; padding:8px}
  .burger span{display:block; width:22px; height:2px; background:rgba(255,255,255,.9); margin:5px 0; transition:background .25s}
  nav.sitenav.scrolled .burger span{background:var(--ink)}
  @media (max-width:860px){.menu{display:none}.burger{display:block}}

  /* ============ Hero ============ */
  header.hero{
    position:relative; margin-top:calc(var(--nav-h)*-1); background:#6753E9;
    background-image:linear-gradient(rgba(7,9,15,.8),rgba(7,9,15,.62)),url('https://tattoome.net/wp-content/uploads/2025/02/Dark-Art-Photography.jpg');
    background-size:cover; background-position:center 32%; color:#fff; text-align:center;
    padding:150px 24px 96px;
  }
  .hero-kicker{font-family:'Mulish',sans-serif; font-weight:700; font-size:12.5px; letter-spacing:3px; text-transform:uppercase; color:var(--orange); margin-bottom:20px; display:inline-flex; align-items:center; gap:12px}
  .hero-kicker::before,.hero-kicker::after{content:""; width:34px; height:1px; background:rgba(255,255,255,.35)}
  header.hero h1{font-family:'Yeseva One',serif; font-weight:400; font-size:clamp(32px,5vw,54px); line-height:1.15; color:#fff; margin:0 auto 20px; max-width:820px}
  header.hero .sub{font-size:clamp(16px,2vw,18.5px); font-weight:400; color:rgba(255,255,255,.88); max-width:680px; margin:0 auto 34px}
  .cta{display:flex; gap:14px; justify-content:center; flex-wrap:wrap}
  .btn{display:inline-block; font-family:'Mulish',sans-serif; font-weight:700; font-size:15px; border-radius:6px; padding:12px 28px; border:1.5px solid; cursor:pointer; transition:background .2s,border-color .2s,color .2s}
  .btn-primary{background:var(--blue); border-color:var(--blue); color:#fff}
  .btn-primary:hover{background:var(--blue-dark); border-color:var(--blue-dark)}
  .btn-outline{background:transparent; border-color:rgba(255,255,255,.5); color:#fff}
  .btn-outline:hover{border-color:#fff; background:rgba(255,255,255,.08)}
  .hero-meta{margin-top:38px; display:flex; gap:8px 26px; justify-content:center; flex-wrap:wrap; font-family:'Mulish',sans-serif; font-size:13px}
  .hero-meta span{color:rgba(255,255,255,.72); display:inline-flex; align-items:center; gap:8px}
  .hero-meta b{color:#fff; font-weight:600}
  .hero-meta .dot{width:3px; height:3px; border-radius:50%; background:rgba(255,255,255,.5)}

  /* ============ Scroll progress strip ============ */
  .prg{position:fixed; top:0; left:0; right:0; height:3px; z-index:60; background:transparent}
  .prg span{display:block; height:100%; width:0; background:linear-gradient(90deg,var(--blue),var(--orange))}

  /* ============ Layout ============ */
  .layout{max-width:1140px; margin:0 auto; padding:70px 24px 0; display:grid; grid-template-columns:236px 1fr; gap:52px}
  .layout > *{min-width:0}
  @media (max-width:920px){.layout{grid-template-columns:1fr; gap:12px; padding-top:40px}}

   /* ---------- Tour TOC ---------- */
  nav.toc{position:sticky; top:calc(var(--nav-h) + 18px); align-self:start; max-height:calc(100vh - 120px); overflow:auto; padding-right:6px}
  @media (max-width:920px){
    nav.toc{position:static; max-height:none; overflow:visible; margin-bottom:14px; padding-right:0}
    nav.toc .toc-head{flex-direction:row; align-items:center; gap:12px; margin-bottom:10px}
    nav.toc .toc-prog{margin:0}
    nav.toc ol{display:flex; flex-wrap:nowrap; overflow-x:auto; gap:8px; padding:2px 2px 12px; -webkit-overflow-scrolling:touch; scroll-snap-type:x proximity}
    nav.toc li{scroll-snap-align:start; flex:none}
    nav.toc a{white-space:nowrap; border-left:0; border-bottom:2px solid transparent; padding:7px 12px; flex:none}
    nav.toc a.active{border-left:0; border-bottom-color:#0D0D0D}
    nav.toc a:hover{background:#3A3A44; color:#fff}
  }
  nav.toc .toc-head{font-family:'Mulish',sans-serif; font-size:12px; font-weight:800; letter-spacing:2px; text-transform:uppercase; color:var(--faint); margin-bottom:16px}
  nav.toc .toc-head b{display:block; color:var(--ink); font-size:13px; letter-spacing:1.5px; margin-bottom:6px}
  nav.toc .toc-prog{font-family:'Mulish',sans-serif; font-size:12.5px; color:var(--muted); display:flex; align-items:center; gap:8px; margin-bottom:6px}
  nav.toc .toc-prog b{color:#A9770A; font-weight:800}
  nav.toc ol{list-style:none; counter-reset:toc}
  nav.toc li{counter-increment:toc}
  nav.toc a{display:flex; align-items:baseline; gap:11px; padding:7px 10px; border-radius:6px; color:var(--muted); font-family:'Mulish',sans-serif; font-size:13.5px; border-left:2px solid transparent; transition:all .15s}
  nav.toc a::before{content:counter(toc,decimal-leading-zero); font-size:11px; font-weight:700; color:var(--faint); min-width:14px; font-variant-numeric:tabular-nums}
  nav.toc a:hover{color:#fff; background:#3A3A44}
  nav.toc a.active{color:#fff; background:#2B2B33; border-left-color:#0D0D0D}
  nav.toc a.active::before{color:#fff}

  /* ---------- Stops ---------- */
  main article{display:flex; flex-direction:column}
  section.stop{padding:38px 0 14px; border-top:1px solid var(--border)}
  section.stop:first-child{border-top:0}
  section.stop .kicker{font-family:'Mulish',sans-serif; font-weight:800; font-size:12px; letter-spacing:2.5px; text-transform:uppercase; color:var(--orange); margin-bottom:10px; display:flex; align-items:center; gap:10px}
  section.stop .kicker .n{color:var(--faint); font-weight:700}
  section.stop .kicker::after{content:""; flex:1; height:1px; background:var(--border)}
  section.stop h2{font-family:'Yeseva One',serif; font-weight:400; font-size:clamp(24px,3vw,32px); line-height:1.22; color:var(--ink); margin-bottom:14px; max-width:680px}
  section.stop > p.lead{font-size:17px; margin-bottom:22px; max-width:720px}
  section.stop .lead b{color:var(--ink); font-weight:600}

  h3.sub{font-family:'Mulish',sans-serif; font-weight:700; font-size:15px; color:var(--ink); margin:32px 0 14px; display:flex; align-items:center; gap:10px}
  h3.sub::after{content:""; flex:1; height:1px; background:var(--border)}

  /* ---------- Steps (card per step, inline screenshots) ---------- */
  ol.steps{list-style:none; margin:6px 0 6px; max-width:860px; display:flex; flex-direction:column; gap:18px}
  ol.steps li{position:relative; padding:20px 22px 22px 62px; font-size:16.5px; background:#fff; border:1px solid var(--border); border-radius:12px; box-shadow:0 12px 30px -16px rgba(17,24,39,.22); transition:box-shadow .2s, transform .2s}
  ol.steps li:hover{box-shadow:0 18px 40px -18px rgba(17,24,39,.3); transform:translateY(-1px)}
  ol.steps li::before{
    content:attr(data-step); position:absolute; left:18px; top:20px; width:30px; height:30px;
    display:grid; place-items:center; background:#FFF3D7; color:#A9770A;
    font-family:'Mulish',sans-serif; font-size:12.5px; font-weight:800; border-radius:7px; z-index:2;
  }
  ol.steps li b{color:var(--ink); font-weight:600}
  .steps li .s-caption{display:block; font-size:15px; color:var(--muted); margin-top:2px}
  ol.steps li figure.shot{max-width:100%; margin:16px 0 2px}

  /* inline screenshot tied to a step */
  figure.shot{position:relative; margin:16px 0 4px; max-width:640px; border:1px solid var(--border); border-radius:var(--radius); overflow:hidden; background:#fff; transition:box-shadow .2s, transform .2s}
  figure.shot:hover{box-shadow:var(--shadow); transform:translateY(-2px)}
  figure.shot img{width:100%; cursor:zoom-in}
  figure.shot .tag{position:absolute; top:10px; left:10px; z-index:2; background:rgba(11,13,18,.84); color:#fff; font-family:'Mulish',sans-serif; font-size:11px; font-weight:700; letter-spacing:.6px; text-transform:uppercase; padding:4px 10px; border-radius:5px}
  figure.shot figcaption{font-family:'Mulish',sans-serif; font-size:13px; line-height:1.55; color:var(--muted); padding:11px 14px; border-top:1px solid var(--border); background:#FCFCFD; display:flex; gap:9px; align-items:flex-start}
  figure.shot figcaption b{color:var(--ink); font-weight:700}
  figure.shot figcaption svg{width:14px; height:14px; fill:var(--blue); flex:none; margin-top:3px}
  figure.shot figcaption .ph{display:block; margin:6px 0 4px; background:#fff; color:#0D0D0D; border:1.5px dashed #0D0D0D; font-family:'Mulish',Consolas,monospace; font-size:12px; font-weight:700; padding:3px 10px; border-radius:6px; max-width:max-content; white-space:normal}
  figure.shot figcaption .cap-line{display:block; margin-top:2px}

  /* ---------- Notes ---------- */
  .note{border:1px solid var(--border); border-left:3px solid var(--blue); background:var(--white); border-radius:var(--radius); padding:15px 18px; font-size:15px; margin:22px 0; max-width:860px}
  .note.warn{border-left-color:var(--orange); background:var(--orange-soft)}
  .note.ok{border-left-color:var(--teal); background:var(--teal-soft)}
  .note.quiet{border-left-color:var(--faint); color:var(--muted)}
  .note b{color:var(--ink); font-weight:600}

  /* ---------- Permissions ---------- */
  ul.perms{list-style:none; display:grid; grid-template-columns:1fr 1fr; gap:8px; margin:6px 0 8px; max-width:860px}
  @media (max-width:600px){ul.perms{grid-template-columns:1fr}}
  ul.perms li{display:flex; align-items:center; gap:10px; padding:9px 12px; background:var(--surface); border:1px solid var(--border); border-radius:6px; font-family:'Mulish',monospace; font-size:12.5px; color:var(--ink)}
  ul.perms li::before{content:""; width:6px; height:6px; border-radius:2px; background:var(--orange); flex:none}
  ul.perms li.muted{opacity:.55; color:var(--muted)}

  /* ---------- Code ---------- */
  pre{background:#0D0D0D; color:#fff; padding:18px 20px; border-radius:var(--radius); overflow-x:auto; font-family:'Mulish',Consolas,monospace; font-size:13.5px; line-height:1.75; margin:18px 0; max-width:860px; border:1px solid rgba(255,255,255,.14)}
  pre .c{color:#fff; font-weight:600} pre .s{color:#FFB247} pre .u{color:#5ED2F0}

  /* ---------- Config table ---------- */
  .table-wrap{border:2px solid #0D0D0D; border-radius:var(--radius); overflow:auto; margin:18px 0; max-width:860px; box-shadow:0 12px 30px -16px rgba(17,24,39,.25)}
  table.kv{width:100%; border-collapse:collapse; background:#fff; min-width:560px}
  table.kv th,table.kv td{text-align:left; padding:13px 16px; border-bottom:1px solid var(--border); font-size:14.5px; vertical-align:top}
  table.kv thead th{background:#0D0D0D; font-family:'Mulish',sans-serif; font-size:11.5px; font-weight:800; letter-spacing:1.2px; text-transform:uppercase; color:#fff; border-bottom:1px solid #0D0D0D}
  table.kv tbody tr:last-child td{border-bottom:0}
  table.kv tbody tr:hover{background:#FAFBFD}
  table.kv td code{white-space:nowrap; font-size:12px}

  /* ---------- Config screenshots ---------- */
  .kv-shots{display:grid; grid-template-columns:repeat(auto-fill,minmax(255px,1fr)); gap:20px; margin:20px 0; max-width:860px}
  .kv-shots figure.shot{max-width:100%; margin:0}

  /* ---------- Prev / Next ---------- */
  .tour-nav{display:flex; justify-content:space-between; align-items:center; gap:14px; margin-top:38px; padding-top:20px; border-top:1px dashed var(--border)}
  .tour-nav a{display:inline-flex; align-items:center; gap:8px; font-family:'Mulish',sans-serif; font-weight:600; font-size:14.5px; border-radius:6px; padding:10px 20px; border:1.5px solid #0D0D0D; color:#fff; background:#0D0D0D; transition:all .2s}
  .tour-nav a:hover{color:#fff; background:#2B2B33; border-color:#2B2B33}
  .tour-nav .prev::before{content:"←"}
  .tour-nav .next{background:#0D0D0D; border-color:#0D0D0D; color:#fff}
  .tour-nav .next::after{content:"→"}
  .tour-nav .next:hover{background:#2B2B33; border-color:#2B2B33; color:#fff}
  .tour-nav .done{background:#0D0D0D; border-color:#0D0D0D; color:#fff}
  .tour-nav .done svg{width:16px; height:16px; fill:#fff; flex:none}
  .tour-nav .done:hover{background:#2B2B33; border-color:#2B2B33; color:#fff; transform:translateY(-1px)}

  /* ---------- Launch panel ---------- */
  section.launch{border:0; padding:54px 0 20px}
  .launch-card{background:#0D0D0D; color:#fff; border:1px solid rgba(255,255,255,.14); border-radius:14px; padding:52px 44px; text-align:center; position:relative; overflow:hidden}
  .launch-card::before{content:""; position:absolute; top:-60px; right:-60px; width:220px; height:220px; border-radius:50%; background:rgba(255,255,255,.08); filter:blur(2px)}
  .launch-card > *{position:relative}
  .launch-card .tag{font-family:'Mulish',sans-serif; font-weight:800; font-size:12px; letter-spacing:2.5px; text-transform:uppercase; color:#fff; margin-bottom:14px; display:inline-block}
  .launch-card h2{font-family:'Yeseva One',serif; font-weight:400; font-size:clamp(24px,3.4vw,34px); line-height:1.25; max-width:640px; margin:0 auto 14px}
  .launch-card p{color:rgba(255,255,255,.88); max-width:600px; margin:0 auto 30px; font-size:16.5px}
  .launch-card .cta .btn-outline{border-color:rgba(255,255,255,.6)}
  .launch-card .cta .btn-outline:hover{border-color:#fff; background:rgba(255,255,255,.1)}
  .launch-card .cta .btn-primary{background:#fff; border-color:#fff; color:#111}
  .launch-card .cta .btn-primary:hover{background:#eee; border-color:#eee; color:#0D0D0D}



  /* ============ Lightbox ============ */
  .lb{position:fixed; inset:0; background:rgba(8,10,15,.93); display:none; place-items:center; z-index:100; padding:28px; cursor:zoom-out}
  .lb.show{display:grid}
  .lb img{max-width:min(1280px,92vw); max-height:90vh; border-radius:8px; box-shadow:0 30px 80px rgba(0,0,0,.55)}

  /* ============ Mobile menu panel ============ */
  .mm{position:fixed; top:var(--nav-h); left:0; right:0; background:#fff; border-bottom:1px solid var(--border); box-shadow:var(--shadow); z-index:45; display:none; padding:10px 24px 18px}
  .mm.open{display:block}
  .mm a{display:block; padding:11px 4px; border-bottom:1px solid var(--border); font-family:'Mulish',sans-serif; font-size:15px; color:var(--ink)}
  .mm a:last-child{border-bottom:0}

  /* ============ Mobile / tablet polish ============ */
  @media (max-width:920px){
    header.hero{padding:130px 18px 72px}
    .layout{padding:48px 18px 0; gap:18px}
    section.stop{padding:34px 0 12px}
    header.hero .sub{max-width:520px}
  }
  @media (max-width:600px){
    header.hero{padding:116px 16px 58px}
    header.hero h1{font-size:clamp(26px,7.5vw,32px); margin-bottom:14px}
    header.hero .sub{font-size:15.5px; margin-bottom:24px}
    .hero-kicker{font-size:11px; letter-spacing:2.2px; gap:8px}
    .hero-kicker::before,.hero-kicker::after{width:20px}
    .cta{flex-direction:column; align-items:center}
    .cta .btn{width:100%; max-width:340px; text-align:center}
    .hero-meta{font-size:11.5px; gap:6px 14px; margin-top:28px}
    .hero-meta .dot{display:none}
    nav.sitenav .logo{font-size:17px; gap:8px}
    nav.sitenav .logo .mark{width:30px; height:30px; font-size:15px}
    ol.steps{gap:14px}
    ol.steps li{padding:18px 16px 20px; font-size:15.5px}
    ol.steps li::before{left:16px; top:16px; width:28px; height:28px; font-size:12px}
    figure.shot{margin:14px 0 2px}
    figure.shot .tag{font-size:10px; padding:3px 8px}
    figure.shot figcaption{font-size:12.5px; padding:9px 12px}
    figure.shot figcaption .ph{font-size:11px}
    .tour-nav{flex-direction:column; align-items:stretch; gap:10px}
    .tour-nav a{justify-content:center}
    .launch-card{padding:40px 20px}
    .launch-card .cta{flex-direction:column}
    .launch-card .cta .btn{width:100%; max-width:none}
    .kv-shots{grid-template-columns:1fr}
    table.kv th,table.kv td{padding:11px 12px; font-size:13.5px}
    .note{padding:13px 15px; font-size:14.5px}
    .mm{padding:8px 16px 14px}
    .lb{padding:12px}
    pre{font-size:12.5px; padding:14px 14px}
  }

  @media print{
    nav.sitenav,.topbar,.prg,.tour-nav,.mm,.lb{display:none}
    .layout{grid-template-columns:1fr; padding:10px}
    nav.toc{display:none}
    section.stop{border-top:0; page-break-inside:avoid}
    header.hero{margin-top:0; padding:50px 24px; -webkit-print-color-adjust:exact}
  }
</style>
</head>
<body>
<section class="hero-banner text-center">
    <div class="container">
         <div class="hero-kicker">TattooMe · Setup Tour</div>
  <h1 style="color: white !important;">Auto-Publish Your Artwork to Instagram &amp; Facebook</h1>
  <p class="sub" style="color: white !important;">A guided, step-by-step setup that links your Instagram business account to a Facebook Page and creates the Meta app your website needs. Every step shows the matching screenshot, numbered so you never lose your place.</p>

  <div class="hero-meta">
    <span><b>10</b> stops</span><span class="dot"></span>
    <span><b>38</b> illustrated steps</span><span class="dot"></span>
    <span>Estimated <b>45–60 min</b></span><span class="dot"></span>
    <span><b>41</b> screenshots</span>
  </div>
    </div>
</section>


<div class="mm" id="mm">
  <a href="#tour">The Tour</a>
  <a href="#stop1">Steps</a>
  <a href="#stop9">Config Values</a>
  <a href="https://tattoome.net/" target="_blank" rel="noopener">Website</a>
  <a href="#stop9">Get My Tokens</a>
</div>


<div class="prg" aria-hidden="true"><span id="prgFill"></span></div>

<!-- ============ Layout ============ -->
<div class="layout" id="tour">
  <nav class="toc" id="toc">
    <div class="toc-head"><b>Tour Guide</b>
      <div class="toc-prog">Progress&nbsp;·&nbsp;Stop <b id="curStop">1</b>&nbsp;/&nbsp;10</div>
    </div>
    <ol>
      <li><a href="#requirements">Requirements</a></li>
      <li><a href="#stop1">Instagram Pro Account</a></li>
      <li><a href="#stop2">Link FB &amp; Instagram</a></li>
      <li><a href="#stop3">Create Facebook Page</a></li>
      <li><a href="#stop4">Find Your Page ID</a></li>
      <li><a href="#stop5">Full Page Access</a></li>
      <li><a href="#stop6">Create Meta App</a></li>
      <li><a href="#stop7">Get Access Token</a></li>
      <li><a href="#stop8">Test &amp; Find IG ID</a></li>
      <li><a href="#stop9">Collect Config Values</a></li>
    </ol>
  </nav>

  <main>
    <article>

      <!-- ======= Requirements ======= -->
      <section class="stop" id="requirements">
        <div class="kicker"><span class="n">00</span> Getting Ready</div>
        <h2>What You Need Before You Start</h2>
        <p class="lead">Sign in to each item below <b>as the account owner</b>, since the permanent access token is tied to whoever authorizes it. In the stops that follow, every numbered step shows the screenshot that matches it directly underneath — labelled with the same step number.</p>
        <ul class="perms">
          <li>Instagram Business / Creator account</li>
          <li>Facebook account &amp; Facebook Page</li>
          <li>Linked Facebook &amp; Instagram account</li>
          <li>Full Page access via Meta Business Suite</li>
          <li>Meta Developer App</li>
        </ul>
        <div class="url-row">
          <span class="lbl">Where you'll work today</span>
          <a class="url" href="https://www.instagram.com/" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M21 3h-7v2h3.59L9.2 13.4l1.41 1.4L19 6.41V10h2V3zM5 5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6h-2v6H5V7h6V5H5z"/></svg>instagram.com</a>
          <a class="url" href="https://www.facebook.com/" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M21 3h-7v2h3.59L9.2 13.4l1.41 1.4L19 6.41V10h2V3zM5 5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6h-2v6H5V7h6V5H5z"/></svg>facebook.com</a>
          <a class="url" href="https://business.facebook.com/" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M21 3h-7v2h3.59L9.2 13.4l1.41 1.4L19 6.41V10h2V3zM5 5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6h-2v6H5V7h6V5H5z"/></svg>business.facebook.com</a>
          <a class="url" href="https://developers.facebook.com/" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M21 3h-7v2h3.59L9.2 13.4l1.41 1.4L19 6.41V10h2V3zM5 5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6h-2v6H5V7h6V5H5z"/></svg>developers.facebook.com</a>
        </div>
        <div class="note warn"><b>Tip:</b> complete the tour in order. Skipping steps causes <span class="hl">permission errors</span> and hides the linked Instagram account from the API.</div>
        <div class="tour-nav">
          <span></span>
          <a href="#stop1" class="next">Step-by-step · Stop 1</a>
        </div>
      </section>

      <!-- ======= Stop 1 ======= -->
      <section class="stop" id="stop1">
        <div class="kicker"><span class="n">01</span> Instagram Setup</div>
        <h2>Turn Your Instagram into a Professional Account</h2>
        <p class="lead">A personal profile cannot be linked to Facebook for business use. Convert it to a <span class="hl">Business</span> or <span class="hl">Creator</span> account first.</p>
        <ol class="steps">
          <li data-step="1">Open the Instagram app (<a class="url" href="https://www.instagram.com/" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M21 3h-7v2h3.59L9.2 13.4l1.41 1.4L19 6.41V10h2V3zM5 5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6h-2v6H5V7h6V5H5z"/></svg>instagram.com</a>) and go to your <b>Profile</b>.</li>
          <li data-step="2">Tap the <span class="hl">☰ menu</span> in the top-right corner.</li>
          <li data-step="3">Tap <span class="hl">Settings and activity</span>.</li>
          <li data-step="4">Scroll to <span class="hl">For professionals → Account type and tools</span>, then tap <span class="hl">Switch to professional account</span>.
            <figure class="shot">
              <span class="tag">Step 1.4 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image1.png') }}" alt="Instagram settings: switch to a professional account" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Matches Step 1.4:</b> this is the <b>“Account type and tools”</b> screen where you switch to a professional account.</span></figcaption>
            </figure>
          </li>
          <li data-step="5">Choose a <span class="hl">category</span> that fits your business.</li>
          <li data-step="6">Select <span class="hl">Business</span> or <span class="hl">Creator</span> as the account type.</li>
          <li data-step="7">Follow the prompts to finish the setup.
            <figure class="shot">
              <span class="tag">Step 1.7 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image2.png') }}" alt="Choosing a category and account type" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Matches Step 1.7:</b> pick a <b>category</b>, select <b>Business</b> or <b>Creator</b>, and complete the prompts.</span></figcaption>
            </figure>
          </li>
          <li data-step="8">Your account is now a professional account — with <span class="hl">insights</span>, a <span class="hl">professional dashboard</span>, and <span class="hl">creator tools</span>.</li>
        </ol>
        <div class="tour-nav">
          <a href="#requirements" class="prev">Requirements</a>
          <a href="#stop2" class="next">Stop 2 · Link FB &amp; Instagram</a>
        </div>
      </section>

      <!-- ======= Stop 2 ======= -->
      <section class="stop" id="stop2">
        <div class="kicker"><span class="n">02</span> Connect Accounts</div>
        <h2>Connect Facebook to Instagram</h2>
        <p class="lead">Linking both accounts lets them share permissions, so the Facebook Page — created in Stop 3 — can expose your Instagram business account to the API.</p>
        <h3 class="sub">Via Accounts Center</h3>
        <ol class="steps">
          <li data-step="1">Open Instagram → go to your <b>Profile</b>.</li>
          <li data-step="2">Tap the <span class="hl">☰ menu</span> in the top-right corner.</li>
          <li data-step="3">Tap <span class="hl">Settings and activity</span>.</li>
          <li data-step="4">Scroll down and select <span class="hl">Accounts Center</span>.</li>
          <li data-step="5">Tap <span class="hl">Accounts → Add accounts</span>.</li>
          <li data-step="6">Choose <span class="hl">Add Facebook account</span>.</li>
          <li data-step="7">Log in to Facebook (<a class="url" href="https://www.facebook.com/" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M21 3h-7v2h3.59L9.2 13.4l1.41 1.4L19 6.41V10h2V3zM5 5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6h-2v6H5V7h6V5H5z"/></svg>facebook.com</a>) if prompted.</li>
          <li data-step="8">Confirm you want to connect the two accounts.</li>
          <li data-step="9">Return to Accounts Center and confirm <b>both accounts are listed</b>.</li>
        </ol>
        <h3 class="sub">Connect a Creator account to a Facebook Page</h3>
        <ol class="steps">
          <li data-step="1">Go to your Instagram <b>Profile</b>.</li>
          <li data-step="2">Tap <span class="hl">Edit profile</span>.</li>
          <li data-step="3">Under <span class="hl">Public business information</span>, look for <b>Page</b>.</li>
          <li data-step="4">Tap <span class="hl">Connect or create</span>.</li>
          <li data-step="5">Select the Facebook Page you want to connect.</li>
          <li data-step="6">Confirm the connection.</li>
        </ol>
        <div class="note quiet"><b>About the screenshots:</b> the original deck has no screenshots for this stop — these screens are only reachable inside the app, so follow the steps above to complete the linking.</div>
        <div class="note"><b>What this unlocks:</b> cross-posting, shared messaging, and advertising tools — plus the <code>instagram_business_account</code> link used in Stop 8.</div>
        <div class="tour-nav">
          <a href="#stop1" class="prev">Stop 1</a>
          <a href="#stop3" class="next">Stop 3 · Create Facebook Page</a>
        </div>
      </section>

      <!-- ======= Stop 3 ======= -->
      <section class="stop" id="stop3">
        <div class="kicker"><span class="n">03</span> Create the Page</div>
        <h2>Create a Facebook Page for Your Artwork</h2>
        <p class="lead">The API attaches Instagram data to a <b>Facebook Page</b>. Follow each step — its screenshot is shown right beneath it.</p>
        <ol class="steps">
          <li data-step="1">Open Facebook (<a class="url" href="https://www.facebook.com/" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M21 3h-7v2h3.59L9.2 13.4l1.41 1.4L19 6.41V10h2V3zM5 5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6h-2v6H5V7h6V5H5z"/></svg>facebook.com</a>) and open your profile menu, then click <span class="hl">See more</span>.
            <figure class="shot">
              <span class="tag">Step 3.1 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image3.png') }}" alt="Facebook profile menu with See more" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 3.1 —</b> open the profile menu and click <b>See more</b>.</span></figcaption>
            </figure>
          </li>
          <li data-step="2">Click <span class="hl">Pages</span>.
            <figure class="shot">
              <span class="tag">Step 3.2 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image4.png') }}" alt="Facebook Pages menu item" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 3.2 —</b> click <b>Pages</b>.</span></figcaption>
            </figure>
          </li>
          <li data-step="3">Click <span class="hl">Create new page</span>.
            <figure class="shot">
              <span class="tag">Step 3.3 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image5.png') }}" alt="Create new page button" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 3.3 —</b> click <b>Create new page</b>.</span></figcaption>
            </figure>
          </li>
          <li data-step="4">Select <span class="hl">Public Page</span> as the page type.
            <figure class="shot">
              <span class="tag">Step 3.4 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image6.png') }}" alt="Select Public Page" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 3.4 —</b> select <b>Public Page</b>.</span></figcaption>
            </figure>
          </li>
          <li data-step="5">Fill in the page details — name, category, description, photo.
            <figure class="shot">
              <span class="tag">Step 3.5 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image7.png') }}" alt="Fill in the Create Page details" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 3.5 —</b> fill in the page details and click <b>Create Page</b>.</span></figcaption>
            </figure>
          </li>
          <li data-step="6">Your new page is created.
            <figure class="shot">
              <span class="tag">Step 3.6 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image8.png') }}" alt="New page created preview" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 3.6 —</b> the page is created and ready to configure.</span></figcaption>
            </figure>
          </li>
          <li data-step="7">Complete the page setup / verification screen.
            <figure class="shot">
              <span class="tag">Step 3.7 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image9.png') }}" alt="Page setup and verification screen" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 3.7 —</b> the page setup and verification screen.</span></figcaption>
            </figure>
          </li>
          <li data-step="8">Sometimes the page details appear under the page’s <span class="hl">About</span> — this is normal.
            <figure class="shot">
              <span class="tag">Step 3.8 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image10.png') }}" alt="Page About section showing details" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 3.8 —</b> page details sometimes appear under <b>About</b>.</span></figcaption>
            </figure>
          </li>
        </ol>
        <div class="tour-nav">
          <a href="#stop2" class="prev">Stop 2</a>
          <a href="#stop4" class="next">Stop 4 · Find Your Page ID</a>
        </div>
      </section>

      <!-- ======= Stop 4 ======= -->
      <section class="stop" id="stop4">
        <div class="kicker"><span class="n">04</span> Locate the Number</div>
        <h2>Find Your Facebook Page ID</h2>
        <p class="lead">You’ll need the numeric <span class="hl">Page ID</span> for API calls. The quickest way is to read it straight from your Page’s URL — the <code>asset_id</code> value is the Page ID.</p>
        <ol class="steps">
          <li data-step="1">Open your Facebook Page and copy its URL from the browser address bar. Look for <code>asset_id</code> in the URL — the number after it is your <span class="hl">Page ID</span>.
            <figure class="shot">
              <span class="tag">Step 4.1 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image12.png') }}" alt="Page URL showing asset_id as the Page ID" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 4.1 —</b> the Page URL contains <code>asset_id=938324292698372</code>; that number is your Page ID.</span></figcaption>
            </figure>
            <pre><span class="c"># Your Page URL · the asset_id value IS the Page ID</span>
https://www.facebook.com/YourPage/?ref=page_internal&amp;asset_id=<span class="u">938324292698372</span></pre>
          </li>
          <li data-step="2">If you don’t see <code>asset_id</code> in the URL, open <span class="hl">Meta Business Suite</span> instead — your Pages are listed there.
            <figure class="shot">
              <span class="tag">Step 4.2 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image11.png') }}" alt="Open Meta Business Suite" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 4.2 —</b> click into <b>Meta Business Suite</b> to see your Page and its ID.</span></figcaption>
            </figure>
          </li>
        </ol>
        <div class="note"><b>What is the Page ID?</b> It’s the permanent numeric identifier of your Facebook Page. In the URL it appears as <code>asset_id=…</code> — that long number is the same value you’ll use everywhere as <code>FACEBOOK PAGE ID</code>. Example used throughout this guide: <code>938324292698372</code> — replace it with your own wherever it appears.</div>
        <div class="tour-nav">
          <a href="#stop3" class="prev">Stop 3</a>
          <a href="#stop5" class="next">Stop 5 · Full Page Access</a>
        </div>
      </section>

      <!-- ======= Stop 5 ======= -->
      <section class="stop" id="stop5">
        <div class="kicker"><span class="n">05</span> Business Suite</div>
        <h2>Give Full Page Access in Meta Business Suite</h2>
        <p class="lead">Use <span class="hl">Meta Business Suite</span> (<a class="url" href="https://business.facebook.com/" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M21 3h-7v2h3.59L9.2 13.4l1.41 1.4L19 6.41V10h2V3zM5 5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6h-2v6H5V7h6V5H5z"/></svg>business.facebook.com</a>). The person generating the token must hold <span class="hl">full control</span> of the Page. Verify the role and fix it if needed.</p>
        <ol class="steps">
          <li data-step="1">In Meta Business Suite you’ll see your Pages and access level.
            <figure class="shot">
              <span class="tag">Step 5.1 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image13.png') }}" alt="Business Suite pages overview" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 5.1 —</b> Business Suite lists your Pages and access level.</span></figcaption>
            </figure>
          </li>
          <li data-step="2">Must check your account has <span class="hl">full access</span>.
            <figure class="shot">
              <span class="tag">Step 5.2 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image14.png') }}" alt="Checking full access" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 5.2 —</b> verify the account shows <b>full access</b>.</span></figcaption>
            </figure>
          </li>
          <li data-step="3">If access is not active, click <span class="hl">Edit</span>, fill in the details, and <span class="hl">Save</span>.
            <figure class="shot">
              <span class="tag">Step 5.3 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image15.png') }}" alt="Edit and save access details" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 5.3 —</b> click <b>Edit</b>, fill in the details, and <b>Save</b>.</span></figcaption>
            </figure>
          </li>
          <li data-step="4">Also open <span class="hl">Settings</span> in Business Suite.
            <figure class="shot">
              <span class="tag">Step 5.4 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image16.png') }}" alt="Business Suite Settings" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 5.4 —</b> click <b>Settings</b> in Business Suite.</span></figcaption>
            </figure>
          </li>
          <li data-step="5">If the account has no full Page access, click <span class="hl">Manage</span>.
            <figure class="shot">
              <span class="tag">Step 5.5 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image17.png') }}" alt="Click Manage for page access" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 5.5 —</b> click <b>Manage</b> to adjust access.</span></figcaption>
            </figure>
          </li>
          <li data-step="6">Add yourself to the Page with the required role.
            <figure class="shot">
              <span class="tag">Step 5.6 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image18.png') }}" alt="Add people to the page" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 5.6 —</b> add yourself to the Page with the right role.</span></figcaption>
            </figure>
          </li>
        </ol>
        <div class="note warn"><b>Why it matters:</b> a token generated without full Page access returns <span class="hl">permission errors</span> and cannot read the linked Instagram business account.</div>
        <div class="tour-nav">
          <a href="#stop4" class="prev">Stop 4</a>
          <a href="#stop6" class="next">Stop 6 · Create Meta App</a>
        </div>
      </section>

      <!-- ======= Stop 6 ======= -->
      <section class="stop" id="stop6">
        <div class="kicker"><span class="n">06</span> Meta for Developers</div>
        <h2>Create a Meta Developer App</h2>
        <p class="lead">Graph API calls must run inside an app. Create the app at the Facebook Developer portal (<a class="url" href="https://developers.facebook.com/" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M21 3h-7v2h3.59L9.2 13.4l1.41 1.4L19 6.41V10h2V3zM5 5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6h-2v6H5V7h6V5H5z"/></svg>developers.facebook.com</a>), then add the Instagram and Facebook products.</p>
        <ol class="steps">
          <li data-step="1">Go to the <span class="hl">Graph API Explorer</span>: <a class="url" href="https://developers.facebook.com/tools/explorer" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M21 3h-7v2h3.59L9.2 13.4l1.41 1.4L19 6.41V10h2V3zM5 5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6h-2v6H5V7h6V5H5z"/></svg>developers.facebook.com/tools/explorer</a>.
            <figure class="shot">
              <span class="tag">Step 6.1 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image19.png') }}" alt="Graph API Explorer page" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 6.1 —</b> the Graph API Explorer screen.</span></figcaption>
            </figure>
          </li>
          <li data-step="2">Log in with your Facebook account.
            <figure class="shot">
              <span class="tag">Step 6.2 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image20.png') }}" alt="Logging in with Facebook" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 6.2 —</b> log in to Meta for Developers.</span></figcaption>
            </figure>
          </li>
          <li data-step="3">No app yet? Click <span class="hl">Create App</span>.
            <figure class="shot">
              <span class="tag">Step 6.3 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image21.png') }}" alt="Create App button" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 6.3 —</b> click <b>Create App</b> to start.</span></figcaption>
            </figure>
          </li>
          <li data-step="4">Select the app type for your integration.
            <figure class="shot">
              <span class="tag">Step 6.4 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image22.png') }}" alt="Selecting an app type" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 6.4 —</b> choose the app type.</span></figcaption>
            </figure>
          </li>
          <li data-step="5">Fill in the app setup details.
            <figure class="shot">
              <span class="tag">Step 6.5 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image23.png') }}" alt="App setup details form" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 6.5 —</b> fill in the app setup details.</span></figcaption>
            </figure>
          </li>
          <li data-step="6">Your app is created and ready to configure.
            <figure class="shot">
              <span class="tag">Step 6.6 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image24.png') }}" alt="App created confirmation" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 6.6 —</b> the app is created and ready to configure.</span></figcaption>
            </figure>
          </li>
          <li data-step="7">The app dashboard opens automatically.
            <figure class="shot">
              <span class="tag">Step 6.7 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image25.png') }}" alt="App dashboard" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 6.7 —</b> the app dashboard opens automatically.</span></figcaption>
            </figure>
          </li>
          <li data-step="8">Add the <span class="hl">Instagram</span> product to the app.
            <figure class="shot">
              <span class="tag">Step 6.8 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image26.png') }}" alt="Adding the Instagram product" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 6.8 —</b> locate the Instagram product to add it.</span></figcaption>
            </figure>
          </li>
          <li data-step="9">Click <span class="hl">Set up</span> under <span class="hl">Instagram</span>.
            <figure class="shot">
              <span class="tag">Step 6.9 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image27.png') }}" alt="Instagram set up button" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 6.9 —</b> click <b>Set up</b> next to <b>Instagram</b>.</span></figcaption>
            </figure>
          </li>
          <li data-step="10">Click <span class="hl">Set up</span> next to <span class="hl">Facebook Login</span>.
            <figure class="shot">
              <span class="tag">Step 6.10 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image28.png') }}" alt="Facebook Login set up button" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 6.10 —</b> click <b>Set up</b> next to <b>Facebook Login</b>.</span></figcaption>
            </figure>
          </li>
          <li data-step="11">Click <span class="hl">Save changes</span> — no fields need to be edited.
            <figure class="shot">
              <span class="tag">Step 6.11 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image29.png') }}" alt="Save changes button" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 6.11 —</b> click <b>Save changes</b> without editing anything.</span></figcaption>
            </figure>
          </li>
        </ol>
        <div class="note"><b>No credit card or review needed</b> yet — a development app is enough to generate the tokens.</div>
        <div class="tour-nav">
          <a href="#stop5" class="prev">Stop 5</a>
          <a href="#stop7" class="next">Stop 7 · Get Access Token</a>
        </div>
      </section>

      <!-- ======= Stop 7 ======= -->
      <section class="stop" id="stop7">
        <div class="kicker"><span class="n">07</span> Graph API Explorer</div>
        <h2>Generate Your Access Token</h2>
        <p class="lead">Build a token with the right permissions in the <span class="hl">Graph API Explorer</span> — the token your website will use to publish automatically.</p>
        <ol class="steps">
          <li data-step="1">Search the web for <span class="hl">graph api explorer facebook</span> and open the highlighted developer link: <a class="url" href="https://developers.facebook.com/tools/explorer" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M21 3h-7v2h3.59L9.2 13.4l1.41 1.4L19 6.41V10h2V3zM5 5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6h-2v6H5V7h6V5H5z"/></svg>developers.facebook.com/tools/explorer</a>.
            <figure class="shot">
              <span class="tag">Step 7.1 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image30.png') }}" alt="Search result for Graph API Explorer" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 7.1 —</b> search and open the <b>Graph API Explorer</b> link.</span></figcaption>
            </figure>
          </li>
          <li data-step="2">In the app dropdown, select your created app, then choose <span class="hl">Get App Token</span>.
            <figure class="shot">
              <span class="tag">Step 7.2 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image31.png') }}" alt="Get App Token option" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 7.2 —</b> select <b>Get App Token</b> from the token menu.</span></figcaption>
            </figure>
          </li>
          <li data-step="3">Click <span class="hl">Generate Access Token</span> and set up the option if prompted.
            <figure class="shot">
              <span class="tag">Step 7.3 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image32.png') }}" alt="Generate Access Token" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 7.3 —</b> click <b>Generate Access Token</b>.</span></figcaption>
            </figure>
          </li>
          <li data-step="4">Switch back to <span class="hl">User Access Token</span>.
            <figure class="shot">
              <span class="tag">Step 7.4 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image33.png') }}" alt="User Access Token selection" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 7.4 —</b> switch back to <b>User Access Token</b>.</span></figcaption>
            </figure>
          </li>
          <li data-step="5">Add each permission below — one by one — from the list on the left.
            <figure class="shot">
              <span class="tag">Step 7.5 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image34.png') }}" alt="Permissions list in Graph API Explorer" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 7.5 —</b> add permissions one by one from the left list.</span></figcaption>
            </figure>
          </li>
        </ol>
        <h3 class="sub">Permissions to select</h3>
        <ul class="perms">
          <li>pages_show_list</li>
          <li>business_management</li>
          <li>instagram_basic</li>
          <li>instagram_manage_comments</li>
          <li>instagram_manage_insights</li>
          <li>instagram_content_publish</li>
          <li>instagram_manage_messages</li>
          <li>pages_read_engagement</li>
          <li>pages_manage_metadata</li>
          <li>pages_read_user_content</li>
          <li>pages_manage_posts</li>
          <li>instagram_shopping_tag_products</li>
          <li>instagram_branded_content_brand</li>
          <li>instagram_branded_content_creator</li>
          <li>instagram_branded_content_ads_brand</li>
          <li>instagram_manage_events</li>
          <li>instagram_manage_upcoming_events</li>
          <li>instagram_manage_contents</li>
          <li class="muted">instagram_content_publish — duplicate in source, select once</li>
        </ul>
        <ol class="steps">
          <li data-step="6">Once every permission above is added, click <span class="hl">Generate Access Token</span> again. This saves and applies all the permissions you selected — without this, the permissions aren’t stored in the token.
            <div class="note ok" style="margin:16px 0 6px"><b>Save check:</b> after re-generating, the token should now list e.g. <code>pages_manage_posts</code> and <code>instagram_content_publish</code> — that means the permissions were saved and will be active for the API calls in Stop 8.</div>
          </li>
        </ol>
        <div class="note ok"><b>Note:</b> <code>instagram_content_publish</code> appears twice in the source material — selecting it once is enough.</div>
        <div class="tour-nav">
          <a href="#stop6" class="prev">Stop 6</a>
          <a href="#stop8" class="next">Stop 8 · Test &amp; Find IG ID</a>
        </div>
      </section>

      <!-- ======= Stop 8 ======= -->
      <section class="stop" id="stop8">
        <div class="kicker"><span class="n">08</span> Verify It Works</div>
        <h2>Test the Token &amp; Find the Instagram Business ID</h2>
        <p class="lead">Two quick API calls confirm the token and give you the last two values you need — run them in the <span class="hl">Graph API Explorer</span> (<a class="url" href="https://developers.facebook.com/tools/explorer" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M21 3h-7v2h3.59L9.2 13.4l1.41 1.4L19 6.41V10h2V3zM5 5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6h-2v6H5V7h6V5H5z"/></svg>developers.facebook.com/tools/explorer</a>).</p>
        <h3 class="sub">1 · Check the token works</h3>
        <ol class="steps">
          <li data-step="a">In the Explorer, enter <code>me/accounts</code> and press <span class="hl">Submit</span> — you’ll see the <span class="hl">data response</span>.
            <figure class="shot">
              <span class="tag">Step 8a · Screenshot</span>
              <img src="{{ asset('assets/app_images/image35.png') }}" alt="me/accounts response" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 8a —</b> <code>me/accounts</code> returns your Pages with their <b>Page IDs</b>. If <b>Submit</b> is disabled, click <b>Generate Access Token</b> again and repeat.</span></figcaption>
            </figure>
          </li>
        </ol>
        <h3 class="sub">2 · Get the linked Instagram business account ID</h3>
        <ol class="steps">
          <li data-step="a">Build the query using the <span class="hl">Facebook Page ID</span> you already found: <code>GET /{page_id}?fields=instagram_business_account</code>.
            <figure class="shot">
              <span class="tag">Step 8b · Screenshot</span>
              <img src="{{ asset('assets/app_images/image36.png') }}" alt="Fields query for instagram_business_account" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 8b —</b> for the example Page ID this becomes <code>938324292698372?fields=instagram_business_account</code>.</span></figcaption>
            </figure>
          </li>
          <li data-step="b">You’ll get a response like this.
            <figure class="shot">
              <span class="tag">Step 8c · Screenshot</span>
              <img src="{{ asset('assets/app_images/image37.png') }}" alt="API response with instagram_business_account" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 8c —</b> the response includes the <code>instagram_business_account</code> ID and username.</span></figcaption>
            </figure>
          </li>
        </ol>
        <pre><span class="c"># Example request — swap in your own Page ID</span>
GET /<span class="u">938324292698372</span>?fields=<span class="s">instagram_business_account</span></pre>
        <div class="note ok"><b>Success:</b> the response contains an <code>instagram_business_account</code> object with the <b>Instagram Business Account ID</b> and the <b>username</b>.</div>
        <div class="tour-nav">
          <a href="#stop7" class="prev">Stop 7</a>
          <a href="#stop9" class="next">Stop 9 · Collect Config Values</a>
        </div>
      </section>

      <!-- ======= Stop 9 ======= -->
      <section class="stop" id="stop9">
        <div class="kicker"><span class="n">09</span> Final Stop</div>
        <h2>Verify Permissions &amp; Collect the Config Values</h2>
        <h3 class="sub">Verify the permissions are applied</h3>
        <ol class="steps">
          <li data-step="1">Run <code>me/permissions</code> in the Explorer to verify the permissions you selected.
            <figure class="shot">
              <span class="tag">Step 9.1 · Screenshot</span>
              <img src="{{ asset('assets/app_images/image38.png') }}" alt="me/permissions verification" onclick="openLb(this)">
              <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>Step 9.1 —</b> <code>me/permissions</code> lists each permission and its status.</span></figcaption>
            </figure>
          </li>
          <li data-step="2">Confirm every permission shows <span class="hl">status: granted</span>.</li>
        </ol>
        <h3 class="sub">Final values your website needs</h3>
        <p class="lead" style="margin-top:0">These values go into your TattooMe settings. The App ID &amp; Secret are found at <a class="url" href="https://developers.facebook.com/apps/" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M21 3h-7v2h3.59L9.2 13.4l1.41 1.4L19 6.41V10h2V3zM5 5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6h-2v6H5V7h6V5H5z"/></svg>developers.facebook.com/apps</a> → your app → <span class="hl">App Settings → Basic</span>.</p>
        <div class="table-wrap">
          <table class="kv">
            <thead><tr><th>Config value</th><th>Where to get it</th></tr></thead>
            <tbody>
              <tr><td><code>FACEBOOK APP ID</code></td><td><a href="https://developers.facebook.com" target="_blank" rel="noopener">Meta for Developers</a> → your app → <b>App Settings → Basic</b> → copy <b>App ID</b>.</td></tr>
              <tr><td><code>FACEBOOK APP SECRET</code></td><td>Same page (<b>App Settings → Basic</b>) → <b>App Secret</b> → click <b>Show</b> and confirm if asked.</td></tr>
              <tr><td><code>FACEBOOK PAGE ID</code></td><td>Facebook Page URL <code>asset_id</code>, or <b>Meta Business Suite</b> (Stop 4).</td></tr>
              <tr><td><code>FACEBOOK PAGE NAME</code></td><td>Your Page’s public name — the Page where the token was generated.</td></tr>
              <tr><td><code>INSTAGRAM BUSINESS ACCOUNT ID</code></td><td>From the <code>?fields=instagram_business_account</code> response (Stop 8).</td></tr>
              <tr><td><code>INSTAGRAM USERNAME</code></td><td>From the same API response, or the Instagram app profile.</td></tr>
              <tr><td><code>ACCESS TOKEN</code></td><td>Generated in the Graph API Explorer (Stop 7) — copy the long token.</td></tr>
            </tbody>
          </table>
        </div>
        <div class="url-row">
          <span class="lbl">Direct links</span>
          <a class="url" href="https://developers.facebook.com/apps/" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M21 3h-7v2h3.59L9.2 13.4l1.41 1.4L19 6.41V10h2V3zM5 5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6h-2v6H5V7h6V5H5z"/></svg>My Meta Apps</a>
          <a class="url" href="https://developers.facebook.com/tools/explorer" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M21 3h-7v2h3.59L9.2 13.4l1.41 1.4L19 6.41V10h2V3zM5 5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6h-2v6H5V7h6V5H5z"/></svg>Graph API Explorer</a>
          <a class="url" href="https://business.facebook.com/" target="_blank" rel="noopener"><svg viewBox="0 0 24 24"><path d="M21 3h-7v2h3.59L9.2 13.4l1.41 1.4L19 6.41V10h2V3zM5 5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-6h-2v6H5V7h6V5H5z"/></svg>Meta Business Suite</a>
        </div>
        <div class="kv-shots">
          <figure class="shot">
            <span class="tag">Config · App ID</span>
            <img src="{{ asset('assets/app_images/image39.png') }}" alt="App ID in App Settings" onclick="openLb(this)">
            <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>FACEBOOK APP ID</b><span class="ph">Paste your App ID here</span><span class="cap-line">Found in <span class="hl">App Settings → Basic</span></span></span></figcaption>
          </figure>
          <figure class="shot">
            <span class="tag">Config · App Secret</span>
            <img src="{{ asset('assets/app_images/image40.png') }}" alt="App Secret in App Settings" onclick="openLb(this)">
            <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>FACEBOOK APP SECRET</b><span class="ph">Paste your App Secret here</span><span class="cap-line">Click <span class="hl">Show</span> to reveal it</span></span></figcaption>
          </figure>
          <figure class="shot">
            <span class="tag">Config · Access Token</span>
            <img src="{{ asset('assets/app_images/image41.png') }}" alt="Access token box" onclick="openLb(this)">
            <figcaption><svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg><span><b>ACCESS TOKEN</b><span class="ph">Paste your Access Token here</span><span class="cap-line">The token box in Graph API Explorer</span></span></figcaption>
          </figure>
        </div>
        <div class="note warn"><b>Keep it secure:</b> the App Secret and Access Token grant <span class="hl">full control</span> of the business account. Store them in a secret manager and never commit them to a public repository.</div>
        <div class="tour-nav">
          <a href="#stop8" class="prev">Stop 8</a>
          <a href="#launch" class="done"><svg viewBox="0 0 24 24"><path d="M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.59 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2z"/></svg>Tour complete — Start Publishing</a>
        </div>
      </section>

      <!-- ======= Launch ======= -->
      <section class="stop launch" id="launch">
        <div class="launch-card">
          <span class="tag">You're all set</span>
          <h2 style="color: white !important;">Your studio can now auto-publish artwork</h2>
          <p>Paste these values into your TattooMe software settings. From now on, artwork you publish on the site appears automatically on your Instagram and Facebook Page.</p>
          <div class="cta">
            <a href="#top" class="btn btn-outline">Restart the tour</a>
            <a href="https://www.instagram.com/tattoome_app/" target="_blank" rel="noopener" class="btn btn-primary">Follow @tattoome_app</a>
          </div>
        </div>
      </section>

    </article>
  </main>
</div>



<!-- ============ Lightbox ============ -->
<div class="lb" id="lb" onclick="closeLb()"><img id="lbImg" src="" alt=""></div>

<!-- ============ Scripts ============ -->
<script>
  var lb=document.getElementById('lb');
  var lbImg=document.getElementById('lbImg');
  function openLb(img){ lbImg.src=img.getAttribute('src'); lb.classList.add('show'); document.body.style.overflow='hidden'; }
  function closeLb(){ lb.classList.remove('show'); document.body.style.overflow=''; }
  document.addEventListener('keydown',function(e){ if(e.key==='Escape') closeLb(); });

  var sitenav=document.getElementById('sitenav');
  var burger=document.getElementById('burger');
  var mm=document.getElementById('mm');
  var stops=[].slice.call(document.querySelectorAll('section.stop:not(.launch)'));
  var tocLinks=[].slice.call(document.querySelectorAll('nav.toc a'));
  var curStop=document.getElementById('curStop');
  var prgFill=document.getElementById('prgFill');

     if(burger){
     burger.addEventListener('click', function(){ mm.classList.toggle('open'); });
     }
     if(mm){
     mm.querySelectorAll('a').forEach(function(a){
     a.addEventListener('click', function(){ mm.classList.remove('open'); });
     });
     }

  function onScroll(){
    if(sitenav){ sitenav.classList.toggle('scrolled', window.scrollY > 10); }
    var active = 0;
     for(var i=0; i<stops.length; i++){
     var rect = stops[i].getBoundingClientRect();
     if(rect.top <= 120) active = i;
     }
    var max=stops.length-1;
    if(window.innerHeight+window.scrollY>=document.body.scrollHeight-80) active=max;
    prgFill.style.width=Math.round(active/max*100)+'%';
    curStop.textContent=Math.min(active+1,stops.length);
    tocLinks.forEach(function(a,i){ a.classList.toggle('active', i===active); });
  }
  window.addEventListener('scroll',onScroll,{passive:true});
  onScroll();
</script>
</body>
</html>
@endsection