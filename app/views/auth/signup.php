<div class="container">
  <div class="auth-card" style="max-width:760px">
    <div class="text-center mb-3"><img src="<?= asset('uploads/avatars/logo.png') ?>" alt="<?= e(clinic_name()) ?>" style="height:70px"></div>
    <h1>Sign Up</h1>
    <p class="text-center text-muted">Create your patient account to request appointments and follow your care.
      Already registered? <a href="<?= url('auth/signin') ?>">Sign in here</a>.</p>
    <form method="post" action="<?= url('auth/signup') ?>" novalidate>
      <?= csrf_field() ?>
      <h3 class="mt-3">Your details</h3>
      <div class="form-row">
        <div class="form-group col-md-6"><label for="f-name">Full name *</label><input id="f-name" name="user_names" class="form-control" required value="<?= e(old('user_names')) ?>"></div>
        <div class="form-group col-md-6"><label for="f-email">Email *</label><input id="f-email" type="email" name="user_email" class="form-control" required value="<?= e(old('user_email')) ?>"></div>
        <div class="form-group col-md-6"><label for="f-phone">Phone *</label><input id="f-phone" name="user_phone" class="form-control" required placeholder="07..." value="<?= e(old('user_phone')) ?>"></div>
        <div class="form-group col-md-3"><label for="f-dob">Date of birth</label><input id="f-dob" type="date" name="date_of_birth" class="form-control" max="<?= date('Y-m-d') ?>" value="<?= e(old('date_of_birth')) ?>"></div>
        <div class="form-group col-md-3"><label for="f-gender">Gender</label>
          <select id="f-gender" name="gender" class="form-control">
            <option value="">-</option>
            <?php foreach (['female' => 'Female', 'male' => 'Male', 'other' => 'Other'] as $k => $v): ?><option value="<?= $k ?>"<?= selected(old('gender'), $k) ?>><?= $v ?></option><?php endforeach; ?>
          </select></div>
        <div class="form-group col-md-8"><label for="f-address">Address</label><input id="f-address" name="address" class="form-control" value="<?= e(old('address')) ?>"></div>
        <div class="form-group col-md-4"><label for="f-city">City</label><input id="f-city" name="city" class="form-control" value="<?= e(old('city', 'Kigali')) ?>"></div>
        <div class="form-group col-md-6"><label for="f-pass">Password * (at least 8 characters)</label><input id="f-pass" type="password" name="password" class="form-control" required minlength="8" autocomplete="new-password"></div>
        <div class="form-group col-md-6"><label for="f-pass2">Confirm password *</label><input id="f-pass2" type="password" name="password_confirm" class="form-control" required autocomplete="new-password"></div>
      </div>

      <h3 class="mt-2">Emergency contact <small class="text-muted">(optional)</small></h3>
      <div class="form-row">
        <div class="form-group col-md-6"><label for="f-ename">Name</label><input id="f-ename" name="emergency_name" class="form-control" value="<?= e(old('emergency_name')) ?>"></div>
        <div class="form-group col-md-6"><label for="f-ephone">Phone</label><input id="f-ephone" name="emergency_phone" class="form-control" value="<?= e(old('emergency_phone')) ?>"></div>
      </div>

      <h3 class="mt-2">Health information <small class="text-muted">(optional, you can complete it later)</small></h3>
      <div class="form-row">
        <div class="form-group col-md-6"><label for="f-cond">Known medical conditions</label><textarea id="f-cond" name="medical_conditions" rows="2" class="form-control"><?= e(old('medical_conditions')) ?></textarea></div>
        <div class="form-group col-md-6"><label for="f-allergy">Allergies</label><textarea id="f-allergy" name="allergies" rows="2" class="form-control"><?= e(old('allergies')) ?></textarea></div>
      </div>

      <div class="d-flex my-3">
        <input type="checkbox" id="f-consent" name="consent" value="1" class="mt-1 mr-2" style="width:18px;height:18px;flex:none" required<?= checked(old('consent')) ?>>
        <label for="f-consent">
          I agree that <?= e(clinic_name()) ?> stores and uses my personal and health information to provide my dental care, in line with Rwanda's personal data protection law (Law No. 058/2021). I can ask to see or correct my data at any time. *
        </label>
      </div>
      <button class="btn btn-primary btn-lg btn-block">Create my account</button>
    </form>
  </div>
</div>
