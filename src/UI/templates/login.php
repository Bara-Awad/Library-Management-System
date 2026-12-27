<?php $title = 'Login'; ?>
<div class="login card">
  <h1>Sign in</h1>
  <form method="post" action="/login" id="librarian-form">
    <input type="hidden" name="login_type" value="librarian">
    <label for="username">Librarian username</label>
    <input id="username" name="username" autocomplete="username">
    <label for="password">Password</label>
    <input id="password" name="password" type="password" autocomplete="current-password">
    <p><button class="btn" type="submit" id="librarian-login">Login as Librarian</button></p>
  </form>
  <div class="sep"></div>
  <form method="post" action="/login" id="member-form">
    <input type="hidden" name="login_type" value="member">
    <label for="member_id">Or enter your Member ID</label>
    <input id="member_id" name="member_id" inputmode="numeric">
    <p><button class="btn sec" type="submit" id="member-login">Continue as Member</button></p>
  </form>
</div>
