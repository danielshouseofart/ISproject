<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width,initial-scale=1" />
    <title>Kenya Agro-Advisory Platform</title>
    <link rel="stylesheet" href="style.css" />
  </head>
  <body class="page-home">
    <!-- Public navigation provides entry points to product sections and account actions. -->
    <header class="site-header">
      <a class="brand" href="index.php"
        ><img class="brand-logo" src="images/KAA-Logo.png" alt="Agro-Advisory"
      /></a>
      <nav class="main-nav" aria-label="Main navigation">
        <a class="active" href="index.php">Home</a
        ><a href="#services">Services</a
        ><a href="#how-it-works">How it works</a
        ><a href="farmer-dashboard.php" data-dashboard-link hidden>Dashboard</a>
      </nav>
      <div class="nav-actions">
        <a class="button secondary small" href="login.php">Sign in</a
        ><a class="button small" href="signup.php">Create account</a>
      </div>
    </header>
    <main>
      <!-- Introduce the platform and its main call to action. -->
      <section class="hero">
        <div class="hero-copy">
          <p class="eyebrow">Agricultural decision support</p>
          <h1>Better farm decisions, with local context.</h1>
          <p>
            Ask for context-aware farming guidance, get an immediate source-linked
            response, and share crop progress or feedback.
          </p>
          <div class="hero-actions">
            <a class="button" href="signup.php">Get started</a
            ><a class="button secondary" href="#how-it-works"
              >See how it works</a
            >
          </div>
        </div>
        <div class="hero-visual">
          <div class="field-card">
            <h3>Maize advisory</h3>
            <div class="status-line">
              <span>County</span><strong>Kakamega</strong>
            </div>
            <div class="status-line">
              <span>Stage</span><strong>Planting</strong>
            </div>
            <div class="status-line">
              <span>Status</span>              <strong>Advice ready</strong>
            </div>
          </div>
        </div>
      </section>
      <!-- Summarize the agricultural support topics. -->
      <section class="section alt" id="services">
        <div class="section-heading">
          <p class="eyebrow">Supported topics</p>
          <h2>Context-aware farming support</h2>
          <p>
            Responses use trusted sources where verified and clearly refer
            farmers when local, crop-specific details need confirmation.
          </p>
        </div>
        <div class="card-grid">
          <article class="card">
            <div class="card-icon">01</div>
            <h3>Planting calendar</h3>
            <p>Context-aware guidance with a clear source or local referral.</p>
          </article>
          <article class="card">
            <div class="card-icon">02</div>
            <h3>Nutrient management</h3>
            <p>Reviewed guidance for supported crop contexts.</p>
          </article>
          <article class="card">
            <div class="card-icon">03</div>
            <h3>Pests and diseases</h3>
            <p>Clear referral paths when a case is unsupported.</p>
          </article>
          <article class="card">
            <div class="card-icon">04</div>
            <h3>Water management</h3>
            <p>Seasonal context recorded with source and validity.</p>
          </article>
        </div>
      </section>
      <!-- Explain how the platform turns selected context into cautious guidance. -->
      <section class="section" id="how-it-works">
        <div class="section-heading">
          <p class="eyebrow">Safe and traceable</p>
          <h2>How advice is released</h2>
        </div>
        <div class="card-grid">
          <article class="card">
            <h3>1. Select context</h3>
            <p>Choose your crop, one of Kenya’s 47 counties, stage and seasonal conditions.</p>
          </article>
          <article class="card">
            <h3>2. Match a rule</h3>
            <p>The system applies approved IF–THEN safeguards.</p>
          </article>
          <article class="card">
            <h3>3. Get a response</h3>
            <p>Read the advice and source links for the selections you sent.</p>
          </article>
          <article class="card">
            <h3>4. Share progress</h3>
            <p>Send progress reports and feedback to the administrator.</p>
          </article>
        </div>
      </section>
    </main>
    <!-- Footer repeats the platform identity and account links. -->
    <footer class="site-footer">
      <div class="footer-grid">
        <div>
          <strong>Kenya Agro-Advisory</strong>
          <p>
            An agricultural decision support platform for farmers
            and administrators.
          </p>
        </div>
        <div class="footer-links">
          <a href="login.php">Sign in</a
          ><a href="signup.php">Create account</a>
        </div>
      </div>
    </footer>
    <script src="js/app.js" defer></script>
  </body>
</html>
