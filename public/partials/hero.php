<!-- Hero Section -->
<section class="page-hero d-flex align-items-center text-white">
  <div class="container text-center">
    <div class="hero-content mx-auto p-4 p-md-5">
      <h1 class="display-4 fw-bold mb-3">Glow Up with Confidence</h1>
      <p class="lead mb-4">Experience premium salon services & shop luxury products designed just for you.</p>
      <div class="d-flex justify-content-center gap-3">
        <a href="<?= APP_URL ?>/appointments.php" class="btn btn-light btn-lg hero-btn">Book Now</a>
        <a href="<?= APP_URL ?>/shop.php" class="btn btn-outline-light btn-lg hero-btn">Shop Products</a>
      </div>
    </div>
  </div>
</section>

<style>
  .page-hero {
    min-height: 100vh;
    background: linear-gradient(135deg, rgba(106,17,203,0.75), rgba(255,0,128,0.75)),
      url('https://images.unsplash.com/photo-1512496015851-a90fb38ba796?auto=format&fit=crop&w=1920&q=80') no-repeat center/cover;
    background-attachment: fixed;
    position: relative;
    overflow: hidden;
  }

  .hero-content {
    max-width: 650px;
    background: rgba(255,255,255,0.1);
    backdrop-filter: blur(8px);
    border-radius: 1rem;
    box-shadow: 0 8px 25px rgba(0,0,0,0.2);
    animation: fadeInUp 1.2s ease;
  }

  .hero-content h1 {
    font-size: 3rem;
    text-shadow: 0 3px 8px rgba(0,0,0,0.4);
  }

  .hero-content p {
    font-size: 1.25rem;
    color: #f1f1f1;
  }

  .hero-btn {
    transition: all 0.3s ease;
    transform: translateY(0);
    border-radius: 50px;
    padding: 0.8rem 2rem;
  }
  .hero-btn:hover {
    transform: translateY(-4px);
    box-shadow: 0 6px 20px rgba(0,0,0,0.25);
  }

  @keyframes fadeInUp {
    from { opacity: 0; transform: translateY(40px); }
    to { opacity: 1; transform: translateY(0); }
  }

  /* Mobile adjustments */
  @media (max-width: 768px) {
    .hero-content h1 { font-size: 2.2rem; }
    .hero-content p { font-size: 1rem; }
  }
</style>
