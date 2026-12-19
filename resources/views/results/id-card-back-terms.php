<?php use App\Core\View; ?>
<main class="card-back-terms<?= $template === 1 ? ' card-back-classic-terms' : '' ?>" style="color:var(--back-terms-text);<?= View::escape($backTermsTypography) ?>">
    <?php $backHeading = $backText('id_card_back_terms_heading', 'Terms & Conditions'); if ($backHeading !== ''): ?><h2 style="background:var(--back-terms-heading);color:var(--back-terms-heading-text);<?= View::escape($backHeadingTypography) ?>"><?= View::escape($backHeading) ?></h2><?php endif; ?>
    <ol>
        <?php foreach (range(1, 5) as $termNumber): $term = $backText('id_card_back_term_' . $termNumber, [1 => 'This card is the property of the institution and is non-transferable.', 2 => 'Students must wear this ID card visibly while on campus.', 3 => 'Loss of this card must be reported immediately to the office.', 4 => 'If found, please return it to the school office.', 5 => 'Misuse or alteration of this card is strictly prohibited.'][$termNumber]); if ($term !== ''): ?><li><?= View::escape($term) ?></li><?php endif; endforeach; ?>
    </ol>
</main>
