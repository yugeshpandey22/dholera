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
$plainExcerpt = trim(preg_replace('/\s+/', ' ', strip_tags(str_replace(['## ', '- '], '', $postContent))));
if (strlen($plainExcerpt) > 158) {
    $plainExcerpt = substr($plainExcerpt, 0, 155) . '...';
}

$PAGE_TITLE       = $postTitle . ' | Dholera Smart City Plots';
$PAGE_DESCRIPTION = $plainExcerpt ?: ($postTitle . ' - Latest ground development, infrastructure updates and verified plot opportunities in Dholera Smart City (SIR), Gujarat.');
$PAGE_KEYWORDS    = $postTitle . ', Dholera Smart City plots, Dholera ground development, Dholera SIR updates, Plots for sale in Dholera';
$PAGE_CANONICAL   = $CANONICAL_URL . 'update/' . rawurlencode((string)($post['slug'] ?? ''));
$PAGE_IMAGE       = str_starts_with($postImg, 'http') ? $postImg : ($CANONICAL_URL . ltrim($postImg, '/'));
$ACTIVE_NAV       = 'gallery';

require_once __DIR__ . '/includes/header.php';
?>

<main class="gallery-detail-main">
  <!-- Breadcrumb & Header Banner -->
  <section class="gallery-detail-hero">
    <div class="container">
      <div class="gd-breadcrumbs">
        <a href="<?php echo $BASE_URI; ?>"><i class="fa-solid fa-house"></i> Home</a>
        <i class="fa-solid fa-chevron-right"></i>
        <a href="<?php echo $BASE_URI; ?>#gallery">Project Gallery &amp; Updates</a>
        <i class="fa-solid fa-chevron-right"></i>
        <span><?php echo htmlspecialchars($postTitle); ?></span>
      </div>

      <div class="gd-meta-row">
        <span class="gd-cat-pill"><i class="fa-solid fa-layer-group"></i> <?php echo htmlspecialchars($postCat); ?></span>
        <span class="gd-date-pill"><i class="fa-regular fa-calendar"></i> <?php echo htmlspecialchars($postDate); ?></span>
      </div>

      <h1 class="gd-title"><?php echo htmlspecialchars($postTitle); ?></h1>
    </div>
  </section>

  <!-- Main Content & Sidebar -->
  <section class="gallery-detail-body">
    <div class="container">
      <div class="gd-layout-grid">
        <!-- Left: Featured Image + Full Article -->
        <article class="gd-article-card">
          <div class="gd-featured-img-wrap">
            <img src="<?php echo htmlspecialchars($postImg); ?>" alt="<?php echo htmlspecialchars($postTitle); ?>" class="gd-featured-img">
          </div>

          <div class="gd-article-content">
            <?php echo renderGalleryArticleHtml($postContent); ?>

            <div class="gd-bottom-actions">
              <a href="<?php echo $WHATSAPP_LINK; ?>" target="_blank" rel="noopener noreferrer" class="btn btn-whatsapp">
                <i class="fa-brands fa-whatsapp"></i> <span>Get Latest Plot Rates on WhatsApp</span>
              </a>
              <a href="<?php echo $PHONE_TEL; ?>" class="btn btn-call">
                <i class="fa-solid fa-phone"></i> <span>Call Specialist: <?php echo htmlspecialchars($PHONE_DISPLAY); ?></span>
              </a>
              <a href="<?php echo $BASE_URI; ?>#gallery" class="gd-back-link">
                <i class="fa-solid fa-arrow-left"></i> Back to All Updates
              </a>
            </div>
          </div>
        </article>

        <!-- Right Sidebar: Direct Inquiry Box + Related Updates -->
        <aside class="gd-sidebar">
          <div class="gd-cta-box">
            <span class="gd-cta-badge"><i class="fa-solid fa-shield-halved"></i> Verified Dholera Plots</span>
            <h3>Interested in Dholera SIR Plots?</h3>
            <p>Explore 100% NA-approved Residential Plots (from ₹12,450/yd) &amp; Industrial Plots (from ₹8,950/yd) with immediate registry.</p>
            <a href="<?php echo $WHATSAPP_LINK; ?>" target="_blank" rel="noopener noreferrer" class="gd-btn-wa">
              <i class="fa-brands fa-whatsapp"></i> WhatsApp for Brochure &amp; Price
            </a>
            <a href="<?php echo $PHONE_TEL; ?>" class="gd-btn-call">
              <i class="fa-solid fa-phone-volume"></i> Direct Call: <?php echo htmlspecialchars($PHONE_DISPLAY); ?>
            </a>
          </div>

          <?php
            $otherPosts = array_values(array_filter($allPosts, function ($item) use ($post) {
                return ($item['id'] ?? '') !== ($post['id'] ?? '');
            }));
          ?>
          <?php if (!empty($otherPosts)): ?>
            <div class="gd-related-card">
              <h4 class="gd-related-title"><i class="fa-solid fa-newspaper"></i> More Dholera Updates</h4>
              <div class="gd-related-list">
                <?php foreach (array_slice($otherPosts, 0, 5) as $rel):
                  $relUrl = getGalleryPostUrl($rel, $BASE_URI);
                ?>
                  <a href="<?php echo htmlspecialchars($relUrl); ?>" class="gd-related-item">
                    <img src="<?php echo htmlspecialchars((string)($rel['image'] ?? 'assets/images/dholera-hero.jpg')); ?>" alt="<?php echo htmlspecialchars((string)($rel['title'] ?? '')); ?>">
                    <div>
                      <span class="gd-rel-cat"><?php echo htmlspecialchars((string)($rel['category'] ?? 'Update')); ?></span>
                      <span class="gd-rel-name"><?php echo htmlspecialchars((string)($rel['title'] ?? '')); ?></span>
                    </div>
                  </a>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>
        </aside>
      </div>
    </div>
  </section>
</main>

<?php
require_once __DIR__ . '/includes/footer.php';
?>
