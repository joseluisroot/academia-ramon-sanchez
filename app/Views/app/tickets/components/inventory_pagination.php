<?php
$first=$totalRows?($page-1)*$perPage+1:0;
$last=$totalRows?min($page*$perPage,$totalRows):0;
$link=static fn(int $n)=>$url.'?'.http_build_query(['page'=>$n,'per_page'=>$perPage,'serial'=>is_string($serial)?$serial:'','status'=>is_string($status)?$status:'']).'#ars-inventory';
$numbers=array_unique(array_merge([1,$pages],range(max(1,$page-2),min($pages,$page+2))));
sort($numbers);
?>
<div class="ars-inventory-footer">
<p class="ars-table-info" role="status">Mostrando <?= $first ?>–<?= $last ?> de <?= esc(number_format($totalRows)) ?> tarjetas · Página <?= $page ?> de <?= $pages ?></p>
<?php if($pages>1): ?><nav class="ars-pagination ars-server-pagination" aria-label="Paginación del inventario">
<?php if($page>1): ?><a class="ars-page-button" href="<?= esc($link($page-1),'attr') ?>" rel="prev">Anterior</a><?php else: ?><span class="ars-page-button is-disabled" aria-disabled="true">Anterior</span><?php endif ?>
<?php $previous=0;foreach($numbers as $n): if($previous&&$n-$previous>1): ?><span class="ars-page-gap" aria-hidden="true">…</span><?php endif ?>
<?php if($n===$page): ?><span class="ars-page-button is-current" aria-current="page"><?= $n ?></span><?php else: ?><a class="ars-page-button" href="<?= esc($link($n),'attr') ?>" aria-label="Página <?= $n ?>"><?= $n ?></a><?php endif ?>
<?php $previous=$n;endforeach ?>
<?php if($page<$pages): ?><a class="ars-page-button" href="<?= esc($link($page+1),'attr') ?>" rel="next">Siguiente</a><?php else: ?><span class="ars-page-button is-disabled" aria-disabled="true">Siguiente</span><?php endif ?>
</nav><?php endif ?></div>
