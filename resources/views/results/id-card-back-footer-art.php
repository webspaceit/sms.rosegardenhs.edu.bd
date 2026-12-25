<?php
use App\Core\IdCardDesign;
use App\Core\IdCardOrnament;
use App\Core\View;

[$footerLayout, $footerVariant] = IdCardDesign::layout($template);
$footerArtId = $backDecorationId . '-footer';
$footerShape = 'M0 0H200V80Q100 120 0 80Z';
if ($template >= 30) {
    [$footerShape] = IdCardOrnament::design($template);
} elseif ($footerLayout === 0) {
    $footerShape = ['M0 0H200V78Q100 122 0 78Z', 'M0 0H200V82Q100 116 0 82Z', 'M0 0H200V77C140 98 75 109 0 82Z', 'M0 0H200V75Q100 124 0 75Z'][$footerVariant];
} elseif ($footerLayout === 1) {
    $footerShape = ['M0 0H200V80L100 100 0 80Z', 'M0 0H200V78L100 98 0 78Z', 'M0 0H200V75L0 100Z', 'M0 0H200V80L145 100 55 86 0 98Z'][$footerVariant];
} else {
    $footerShape = ['M0 0H200V85H0Z', 'M0 0H200V75H0Z', 'M0 0H200V82H0Z', 'M0 0H200V72H0Z'][$footerVariant];
}
$footerShade = IdCardDesign::mix($backFooter, '#08121f', .38);
?>
<svg class="card-back-footer-art" viewBox="0 0 200 100" preserveAspectRatio="none" aria-hidden="true">
    <defs>
        <linearGradient id="<?= View::escape($footerArtId) ?>" x1="0" y1="0" x2="1" y2="1">
            <stop stop-color="<?= View::escape($backFooter) ?>"/>
            <stop offset="1" stop-color="<?= View::escape($footerShade) ?>"/>
        </linearGradient>
    </defs>
    <g transform="translate(0 100) scale(1 -1)">
        <path d="<?= $footerShape ?>" fill="<?= $template >= 30 ? 'url(#' . View::escape($footerArtId) . ')' : View::escape($backFooter) ?>"/>
        <?php if ($template >= 30): ?>
            <path d="<?= $footerShape ?>" fill="url(#<?= View::escape($backDecorationId) ?>)" opacity=".22"/>
        <?php endif; ?>
        <path d="<?= $footerShape ?>" fill="none" stroke="<?= View::escape($backDecoration) ?>" stroke-width="1.5"/>
    </g>
</svg>
