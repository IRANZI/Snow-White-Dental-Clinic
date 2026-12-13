<div class="container">
  <div class="auth-card" style="max-width:480px">
    <h1>Choose a new password</h1>
    <form method="post" action="<?= url('auth/reset/' . e($token)) ?>">
      <?= csrf_field() ?>
      <div class="form-group"><label for="n-pass">New password (at least 8 characters)</label><input id="n-pass" type="password" name="password" class="form-control form-control-lg" required minlength="8" autocomplete="new-password"></div>
      <div class="form-group"><label for="n-pass2">Confirm new password</label><input id="n-pass2" type="password" name="password_confirm" class="form-control form-control-lg" required autocomplete="new-password"></div>
      <button class="btn btn-primary btn-lg btn-block">Save password</button>
    </form>
  </div>
</div>
