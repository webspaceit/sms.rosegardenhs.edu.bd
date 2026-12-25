<?php
use App\Core\View;
use App\Core\Url;
$backText = static fn (string $key, string $default): string => array_key_exists($key, $schoolSettings) ? trim((string) $schoolSettings[$key]) : $default;
$backColor = static function (string $key, string $default) use ($schoolSettings): string {
    $value = strtoupper(trim((string) ($schoolSettings[$key] ?? '')));
    $templateColor = match ($key) {
        'id_card_back_terms_heading_color' => 'primary',
        'id_card_back_footer_color' => 'footer',
        'id_card_back_decoration_color' => 'decoration',
        default => null,
    };
    $savedTemplate = (int) ($schoolSettings[$key . '_template'] ?? 0);
    if ($templateColor !== null && $savedTemplate > 0 && \App\Core\IdCardDesign::valid($savedTemplate)) {
        $savedDefault = strtoupper((string) (\App\Core\IdCardDesign::colorsFor($savedTemplate, $schoolSettings)[$templateColor] ?? ''));
        if ($value === $savedDefault) return $default;
    } elseif ($value === '#285B36' && $templateColor !== null) {
        return $default;
    }
    return preg_match('/^#[0-9A-F]{6}$/', $value) ? $value : $default;
};
$footerCampus = $backText('id_card_back_footer_campus', '') ?: ($campusName ?: 'Main Campus');
$legacyFooterContact = array_values(array_filter([
    trim((string) ($schoolSettings['id_card_back_footer_address'] ?? '')) ?: trim((string) ($schoolSettings['school_address'] ?? '')),
    trim((string) ($schoolSettings['id_card_back_footer_email'] ?? '')) ?: trim((string) ($schoolSettings['school_email'] ?? '')),
    trim((string) ($schoolSettings['id_card_back_footer_phone'] ?? '')) ?: trim((string) ($schoolSettings['school_phone'] ?? '')),
]));
$footerContact = $backText('id_card_back_footer_contact', '') ?: implode(' · ', $legacyFooterContact);
$backSchoolName = $backText('id_card_back_school_name', '') ?: $schoolName;
$backLogoPath = trim((string) ($schoolSettings['id_card_back_logo'] ?? ''));
$backLogoUrl = $backLogoPath !== ''
    ? Url::to('/uploads/file?path=' . rawurlencode($backLogoPath))
    : $logoUrl;
$backPrimary = $templateColors['primary'];
$backAccent = $templateColors['accent'];
$staffClassicBack = $template === 1 && in_array($cardType, ['teacher', 'staff'], true);
if ($staffClassicBack) {
    $backPrimary = $staffClassicPrimary;
    $backAccent = $staffClassicAccent;
}
$backDecoration = $backColor('id_card_back_decoration_color', $templateColors['decoration']);
$backHeader = $backPrimary;
$backCurve = $backAccent;
$backHeaderText = $staffClassicBack ? $staffClassicOnPrimary : $onPrimary;
$backBody = $backColor('id_card_back_body_color', '#FFFFFF');
$backTermsHeading = $backColor('id_card_back_terms_heading_color', $backPrimary);
$backTermsHeadingText = $backColor('id_card_back_terms_heading_text_color', $onPrimary);
$backTermsText = $backColor('id_card_back_terms_text_color', '#000000');
$backRails = $backColor('id_card_back_rails_color', $backPrimary);
$backSignatureText = $backColor('id_card_back_signature_text_color', '#000000');
$backFooter = $staffClassicBack
    ? (($schoolSettings['id_card_staff_classic_custom_footer'] ?? '0') === '1'
        ? $staffClassicColor('id_card_staff_classic_footer_color', $staffClassicPrimary)
        : $staffClassicPrimary)
    : ($template === 1 && ($schoolSettings['id_card_back_classic_custom_footer'] ?? '0') !== '1'
        ? $backPrimary
        : $backColor('id_card_back_footer_color', $templateColors['footer']));
if ($staffClassicBack && strtoupper($backRails) === '#285B36') $backRails = $staffClassicPrimary;
$backFooterText = $onColor($backFooter);
$backPin = $backColor('id_card_back_pin_color', '#FFFFFF');
$useTypeBackColors = in_array($cardType, ['student', 'teacher', 'staff'], true) && ($schoolSettings["id_card_{$cardType}_back_custom_colors"] ?? '0') === '1';
if ($useTypeBackColors) {
    $defaults = \App\Core\IdCardDesign::backColorDefaults($template, $schoolSettings, $cardType);
    $typeBackColor = static function (string $part) use ($schoolSettings, $cardType, $defaults): string {
        $value = (string) ($schoolSettings["id_card_{$cardType}_back_{$part}_color"] ?? '');
        return preg_match('/^#[0-9a-f]{6}$/i', $value) ? $value : $defaults[$part];
    };
    $backHeader = $typeBackColor('header');
    $backCurve = $typeBackColor('trim');
    $backHeaderText = $onColor($backHeader);
    $backBody = $typeBackColor('body');
    $backTermsHeading = $typeBackColor('heading');
    $backTermsHeadingText = $typeBackColor('heading_text');
    $backTermsText = $typeBackColor('terms');
    $backRails = $typeBackColor('rails');
    $backSignatureText = $typeBackColor('signature');
    $backFooter = $typeBackColor('footer');
    $backFooterText = $onColor($backFooter);
    $backDecoration = $typeBackColor('decoration');
    $backPin = $typeBackColor('pin');
} elseif (in_array($cardType, ['student', 'teacher', 'staff'], true)) {
    // Follow the selected template unless this card type has custom back colors enabled.
    $backTermsHeading = $backHeader;
    $backTermsHeadingText = $onColor($backTermsHeading);
    $backFooter = $backHeader;
    $backFooterText = $onColor($backFooter);
}
$backSchoolLength = function_exists('mb_strlen') ? mb_strlen($backSchoolName, 'UTF-8') : strlen($backSchoolName);
$backSchoolTypography = \App\Core\IdCardTypography::style($schoolSettings, max(3.1, min($staffClassicBack ? 6.2 : 5.1, ($staffClassicBack ? 220 : 185) / max(1, $backSchoolLength))), 'id_card_back_school');
$backHeadingTypography = \App\Core\IdCardTypography::style($schoolSettings, 13 / 2.8, 'id_card_back_heading');
$backTermsTypography = \App\Core\IdCardTypography::style($schoolSettings, 11 / 2.8, 'id_card_back_terms');
$backSignatureTypography = \App\Core\IdCardTypography::style($schoolSettings, 9 / 2.8, 'id_card_back_signature');
$backFooterTypography = \App\Core\IdCardTypography::style($schoolSettings, 9 / 2.8, 'id_card_back_footer');
$backFooterAddressTypography = \App\Core\IdCardTypography::style($schoolSettings, 9 / 2.8, 'id_card_back_footer_address');
$backDecorationId = 'back-decoration-' . (int) $student['id'] . '-' . (int) $template;
$backOrnamentPattern = $template >= 30 ? \App\Core\IdCardOrnament::design($template)[2] : '';
$studentQr = '';
$customQrContent = $backText('id_card_back_qr_content', '');
$customBackQrPath = trim((string) ($schoolSettings['id_card_back_qr'] ?? ''));
if ($customQrContent !== '') {
    try {
        $studentQr = (new \App\Core\QrCode())->toDataUri($customQrContent);
    } catch (\InvalidArgumentException) {
        $studentQr = '';
    }
}
if ($studentQr === '' && $customBackQrPath !== '') {
    $studentQr = Url::to('/uploads/file?path=' . rawurlencode($customBackQrPath));
} elseif ($studentQr === '') {
    $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
    if (!preg_match('/\A(?:[A-Za-z0-9.-]+|\[[A-Fa-f0-9:]+\])(?::[0-9]{1,5})?\z/D', $host)) $host = 'localhost';
    $scheme = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off') ? 'https' : 'http';
    try {
        $qrPath = match ($cardType) {
            'teacher' => '/teachers/view?id=' . (int) $student['id'],
            'staff' => '/staff-id-cards?person_id=' . (int) $student['id'],
            default => '/students/view?id=' . (int) $student['id'],
        };
        $studentQr = (new \App\Core\QrCode())->toDataUri($scheme . '://' . $host . Url::to($qrPath));
    } catch (\InvalidArgumentException) {
        $studentQr = '';
    }
}
?>
<article class="student-id-card student-id-card-back<?= $template >= 30 ? ' card-ornament' : '' ?>" data-back-template="<?= (int) $template ?>" style="--card-primary:<?= View::escape($backHeader) ?>;--card-accent:<?= View::escape($backCurve) ?>;--card-foil:<?= View::escape($backDecoration) ?>;--card-pale:<?= View::escape($backBody) ?>;--card-on-primary:<?= View::escape($backHeaderText) ?>;--card-readable-ink:<?= View::escape($cardInk) ?>;--card-readable-title:<?= View::escape($cardTitle) ?>;--card-footer:<?= View::escape($backFooter) ?>;--card-footer-ink:<?= View::escape($backFooterText) ?>;--back-body:<?= View::escape($backBody) ?>;--back-terms-heading:<?= View::escape($backTermsHeading) ?>;--back-terms-heading-text:<?= View::escape($backTermsHeadingText) ?>;--back-terms-text:<?= View::escape($backTermsText) ?>;--back-rails:<?= View::escape($backRails) ?>;--back-signature-text:<?= View::escape($backSignatureText) ?>;--back-pin:<?= View::escape($backPin) ?>">
    <?php if ($template !== 1): ?><svg class="card-back-decoration" viewBox="0 0 200 300" preserveAspectRatio="none" aria-hidden="true">
        <defs><pattern id="<?= View::escape($backDecorationId) ?>" width="<?= $template >= 30 ? '24' : '8' ?>" height="<?= $template >= 30 ? '24' : '8' ?>" patternUnits="userSpaceOnUse"<?= $template >= 30 ? '' : ' patternTransform="rotate(45)"' ?>>
            <?php if ($template >= 30): ?><g stroke="var(--card-foil)" stroke-width=".8" fill="none">
                <?php switch ($backOrnamentPattern): case 'diamond': ?><path d="M12 0 24 12 12 24 0 12Z M12 5 19 12 12 19 5 12Z"/><?php break; case 'trellis': ?><path d="M0 0 24 24M24 0 0 24M12 0 24 12 12 24 0 12Z"/><?php break; case 'mosaic': ?><path d="M0 0 14 0 24 14 12 24 0 14Z M0 14 14 0 12 24M14 0 24 14"/><?php break; case 'stars': ?><path d="M12 3 14 10 21 12 14 14 12 21 10 14 3 12 10 10Z"/><?php break; case 'petal': ?><path d="M12 12Q0 12 0 0Q12 0 12 12Q12 0 24 0Q24 12 12 12Q24 12 24 24Q12 24 12 12Q12 24 0 24Q0 12 12 12Z"/><?php break; case 'waves': ?><path d="M0 5Q6 0 12 5T24 5M0 13Q6 8 12 13T24 13M0 21Q6 16 12 21T24 21"/><?php break; case 'rays': ?><path d="M12 24 0 4M12 24 5 0M12 24 12 0M12 24 19 0M12 24 24 4"/><?php break; default: ?><path d="M0 12C0 0 14 0 14 8S3 17 4 10 10 5 10 10M24 12c0 12-14 12-14 4s11-9 10-2-6 5-6 0"/><?php endswitch; ?>
            </g><?php else: ?><path d="M0 0V8" stroke="var(--card-foil)" stroke-width="1.2"/><?php endif; ?>
        </pattern></defs>
        <rect x="3" y="3" width="194" height="294" rx="4" fill="none" stroke="var(--card-foil)" stroke-width="1.5"/>
        <path d="M5 108H14V258H5ZM186 108H195V258H186Z" fill="url(#<?= View::escape($backDecorationId) ?>)" opacity="<?= $template >= 30 ? '.38' : '.7' ?>"/>
    </svg><?php endif; ?>
    <?php if ($template === 1): ?>
        <header class="card-back-classic-heading<?= $staffClassicBack ? ' staff-classic-back-heading' : '' ?>" style="z-index:3;color:<?= View::escape($backHeaderText) ?>">
            <svg class="card-back-curve" viewBox="0 0 200 100" preserveAspectRatio="none" aria-hidden="true">
                <?php if ($staffClassicBack): ?>
                    <path d="M0 0H200V54Q100 142 0 54Z" fill="<?= View::escape($backCurve) ?>"/>
                    <path d="M0 0H200V51.5Q100 139.5 0 51.5Z" fill="<?= View::escape($backHeader) ?>"/>
                <?php else: ?>
                    <path d="M0 0H200V78Q100 100 0 78Z" fill="<?= View::escape($backCurve) ?>"/><path d="M0 0H200V75Q100 97 0 75Z" fill="<?= View::escape($backHeader) ?>"/>
                <?php endif; ?>
            </svg>
            <div class="card-school" style="<?= View::escape($backSchoolTypography) ?>"><?= View::escape($backSchoolName) ?></div>
            <img class="card-logo" src="<?= View::escape($backLogoUrl) ?>" alt="">
        </header>
        <div class="card-back-classic-rails" aria-hidden="true"></div>
        <?php require __DIR__ . '/id-card-back-terms.php'; ?>
        <?php if ($studentQr !== ''): ?><img class="card-back-qr" src="<?= View::escape($studentQr) ?>" alt="Back QR code"><?php endif; ?>
        <div class="card-back-signature card-back-classic-signature" style="color:var(--back-signature-text);<?= View::escape($backSignatureTypography) ?>">
            <?php if ($signaturePath !== ''): ?><img src="<?= View::escape(Url::to('/uploads/file?path=' . rawurlencode($signaturePath))) ?>" alt="Authorized signature"><?php else: ?><span class="signature-rule"></span><?php endif; ?>
            <?php $signatureLabel = $backText('id_card_back_signature_label', 'Authorized Signature'); $signatureRole = $backText('id_card_back_signature_role', 'Headteacher'); ?>
            <?php if ($signatureLabel !== ''): ?><strong><?= View::escape($signatureLabel) ?></strong><?php endif; ?>
            <?php if ($signatureRole !== ''): ?><span><?= View::escape($signatureRole) ?></span><?php endif; ?>
        </div>
        <footer class="card-back-classic-footer">
                <svg class="card-back-classic-pin classic-back-pin" viewBox="0 0 40 40" aria-hidden="true">
                    <path fill="currentColor" d="M20 2C12.8 2 7 7.7 7 14.8c0 8 9.2 17.2 12 20 .6.6 1.4.6 2 0 2.8-2.8 12-12 12-20C33 7.7 27.2 2 20 2Zm0 7a5.5 5.5 0 1 1 0 11 5.5 5.5 0 0 1 0-11Z" fill-rule="evenodd"/>
                    <ellipse cx="20" cy="35" rx="13" ry="3" fill="none" stroke="currentColor" stroke-width="2"/>
                </svg>
            <div class="card-back-classic-footer-text" style="color:var(--card-footer-ink);<?= View::escape($backFooterTypography) ?>">
                <strong style="<?= View::escape($backFooterTypography) ?>"><?= View::escape($footerCampus) ?></strong>
                <?php if ($footerContact !== ''): ?><span style="<?= View::escape($backFooterAddressTypography) ?>"><?= View::escape($footerContact) ?></span><?php endif; ?>
            </div>
        </footer>
    <?php else: ?>
        <header class="card-back-heading">
            <?php if ($template >= 30 && $useTypeBackColors): ?>
                <?php [$ornamentHeading] = \App\Core\IdCardOrnament::design($template); ?>
                <svg class="card-heading-art" viewBox="0 0 200 100" preserveAspectRatio="none" aria-hidden="true">
                    <path d="<?= $ornamentHeading ?>" fill="<?= View::escape($backHeader) ?>" stroke="<?= View::escape($backCurve) ?>" stroke-width="2"/>
                    <path d="<?= $ornamentHeading ?>" fill="url(#<?= View::escape($backDecorationId) ?>)" opacity=".22"/>
                </svg>
            <?php elseif ($template >= 30): [$ornamentHeading] = \App\Core\IdCardOrnament::design($template); require __DIR__ . '/id-card-ornament-heading.php'; ?>
            <?php elseif ($template !== 21): ?>
                <?php $frontPrimary = $primary; $frontAccent = $accent; $primary = $backHeader; $accent = $backCurve; require __DIR__ . '/id-card-heading-art.php'; $primary = $frontPrimary; $accent = $frontAccent; ?>
            <?php else: ?><svg class="card-heading-art" viewBox="0 0 200 100" preserveAspectRatio="none" aria-hidden="true"><path d="M0 0H200V100H0Z" fill="var(--card-primary)"/></svg><?php endif; ?>
            <img class="card-back-logo" src="<?= View::escape($backLogoUrl) ?>" alt="">
            <div class="card-back-school" style="<?= View::escape($backSchoolTypography) ?>"><?= View::escape($backSchoolName) ?></div>
        </header>
        <?php require __DIR__ . '/id-card-back-terms.php'; ?>
        <?php if ($studentQr !== ''): ?><img class="card-back-qr" src="<?= View::escape($studentQr) ?>" alt="Back QR code"><?php endif; ?>
        <div class="card-back-signature" style="color:var(--back-signature-text);<?= View::escape($backSignatureTypography) ?>">
            <?php if ($signaturePath !== ''): ?><img src="<?= View::escape(Url::to('/uploads/file?path=' . rawurlencode($signaturePath))) ?>" alt="Authorized signature"><?php else: ?><span class="signature-rule"></span><?php endif; ?>
            <?php $signatureLabel = $backText('id_card_back_signature_label', 'Authorized Signature'); $signatureRole = $backText('id_card_back_signature_role', 'Headteacher'); ?>
            <?php if ($signatureLabel !== ''): ?><strong><?= View::escape($signatureLabel) ?></strong><?php endif; ?><?php if ($signatureRole !== ''): ?><span><?= View::escape($signatureRole) ?></span><?php endif; ?>
        </div>
        <footer class="card-back-footer" style="color:var(--card-footer-ink);<?= View::escape($backFooterTypography) ?>">
            <?php if ($template !== 21): ?>
                <?php require __DIR__ . '/id-card-back-footer-art.php'; ?>
            <?php endif; ?>
            <strong style="<?= View::escape($backFooterTypography) ?>"><?= View::escape($footerCampus) ?></strong>
            <?php if ($footerContact !== ''): ?><span style="<?= View::escape($backFooterAddressTypography) ?>"><?= View::escape($footerContact) ?></span><?php endif; ?>
        </footer>
    <?php endif; ?>
</article>
