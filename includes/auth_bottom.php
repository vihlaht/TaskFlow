 </section>
 <aside class="art" aria-hidden="true">
  <h3>Ready for class?</h3><p>Your tasks, deadlines, and feedback are all waiting.</p>
  <svg viewBox="0 0 360 290" xmlns="http://www.w3.org/2000/svg">
   <ellipse cx="185" cy="268" rx="150" ry="13" fill="#d2bfe9"/>
   <g transform="rotate(-6 100 200)"><rect x="34" y="104" width="130" height="160" rx="10" fill="#fff"/><rect x="34" y="104" width="130" height="24" rx="10" fill="#B99BD9"/>
    <g fill="none" stroke="#604477" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M52 150l6 6 11-12"/><path d="M52 182l6 6 11-12"/><path d="M52 214l6 6 11-12"/></g>
    <g stroke="#d9cbe9" stroke-width="5" stroke-linecap="round"><path d="M84 150h60M84 182h50M84 214h40"/></g></g>
   <rect x="170" y="230" width="160" height="36" rx="7" fill="#604477"/><rect x="180" y="238" width="130" height="5" rx="2" fill="#8a6aa8"/>
   <rect x="184" y="194" width="136" height="36" rx="7" fill="#B99BD9"/><rect x="194" y="202" width="100" height="5" rx="2" fill="#d5bff0"/>
   <rect x="176" y="158" width="146" height="36" rx="7" fill="#8a6aa8"/><rect x="186" y="166" width="110" height="5" rx="2" fill="#b99bd9"/>
   <path d="M208 120v22c0 12 90 12 90 0v-22z" fill="#4a3360"/>
   <polygon points="253,76 335,106 253,136 171,106" fill="#30243A"/>
   <path d="M253 106l82 0v38" stroke="#f2c14e" stroke-width="3" fill="none" stroke-linecap="round"/><circle cx="335" cy="148" r="6" fill="#f2c14e"/>
   <g transform="rotate(24 150 210)"><rect x="143" y="120" width="16" height="104" rx="3" fill="#f2c14e"/><rect x="143" y="120" width="16" height="14" rx="3" fill="#e08fb4"/><polygon points="143,224 159,224 151,246" fill="#f3d9b1"/><polygon points="147,236 155,236 151,246" fill="#30243A"/></g>
  </svg>
  <div><span class="chip"><i class="fa fa-circle-check"></i> Report accepted</span><span class="chip"><i class="fa fa-clock"></i> Quiz due Friday</span></div>
 </aside>
</div></div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<?php
if(!empty($_SESSION['flash'])): [$t,$m]=$_SESSION['flash'];
unset($_SESSION['flash']);
?><script>Swal.fire({icon:'<?= e($t) ?>',text:'<?= e(addslashes($m)) ?>',confirmButtonColor:'#604477'});</script><?php endif; ?>
<?php include __DIR__.'/loader.php'; ?></body></html>
