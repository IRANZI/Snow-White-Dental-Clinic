<div class="container">
  <div class="auth-card" style="max-width:480px">
    <div class="text-center mb-3"><img src="<?= asset('uploads/avatars/logo.png') ?>" alt="<?= e(clinic_name()) ?>" style="height:80px"></div>
    <h1>Sign In</h1>
    <p class="text-center text-muted">New patient? <a href="<?= url('auth/signup') ?>">Sign up here</a>.</p>
    <form method="post" action="<?= url('auth/signin') ?>">
      <?= csrf_field() ?>
      <div class="form-group"><label for="s-email">Email</label><input id="s-email" type="email" name="user_email" class="form-control form-control-lg" required autofocus value="<?= e(old('user_email')) ?>"></div>
      <div class="form-group"><label for="s-pass">Password</label><input id="s-pass" type="password" name="password" class="form-control form-control-lg" required autocomplete="current-password"></div>
      <button class="btn btn-primary btn-lg btn-block">Sign In</button>
      <div class="text-center mt-3"><a href="<?= url('auth/forgot') ?>">Forgot your password?</a></div>
    </form>
  </div>
</div>
