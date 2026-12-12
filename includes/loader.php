<style>
#tfl {
    position: fixed;
    inset: 0;
    z-index: 9999;
    display: none;
    place-items: center;
    background: rgba(233,221,248,.82);
    backdrop-filter: blur(6px)
}

#tfl.on {
    display: grid
}

#tfl .box {
    background: #fff;
    border-radius: 20px;
    padding: 1.8rem 2.4rem;
    text-align: center;
    box-shadow: 0 16px 40px rgba(96,68,119,.25);
    font-family: 'DM Sans',system-ui,sans-serif;
    color: #30243A
}

#tfl .ring {
    width: 54px;
    height: 54px;
    margin: 0 auto 1rem;
    border-radius: 50%;
    border: 5px solid #E9DDF8;
    border-top-color: #604477;
    animation: tflspin .8s linear infinite
}

#tfl .dots span {
    display: inline-block;
    width: 7px;
    height: 7px;
    margin: 0 2px;
    border-radius: 50%;
    background: #B99BD9;
    animation: tflb 1s ease-in-out infinite
}

#tfl .dots span:nth-child(2) {
    animation-delay: .15s
}

#tfl .dots span:nth-child(3) {
    animation-delay: .3s
}

@keyframes tflspin {
    to {
        transform: rotate(360deg)
    }
}

@keyframes tflb {
    50% {
        transform: translateY(-5px);
        opacity: .5
    }
}

@media(prefers-reduced-motion:reduce) {
    #tfl .ring,
    #tfl .dots span {
        animation-duration: 3s
    }
}
</style>
<div id="tfl" role="status" aria-live="polite"><div class="box"><div class="ring"></div><strong id="tfl-msg">Loading</strong><div class="dots mt-2"><span></span><span></span><span></span></div></div></div>
<script>
function showLoader(m){document.getElementById('tfl-msg').textContent=m;document.getElementById('tfl').classList.add('on');}
window.addEventListener('pageshow',()=>document.getElementById('tfl').classList.remove('on'));
document.querySelectorAll('form[data-loader]').forEach(f=>f.addEventListener('submit',e=>{if(f._go)return;e.preventDefault();f._go=true;showLoader(f.dataset.loader);setTimeout(()=>f.submit(),700);}));
document.querySelectorAll('a[href$="logout.php"]').forEach(a=>a.addEventListener('click',e=>{e.preventDefault();showLoader('Logging you out…');setTimeout(()=>location.href=a.href,700);}));
</script>
