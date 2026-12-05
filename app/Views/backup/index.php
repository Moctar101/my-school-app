<div class="page-head">
  <div>
    <h1>النسخة الاحتياطية</h1>
    <p>ملف واحد فيه كل بيانات مدرستك: التلاميذ والتسجيلات والدرجات والغياب والدفعات والمصاريف والرواتب والموظفون والحسابات والإعدادات<?= $zip ? '، مع صور التلاميذ والشعار' : '' ?>.</p>
  </div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <section class="panel">
      <h2 class="h6"><i class="bi bi-cloud-download"></i> تنزيل نسخة الآن</h2>
      <p class="small text-muted">احفظ الملف في مكان آمن (هاتفك أو Google Drive) مرة كل أسبوع على الأقل. الملف يحتوي بيانات شخصية للتلاميذ وأوليائهم وبصمات كلمات المرور: لا ترسله لأحد.</p>
      <a class="btn btn-primary" href="<?= e(url('/backup/download')) ?>"><i class="bi bi-download"></i> تنزيل النسخة (<?= $zip ? 'ZIP' : 'JSON.GZ' ?>)</a>
      <p class="small text-muted mt-3 mb-0"><i class="bi bi-info-circle"></i> الاسترجاع يتم عبر إدارة المنصة فقط: أرسل الملف إليها عند الحاجة، فتعيد مدرستك إلى حالة النسخة دون أن تمس أي مدرسة أخرى.</p>
    </section>
  </div>
  <div class="col-lg-5">
    <section class="panel">
      <h2 class="h6">محتوى النسخة</h2>
      <ul class="list-unstyled small mb-0 backup-counts">
        <?php foreach ($labels as $t => $label): $n = $counts[$t] ?? 0; ?>
          <li><span><?= e($label) ?></span><b class="num"><?= num($n) ?></b></li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>
</div>
