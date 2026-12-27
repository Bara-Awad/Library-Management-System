<?php $title = 'Borrow Book'; ?>
<h1>Borrow a Book</h1>
<div class="card"><form method="post" action="/borrow" id="borrow-form">
  <div class="row2">
    <?php if ($session['role'] === 'librarian'): ?>
    <div><label for="member_id">Member ID</label><input id="member_id" name="member_id" inputmode="numeric"></div>
    <?php else: ?>
    <div><label>Member</label><input value="<?= e($session['user_name']) ?> (ID <?= e((string) $session['member_id']) ?>)" disabled></div>
    <?php endif; ?>
    <div><label for="book_id">Book</label>
      <select id="book_id" name="book_id">
        <?php foreach ($books as $b): ?>
        <option value="<?= e((string) $b->book_id) ?>">#<?= e((string) $b->book_id) ?> - <?= e($b->title) ?> (<?= e($b->author) ?>)</option>
        <?php endforeach; ?>
      </select></div>
  </div>
  <p style="color:#5b6b7c;font-size:13px">Only available books are listed. Loan period: <?= e((string) $loan_days) ?> days.</p>
  <p><button class="btn" type="submit" id="borrow-btn">Borrow</button></p>
</form></div>
