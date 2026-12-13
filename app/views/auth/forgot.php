<div class="container">
  <div class="auth-card" style="max-width:480px">
    <h1>Reset your password</h1>
    <p class="text-center text-muted">Enter your email and we will send you a one-time link.</p>
    <form method="post" action="<?= url('auth/forgot') ?>">
      <?= csrf_field() ?>
      <div class="form-group"><label for="r-email">Email</label><input id="r-email" type="email" name="user_email" class="form-control form-control-lg" required></div>
      <button class="btn btn-primary btn-lg btn-block">Send reset link</button>
      <div class="text-center mt-3"><a href="<?= url('auth/signin') ?>">Back to Sign In</a></div>
    </form>
  </div>
</div>
