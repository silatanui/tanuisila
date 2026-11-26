<?php
$activePage = 'designs';
require_once __DIR__ . '/header.php';
require_once __DIR__ . '/../includes/designs.php';

$designs = fetchGraphicDesigns($pdo);
$designCount = count($designs);

$categoryCounts = [];
foreach ($designs as $d) {
    $cat = trim((string)($d['category'] ?? 'Graphic Design')) ?: 'Graphic Design';
    $categoryCounts[$cat] = ($categoryCounts[$cat] ?? 0) + 1;
}
ksort($categoryCounts);

$lightboxItems = [];
foreach ($designs as $d) {
    $imgUrl = designResolveImageUrl((string)($d['image'] ?? ''), false);
    $toolsArr = array_values(array_filter(array_map('trim', explode(',', (string)($d['tools'] ?? '')))));
    $lightboxItems[] = [
        'id' => (int)$d['id'],
        'title' => (string)($d['title'] ?? ''),
        'category' => trim((string)($d['category'] ?? 'Graphic Design')) ?: 'Graphic Design',
        'tools' => $toolsArr,
        'client' => trim((string)($d['client_or_context'] ?? '')),
        'description' => trim((string)($d['description'] ?? '')),
        'image' => $imgUrl,
        'external_url' => trim((string)($d['external_url'] ?? '')),
        'featured' => !empty($d['is_featured']),
        'date' => !empty($d['created_at']) ? date('M Y', strtotime((string)$d['created_at'])) : '',
    ];
}
?>

<style>
  .dg-page {
    padding: 40px 0 84px;
  }

  .dg-head {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 20px;
    padding-bottom: 24px;
    border-bottom: 1px solid var(--border, #e5e7eb);
    margin-bottom: 28px;
  }

  .dg-kicker {
    display: inline-block;
    font-size: 0.78rem;
    font-weight: 700;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    color: var(--accent, #ea580c);
    margin-bottom: 8px;
  }

  .dg-title {
    margin: 0 0 10px;
    font-size: clamp(1.9rem, 4vw, 2.75rem);
    font-weight: 700;
    letter-spacing: -0.03em;
    line-height: 1.1;
    color: var(--text, #111827);
  }

  .dg-sub {
    margin: 0;
    max-width: 62ch;
    color: var(--muted, #4b5563);
    font-size: 1rem;
    line-height: 1.55;
  }

  .dg-count {
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--muted, #6b7280);
    border: 1px solid var(--border, #e5e7eb);
    padding: 8px 14px;
    background: var(--surface, #ffffff);
  }

  .dg-filters {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 28px;
  }

  .dg-filter-btn {
    padding: 8px 16px;
    border: 1px solid var(--border, #e5e7eb);
    background: var(--surface, #ffffff);
    color: var(--text, #111827);
    font: inherit;
    font-size: 0.85rem;
    font-weight: 600;
    cursor: pointer;
    transition: background 0.15s ease, color 0.15s ease, border-color 0.15s ease;
  }

  .dg-filter-btn:hover,
  .dg-filter-btn.is-active {
    background: var(--text, #111827);
    color: #ffffff;
    border-color: var(--text, #111827);
  }

  .dg-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 24px;
  }

  .dg-card {
    background: var(--surface, #ffffff);
    border: 1px solid var(--border, #e5e7eb);
    display: flex;
    flex-direction: column;
    transition: border-color 0.2s ease, transform 0.2s ease;
    cursor: pointer;
  }

  .dg-card:hover {
    border-color: var(--accent, #ea580c);
    transform: translateY(-2px);
  }

  .dg-card[hidden] {
    display: none;
  }

  .dg-media {
    position: relative;
    background: #f3f4f6;
    aspect-ratio: 4 / 3;
    overflow: hidden;
    border-bottom: 1px solid var(--border, #e5e7eb);
  }

  .dg-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.35s ease;
  }

  .dg-card:hover .dg-media img {
    transform: scale(1.03);
  }

  .dg-badge {
    position: absolute;
    top: 12px;
    left: 12px;
    background: rgba(17, 24, 39, 0.86);
    color: #ffffff;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    padding: 4px 10px;
  }

  .dg-badge--featured {
    left: auto;
    right: 12px;
    background: var(--accent, #ea580c);
  }

  .dg-body {
    padding: 18px 20px 20px;
    display: flex;
    flex-direction: column;
    gap: 8px;
    flex: 1;
  }

  .dg-card-title {
    margin: 0;
    font-size: 1.1rem;
    font-weight: 700;
    color: var(--text, #111827);
    line-height: 1.3;
  }

  .dg-card-desc {
    margin: 0;
    font-size: 0.9rem;
    color: var(--muted, #4b5563);
    line-height: 1.5;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
  }

  .dg-tools {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin-top: auto;
    padding-top: 8px;
  }

  .dg-tool {
    font-size: 0.74rem;
    font-weight: 600;
    color: var(--muted, #4b5563);
    background: #f3f4f6;
    border: 1px solid var(--border, #e5e7eb);
    padding: 3px 8px;
  }

  .dg-empty {
    border: 1px dashed var(--border, #d1d5db);
    background: var(--surface, #ffffff);
    padding: 56px 24px;
    text-align: center;
  }

  .dg-empty i {
    font-size: 2.2rem;
    color: var(--accent, #ea580c);
    margin-bottom: 14px;
  }

  .dg-empty h2 {
    margin: 0 0 8px;
    font-size: 1.25rem;
  }

  .dg-empty p {
    margin: 0;
    color: var(--muted, #6b7280);
  }

  /* Lightbox */
  .dg-lightbox {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.85);
    z-index: 9999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
  }

  .dg-lightbox.is-open {
    display: flex;
  }

  .dg-lb-box {
    background: #ffffff;
    width: 100%;
    max-width: 1060px;
    max-height: 92vh;
    display: grid;
    grid-template-columns: minmax(0, 1.45fr) minmax(260px, 0.85fr);
    overflow: hidden;
    border: 1px solid #1f2937;
  }

  .dg-lb-stage {
    background: #0f172a;
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
    min-height: 320px;
    max-height: 92vh;
    padding: 20px;
  }

  .dg-lb-stage img {
    max-width: 100%;
    max-height: 82vh;
    object-fit: contain;
    display: block;
  }

  .dg-lb-nav {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    background: rgba(15, 23, 42, 0.7);
    color: #ffffff;
    border: 1px solid rgba(255, 255, 255, 0.25);
    width: 40px;
    height: 40px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
  }

  .dg-lb-nav:hover {
    background: var(--accent, #ea580c);
    border-color: var(--accent, #ea580c);
  }

  .dg-lb-nav--prev { left: 12px; }
  .dg-lb-nav--next { right: 12px; }

  .dg-lb-info {
    padding: 24px;
    display: flex;
    flex-direction: column;
    gap: 12px;
    overflow-y: auto;
    max-height: 92vh;
  }

  .dg-lb-top {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 12px;
  }

  .dg-lb-close {
    background: none;
    border: 1px solid #e5e7eb;
    width: 36px;
    height: 36px;
    cursor: pointer;
    color: #374151;
    flex-shrink: 0;
  }

  .dg-lb-close:hover {
    background: #111827;
    color: #ffffff;
    border-color: #111827;
  }

  .dg-lb-title {
    margin: 0;
    font-size: 1.35rem;
    font-weight: 700;
    line-height: 1.25;
  }

  .dg-lb-meta {
    font-size: 0.85rem;
    color: #6b7280;
  }

  .dg-lb-desc {
    margin: 4px 0 0;
    font-size: 0.95rem;
    line-height: 1.65;
    color: #374151;
    white-space: pre-wrap;
  }

  .dg-lb-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: auto;
    padding: 10px 16px;
    background: var(--accent, #ea580c);
    color: #ffffff;
    text-decoration: none;
    font-weight: 600;
    font-size: 0.9rem;
    width: fit-content;
  }

  @media (max-width: 820px) {
    .dg-lb-box {
      grid-template-columns: 1fr;
    }
    .dg-lb-stage {
      max-height: 52vh;
    }
    .dg-lb-stage img {
      max-height: 46vh;
    }
  }
</style>

<section class="dg-page">
  <div class="container">
    <header class="dg-head">
      <div>
        <span class="dg-kicker">Graphic Design</span>
        <h1 class="dg-title">Visual &amp; Graphic Designs</h1>
        <p class="dg-sub">Posters, brand marks, social visuals, UI art, and visual experiments. Click any piece to inspect it full-size.</p>
      </div>
      <div class="dg-count">
        <?php echo $designCount; ?> <?php echo $designCount === 1 ? 'piece' : 'pieces'; ?>
      </div>
    </header>

    <?php if (!empty($categoryCounts)): ?>
      <div class="dg-filters" role="tablist" aria-label="Filter designs by category">
        <button type="button" class="dg-filter-btn is-active" data-dg-filter="all">All (<?php echo $designCount; ?>)</button>
        <?php foreach ($categoryCounts as $cat => $cnt): ?>
          <button type="button" class="dg-filter-btn" data-dg-filter="<?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>">
            <?php echo htmlspecialchars($cat); ?> (<?php echo (int)$cnt; ?>)
          </button>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if (empty($lightboxItems)): ?>
      <div class="dg-empty">
        <i class="fa-solid fa-palette" aria-hidden="true"></i>
        <h2>Design gallery is ready</h2>
        <p>New computer graphic designs will appear here as soon as they are published from the admin cockpit.</p>
      </div>
    <?php else: ?>
      <div class="dg-grid" id="dg-grid">
        <?php foreach ($lightboxItems as $idx => $item): ?>
          <article
            class="dg-card"
            data-dg-index="<?php echo (int)$idx; ?>"
            data-dg-category="<?php echo htmlspecialchars($item['category'], ENT_QUOTES, 'UTF-8'); ?>"
            tabindex="0"
            role="button"
            aria-label="Open design: <?php echo htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?>"
          >
            <div class="dg-media">
              <img src="<?php echo htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8'); ?>" loading="lazy">
              <span class="dg-badge"><?php echo htmlspecialchars($item['category']); ?></span>
              <?php if ($item['featured']): ?>
                <span class="dg-badge dg-badge--featured">Featured</span>
              <?php endif; ?>
            </div>
            <div class="dg-body">
              <h2 class="dg-card-title"><?php echo htmlspecialchars($item['title']); ?></h2>
              <?php if ($item['description'] !== ''): ?>
                <p class="dg-card-desc"><?php echo htmlspecialchars($item['description']); ?></p>
              <?php endif; ?>
              <?php if (!empty($item['tools'])): ?>
                <div class="dg-tools">
                  <?php foreach (array_slice($item['tools'], 0, 4) as $tool): ?>
                    <span class="dg-tool"><?php echo htmlspecialchars($tool); ?></span>
                  <?php endforeach; ?>
                </div>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<div class="dg-lightbox" id="dg-lightbox" role="dialog" aria-modal="true" aria-labelledby="dg-lb-title" hidden>
  <div class="dg-lb-box">
    <div class="dg-lb-stage">
      <button type="button" class="dg-lb-nav dg-lb-nav--prev" id="dg-lb-prev" aria-label="Previous design"><i class="fa-solid fa-chevron-left"></i></button>
      <img id="dg-lb-img" src="" alt="">
      <button type="button" class="dg-lb-nav dg-lb-nav--next" id="dg-lb-next" aria-label="Next design"><i class="fa-solid fa-chevron-right"></i></button>
    </div>
    <div class="dg-lb-info">
      <div class="dg-lb-top">
        <div>
          <span class="dg-kicker" id="dg-lb-cat" style="margin-bottom:4px;"></span>
          <h2 class="dg-lb-title" id="dg-lb-title"></h2>
        </div>
        <button type="button" class="dg-lb-close" id="dg-lb-close" aria-label="Close viewer"><i class="fa-solid fa-xmark"></i></button>
      </div>
      <div class="dg-lb-meta" id="dg-lb-meta"></div>
      <div class="dg-tools" id="dg-lb-tools"></div>
      <p class="dg-lb-desc" id="dg-lb-desc"></p>
      <a class="dg-lb-link" id="dg-lb-link" href="#" target="_blank" rel="noopener" hidden>
        Open full project <i class="fa-solid fa-arrow-up-right-from-square"></i>
      </a>
    </div>
  </div>
</div>

<script>
(function () {
  var items = <?php echo json_encode($lightboxItems, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP); ?>;
  var currentIdx = -1;

  var lb = document.getElementById('dg-lightbox');
  var lbImg = document.getElementById('dg-lb-img');
  var lbCat = document.getElementById('dg-lb-cat');
  var lbTitle = document.getElementById('dg-lb-title');
  var lbMeta = document.getElementById('dg-lb-meta');
  var lbTools = document.getElementById('dg-lb-tools');
  var lbDesc = document.getElementById('dg-lb-desc');
  var lbLink = document.getElementById('dg-lb-link');

  function openLightbox(idx) {
    if (!items[idx] || !lb) return;
    currentIdx = idx;
    var item = items[idx];
    lbImg.src = item.image;
    lbImg.alt = item.title;
    lbCat.textContent = item.category;
    lbTitle.textContent = item.title;

    var metaParts = [];
    if (item.client) metaParts.push(item.client);
    if (item.date) metaParts.push(item.date);
    lbMeta.textContent = metaParts.join(' · ');

    lbTools.innerHTML = '';
    (item.tools || []).forEach(function (t) {
      var span = document.createElement('span');
      span.className = 'dg-tool';
      span.textContent = t;
      lbTools.appendChild(span);
    });

    lbDesc.textContent = item.description || '';
    if (item.external_url) {
      lbLink.href = item.external_url;
      lbLink.removeAttribute('hidden');
    } else {
      lbLink.setAttribute('hidden', '');
    }

    lb.removeAttribute('hidden');
    lb.classList.add('is-open');
    document.body.style.overflow = 'hidden';
  }

  function closeLightbox() {
    if (!lb) return;
    lb.classList.remove('is-open');
    lb.setAttribute('hidden', '');
    document.body.style.overflow = '';
  }

  function stepLightbox(delta) {
    if (!items.length || currentIdx < 0) return;
    openLightbox((currentIdx + delta + items.length) % items.length);
  }

  document.querySelectorAll('.dg-card').forEach(function (card) {
    var idx = parseInt(card.getAttribute('data-dg-index') || '-1', 10);
    card.addEventListener('click', function () { openLightbox(idx); });
    card.addEventListener('keydown', function (e) {
      if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        openLightbox(idx);
      }
    });
  });

  document.querySelectorAll('[data-dg-filter]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('[data-dg-filter]').forEach(function (b) { b.classList.remove('is-active'); });
      btn.classList.add('is-active');
      var filter = btn.getAttribute('data-dg-filter') || 'all';
      document.querySelectorAll('.dg-card').forEach(function (card) {
        var cat = card.getAttribute('data-dg-category') || '';
        if (filter === 'all' || cat === filter) {
          card.removeAttribute('hidden');
        } else {
          card.setAttribute('hidden', '');
        }
      });
    });
  });

  if (lb) {
    lb.addEventListener('click', function (e) {
      if (e.target === lb || e.target.closest('#dg-lb-close')) {
        closeLightbox();
      } else if (e.target.closest('#dg-lb-prev')) {
        stepLightbox(-1);
      } else if (e.target.closest('#dg-lb-next')) {
        stepLightbox(1);
      }
    });
  }

  document.addEventListener('keydown', function (e) {
    if (!lb || !lb.classList.contains('is-open')) return;
    if (e.key === 'Escape') closeLightbox();
    if (e.key === 'ArrowLeft') stepLightbox(-1);
    if (e.key === 'ArrowRight') stepLightbox(1);
  });
})();
</script>

<?php require_once __DIR__ . '/footer.php'; ?>
