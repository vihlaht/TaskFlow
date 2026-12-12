</main>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php
if(!empty($_SESSION['flash'])): [$t,$m]=$_SESSION['flash'];
unset($_SESSION['flash']);
?>
<script>Swal.fire({icon:'<?= e($t) ?>',text:'<?= e(addslashes($m)) ?>',confirmButtonColor:'#604477'});</script><?php endif; ?>
<script>document.querySelectorAll('form[data-confirm]').forEach(f=>f.addEventListener('submit',ev=>{ev.preventDefault();Swal.fire({title:f.dataset.confirm,icon:'warning',showCancelButton:true,confirmButtonColor:'#604477'}).then(r=>r.isConfirmed&&f.submit());}));</script>
<?php include __DIR__.'/loader.php'; ?></body></html>
