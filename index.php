<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/icons.php';

$profile = get_profile();
$socials = get_social_links(true);

$projects = db()->query(
    'SELECT * FROM projects WHERE is_published = 1 ORDER BY is_featured DESC, sort_order ASC, created_at DESC'
)->fetchAll();

$projectCategories = [];
foreach ($projects as $p) {
    $cat = trim((string) $p['category']);
    if ($cat !== '' && !in_array($cat, $projectCategories, true)) {
        $projectCategories[] = $cat;
    }
}

$skillsRows = db()->query(
    'SELECT * FROM skills ORDER BY category ASC, sort_order ASC, proficiency DESC'
)->fetchAll();
$skillsByCategory = [];
foreach ($skillsRows as $sk) {
    $skillsByCategory[(string) $sk['category']][] = $sk;
}

$experiences = db()->query(
    'SELECT * FROM experiences ORDER BY sort_order ASC, id DESC'
)->fetchAll();

$avatarUrl = media_url($profile['avatar_path'] ?? null);
$initials = name_initials((string) $profile['full_name']);
$hasResume = !empty($profile['resume_path']) && is_file(APP_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, (string) $profile['resume_path']));

// Build 4 hero fan pills (up to 3 socials + Contact modal trigger)
$fanItems = [];
foreach (array_slice($socials, 0, 3) as $soc) {
    $href = sanitize_url((string) $soc['url']);
    if ($href !== null) {
        $fanItems[] = [
            'type'  => 'link',
            'href'  => $href,
            'icon'  => (string) $soc['icon_key'],
            'label' => (string) $soc['platform'],
        ];
    }
}
$fanItems[] = [
    'type'  => 'contact',
    'href'  => '#contact',
    'icon'  => 'send',
    'label' => 'Message',
];

// Build 3D Ring Carousel cards (matte light / obsidian / paper surfaces — zero neon gradients)
$carouselTones = ['tone-light', 'tone-dark', 'tone-paper'];
$carouselSlides = [];
foreach ($projects as $idx => $proj) {
    $carouselSlides[] = [
        'title' => (string) $proj['title'],
        'chip'  => (string) $proj['category'],
        'sub'   => (string) $proj['tech_stack'],
        'thumb' => media_url($proj['thumbnail_path'] ?? null),
        'href'  => url('project.php?slug=' . urlencode((string) $proj['slug'])),
        'tone'  => $carouselTones[$idx % count($carouselTones)],
        'num'   => str_pad((string) ($idx + 1), 2, '0', STR_PAD_LEFT),
    ];
}
while (count($carouselSlides) > 0 && count($carouselSlides) < 6) {
    $carouselSlides = array_merge($carouselSlides, $carouselSlides);
}
$carouselSlides = array_slice($carouselSlides, 0, 8);

$activePage = 'home';
$pageTitle = '';
require __DIR__ . '/includes/header.php';
?>

<!-- ===================== 1. EDITORIAL HERO ===================== -->
<section class="hero-editorial">
  <div class="hero-kinetic" aria-hidden="true"></div>

  <div class="container-main" style="display:flex; flex-direction:column; align-items:center;">
    <!-- Hover-Fanning Portrait & Social Pills -->
    <div class="portrait-stage" title="Hover to reveal quick links">
      <?php foreach (array_slice($fanItems, 0, 4) as $fi => $item): ?>
        <?php if ($item['type'] === 'contact'): ?>
          <button type="button" class="fan-pill" data-fan="<?= $fi ?>" data-open-contact aria-label="Open contact form">
            <?= svg_icon($item['icon'], 'icon-lg') ?>
            <span><?= e($item['label']) ?></span>
          </button>
        <?php else: ?>
          <a class="fan-pill" data-fan="<?= $fi ?>" href="<?= e($item['href']) ?>" <?= str_starts_with($item['href'], 'http') ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
            <?= svg_icon($item['icon'], 'icon-lg') ?>
            <span><?= e($item['label']) ?></span>
          </a>
        <?php endif; ?>
      <?php endforeach; ?>

      <div class="portrait-core" data-open-contact>
        <div class="photo-pulse" aria-hidden="true"></div>
        <?php if ($avatarUrl !== null): ?>
          <img src="<?= e($avatarUrl) ?>" alt="<?= e((string) $profile['full_name']) ?>">
        <?php else: ?>
          <div class="portrait-monogram">
            <span><?= e($initials) ?></span>
            <small>WMSU &rsquo;28</small>
          </div>
        <?php endif; ?>
        <span class="online-dot <?= (int) $profile['is_available'] === 1 ? '' : 'busy' ?>" title="<?= e((string) $profile['availability_text']) ?>"></span>
      </div>
    </div>

    <!-- Mobile Social Quick Row -->
    <div class="mobile-social-row">
      <?php foreach (array_slice($fanItems, 0, 4) as $item): ?>
        <?php if ($item['type'] === 'contact'): ?>
          <button type="button" class="mobile-social-dot" data-open-contact aria-label="<?= e($item['label']) ?>">
            <?= svg_icon($item['icon'], 'icon-sm') ?>
          </button>
        <?php else: ?>
          <a class="mobile-social-dot" href="<?= e($item['href']) ?>" aria-label="<?= e($item['label']) ?>" <?= str_starts_with($item['href'], 'http') ? 'target="_blank" rel="noopener noreferrer"' : '' ?>>
            <?= svg_icon($item['icon'], 'icon-sm') ?>
          </a>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>

    <?php
      $headlineEscaped = e((string) $profile['headline']);
      $adminEntryUrl = e(url('admin/index.php'));
      $headlineHtml = preg_replace(
          '/\b(CS)\b/',
          '<span class="secret-admin-trigger" data-secret-admin="' . $adminEntryUrl . '">$1</span>',
          $headlineEscaped,
          1
      ) ?? $headlineEscaped;
    ?>
    <p class="eyebrow-label hero-kicker"><?= $headlineHtml ?></p>

    <h1 class="hero-title">
      <span class="hero-title-line" data-scatter>Building systems</span>
      <span class="hero-title-line serif-accent" data-scatter>that actually ship.</span>
    </h1>
  </div>

  <!-- ===================== 2. DRAGGABLE 3D CURVED WORK CAROUSEL ===================== -->
  <?php if (!empty($carouselSlides)): ?>
    <div class="ring-carousel" id="ringCarousel" aria-label="Featured work showcase carousel">
      <div class="ring-vignette ring-vignette--left" aria-hidden="true"></div>
      <div class="ring-vignette ring-vignette--right" aria-hidden="true"></div>

      <div class="ring-viewport">
        <div class="ring-track" id="ringTrack">
          <?php foreach ($carouselSlides as $slide): ?>
            <a class="ring-card" href="<?= e($slide['href']) ?>" draggable="false">
              <?php if ($slide['thumb'] !== null): ?>
                <img src="<?= e($slide['thumb']) ?>" alt="<?= e($slide['title']) ?>" draggable="false">
              <?php else: ?>
                <div class="ring-card-art <?= e($slide['tone']) ?>">
                  <div class="ring-card-top">
                    <span class="ring-card-chip"><?= e($slide['chip']) ?></span>
                    <span class="ring-card-index"><?= e($slide['num']) ?></span>
                  </div>
                  <div class="ring-card-preview-lines" aria-hidden="true">
                    <span style="width:72%;"></span>
                    <span style="width:48%;"></span>
                  </div>
                  <div>
                    <p class="ring-card-title"><?= e($slide['title']) ?></p>
                    <p class="ring-card-stack"><?= e($slide['sub']) ?></p>
                  </div>
                </div>
              <?php endif; ?>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="ring-badge" aria-hidden="true">
        <span>&larr; Drag me &rarr;</span>
      </div>
    </div>
  <?php endif; ?>
</section>

<!-- ===================== 3. INTRODUCTION / ABOUT ===================== -->
<section class="editorial-section editorial-divider" id="about">
  <div class="container-main">
    <div class="about-grid reveal">
      <div>
        <p class="eyebrow-label" style="margin:0;">Introduction</p>
        <h2 class="about-statement" data-scatter>
          <?php if (!empty($profile['tagline'])): ?>
            <?= e((string) $profile['tagline']) ?>
          <?php else: ?>
            Turning complex ideas into <span class="serif-accent">clean, dependable</span> web software.
          <?php endif; ?>
        </h2>
      </div>

      <div class="about-body">
        <?php
          $bioParagraphs = preg_split('/\R{2,}/', trim((string) $profile['bio'])) ?: [];
          foreach ($bioParagraphs as $para):
            if (trim($para) === '') continue;
        ?>
          <p><?= nl2br(e(trim($para))) ?></p>
        <?php endforeach; ?>

        <div class="about-meta-strip">
          <span class="editorial-pill">
            <span style="width:8px; height:8px; border-radius:50%; background:<?= (int) $profile['is_available'] === 1 ? 'var(--kova-online)' : 'var(--warning)' ?>; display:inline-block;"></span>
            <span><?= e((string) $profile['availability_text']) ?></span>
          </span>
          <?php if ($hasResume): ?>
            <a class="editorial-pill" href="<?= e(url('download_resume.php')) ?>">
              <?= svg_icon('download', 'icon-sm') ?>
              <span>Download Resume</span>
            </a>
          <?php endif; ?>
          <button type="button" class="editorial-pill" data-open-contact style="cursor:pointer;">
            <?= svg_icon('mail', 'icon-sm') ?>
            <span>Start a conversation &rarr;</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- ===================== 4. CAPABILITIES & SKILLS (Matte Architectural Cards) ===================== -->
<section class="editorial-section editorial-divider" id="skills">
  <div class="container-main">
    <div class="section-header-editorial reveal">
      <p class="eyebrow-label" style="margin:0;">Capabilities</p>
      <h2 class="section-display-h2" data-scatter>
        My stack &amp; <span class="serif-accent">craft.</span>
      </h2>
      <p class="section-lead">
        Core languages, relational database architecture, engineering workflows, and project leadership.
      </p>
    </div>

    <div class="svc-grid">
      <?php $catIdx = 0; foreach ($skillsByCategory as $category => $catSkills): ?>
        <?php
          $catIcon = match ($catIdx % 4) {
              0 => 'code',
              1 => 'terminal',
              2 => 'layers',
              default => 'briefcase',
          };
        ?>
        <article class="cap-card reveal">
          <span class="cap-card-arrow" aria-hidden="true"><?= svg_icon('external', 'icon-sm') ?></span>
          <div>
            <div class="cap-card-head">
              <span class="cap-index">0<?= $catIdx + 1 ?></span>
              <span class="cap-icon-box"><?= svg_icon($catIcon, 'icon-sm') ?></span>
            </div>
            <h3 class="cap-title"><?= e($category) ?></h3>
            <ul class="cap-list">
              <?php foreach ($catSkills as $sk): ?>
                <li>
                  <span><?= e((string) $sk['name']) ?></span>
                  <span class="cap-tier"><?= e((string) $sk['level_label']) ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          </div>
          <div class="cap-pill-tray" aria-hidden="true">
            <?php foreach ($catSkills as $pi => $sk): ?>
              <span class="cap-slide-pill" style="--i: <?= $pi ?>;"><?= e((string) $sk['name']) ?></span>
            <?php endforeach; ?>
          </div>
        </article>
      <?php $catIdx++; endforeach; ?>
    </div>

    <!-- Interactive 4x4 Hairline Tech Trail Grid (video 00:24-00:30 dark invert + shimmer trail) -->
    <div class="tech-grid-wrap reveal">
      <p class="eyebrow-label" style="margin:0;">Technologies &amp; Tools</p>
      <div class="tech-grid">
        <?php foreach ($skillsRows as $sk): ?>
          <div class="tech-cell">
            <span class="tech-cell-name"><?= e((string) $sk['name']) ?></span>
            <span class="tech-cell-cat"><?= e((string) $sk['category']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>

<!-- ===================== 5. STAGGERED CASE STUDIES (#work) ===================== -->
<section class="editorial-section editorial-divider" id="work">
  <div class="container-main">
    <div class="work-top-bar reveal">
      <div>
        <p class="eyebrow-label" style="margin:0;">Selected Work</p>
        <h2 class="section-display-h2" data-scatter>
          In-depth <span class="serif-accent">case studies.</span>
        </h2>
      </div>

      <?php if (count($projectCategories) > 1): ?>
        <div class="filter-bar" role="group" aria-label="Filter projects by category">
          <button type="button" class="filter-btn active" data-project-filter="all">All</button>
          <?php foreach ($projectCategories as $cat): ?>
            <button type="button" class="filter-btn" data-project-filter="<?= e($cat) ?>"><?= e($cat) ?></button>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>

    <?php if (empty($projects)): ?>
      <p class="section-lead">No published projects yet. Add projects from your admin panel or Postman API.</p>
    <?php else: ?>
      <div class="stagger-grid" id="projects">
        <?php foreach ($projects as $pIdx => $proj): ?>
          <?php
            $thumbUrl = media_url($proj['thumbnail_path'] ?? null);
            $tags = parse_tags((string) $proj['tech_stack']);
            $githubUrl = sanitize_url($proj['github_url'] ?? null);
            $liveUrl = sanitize_url($proj['live_url'] ?? null);
            $detailHref = url('project.php?slug=' . urlencode((string) $proj['slug']));
            $stageClasses = ['stage-light', 'stage-dark', 'stage-warm', 'stage-slate'];
            $stageClass = $stageClasses[$pIdx % 4];
          ?>
          <article class="case-card reveal" data-project-category="<?= e((string) $proj['category']) ?>" data-parallax-speed="<?= $pIdx % 2 === 1 ? '0.04' : '0' ?>">
            <a class="case-img-wrap" href="<?= e($detailHref) ?>">
              <?php if ($thumbUrl !== null): ?>
                <img src="<?= e($thumbUrl) ?>" alt="<?= e((string) $proj['title']) ?>">
              <?php else: ?>
                <div class="case-ui-stage <?= e($stageClass) ?>">
                  <div class="ui-browser">
                    <div class="ui-browser-bar">
                      <span class="ui-dots"><i></i><i></i><i></i></span>
                      <span><?= e((string) $proj['slug']) ?></span>
                    </div>
                    <div class="ui-browser-body" style="padding:1.65rem 1.4rem; display:flex; flex-direction:column; gap:0.85rem;">
                      <span class="eyebrow-label" style="opacity:0.65;"><?= e((string) $proj['category']) ?></span>
                      <div style="font-family:var(--font-display); font-size:1.35rem; font-weight:600; letter-spacing:-0.025em; line-height:1.18;">
                        <?= e((string) $proj['title']) ?>
                      </div>
                      <div style="font-size:0.82rem; opacity:0.65; line-height:1.55;">
                        <?= e((string) $proj['tech_stack']) ?>
                      </div>
                    </div>
                  </div>
                </div>
              <?php endif; ?>
            </a>

            <div class="case-meta-line">
              <span class="eyebrow-label"><?= e((string) $proj['category']) ?></span>
              <?php if ((int) $proj['is_featured'] === 1): ?>
                <span class="eyebrow-label" style="color:var(--kova-fg);">Featured</span>
              <?php endif; ?>
            </div>

            <h3 class="case-title">
              <a href="<?= e($detailHref) ?>"><?= e((string) $proj['title']) ?></a>
            </h3>
            <p class="case-summary"><?= e((string) $proj['summary']) ?></p>

            <div class="case-footer-row">
              <div class="case-tags">
                <?php foreach (array_slice($tags, 0, 4) as $tag): ?>
                  <span class="case-tag"><?= e($tag) ?></span>
                <?php endforeach; ?>
              </div>

              <div class="case-links">
                <a href="<?= e($detailHref) ?>">Case Study &rarr;</a>
                <?php if ($githubUrl !== null): ?>
                  <a href="<?= e($githubUrl) ?>" target="_blank" rel="noopener noreferrer">Code &nearr;</a>
                <?php endif; ?>
                <?php if ($liveUrl !== null): ?>
                  <a href="<?= e($liveUrl) ?>" target="_blank" rel="noopener noreferrer">Live &nearr;</a>
                <?php endif; ?>
              </div>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<!-- ===================== 6. DARK ARCHITECTURAL BAND: MILESTONES & TIMELINE ===================== -->
<section class="dark-band" id="experience" data-dark-band>
  <div class="container-main">
    <div class="tl-header-grid reveal">
      <div>
        <p class="eyebrow-label" style="margin:0 0 1rem;">Experience &amp; Education</p>
        <h2 class="tl-big-title">
          <span data-scatter>Journey &amp;</span><br>
          <span class="serif-accent" data-scatter>milestones.</span>
        </h2>
      </div>

      <div class="tl-stats">
        <div class="tl-stat">
          <span class="tl-stat-label">Education</span>
          <span class="tl-stat-val">WMSU &middot; BSCS &rsquo;28</span>
        </div>
        <div class="tl-stat">
          <span class="tl-stat-label">Current Role</span>
          <span class="tl-stat-val">PM @ StuckOnStack</span>
        </div>
        <div class="tl-stat">
          <span class="tl-stat-label">Projects Shipped</span>
          <span class="tl-stat-val"><?= count($projects) ?>+</span>
        </div>
        <div class="tl-stat">
          <span class="tl-stat-label">Core Technologies</span>
          <span class="tl-stat-val"><?= count($skillsRows) ?>+</span>
        </div>
      </div>
    </div>

    <div>
      <?php foreach ($experiences as $exp): ?>
        <?php
          $entryKind = in_array($exp['entry_type'], ['leadership', 'education', 'experience'], true)
              ? (string) $exp['entry_type']
              : 'experience';
          $kindIcon = match ($entryKind) {
              'education'  => 'graduation',
              'leadership' => 'briefcase',
              default      => 'code',
          };
          $expLogoUrl = media_url($exp['logo_path'] ?? null);
          $isSquareSeal = false;
          if (!empty($exp['logo_path']) && str_starts_with((string) $exp['logo_path'], 'uploads/')) {
              $absLogo = APP_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, (string) $exp['logo_path']);
              $imgInfo = is_file($absLogo) ? @getimagesize($absLogo) : false;
              if (is_array($imgInfo) && $imgInfo[1] > 0 && ($imgInfo[0] / $imgInfo[1]) < 1.3) {
                  $isSquareSeal = true;
              }
          }
        ?>
        <article class="tl-item-row reveal">
          <div class="tl-media-frame <?= $expLogoUrl !== null ? ($isSquareSeal ? 'has-seal' : 'has-logo') : '' ?>">
            <?php if ($expLogoUrl !== null && !$isSquareSeal): ?>
              <img class="tl-media-logo" src="<?= e($expLogoUrl) ?>" alt="<?= e((string) $exp['organization']) ?> logo">
            <?php elseif ($expLogoUrl !== null && $isSquareSeal): ?>
              <span class="tl-year-ghost" aria-hidden="true"><?= e((string) $exp['start_date']) ?></span>
              <div class="tl-seal-wrap">
                <img class="tl-seal-img" src="<?= e($expLogoUrl) ?>" alt="<?= e((string) $exp['organization']) ?> seal">
                <div class="tl-seal-caption">
                  <div class="tl-media-org" style="font-size:1.18rem;"><?= e((string) $exp['organization']) ?></div>
                  <?php if (!empty($exp['location'])): ?>
                    <div class="tl-media-loc" style="margin-top:0.2rem;"><?= e((string) $exp['location']) ?></div>
                  <?php endif; ?>
                </div>
              </div>
            <?php else: ?>
              <span class="tl-year-ghost" aria-hidden="true"><?= e((string) $exp['start_date']) ?></span>
              <div style="display:flex; align-items:center; justify-content:space-between; position:relative; z-index:1;">
                <span class="eyebrow-label"><?= e(ucfirst($entryKind)) ?></span>
                <?= svg_icon($kindIcon, 'icon') ?>
              </div>
              <div style="position:relative; z-index:1;">
                <div class="tl-media-org"><?= e((string) $exp['organization']) ?></div>
                <?php if (!empty($exp['location'])): ?>
                  <div class="tl-media-loc"><?= e((string) $exp['location']) ?></div>
                <?php endif; ?>
              </div>
            <?php endif; ?>
          </div>

          <div class="tl-content">
            <div class="tl-period"><?= e((string) $exp['start_date']) ?> &mdash; <?= e((string) $exp['end_date']) ?></div>
            <h3 class="tl-role"><?= e((string) $exp['role_title']) ?></h3>
            <p class="tl-desc"><?= nl2br(e((string) $exp['description'])) ?></p>
            <div class="tl-pills">
              <span class="tl-pill"><?= e((string) $exp['organization']) ?></span>
              <span class="tl-pill"><?= e(ucfirst($entryKind)) ?></span>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<?php require __DIR__ . '/includes/footer.php'; ?>
