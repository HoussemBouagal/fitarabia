<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>FitArabia | منصة اللياقة الذكية</title>
  <!-- Bootstrap 5 -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Font Awesome 6 -->
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.1/css/all.min.css">
  <!-- Google Font (Tajawal) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;800;900&display=swap" rel="stylesheet">
  <style>
    /* reset & base */
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }
    body {
      font-family: 'Tajawal', sans-serif;
      background-color: #fafbfc;
      color: #1e293b;
    }
    /* smooth transitions */
    .transition-all {
      transition: all 0.25s ease-in-out;
    }
    /* navbar */
    .navbar {
      backdrop-filter: blur(8px);
      background-color: rgba(15, 23, 42, 0.85) !important;
      border-bottom: 1px solid rgba(255,255,255,0.05);
    }
    .navbar-brand {
      display: flex;
      align-items: center;
      gap: 8px;
      font-weight: 800;
      letter-spacing: -0.5px;
      font-size: 1.8rem;
      background: linear-gradient(135deg, #10b981, #34d399);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
    }
    .navbar-brand img {
      height: 42px;
      width: auto;
      filter: drop-shadow(0 0 6px rgba(16,185,129,0.3));
      -webkit-filter: drop-shadow(0 0 6px rgba(16,185,129,0.3));
    }
    .navbar .nav-link {
      font-weight: 500;
      color: rgba(255,255,255,0.75) !important;
      margin: 0 0.2rem;
      padding: 0.6rem 1rem;
      border-radius: 2rem;
      transition: 0.2s;
    }
    .navbar .nav-link:hover {
      color: #ffffff !important;
      background: rgba(16, 185, 129, 0.15);
    }
    .btn-outline-success-light {
      border: 1px solid #10b981;
      color: #10b981;
      border-radius: 50px;
      padding: 0.5rem 1.8rem;
      font-weight: 600;
      transition: 0.2s;
    }
    .btn-outline-success-light:hover {
      background: #10b981;
      color: #fff;
    }
    .btn-success-glow {
      background: linear-gradient(145deg, #059669, #10b981);
      border: none;
      border-radius: 60px;
      padding: 0.9rem 2.8rem;
      font-weight: 700;
      font-size: 1.2rem;
      box-shadow: 0 8px 30px rgba(16, 185, 129, 0.35);
      transition: 0.3s;
      color: #fff;
    }
    .btn-success-glow:hover {
      transform: translateY(-3px);
      box-shadow: 0 15px 40px rgba(16, 185, 129, 0.45);
      color: #fff;
      background: linear-gradient(145deg, #047857, #059669);
    }
    .btn-outline-hero {
      border: 1.5px solid rgba(255,255,255,0.4);
      color: #f1f5f9;
      border-radius: 60px;
      padding: 0.9rem 2.8rem;
      font-weight: 600;
      backdrop-filter: blur(4px);
      transition: 0.3s;
    }
    .btn-outline-hero:hover {
      background: rgba(255,255,255,0.08);
      border-color: #fff;
      color: #fff;
      transform: translateY(-3px);
    }
    /* hero */
    .hero {
      min-height: 100vh;
      background: linear-gradient(145deg, rgba(2, 15, 29, 0.8) 0%, rgba(2, 15, 29, 0.6) 100%), 
                  url('data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHdpZHRoPSI4MCIgaGVpZ2h0PSI4MCIgdmlld0JveD0iMCAwIDQwIDQwIj48cGF0aCBkPSJNMzYuNyAxMC44Yy0xLjUtMy42LTQuNS02LjUtOC4yLTcuOS0zLjYtMS41LTcuOC0xLjItMTEuMi45LTQuMSAyLjUtNi44IDcuMS02LjUgMTEuOC4zIDQuNyAzLjQgOC43IDcuNiAxMC44IDQuMiAyIDguOSAxLjYgMTIuOC0uOSAzLjgtMi41IDYuMy02LjYgNi4xLTEwLjktLjEtMS40LS40LTIuOC0uOS00LjF6IiBmaWxsPSIjMTBiOTgxIiBvcGFjaXR5PSIwLjA1Ii8+PC9zdmc+');
      background-size: 120px 120px, cover;
      background-position: center, center;
      background-blend-mode: overlay;
      display: flex;
      align-items: center;
      position: relative;
      overflow: hidden;
    }
    .hero::after {
      content: '';
      position: absolute;
      bottom: -20%;
      left: -10%;
      width: 60%;
      height: 60%;
      background: radial-gradient(circle, rgba(16,185,129,0.08) 0%, transparent 70%);
      border-radius: 50%;
      pointer-events: none;
    }
    .hero .container {
      position: relative;
      z-index: 2;
    }
    .hero h1 {
      font-size: 4.5rem;
      font-weight: 900;
      letter-spacing: -1px;
      background: linear-gradient(to left, #f8fafc, #cbd5e1);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      text-shadow: 0 0 40px rgba(16,185,129,0.15);
    }
    .hero .lead {
      font-size: 1.35rem;
      font-weight: 400;
      color: #e2e8f0;
      max-width: 700px;
      margin-left: auto;
      margin-right: auto;
      line-height: 1.9;
    }
    /* cards */
    .feature-card {
      background: #ffffff;
      border-radius: 32px;
      padding: 2rem 1.5rem;
      box-shadow: 0 20px 40px -12px rgba(0,0,0,0.08);
      border: 1px solid rgba(226, 232, 240, 0.5);
      transition: all 0.3s ease;
      height: 100%;
      backdrop-filter: blur(2px);
    }
    .feature-card:hover {
      transform: translateY(-12px);
      box-shadow: 0 30px 60px -15px rgba(16, 185, 129, 0.18);
      border-color: #a7f3d0;
    }
    .feature-card i {
      display: inline-block;
      background: rgba(16, 185, 129, 0.08);
      padding: 1.1rem;
      border-radius: 28px;
      font-size: 2.8rem;
      width: 5.5rem;
      height: 5.5rem;
      line-height: 3.4rem;
      text-align: center;
      margin-bottom: 1rem;
      transition: 0.2s;
    }
    .feature-card:hover i {
      background: #10b981;
      color: white !important;
    }
    /* ai section */
    .ai-section {
      background: linear-gradient(145deg, #0f172a, #1e293b);
      border-radius: 60px 60px 0 0;
      margin-top: 3rem;
      padding: 4rem 0;
    }
    .ai-section h2 {
      font-size: 2.8rem;
      font-weight: 800;
    }
    .ai-section p {
      color: #cbd5e1;
      font-size: 1.15rem;
      line-height: 1.8;
    }
    .ai-img-placeholder {
      background: rgba(255,255,255,0.03);
      border-radius: 40px;
      padding: 2rem 1rem;
      border: 1px dashed rgba(16,185,129,0.3);
      backdrop-filter: blur(4px);
    }
    /* stats */
    .stats {
      background: #0b1324;
      padding: 4rem 0;
      border-top: 1px solid rgba(255,255,255,0.03);
      border-bottom: 1px solid rgba(255,255,255,0.03);
    }
    .stats h1 {
      font-size: 3.8rem;
      font-weight: 900;
      background: linear-gradient(135deg, #34d399, #10b981);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      letter-spacing: -1px;
    }
    .stats p {
      color: #94a3b8;
      font-weight: 500;
      text-transform: uppercase;
      letter-spacing: 1px;
      font-size: 0.9rem;
    }
    /* pricing */
    .pricing-card {
      border-radius: 48px;
      padding: 2rem 1.2rem;
      background: #ffffff;
      border: 1px solid #e9edf2;
      transition: 0.3s;
      height: 100%;
    }
    .pricing-card:hover {
      transform: scale(1.02);
      border-color: #10b981;
      box-shadow: 0 25px 50px -12px rgba(16,185,129,0.25);
    }
    .pricing-card .price {
      font-size: 3.2rem;
      font-weight: 900;
      color: #0f172a;
      letter-spacing: -1px;
    }
    .pricing-card ul li {
      padding: 0.5rem 0;
      border-bottom: 1px solid #f1f5f9;
      font-weight: 500;
      color: #334155;
    }
    .pricing-card ul li:last-child {
      border-bottom: 0;
    }
    .badge-premium {
      background: #10b981;
      color: white;
      padding: 0.4rem 1.6rem;
      border-radius: 60px;
      font-weight: 600;
      font-size: 0.8rem;
      letter-spacing: 0.5px;
    }
    /* contact */
    .contact-section {
      background: #f8fafc;
      border-radius: 60px 60px 0 0;
      padding: 4rem 0;
    }
    .contact-section .form-control {
      border-radius: 30px;
      padding: 0.9rem 1.5rem;
      border: 1px solid #e2e8f0;
      background: white;
      box-shadow: inset 0 2px 6px rgba(0,0,0,0.01);
      transition: 0.2s;
    }
    .contact-section .form-control:focus {
      border-color: #10b981;
      box-shadow: 0 0 0 4px rgba(16,185,129,0.1);
    }
    .btn-submit {
      background: #0f172a;
      border: none;
      border-radius: 60px;
      padding: 0.9rem 3.5rem;
      font-weight: 700;
      color: white;
      transition: 0.25s;
    }
    .btn-submit:hover {
      background: #10b981;
      transform: translateY(-3px);
      box-shadow: 0 12px 30px rgba(16,185,129,0.3);
      color: #fff;
    }
    /* footer */
    .footer {
      background: #0b1324;
      border-top: 1px solid rgba(255,255,255,0.02);
    }
    .footer h4 {
      font-weight: 700;
      background: linear-gradient(135deg, #34d399, #10b981);
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      display: inline-block;
    }
    /* responsive */
    @media (max-width: 768px) {
      .hero h1 { font-size: 2.8rem; }
      .hero .lead { font-size: 1rem; }
      .stats h1 { font-size: 2.6rem; }
      .ai-section h2 { font-size: 2rem; }
      .navbar-brand img { height: 32px; }
    }
  </style>
</head>
<body>

  <!-- NAVBAR with Logo -->
  <nav class="navbar navbar-expand-lg fixed-top">
    <div class="container">
      <a class="navbar-brand" href="#">
        <img src="img/logo.png" alt="FitArabia logo" onerror="this.style.display='none'">
        FitArabia
      </a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="تبديل التنقل">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav me-auto mb-2 mb-lg-0">
          <li class="nav-item"><a class="nav-link active" href="#">الرئيسية</a></li>
          <li class="nav-item"><a class="nav-link" href="#features">الخدمات</a></li>
          <li class="nav-item"><a class="nav-link" href="#plans">الاشتراكات</a></li>
          <li class="nav-item"><a class="nav-link" href="#contact">اتصل بنا</a></li>
        </ul>
        <div class="d-flex gap-2">
          <a href="auth/login.php" class="btn btn-outline-success-light">تسجيل الدخول</a>
          <a href="auth/register.php" class="btn" style="background: #10b981; color: #fff; border-radius: 50px; padding: 0.5rem 1.8rem; font-weight: 600; transition: 0.2s; border: none;">إنشاء حساب</a>
        </div>
      </div>
    </div>
  </nav>

  <!-- HERO -->
  <section class="hero">
    <div class="container text-center">
      <h1 class="display-3 fw-bold">FitArabia</h1>
      <p class="lead mt-4 mx-auto">
        أول منصة عربية تعتمد على الذكاء الاصطناعي لتحليل الجسم وإنشاء برامج تدريبية وغذائية مخصصة لكل مستخدم.
      </p>
      <div class="mt-5 d-flex flex-wrap gap-3 justify-content-center">
        <a href="auth/register.php" class="btn btn-success-glow">إنشاء حساب مجاناً</a>
        <a href="#features" class="btn btn-outline-hero">اكتشف المزيد</a>
      </div>
    </div>
  </section>

  <!-- FEATURES -->
  <section id="features" class="py-5" style="background: #ffffff;">
    <div class="container py-4">
      <div class="text-center mb-5">
        <h2 class="fw-bold display-6" style="color: #0f172a;">مميزات <span style="color: #10b981;">FitArabia</span></h2>
        <div class="mx-auto" style="width: 80px; height: 4px; background: linear-gradient(90deg, #10b981, #34d399); border-radius: 4px;"></div>
      </div>
      <div class="row g-4">
        <div class="col-md-4">
          <div class="feature-card text-center">
            <i class="fas fa-brain text-success"></i>
            <h4 class="mt-2 fw-bold">ذكاء اصطناعي</h4>
            <p class="text-secondary">تحليل ذكي للحالة البدنية واقتراح أفضل خطة تدريب.</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="feature-card text-center">
            <i class="fas fa-utensils text-danger"></i>
            <h4 class="mt-2 fw-bold">نظام غذائي</h4>
            <p class="text-secondary">خطط غذائية حسب الهدف والميزانية.</p>
          </div>
        </div>
        <div class="col-md-4">
          <div class="feature-card text-center">
            <i class="fas fa-dumbbell text-primary"></i>
            <h4 class="mt-2 fw-bold">برامج تدريبية</h4>
            <p class="text-secondary">برامج احترافية لجميع المستويات.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- AI SECTION -->
  <section class="ai-section">
    <div class="container">
      <div class="row align-items-center g-5">
        <div class="col-md-6">
          <h2 class="fw-bold text-white">تحليل الجسم <br> بالذكاء الاصطناعي</h2>
          <p class="mt-3">قم برفع صورتك وسيقوم النظام بتحليل شكل الجسم ونسبة الدهون وتقديم خطة تدريب وغذاء مناسبة.</p>
          <a href="#" class="btn btn-success-glow mt-2" style="padding: 0.7rem 2.5rem; font-size: 1rem;">جرب التحليل الآن</a>
        </div>
        <div class="col-md-6 text-center">
          <div class="ai-img-placeholder">
            <i class="fas fa-robot" style="font-size: 6rem; color: #34d399; opacity: 0.6;"></i>
            <p class="text-white-50 mt-2">(صورة توضيحية للتحليل)</p>
            <div class="d-flex justify-content-center gap-3 mt-3">
              <span class="badge bg-success bg-opacity-10 text-success p-2 px-3">نسبة الدهون 18%</span>
              <span class="badge bg-primary bg-opacity-10 text-primary p-2 px-3">كتلة عضلية 42%</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- STATISTICS -->
  <section class="stats">
    <div class="container">
      <div class="row text-center">
        <div class="col-6 col-md-3 mb-4 mb-md-0">
          <h1>10K+</h1>
          <p>مستخدم</p>
        </div>
        <div class="col-6 col-md-3 mb-4 mb-md-0">
          <h1>500+</h1>
          <p>مدرب</p>
        </div>
        <div class="col-6 col-md-3 mb-4 mb-md-0">
          <h1>20K+</h1>
          <p>برنامج تدريبي</p>
        </div>
        <div class="col-6 col-md-3">
          <h1>95%</h1>
          <p>نسبة رضا</p>
        </div>
      </div>
    </div>
  </section>

  <!-- PRICING -->
  <section id="plans" class="py-5" style="background: #ffffff;">
    <div class="container py-4">
      <div class="text-center mb-5">
        <h2 class="fw-bold display-6" style="color: #0f172a;">خطط <span style="color: #10b981;">الاشتراك</span></h2>
        <div class="mx-auto" style="width: 80px; height: 4px; background: linear-gradient(90deg, #10b981, #34d399); border-radius: 4px;"></div>
      </div>
      <div class="row g-4">
        <!-- مجاني -->
        <div class="col-md-4">
          <div class="pricing-card text-center">
            <h3 class="fw-bold">مجاني</h3>
            <div class="price mt-2">0 <small style="font-size: 1rem; color: #64748b;">DA</small></div>
            <ul class="list-unstyled mt-4">
              <li><i class="fas fa-check-circle text-success me-2"></i> برنامج أساسي</li>
              <li><i class="fas fa-check-circle text-success me-2"></i> متابعة الوزن</li>
            </ul>
            <a href="#" class="btn btn-outline-success mt-3 rounded-pill px-5">اختيار</a>
          </div>
        </div>
        <!-- Premium -->
        <div class="col-md-4">
          <div class="pricing-card text-center border border-success border-2" style="position: relative; overflow: hidden;">
            <span class="badge-premium" style="position: absolute; top: 16px; left: 16px;">الأكثر مبيعاً</span>
            <h3 class="fw-bold">Premium</h3>
            <div class="price mt-2">1500 <small style="font-size: 1rem; color: #64748b;">DA</small></div>
            <ul class="list-unstyled mt-4">
              <li><i class="fas fa-check-circle text-success me-2"></i> ذكاء اصطناعي</li>
              <li><i class="fas fa-check-circle text-success me-2"></i> برنامج غذائي</li>
              <li><i class="fas fa-check-circle text-success me-2"></i> متابعة كاملة</li>
            </ul>
            <a href="#" class="btn btn-success-glow mt-3 px-5" style="padding: 0.7rem 2rem; font-size: 1rem;">اختيار</a>
          </div>
        </div>
        <!-- Elite -->
        <div class="col-md-4">
          <div class="pricing-card text-center">
            <h3 class="fw-bold">Elite</h3>
            <div class="price mt-2">3000 <small style="font-size: 1rem; color: #64748b;">DA</small></div>
            <ul class="list-unstyled mt-4">
              <li><i class="fas fa-check-circle text-success me-2"></i> مدرب خاص</li>
              <li><i class="fas fa-check-circle text-success me-2"></i> أخصائي تغذية</li>
              <li><i class="fas fa-check-circle text-success me-2"></i> تقارير احترافية</li>
            </ul>
            <a href="#" class="btn btn-outline-success mt-3 rounded-pill px-5">اختيار</a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- CONTACT -->
  <section id="contact" class="contact-section">
    <div class="container">
      <div class="text-center mb-5">
        <h2 class="fw-bold display-6" style="color: #0f172a;">تواصل <span style="color: #10b981;">معنا</span></h2>
        <div class="mx-auto" style="width: 80px; height: 4px; background: linear-gradient(90deg, #10b981, #34d399); border-radius: 4px;"></div>
      </div>
      <div class="row justify-content-center">
        <div class="col-lg-8">
          <form>
            <div class="row g-3">
              <div class="col-md-6">
                <input type="text" class="form-control" placeholder="الاسم">
              </div>
              <div class="col-md-6">
                <input type="email" class="form-control" placeholder="البريد الإلكتروني">
              </div>
            </div>
            <div class="mt-3">
              <textarea class="form-control" rows="5" placeholder="رسالتك"></textarea>
            </div>
            <div class="mt-4 text-center">
              <button class="btn btn-submit">إرسال</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </section>

  <!-- FOOTER -->
  <footer class="footer text-white text-center py-5">
    <div class="container">
      <h4 class="mb-2">FitArabia <span style="font-weight: 300; color: #94a3b8; -webkit-text-fill-color: #94a3b8;">© 2026</span></h4>
      <p class="text-secondary" style="letter-spacing: 0.3px;">منصة عربية ذكية للصحة والرياضة والتغذية</p>
      <div class="d-flex justify-content-center gap-4 mt-3">
        <a href="#" class="text-secondary"><i class="fab fa-instagram fa-lg"></i></a>
        <a href="#" class="text-secondary"><i class="fab fa-twitter fa-lg"></i></a>
        <a href="#" class="text-secondary"><i class="fab fa-youtube fa-lg"></i></a>
      </div>
    </div>
  </footer>

  <!-- Bootstrap Bundle -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.7/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>