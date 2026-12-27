<?php $title = 'Main Menu'; ?>
<h1>Main Menu</h1>
<p id="welcome">Welcome, <?= e($session['user_name']) ?> (<?= e(ucfirst($session['role'])) ?>)</p>
<div class="tiles">
  <a class="tile" href="/borrow">Borrow a Book<span>Record a new borrowing operation</span></a>
</div>
