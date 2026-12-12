<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title><?= e($pageTitle) ?> | TaskFlow</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Fraunces:opsz,wght@9..144,600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
<style>
:root {
    --lav: #E9DDF8;
    --mp: #B99BD9;
    --dp: #604477;
    --bg: #FCFAFF;
    --tx: #30243A;
    --ink2: #6f6179
}

body {
    margin: 0;
    font-family: 'DM Sans',system-ui,sans-serif;
    color: var(--tx);
    background: linear-gradient(135deg,#E9DDF8 0%,#d3bdee 55%,#f1d6ea 100%);
    min-height: 100vh
}

.wrap {
    min-height: 100vh;
    display: grid;
    place-items: center;
    padding: 1.5rem
}

.shell {
    width: min(1020px,100%);
    display: grid;
    grid-template-columns: 1.05fr 1fr;
    background: #fff;
    border-radius: 28px;
    overflow: hidden;
    box-shadow: 0 24px 60px rgba(96,68,119,.25)
}

.formside {
    padding: 2.8rem 3.2rem
}

.logo {
    font-family: 'Fraunces',Georgia,serif;
    font-weight: 600;
    font-size: 1.6rem;
    color: var(--dp);
    margin-bottom: 1.6rem
}

.logo small {
    display: block;
    font: 400 .78rem 'DM Sans';
    color: var(--ink2)
}

.formside h2 {
    font-family: 'Fraunces',Georgia,serif;
    font-weight: 600;
    font-size: 2.3rem;
    margin: 0 0 .2rem
}

.sub {
    color: var(--ink2);
    margin-bottom: 1.4rem
}

.fl {
    font-size: .85rem;
    font-weight: 500;
    margin-bottom: .3rem;
    display: block
}

.shell .form-control,
.shell .form-select {
    background: #f3ecfb;
    border: 2px solid transparent;
    border-radius: 10px;
    padding: .65rem .85rem
}

.shell .form-control:focus,
.shell .form-select:focus {
    background: #fff;
    border-color: var(--mp);
    box-shadow: none
}

.eye {
    background: #f3ecfb;
    border: 0;
    border-radius: 0 10px 10px 0;
    color: var(--dp)
}

.btn-tf {
    background: var(--dp);
    color: #fff;
    border: 0;
    border-radius: 99px;
    font-weight: 700;
    padding: .7rem 1.4rem;
    transition: background .2s
}

.btn-tf:hover {
    background: #4a3360;
    color: #fff
}

a {
    color: var(--dp)
}

.seg {
    display: grid;
    grid-template-columns: repeat(3,1fr);
    gap: .4rem;
    background: var(--lav);
    padding: .3rem;
    border-radius: 99px;
    margin-bottom: 1.3rem
}

.seg.two {
    grid-template-columns: 1fr 1fr
}

.seg label {
    margin: 0
}

.seg input {
    position: absolute;
    opacity: 0
}

.seg span {
    display: block;
    text-align: center;
    padding: .5rem .3rem;
    border-radius: 99px;
    font-size: .86rem;
    cursor: pointer;
    color: var(--dp)
}

.seg input:checked+span {
    background: #fff;
    box-shadow: 0 1px 4px rgba(96,68,119,.25);
    font-weight: 700
}

.seg input:focus-visible+span,
:focus-visible {
    outline: 3px solid var(--mp);
    outline-offset: 2px
}

.art {
    background: var(--lav);
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    padding: 2rem;
    text-align: center;
    border-radius: 0 28px 28px 0
}

.art h3 {
    font-family: 'Fraunces',Georgia,serif;
    font-weight: 600;
    color: var(--dp);
    font-size: 1.7rem;
    margin: 0
}

.art p {
    color: var(--ink2);
    max-width: 28ch;
    margin: .3rem 0 1rem
}

.art svg {
    width: 100%;
    max-width: 380px;
    height: auto
}

.chip {
    display: inline-flex;
    gap: .4rem;
    align-items: center;
    background: #fff;
    color: var(--dp);
    border-radius: 99px;
    padding: .3rem .8rem;
    font-size: .82rem;
    font-weight: 500;
    margin: .15rem;
    box-shadow: 0 2px 6px rgba(96,68,119,.15)
}

@media(max-width:860px) {
    .shell {
        grid-template-columns: 1fr
    }
    .art {
        display: none
    }
    .formside {
        padding: 2rem 1.5rem
    }
}

/* Login and registration visual refresh */
:root {
    --lav: #e8e2ff;
    --mp: #a995e8;
    --dp: #514080;
    --tx: #29253a;
    --ink2: #77738b;
}
body {
    background: radial-gradient(ellipse at 16% 14%, rgba(255,255,255,.84), transparent 27%), radial-gradient(ellipse at 88% 82%, rgba(255,255,255,.72), transparent 25%), linear-gradient(135deg,#e8e2ff 0%,#c9b9f2 52%,#f0d9ec 100%);
}
.wrap { padding: 2rem; }
.shell {
    width: min(1100px,100%);
    min-height: 610px;
    grid-template-columns: 1fr 1.02fr;
    border: 1px solid rgba(255,255,255,.8);
    border-radius: 30px;
    box-shadow: 0 34px 90px rgba(54,39,99,.25), 0 8px 24px rgba(54,39,99,.12), inset 0 1px 0 #fff;
}
.formside {
    padding: clamp(2rem,4vw,3.6rem);
    display: flex;
    flex-direction: column;
    justify-content: center;
    background: linear-gradient(155deg,#fff 0%,#fdfcff 68%,#f8f5ff 100%);
}
.logo { font-size: 1.75rem; letter-spacing: -.04em; margin-bottom: 2rem; }
.logo > i {
    display: inline-grid;
    place-items: center;
    width: 42px;
    height: 42px;
    margin-right: .35rem;
    border-radius: 14px;
    color: #fff;
    background: linear-gradient(145deg,#8873cc,#4d3a7b);
    box-shadow: inset 0 1px 1px rgba(255,255,255,.5), 0 7px 15px rgba(68,50,119,.27);
}
.logo small { margin-top: .2rem; letter-spacing: .01em; }
.formside h2 { font-size: clamp(2rem,3vw,2.55rem); letter-spacing: -.045em; }
.sub { color: #77738b; }
.shell .form-control, .shell .form-select {
    background: #f8f7fc;
    border: 1px solid #e7e3f0;
    border-radius: 12px;
    padding: .75rem .9rem;
    box-shadow: inset 0 2px 4px rgba(49,39,77,.025),0 1px 0 #fff;
    transition: border-color .2s,box-shadow .2s,background .2s;
}
.shell .form-control:focus, .shell .form-select:focus {
    background: #fff;
    border-color: #9281c7;
    box-shadow: 0 0 0 4px rgba(169,149,232,.2);
}
.seg {
    gap: .5rem;
    border-radius: 16px;
    background: #f0edfa;
    padding: .4rem;
    box-shadow: inset 0 2px 5px rgba(53,40,95,.06);
}
.seg span { border-radius: 12px; padding: .65rem .35rem; transition: .2s ease; }
.seg input:checked+span {
    background: linear-gradient(145deg,#fff,#f8f6ff);
    box-shadow: 0 4px 10px rgba(65,49,110,.13),inset 0 1px 0 #fff;
}
.btn-tf {
    background: linear-gradient(145deg,#685494,#49386f);
    border: 1px solid rgba(255,255,255,.18);
    border-radius: 13px;
    padding: .82rem 1.4rem;
    box-shadow: 0 7px 15px rgba(66,49,111,.24),inset 0 1px 0 rgba(255,255,255,.22);
    transition: transform .18s ease,box-shadow .18s ease;
}
.btn-tf:hover { background: linear-gradient(145deg,#7560a1,#514080); transform: translateY(-2px); box-shadow: 0 10px 20px rgba(66,49,111,.29),inset 0 1px 0 rgba(255,255,255,.22); }
.btn-tf:active { transform: translateY(1px); }
.eye { background: #f8f7fc; border: 1px solid #e7e3f0; border-left: 0; }
.art {
    position: relative;
    overflow: hidden;
    background: radial-gradient(circle at 75% 22%,rgba(255,255,255,.8),transparent 33%),linear-gradient(145deg,#ede8ff,#d9d0f6 54%,#c6b7eb);
    border-left: 1px solid rgba(255,255,255,.72);
}
.art:before, .art:after {
    content: "";
    position: absolute;
    border-radius: 50%;
    pointer-events: none;
}
.art:before { width: 260px;height: 260px;right:-100px;top:-100px;background:rgba(255,255,255,.25);box-shadow:0 0 0 25px rgba(255,255,255,.1),0 0 0 52px rgba(255,255,255,.07); }
.art:after { width: 180px;height: 180px;left:-75px;bottom:-90px;background:rgba(106,82,169,.08); }
.art > * { position: relative; z-index: 1; }
.art h3 { font-size: 1.9rem; }
.art svg { filter: drop-shadow(0 16px 12px rgba(64,48,108,.17)); }
.chip { border: 1px solid rgba(255,255,255,.9); box-shadow: 0 7px 16px rgba(66,49,111,.13),inset 0 1px 0 #fff; }
@media(max-width:860px) {
    .shell { width: min(520px,100%); min-height: auto; border-radius: 24px; }
    .formside { padding: 2.2rem 1.7rem; }
}
@media(max-width:480px) {
    .wrap { padding: .8rem; }
    .shell { border-radius: 20px; }
    .formside { padding: 1.7rem 1.2rem; }
    .seg span { font-size: .78rem; }
}
</style></head><body>
<div class="wrap"><div class="shell">
 <section class="formside">
  <div class="logo"><i class="fa-solid fa-check-double"></i> TaskFlow<small>Student Task &amp; Deadline Tracker</small></div>
