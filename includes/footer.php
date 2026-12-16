<?php
declare(strict_types=1);

$profile = $profile ?? get_profile();
$footerSocials = $footerSocials ?? get_social_links(true);
$initials = name_initials((string) $profile['full_name']);
$flashes = get_flashes();
?>
  </main>

  <!-- ===================== DARK EDITORIAL FOOTER ===================== -->
  <footer class="kova-footer" id="contact" data-dark-band>
    <div class="container-main">
      <p class="eyebrow-label" style="margin:0 0 1.4rem;">Get in touch</p>

      <button type="button" class="footer-cta-btn" data-open-contact>
        <span data-scatter>Let&rsquo;s build</span><br>
        <span class="serif-accent" data-scatter>something.</span>
      </button>

      <p class="footer-sub">
        Have a project, internship opportunity, or team collaboration in mind?
        Send a message directly or write to
        <a href="mailto:<?= e((string) $profile['email']) ?>" style="text-decoration:underline; text-underline-offset:4px; color:var(--kova-dark-fg);"><?= e((string) $profile['email']) ?></a>.
      </p>

      <div class="footer-social-pills">
        <?php foreach ($footerSocials as $soc): ?>
          <?php $href = sanitize_url((string) $soc['url']); ?>
          <?php if ($href !== null): ?>
            <a class="footer-outline-pill" href="<?= e($href) ?>" <?= str_starts_with($href, 'http') ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
              <?= svg_icon((string) $soc['icon_key'], 'icon-sm') ?>
              <span><?= e((string) $soc['platform']) ?></span>
            </a>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>

      <p class="footer-copy">
        &copy; <?= date('Y') ?> <?= e((string) $profile['full_name']) ?> &mdash; Handcrafted with PHP, MySQL, CSS &amp; JavaScript.
      </p>
    </div>

    <div class="footer-watermark" aria-hidden="true"><?= e($initials) ?></div>
  </footer>

  <!-- ===================== FULL-SCREEN CONTACT MODAL ===================== -->
  <div class="cm-overlay <?= !empty($flashes) ? 'open' : '' ?>" id="contactModal" role="dialog" aria-modal="true" aria-labelledby="contactModalTitle">
    <button type="button" class="cm-close" id="closeContactModal" aria-label="Close contact form">
      <?= svg_icon('x') ?>
    </button>

    <div class="cm-inner">
      <p class="eyebrow-label" style="color:var(--kova-dark-faint); margin:0 0 0.7rem;">Contact</p>
      <h2 class="cm-title" id="contactModalTitle">
        Let&rsquo;s build <span class="serif-accent">together.</span>
      </h2>
      <p class="cm-sub">Pick a topic or write directly below &mdash; messages are delivered straight to my inbox.</p>

      <div class="cm-pills" role="group" aria-label="Message topic">
        <button type="button" class="cm-pill active" data-topic-pill="Full-Stack Project">Full-Stack Project</button>
        <button type="button" class="cm-pill" data-topic-pill="Internship Opportunity">Internship</button>
        <button type="button" class="cm-pill" data-topic-pill="StuckOnStack Collaboration">StuckOnStack</button>
        <button type="button" class="cm-pill" data-topic-pill="Just Saying Hello">Say Hello</button>
      </div>

      <div id="contactStatus">
        <?php foreach ($flashes as $f): ?>
          <div class="alert alert-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
        <?php endforeach; ?>
      </div>

      <form id="contactForm" method="POST" action="<?= e(url('api/contact.php')) ?>">
        <?= csrf_field() ?>
        <div class="sr-only" aria-hidden="true">
          <label for="website_hp">Leave blank</label>
          <input type="text" id="website_hp" name="website" tabindex="-1" autocomplete="off">
        </div>

        <div class="cm-field-row-3">
          <div class="cm-field">
            <label for="first_name">First Name</label>
            <input class="cm-input" type="text" id="first_name" name="first_name" required maxlength="60" placeholder="Jane">
          </div>
          <div class="cm-field">
            <label for="middle_name">Middle Name <span class="cm-opt">(Optional)</span></label>
            <input class="cm-input" type="text" id="middle_name" name="middle_name" maxlength="60" placeholder="Marie">
          </div>
          <div class="cm-field">
            <label for="last_name">Last Name</label>
            <input class="cm-input" type="text" id="last_name" name="last_name" required maxlength="60" placeholder="Doe">
          </div>
        </div>

        <div class="cm-field-row">
          <div class="cm-field">
            <label for="sender_email">Email Address</label>
            <input class="cm-input" type="email" id="sender_email" name="sender_email" required maxlength="150" placeholder="jane@example.com">
          </div>
          <div class="cm-field">
            <label for="sender_phone">Phone / Mobile Number</label>
            <input class="cm-input" type="tel" id="sender_phone" name="sender_phone" required maxlength="40" placeholder="+63 912 345 6789">
          </div>
        </div>

        <div class="cm-field-row">
          <div class="cm-field">
            <label for="sender_company">Company / Organization <span class="cm-opt">(Optional)</span></label>
            <input class="cm-input" type="text" id="sender_company" name="sender_company" maxlength="120" placeholder="School, studio, or company">
          </div>
          <div class="cm-field">
            <label for="preferred_contact">Preferred Contact Method</label>
            <select class="cm-input cm-select" id="preferred_contact" name="preferred_contact">
              <option value="Email">Email</option>
              <option value="Phone / SMS">Phone / SMS</option>
              <option value="Facebook / Messenger">Facebook / Messenger</option>
              <option value="Any">Any channel</option>
            </select>
          </div>
        </div>

        <div class="cm-field-row">
          <div class="cm-field">
            <label for="sender_social">Social / Website Link <span class="cm-opt">(Optional)</span></label>
            <input class="cm-input" type="text" id="sender_social" name="sender_social" maxlength="255" placeholder="Facebook, LinkedIn, or GitHub URL">
          </div>
          <div class="cm-field">
            <label for="subject">Subject</label>
            <input class="cm-input" type="text" id="subject" name="subject" required maxlength="180" value="Full-Stack Project" placeholder="What are we building?">
          </div>
        </div>

        <div class="cm-field">
          <label for="body">Message</label>
          <textarea class="cm-input" id="body" name="body" rows="3" required maxlength="4000" placeholder="Tell me about your idea, timeline, or question..."></textarea>
        </div>

        <button type="submit" class="cm-submit">
          <span>Send message &rarr;</span>
        </button>
      </form>
    </div>
  </div>

  <?php if (is_admin_logged_in()): ?>
    <a class="admin-session-pill" href="<?= e(url('admin/index.php')) ?>" title="Open Admin Dashboard">
      <?= svg_icon('dashboard', 'icon-sm') ?>
      <span>Admin Panel</span>
    </a>
  <?php endif; ?>

  <script src="<?= e(asset_url('assets/js/main.js')) ?>"></script>
</body>
</html>
