<?php use App\Models\Timetable; ?>
<div class="page-head">
  <div>
    <h1><?= e(__('tt.setup')) ?></h1>
    <p><?= e(__('tt.setup_help')) ?></p>
  </div>
</div>
<?php App\Core\View::partial('tt_tabs'); ?>
<form method="post" action="<?= e(url('/timetable/setup')) ?>" class="panel">
  <?= csrf_field() ?>
  <fieldset class="mb-3">
    <legend class="h6"><?= e(__('tt.school_days')) ?></legend>
    <div class="d-flex flex-wrap gap-3">
      <?php for ($d = 1; $d <= 7; $d++): ?>
        <label class="form-check"><input class="form-check-input" type="checkbox" name="days[]" value="<?= $d ?>"<?= in_array($d, $days, true) ? ' checked' : '' ?>> <span class="form-check-label"><?= e(Timetable::dayName($d)) ?></span></label>
      <?php endfor; ?>
    </div>
  </fieldset>
  <fieldset>
    <legend class="h6"><?= e(__('tt.periods')) ?></legend>
    <p class="small text-body-secondary"><?= e(__('tt.periods_help', ['n' => Timetable::MAX_PERIODS])) ?></p>
    <div class="tt-periods">
      <?php for ($n = 1; $n <= Timetable::MAX_PERIODS; $n++): $p = $periods[$n] ?? null; ?>
        <div class="tt-period-row">
          <span class="fw-semibold"><?= e(__('tt.period_n', ['n' => $n])) ?></span>
          <input class="form-control" type="time" name="start[]" value="<?= e($p['start'] ?? '') ?>" aria-label="<?= e(__('tt.start')) ?> <?= $n ?>">
          <span>–</span>
          <input class="form-control" type="time" name="end[]" value="<?= e($p['end'] ?? '') ?>" aria-label="<?= e(__('tt.end')) ?> <?= $n ?>">
        </div>
      <?php endfor; ?>
    </div>
  </fieldset>
  <div class="alert alert-warning small mt-3 mb-3"><?= e(__('tt.setup_warning')) ?></div>
  <button class="btn btn-primary"><i class="bi bi-check-lg"></i> <?= e(__('enregistrer')) ?></button>
</form>
