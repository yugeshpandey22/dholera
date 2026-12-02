<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/gallery_helper.php';

$slugParam = trim((string)($_GET['slug'] ?? $_GET['id'] ?? ''));
$allPosts  = getGalleryPosts();
$post      = findGalleryPost($slugParam);

if (!$post && !empty($allPosts)) {
    $post = $allPosts[0];
}

if (!$post) {
    header('Location: ' . $BASE_URI . '#gallery');
    exit;
}

$postTitle   = (string)($post['title'] ?? 'Dholera Smart City Update');
$postCat     = (string)($post['category'] ?? 'Dholera Ground Development');
$postDate    = (string)($post['created_at'] ?? date('d-M-Y'));
$postImg     = (string)($post['image'] ?? 'assets/images/dholera-hero.jpg');
$postContent = (string)($post['content'] ?? '');
$midImages   = is_array($post['mid_images'] ?? null) ? $post['mid_images'] : [];
$sections    = is_array($post['sections'] ?? null) ? $post['sections'] : [];
$tocItems    = extractGalleryToc($postContent, $sections);

$excerptSource = $postContent;
if ($excerptSource === '' && !empty($sections)) {
    $excerptSource = (string)($sections[0]['heading'] ?? '') . ' ' . (string)($sections[0]['content'] ?? '');
}
$plainExcerpt = trim(preg_replace('/\s+/', ' ', strip_tags(preg_replace('/\[\[img:[^\]]+\]\]/', '', str_replace(['## ', '### ', '- ', '**'], '', $excerptSource)))));
if (strlen($plainExcerpt) > 158) {
    $plainExcerpt = substr($plainExcerpt, 0, 155) . '...';
}

$PAGE_TITLE       = $postTitle . ' | Dholera Smart City Plots';
$PAGE_DESCRIPTION = $plainExcerpt ?: ($postTitle . ' - Latest ground development, infrastructure updates and verified plot opportunities in Dholera Smart City (SIR), Gujarat.');
$PAGE_KEYWORDS    = $postTitle . ', Dholera Smart City plots, Dholera ground development, Dholera SIR updates, Plots for sale in Dholera';
$PAGE_CANONICAL   = $CANONICAL_URL . 'gallery-detail.php?slug=' . rawurlencode((string)($post['slug'] ?? ''));
$PAGE_IMAGE       = str_starts_with($postImg, 'http') ? $postImg : ($CANONICAL_URL . ltrim($postImg, '/'));
$ACTIVE_NAV       = 'gallery';

require_once __DIR__ . '/includes/header.php';
?>

<main class="editorial-detail-main">
  <div class="container">
    <!-- Clean Breadcrumbs -->
    <nav class="ed-breadcrumbs" aria-label="Breadcrumb">
      <a href="<?php echo $BASE_URI; ?>">Home</a>
      <span>&raquo;</span>
      <a href="<?php echo $BASE_URI; ?>#gallery"><?php echo htmlspecialchars($postCat); ?></a>
      <span>&raquo;</span>
      <span class="ed-bc-current"><?php echo htmlspecialchars($postTitle); ?></span>
    </nav>

    <div class="ed-layout-grid">
      <!-- Left Main Editorial Column -->
      <div class="ed-main-col">
        <article class="ed-article-box">
          <!-- Top Featured Image -->
          <div class="ed-featured-wrap">
            <img src="<?php echo htmlspecialchars($postImg); ?>" alt="<?php echo htmlspecialchars($postTitle); ?>" class="ed-featured-img">
          </div>

          <!-- Editorial Header: Title & Meta -->
          <header class="ed-article-header">
            <div class="ed-meta-row">
              <span class="ed-cat-tag"><i class="fa-regular fa-folder-open"></i> <?php echo htmlspecialchars($postCat); ?></span>
              <span class="ed-date-tag"><i class="fa-regular fa-calendar"></i> <?php echo htmlspecialchars($postDate); ?></span>
            </div>
            <h1 class="ed-h1-title"><?php echo htmlspecialchars($postTitle); ?></h1>
          </header>

          <!-- Auto Table of Contents (if headings exist) -->
          <?php if (!empty($tocItems)): ?>
            <div class="ed-toc-box">
              <div class="ed-toc-title"><i class="fa-solid fa-list-ul"></i> Table of Contents</div>
              <ol class="ed-toc-list">
                <?php foreach ($tocItems as $tItem): ?>
                  <li><a href="#<?php echo htmlspecialchars($tItem['id']); ?>"><?php echo htmlspecialchars($tItem['label']); ?></a></li>
                <?php endforeach; ?>
              </ol>
            </div>
          <?php endif; ?>

          <!-- Main Body Content + Sections + Mid-Article Images -->
          <div class="ed-entry-content">
            <?php echo renderGalleryArticleHtml($postContent, $midImages, $sections); ?>
          </div>

          <!-- Editorial Bottom Inquiry Strip -->
          <div class="ed-bottom-cta">
            <div class="ed-bottom-cta-text">
              <strong>Looking for NA-Approved Plots in Dholera Smart City?</strong>
              <span>Get latest price sheet, layout maps &amp; free guided site visit details.</span>
            </div>
            <div class="ed-bottom-cta-btns">
              <a href="<?php echo $WHATSAPP_LINK; ?>" target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp">
                <i class="fa-brands fa-whatsapp"></i> WhatsApp Now
              </a>
              <a href="<?php echo $PHONE_TEL; ?>" class="btn btn-call">
                <i class="fa-solid fa-phone"></i> <?php echo htmlspecialchars($PHONE_DISPLAY); ?>
              </a>
            </div>
          </div>
        </article>

        <!-- Related Posts Grid (3-Column with Orange Read More like Reference) -->
        <?php
          $otherPosts = array_values(array_filter($allPosts, function ($item) use ($post) {
              return ($item['id'] ?? '') !== ($post['id'] ?? '');
          }));
        ?>
        <?php if (!empty($otherPosts)): ?>
          <section class="ed-related-section">
            <h2 class="ed-related-heading">Related Posts</h2>
            <div class="ed-related-grid">
              <?php foreach (array_slice($otherPosts, 0, 3) as $rel):
                $relUrl   = getGalleryPostUrl($rel, $BASE_URI);
                $relTitle = (string)($rel['title'] ?? '');
                $relImg   = (string)($rel['image'] ?? 'assets/images/dholera-hero.jpg');
              ?>
                <article class="gallery-update-card">
                  <a href="<?php echo htmlspecialchars($relUrl); ?>" class="guc-img-link">
                    <img src="<?php echo htmlspecialchars($relImg); ?>" alt="<?php echo htmlspecialchars($relTitle); ?>" class="guc-img" loading="lazy">
                  </a>
                  <div class="guc-body">
                    <h3 class="guc-title"><a href="<?php echo htmlspecialchars($relUrl); ?>"><?php echo htmlspecialchars($relTitle); ?></a></h3>
                    <div class="guc-footer">
                      <a href="<?php echo htmlspecialchars($relUrl); ?>" class="btn-read-more">Read More</a>
                    </div>
                  </div>
                </article>
              <?php endforeach; ?>
            </div>
          </section>
        <?php endif; ?>
      </div>

      <!-- Right Sticky Sidebar -->
      <aside class="ed-sidebar">
        <div class="ed-side-card ed-side-cta">
          <span class="ed-side-badge"><i class="fa-solid fa-shield-halved"></i> Dholera SIR Advisory</span>
          <h3>Request a Call Back</h3>
          <p>Explore verified Residential Plots (from ₹12,450/yd) &amp; Industrial Plots (from ₹8,950/yd) with 100% clear title &amp; immediate registry.</p>
          <a href="<?php echo $WHATSAPP_LINK; ?>" target="_blank" rel="noopener noreferrer" class="ed-side-btn-wa">
            <i class="fa-brands fa-whatsapp"></i> Get Price &amp; Brochure on WhatsApp
          </a>
          <a href="<?php echo $PHONE_TEL; ?>" class="ed-side-btn-call">
            <i class="fa-solid fa-phone-volume"></i> Call: <?php echo htmlspecialchars($PHONE_DISPLAY); ?>
          </a>
        </div>

        <div class="ed-side-card">
          <h4 class="ed-side-heading">Recent Updates &amp; Guides</h4>
          <ul class="ed-side-links">
            <?php foreach (array_slice($allPosts, 0, 6) as $sp):
              $spUrl = getGalleryPostUrl($sp, $BASE_URI);
            ?>
              <li>
                <a href="<?php echo htmlspecialchars($spUrl); ?>">
                  <i class="fa-solid fa-angle-right"></i>
                  <span><?php echo htmlspecialchars((string)($sp['title'] ?? '')); ?></span>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        </div>
      </aside>
    </div>
  </div>
</main>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
